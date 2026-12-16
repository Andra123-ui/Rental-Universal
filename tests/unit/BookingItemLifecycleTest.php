<?php

use App\Libraries\BookingItemLifecycle;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class BookingItemLifecycleTest extends CIUnitTestCase
{
    public function testFirstPickupMovesBookingOngoingWithoutAdvancingOtherItems(): void
    {
        $result = BookingItemLifecycle::summarize(
            [
                ['id' => 10, 'status' => 'RESERVED'],
                ['id' => 11, 'status' => 'RESERVED'],
            ],
            [['booking_item_id' => 10, 'handover_type' => 'PICKUP']],
            'CONFIRMED'
        );

        $this->assertSame('ONGOING', $result['status']);
        $this->assertSame('ONGOING', $result['items'][10]['status']);
        $this->assertSame('CONFIRMED', $result['items'][11]['status']);
    }

    public function testLaterItemCanBePickedUpAfterBookingIsAlreadyOngoing(): void
    {
        $result = BookingItemLifecycle::summarize(
            [
                ['id' => 10, 'status' => 'RESERVED'],
                ['id' => 11, 'status' => 'RESERVED'],
            ],
            [['booking_item_id' => 10, 'handover_type' => 'PICKUP']],
            'ONGOING'
        );

        $this->assertSame('ONGOING', $result['status']);
        $this->assertTrue($result['items'][10]['picked_up']);
        $this->assertFalse($result['items'][11]['picked_up']);
        $this->assertSame('CONFIRMED', $result['items'][11]['status']);
    }

    public function testPickupAndReturnActionsCannotBeRepeatedOrRunOutOfOrder(): void
    {
        $result = BookingItemLifecycle::summarize(
            [['id' => 10, 'status' => 'RESERVED']],
            [],
            'CONFIRMED'
        );
        $confirmedItem = $result['items'][10];
        $pickedUpItem = ['picked_up' => true, 'returned' => false];
        $returnedItem = ['picked_up' => true, 'returned' => true];

        $this->assertTrue(BookingItemLifecycle::allows($confirmedItem, 'CONFIRMED', 'PICKUP'));
        $this->assertFalse(BookingItemLifecycle::allows($confirmedItem, 'CONFIRMED', 'RETURN'));
        $this->assertFalse(BookingItemLifecycle::allows($pickedUpItem, 'ONGOING', 'PICKUP'));
        $this->assertTrue(BookingItemLifecycle::allows($pickedUpItem, 'ONGOING', 'RETURN'));
        $this->assertFalse(BookingItemLifecycle::allows($returnedItem, 'ONGOING', 'RETURN'));
    }

    public function testBookingCompletesOnlyWhenEveryActiveItemWasReturned(): void
    {
        $result = BookingItemLifecycle::summarize(
            [
                ['id' => 10, 'status' => 'RESERVED'],
                ['id' => 11, 'status' => 'RESERVED'],
                ['id' => 12, 'status' => 'CANCELLED'],
            ],
            [
                ['booking_item_id' => 10, 'handover_type' => 'PICKUP'],
                ['booking_item_id' => 10, 'handover_type' => 'RETURN'],
                ['booking_item_id' => 11, 'handover_type' => 'PICKUP'],
            ],
            'ONGOING'
        );

        $this->assertSame('ONGOING', $result['status']);

        $result = BookingItemLifecycle::summarize(
            [
                ['id' => 10, 'status' => 'RESERVED'],
                ['id' => 11, 'status' => 'RESERVED'],
                ['id' => 12, 'status' => 'CANCELLED'],
            ],
            [
                ['booking_item_id' => 10, 'handover_type' => 'PICKUP'],
                ['booking_item_id' => 10, 'handover_type' => 'RETURN'],
                ['booking_item_id' => 11, 'handover_type' => 'PICKUP'],
                ['booking_item_id' => 11, 'handover_type' => 'RETURN'],
            ],
            'ONGOING'
        );

        $this->assertSame('COMPLETED', $result['status']);
        $this->assertCount(2, $result['items']);
    }

    public function testLegacyBookingStatusProvidesFallbackWhenNoItemEventsExist(): void
    {
        $ongoing = BookingItemLifecycle::summarize(
            [['id' => 10, 'status' => 'RESERVED']],
            [],
            'ONGOING'
        );
        $completed = BookingItemLifecycle::summarize(
            [['id' => 10, 'status' => 'RESERVED']],
            [],
            'COMPLETED'
        );

        $this->assertSame('ONGOING', $ongoing['items'][10]['status']);
        $this->assertSame('COMPLETED', $completed['items'][10]['status']);
    }
}
