<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Session;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

use App\Models\CreditnotesInvoice;
use App\Models\CreditnotesSalesitem;
use App\Models\CreditnotesCustomerledgerdetail;
use App\Models\customerinfo;
use App\Models\item;
use App\Models\BackupCreditnotesInvoice;
use App\Support\UnitNormalizer;


class CreditnotesInvoices_controller extends Controller
{
    public function index()
    {
        if(Auth::check()){

            $breadcrumb= [
                'subtitle'=>'View',
                'title'=>'View Credit Notes Invoices',
                'link'=>'View Credit Notes Invoices'
            ];
       
         $alldata=CreditnotesInvoice::orderBy('id','DESC')->get();
       

         return view('creditnotesinvoice.list',['all'=>$alldata,'breadcrumb'=>$breadcrumb]);

       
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

        return view('creditnote.create',['breadcrumb'=>$breadcrumb]);
    }
    return redirect('/login');
}

    public function store()
    {
        if(Auth::check()){

        return view('creditnote.create');
    }

    return redirect('/login');
 }


 public function showonlysalesperday()
    {
        if (Auth::check()) {
            $breadcrumb = [
                'subtitle' => 'Per Day',
                'title' => 'Sales Per Day',
                'link' => 'Sales Per Day'
            ];
    
            $salesPerDay = CreditnotesInvoice::select(DB::raw('DATE(created_at) as date'), DB::raw('SUM(total) as total'))
                ->groupBy('date')
                ->orderBy('date', 'DESC')
                ->paginate(20); 
    
            return view('creditnotesinvoice.perday', ['salesPerDay' => $salesPerDay, 'breadcrumb' => $breadcrumb]);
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

    $invoices = CreditnotesInvoice::findOrFail($id);
    $customer = customerinfo::find($invoices->customerid);
    $rows = CreditnotesSalesitem::where('invoiceid', $invoices->id)
        ->orderBy('id')
        ->get();

    $editData = [
        'customer' => (string) $invoices->customerid,
        'customer_name' => $customer?->name ?? '',
        'customer_address' => $customer?->address ?? '',
        'customer_phone' => $customer?->phoneno ?? '',
        'date' => $invoices->inv_date ? \Illuminate\Support\Carbon::parse($invoices->inv_date)->format('Y-m-d') : '',
        'invoice_type' => $invoices->inv_type ?? '',
        'subtotal' => (string) $invoices->subtotal,
        'discount' => (string) ($invoices->discount ?? 0),
        'total' => (string) $invoices->total,
        'note' => (string) ($invoices->notes ?? ''),
        'rows' => $rows->map(function ($row) {
            $stockItem = $row->itemid ? item::find($row->itemid) : null;

            return [
                'product' => $row->itemid ? (string) $row->itemid : '',
                'item_name' => $stockItem?->itemsname ?? (string) ($row->unstockedname ?? ''),
                'unstocked' => (string) ($row->unstockedname ?? ''),
                'quantity' => (string) $row->quantity,
                'unit' => UnitNormalizer::normalize($row->unit ?? $stockItem?->unit ?? ''),
                'price' => (string) $row->price,
                'subtotal' => (string) $row->subtotal,
                'list_price' => '',
                'discount_percent' => '',
            ];
        })->values(),
    ];

    return view('creditnotesinvoice.edit', [
        'invoice' => $invoices,
        'customer' => $customer,
        'editData' => $editData,
        'breadcrumb' => $breadcrumb,
    ]);
    
    return redirect('/login');
}
}


public function returndeletedcninvoice()
{
    if(Auth::check()){

        $breadcrumb= [
            'subtitle'=>'View',
            'title'=>'View Deleted Invoices',
            'link'=>'View Deleted Invoices'
        ];
   
     $alldata=BackupCreditnotesInvoice::orderBy('id','DESC')->get();
   

     return view('creditnote.viewdeletedcreditnotesinvoice',['all'=>$alldata,'breadcrumb'=>$breadcrumb]);

   
}

return redirect('/login');
}



public function update($id, Request $req)
{
    if (Auth::check()) {
        $validator = Validator::make($req->all(), [
            'sales_arr' => 'required|json',
            'final_arr' => 'required|json',
            'date' => 'required|date',
        ]);

        if ($validator->passes()) {
            $salesRows = json_decode($req->sales_arr, true) ?: [];
            $finalRows = json_decode($req->final_arr, true) ?: [];
            $final = $finalRows[0] ?? [];
            $invoice = CreditnotesInvoice::findOrFail($id);

            $validRows = collect($salesRows)->filter(function ($row) {
                return trim((string) ($row['product'] ?? '')) !== ''
                    || trim((string) ($row['unstocked'] ?? '')) !== '';
            })->values();

            if ($validRows->isEmpty()) {
                return back()->withErrors(['sales_arr' => 'Add at least one credit note item.'])->withInput();
            }

            DB::transaction(function () use ($invoice, $validRows, $final, $req) {
                $oldRows = CreditnotesSalesitem::where('invoiceid', $invoice->id)->get();

                // Credit-note creation increases returned stock. Reverse the
                // previous version before applying the edited rows.
                foreach ($oldRows as $oldRow) {
                    if ($oldRow->itemid) {
                        item::whereKey($oldRow->itemid)->decrement('quantity', (float) $oldRow->quantity);
                    }
                }

                CreditnotesSalesitem::where('invoiceid', $invoice->id)->delete();

                $subtotal = 0.0;
                foreach ($validRows as $row) {
                    $submittedItemId = $row['product'] ?? null;
                    $stockItem = is_numeric($submittedItemId) ? item::find((int) $submittedItemId) : null;
                    $unstocked = trim((string) ($row['unstocked'] ?? ''));

                    if (!$stockItem && $unstocked !== '') {
                        $stockItem = item::where('itemsname', $unstocked)->first();
                    }

                    $quantity = (float) ($row['quantity'] ?? 0);
                    $price = (float) ($row['price'] ?? 0);
                    $rowSubtotal = array_key_exists('subtotal', $row)
                        ? (float) $row['subtotal']
                        : $quantity * $price;

                    $salesItem = new CreditnotesSalesitem();
                    $salesItem->invoiceid = $invoice->id;
                    $salesItem->itemid = $stockItem?->id;
                    $salesItem->unstockedname = $stockItem ? null : ($unstocked !== '' ? $unstocked : null);
                    $salesItem->quantity = $quantity;
                    $salesItem->price = $price;
                    $salesItem->subtotal = $rowSubtotal;
                    $salesItem->unit = UnitNormalizer::normalize($row['unit'] ?? '');
                    $salesItem->date = $req->date;
                    $salesItem->added_by = session('user_email');
                    $salesItem->save();

                    if ($stockItem) {
                        $stockItem->increment('quantity', $quantity);
                    }

                    $subtotal += $rowSubtotal;
                }

                $discount = (float) ($final['discount'] ?? 0);
                $total = max(0, $subtotal - $discount);

                $invoice->customerid = $final['customer'] ?? $invoice->customerid;
                $invoice->subtotal = $subtotal;
                $invoice->discount = $discount;
                $invoice->total = $total;
                $invoice->notes = $final['note'] ?? $req->notes;
                $invoice->inv_type = $req->invoice_type ?? $invoice->inv_type;
                $invoice->inv_date = $req->date;
                $invoice->added_by = session('user_email');
                $invoice->save();

                // Update the existing ledger transaction instead of inserting
                // another one for the same credit note.
                $ledger = CreditnotesCustomerledgerdetail::where('invoiceid', $invoice->id)->first();
                if (!$ledger) {
                    $ledger = new CreditnotesCustomerledgerdetail();
                    $ledger->invoiceid = $invoice->id;
                    $ledger->particulars = 'Goods_Return';
                    $ledger->voucher_type = 'Return';
                }
                $ledger->customerid = $invoice->customerid;
                $ledger->date = $req->date;
                $ledger->debit = $total;
                $ledger->credit = null;
                $ledger->notes = $invoice->notes;
                $ledger->added_by = session('user_email');
                $ledger->save();
            });

            if ($req->input('redirect_to') === 'modern.dashboard') {
                return redirect()->route('modern.dashboard')->with('success', 'Credit note updated successfully.');
            }

            return redirect()->route('cninvoice.index')->with('success', 'Updated Successfully!');
        } else {
            return redirect()->route('cninvoice.edit', $id)->withErrors($validator)->withInput();
        }
    }

    return redirect('/login');
}

}
