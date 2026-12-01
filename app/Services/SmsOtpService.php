<?php

namespace App\Services;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsOtpService
{
    public const DEFAULT_BASE_URL = 'https://2factor.in/API/V1';
    public const DEFAULT_MESSAGECENTRAL_URL = 'https://cpaas.messagecentral.com';

    private static function configValue(string $key, mixed $default = null): mixed
    {
        $container = Container::getInstance();
        if ($container && $container->bound('config')) {
            return $container->make('config')->get("services.{$key}", $default);
        }

        return $default;
    }

    private static function msg(string $text, array $replace = []): string
    {
        $container = Container::getInstance();
        if ($container && $container->bound('translator')) {
            return __($text, $replace);
        }

        foreach ($replace as $k => $v) {
            $text = str_replace(':' . $k, (string) $v, $text);
        }

        return $text;
    }

    public static function getDriver(): string
    {
        $driver = strtolower(trim((string) self::configValue('sms_otp_driver', 'twofactor')));
        return in_array($driver, ['messagecentral', 'twofactor'], true) ? $driver : 'twofactor';
    }

    /**
     * Format a phone number into international digits suitable for SMS OTP APIs.
     *
     * @return array{phone: string, country_code: string, mobile: string, error: string|null}
     */
    public static function formatPhoneForSms(?string $phone, ?string $countryCode = '91', ?bool $allowInternational = null): array
    {
        $rawDigits = preg_replace('/[^0-9]/', '', (string) $phone);
        $cleanPhone = ltrim($rawDigits, '0');
        $cleanCode = preg_replace('/[^0-9]/', '', (string) ($countryCode ?: '91')) ?: '91';

        if ($cleanPhone === '' || strlen($cleanPhone) < 7) {
            return [
                'phone' => '',
                'country_code' => $cleanCode,
                'mobile' => '',
                'error' => self::msg('Please enter a valid mobile number to receive SMS OTP.'),
            ];
        }

        if (strpos($cleanPhone, $cleanCode) === 0 && strlen($cleanPhone) >= 11) {
            $formatted = $cleanPhone;
            $mobileOnly = substr($cleanPhone, strlen($cleanCode));
        } elseif (strlen($cleanPhone) > 10 && str_starts_with(trim((string) $phone), '+')) {
            $formatted = $cleanPhone;
            $mobileOnly = $cleanPhone;
        } else {
            $formatted = $cleanCode . $cleanPhone;
            $mobileOnly = $cleanPhone;
        }

        $intlEnabled = $allowInternational ?? filter_var(self::configValue('twofactor.international', false), FILTER_VALIDATE_BOOL);
        if (!$intlEnabled && !str_starts_with($formatted, '91')) {
            return [
                'phone' => $formatted,
                'country_code' => $cleanCode,
                'mobile' => $mobileOnly,
                'error' => self::msg('SMS OTP is currently enabled for Indian (+91) mobile numbers only.'),
            ];
        }

        return [
            'phone' => $formatted,
            'country_code' => $cleanCode,
            'mobile' => $mobileOnly,
            'error' => null,
        ];
    }

    /**
     * Send an auto-generated OTP via the configured SMS OTP driver.
     *
     * @return array{success: bool, session_id: string|null, phone: string, message: string, response?: array|null}
     */
    public static function sendOtp(?string $phone, ?string $countryCode = '91'): array
    {
        if (self::getDriver() === 'messagecentral') {
            return self::sendViaMessageCentral($phone, $countryCode);
        }

        return self::sendViaTwoFactor($phone, $countryCode);
    }

    /**
     * Verify an SMS OTP code using the configured SMS OTP driver.
     *
     * @return array{success: bool, message: string, response?: array|null}
     */
    public static function verifyOtp(?string $sessionId, ?string $otp): array
    {
        if (self::getDriver() === 'messagecentral') {
            return self::verifyViaMessageCentral($sessionId, $otp);
        }

        return self::verifyViaTwoFactor($sessionId, $otp);
    }

    private static function sendViaTwoFactor(?string $phone, ?string $countryCode = '91'): array
    {
        $apiKey = trim((string) self::configValue('twofactor.api_key'));
        if ($apiKey === '') {
            Log::warning('SmsOtpService: TWOFACTOR_API_KEY is not configured.');
            return [
                'success' => false,
                'session_id' => null,
                'phone' => '',
                'message' => self::msg('SMS OTP service is not configured. Please contact support.'),
            ];
        }

        $formatted = self::formatPhoneForSms($phone, $countryCode);
        if ($formatted['error'] !== null) {
            return [
                'success' => false,
                'session_id' => null,
                'phone' => $formatted['phone'],
                'message' => $formatted['error'],
            ];
        }

        $baseUrl = rtrim((string) self::configValue('twofactor.base_url', self::DEFAULT_BASE_URL), '/');
        $template = trim((string) self::configValue('twofactor.template'));
        $endpoint = "{$baseUrl}/" . urlencode($apiKey) . '/SMS/' . urlencode($formatted['phone']) . '/AUTOGEN';
        if ($template !== '') {
            $endpoint .= '/' . rawurlencode($template);
        }

        try {
            $response = Http::timeout(12)->get($endpoint);
            $json = $response->json();

            if ($response->successful() && is_array($json) && strcasecmp((string) ($json['Status'] ?? ''), 'Success') === 0 && !empty($json['Details'])) {
                Log::info("SmsOtpService (2Factor): Sent SMS OTP to {$formatted['phone']}");
                return [
                    'success' => true,
                    'session_id' => (string) $json['Details'],
                    'phone' => $formatted['phone'],
                    'message' => self::msg('OTP sent successfully to your mobile number (+:number) via SMS!', ['number' => $formatted['phone']]),
                    'response' => $json,
                ];
            }

            $detail = is_array($json) ? ($json['Details'] ?? $json['Message'] ?? $response->body()) : $response->body();
            Log::warning("SmsOtpService (2Factor): Send failed for {$formatted['phone']}: " . (string) $detail);
            return [
                'success' => false,
                'session_id' => null,
                'phone' => $formatted['phone'],
                'message' => self::msg('Failed to send SMS OTP: :reason', ['reason' => (string) ($detail ?: 'Gateway error')]),
                'response' => is_array($json) ? $json : null,
            ];
        } catch (\Throwable $e) {
            Log::error("SmsOtpService (2Factor): Exception sending SMS OTP to {$formatted['phone']}: " . $e->getMessage());
            return [
                'success' => false,
                'session_id' => null,
                'phone' => $formatted['phone'],
                'message' => self::msg('Unable to reach SMS OTP service right now. Please try again.'),
            ];
        }
    }

    private static function verifyViaTwoFactor(?string $sessionId, ?string $otp): array
    {
        $apiKey = trim((string) self::configValue('twofactor.api_key'));
        $cleanSessionId = trim((string) $sessionId);
        $cleanOtp = preg_replace('/[^0-9A-Za-z]/', '', trim((string) $otp));

        if ($apiKey === '' || $cleanSessionId === '' || $cleanOtp === '') {
            return [
                'success' => false,
                'message' => self::msg('Invalid or missing OTP verification session. Please request a new OTP.'),
            ];
        }

        $baseUrl = rtrim((string) self::configValue('twofactor.base_url', self::DEFAULT_BASE_URL), '/');
        $endpoint = "{$baseUrl}/" . urlencode($apiKey) . '/SMS/VERIFY/' . rawurlencode($cleanSessionId) . '/' . rawurlencode($cleanOtp);

        try {
            $response = Http::timeout(12)->get($endpoint);
            $json = $response->json();

            if ($response->successful() && is_array($json) && strcasecmp((string) ($json['Status'] ?? ''), 'Success') === 0) {
                return [
                    'success' => true,
                    'message' => self::msg('Phone number verified successfully!'),
                    'response' => $json,
                ];
            }

            $detail = is_array($json) ? (string) ($json['Details'] ?? '') : '';
            $friendly = stripos($detail, 'expired') !== false
                ? self::msg('OTP has expired. Please request a new OTP.')
                : self::msg('Invalid OTP. Please try again.');

            return [
                'success' => false,
                'message' => $friendly,
                'response' => is_array($json) ? $json : null,
            ];
        } catch (\Throwable $e) {
            Log::error('SmsOtpService (2Factor): Exception verifying SMS OTP: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => self::msg('Unable to verify OTP right now. Please try again.'),
            ];
        }
    }

    private static function resolveMessageCentralToken(string $baseUrl): ?string
    {
        $directToken = trim((string) self::configValue('messagecentral.auth_token'));
        if ($directToken !== '') {
            return $directToken;
        }

        $customerId = trim((string) self::configValue('messagecentral.customer_id'));
        $base64Key = trim((string) self::configValue('messagecentral.base64_key'));
        if ($customerId === '' || $base64Key === '') {
            return null;
        }

        try {
            $res = Http::timeout(12)
                ->withHeaders(['accept' => '*/*'])
                ->get("{$baseUrl}/auth/v1/authentication/token", [
                    'customerId' => $customerId,
                    'key' => $base64Key,
                    'scope' => 'NEW',
                    'country' => '91',
                ]);
            $json = $res->json();
            if ($res->successful() && is_array($json) && !empty($json['token'])) {
                return (string) $json['token'];
            }
        } catch (\Throwable $e) {
            Log::warning('SmsOtpService (MessageCentral): Token request failed: ' . $e->getMessage());
        }

        return null;
    }

    private static function formatMessageCentralError(?array $json, string $fallbackBody = '', bool $isVerify = false): string
    {
        $code = (int) ($json['responseCode'] ?? ($json['data']['responseCode'] ?? 0));
        $apiMessage = trim((string) ($json['data']['errorMessage'] ?? $json['message'] ?? $fallbackBody));
        $lower = strtolower($apiMessage);

        if ($code === 800 || str_contains($lower, 'limit') || str_contains($lower, 'balance') || str_contains($lower, 'credit') || str_contains($lower, 'insufficient')) {
            return self::msg('SMS limit or credit balance reached (:detail). Please contact support or top up SMS credits.', [
                'detail' => $apiMessage ?: 'MAXIMUM_LIMIT_REACHED',
            ]);
        }

        if ($code === 506 || str_contains($lower, 'already exists')) {
            return self::msg('An active OTP was already sent to this number. Please check your SMS or wait 60 seconds before retrying.');
        }

        if ($code === 702 || str_contains($lower, 'wrong_otp')) {
            return self::msg('Invalid OTP. Please check the code and try again.');
        }

        if ($code === 705 || $code === 505 || str_contains($lower, 'expired')) {
            return self::msg('OTP has expired or session is invalid. Please request a new OTP.');
        }

        if ($code === 703 || str_contains($lower, 'already_verified')) {
            return self::msg('This OTP has already been verified. Please submit the form or request a new OTP.');
        }

        if ($code === 511 || str_contains($lower, 'country')) {
            return self::msg('Unsupported or invalid country code for SMS OTP.');
        }

        if ($code === 501 || $code === 401 || str_contains($lower, 'customer') || str_contains($lower, 'unauthorized')) {
            return self::msg('SMS gateway authentication failed (:detail). Please verify Message Central credentials.', [
                'detail' => $apiMessage ?: 'AUTH_ERROR',
            ]);
        }

        if ($apiMessage !== '') {
            return $isVerify
                ? self::msg('OTP verification failed: :reason', ['reason' => $apiMessage])
                : self::msg('Unable to send SMS OTP: :reason', ['reason' => $apiMessage]);
        }

        return $isVerify
            ? self::msg('Invalid OTP. Please try again.')
            : self::msg('Unable to send SMS OTP right now. Please try again.');
    }

    private static function sendViaMessageCentral(?string $phone, ?string $countryCode = '91'): array
    {
        $baseUrl = rtrim((string) self::configValue('messagecentral.base_url', self::DEFAULT_MESSAGECENTRAL_URL), '/');
        $intl = filter_var(self::configValue('messagecentral.international', true), FILTER_VALIDATE_BOOL);

        $formatted = self::formatPhoneForSms($phone, $countryCode, $intl);
        if ($formatted['error'] !== null) {
            return [
                'success' => false,
                'session_id' => null,
                'phone' => $formatted['phone'],
                'message' => $formatted['error'],
            ];
        }

        $authToken = self::resolveMessageCentralToken($baseUrl);
        if (empty($authToken)) {
            Log::warning('SmsOtpService (MessageCentral): Missing MESSAGECENTRAL_AUTH_TOKEN or base64 credentials.');
            return [
                'success' => false,
                'session_id' => null,
                'phone' => $formatted['phone'],
                'message' => self::msg('SMS OTP gateway credentials are not configured.'),
            ];
        }

        $otpLength = max(4, min(8, (int) self::configValue('messagecentral.otp_length', 6)));
        $query = http_build_query([
            'countryCode' => $formatted['country_code'],
            'flowType' => 'SMS',
            'mobileNumber' => $formatted['mobile'],
            'otpLength' => $otpLength,
        ]);

        try {
            $response = Http::timeout(12)
                ->withHeaders(['authToken' => $authToken])
                ->post("{$baseUrl}/verification/v3/send?{$query}");
            $json = $response->json();

            $respCode = (int) ($json['responseCode'] ?? 0);
            $verificationId = $json['data']['verificationId'] ?? null;

            if ($response->successful() && is_array($json) && $respCode === 200 && !empty($verificationId)) {
                Log::info("SmsOtpService (MessageCentral): Sent SMS OTP to {$formatted['phone']} (verificationId={$verificationId})");
                return [
                    'success' => true,
                    'session_id' => (string) $verificationId,
                    'phone' => $formatted['phone'],
                    'message' => self::msg('OTP sent successfully to your mobile number (+:number) via SMS!', ['number' => $formatted['phone']]),
                    'response' => $json,
                ];
            }

            $friendlyError = self::formatMessageCentralError(is_array($json) ? $json : null, $response->body(), false);
            Log::warning("SmsOtpService (MessageCentral): Send failed for {$formatted['phone']}: " . $response->body());
            return [
                'success' => false,
                'session_id' => null,
                'phone' => $formatted['phone'],
                'message' => $friendlyError,
                'response' => is_array($json) ? $json : null,
            ];
        } catch (\Throwable $e) {
            Log::error("SmsOtpService (MessageCentral): Exception sending SMS OTP to {$formatted['phone']}: " . $e->getMessage());
            return [
                'success' => false,
                'session_id' => null,
                'phone' => $formatted['phone'],
                'message' => self::msg('Unable to reach SMS OTP service right now. Please try again.'),
            ];
        }
    }

    private static function verifyViaMessageCentral(?string $sessionId, ?string $otp): array
    {
        $cleanSessionId = trim((string) $sessionId);
        $cleanOtp = preg_replace('/[^0-9A-Za-z]/', '', trim((string) $otp));

        if ($cleanSessionId === '' || $cleanOtp === '') {
            return [
                'success' => false,
                'message' => self::msg('Invalid or missing OTP verification session. Please request a new OTP.'),
            ];
        }

        $baseUrl = rtrim((string) self::configValue('messagecentral.base_url', self::DEFAULT_MESSAGECENTRAL_URL), '/');
        $authToken = self::resolveMessageCentralToken($baseUrl);
        if (empty($authToken)) {
            return [
                'success' => false,
                'message' => self::msg('SMS OTP gateway credentials are not configured.'),
            ];
        }

        $query = http_build_query([
            'verificationId' => $cleanSessionId,
            'code' => $cleanOtp,
        ]);

        try {
            // Message Central v3 validateOtp accepts GET (POST returns 401/Allow: GET)
            $response = Http::timeout(12)
                ->withHeaders(['authToken' => $authToken])
                ->get("{$baseUrl}/verification/v3/validateOtp?{$query}");
            $json = $response->json();

            $respCode = (int) ($json['responseCode'] ?? 0);
            $statusStr = strtoupper((string) ($json['data']['verificationStatus'] ?? ''));

            if ($response->successful() && is_array($json) && $respCode === 200 && ($statusStr === 'VERIFICATION_COMPLETED' || strtoupper((string) ($json['message'] ?? '')) === 'SUCCESS')) {
                return [
                    'success' => true,
                    'message' => self::msg('Phone number verified successfully!'),
                    'response' => $json,
                ];
            }

            $friendlyError = self::formatMessageCentralError(is_array($json) ? $json : null, $response->body(), true);
            Log::warning("SmsOtpService (MessageCentral): Verify failed for verificationId={$cleanSessionId}: " . $response->body());
            return [
                'success' => false,
                'message' => $friendlyError,
                'response' => is_array($json) ? $json : null,
            ];
        } catch (\Throwable $e) {
            Log::error('SmsOtpService (MessageCentral): Exception verifying SMS OTP: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => self::msg('Unable to verify OTP right now. Please try again.'),
            ];
        }
    }
}
