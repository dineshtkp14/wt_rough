<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class pricelist extends Model
{
    use HasFactory;
    use Concerns\HasUppercaseUnit;

    public function itemCategory()
    {
        return $this->belongsTo(ItemCategory::class, 'category_id');
    }
}
