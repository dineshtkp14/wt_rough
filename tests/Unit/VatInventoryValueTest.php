<?php

namespace Tests\Unit;

use App\Support\VatInventoryValue;
use PHPUnit\Framework\TestCase;

final class VatInventoryValueTest extends TestCase
{
    public function test_mixed_actual_and_missing_costs_are_counted_once(): void
    {
        $totals=VatInventoryValue::totals([
            (object)['quantity'=>2,'actual_cost_price'=>10,'purchase_rate'=>12],
            (object)['quantity'=>3,'actual_cost_price'=>null,'purchase_rate'=>20],
            (object)['quantity'=>4,'actual_cost_price'=>0,'purchase_rate'=>5],
        ]);

        self::assertSame(20.0,$totals['actual']);
        self::assertSame(100.0,$totals['combined']);
        self::assertSame(104.0,$totals['rate_based']);
    }

    public function test_zero_quantity_does_not_create_inventory_value(): void
    {
        $totals=VatInventoryValue::totals([(object)['quantity'=>0,'actual_cost_price'=>99,'purchase_rate'=>120]]);
        self::assertSame(['actual'=>0.0,'combined'=>0.0,'rate_based'=>0.0],$totals);
    }
}
