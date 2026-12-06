<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItemCategory extends Model
{
    protected $fillable = ['name'];

    public function priceItems()
    {
        return $this->hasMany(pricelist::class, 'category_id');
    }
}
