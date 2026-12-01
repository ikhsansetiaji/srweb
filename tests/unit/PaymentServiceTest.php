<?php

use App\Services\PaymentService;
use CodeIgniter\Test\CIUnitTestCase;

final class PaymentServiceTest extends CIUnitTestCase
{
    public function testRetryIsAllowedForUnpaidPriorityRequests(): void
    {
        $request = ['queue_type' => 'priority', 'status' => 'pending_payment'];

        $this->assertTrue(PaymentService::canRetryPayment($request, null));
        $this->assertTrue(PaymentService::canRetryPayment(
            ['queue_type' => 'priority', 'status' => 'cancelled'],
            ['payment_status' => 'failed']
        ));
        $this->assertTrue(PaymentService::canRetryPayment(
            ['queue_type' => 'priority', 'status' => 'cancelled'],
            ['payment_status' => 'expired']
        ));
    }

    public function testRetryIsRejectedForPaidOrNonPriorityRequests(): void
    {
        $this->assertFalse(PaymentService::canRetryPayment(
            ['queue_type' => 'priority', 'status' => 'cancelled'],
            ['payment_status' => 'success']
        ));
        $this->assertFalse(PaymentService::canRetryPayment(
            ['queue_type' => 'fifo', 'status' => 'pending_payment'],
            null
        ));
        $this->assertFalse(PaymentService::canRetryPayment(
            ['queue_type' => 'priority', 'status' => 'waiting'],
            ['payment_status' => 'pending']
        ));
        $this->assertFalse(PaymentService::canRetryPayment(
            ['queue_type' => 'priority', 'status' => 'cancelled'],
            ['payment_status' => 'unknown']
        ));
    }
}
