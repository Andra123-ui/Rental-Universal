<?php

namespace App\Libraries;

final class BookingDateRange
{
    private const CALENDAR_UNITS = ['DAY', 'FULL_DAY', 'NIGHT'];

    public static function normalize(array $product, string $startAt, string $endAt): array
    {
        $pricingUnit = strtoupper((string) ($product['pricing_unit'] ?? 'DAY'));
        if (!in_array($pricingUnit, self::CALENDAR_UNITS, true)) {
            return [$startAt, $endAt];
        }

        $startTimestamp = strtotime($startAt);
        $endTimestamp = strtotime($endAt);
        if ($startTimestamp === false || $endTimestamp === false || $endTimestamp <= $startTimestamp) {
            return [$startAt, $endAt];
        }

        $startDate = date('Y-m-d', $startTimestamp);
        $endDate = date('Y-m-d', $endTimestamp);
        if ($endDate <= $startDate) {
            $endDate = date('Y-m-d', strtotime($startDate . ' +1 day'));
        }

        return [$startDate . ' 00:00:00', $endDate . ' 00:00:00'];
    }

    public static function normalizeInclusive(array $product, string $startAt, string $endAt): array
    {
        $pricingUnit = strtoupper((string) ($product['pricing_unit'] ?? 'DAY'));
        if (!in_array($pricingUnit, self::CALENDAR_UNITS, true)) {
            return [$startAt, $endAt];
        }

        $startTimestamp = strtotime($startAt);
        $endTimestamp = strtotime($endAt);
        if ($startTimestamp === false || $endTimestamp === false) {
            return [$startAt, $endAt];
        }

        $startDate = date('Y-m-d', $startTimestamp);
        $endDate = date('Y-m-d', $endTimestamp);
        if ($endDate < $startDate) {
            return [$startAt, $endAt];
        }

        $endDate = date('Y-m-d', strtotime($endDate . ' +1 day'));
        return [$startDate . ' 00:00:00', $endDate . ' 00:00:00'];
    }
}
