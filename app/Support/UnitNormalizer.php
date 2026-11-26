<?php

namespace App\Support;

final class UnitNormalizer
{
    public static function normalize($value): string
    {
        return strtoupper(trim((string) $value));
    }
}
