<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class VatStock extends Model
{
    use SoftDeletes;
    use Concerns\HasUppercaseUnit;
    protected $fillable = ['firm_id','item_name','category_id','hs_code','unit','quantity','purchase_rate','actual_cost_price','sale_rate','reorder_level','notes'];
    protected $casts = ['quantity'=>'decimal:3','purchase_rate'=>'decimal:2','actual_cost_price'=>'decimal:2','sale_rate'=>'decimal:2','reorder_level'=>'decimal:3'];
    public function movements() { return $this->hasMany(VatStockMovement::class); }
    public function firm() { return $this->belongsTo(VatFirm::class, 'firm_id'); }
    public function category() { return $this->belongsTo(ItemCategory::class); }
    public function categories() { return $this->belongsToMany(ItemCategory::class, 'vat_stock_category'); }
}
