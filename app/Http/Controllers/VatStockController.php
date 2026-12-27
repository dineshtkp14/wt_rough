<?php
namespace App\Http\Controllers;
use App\Models\VatFirm;
use App\Models\VatStock;
use App\Models\VatStockMovement;
use App\Models\ItemCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\UnitNormalizer;
use App\Support\VatStockPermission;
use Barryvdh\DomPDF\Facade\Pdf;
class VatStockController extends Controller
{
    public function __construct(){ $this->middleware('auth'); }
    public function openingCreate(){
        $firm=VatFirm::find(session('vat_firm_id'));
        if(!$firm)return redirect()->route('vat-system.firm.select',['next'=>'stock']);
        return view('vat-system.stock.opening',compact('firm'));
    }
    public function openingIndex(){
        $firm=VatFirm::find(session('vat_firm_id'));
        if(!$firm)return redirect()->route('vat-system.firm.select',['next'=>'stock']);
        $openingMovements=VatStockMovement::with('stock')->where('movement_type','opening_stock')->whereHas('stock',fn($q)=>$q->where('firm_id',$firm->id))->latest()->get();
        return view('vat-system.stock.opening-index',compact('firm','openingMovements'));
    }
    public function openingStore(Request $request){
        $entries=$request->input('entries',[]); foreach($entries as $index=>$entry){if(is_array($entry)&&array_key_exists('unit',$entry))$entries[$index]['unit']=UnitNormalizer::normalize($entry['unit']);} $request->merge(['entries'=>$entries]);
        $firm=VatFirm::find(session('vat_firm_id'));
        if(!$firm)return redirect()->route('vat-system.firm.select',['next'=>'stock']);
        $data=$request->validate([
            'entries'=>'required|array|min:1',
            'entries.*.item_name'=>'required|string|max:200',
            'entries.*.hs_code'=>'nullable|string|max:50',
            'entries.*.unit'=>'required|string|max:30',
            'entries.*.quantity'=>'required|numeric|gt:0',
            'entries.*.purchase_rate'=>'nullable|numeric|min:0',
            'entries.*.sale_rate'=>'nullable|numeric|min:0',
            'entries.*.reorder_level'=>'nullable|numeric|min:0',
            'entries.*.notes'=>'nullable|string|max:500',
        ]);
        DB::transaction(function()use($firm,$data){
            foreach($data['entries'] as $entry){
                $stock=VatStock::firstOrNew(['firm_id'=>$firm->id,'item_name'=>trim($entry['item_name']),'unit'=>trim($entry['unit'])]);
                $before=(float)($stock->exists?$stock->quantity:0);
                $qty=(float)$entry['quantity'];
                $purchaseRate=$entry['purchase_rate'] !== null ? (float)$entry['purchase_rate'] : (float)($stock->purchase_rate ?? 0);
                $oldActualCost=(float)($stock->actual_cost_price ?? $stock->purchase_rate ?? 0);
                $actualCost=$before+$qty>0 ? (($before*$oldActualCost)+($qty*$purchaseRate))/($before+$qty) : 0;
                $stock->fill([
                    'firm_id'=>$firm->id,'item_name'=>trim($entry['item_name']),'hs_code'=>trim((string)($entry['hs_code']??'')) ?: ($stock->hs_code ?? null),'unit'=>trim($entry['unit']),
                    'quantity'=>$before+$qty,'purchase_rate'=>$purchaseRate,'actual_cost_price'=>round($actualCost,2),
                    'sale_rate'=>$entry['sale_rate'] !== null ? (float)$entry['sale_rate'] : (float)($stock->sale_rate ?? 0),
                    'reorder_level'=>$entry['reorder_level'] !== null ? (float)$entry['reorder_level'] : (float)($stock->reorder_level ?? 0),
                    'notes'=>$entry['notes']??null,
                ]);
                $stock->save();
                $stock->movements()->create([
                    'movement_type'=>'opening_stock','quantity'=>$qty,'rate'=>$purchaseRate,
                    'reference'=>'Opening stock','notes'=>$entry['notes']??null,
                    'user_email'=>session('user_email')?:auth()->user()?->email,
                    'quantity_before'=>$before,'quantity_after'=>$before+$qty,
                ]);
            }
        });
        return redirect()->route('vat-system.stock.index')->with('success',count($data['entries']).' opening stock item(s) saved successfully.');
    }
    public function openingEdit(VatStockMovement $movement){
        $firm=VatFirm::find(session('vat_firm_id'));
        abort_unless($firm && $movement->movement_type==='opening_stock' && $movement->stock && (int)$movement->stock->firm_id===(int)$firm->id,404);
        return view('vat-system.stock.opening-edit',compact('firm','movement'));
    }
    public function openingUpdate(Request $request,VatStockMovement $movement){
        $request->merge(['unit'=>UnitNormalizer::normalize($request->input('unit'))]);
        $firm=VatFirm::find(session('vat_firm_id'));
        abort_unless($firm && $movement->movement_type==='opening_stock' && $movement->stock && (int)$movement->stock->firm_id===(int)$firm->id,404);
        $data=$request->validate([
            'item_name'=>'required|string|max:200',
            'hs_code'=>'nullable|string|max:50',
            'unit'=>'required|string|max:30',
            'quantity'=>'required|numeric|gt:0',
            'purchase_rate'=>'nullable|numeric|min:0',
            'sale_rate'=>'nullable|numeric|min:0',
            'reorder_level'=>'nullable|numeric|min:0',
            'notes'=>'nullable|string|max:500',
        ]);
        DB::transaction(function()use($movement,$data){
            $stock=$movement->stock()->lockForUpdate()->first();
            $oldQty=(float)$movement->quantity;
            $newQty=(float)$data['quantity'];
            $before=(float)$stock->quantity;
            $after=$before-$oldQty+$newQty;
            $stock->update([
                'item_name'=>trim($data['item_name']),
                'hs_code'=>trim((string)($data['hs_code']??'')) ?: null,
                'unit'=>trim($data['unit']),
                'quantity'=>$after,
                'purchase_rate'=>(float)($data['purchase_rate']??0),
                'actual_cost_price'=>(float)($data['purchase_rate']??0),
                'sale_rate'=>(float)($data['sale_rate']??0),
                'reorder_level'=>(float)($data['reorder_level']??0),
                'notes'=>$data['notes']??null,
            ]);
            $movement->update([
                'quantity'=>$newQty,
                'rate'=>(float)($data['purchase_rate']??0),
                'notes'=>$data['notes']??null,
                'quantity_before'=>$before-$oldQty,
                'quantity_after'=>$after,
            ]);
        });
        return redirect()->route('vat-system.stock.opening.create')->with('success','Opening stock updated successfully.');
    }
    public function edit(VatStock $stock){
        abort_unless(VatStockPermission::canCurrentUserEditDelete(), 403);
        abort_unless((int)$stock->firm_id === (int)session('vat_firm_id'), 404);
        $categories=ItemCategory::orderBy('name')->get();
        return view('vat-system.stock.edit', compact('stock','categories'));
    }
    public function update(Request $request, VatStock $stock){
        abort_unless(VatStockPermission::canCurrentUserEditDelete(), 403);
        $request->merge(['unit'=>UnitNormalizer::normalize($request->input('unit'))]);
        abort_unless((int)$stock->firm_id === (int)session('vat_firm_id'), 404);
        $data=$request->validate([
            'item_name'=>'required|string|max:200',
            'category_id'=>'nullable|integer|exists:item_categories,id',
            'hs_code'=>'nullable|string|max:50',
            'unit'=>'required|string|max:30',
            'purchase_rate'=>'nullable|numeric|min:0',
            'actual_cost_price'=>'nullable|numeric|min:0',
            'sale_rate'=>'nullable|numeric|min:0',
            'reorder_level'=>'nullable|numeric|min:0',
            'notes'=>'nullable|string|max:500',
        ]);
        $before=[
            'Item name'=>(string)$stock->item_name,
            'Category'=>(string)($stock->category?->name ?? ''),
            'HSN code'=>(string)($stock->hs_code??''),
            'Unit'=>(string)$stock->unit,
            'Purchase rate'=>(string)$stock->purchase_rate,
            'Actual cost price'=>(string)($stock->actual_cost_price ?? $stock->purchase_rate),
            'Sale rate'=>(string)$stock->sale_rate,
            'Reorder level'=>(string)$stock->reorder_level,
            'Notes'=>(string)($stock->notes??''),
        ];
        $after=[
            'Item name'=>trim($data['item_name']),
            'Category'=>(string)(ItemCategory::find($data['category_id'] ?? null)?->name ?? ''),
            'HSN code'=>trim((string)($data['hs_code']??'')),
            'Unit'=>trim($data['unit']),
            'Purchase rate'=>(string)($data['purchase_rate']??0),
            'Actual cost price'=>(string)($data['actual_cost_price']??0),
            'Sale rate'=>(string)($data['sale_rate']??0),
            'Reorder level'=>(string)($data['reorder_level']??0),
            'Notes'=>(string)($data['notes']??''),
        ];
        $changes=[];
        foreach($before as $label=>$oldValue){
            if($oldValue !== $after[$label]) $changes[]=$label.': "'.$oldValue.'" → "'.$after[$label].'"';
        }
        $stock->update([
            'item_name'=>$after['Item name'],
            'category_id'=>$data['category_id'] ?? null,
            'hs_code'=>$after['HSN code'] ?: null,
            'unit'=>$after['Unit'],
            'purchase_rate'=>(float)($data['purchase_rate']??0),
            'actual_cost_price'=>(float)($data['actual_cost_price'] ?? $stock->actual_cost_price ?? $stock->purchase_rate ?? 0),
            'sale_rate'=>(float)($data['sale_rate']??0),
            'reorder_level'=>(float)($data['reorder_level']??0),
            'notes'=>$data['notes']??null,
        ]);
        if($changes){
            $quantity=(float)$stock->quantity;
            $stock->movements()->create([
                'movement_type'=>'stock_details','quantity'=>0,'rate'=>(float)$stock->purchase_rate,
                'reference'=>'Stock item details updated','notes'=>implode('; ',$changes),
                'user_email'=>session('user_email')?:auth()->user()?->email,
                'quantity_before'=>$quantity,'quantity_after'=>$quantity,
            ]);
        }
        return redirect()->route('vat-system.stock.index')->with('success','Stock item updated successfully.');
    }
    public function bulkAssignCategories(Request $request){
        $firmId=(int)session('vat_firm_id');
        abort_unless($firmId,404);
        $data=$request->validate([
            'stock_ids'=>'required|array|min:1',
            'stock_ids.*'=>'integer|exists:vat_stocks,id',
            'category_ids'=>'required|array|min:1',
            'category_ids.*'=>'integer|exists:item_categories,id',
        ]);
        $stocks=VatStock::where('firm_id',$firmId)->whereIn('id',$data['stock_ids'])->get();
        abort_if($stocks->count() !== count(array_unique($data['stock_ids'])),422,'Some selected stock items are not available in this firm.');
        $categoryIds=array_values(array_unique(array_map('intval',$data['category_ids'])));
        DB::transaction(function() use ($stocks,$categoryIds){
            foreach($stocks as $stock){
                $stock->categories()->sync($categoryIds);
                $stock->update(['category_id'=>$categoryIds[0]]);
            }
        });
        return back()->with('success',count($stocks).' stock item(s) assigned to '.count($categoryIds).' categor'.(count($categoryIds)===1?'y':'ies').'.');
    }
    public function bulkUpdateCostPrices(Request $request){
        abort_unless(VatStockPermission::canCurrentUserEditDelete(),403);
        $data=$request->validate([
            'stock_ids'=>'required|array|min:1',
            'stock_ids.*'=>'integer|exists:vat_stocks,id',
            'actual_cost_price'=>'nullable|numeric|min:0',
            'cost_prices'=>'nullable|array',
            'cost_prices.*'=>'required|numeric|min:0',
        ]);
        $firmId=(int)session('vat_firm_id');
        abort_unless($firmId,404);
        $stocks=VatStock::where('firm_id',$firmId)->whereIn('id',$data['stock_ids'])->get();
        abort_if($stocks->count() !== count(array_unique($data['stock_ids'])),422,'Some selected stock items are not available in this firm.');
        $costPrices=$data['cost_prices'] ?? [];
        if(!$costPrices && array_key_exists('actual_cost_price',$data) && $data['actual_cost_price'] !== null){
            foreach($data['stock_ids'] as $stockId) $costPrices[$stockId]=(float)$data['actual_cost_price'];
        }
        $missing=array_diff(array_map('strval',$data['stock_ids']),array_map('strval',array_keys($costPrices)));
        abort_if($missing,422,'Enter an actual cost price for every selected stock item.');
        DB::transaction(function() use ($stocks,$costPrices){
            foreach($stocks as $stock){
                $cost=(float)$costPrices[$stock->id];
                $oldCost=(float)($stock->actual_cost_price ?? $stock->purchase_rate ?? 0);
                $stock->update(['actual_cost_price'=>$cost]);
                $stock->movements()->create([
                    'movement_type'=>'stock_details','quantity'=>0,'rate'=>$cost,
                    'reference'=>'Bulk cost price update',
                    'notes'=>'Actual cost price changed from '.number_format($oldCost,2,'.','').' to '.number_format($cost,2,'.',''),
                    'user_email'=>session('user_email')?:auth()->user()?->email,
                    'quantity_before'=>(float)$stock->quantity,'quantity_after'=>(float)$stock->quantity,
                ]);
            }
        });
        return back()->with('success',count($stocks).' stock item(s) cost price updated successfully.');
    }
    public function destroy(VatStock $stock){
        abort_unless(VatStockPermission::canCurrentUserEditDelete(), 403);
        abort_unless((int)$stock->firm_id === (int)session('vat_firm_id'), 404);
        DB::transaction(function () use ($stock) {
            $quantity = (float)$stock->quantity;
            $stock->movements()->create([
                'movement_type' => 'stock_deleted', 'quantity' => 0, 'rate' => 0,
                'reference' => 'Stock item deleted',
                'notes' => 'Stock item ' . $stock->item_name . ' was deleted from active inventory.',
                'user_email' => session('user_email') ?: auth()->user()?->email,
                'quantity_before' => $quantity, 'quantity_after' => $quantity,
            ]);
            $stock->delete();
        });
        return redirect()->route('vat-system.stock.index')->with('success','Stock item deleted. Its movement history was preserved.');
    }
    public function openingDestroy(VatStockMovement $movement){
        $firm=VatFirm::find(session('vat_firm_id'));
        abort_unless($firm && $movement->movement_type==='opening_stock' && $movement->stock && (int)$movement->stock->firm_id===(int)$firm->id,404);
        DB::transaction(function()use($movement){
            $stock=$movement->stock()->lockForUpdate()->first();
            if((float)$stock->quantity<(float)$movement->quantity){
                abort(422,'This opening stock cannot be deleted because some of its quantity has already been used.');
            }
            $before=(float)$stock->quantity;
            $after=$before-(float)$movement->quantity;
            $oldAverage=(float)($stock->actual_cost_price ?? $stock->purchase_rate ?? 0);
            $openingValue=(float)$movement->quantity*(float)($movement->rate ?? 0);
            $stock->update(['quantity'=>$after,'actual_cost_price'=>$after>0?round(max(0,(($before*$oldAverage)-$openingValue)/$after),2):0]);
            $movement->delete();
        });
        return redirect()->route('vat-system.stock.opening.create')->with('success','Opening stock deleted successfully.');
    }
    public function index(Request $request){$firm=VatFirm::find(session('vat_firm_id'));if(!$firm)return redirect()->route('vat-system.firm.select',['next'=>'stock']);$query=$this->stockQuery($request,$firm->id);$valuationStocks=(clone $query)->get(['quantity','actual_cost_price','purchase_rate']);$hasActualCost=fn($s)=>$s->actual_cost_price !== null && (float)$s->actual_cost_price > 0;$inventoryValue=$valuationStocks->sum(fn($s)=>$hasActualCost($s) ? max(0,(float)$s->quantity)*(float)$s->actual_cost_price : 0);$combinedInventoryValue=$valuationStocks->sum(fn($s)=>max(0,(float)$s->quantity)*(float)($hasActualCost($s) ? $s->actual_cost_price : $s->purchase_rate));$rateBasedInventoryValue=$valuationStocks->sum(fn($s)=>max(0,(float)$s->quantity)*(float)$s->purchase_rate);$stocks=$query->paginate(50)->withQueryString();$categories=ItemCategory::orderBy('name')->get();$canManageStock=VatStockPermission::canCurrentUserEditDelete();if($request->expectsJson())return response()->json(['total'=>$stocks->total(),'inventory_value'=>(float)$inventoryValue,'combined_inventory_value'=>(float)$combinedInventoryValue,'rate_based_inventory_value'=>(float)$rateBasedInventoryValue,'can_manage_stock'=>$canManageStock,'items'=>$stocks->getCollection()->map(fn($s)=>['id'=>$s->id,'item_name'=>$s->item_name,'category_names'=>$s->categories->pluck('name')->values(),'hs_code'=>$s->hs_code,'unit'=>$s->unit,'quantity'=>(float)$s->quantity,'purchase_rate'=>(float)$s->purchase_rate,'actual_cost_price'=>(float)($s->actual_cost_price ?? $s->purchase_rate),'stock_value'=>max(0,(float)$s->quantity)*(float)($s->actual_cost_price ?? $s->purchase_rate),'sale_rate'=>(float)$s->sale_rate,'reorder_level'=>(float)$s->reorder_level,'has_opening_stock'=>(bool)$s->has_opening_stock])]);return view('vat-system.stock.index',compact('stocks','firm','inventoryValue','combinedInventoryValue','rateBasedInventoryValue','categories','canManageStock'));}
    public function exportPdf(Request $request){$firm=VatFirm::find(session('vat_firm_id'));if(!$firm)return redirect()->route('vat-system.firm.select',['next'=>'stock']);$stocks=$this->stockExportQuery($request,$firm->id);return Pdf::loadView('vat-system.stock.pdf',compact('stocks','firm'))->setPaper('a4','landscape')->download('vat-stock-'.$firm->id.'.pdf');}
    public function exportExcel(Request $request){$firm=VatFirm::find(session('vat_firm_id'));if(!$firm)return redirect()->route('vat-system.firm.select',['next'=>'stock']);$stocks=$this->stockExportQuery($request,$firm->id);$html=view('vat-system.stock.excel',compact('stocks','firm'))->render();return response($html,200,['Content-Type'=>'application/vnd.ms-excel; charset=UTF-8','Content-Disposition'=>'attachment; filename="vat-stock-'.$firm->id.'.xls"']);}
    public function adjust(Request $request,VatStock $stock){abort_unless((int)$stock->firm_id===(int)session('vat_firm_id'),404);$data=$request->validate(['type'=>'required|in:in,out','quantity'=>'required|numeric|gt:0','rate'=>'nullable|numeric|min:0','notes'=>'nullable|string|max:500']);if($data['type']==='out'&&$stock->quantity<$data['quantity'])return back()->withErrors(['quantity'=>'Insufficient stock. Available: '.$stock->quantity]);DB::transaction(function()use($stock,$data){$qty=(float)$data['quantity'];$before=(float)$stock->quantity;$after=$before+($data['type']==='in'?$qty:-$qty);$updates=['quantity'=>$after];if($data['type']==='in'&&$after>0){$old=(float)($stock->actual_cost_price??$stock->purchase_rate??0);$rate=(float)($data['rate']??0);$updates['actual_cost_price']=round((($before*$old)+($qty*$rate))/$after,2);}$stock->update($updates);$stock->movements()->create(['movement_type'=>$data['type']==='out'?'adjustment_out':'adjustment_in','quantity'=>$qty,'rate'=>$data['rate']??0,'reference'=>'Manual adjustment','notes'=>$data['notes']??null,'user_email'=>session('user_email')?:auth()->user()?->email,'quantity_before'=>$before,'quantity_after'=>$after]);});return back()->with('success','Stock adjustment saved and recorded.');}
    public function audit(){
        abort_unless(auth()->user()?->isAdmin(), 403);
        $firmId=(int)session('vat_firm_id');
        abort_unless($firmId,404);
        $search=trim((string)request('search'));
        $query=VatStock::withTrashed()->where('firm_id',$firmId)->whereNotNull('deleted_at')->when($search!=='',fn($q)=>$q->where(function($q)use($search){$q->where('item_name','like','%'.$search.'%')->orWhere('unit','like','%'.$search.'%');}))->withCount('movements')->latest('deleted_at');
        if(request()->expectsJson()) return response()->json(['total'=>(clone $query)->count(),'items'=>$query->limit(100)->get()->map(fn($stock)=>['id'=>$stock->id,'item_name'=>$stock->item_name,'unit'=>$stock->unit,'quantity'=>(float)$stock->quantity,'deleted_at'=>$stock->deleted_at?->format('Y-m-d H:i'),'movements'=>$stock->movements_count,'history_url'=>route('vat-system.stock.history',$stock->id)])]);
        $deletedStocks=$query->paginate(30)->withQueryString();
        return view('vat-system.stock.audit',compact('deletedStocks'));
    }
    public function history($stock){
        $stock=VatStock::withTrashed()->findOrFail($stock);
        abort_unless((int)$stock->firm_id===(int)session('vat_firm_id'),404);
        $movements=$stock->movements()->latest()->paginate(30);
        return view('vat-system.stock.history',compact('stock','movements'));
    }
    private function stockExportQuery(Request $request,int $firmId){
        $stocks=$this->stockQuery($request,$firmId)->with('movements')->get();
        return $stocks->each(function($stock){
            $movements=$stock->movements;
            $isOut=fn($movement)=>str_contains($movement->movement_type,'out')||in_array($movement->movement_type,['sale','purchase_reversal'],true);
            $stock->movement_count=$movements->count();
            $stock->movement_in=$movements->reject($isOut)->sum('quantity');
            $stock->movement_out=$movements->filter($isOut)->sum('quantity');
            $last=$movements->sortByDesc('created_at')->first();
            $stock->last_movement=$last?->created_at;
            $stock->last_movement_type=$last?->movement_type;
        });
    }
    private function stockQuery(Request $request,int $firmId){$sort=$request->query('sort','newest')==='oldest'?'asc':'desc';$search=trim((string)$request->query('search'));$categoryIds=array_values(array_filter(array_map('intval',(array)$request->query('category',[]))));return VatStock::where('firm_id',$firmId)->with(['categories:id,name'])->withExists(['movements as has_opening_stock'=>fn($q)=>$q->where('movement_type','opening_stock')])->when($search!=='',function($q)use($search){if($search==='-')$q->where('quantity','<',0);else $q->where('item_name','like','%'.$search.'%');})->when($categoryIds,fn($q)=>$q->whereHas('categories',fn($categories)=>$categories->whereIn('item_categories.id',$categoryIds)))->when($request->query('status')==='out',fn($q)=>$q->where('quantity','<=',0))->when($request->query('status')==='low',fn($q)=>$q->where(fn($low)=>$low->where('quantity','<',0)->orWhere(fn($normal)=>$normal->where('reorder_level','>',0)->whereColumn('quantity','<=','reorder_level'))))->when($request->query('status')==='opening',fn($q)=>$q->whereHas('movements',fn($movement)=>$movement->where('movement_type','opening_stock')))->orderBy('created_at',$sort)->orderBy('id',$sort);}
}
