<?php

namespace App\Libraries;

final class BookingItemLifecycle
{
    public static function nextAction(array $state, string $bookingStatus): ?string
    {
        if (in_array($bookingStatus, ['CONFIRMED', 'ONGOING'], true) && empty($state['picked_up'])) {
            return 'PICKUP';
        }
        if ($bookingStatus === 'ONGOING' && !empty($state['picked_up']) && empty($state['returned'])) {
            return 'RETURN';
        }
        return null;
    }

    public static function allows(array $state, string $bookingStatus, string $type): bool
    {
        return self::nextAction($state, $bookingStatus) === $type;
    }

    /**
     * Derive per-item progress and the booking's aggregate status from handover records.
     *
     * @return array{items: array<int, array>, status: string}
     */
    public static function summarize(array $items, array $events, string $bookingStatus): array
    {
        $progress = [];
        foreach ($items as $item) {
            if (($item['status'] ?? '') === 'CANCELLED') {
                continue;
            }

            $itemId = (int) $item['id'];
            $progress[$itemId] = [
                'picked_up' => false,
                'returned'  => false,
            ];
        }

        $hasItemEvents = false;
        foreach ($events as $event) {
            $itemId = (int) ($event['booking_item_id'] ?? 0);
            if (!isset($progress[$itemId])) {
                continue;
            }

            $type = strtoupper((string) ($event['handover_type'] ?? ''));
            if ($type === 'PICKUP') {
                $progress[$itemId]['picked_up'] = true;
                $hasItemEvents = true;
            } elseif ($type === 'RETURN') {
                $progress[$itemId]['picked_up'] = true;
                $progress[$itemId]['returned'] = true;
                $hasItemEvents = true;
            }
        }

        if (!$hasItemEvents && in_array($bookingStatus, ['ONGOING', 'COMPLETED'], true)) {
            foreach ($progress as &$state) {
                $state['picked_up'] = true;
                $state['returned'] = $bookingStatus === 'COMPLETED';
            }
            unset($state);
        }

        $anyPickedUp = false;
        $allReturned = $progress !== [];
        foreach ($progress as &$state) {
            $state['status'] = $state['returned']
                ? 'COMPLETED'
                : ($state['picked_up']
                    ? 'ONGOING'
                    : (in_array($bookingStatus, ['PENDING', 'CANCELLED', 'EXPIRED'], true) ? $bookingStatus : 'CONFIRMED'));
            $anyPickedUp = $anyPickedUp || $state['picked_up'];
            $allReturned = $allReturned && $state['returned'];
        }
        unset($state);

        if (!in_array($bookingStatus, ['CANCELLED', 'EXPIRED'], true)) {
            if ($allReturned) {
                $bookingStatus = 'COMPLETED';
            } elseif ($anyPickedUp) {
                $bookingStatus = 'ONGOING';
            } elseif ($bookingStatus !== 'PENDING') {
                $bookingStatus = 'CONFIRMED';
            }
        }

        return [
            'items'  => $progress,
            'status' => $bookingStatus,
        ];
    }
}
