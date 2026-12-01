<?php

namespace App\Services;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsOtpService
{
    public const DEFAULT_BASE_URL = 'https://2factor.in/API/V1';

    private static function configValue(string $key, mixed $default = null): mixed
    {
        $container = Container::getInstance();
        if ($container && $container->bound('config')) {
            return $container->make('config')->get("services.twofactor.{$key}", $default);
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

    /**
     * Format a phone number into international digits suitable for 2Factor.in SMS OTP.
     *
     * @return array{phone: string, error: string|null}
     */
    public static function formatPhoneForSms(?string $phone, ?string $countryCode = '91'): array
    {
        $rawDigits = preg_replace('/[^0-9]/', '', (string) $phone);
        $cleanPhone = ltrim($rawDigits, '0');
        $cleanCode = preg_replace('/[^0-9]/', '', (string) ($countryCode ?: '91')) ?: '91';

        if ($cleanPhone === '' || strlen($cleanPhone) < 7) {
            return ['phone' => '', 'error' => self::msg('Please enter a valid mobile number to receive SMS OTP.')];
        }

        if (strpos($cleanPhone, $cleanCode) === 0 && strlen($cleanPhone) >= 11) {
            $formatted = $cleanPhone;
        } elseif (strlen($cleanPhone) > 10 && str_starts_with(trim((string) $phone), '+')) {
            $formatted = $cleanPhone;
        } else {
            $formatted = $cleanCode . $cleanPhone;
        }

        $intlEnabled = filter_var(self::configValue('international', false), FILTER_VALIDATE_BOOL);
        if (!$intlEnabled && !str_starts_with($formatted, '91')) {
            return [
                'phone' => $formatted,
                'error' => self::msg('SMS OTP is currently enabled for Indian (+91) mobile numbers only.'),
            ];
        }

        return ['phone' => $formatted, 'error' => null];
    }

    /**
     * Send an auto-generated OTP via 2Factor.in SMS API (AUTOGEN).
     *
     * @return array{success: bool, session_id: string|null, phone: string, message: string, response?: array|null}
     */
    public static function sendOtp(?string $phone, ?string $countryCode = '91'): array
    {
        $apiKey = trim((string) self::configValue('api_key'));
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

        $baseUrl = rtrim((string) self::configValue('base_url', self::DEFAULT_BASE_URL), '/');
        $template = trim((string) self::configValue('template'));
        $endpoint = "{$baseUrl}/" . urlencode($apiKey) . '/SMS/' . urlencode($formatted['phone']) . '/AUTOGEN';
        if ($template !== '') {
            $endpoint .= '/' . rawurlencode($template);
        }

        try {
            $response = Http::timeout(12)->get($endpoint);
            $json = $response->json();

            if ($response->successful() && is_array($json) && strcasecmp((string) ($json['Status'] ?? ''), 'Success') === 0 && !empty($json['Details'])) {
                Log::info("SmsOtpService: Sent SMS OTP to {$formatted['phone']}");
                return [
                    'success' => true,
                    'session_id' => (string) $json['Details'],
                    'phone' => $formatted['phone'],
                    'message' => self::msg('OTP sent successfully to your mobile number (+:number) via SMS!', ['number' => $formatted['phone']]),
                    'response' => $json,
                ];
            }

            $detail = is_array($json) ? ($json['Details'] ?? $json['Message'] ?? $response->body()) : $response->body();
            Log::warning("SmsOtpService: Send failed for {$formatted['phone']}: " . (string) $detail);
            return [
                'success' => false,
                'session_id' => null,
                'phone' => $formatted['phone'],
                'message' => self::msg('Failed to send SMS OTP: :reason', ['reason' => (string) ($detail ?: 'Gateway error')]),
                'response' => is_array($json) ? $json : null,
            ];
        } catch (\Throwable $e) {
            Log::error("SmsOtpService: Exception sending SMS OTP to {$formatted['phone']}: " . $e->getMessage());
            return [
                'success' => false,
                'session_id' => null,
                'phone' => $formatted['phone'],
                'message' => self::msg('Unable to reach SMS OTP service right now. Please try again.'),
            ];
        }
    }

    /**
     * Verify an SMS OTP code against 2Factor.in using the session ID returned by AUTOGEN.
     *
     * @return array{success: bool, message: string, response?: array|null}
     */
    public static function verifyOtp(?string $sessionId, ?string $otp): array
    {
        $apiKey = trim((string) self::configValue('api_key'));
        $cleanSessionId = trim((string) $sessionId);
        $cleanOtp = preg_replace('/[^0-9A-Za-z]/', '', trim((string) $otp));

        if ($apiKey === '' || $cleanSessionId === '' || $cleanOtp === '') {
            return [
                'success' => false,
                'message' => self::msg('Invalid or missing OTP verification session. Please request a new OTP.'),
            ];
        }

        $baseUrl = rtrim((string) self::configValue('base_url', self::DEFAULT_BASE_URL), '/');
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
            Log::error('SmsOtpService: Exception verifying SMS OTP: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => self::msg('Unable to verify OTP right now. Please try again.'),
            ];
        }
    }
}
