<?php

namespace App\Libraries;

use InvalidArgumentException;

final class BookingFulfillmentAssignment
{
    public static function forItem(int $bookingId, int $itemId, array $item): ?array
    {
        $method = strtoupper(trim((string) ($item['fulfillment_method'] ?? '')));
        if ($method === 'SELF_PICKUP') {
            return null;
        }

        switch ($method) {
            case 'DELIVERY':
                $type = 'DELIVERY';
                $locationLabel = 'Alamat antar';
                break;
            case 'ONSITE':
            case 'SERVICE':
                $type = 'TECHNICIAN';
                $locationLabel = 'Lokasi layanan';
                break;
            default:
                throw new InvalidArgumentException('Metode fulfillment item tidak dikenal.');
        }

        $startAt = trim((string) ($item['start_at'] ?? ''));
        $endAt = trim((string) ($item['end_at'] ?? ''));
        $startTimestamp = strtotime($startAt);
        $endTimestamp = strtotime($endAt);
        if ($startTimestamp === false || $endTimestamp === false || $endTimestamp <= $startTimestamp) {
            throw new InvalidArgumentException('Jadwal item untuk tugas fulfillment tidak valid.');
        }

        $address = trim((string) ($item['pickup_address'] ?? ''));

        return [
            'booking_id' => $bookingId,
            'booking_item_id' => $itemId,
            'assignment_type' => $type,
            'user_id' => null,
            'resource_id' => null,
            'assignee_name_snapshot' => 'Belum ditugaskan',
            'start_at' => $startAt,
            'end_at' => $endAt,
            'status' => 'PLANNED',
            'notes' => $address === '' ? null : $locationLabel . ': ' . $address,
        ];
    }
}
