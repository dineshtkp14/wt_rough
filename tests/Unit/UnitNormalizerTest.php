<?php

namespace Tests\Unit;

use App\Support\UnitNormalizer;
use PHPUnit\Framework\TestCase;

final class UnitNormalizerTest extends TestCase
{
    public function test_units_are_trimmed_and_uppercased(): void
    {
        self::assertSame('PCS', UnitNormalizer::normalize(' pcs '));
        self::assertSame('KG', UnitNormalizer::normalize('kg'));
    }
}
