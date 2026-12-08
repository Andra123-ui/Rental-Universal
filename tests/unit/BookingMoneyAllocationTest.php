<?php

use App\Libraries\BookingMoney;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class BookingMoneyAllocationTest extends CIUnitTestCase
{
    public function testMidtransAmountIsSplitIntoDepositAndRentalComponents(): void
    {
        $split = BookingMoney::splitDepositPayment(275000, 75000);

        $this->assertSame(200000.0, $split['rental']);
        $this->assertSame(75000.0, $split['deposit']);
        $this->assertSame(275000.0, $split['rental'] + $split['deposit']);
    }

    public function testAllocationNeverExceedsDepositOutstandingOrPaymentAmount(): void
    {
        $onlyDeposit = BookingMoney::splitDepositPayment(50000, 80000);
        $noDepositDue = BookingMoney::splitDepositPayment(50000, 0);

        $this->assertSame(['rental' => 0.0, 'deposit' => 50000.0], $onlyDeposit);
        $this->assertSame(['rental' => 50000.0, 'deposit' => 0.0], $noDepositDue);
    }
}
