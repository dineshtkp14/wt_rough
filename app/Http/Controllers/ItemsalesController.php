<?php

namespace App\Http\Controllers;

use App\Models\company;
use App\Models\customerinfo;
use App\Models\customerledgerdetails;
use App\Models\invoice;
use App\Models\item;
use App\Models\SmsLog;
use App\Services\SmsService;
use App\Services\CustomerLedgerBalance;
use App\Services\WhatsAppInvoiceService;
use App\Helpers\InvoiceSmsHelper;
use App\Support\NepaliDate;
use App\Support\FiscalNumber;
use App\Support\UnitNormalizer;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Session;
use App\Models\salesitem;
use App\Models\pricelist;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ItemsalesController extends Controller
{
    private function customerTotalDueForMessage($customerid)
    {
        return (new CustomerLedgerBalance())->totalDue((int) $customerid);
    }

    private function customerCreditLimitDays($customerid)
    {
        $days = DB::table('customerledgerdetails')
            ->where('customerid', $customerid)
            ->whereNotNull('credit_limit_days')
            ->where('credit_limit_days', '>', 0)
            ->orderByDesc('id')
            ->value('credit_limit_days');

        return $days ? (int) $days : null;
    }

    private function customerHasAccountOrDue($customerid): bool
    {
        if (!$customerid) {
            return false;
        }

        if (DB::table('customerledgerdetails')->where('customerid', $customerid)->exists()) {
            return true;
        }

        return $this->customerTotalDueForMessage($customerid) > 0;
    }

    
    public function index()
    {
        if(Auth::check()){
        $breadcrumb = [
            'subtitle' => 'View',
            'title' => 'View Invoice Sales Details',
            'link' => 'View Invoice Sales Details'
        ];
        $cus = salesitem::orderBy('id', 'DESC')->paginate(20); 
        return view('itemssales.list', compact('cus', 'breadcrumb'));
    }
    return redirect('/login');
}  



    public function create()
    {
        if(Auth::check()){
        $breadcrumb= [
            'subtitle'=>'',
            'title'=>'Invoice',
            'link'=>''
        ];

     
        $cus = customerinfo::all();
        $statement  = DB::select("SHOW TABLE STATUS LIKE 'invoices'");
        $nextUserId = $statement[0]->Auto_increment;
        $fiscalYear = FiscalNumber::fiscalYearForDate(now());
        $nextFiscalSequence = invoice::orderBy('inv_date')->orderBy('id')->get(['id', 'inv_date', 'created_at'])
            ->filter(fn ($invoice) => FiscalNumber::fiscalYearForDate($invoice->inv_date ?: $invoice->created_at) === $fiscalYear)
            ->count() + 1;
        $displayInvoiceNo = FiscalNumber::shouldShowFiscalToCurrentUser()
            ? FiscalNumber::format($fiscalYear, $nextFiscalSequence)
            : (string) $nextUserId;
        $breadcrumb['title'] = 'Q: ' . $displayInvoiceNo;

        $itemsdata = item::all();
        $prefilledCustomer = request('customerid')
            ? customerinfo::find(request('customerid'))
            : null;

        return view('itemssales.create', ['page' => 'isc', 'all' => $cus, 'data' => $itemsdata,'nextgenid' => $nextUserId,'breadcrumb'=>$breadcrumb, 'prefilledCustomer' => $prefilledCustomer]);
    }

    return redirect('/login');
 }
    public function store(Request $req)
    {
        if(Auth::check()){
        $validator = Validator::make($req->all(), [
            'sales_arr' => 'required',
            'final_arr' => 'required',
            'invoice_type' => 'required|in:cash,credit',
            'date' => 'required|date',
            'credit_days' => 'nullable|integer|min:1',
        ]);

        if ($validator->fails()) {
            return redirect()->route('itemsales.create')->withErrors($validator)->withInput();
        }
           
        $sales_arr = json_decode($req->sales_arr); //rowdetails
        $final_arr = json_decode($req->final_arr); //finaltotalinvoice
        $percentSystemEnabled = $req->boolean('percent_system_enabled');

        if (!is_array($sales_arr) || empty($sales_arr) || !is_array($final_arr) || empty($final_arr)) {
            return redirect()->route('itemsales.create')->with('error', 'Please verify invoice details before saving.');
        }

        $validRows = [];
        foreach ($sales_arr as $index => $row) {
            $product = trim((string) ($row->product ?? ''));
            $unstocked = trim((string) ($row->unstocked ?? ''));
            $quantity = trim((string) ($row->quantity ?? ''));
            $price = trim((string) ($row->price ?? ''));
            $unit = UnitNormalizer::normalize($row->unit ?? '');

            // The UI always keeps one empty placeholder row. Ignore only rows that
            // are completely empty; reject partially filled rows with their row no.
            $hasAnyValue = $product !== '' || $unstocked !== '' || $quantity !== '' || $price !== '' || ($unit !== '' && !in_array($unit, ['choose', 'select'], true));
            if (!$hasAnyValue) continue;

            $displayRow = $index + 1;
            if ($product === '' && $unstocked === '') {
                return redirect()->route('itemsales.create')
                    ->with('error', "Item row {$displayRow}: select an item or enter an unstocked item before saving.")
                    ->withInput();
            }

            if (!is_numeric($quantity) || (float) $quantity <= 0) {
                return redirect()->route('itemsales.create')
                    ->with('error', "Item row {$displayRow}: enter a valid quantity before saving.")
                    ->withInput();
            }

            if (!is_numeric($price) || (float) $price < 0) {
                return redirect()->route('itemsales.create')
                    ->with('error', "Item row {$displayRow}: enter a valid price before saving.")
                    ->withInput();
            }

            if ($unit === '' || in_array($unit, ['choose', 'select'], true)) {
                return redirect()->route('itemsales.create')
                    ->with('error', "Item row {$displayRow}: select a unit before saving.")
                    ->withInput();
            }

            $row->quantity = (float) $quantity;
            $row->price = (float) $price;
            $row->unit = $unit;
            $rowDiscount = is_numeric($row->discount ?? null) ? max(0, (float) $row->discount) : 0;
            $row->subtotal = number_format(max(0, ($row->quantity * $row->price) - $rowDiscount), 2, '.', '');
            $validRows[] = $row;
        }

        $sales_arr = $validRows;
        if (empty($sales_arr)) {
            return redirect()->route('itemsales.create')->with('error', 'Add at least one complete invoice item before saving.')->withInput();
        }

        $serverSubtotal = round(array_sum(array_map(fn ($row) => (float) $row->subtotal, $sales_arr)), 2);
        $invoiceDiscount = is_numeric($final_arr[0]->discount ?? null) ? max(0, (float) $final_arr[0]->discount) : 0;
        if ($invoiceDiscount > $serverSubtotal) {
            return redirect()->route('itemsales.create')->with('error', 'Invoice discount cannot be greater than the item subtotal.')->withInput();
        }
        $serverTotal = round($serverSubtotal - $invoiceDiscount, 2);

        $customerId = $final_arr[0]->customer ?? null;
        $creditLimitDays = null;

        if ($req->invoice_type === 'credit') {
            $creditLimitDays = $this->customerCreditLimitDays($customerId);

            if (!$creditLimitDays) {
                if ($this->customerHasAccountOrDue($customerId) && empty($req->credit_days)) {
                    $creditLimitDays = 30;
                } elseif ($this->customerHasAccountOrDue($customerId)) {
                    $creditLimitDays = (int) $req->credit_days;
                }
            }

            if (!$creditLimitDays) {
                $creditLimitValidator = Validator::make($req->all(), [
                    'credit_days' => 'required|integer|min:1',
                ]);

                if ($creditLimitValidator->fails()) {
                    return redirect()->route('itemsales.create')->withErrors($creditLimitValidator)->withInput();
                }

                $creditLimitDays = (int) $req->credit_days;
            }
        }
        // Keep invoice, stock, and ledger writes atomic. A failed fiscal-number
        // allocation must never leave a partial invoice behind.
        DB::beginTransaction();
        try {
        // invoice insert
        $invoice_data = new invoice();
        $invoice_data->customerid = $customerId;
        // $invoice_data->paidamount = null;
        // $invoice_data->dueamount = $final_arr[0]->total;
        $invoice_data->subtotal = $serverSubtotal;
        $invoice_data->discount = $invoiceDiscount;
        $invoice_data->total = $serverTotal;
        $invoice_data->notes = $final_arr[0]->note;
        $invoice_data->inv_type = $req->invoice_type;
        $invoice_data->inv_date = $req->date;


        // $invoice_data->added_by = session('user_email');
        $invoice_data->added_by =   Auth::user()->name ;
     



        //dd( $invoice_data->notes);
        $invoice_data->save();
        $invoice_data->assignFiscalInvoiceNumber();

        // sales insert
        foreach ($sales_arr as $value) {
            $data = new salesitem();
            $data->invoiceid = $invoice_data->id;
            $data->itemid = $value->product == "" ? null : $value->product;
            $data->price_list_id = !empty($value->price_list_id) ? (int) $value->price_list_id : null;

            $data->unstockedname = $value->unstocked;
            $data->date = $req->date;

            $data->quantity = $value->quantity;
            $data->unit = $value->unit;

            if ($data->itemid) {
              

                DB::table('items')->where('id', $data->itemid)->decrement('quantity', $value->quantity);


            }

            $data->price = $value->price;
            $data->cost_price_snapshot = $this->costPriceForSaleRow($value);
            $data->list_price = $percentSystemEnabled && property_exists($value, 'list_price') && $value->list_price !== ''
                ? $value->list_price
                : null;
            $data->discount_percent = $percentSystemEnabled && property_exists($value, 'discount_percent') && $value->discount_percent !== ''
                ? $value->discount_percent
                : null;
            // $data->discount = $value->discount == "" ? 0.00 : $value->discount;
            $data->subtotal = $value->subtotal;
            $data->added_by = session('user_email');

            $data->save();
        }

        $cus_data = new customerledgerdetails();
        $cus_data->customerid = $final_arr[0]->customer;
        $cus_data->invoiceid = $invoice_data->id;
        $cus_data->date = $req->date;
        $cus_data->particulars  = "Goods Sales";
        $cus_data->voucher_type = "sales";
        $cus_data->invoicetype = $req->invoice_type;
        $cus_data->debit =  $serverTotal;
        $cus_data->credit_limit_days = $req->invoice_type === 'credit' ? $creditLimitDays : null;
        $cus_data->added_by = session('user_email');

        $cus_data->save();
        DB::commit();
        } catch (\Throwable $exception) {
            DB::rollBack();
            Log::error('Invoice creation rolled back', [
                'error' => $exception->getMessage(),
                'user_id' => Auth::id(),
            ]);

            return redirect()->route('itemsales.create')
                ->with('error', 'Invoice was not saved because its number could not be allocated safely.')
                ->withInput();
        }
        

        $customer = customerinfo::find($invoice_data->customerid);
        $phone = preg_replace('/\D+/', '', $customer->phoneno ?? '');

        if (strlen($phone) === 10) {
            $phone = '977' . $phone;
        }

        $redirect = redirect()->route('onlyviewbillafterbill', ['invoiceid' => $invoice_data->id])
            ->with('success', 'Invoice Created Successfully !!');

        // Send the generated invoice PDF through WhatsApp Cloud API when configured.
        // A failed WhatsApp send is logged and does not roll back the invoice.
        $whatsappResult = app(WhatsAppInvoiceService::class)->trySend(
            $invoice_data,
            $phone,
            'Invoice ' . ($invoice_data->visible_invoice_no ?? $invoice_data->id)
        );
        if ($whatsappResult['success'] ?? false) {
            $redirect->with('invoice_whatsapp_pdf_sent', true);
        }

        if ($invoice_data->inv_type === 'credit') {
            $totalDueAmount = $this->customerTotalDueForMessage($invoice_data->customerid);

            $invoice_data->load(['customer', 'salesitems.item']);
            $invoiceMessage = InvoiceSmsHelper::invoiceCreatedMessage($invoice_data, $totalDueAmount);

            // Auto-send SMS if customer has phone number
            if ($phone && $customer) {
                try {
                    $smsService = new SmsService();
                    $smsResponse = $smsService->send($phone, $invoiceMessage);

                    // Log SMS sent
                    $smsLog = SmsLog::create([
                        'invoice_id' => $invoice_data->id,
                        'customer_id' => $invoice_data->customerid,
                        'phone_number' => $phone,
                        'message' => $invoiceMessage,
                        'sms_type' => 'invoice_created',
                        'status' => $smsResponse['success'] ? 'sent' : 'failed',
                        'api_response' => json_encode($smsResponse),
                    ]);

                    if ($smsResponse['success']) {
                        $smsLog->markAsSent(json_encode($smsResponse['data']));
                        Log::info('Invoice SMS auto-sent', [
                            'invoice_id' => $invoice_data->id,
                            'customer' => $customer->name,
                            'phone' => $phone
                        ]);
                    } else {
                        Log::error('Invoice SMS auto-send failed', [
                            'invoice_id' => $invoice_data->id,
                            'customer' => $customer->name,
                            'phone' => $phone,
                            'status' => $smsResponse['status'] ?? null,
                            'response' => $smsResponse['body'] ?? $smsResponse['error'] ?? $smsResponse['data'] ?? null,
                        ]);
                    }

                } catch (\Exception $e) {
                    Log::error('Failed to auto-send invoice SMS', [
                        'invoice_id' => $invoice_data->id,
                        'customer' => $customer->name,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            $redirect->with('invoice_whatsapp_message', $invoiceMessage);

            if ($phone) {
                $redirect->with('invoice_whatsapp_url', 'https://wa.me/' . $phone . '?text=' . rawurlencode($invoiceMessage));
            }
        }

        return $redirect;
                                
       

    }

    return redirect('/login');
 }

 private function oldPriceRows($customerId, $terms, bool $excludeCustomer = false, ?string $peerCustomerType = 'customer')
 {
     return salesitem::query()
         ->from('salesitems as s')
         ->leftJoin('items as it', 'it.id', '=', 's.itemid')
         ->leftJoin('invoices as inv', 'inv.id', '=', 's.invoiceid')
         ->leftJoin('customerinfos as cus', 'cus.id', '=', 'inv.customerid')
         ->when($excludeCustomer, function ($query) use ($customerId, $peerCustomerType) {
             $query->where('inv.customerid', '!=', $customerId);

             if ($peerCustomerType === null) {
                 $query->whereRaw('LOWER(COALESCE(cus.type, "")) != ?', ['shop']);
             } else {
                 $query->whereRaw('LOWER(COALESCE(cus.type, "")) = ?', [$peerCustomerType]);
             }
         }, function ($query) use ($customerId) {
             $query->where('inv.customerid', $customerId);
         })
         ->where(function ($query) use ($terms) {
             foreach ($terms as $term) {
                 $like = '%' . $term . '%';
                 $query->where(function ($subQuery) use ($like) {
                     $subQuery->where('s.unstockedname', 'like', $like)
                         ->orWhere('it.itemsname', 'like', $like);
                 });
             }
         })
         ->orderByDesc('s.date')
         ->orderByDesc('s.id')
         ->limit(8)
         ->get([
             's.invoiceid',
             's.date',
             's.unstockedname',
             's.quantity',
             's.unit',
             's.price',
             's.subtotal',
             'it.itemsname',
             'cus.name as customer_name',
         ]);
 }

 private function formatOldPriceRows($rows, string $sourceType)
 {
     return $rows->map(function ($row) use ($sourceType) {
         return [
             'invoiceid' => $row->invoiceid,
             'date' => $row->date,
             'nepali_date' => $row->date ? NepaliDate::adToBsString($row->date, 'en') : '',
             'item_name' => $row->itemsname ?: $row->unstockedname,
             'quantity' => $row->quantity,
             'unit' => $row->unit,
             'price' => $row->price,
             'subtotal' => $row->subtotal,
             'customer_name' => $row->customer_name,
             'source_type' => $sourceType,
         ];
     });
 }

 public function oldPriceSearch(Request $req)
 {
     if (!Auth::check()) {
         return response()->json([], 401);
     }

     $customerId = $req->query('customerid');
     $customerName = trim($req->query('customer_name', ''));
     $search = trim($req->query('search', ''));
     $includePeerCustomers = $req->boolean('include_peer_customers');

     if (empty($customerId) && $customerName !== '') {
         $customerId = customerinfo::where('name', 'like', '%' . $customerName . '%')->value('id');
     }

     if (empty($customerId) || $search === '') {
         return response()->json([]);
     }

     $terms = collect(preg_split('/\s+/', $search))
         ->filter()
         ->values();

     $results = $this->formatOldPriceRows(
         $this->oldPriceRows($customerId, $terms),
         'same_customer'
     );

     $customerType = customerinfo::where('id', $customerId)->value('type');

     $customerType = strtolower((string) $customerType);

     if ($results->isEmpty() && $customerType === 'shop') {
         $results = $this->formatOldPriceRows(
             $this->oldPriceRows($customerId, $terms, true, 'shop'),
             'other_customer'
         );
     }

     if ($includePeerCustomers && $customerType !== 'shop') {
         $peerResults = $this->formatOldPriceRows(
                 $this->oldPriceRows($customerId, $terms, true, null),
                 'other_customer'
         );

         $results = $results->concat($peerResults)->take(12)->values();
     }

     return response()->json($results);
 }



 public function edit($id)
 {
     if (Auth::check()) {
         $breadcrumb = [
             'subtitle' => 'Edit',
             'title' => 'Edit SalesItem Details',
             'link' => 'Edit SalesItem Details'
         ];
 
         $all = salesitem::findOrFail($id);
 
         return view('itemssales.edit', ['all' => $all, 'breadcrumb' => $breadcrumb]);
 
         return redirect('/login');
     }
 }
 
 public function update($id, Request $req)
 {
     if (Auth::check()) {
         $validator = Validator::make($req->all(), [
             'itemid' => 'required',
             'unstockedname' => 'required',
             'quantity' => 'required',
             'price' => 'required',
             'discount' => 'required',
             'subtotal' => 'required',
             // Add more validation rules as needed
         ]);
 
         if ($validator->passes()) {
             $item = salesitem::find($id);
             $item->itemid = $req->itemid;
             $item->unstockedname = $req->unstockedname;
             $item->quantity = $req->quantity;
             $item->price = $req->price;
             $item->unit = $req->unit;

            //  $item->discount = $req->discount;
             $item->subtotal = $req->subtotal;
             // Update other fields as needed
             $item->added_by = session('user_email');

 
             $item->save();
 
             return redirect()->route('itemsales.index')->with('success', 'ItemSales Updated Successfully!');
         } else {
             return redirect()->route('itemsales.edit', $id)->withErrors($validator)->withInput();
         }
     }
 
     return redirect('/login');
 }
 







    private function costPriceForSaleRow($row): ?float
    {
        if (property_exists($row, 'historical_cost_price') && $row->historical_cost_price !== null && $row->historical_cost_price !== '') {
            return is_numeric($row->historical_cost_price) ? (float) $row->historical_cost_price : null;
        }

        if (!empty($row->price_list_id)) {
            $cost = pricelist::whereKey((int) $row->price_list_id)->value('costprice');
            return $cost !== null ? (float) $cost : null;
        }

        return null;
    }

}
