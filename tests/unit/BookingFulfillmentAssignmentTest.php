<?php

use App\Libraries\BookingFulfillmentAssignment;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class BookingFulfillmentAssignmentTest extends CIUnitTestCase
{
    public function testDeliveryCreatesAnUnassignedTaskForThatItemsScheduleAndAddress(): void
    {
        $assignment = BookingFulfillmentAssignment::forItem(21, 34, [
            'fulfillment_method' => 'DELIVERY',
            'start_at' => '2026-12-11 09:00:00',
            'end_at' => '2026-12-13 18:00:00',
            'pickup_address' => 'Jl. Merdeka No. 10',
        ]);

        $this->assertSame(21, $assignment['booking_id']);
        $this->assertSame(34, $assignment['booking_item_id']);
        $this->assertSame('DELIVERY', $assignment['assignment_type']);
        $this->assertNull($assignment['user_id']);
        $this->assertNull($assignment['resource_id']);
        $this->assertSame('Belum ditugaskan', $assignment['assignee_name_snapshot']);
        $this->assertSame('2026-12-11 09:00:00', $assignment['start_at']);
        $this->assertSame('2026-12-13 18:00:00', $assignment['end_at']);
        $this->assertSame('PLANNED', $assignment['status']);
        $this->assertSame('Alamat antar: Jl. Merdeka No. 10', $assignment['notes']);
    }

    public function testSelfPickupDoesNotCreateAnAutomaticTask(): void
    {
        $assignment = BookingFulfillmentAssignment::forItem(21, 34, [
            'fulfillment_method' => 'SELF_PICKUP',
            'start_at' => '2026-12-11 09:00:00',
            'end_at' => '2026-12-11 18:00:00',
        ]);

        $this->assertNull($assignment);
    }

    public function testOnsiteServiceCreatesAPlannedTechnicianVisit(): void
    {
        $assignment = BookingFulfillmentAssignment::forItem(21, 34, [
            'fulfillment_method' => 'ONSITE',
            'start_at' => '2026-12-11 09:00:00',
            'end_at' => '2026-12-11 11:00:00',
            'pickup_address' => 'Jl. Merdeka No. 10',
        ]);

        $this->assertSame('TECHNICIAN', $assignment['assignment_type']);
        $this->assertSame('PLANNED', $assignment['status']);
        $this->assertSame('Lokasi layanan: Jl. Merdeka No. 10', $assignment['notes']);
    }

    public function testUnknownFulfillmentMethodIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        BookingFulfillmentAssignment::forItem(21, 34, [
            'fulfillment_method' => 'UNKNOWN',
            'start_at' => '2026-12-11 09:00:00',
            'end_at' => '2026-12-11 11:00:00',
        ]);
    }
}
