<?php

namespace App\Support;

final class VatInventoryValue
{
    public static function hasActualCost(object $stock): bool
    {
        return $stock->actual_cost_price !== null && (float) $stock->actual_cost_price > 0;
    }

    public static function quantity(object $stock): float
    {
        return max(0, (float) $stock->quantity);
    }

    public static function actual(object $stock): float
    {
        return self::hasActualCost($stock) ? self::quantity($stock) * (float) $stock->actual_cost_price : 0.0;
    }

    public static function combined(object $stock): float
    {
        $unitValue = self::hasActualCost($stock) ? (float) $stock->actual_cost_price : (float) $stock->purchase_rate;
        return self::quantity($stock) * $unitValue;
    }

    public static function rateBased(object $stock): float
    {
        return self::quantity($stock) * (float) $stock->purchase_rate;
    }

    public static function totals(iterable $stocks): array
    {
        $actual = 0.0;
        $combined = 0.0;
        $rateBased = 0.0;
        foreach ($stocks as $stock) {
            $actual += self::actual($stock);
            $combined += self::combined($stock);
            $rateBased += self::rateBased($stock);
        }
        return ['actual' => $actual, 'combined' => $combined, 'rate_based' => $rateBased];
    }
}
