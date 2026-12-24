<?php
namespace App\Http\Controllers;
use App\Models\CompanyBill;
use App\Models\VatSupplier;
use App\Models\VatStock;
use App\Models\ItemCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Carbon;
use App\Support\UnitNormalizer;
class CompanyBillController extends Controller
{
    public function __construct() { $this->middleware('auth'); }
    public function index(Request $request)
    {
        $firm = $this->firm();
        if (!$firm) return redirect()->route('vat-system.firm.select', ['next' => 'purchase']);
        $search = trim((string) $request->query('search'));
        $bsMonth = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('bs_month')) ? $request->query('bs_month') : '';
        $bsMonthRange = $this->bsMonthRange($bsMonth);
        $bsFrom = preg_match('/^\d{4}-\d{1,2}-\d{1,2}$/', (string) $request->query('bs_from')) ? $request->query('bs_from') : '';
        $bsTo = preg_match('/^\d{4}-\d{1,2}-\d{1,2}$/', (string) $request->query('bs_to')) ? $request->query('bs_to') : '';
        $bsDateRange = $this->bsDateRange($bsFrom, $bsTo);
        $query = CompanyBill::where('firm_id', $firm->id)->with(['items', 'supplier'])
            ->when($search !== '', fn($q) => $q->where(function ($q) use ($search) {
                $q->where('bill_no', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('company_vat_no', 'like', "%{$search}%")
                    ->orWhere('company_pan_no', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn($q) => $q->where('name', 'like', "%{$search}%"));
            }))
            ->when($bsMonthRange, fn($q) => $q->whereBetween('bill_date', $bsMonthRange))
            ->when($bsDateRange, fn($q) => $q->whereBetween('bill_date', $bsDateRange))
            ->latest('bill_date')->latest('id');

        if ($request->expectsJson()) {
            return response()->json([
                'items' => $query->limit(100)->get()->map(fn($bill) => [
                    'id' => $bill->id, 'bill_no' => $bill->bill_no,
                    'date' => $bill->bill_date->format('Y-m-d'),
                    'supplier_id' => $bill->supplier_id, 'company_name' => $bill->company_name,
                    'vat_pan' => $bill->company_vat_no ?: ($bill->company_pan_no ?: '-'),
                    'total' => $bill->items->sum(fn($i) => (float)$i->quantity * (float)$i->rate),
                    'taxable' => $bill->items->where('is_taxable', true)->sum(fn($i) => (float)$i->quantity * (float)$i->rate),
                    'show_url' => route('vat-system.company-bills.show', $bill),
                    'edit_url' => route('vat-system.company-bills.edit', $bill),
                ]),
                'total' => $query->count(),
            ]);
        }

        $summaryBills = (clone $query)->get();
        $taxableTotal = $summaryBills->sum(fn ($bill) => $bill->items->where('is_taxable', true)->sum(fn ($item) => (float) $item->quantity * (float) $item->rate));
        $grandTotal = $summaryBills->sum(fn ($bill) => $bill->items->sum(fn ($item) => (float) $item->quantity * (float) $item->rate) + round($bill->items->where('is_taxable', true)->sum(fn ($item) => (float) $item->quantity * (float) $item->rate) * .13, 2));
        $bills = $query->paginate(15)->withQueryString();
        return view('vat-system.company-bills.index', compact('bills', 'firm', 'search', 'bsMonth', 'bsFrom', 'bsTo', 'taxableTotal', 'grandTotal'));
    }
    public function exportExcel(Request $request)
    {
        $firm = $this->firm();
        if (!$firm) return redirect()->route('vat-system.firm.select', ['next' => 'purchase']);
        $search = trim((string) $request->query('search'));
        $bsMonth = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('bs_month')) ? $request->query('bs_month') : '';
        $bsMonthRange = $this->bsMonthRange($bsMonth);
        $bsFrom = preg_match('/^\d{4}-\d{1,2}-\d{1,2}$/', (string) $request->query('bs_from')) ? $request->query('bs_from') : '';
        $bsTo = preg_match('/^\d{4}-\d{1,2}-\d{1,2}$/', (string) $request->query('bs_to')) ? $request->query('bs_to') : '';
        $bsDateRange = $this->bsDateRange($bsFrom, $bsTo);
        $bills = CompanyBill::where('firm_id', $firm->id)->with(['items', 'supplier'])
            ->when($search !== '', fn($q) => $q->where(function ($q) use ($search) {
                $q->where('bill_no', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('company_vat_no', 'like', "%{$search}%")
                    ->orWhere('company_pan_no', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn($q) => $q->where('name', 'like', "%{$search}%"));
            }))
            ->when($bsMonthRange, fn($q) => $q->whereBetween('bill_date', $bsMonthRange))
            ->when($bsDateRange, fn($q) => $q->whereBetween('bill_date', $bsDateRange))
            ->latest('bill_date')->latest('id')->get();

        $html = view('vat-system.company-bills.excel', compact('bills', 'firm', 'search', 'bsMonth'))->render();
        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="vat-purchase-'.$firm->id.'.xls"',
        ]);
    }
    public function create() { $firm=$this->firm(); if(!$firm)return redirect()->route('vat-system.firm.select',['next'=>'purchase']); $suppliers=VatSupplier::orderBy('name')->get(); $stockItems=$this->stockItems($firm->id); $categories=ItemCategory::orderBy('name')->get(); return view('vat-system.company-bills.form',compact('firm','suppliers','stockItems','categories')); }
    public function checkDuplicate(Request $request)
    {
        $supplier = VatSupplier::where('name', trim((string) $request->query('company_name')))->first();
        $message = $this->duplicateSupplierBillMessage($supplier, $request->query('bill_no'), $request->integer('ignore_id') ?: null);
        return response()->json(['exists' => (bool) $message, 'message' => $message]);
    }
    public function store(Request $request) { $this->normalizeBillDate($request); $firm=$this->firmOrRedirect('purchase'); $supplier=VatSupplier::where('name',$request->input('company_name'))->first(); $duplicateMessage=$this->duplicateSupplierBillMessage($supplier,$request->input('bill_no')); if($duplicateMessage)return back()->withInput()->withErrors(['bill_no'=>$duplicateMessage]); $billRules=$supplier ? [Rule::unique('company_bills','bill_no')->where(fn($q)=>$q->where('supplier_id',$supplier->id))] : []; $data=$this->validated($request,$billRules); $data['firm_id']=$firm->id; $data['supplier_id']=$supplier?->id; $bill=$this->saveBill($data); return redirect()->route('vat-system.company-bills.index')->with('success','Company purchase bill saved successfully.'); }
    public function show(CompanyBill $companyBill) { $this->ensureFirm($companyBill); $companyBill->load('items'); return view('vat-system.company-bills.show', ['bill'=>$companyBill]); }
    public function edit(CompanyBill $companyBill) { $this->ensureFirm($companyBill); $companyBill->load('items'); $firm=$this->firm(); $suppliers=VatSupplier::orderBy('name')->get(); $stockItems=$this->stockItems($firm->id); $categories=ItemCategory::orderBy('name')->get(); return view('vat-system.company-bills.form',['bill'=>$companyBill, 'firm'=>$firm, 'suppliers'=>$suppliers, 'stockItems'=>$stockItems, 'categories'=>$categories]); }
    public function update(Request $request, CompanyBill $companyBill) { $this->normalizeBillDate($request); $this->ensureFirm($companyBill); $firm=$this->firmOrRedirect('purchase'); $supplier=VatSupplier::where('name',$request->input('company_name'))->first(); $duplicateMessage=$this->duplicateSupplierBillMessage($supplier,$request->input('bill_no'),$companyBill->id); if($duplicateMessage)return back()->withInput()->withErrors(['bill_no'=>$duplicateMessage]); $billRules=$supplier ? [Rule::unique('company_bills','bill_no')->where(fn($q)=>$q->where('supplier_id',$supplier->id))->ignore($companyBill->id)] : []; $data=$this->validated($request,$billRules); $data['firm_id']=$firm->id; $data['supplier_id']=$supplier?->id; $this->saveBill($data,$companyBill); return redirect()->route('vat-system.company-bills.index')->with('success','Company purchase bill updated successfully.'); }
    public function destroy(CompanyBill $companyBill) { $this->ensureFirm($companyBill); $companyBill->load('items'); DB::transaction(function()use($companyBill){foreach($companyBill->items as $item)$this->changeStock($item->item_name,$item->unit,-(float)$item->quantity,(float)$item->rate,'Purchase bill #'.$companyBill->bill_no.' deleted',$item->hs_code,(float)($item->actual_cost_price ?? $item->rate));$companyBill->delete();}); return back()->with('success','Company purchase bill deleted successfully.'); }
    private function normalizeBillDate(Request $request): void { $bsDate=trim((string)$request->input('bill_date_bs')); if($bsDate==='')return; if(!preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/',$bsDate,$m))throw \Illuminate\Validation\ValidationException::withMessages(['bill_date_bs'=>'Enter a valid Nepali date in YYYY-MM-DD format.']); try{$request->merge(['bill_date'=>\App\Support\NepaliDate::bsToAdString((int)$m[1],(int)$m[2],(int)$m[3])]);}catch(\Throwable $e){throw \Illuminate\Validation\ValidationException::withMessages(['bill_date_bs'=>'The selected Nepali date is not valid.']);} }
    private function validated(Request $request,array $billRules=[]): array { return $request->validate(['company_name'=>['required','string','max:150',Rule::exists('vat_suppliers','name')],'company_vat_no'=>['nullable','string','max:50'],'company_pan_no'=>['nullable','string','max:50'],'company_address'=>['nullable','string','max:255'],'company_phone'=>['nullable','string','max:30'],'bill_no'=>array_merge(['required','string','max:50'],$billRules),'bill_date'=>['required','date'],'discount'=>['nullable','numeric','min:0'],'notes'=>['nullable','string','max:1000'],'items'=>['required','array','min:1'],'items.*.item_name'=>['required','string','max:200'],'items.*.category_id'=>['nullable','integer','exists:item_categories,id'],'items.*.hs_code'=>['nullable','string','max:50'],'items.*.unit'=>['required','string','max:30'],'items.*.quantity'=>['required','numeric','gt:0'],'items.*.rate'=>['required','numeric','min:0'],'items.*.actual_cost_price'=>['nullable','numeric','min:0'],'items.*.is_taxable'=>['nullable','boolean']], ['bill_no.unique' => 'This bill number is already used for this supplier.']); }
    private function saveBill(array $data,?CompanyBill $bill=null): CompanyBill { return DB::transaction(function()use($data,$bill){ $bill ??= new CompanyBill; if($bill->exists)$bill->load('items'); if($bill->exists)foreach($bill->items as $old)$this->changeStock($old->item_name,$old->unit,-(float)$old->quantity,(float)$old->rate,'Purchase bill edit reversal',$old->hs_code,(float)($old->actual_cost_price ?? $old->rate),$old->category_id); $bill->fill(collect($data)->except('items')->merge(['discount'=>0,'added_by'=>$bill->exists?$bill->added_by:(session('user_email') ?: auth()->user()?->email)])->all()); $bill->save(); $bill->items()->delete(); foreach($data['items'] as $item){$item['actual_cost_price']=array_key_exists('actual_cost_price',$item)&&$item['actual_cost_price']!==null&&$item['actual_cost_price']!==''?(float)$item['actual_cost_price']:(float)$item['rate'];$saved=$bill->items()->create($item+['is_taxable'=>!array_key_exists('is_taxable',$item)||!empty($item['is_taxable'])]);$this->changeStock($saved->item_name,$saved->unit,(float)$saved->quantity,(float)$saved->rate,'Purchase bill #'.$bill->bill_no,$saved->hs_code,(float)$saved->actual_cost_price,$saved->category_id); } return $bill; }); }
    private function changeStock(string $name,string $unit,float $quantity,float $rate,string $reference,?string $hsCode=null,?float $actualCostPrice=null,?int $categoryId=null): void { $hsCode=trim((string)$hsCode); $stock=VatStock::withTrashed()->firstOrNew(['firm_id'=>$this->firm()->id,'item_name'=>trim($name),'unit'=>trim($unit)]); $actualCostPrice=$actualCostPrice ?? $rate; $categoryId=$categoryId ?? DB::table('company_bill_items')->whereRaw('LOWER(TRIM(item_name)) = ?', [strtolower(trim($name))])->latest('id')->value('category_id'); if(!$stock->exists)$stock->fill(['hs_code'=>$hsCode?:null,'quantity'=>0,'purchase_rate'=>$rate,'actual_cost_price'=>0,'sale_rate'=>$rate,'reorder_level'=>0]); if($stock->trashed())$stock->restore(); $before=(float)$stock->quantity;$after=$before+$quantity;$oldAverage=(float)($stock->actual_cost_price ?? $stock->purchase_rate ?? 0); if($quantity>0 && $after>0){$stock->actual_cost_price=round((($before*$oldAverage)+($quantity*$actualCostPrice))/$after,2);}elseif($quantity<0&&$after>0){$stock->actual_cost_price=round(max(0,(($before*$oldAverage)-(abs($quantity)*$actualCostPrice))/$after),2);}elseif($after<=0){$stock->actual_cost_price=0;}$stock->quantity=$after;$stock->purchase_rate=$rate;if($hsCode!=='')$stock->hs_code=$hsCode;if($categoryId!==null)$stock->category_id=$categoryId;$stock->save();if($categoryId!==null)$stock->categories()->syncWithoutDetaching([$categoryId]);$stock->movements()->create(['movement_type'=>$quantity>=0?'purchase':'purchase_reversal','quantity'=>abs($quantity),'rate'=>$rate,'reference'=>$reference,'user_email'=>session('user_email')?:auth()->user()?->email,'quantity_before'=>$before,'quantity_after'=>$after]); }
    private function stockItems(int $firmId) { return VatStock::query()->where('firm_id', $firmId)->where('quantity', '>', 0)->orderBy('item_name')->get(['item_name','category_id','hs_code','unit','quantity','purchase_rate','actual_cost_price','sale_rate'])->values(); }
    private function bsMonthRange(string $bsMonth): ?array
    {
        if ($bsMonth === '') return null;
        [$year, $month] = array_map('intval', explode('-', $bsMonth));
        try {
            $start = Carbon::parse(\App\Support\NepaliDate::bsToAdString($year, $month, 1));
            [$nextYear, $nextMonth] = $month === 12 ? [$year + 1, 1] : [$year, $month + 1];
            $end = Carbon::parse(\App\Support\NepaliDate::bsToAdString($nextYear, $nextMonth, 1))->subDay();
            return [$start->toDateString(), $end->toDateString()];
        } catch (\Throwable $exception) {
            return null;
        }
    }

    private function bsDateRange(string $from, string $to): ?array
    {
        if ($from === '' || $to === '') return null;
        try {
            [$fy, $fm, $fd] = array_map('intval', explode('-', $from));
            [$ty, $tm, $td] = array_map('intval', explode('-', $to));
            $start = Carbon::parse(\App\Support\NepaliDate::bsToAdString($fy, $fm, $fd));
            $end = Carbon::parse(\App\Support\NepaliDate::bsToAdString($ty, $tm, $td));
            return $start->lte($end) ? [$start->toDateString(), $end->toDateString()] : null;
        } catch (\Throwable $exception) {
            return null;
        }
    }

    private function firm() { return \App\Models\VatFirm::whereKey(session('vat_firm_id'))->where('is_active', true)->first(); }
    private function firmOrRedirect(string $next) { $firm=$this->firm(); if(!$firm) abort(redirect()->route('vat-system.firm.select',['next'=>$next])->with('error','Please select an active VAT firm before saving.')); return $firm; }
    private function duplicateSupplierBillMessage(?VatSupplier $supplier, mixed $billNo, ?int $ignoreId=null): ?string { if(!$supplier || trim((string)$billNo)==='') return null; $existing=CompanyBill::with('firm')->where('supplier_id',$supplier->id)->where('bill_no',$billNo)->when($ignoreId,fn($q)=>$q->whereKeyNot($ignoreId))->first(); if(!$existing)return null; return 'Bill number '.(string)$billNo.' for '.$supplier->name.' is already used in firm '.($existing->firm?->name ?? 'another firm').'.'; }
    private function ensureFirm(CompanyBill $bill): void { abort_unless($this->firm() && (int) $bill->firm_id === (int) $this->firm()->id, 404); }
}
