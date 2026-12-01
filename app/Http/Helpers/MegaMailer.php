<?php

namespace App\Http\Helpers;

use App\Models\BasicExtended;
use App\Models\EmailTemplate;
use App\Models\Language;
use App\Models\User\UserEmailTemplate;
use Illuminate\Support\Facades\Session;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Illuminate\Support\Facades\Config;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

class MegaMailer
{

    public function mailFromAdmin($data)
    {
        $temp = EmailTemplate::where('email_type', '=', $data['templateType'])->first();

        $body = $temp->email_body;
        if (array_key_exists('username', $data)) {
            $body = preg_replace("/{username}/", $data['username'], $body);
        }
        if (array_key_exists('replaced_package', $data)) {
            $body = preg_replace("/{replaced_package}/", $data['replaced_package'], $body);
        }
        if (array_key_exists('removed_package_title', $data)) {
            $body = preg_replace("/{removed_package_title}/", $data['removed_package_title'], $body);
        }
        if (array_key_exists('package_title', $data)) {
            $body = preg_replace("/{package_title}/", $data['package_title'], $body);
        }
        if (array_key_exists('package_price', $data)) {
            $body = preg_replace("/{package_price}/", $data['package_price'], $body);
        }
        if (array_key_exists('activation_date', $data)) {
            $body = preg_replace("/{activation_date}/", $data['activation_date'], $body);
        }
        if (array_key_exists('expire_date', $data)) {
            $body = preg_replace("/{expire_date}/", $data['expire_date'], $body);
        }
        if (array_key_exists('requested_domain', $data)) {
            $body = preg_replace("/{requested_domain}/", "<a href='https://" . $data['requested_domain'] . "'>" . $data['requested_domain'] . "</a>", $body);
        }
        if (array_key_exists('previous_domain', $data)) {
            $body = preg_replace("/{previous_domain}/", "<a href='https://" . $data['previous_domain'] . "'>" . $data['previous_domain'] . "</a>", $body);
        }
        if (array_key_exists('current_domain', $data)) {
            $body = preg_replace("/{current_domain}/", "<a href='https://" . $data['current_domain'] . "'>" . $data['current_domain'] . "</a>", $body);
        }
        if (array_key_exists('subdomain', $data)) {
            $body = preg_replace("/{subdomain}/", "<a href='https://" . $data['subdomain'] . "'>" . $data['subdomain'] . "</a>", $body);
        }
        if (array_key_exists('last_day_of_membership', $data)) {
            $body = preg_replace("/{last_day_of_membership}/", $data['last_day_of_membership'], $body);
        }
        if (array_key_exists('login_link', $data)) {
            $body = preg_replace("/{login_link}/", $data['login_link'], $body);
        }
        if (array_key_exists('customer_name', $data)) {
            $body = preg_replace("/{customer_name}/", $data['customer_name'], $body);
        }
        if (array_key_exists('verification_link', $data)) {
            $body = preg_replace("/{verification_link}/", $data['verification_link'], $body);
        }
        if (array_key_exists('website_title', $data)) {
            $body = preg_replace("/{website_title}/", $data['website_title'], $body);
        }

        if ($data['templateType'] == 'email_verification' && array_key_exists('password', $data)) {
            $login_link = array_key_exists('login_link', $data) ? $data['login_link'] : self::getProductLinks()['login'];
            $plan_info = '';
            if (array_key_exists('package_title', $data) && !empty($data['package_title'])) {
                $plan_info = '<p style="margin: 0 0 6px 0; font-size: 14px; color: #334155;"><strong>Purchased Plan:</strong> ' . htmlspecialchars($data['package_title']) . '</p>';
            }
            $credentials_card = '
            <div style="margin-top: 30px; padding: 20px; background-color: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
                <h4 style="margin: 0 0 12px 0; color: #0f172a; font-size: 15px; font-weight: 700;">Your Account Credentials & Plan Details</h4>
                ' . $plan_info . '
                <p style="margin: 0 0 6px 0; font-size: 14px; color: #334155;"><strong>Email/Username:</strong> ' . $data['toMail'] . '</p>
                <p style="margin: 0 0 16px 0; font-size: 14px; color: #334155;"><strong>Password:</strong> ' . $data['password'] . '</p>
                <a href="' . $login_link . '" style="display: inline-block; padding: 10px 18px; font-size: 13px; font-weight: bold; color: #ffffff; background-color: #0f172a; border-radius: 6px; text-decoration: none;">Login to Your Account</a>
            </div>';
            $body .= $credentials_card;
        }

        if (session()->has('lang')) {
            $currentLang = Language::where('code', session()->get('lang'))->first();
        } else {
            $currentLang = Language::where('is_default', 1)->first();
        }

        $be = $currentLang->basic_extended;

        $smtpHost = ($be && $be->is_smtp == 1 && !empty($be->smtp_host)) ? $be->smtp_host : env('MAIL_HOST', 'mail.launchshop.in');
        $smtpPort = ($be && $be->is_smtp == 1 && !empty($be->smtp_port)) ? $be->smtp_port : env('MAIL_PORT', 465);
        $smtpEncryption = ($be && $be->is_smtp == 1 && !empty($be->encryption)) ? $be->encryption : env('MAIL_ENCRYPTION', 'ssl');
        $smtpUser = ($be && $be->is_smtp == 1 && !empty($be->smtp_username)) ? $be->smtp_username : (config('mail.mailers.smtp.username') ?: env('MAIL_USERNAME'));
        $smtpPass = ($be && $be->is_smtp == 1 && !empty($be->smtp_password)) ? $be->smtp_password : (config('mail.mailers.smtp.password') ?: env('MAIL_PASSWORD'));

        $rawFromMail = !empty($be->from_mail) ? $be->from_mail : (config('mail.from.address') ?: env('MAIL_FROM_ADDRESS', $smtpUser));
        $rawFromName = !empty($be->from_name) ? $be->from_name : (!empty($data['website_title']) ? $data['website_title'] : 'LaunchShop');
        [$fromMail, $fromName, $replyToMail, $replyToName] = $this->resolveAlignedSender($rawFromMail, $rawFromName, $smtpUser, 'LaunchShop');

        $emailSubject = !empty($temp->email_subject) ? $temp->email_subject : ($data['subject'] ?? 'Notification from ' . $fromName);
        $fullBody = Common::wrapEmailBody($body, $emailSubject);
        $plainText = $this->buildPlainTextBody($fullBody);

        $useSmtp = ($be && $be->is_smtp == 1 && !empty($be->smtp_host)) || !empty(env('MAIL_HOST'));
        $adminMailSent = false;

        if ($useSmtp) {
            try {
                $smtp = [
                    'transport' => 'smtp',
                    'host' => $smtpHost,
                    'port' => $smtpPort,
                    'encryption' => $smtpEncryption,
                    'username' => $smtpUser,
                    'password' => $smtpPass,
                    'timeout' => 15,
                    'auth_mode' => null,
                ];
                $mailData = [];
                $mailData['from_mail'] = $fromMail;
                $mailData['from_name'] = $fromName;
                $mailData['reply_to_mail'] = $replyToMail;
                $mailData['reply_to_name'] = $replyToName;
                $mailData['toMail'] = $data['toMail'];
                $mailData['toName'] = $data['toName'] ?? 'Customer';
                $mailData['subject'] = $emailSubject;
                $mailData['body'] = $fullBody;
                $mailData['text'] = $plainText;
                if (array_key_exists('membership_invoice', $data)) {
                    $mailData['membership_invoice'] = $data['membership_invoice'];
                }

                BasicMailer::dispatchSmtpWithCertFallback($smtp, function () use ($mailData) {
                    Mail::send([], [], function (Message $message) use ($mailData) {
                        $message->to($mailData['toMail'], $mailData['toName'])
                            ->from($mailData['from_mail'], $mailData['from_name'])
                            ->replyTo($mailData['reply_to_mail'], $mailData['reply_to_name'])
                            ->subject($mailData['subject'])
                            ->html($mailData['body'], 'utf-8');

                        if (!empty($mailData['text'])) {
                            $message->text($mailData['text'], 'utf-8');
                        }

                        try {
                            $message->getHeaders()->addTextHeader('Auto-Submitted', 'auto-generated');
                            $message->getHeaders()->addTextHeader('X-Auto-Response-Suppress', 'All');
                        } catch (\Throwable $headerEx) {}

                        if (array_key_exists('membership_invoice', $mailData) && !empty($mailData['membership_invoice'])) {
                            $filePath = public_path('assets/front/invoices/') . $mailData['membership_invoice'];
                            if (file_exists($filePath)) {
                                $message->attach($filePath);
                            }
                        }
                    });
                });
                $adminMailSent = true;
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('SMTP mailFromAdmin failed: ' . $e->getMessage());
            }
        }

        if (!$adminMailSent && !empty($data['toMail'])) {
            try {
                $headers = "MIME-Version: 1.0\r\n";
                $headers .= "Content-type: text/html; charset=UTF-8\r\n";
                $headers .= "From: " . $fromName . " <" . $fromMail . ">\r\n";
                $headers .= "Reply-To: " . $fromMail . "\r\n";
                $headers .= "X-Mailer: PHP/" . phpversion();

                @mail($data['toMail'], $emailSubject, $fullBody, $headers);
            } catch (\Throwable $e) {}
        }
    }

    public function mailFromUser($data)
    {
        $user = getUser();
        $temp = UserEmailTemplate::where('email_type', '=', $data['templateType'])->where('user_id', $user->id)->first();
        if ($temp) {
            $body = $temp->email_body;
            if (array_key_exists('username', $data)) {
                $body = preg_replace("/{username}/", $data['username'], $body);
            }
            if (array_key_exists('customer_name', $data)) {
                $body = preg_replace("/{customer_name}/", $data['customer_name'], $body);
            }
            if (array_key_exists('order_number', $data)) {
                $body = preg_replace("/{order_number}/", $data['order_number'], $body);
            }
            if (array_key_exists('order_link', $data)) {
                $body = preg_replace("/{order_link}/", $data['order_link'], $body);
            }

            if (array_key_exists('website_title', $data)) {
                $body = preg_replace("/{website_title}/", $data['website_title'], $body);
            }

            if (session()->has('lang')) {
                $currentLang = Language::where('code', session()->get('lang'))->first();
            } else {
                $currentLang = Language::where('is_default', 1)->first();
            }

            $be = $currentLang->basic_extended;

            $mail = new PHPMailer(true);
            $mail->CharSet = 'UTF-8';


            if ($be->is_smtp == 1) {
                try {

                    $mail->isSMTP();
                    $mail->Host       = $be->smtp_host;
                    $mail->SMTPAuth   = true;
                    $mail->Username   = $be->smtp_username;
                    $mail->Password   = $be->smtp_password;
                    $mail->SMTPSecure = $be->encryption;
                    $mail->Port       = $be->smtp_port;
                } catch (Exception $e) {
                }
            }

            try {
                // Recipients
                [$alignedFromMail, $alignedFromName, $replyToMail, $replyToName] = $this->resolveAlignedSender(
                    $be->from_mail ?? null,
                    $be->from_name ?? null,
                    $be->smtp_username ?? env('MAIL_USERNAME'),
                    'LaunchShop'
                );
                $mail->setFrom($alignedFromMail, $alignedFromName);
                $mail->addReplyTo($replyToMail, $replyToName);
                $mail->addAddress($data['toMail'], $data['toName']);

                // Attachments
                if (array_key_exists('order_number', $data) && !empty($data['attachment'])) {
                    $mail->addAttachment('assets/front/invoices/' . $data['attachment']);
                }

                // Content
                $wrappedBody = Common::wrapEmailBody($body, $temp->email_subject, $user);
                $mail->isHTML(true);
                $mail->Subject = $temp->email_subject;
                $mail->Body    = $wrappedBody;
                $mail->AltBody = $this->buildPlainTextBody($wrappedBody);

                $mail->send();
            } catch (Exception $e) {
            }
        }
    }

    public function mailToAdmin($data)
    {
        $be = BasicExtended::first();
        $mail = new PHPMailer(true);
        $mail->CharSet = 'UTF-8';
        $smtpUser = ($be && $be->is_smtp == 1 && !empty($be->smtp_username)) ? $be->smtp_username : env('MAIL_USERNAME');
        $smtpHost = ($be && $be->is_smtp == 1 && !empty($be->smtp_host)) ? $be->smtp_host : env('MAIL_HOST');
        $smtpPort = ($be && $be->is_smtp == 1 && !empty($be->smtp_port)) ? $be->smtp_port : env('MAIL_PORT', 465);
        $smtpEncryption = ($be && $be->is_smtp == 1 && !empty($be->encryption)) ? $be->encryption : env('MAIL_ENCRYPTION', 'ssl');
        $smtpPass = ($be && $be->is_smtp == 1 && !empty($be->smtp_password)) ? $be->smtp_password : env('MAIL_PASSWORD');

        if (!empty($smtpHost) && (($be && $be->is_smtp == 1) || !empty(env('MAIL_HOST')))) {
            try {
                $mail->isSMTP();
                $mail->Host = $smtpHost;
                $mail->SMTPAuth = true;
                $mail->Username = $smtpUser;
                $mail->Password = $smtpPass;
                $mail->SMTPSecure = $smtpEncryption;
                $mail->Port = $smtpPort;
            } catch (Exception $e) {
                Session::flash('error', $e->getMessage());
            }
        }
        try {
            $adminRecipient = !empty($be->to_mail) ? $be->to_mail : (!empty($be->from_mail) ? $be->from_mail : ($smtpUser ?: env('MAIL_FROM_ADDRESS')));
            [$alignedFromMail, $alignedFromName] = $this->resolveAlignedSender(
                $be->from_mail ?? null,
                $data['fromName'] ?? ($be->from_name ?? 'LaunchShop'),
                $smtpUser,
                'LaunchShop'
            );
            $mail->setFrom($alignedFromMail, $alignedFromName);
            if (!empty($data['fromMail']) && filter_var($data['fromMail'], FILTER_VALIDATE_EMAIL)) {
                $mail->addReplyTo($data['fromMail'], $data['fromName'] ?? $data['fromMail']);
            }
            $mail->addAddress($adminRecipient);

            // Attachments
            if (array_key_exists('attachments', $data) && !empty($data['attachments'])) {
                $mail->addAttachment('front/invoices/' . $data['attachments']);
            }

            // Content
            $wrappedBody = Common::wrapEmailBody($data['body'], $data['subject']);
            $mail->isHTML(true);
            $mail->Subject = $data['subject'];
            $mail->Body = $wrappedBody;
            $mail->AltBody = $this->buildPlainTextBody($wrappedBody);

            $mail->send();
        } catch (\Exception $e) {
            Session::flash('error', $e->getMessage());
        }
    }
    public function mailContactMessage($data)
    {
        if (session()->has('lang')) {
            $currentLang = Language::where('code', session()->get('lang'))->first();
        } else {
            $currentLang = Language::where('is_default', 1)->first();
        }
        $be = $currentLang->basic_extended;
        $mail = new PHPMailer(true);
        $mail->CharSet = 'UTF-8';
        $smtpUser = ($be && $be->is_smtp == 1 && !empty($be->smtp_username)) ? $be->smtp_username : env('MAIL_USERNAME');
        $smtpHost = ($be && $be->is_smtp == 1 && !empty($be->smtp_host)) ? $be->smtp_host : env('MAIL_HOST');
        $smtpPort = ($be && $be->is_smtp == 1 && !empty($be->smtp_port)) ? $be->smtp_port : env('MAIL_PORT', 465);
        $smtpEncryption = ($be && $be->is_smtp == 1 && !empty($be->encryption)) ? $be->encryption : env('MAIL_ENCRYPTION', 'ssl');
        $smtpPass = ($be && $be->is_smtp == 1 && !empty($be->smtp_password)) ? $be->smtp_password : env('MAIL_PASSWORD');

        if (!empty($smtpHost) && (($be && $be->is_smtp == 1) || !empty(env('MAIL_HOST')))) {
            try {
                $mail->isSMTP();
                $mail->Host       = $smtpHost;
                $mail->SMTPAuth   = true;
                $mail->Username   = $smtpUser;
                $mail->Password   = $smtpPass;
                $mail->SMTPSecure = $smtpEncryption;
                $mail->Port       = $smtpPort;
            } catch (Exception $e) {
                Session::flash('error', $e);
                return back();
            }
        }

        try {
            // Recipients
            [$alignedFromMail, $alignedFromName, $replyToMail, $replyToName] = $this->resolveAlignedSender(
                $be->from_mail ?? null,
                $be->from_name ?? null,
                $smtpUser,
                'LaunchShop'
            );
            $mail->setFrom($alignedFromMail, $alignedFromName);
            $mail->addReplyTo($replyToMail, $replyToName);
            $mail->addAddress($data['toMail'], $data['toName']);
            // Content
            $wrappedBody = Common::wrapEmailBody($data['body'], $data['subject']);
            $mail->isHTML(true);
            $mail->Subject = $data['subject'];
            $mail->Body    = $wrappedBody;
            $mail->AltBody = $this->buildPlainTextBody($wrappedBody);
            $mail->send();
        } catch (Exception $e) {
            Session::flash('error', $e);
            return back();
        }
    }

    /**
     * Get clean store live and login dashboard links based on launchshop.in domain.
     */
    public static function getProductLinks($username = null)
    {
        $rawReqHost = strtolower(trim((string)(request()->getHost() ?: ($_SERVER['HTTP_HOST'] ?? ''))));
        $rawReqHost = preg_replace('/:\d+$/', '', $rawReqHost);

        if (str_contains($rawReqHost, 'localhost') || str_contains($rawReqHost, '127.0.0.1')) {
            return [
                'store' => !empty($username) ? url('/' . $username) : url('/'),
                'login' => \Illuminate\Support\Facades\Route::has('user.login') ? route('user.login') : url('/login')
            ];
        }

        $storeName = !empty($username) ? $username : 'store';

        $mainDomain = env('WEBSITE_HOST', 'launchshop.in');
        if (!empty($rawReqHost) && !str_contains($rawReqHost, 'localhost') && !str_contains($rawReqHost, '127.0.0.1')) {
            $cleanHost = preg_replace('/^(www\.|app\.|checkout\.)/i', '', $rawReqHost);
            if (!empty($cleanHost)) {
                $parts = explode('.', $cleanHost);
                if (count($parts) >= 2) {
                    $mainDomain = implode('.', array_slice($parts, -2));
                }
            }
        }

        return [
            'store' => 'https://' . $storeName . '.' . $mainDomain,
            'login' => 'https://' . $mainDomain . '/login'
        ];
    }

    /**
     * Send a beautifully formatted welcome email containing credentials and plan details.
     */
    public function sendWelcomeCredentialsEmail($user, $password, $planName, $planPrice, $invoiceFileName = null, $otp = null)
    {
        if (session()->has('lang')) {
            $currentLang = Language::where('code', session()->get('lang'))->first();
        } else {
            $currentLang = Language::where('is_default', 1)->first();
        }
        $be = $currentLang->basic_extended;
        $bs = $currentLang->basic_setting;

        $links = self::getProductLinks($user->username);
        $storeLiveLink = $links['store'];
        $loginLink = $links['login'];

        // Optional invoice card if generated
        $invoiceCard = '';
        if (!empty($invoiceFileName)) {
            $invoiceUrl = url('assets/front/invoices/' . $invoiceFileName);
            $invoiceCard = '
            <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 18px; margin-bottom: 24px;">
                <div style="font-size: 14px; font-weight: 700; color: #166534; margin-bottom: 6px;">📄 Official Membership Invoice & Receipt Attached</div>
                <div style="font-size: 13px; color: #15803d; margin-bottom: 12px;">Your paid subscription invoice has been generated and is attached to this email. You can also view or download it directly anytime:</div>
                <div>
                    <a href="' . $invoiceUrl . '" target="_blank" style="display: inline-block; padding: 8px 16px; background: #166534; color: #ffffff !important; border-radius: 6px; font-weight: 700; text-decoration: none; font-size: 13px;">📥 Download Invoice PDF</a>
                </div>
            </div>';
        }

        // Build premium HTML email template inline
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <style>
                body { font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; background-color: #f1f5f9; margin: 0; padding: 20px; color: #1e293b; }
                .card { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); overflow: hidden; border: 1px solid #e2e8f0; }
                .header { background: linear-gradient(135deg, #ff5a2c, #ff8c00); padding: 30px; text-align: center; color: #ffffff; }
                .header h1 { margin: 0; font-size: 24px; font-weight: 800; letter-spacing: -0.5px; }
                .content { padding: 30px; }
                .welcome-msg { font-size: 16px; line-height: 1.6; color: #334155; margin-top: 0; }
                .info-box { background: #f8fafc; border-radius: 12px; padding: 20px; border: 1px solid #e2e8f0; margin-bottom: 24px; }
                .info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f1f5f9; }
                .info-row:last-child { border-bottom: none; }
                .info-label { width: 140px; font-weight: 700; color: #475569; font-size: 14px; }
                .info-value { flex: 1; color: #0f172a; font-size: 14px; word-break: break-all; }
                .btn-group { text-align: center; margin-top: 10px; }
                .btn { display: inline-block; padding: 12px 24px; border-radius: 8px; font-weight: 700; text-decoration: none; font-size: 14px; transition: transform 0.2s; }
                .btn-primary { background: #ff5a2c; color: #ffffff !important; margin-right: 10px; }
                .btn-secondary { background: #0f172a; color: #ffffff !important; }
                .footer { background: #f8fafc; padding: 20px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0; }
            </style>
        </head>
        <body>
            <div class="card">
                <div class="header">
                    <h1>🎉 Welcome to ' . htmlspecialchars($bs->website_title) . '!</h1>
                </div>
                <div class="content">
                    <p class="welcome-msg">Hi <strong>' . htmlspecialchars($user->first_name) . '</strong>,</p>
                    <p class="welcome-msg">Your online store has been successfully created. Below are your store details, login credentials, and links to get started:</p>

                    <div class="info-box">
                        <div class="info-row">
                            <div class="info-label">👤 Store Name:</div>
                            <div class="info-value">' . htmlspecialchars($user->shop_name) . '</div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">👤 Username:</div>
                            <div class="info-value">' . htmlspecialchars($user->username) . '</div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">📧 Email:</div>
                            <div class="info-value">' . htmlspecialchars($user->email) . '</div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">📞 Phone:</div>
                            <div class="info-value">' . htmlspecialchars($user->phone) . '</div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">🔑 Password:</div>
                            <div class="info-value"><code>' . htmlspecialchars($password) . '</code></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">📦 Plan:</div>
                            <div class="info-value">' . htmlspecialchars($planName) . ($planPrice ? ' (' . $planPrice . ')' : '') . '</div>
                        </div>
                    </div>

                    ' . $invoiceCard . '

                    <div class="btn-group">
                        <a href="' . $storeLiveLink . '" target="_blank" class="btn btn-primary">🔗 Visit Live Store</a>
                        <a href="' . $loginLink . '" target="_blank" class="btn btn-secondary">🔗 Login Dashboard</a>
                    </div>
                </div>
                <div class="footer">
                    Need help? Chat with us anytime.<br>
                    &copy; ' . date('Y') . ' ' . htmlspecialchars($bs->website_title) . '. All rights reserved.
                </div>
            </div>
        </body>
        </html>
        ';

        $smtpHost = ($be && $be->is_smtp == 1 && !empty($be->smtp_host)) ? $be->smtp_host : env('MAIL_HOST', 'mail.launchshop.in');
        $smtpPort = ($be && $be->is_smtp == 1 && !empty($be->smtp_port)) ? $be->smtp_port : env('MAIL_PORT', 465);
        $smtpEncryption = ($be && $be->is_smtp == 1 && !empty($be->encryption)) ? $be->encryption : env('MAIL_ENCRYPTION', 'ssl');
        $smtpUser = ($be && $be->is_smtp == 1 && !empty($be->smtp_username)) ? $be->smtp_username : (config('mail.mailers.smtp.username') ?: env('MAIL_USERNAME'));
        $smtpPass = ($be && $be->is_smtp == 1 && !empty($be->smtp_password)) ? $be->smtp_password : (config('mail.mailers.smtp.password') ?: env('MAIL_PASSWORD'));

        $websiteTitle = !empty($bs->website_title) ? $bs->website_title : 'LaunchShop';
        $rawFromMail = !empty($be->from_mail) ? $be->from_mail : (config('mail.from.address') ?: env('MAIL_FROM_ADDRESS', $smtpUser));
        $rawFromName = !empty($be->from_name) ? $be->from_name : (config('mail.from.name') ?: $websiteTitle);
        [$fromMail, $fromName, $replyToMail, $replyToName] = $this->resolveAlignedSender($rawFromMail, $rawFromName, $smtpUser, $websiteTitle);
        $subject = 'Welcome to ' . $websiteTitle . ' - Store Ready & Account Details';
        $plainText = $this->buildPlainTextBody($html);

        // Check if DB SMTP is configured, otherwise fallback to .env SMTP
        $useSmtp = ($be && $be->is_smtp == 1 && !empty($be->smtp_host)) || !empty(env('MAIL_HOST'));
        $credentialsMailSent = false;

        if ($useSmtp) {
            try {
                $smtp = [
                    'transport' => 'smtp',
                    'host' => $smtpHost,
                    'port' => $smtpPort,
                    'encryption' => $smtpEncryption,
                    'username' => $smtpUser,
                    'password' => $smtpPass,
                    'timeout' => 15,
                    'auth_mode' => null,
                ];
                $mailData = [
                    'from_mail' => $fromMail,
                    'from_name' => $fromName,
                    'reply_to_mail' => $replyToMail,
                    'reply_to_name' => $replyToName,
                    'toMail' => $user->email,
                    'toName' => $user->first_name ?? $user->fname ?? 'Customer',
                    'subject' => $subject,
                    'body' => $html,
                    'text' => $plainText,
                ];

                BasicMailer::dispatchSmtpWithCertFallback($smtp, function () use ($mailData, $invoiceFileName) {
                    Mail::send([], [], function (Message $message) use ($mailData, $invoiceFileName) {
                        $message->to($mailData['toMail'], $mailData['toName'])
                            ->from($mailData['from_mail'], $mailData['from_name'])
                            ->replyTo($mailData['reply_to_mail'], $mailData['reply_to_name'])
                            ->subject($mailData['subject'])
                            ->html($mailData['body'], 'utf-8');

                        if (!empty($mailData['text'])) {
                            $message->text($mailData['text'], 'utf-8');
                        }

                        try {
                            $message->getHeaders()->addTextHeader('Auto-Submitted', 'auto-generated');
                            $message->getHeaders()->addTextHeader('X-Auto-Response-Suppress', 'All');
                        } catch (\Throwable $headerEx) {}

                        if (!empty($invoiceFileName)) {
                            $invPath = public_path('assets/front/invoices/' . $invoiceFileName);
                            if (file_exists($invPath)) {
                                $message->attach($invPath, [
                                    'as' => 'Invoice-' . $invoiceFileName,
                                    'mime' => 'application/pdf',
                                ]);
                            }
                        }
                    });
                });
                $credentialsMailSent = true;
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('SMTP Welcome credentials email failed: ' . $e->getMessage());
            }
        }

        // Failsafe fallback: Send via PHP native mail() with HTML headers so customer ALWAYS receives credentials & invoice link
        if (!$credentialsMailSent && !empty($user->email)) {
            try {
                $headers = "MIME-Version: 1.0\r\n";
                $headers .= "Content-type: text/html; charset=UTF-8\r\n";
                $headers .= "From: " . $fromName . " <" . $fromMail . ">\r\n";
                $headers .= "Reply-To: " . $replyToMail . "\r\n";
                $headers .= "X-Mailer: PHP/" . phpversion();

                @mail($user->email, $subject, $html, $headers);
                \Illuminate\Support\Facades\Log::info('Welcome credentials email sent via native mail() fallback to ' . $user->email);
            } catch (\Throwable $nativeEx) {
                \Illuminate\Support\Facades\Log::warning('Native mail() fallback failed: ' . $nativeEx->getMessage());
            }
        }
    }

    /**
     * Align From header domain with the authenticated SMTP username to satisfy SPF/DKIM/DMARC.
     */
    private function resolveAlignedSender(?string $configuredFrom, ?string $configuredName, ?string $smtpUser, string $fallbackName): array
    {
        $fromName = trim((string) ($configuredName ?: $fallbackName)) ?: 'LaunchShop';
        $fromMail = trim((string) $configuredFrom);
        $smtpUser = trim((string) $smtpUser);

        $replyToMail = filter_var($fromMail, FILTER_VALIDATE_EMAIL) ? $fromMail : $smtpUser;
        $replyToName = $fromName;

        if (filter_var($smtpUser, FILTER_VALIDATE_EMAIL)) {
            $smtpDomain = strtolower((string) substr(strrchr($smtpUser, '@'), 1));
            $fromDomain = filter_var($fromMail, FILTER_VALIDATE_EMAIL)
                ? strtolower((string) substr(strrchr($fromMail, '@'), 1))
                : '';

            if ($fromDomain === '' || $fromDomain !== $smtpDomain) {
                $fromMail = $smtpUser;
            }
        }

        if (!filter_var($fromMail, FILTER_VALIDATE_EMAIL)) {
            $fromMail = config('mail.from.address') ?: 'admin@launchshop.in';
        }
        if (!filter_var($replyToMail, FILTER_VALIDATE_EMAIL)) {
            $replyToMail = $fromMail;
        }

        return [$fromMail, $fromName, $replyToMail, $replyToName];
    }

    /**
     * Generate a clean text/plain version alongside HTML emails to reduce spam classification.
     */
    private function buildPlainTextBody(string $html): string
    {
        $clean = preg_replace('/<(head|title|style|script)[^>]*>.*?<\/\1>/si', '', $html);
        $clean = preg_replace('/<(br|\/p|\/div|\/li|\/h[1-6]|\/tr)[^>]*>/i', "\n", (string) $clean);
        $plain = html_entity_decode(strip_tags((string) $clean), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = preg_replace("/[ \t]+/", ' ', $plain);
        $plain = preg_replace("/\n{3,}/", "\n\n", (string) $plain);
        return trim((string) $plain);
    }
}

