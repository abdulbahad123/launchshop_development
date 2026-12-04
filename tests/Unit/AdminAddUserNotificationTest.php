<?php

namespace Tests\Unit;

use App\Services\WhatsAppNotificationService;
use PHPUnit\Framework\TestCase;

class AdminAddUserNotificationTest extends TestCase
{
    public function testFormatNumberHandlesEmptyLocalAndInternationalPhones(): void
    {
        $this->assertSame('', WhatsAppNotificationService::formatNumber(''));
        $this->assertSame('', WhatsAppNotificationService::formatNumber(null));
        $this->assertSame('919876543210', WhatsAppNotificationService::formatNumber('9876543210', '91'));
        $this->assertSame('919876543210', WhatsAppNotificationService::formatNumber('09876543210', '91'));
        $this->assertSame('919876543210', WhatsAppNotificationService::formatNumber('+91 98765 43210', '91'));
        $this->assertSame('15551234567', WhatsAppNotificationService::formatNumber('+1 555 123 4567', '91'));
    }

    public function testWelcomeMessageContainsCredentialsAndCongratulationsWithoutOtp(): void
    {
        $message = WhatsAppNotificationService::buildMetaMergedWelcomeMessage(
            'Amina',
            'Amina Boutique',
            'https://aminaboutique.launchshop.in',
            'https://launchshop.in/login',
            'aminaboutique',
            'amina@example.com',
            'SecretPass#123',
            'Ecom Premium (₹7999)',
            'LaunchShop'
        );

        $this->assertStringContainsString('Congratulations!', $message);
        $this->assertStringContainsString('Amina Boutique', $message);
        $this->assertStringContainsString('https://aminaboutique.launchshop.in', $message);
        $this->assertStringContainsString('https://launchshop.in/login', $message);
        $this->assertStringContainsString('aminaboutique (amina@example.com)', $message);
        $this->assertStringContainsString('SecretPass#123', $message);
        $this->assertStringContainsString('Ecom Premium (₹7999)', $message);
        $this->assertStringNotContainsString('{otp}', $message);
        $this->assertStringNotContainsString('OTP', strtoupper($message));
    }

    public function testDefaultCredentialsTemplateExcludesOtp(): void
    {
        $template = WhatsAppNotificationService::DEFAULT_CREDENTIALS_TEMPLATE;

        $this->assertStringContainsString('Congratulations!', $template);
        $this->assertStringContainsString('{password}', $template);
        $this->assertStringContainsString('{store_url}', $template);
        $this->assertStringContainsString('{login_url}', $template);
        $this->assertStringNotContainsString('{otp}', $template);
        $this->assertStringNotContainsString('OTP', strtoupper($template));
    }
}

