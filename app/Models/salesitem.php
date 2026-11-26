<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class salesitem extends Model
{
    use HasFactory;
    use Concerns\HasUppercaseUnit;

    public function product()
    {
        return $this->belongsTo(Item::class, 'itemid');
    }

    public function item()
    {
        return $this->belongsTo(item::class, 'itemid');
    }
}
