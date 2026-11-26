<?php

namespace App\Models\Concerns;

use App\Support\UnitNormalizer;

trait HasUppercaseUnit
{
    public function setUnitAttribute($value): void
    {
        $this->attributes['unit'] = UnitNormalizer::normalize($value);
    }
}
