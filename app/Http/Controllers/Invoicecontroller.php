<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Session;
use App\Models\invoice;
use App\Models\customerinfo;
use App\Models\item;
use App\Models\salesitem;
use App\Models\pricelist;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Support\UnitNormalizer;

class Invoicecontroller extends Controller
{
    private function canEditInvoice(invoice $invoice): bool
    {
        $user = Auth::user();

        if (!$user) {
            return false;
        }

        if ($user->email === 'dineshtkp14@gmail.com') {
            return true;
        }

        return $invoice->created_at && $invoice->created_at->gte(now()->subMinutes(5));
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

        $ledgerRows = DB::table('customerledgerdetails')->where('customerid', $customerid)->get();
        $debitNotCash = $ledgerRows->where('invoicetype', '!=', 'cash')->sum('debit');
        $credit = $ledgerRows->sum('credit');
        $creditNoteCredit = (float) DB::table('creditnotes_customerledgerdetails')
            ->where('customerid', $customerid)
            ->sum(DB::raw('COALESCE(debit, credit, 0)'));

        return ($debitNotCash - $credit - $creditNoteCredit) > 0;
    }

    public function index()
    {
        if(Auth::check()){

            $breadcrumb= [
                'subtitle'=>'View',
                'title'=>'View Invoices',
                'link'=>'View Invoices'
            ];
       
         $alldata=invoice::orderBy('id','DESC')->get();
       

         return view('invoice.list',['all'=>$alldata,'breadcrumb'=>$breadcrumb]);

       
    }

    return redirect('/login');
}
    public function create()
    {
        if(Auth::check()){
        $breadcrumb= [
            'subtitle'=>'Create',
            'title'=>'Invoice',
            'link'=>'Invoice'
        ];

        return view('itemssales.create',['breadcrumb'=>$breadcrumb]);
    }
    return redirect('/login');
}

    public function store()
    {
        if(Auth::check()){

        return view('itemssales.create');
    }

    return redirect('/login');
 }








    public function edit($id)

{
    if(Auth::check()){
    $breadcrumb= [
        'subtitle'=>'Edit',
        'title'=>'Edit Invoice Details',
        'link'=>'Edit Invoice Details'
    ];

    $invoices=invoice::findOrfail($id);

    if (!$this->canEditInvoice($invoices)) {
        return redirect()->route('onlyviewbillafterbill', ['invoiceid' => $invoices->id])
                ->with('error', 'Invoice edit is allowed only within 5 minutes after creation.');
    }

    $customer = customerinfo::find($invoices->customerid);
    $ledger = DB::table('customerledgerdetails')->where('invoiceid', $invoices->id)->first();
    $salesRows = salesitem::where('invoiceid', $invoices->id)->orderBy('id')->get();
    $editRows = $salesRows->map(function ($row) {
        $itemInfo = $row->itemid ? item::select('id', 'itemsname', 'quantity')->find($row->itemid) : null;
        $currentQuantity = (float) ($row->quantity ?? 0);

        return [
            'product' => $row->itemid ? (string) $row->itemid : '',
            'item_name' => $itemInfo ? $itemInfo->itemsname : '',
            'unstocked' => $row->itemid ? '' : ($row->unstockedname ?? ''),
            'quantity' => (string) $row->quantity,
            'unit' => $row->unit ?? '',
            'price' => (string) $row->price,
            'list_price' => $row->list_price !== null ? (string) $row->list_price : '',
            'discount_percent' => $row->discount_percent !== null ? (string) $row->discount_percent : '',
            'price_list_id' => $row->price_list_id,
            'historical_cost_price' => $row->cost_price_snapshot,
            'subtotal' => (string) $row->subtotal,
            'max_quantity' => $itemInfo ? ((float) $itemInfo->quantity + $currentQuantity) : null,
        ];
    })->values();
    $percentSystemEnabled = $salesRows->contains(function ($row) {
        return $row->list_price !== null || $row->discount_percent !== null;
    });

    $editData = [
        'customer' => (string) $invoices->customerid,
        'customer_name' => $customer ? $customer->name : '',
        'customer_address' => $customer ? $customer->address : '',
        'customer_phone' => $customer ? trim(($customer->phoneno ?? '') . (!empty($customer->alternate_phoneno) ? ', ' . $customer->alternate_phoneno : '')) : '',
        'invoice_type' => $invoices->inv_type,
        'date' => $invoices->inv_date,
        'subtotal' => (string) $invoices->subtotal,
        'discount' => (string) $invoices->discount,
        'total' => (string) $invoices->total,
        'note' => $invoices->notes ?? '',
        'credit_days' => $ledger ? (string) ($ledger->credit_limit_days ?? '') : '',
        'customer_credit_limit_days' => $this->customerCreditLimitDays($invoices->customerid),
        'customer_default_credit_limit_days' => !$this->customerCreditLimitDays($invoices->customerid) && $this->customerHasAccountOrDue($invoices->customerid)
            ? 30
            : null,
        'percent_system_enabled' => $percentSystemEnabled,
        'rows' => $editRows,
    ];

    return view('invoice.edit',['invoice'=>$invoices,'breadcrumb'=>$breadcrumb,'editData'=>$editData]);   
    
    return redirect('/login');
}
}

public function update($id, Request $req)
{
    if (Auth::check()) {
        $validator = Validator::make($req->all(), [
            'sales_arr' => 'required',
            'final_arr' => 'required',
            'invoice_type' => 'required|in:cash,credit',
            'date' => 'required|date',
            'credit_days' => 'nullable|integer|min:1',
        ]);

        if ($validator->passes()) {
            $salesArr = json_decode($req->sales_arr);
            $finalArr = json_decode($req->final_arr);

            foreach ($salesArr as $row) {
                $row->unit = UnitNormalizer::normalize($row->unit ?? '');
            }

            if (!is_array($salesArr) || empty($salesArr) || !is_array($finalArr) || empty($finalArr)) {
                return redirect()->route('invoice.edit', $id)->with('error', 'Please verify invoice details before saving.');
            }

            $customerId = $finalArr[0]->customer ?? null;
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
                        return redirect()->route('invoice.edit', $id)->withErrors($creditLimitValidator)->withInput();
                    }

                    $creditLimitDays = (int) $req->credit_days;
                }
            }

            $existingInvoice = invoice::findOrFail($id);
            if (!$this->canEditInvoice($existingInvoice)) {
                return redirect()->route('onlyviewbillafterbill', ['invoiceid' => $existingInvoice->id])
                    ->with('error', 'Invoice edit is allowed only within 5 minutes after creation.');
            }

            $invoice = DB::transaction(function () use ($id, $req, $salesArr, $finalArr, $creditLimitDays) {
                $invoice = invoice::findOrFail($id);
                $final = $finalArr[0];

                $oldSalesRows = salesitem::where('invoiceid', $invoice->id)->get();
                foreach ($oldSalesRows as $oldRow) {
                    if ($oldRow->itemid) {
                        DB::table('items')->where('id', $oldRow->itemid)->increment('quantity', $oldRow->quantity);
                    }
                }

                salesitem::where('invoiceid', $invoice->id)->delete();

                $invoice->customerid = $final->customer;
                $invoice->subtotal = $final->subtotal;
                $invoice->discount = $final->discount == "" ? 0.00 : $final->discount;
                $invoice->total = $final->total;
                $invoice->notes = $final->note ?? $req->notes;
                $invoice->inv_type = $req->invoice_type;
                $invoice->inv_date = $req->date;
                $invoice->added_by = Auth::user()->name;
                $invoice->save();

                foreach ($salesArr as $value) {
                    $data = new salesitem();
                    $data->invoiceid = $invoice->id;
                    $data->itemid = $value->product == "" ? null : $value->product;
                    $data->price_list_id = !empty($value->price_list_id) ? (int) $value->price_list_id : null;
                    $data->unstockedname = $value->unstocked;
                    $data->date = $req->date;
                    $data->quantity = $value->quantity;
                    $data->unit = $value->unit;
                    $data->price = $value->price;
                    $data->cost_price_snapshot = $this->costPriceForSaleRow($value);
                    $data->list_price = property_exists($value, 'list_price') && $value->list_price !== ''
                        ? $value->list_price
                        : null;
                    $data->discount_percent = property_exists($value, 'discount_percent') && $value->discount_percent !== ''
                        ? $value->discount_percent
                        : null;
                    $data->subtotal = $value->subtotal;
                    $data->added_by = session('user_email');
                    $data->save();

                    if ($data->itemid) {
                        DB::table('items')->where('id', $data->itemid)->decrement('quantity', $value->quantity);
                    }
                }

                DB::table('customerledgerdetails')
                    ->where('invoiceid', $invoice->id)
                    ->update([
                        'customerid' => $invoice->customerid,
                        'date' => $invoice->inv_date,
                        'invoicetype' => $invoice->inv_type,
                        'debit' => $invoice->total,
                        'credit_limit_days' => $req->invoice_type === 'credit' ? $creditLimitDays : null,
                        'updated_at' => now(),
                    ]);

                return $invoice;
            });

            if ($req->input('redirect_to') === 'modern.dashboard') {
                return redirect()->route('modern.dashboard')
                    ->with('success', 'Invoice updated successfully.');
            }

            return redirect()->route('onlyviewbillafterbill', ['invoiceid' => $invoice->id])
                ->with('success', 'Invoice Updated Successfully!');
        } else {
            return redirect()->route('invoice.edit', $id)->withErrors($validator)->withInput();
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
