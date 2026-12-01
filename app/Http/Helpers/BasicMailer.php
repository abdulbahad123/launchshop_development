<?php

namespace App\Http\Helpers;

use Config;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Str;

class BasicMailer
{
  public static function sendMail($data)
  {
    $sent = false;

    // Fetch DB basic_extendeds settings as fallback if needed
    $be = null;
    try {
      $be = DB::table('basic_extendeds')->first();
    } catch (\Throwable $e) {}

    $smtpStatus = isset($data['smtp_status']) ? (int)$data['smtp_status'] : ($be->is_smtp ?? 1);
    $smtpHost = !empty($data['smtp_host']) ? $data['smtp_host'] : (!empty($be->smtp_host) ? $be->smtp_host : env('MAIL_HOST', 'mail.nooryak.in'));
    $smtpPort = !empty($data['smtp_port']) ? (int)$data['smtp_port'] : (!empty($be->smtp_port) ? (int)$be->smtp_port : (int)env('MAIL_PORT', 465));
    $smtpEncryption = !empty($data['encryption']) ? $data['encryption'] : (!empty($be->encryption) ? $be->encryption : env('MAIL_ENCRYPTION', 'ssl'));
    $smtpUsername = !empty($data['smtp_username']) ? $data['smtp_username'] : (!empty($be->smtp_username) ? $be->smtp_username : env('MAIL_USERNAME', 'infosaasreselling@nooryak.in'));
    $smtpPassword = !empty($data['smtp_password']) ? $data['smtp_password'] : (!empty($be->smtp_password) ? $be->smtp_password : env('MAIL_PASSWORD', 'Admin@nooryak'));

    $fromMail = !empty($data['from_mail']) ? $data['from_mail'] : (!empty($be->from_mail) ? $be->from_mail : (config('mail.from.address') ?: env('MAIL_FROM_ADDRESS', $smtpUsername)));
    $fromName = !empty($data['from_name']) ? $data['from_name'] : (!empty($be->from_name) ? $be->from_name : (config('mail.from.name') ?: 'LaunchShop'));

    $replyToEmail = !empty($data['reply_to']) ? $data['reply_to'] : $fromMail;
    $replyToName  = !empty($data['reply_to_name']) ? $data['reply_to_name'] : $fromName;

    // Align From address domain with authenticated SMTP username to avoid SPF/DMARC spam classification.
    if (!empty($smtpUsername) && filter_var($smtpUsername, FILTER_VALIDATE_EMAIL)) {
      $smtpDomain = strtolower((string) substr(strrchr($smtpUsername, '@'), 1));
      $fromDomain = filter_var($fromMail, FILTER_VALIDATE_EMAIL)
        ? strtolower((string) substr(strrchr($fromMail, '@'), 1))
        : '';
      if ($fromDomain === '' || $fromDomain !== $smtpDomain) {
        $fromMail = $smtpUsername;
      }
    }

    $recipient = $data['recipient'] ?? ($data['to'] ?? ($data['toMail'] ?? null));
    if (empty($recipient)) {
      Log::warning('BasicMailer: No recipient specified.');
      return false;
    }

    $subject = $data['subject'] ?? 'Notification';
    $rawBody = $data['body'] ?? '';
    $body = stripos($rawBody, '<!DOCTYPE html') !== false
      ? $rawBody
      : Common::wrapEmailBody($rawBody, $subject, null, null, $fromName);

    // Try SMTP if host is present
    if (!empty($smtpHost) && ($smtpStatus == 1 || !empty(env('MAIL_HOST')))) {
      try {
        self::dispatchSmtpWithCertFallback([
          'transport' => 'smtp',
          'host' => $smtpHost,
          'port' => $smtpPort,
          'encryption' => $smtpEncryption,
          'username' => $smtpUsername,
          'password' => $smtpPassword,
          'timeout' => 15,
          'auth_mode' => null,
        ], function () use ($recipient, $fromMail, $fromName, $replyToEmail, $replyToName, $subject, $body, $data) {
          Mail::send([], [], function (Message $message) use ($recipient, $fromMail, $fromName, $replyToEmail, $replyToName, $subject, $body, $data) {
            $message->to($recipient)
              ->from($fromMail, $fromName)
              ->replyTo($replyToEmail, $replyToName)
              ->subject($subject)
              ->html($body, 'utf-8');

            // Generate clean text/plain alternative to satisfy anti-spam MIME multipart requirements
            try {
              $cleaned = preg_replace('/<(head|title|style|script)[^>]*>.*?<\/\\1>/si', '', $body);
              $cleaned = preg_replace('/<(br|\/p|\/div|\/li|\/h[1-6]|\/tr)[^>]*>/i', "\n", (string) $cleaned);
              $plainText = html_entity_decode(strip_tags((string) $cleaned), ENT_QUOTES | ENT_HTML5, 'UTF-8');
              $plainText = preg_replace('/\x{00A0}/u', ' ', (string) $plainText);
              $plainText = preg_replace('/[ \t]+/', ' ', (string) $plainText);
              $plainText = trim((string) preg_replace("/\n{2,}/", "\n", (string) $plainText));
              if (!empty($plainText)) {
                $message->text($plainText, 'utf-8');
              }
            } catch (\Throwable $e) {}

            // Standard RFC transactional headers (Gmail and Outlook recognize these as valid transactional receipts)
            try {
              $message->getHeaders()->addTextHeader('Auto-Submitted', 'auto-generated');
              $message->getHeaders()->addTextHeader('X-Auto-Response-Suppress', 'All');
            } catch (\Throwable $e) {}

            if (array_key_exists('invoice', $data) && !empty($data['invoice']) && file_exists($data['invoice'])) {
              $orderNum = !empty($data['order_number']) ? $data['order_number'] : 'invoice';
              $message->attach($data['invoice'], [
                'as' => 'Invoice-' . $orderNum . '.pdf',
                'mime' => 'application/pdf',
              ]);
            }
          });
        });
        $sent = true;
      } catch (\Throwable $e) {
        Log::warning('BasicMailer SMTP failed to ' . $recipient . ': ' . $e->getMessage());
      }
    }

    // Fail-safe: Always fallback to PHP native mail() if SMTP was not sent or failed
    if (!$sent) {
      try {
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: {$fromName} <{$fromMail}>\r\n";
        $headers .= "Reply-To: {$replyToName} <{$replyToEmail}>\r\n";
        $headers .= "Auto-Submitted: auto-generated\r\n";
        $headers .= "X-Auto-Response-Suppress: All\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
        if (@mail($recipient, $subject, $body, $headers)) {
          $sent = true;
          Log::info('BasicMailer: Sent mail via native mail() fallback to ' . $recipient);
        } else {
          Log::warning('BasicMailer: Native mail() failed for ' . $recipient);
        }
      } catch (\Throwable $e) {
        Log::warning('BasicMailer native mail fallback error: ' . $e->getMessage());
      }
    }

    return $sent;
  }

  /**
   * Run an SMTP send closure and retry once with verify_peer disabled on SSL certificate hostname mismatch.
   */
  public static function dispatchSmtpWithCertFallback(array $smtpConfig, callable $sendCallback): void
  {
    Config::set('mail.mailers.smtp', $smtpConfig);
    Config::set('mail.default', 'smtp');
    Mail::purge('smtp');

    try {
      $sendCallback();
    } catch (\Throwable $e) {
      $msg = strtolower($e->getMessage());
      if (!str_contains($msg, 'certificate') && !str_contains($msg, 'subjectaltname') && !str_contains($msg, 'ssl')) {
        throw $e;
      }

      $smtpConfig['verify_peer'] = false;
      Config::set('mail.mailers.smtp', $smtpConfig);
      Config::set('mail.default', 'smtp');
      Mail::purge('smtp');

      $sendCallback();
    }
  }
}
