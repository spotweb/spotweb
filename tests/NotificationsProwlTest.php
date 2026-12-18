<?php

use PHPUnit\Framework\TestCase;

class NotificationsProwlTestAdapter extends Notifications_Prowl
{
    public $requestPayload;
    public $response;

    protected function postJson(array $payload)
    {
        $this->requestPayload = $payload;

        return $this->response;
    }
}

class NotificationsProwlTest extends TestCase
{
    public function testSendsUtf8PayloadToProwlApi()
    {
        $service = new NotificationsProwlTestAdapter('Spotweb', ['apikey' => 'test-key']);
        $service->response = ['notifications' => [['status' => 'sent']]];

        $service->sendMessage('Single', "caf\xE9", "fa\xE7ade", '', []);

        $this->assertSame([
            'apikeys'     => ['test-key'],
            'application' => 'Spotweb',
            'event'       => "caf\xC3\xA9",
            'description' => "fa\xC3\xA7ade",
            'priority'    => 'normal',
        ], $service->requestPayload);
    }

    public function testReportsApiDeliveryErrors()
    {
        $service = new NotificationsProwlTestAdapter('Spotweb', ['apikey' => 'test-key']);
        $service->response = ['notifications' => [[
            'status' => 'error',
            'error'  => 'invalid_api_key',
        ]]];

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('invalid_api_key');

        $service->sendMessage('Single', 'Title', 'Body', '', []);
    }

    public function testRejectsMissingApiKey()
    {
        $service = new NotificationsProwlTestAdapter('Spotweb', ['apikey' => '']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Prowl notifications require an API key');

        $service->sendMessage('Single', 'Title', 'Body', '', []);
    }
}
