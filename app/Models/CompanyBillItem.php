<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CompanyBillItem extends Model
{
    use Concerns\HasUppercaseUnit;
    protected $fillable = ['item_name','hs_code','unit','quantity','rate','actual_cost_price','is_taxable'];
    protected $casts = ['quantity' => 'decimal:3', 'rate' => 'decimal:2', 'actual_cost_price' => 'decimal:2', 'is_taxable' => 'boolean'];
    public function companyBill() { return $this->belongsTo(CompanyBill::class); }
}
