<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CreditnotesSalesitem extends Model
{
    use HasFactory;
    use Concerns\HasUppercaseUnit;
    protected $table = 'creditnotes_salesitems';

}
