<?php

use App\Services\FcmPushService;
use CodeIgniter\Test\CIUnitTestCase;

final class FcmPushServiceTest extends CIUnitTestCase
{
    public function testUnregisteredFcmTokenIsRecognized(): void
    {
        $this->assertTrue(FcmPushService::isUnregisteredResponse([
            'error' => ['status' => 'UNREGISTERED'],
        ]));
        $this->assertTrue(FcmPushService::isUnregisteredResponse([
            'error' => [
                'details' => [
                    ['errorCode' => 'UNREGISTERED'],
                ],
            ],
        ]));
    }

    public function testOtherFcmErrorsDoNotDeactivateDeviceToken(): void
    {
        $this->assertFalse(FcmPushService::isUnregisteredResponse([
            'error' => [
                'status' => 'INVALID_ARGUMENT',
                'details' => [
                    ['errorCode' => 'INVALID_ARGUMENT'],
                ],
            ],
        ]));
        $this->assertFalse(FcmPushService::isUnregisteredResponse([]));
    }
}
