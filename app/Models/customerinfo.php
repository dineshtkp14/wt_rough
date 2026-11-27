<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class customerinfo extends Model
{
    use HasFactory;

    protected $casts = [
        'is_safe_customer' => 'boolean',
    ];
    //added after
    public function customerledgerdetails()
    {
        return $this->hasMany(customerledgerdetails::class, 'customerid', 'id');
    }
}
