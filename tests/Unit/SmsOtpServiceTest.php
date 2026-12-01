<?php

namespace Tests\Unit;

use App\Services\SmsOtpService;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

class SmsOtpServiceTest extends TestCase
{
    private ?Container $previousContainer = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousContainer = Container::getInstance();

        $app = new Container();
        $app->instance('config', new Repository([
            'services' => [
                'twofactor' => [
                    'api_key' => 'test-key-123',
                    'template' => 'SignupOtpTpl',
                    'base_url' => 'https://2factor.in/API/V1',
                    'international' => false,
                ],
            ],
            'logging' => [
                'default' => 'null',
                'channels' => [
                    'null' => ['driver' => 'monolog', 'handler' => \Monolog\Handler\NullHandler::class],
                ],
            ],
        ]));
        $app->instance('log', new NullLogger());
        $app->instance(HttpFactory::class, new HttpFactory());

        Container::setInstance($app);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($app);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->previousContainer);
        Container::setInstance($this->previousContainer);
        parent::tearDown();
    }

    public function testFormatPhoneForSmsNormalizesNumbersAndRespectsInternationalSetting(): void
    {
        $invalid = SmsOtpService::formatPhoneForSms('12345', '+91');
        $this->assertNotNull($invalid['error']);

        $localTen = SmsOtpService::formatPhoneForSms('9360157880', '+91');
        $this->assertNull($localTen['error']);
        $this->assertSame('919360157880', $localTen['phone']);

        $leadingZero = SmsOtpService::formatPhoneForSms('09360157880', '91');
        $this->assertNull($leadingZero['error']);
        $this->assertSame('919360157880', $leadingZero['phone']);

        $startsWithNineOne = SmsOtpService::formatPhoneForSms('9123456789', '91');
        $this->assertNull($startsWithNineOne['error']);
        $this->assertSame('919123456789', $startsWithNineOne['phone']);

        $withPlus = SmsOtpService::formatPhoneForSms('+919360157880', '+91');
        $this->assertNull($withPlus['error']);
        $this->assertSame('919360157880', $withPlus['phone']);

        $usBlocked = SmsOtpService::formatPhoneForSms('5551234567', '+1');
        $this->assertNotNull($usBlocked['error']);

        Container::getInstance()->make('config')->set('services.twofactor.international', true);
        $usAllowed = SmsOtpService::formatPhoneForSms('+15551234567', '+1');
        $this->assertNull($usAllowed['error']);
        $this->assertSame('15551234567', $usAllowed['phone']);
    }

    public function testSendOtpCallsTwoFactorAutogenAndReturnsSessionId(): void
    {
        Http::fake([
            'https://2factor.in/API/V1/test-key-123/SMS/919360157880/AUTOGEN/SignupOtpTpl' => Http::response([
                'Status' => 'Success',
                'Details' => 'sess-uuid-999',
            ], 200),
        ]);

        $res = SmsOtpService::sendOtp('9360157880', '+91');

        $this->assertTrue($res['success']);
        $this->assertSame('sess-uuid-999', $res['session_id']);
        $this->assertSame('919360157880', $res['phone']);
    }

    public function testVerifyOtpCallsTwoFactorVerifyAndHandlesSuccessAndMismatch(): void
    {
        Http::fake([
            'https://2factor.in/API/V1/test-key-123/SMS/VERIFY/sess-uuid-999/123456' => Http::response([
                'Status' => 'Success',
                'Details' => 'OTP Matched',
            ], 200),
            'https://2factor.in/API/V1/test-key-123/SMS/VERIFY/sess-uuid-999/000000' => Http::response([
                'Status' => 'Error',
                'Details' => 'OTP Mismatch',
            ], 200),
        ]);

        $ok = SmsOtpService::verifyOtp('sess-uuid-999', '123456');
        $this->assertTrue($ok['success']);

        $bad = SmsOtpService::verifyOtp('sess-uuid-999', '000000');
        $this->assertFalse($bad['success']);
    }
}
