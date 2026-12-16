<?php

use App\Libraries\BookingDateRange;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class BookingDateRangeTest extends CIUnitTestCase
{
    public function testCalendarRentalKeepsAnEndDateSeveralDaysAfterStart(): void
    {
        $range = BookingDateRange::normalize(
            ['pricing_unit' => 'DAY'],
            '2026-12-11 00:00:00',
            '2026-12-14 00:00:00'
        );

        $this->assertSame(['2026-12-11 00:00:00', '2026-12-14 00:00:00'], $range);
    }

    public function testSameDateCalendarRentalEndsAtTheFollowingMidnight(): void
    {
        $range = BookingDateRange::normalize(
            ['pricing_unit' => 'FULL_DAY'],
            '2026-12-11 00:00:00',
            '2026-12-11 23:59:59'
        );

        $this->assertSame(['2026-12-11 00:00:00', '2026-12-12 00:00:00'], $range);

        $inclusiveRange = BookingDateRange::normalizeInclusive(
            ['pricing_unit' => 'DAY'],
            '2026-12-11 00:00:00',
            '2026-12-11 00:00:00'
        );
        $this->assertSame(['2026-12-11 00:00:00', '2026-12-12 00:00:00'], $inclusiveRange);
    }

    public function testBackofficeInclusiveEndDateKeepsSeveralDays(): void
    {
        $range = BookingDateRange::normalizeInclusive(
            ['pricing_unit' => 'NIGHT'],
            '2026-12-11 00:00:00',
            '2026-12-13 00:00:00'
        );

        $this->assertSame(['2026-12-11 00:00:00', '2026-12-14 00:00:00'], $range);
    }

    public function testInvalidRangeAndNonCalendarPricingRemainUnchanged(): void
    {
        $invalid = ['2026-12-11 00:00:00', '2026-12-10 00:00:00'];
        $hourly = ['2026-12-11 09:00:00', '2026-12-11 11:00:00'];

        $this->assertSame($invalid, BookingDateRange::normalize(['pricing_unit' => 'DAY'], ...$invalid));
        $this->assertSame($invalid, BookingDateRange::normalizeInclusive(['pricing_unit' => 'DAY'], ...$invalid));
        $this->assertSame($hourly, BookingDateRange::normalize(['pricing_unit' => 'HOUR'], ...$hourly));
    }
}
