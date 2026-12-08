<?php

use App\Libraries\MidtransService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Midtrans;

/**
 * @internal
 */
final class MidtransServiceTest extends CIUnitTestCase
{
    private MidtransService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $config = new Midtrans();
        $config->serverKey = 'unit-test-server-key';
        $config->clientKey = 'unit-test-client-key';
        $this->service = new MidtransService($config);
    }

    public function testMatchesExactPaymentReferenceAndAmount(): void
    {
        $payment = [
            'reference_no' => 'ORD-INV-1001-abc123',
            'amount'       => '275000.00',
        ];

        $this->assertTrue($this->service->matchesPayment($payment, 'ORD-INV-1001-abc123', '275000.00'));
        $this->assertFalse($this->service->matchesPayment($payment, 'ORD-INV-1002-abc123', '275000.00'));
        $this->assertFalse($this->service->matchesPayment($payment, 'ORD-INV-1001-abc123', '275001.00'));
        $this->assertFalse($this->service->matchesPayment($payment, 'ORD-INV-1001-abc123', '2.75e5'));
    }

    public function testMatchesGatewayGrossAmountAfterPaymentIsAllocated(): void
    {
        $payment = [
            'reference_no'  => 'ORD-INV-1001-abc123',
            'amount'        => '225000.00',
            'gateway_amount'=> '275000.00',
        ];

        $this->assertTrue($this->service->matchesPayment($payment, 'ORD-INV-1001-abc123', '275000.00'));
        $this->assertFalse($this->service->matchesPayment($payment, 'ORD-INV-1001-abc123', '225000.00'));
    }

    public function testVerifySignatureUsesConstantTimeComparison(): void
    {
        $signature = hash('sha512', 'ORD-1' . '200' . '275000.00' . 'unit-test-server-key');

        $this->assertTrue($this->service->verifySignature('ORD-1', '200', '275000.00', $signature));
        $this->assertFalse($this->service->verifySignature('ORD-1', '201', '275000.00', $signature));
    }
}
