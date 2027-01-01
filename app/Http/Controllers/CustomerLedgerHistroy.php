<?php

namespace App\Http\Controllers;
use Illuminate\Pagination\LengthAwarePaginator;

use App\Models\customerinfo;
use App\Models\customerledgerdetails;
use App\Models\invoice;
use App\Models\item;
use App\Models\Trackinvoice;
use App\Models\SmsLog;
use App\Services\SmsService;
use App\Services\CustomerLedgerBalance;
use App\Helpers\InvoiceSmsHelper;
use App\Support\NepaliDate;

use App\Models\salesitem;

use App\Models\BackupSalesItem;
use App\Models\BackupInvoice;
use App\Models\CreditnotesCustomerledgerdetail;
use App\Models\CreditnotesInvoice;
use App\Models\CreditnotesSalesitem;

use App\Models\BackupCustomerLedgerDetails;
use App\Models\AuditLog;


use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf as FacadePdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB; //
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;



class CustomerLedgerHistroy extends Controller
{
    private function resolveInvoiceId($value): ?int
    {
        $value = trim((string) $value);
        if ($value === '') return null;

        $query = invoice::query();
        $hasFiscalInvoiceColumn = Schema::hasColumn('invoices', 'fiscal_invoice_no');
        if (ctype_digit($value)) {
            $query->where(function ($q) use ($value, $hasFiscalInvoiceColumn) {
                $q->where('id', (int) $value);
                if ($hasFiscalInvoiceColumn) {
                    $q->orWhere('fiscal_invoice_no', $value);
                }
            });
            return $query->value('id');
        } elseif ($hasFiscalInvoiceColumn) {
            $query->where('fiscal_invoice_no', $value);
            $storedId = $query->value('id');
            if ($storedId) {
                return $storedId;
            }

            $query = invoice::query();
        }

        // Backward-compatible lookup for databases that do not yet have the
        // optional fiscal invoice column. This is read-only.
        return $query
            ->orderBy('id')
            ->get()
            ->first(fn ($invoice) => $invoice->fiscal_display_invoice_no === $value)
            ?->id;
    }

    private function attachInvoiceNotes($rows)
    {
        $invoiceIds = collect($rows)->pluck('invoiceid')->filter()->unique()->values();
        $notes = $invoiceIds->isEmpty()
            ? collect()
            : invoice::whereIn('id', $invoiceIds)->pluck('notes', 'id');
        $invoiceNumbers = $invoiceIds->isEmpty()
            ? collect()
            : invoice::whereIn('id', $invoiceIds)->get()->keyBy('id');

        return collect($rows)->map(function ($row) use ($notes, $invoiceNumbers) {
            $row->invoice_notes = $notes->get($row->invoiceid);
            $row->display_invoice_no = optional($invoiceNumbers->get($row->invoiceid))->visible_invoice_no
                ?? $row->invoiceid;
            return $row;
        });
    }

    private function creditNoteRowsForLedger($customerid, $from = null, $to = null)
    {
        $query = CreditnotesCustomerledgerdetail::where('customerid', $customerid);

        if ($from && $to) {
            $query->whereBetween('date', [$from, $to]);
        }

        return $query->get()->filter(function ($row) use ($customerid) {
            return !$this->hasExistingCreditNoteLedgerRow($customerid, $row);
        })->map(function ($row) {
            return (object) [
                'id' => 'cn-' . $row->id,
                'customerid' => $row->customerid,
                'invoiceid' => $row->invoiceid,
                'date' => $row->date,
                'created_at' => $row->created_at,
                'particulars' => $row->particulars,
                'voucher_type' => $row->voucher_type,
                'invoicetype' => 'credit_note',
                'debit' => 0,
                'credit' => (float) ($row->debit ?? $row->credit ?? 0),
                'is_credit_note' => true,
            ];
        });
    }

    private function hasExistingCreditNoteLedgerRow($customerid, $creditNoteRow)
    {
        $creditNoteAmount = (float) ($creditNoteRow->debit ?? $creditNoteRow->credit ?? 0);

        return customerledgerdetails::where('customerid', $customerid)
            ->where(function ($query) use ($creditNoteRow, $creditNoteAmount) {
                $query->where('cninvoiceid', $creditNoteRow->invoiceid)
                    ->orWhere('returnidforcreditnotes', $creditNoteRow->invoiceid)
                    ->orWhere(function ($returnQuery) use ($creditNoteRow, $creditNoteAmount) {
                        $returnQuery->where('date', $creditNoteRow->date)
                            ->where(function ($typeQuery) {
                                $typeQuery->where('particulars', 'salesreturn')
                                    ->orWhere('particulars', 'Goods_Return')
                                    ->orWhere('voucher_type', 'return')
                                    ->orWhere('voucher_type', 'Return');
                            })
                            ->whereBetween('credit', [
                                $creditNoteAmount - 0.01,
                                $creditNoteAmount + 0.01,
                            ]);
                    });
            })
            ->exists();
    }

    private function sortLedgerRows($rows)
    {
        return $rows->sortByDesc(function ($row) {
            return sprintf(
                '%s %s %s',
                $row->date ?? '',
                $row->created_at ?? '',
                is_numeric($row->id ?? null) ? str_pad($row->id, 12, '0', STR_PAD_LEFT) : $row->id
            );
        })->values();
    }

    private function ledgerRowSortKey($row)
    {
        return sprintf(
            '%s %s %s',
            $row->date ?? '',
            $row->created_at ?? '',
            is_numeric($row->id ?? null) ? str_pad($row->id, 12, '0', STR_PAD_LEFT) : $row->id
        );
    }

    private function customerTotalDueForMessage($customerid)
    {
        return (new CustomerLedgerBalance())->totalDue((int) $customerid);
    }

    private function invoiceRemainingAmount($customerid, $invoiceid)
    {
        $invoiceAmount = (float) customerledgerdetails::where('customerid', $customerid)
            ->where('invoiceid', $invoiceid)
            ->where('invoicetype', 'credit')
            ->sum('debit');

        $paidAmount = (float) customerledgerdetails::where('customerid', $customerid)
            ->where('invoiceid', $invoiceid)
            ->where('invoicetype', 'payment')
            ->sum('credit');

        // Combined payments store their invoice list in invoiceids. Since the
        // combined amount is based on each invoice's remaining balance, use
        // the invoice's share to determine how much was allocated to it.
        $bulkPayments = customerledgerdetails::where('customerid', $customerid)
            ->where('invoicetype', 'payment')
            ->whereNotNull('invoiceids')
            ->get(['credit', 'invoiceids']);

        foreach ($bulkPayments as $payment) {
            $invoiceIds = collect(explode(',', (string) $payment->invoiceids))
                ->map(fn ($id) => trim($id))
                ->filter(fn ($id) => ctype_digit($id));

            if (!$invoiceIds->contains((string) $invoiceid)) {
                continue;
            }

            $combinedInvoiceAmount = (float) customerledgerdetails::where('customerid', $customerid)
                ->where('invoicetype', 'credit')
                ->whereIn('invoiceid', $invoiceIds->all())
                ->sum('debit');

            if ($combinedInvoiceAmount > 0) {
                $paidAmount += (float) $payment->credit * ($invoiceAmount / $combinedInvoiceAmount);
            }
        }

        return max(0, round($invoiceAmount - $paidAmount, 2));
    }
    

    public function returncusbills(Request $req){
        
                if(Auth::check()){

                $allcusinfo=customerinfo::orderBy('id','DESC')->get();  
                $query=invoice::where('customerid',$req->customerid)->get();

                return view('customerledgerhistory.customerbilllist',['all'=>$query],['allcus'=>$allcusinfo]);   
            }


    return redirect('/login');
 }

  
 public function returnchoosendatehistroy(Request $req)
 {
     if(Auth::check()) {
         $this->convertBsLedgerDates($req, [
             'date1_bs' => 'date1',
             'date2_bs' => 'date2',
         ]);

         $breadcrumb = [
             'subtitle' => 'View',
             'title' => 'Customers Ledger Details (ONLY CREDIT)',
             'link' => 'Customers Ledger Details (ONLY CREDIT)'
         ];
 
         $from = (string) $req->input('date1', '');
         $to = (string) $req->input('date2', '');
 
         $cusledgertails = null;
         $debittotalsumwithdate = null;
         $credittotalsumwithdate = null;
 
         $allcusinfo = customerinfo::orderBy('id', 'DESC')->get();  
         $customeridonly=$req->customerid;
         $itemSearch = trim((string) $req->input('item_search', ''));
         $customerItemSales = collect();

         if ($customeridonly && $itemSearch !== '') {
             $customerItemSales = salesitem::query()
                 ->from('salesitems as s')
                 ->leftJoin('items as it', 'it.id', '=', 's.itemid')
                 ->leftJoin('invoices as inv', 'inv.id', '=', 's.invoiceid')
                 ->where('inv.customerid', $customeridonly)
                 ->when($from !== '' && $to !== '', fn ($query) => $query->whereBetween('s.date', [$from, $to]))
                 ->where(function ($query) use ($itemSearch) {
                     $like = '%' . $itemSearch . '%';
                     $query->where('it.itemsname', 'like', $like)
                         ->orWhere('s.unstockedname', 'like', $like);
                 })
                 ->orderByDesc('s.date')
                 ->orderByDesc('s.id')
                 ->select([
                     's.id', 's.date', 's.invoiceid', 's.quantity', 's.unit', 's.price', 's.subtotal',
                     'it.itemsname as stocked_item_name', 's.unstockedname',
                 ])
                 ->get()
                 ->map(function ($row) {
                     $row->display_item_name = trim((string) ($row->unstockedname ?: $row->stocked_item_name ?: 'Unknown item'));
                     return $row;
                 });
         }

         $invoiceRemainingAmounts = collect();

         if($from == "" || $to == "") {
             $cusledgertails = Customerledgerdetails::where('customerid', $req->customerid)
                 ->where(function($query) {
                     $query->where('invoicetype', 'credit')
                           ->orWhere('invoicetype', 'payment')
                           ->orWhere('invoicetype', 'settlement');
                 })
                 ->orderBy('date', 'desc')
                 ->orderBy('id', 'desc')
                 ->get();
 
             $querycheck = customerledgerdetails::where('customerid', $req->customerid)
                 ->where(function($query) {
                     $query->where('invoicetype', 'credit')
                           ->orWhere('invoicetype', 'payment')
                           ->orWhere('invoicetype', 'settlement');
                 })
                 ->get();
 
             $debittotalsumwithdate = $querycheck->sum('debit');
             $credittotalsumwithdate = $querycheck->sum('credit');
             $creditNoteRows = $this->creditNoteRowsForLedger($req->customerid);

             $xd = customerinfo::where('id', $req->customerid)->get();
             $afn = $xd;
         } 
         
         else {
            $betweendate = customerledgerdetails::where('customerid', $req->customerid)
            ->where(function ($query) use ($from, $to) {
                $query->where('invoicetype', 'credit')
                      ->orWhere('invoicetype', 'payment')
                      ->orWhere('invoicetype', 'settlement');
            })
            ->whereBetween('date', [$from, $to])
            ->get();
        
             
             $debittotalsumwithdate = $betweendate->sum('debit');
             $credittotalsumwithdate = $betweendate->sum('credit');
 
             $cusledgertails = customerledgerdetails::whereBetween('date',  [$from,$to])
    ->where('customerid', $req->customerid)
    ->where(function ($query) {
        $query->where('invoicetype', 'credit')
            ->orWhere('invoicetype', 'payment')
            ->orWhere('invoicetype', 'settlement');
    })
    ->orderBy('date', 'desc')
    ->orderBy('id', 'desc')
    ->get();
    $xd = customerinfo::where('id', $req->customerid)->get();
    $afn = $xd;
    $creditNoteRows = $this->creditNoteRowsForLedger($req->customerid, $from, $to);
        
         }

         $cusledgertails = $this->sortLedgerRows($cusledgertails->concat($creditNoteRows ?? collect()));
         $cusledgertails = $this->attachInvoiceNotes($cusledgertails);
         $credittotalsumwithdate += ($creditNoteRows ?? collect())->sum('credit');

         $invoiceRemainingAmounts = $cusledgertails
             ->filter(fn ($row) => $row->invoicetype === 'credit' && !empty($row->invoiceid))
             ->mapWithKeys(fn ($row) => [$row->invoiceid => $this->invoiceRemainingAmount($req->customerid, $row->invoiceid)]);
 
         return view('customerledgerhistory.list', [
             'all' => $cusledgertails,
             'allcus' => $allcusinfo,
             'dts' => $debittotalsumwithdate,
             'cts' => $credittotalsumwithdate,
             'breadcrumb' => $breadcrumb,
             'fromdate' => $from,
             'todate' => $to,
             'customeridonly' => $customeridonly,
             'cusinfobyid' => $afn,
             'invoiceRemainingAmounts' => $invoiceRemainingAmounts,
             'itemSearch' => $itemSearch,
             'customerItemSales' => $customerItemSales,

         ]);      
     }
 
     return redirect('/login');
 }

 public function searchCustomerItems(Request $req)
 {
     if (!Auth::check()) return response()->json(['message' => 'Unauthenticated.'], 401);

     $customerId = $req->integer('customerid');
     $search = trim((string) $req->input('item_search', ''));
     if (!$customerId || $search === '') return response()->json(['items' => []]);

     $this->convertBsLedgerDates($req, [
         'date1_bs' => 'date1',
         'date2_bs' => 'date2',
     ]);

     $like = '%' . $search . '%';
     $items = salesitem::query()
         ->from('salesitems as s')
         ->leftJoin('items as it', 'it.id', '=', 's.itemid')
         ->leftJoin('invoices as inv', 'inv.id', '=', 's.invoiceid')
         ->where('inv.customerid', $customerId)
         ->when($req->input('date1') && $req->input('date2'), fn ($query) => $query->whereBetween('s.date', [$req->input('date1'), $req->input('date2')]))
         ->where(function ($query) use ($like) {
             $query->where('it.itemsname', 'like', $like)
                 ->orWhere('s.unstockedname', 'like', $like);
         })
         ->orderByDesc('s.date')->orderByDesc('s.id')
         ->select(['s.id', 's.date', 's.invoiceid', 's.quantity', 's.unit', 's.price', 's.subtotal', 'it.itemsname as stocked_item_name', 's.unstockedname'])
         ->get()
         ->map(fn ($item) => [
             'date' => NepaliDate::adToBsString($item->date, 'en'),
             'invoice' => $item->invoiceid,
             'name' => trim((string) ($item->unstockedname ?: $item->stocked_item_name ?: 'Unknown item')),
             'quantity' => $item->quantity,
             'unit' => $item->unit ?: '-',
             'price' => (float) $item->price,
             'amount' => (float) ($item->subtotal ?: ((float) $item->quantity * (float) $item->price)),
         ])->values();

     return response()->json(['items' => $items]);
 }

 private function convertBsLedgerDates(Request $request, array $fields): void
 {
     foreach ($fields as $bsField => $adField) {
         $bsDate = trim((string) $request->query($bsField));

         if ($bsDate === '') {
             continue;
         }

         if (!preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})$/', $bsDate, $parts)) {
             throw ValidationException::withMessages([
                 $bsField => 'Enter the B.S. date in YYYY-MM-DD format.',
             ]);
         }

         try {
             $request->merge([
                 $adField => NepaliDate::bsToAdString((int) $parts[1], (int) $parts[2], (int) $parts[3]),
             ]);
         } catch (\InvalidArgumentException $exception) {
             throw ValidationException::withMessages([
                 $bsField => 'The entered B.S. date is invalid or outside the supported range.',
             ]);
         }
     }

     $from = $request->input('date1');
     $to = $request->input('date2');

     // Treat the two fields as the boundaries of a range. This lets users
     // enter the later date first while keeping all range queries ordered.
     if ($from && $to && $to < $from) {
         $request->merge([
             'date1' => $to,
             'date2' => $from,
             'date1_bs' => $request->query('date2_bs'),
             'date2_bs' => $request->query('date1_bs'),
         ]);
     }
 }
 

 public function PdfGenerateCustomerDetails(Request $req)
 {
     if (Auth::check()) {
        $from = date($req->date1);
        $to = date($req->date2);

        $cusledgertails = null;
        $debittotalsumwithdate = null;
        $credittotalsumwithdate = null;

        $customeridonly=$req->customerid;


        $allcusinfo = customerinfo::orderBy('id', 'DESC')->get();  

        if($from == "" || $to == "") {
            $cusledgertails = customerledgerdetails::where('customerid', $req->customerid)
                ->where(function($query) {
                    $query->where('invoicetype', 'credit')
                          ->orWhere('invoicetype', 'payment')
                          ->orWhere('invoicetype', 'settlement');
                })
                ->get();

            $querycheck = customerledgerdetails::where('customerid', $req->customerid)
                ->where(function($query) {
                    $query->where('invoicetype', 'credit')
                          ->orWhere('invoicetype', 'payment')
                          ->orWhere('invoicetype', 'settlement');
                })
                ->get();

            $debittotalsumwithdate = $querycheck->sum('debit');
            $credittotalsumwithdate = $querycheck->sum('credit');
            $creditNoteRows = $this->creditNoteRowsForLedger($req->customerid);

            $xd = customerinfo::where('id', $req->customerid)->get();
            $afn = $xd;
        } 
        
        else {
           $betweendate = customerledgerdetails::where('customerid', $req->customerid)
           ->where(function ($query) use ($from, $to) {
               $query->where('invoicetype', 'credit')
                     ->orWhere('invoicetype', 'payment')
                     ->orWhere('invoicetype', 'settlement');
           })
           ->whereBetween('date', [$from, $to])
           ->get();
       
            
            $debittotalsumwithdate = $betweendate->sum('debit');
            $credittotalsumwithdate = $betweendate->sum('credit');

            $cusledgertails = customerledgerdetails::whereBetween('date',  [$from,$to])
   ->where('customerid', $req->customerid)
   ->where(function ($query) {
       $query->where('invoicetype', 'credit')
           ->orWhere('invoicetype', 'payment')
           ->orWhere('invoicetype', 'settlement');
   })
   ->get();

   $xd = customerinfo::where('id', $req->customerid)->get();
   $afn = $xd;
   $creditNoteRows = $this->creditNoteRowsForLedger($req->customerid, $from, $to);
       
        }

         $cusledgertails = $this->sortLedgerRows($cusledgertails->concat($creditNoteRows ?? collect()));
         $cusledgertails = $this->attachInvoiceNotes($cusledgertails);

         if ($req->boolean('after_nil')) {
             $latestNilAccount = $cusledgertails
                 ->where('invoicetype', 'settlement')
                 ->sortByDesc(function ($row) {
                     return $this->ledgerRowSortKey($row);
                 })
                 ->first();

             if ($latestNilAccount) {
                 $latestNilAccountKey = $this->ledgerRowSortKey($latestNilAccount);
                 $cusledgertails = $cusledgertails
                     ->filter(function ($row) use ($latestNilAccountKey) {
                         return $row->invoicetype !== 'settlement'
                             && $this->ledgerRowSortKey($row) > $latestNilAccountKey;
                     })
                     ->values();
             }
         }

         $debittotalsumwithdate = $cusledgertails->sum('debit');
         $credittotalsumwithdate = $cusledgertails->sum('credit');
 
         $pdfview = view('customerledgerhistory.customerLedgerDetailsConvertPdf', [
             'all' => $cusledgertails,
             'allcus' => $allcusinfo,
             'dts' => $debittotalsumwithdate,
             'cts' => $credittotalsumwithdate,
             'cusinfobyid' => $afn,
             'fromdate' => $from,
             'todate' => $to,
             'customeridonly' => $customeridonly,
         ]);
 
         // Generate PDF using FacadePdf
         $pdf = FacadePdf::setOptions(['dpi' => 150, 'defaultFont' => 'dejavu serif'])
             ->loadHtml($pdfview)
             ->setPaper('a4', 'landscape');

         $customerName = optional($afn->first())->name ?: 'customer';
         $customerFilename = trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $customerName), '-');
         $customerFilename = ($customerFilename ?: 'customer') . '-customer-ledger-statement.pdf';
 
         // Save the PDF to a temporary file
         $pdfFile = tempnam(sys_get_temp_dir(), 'invoice');
         $pdf->save($pdfFile);
 
         // Send headers to instruct the browser to open the PDF in a new tab
         return response()->file($pdfFile, [
             'Content-Type' => 'application/pdf',
             'Content-Disposition' => 'inline; filename="'.$customerFilename.'"',
         ]);
     }
 
     return redirect('/login');
 }
 


    


    public function deletebillfromdatabase(Request $req)
    {
        // Check if the user's email is the admin's email
        $user_email = $req->session()->get('user_email');
        $redirectRoute = $req->input('redirect_to') === 'modern.dashboard'
            ? 'modern.dashboard'
            : 'customer.billno';
    
        if ($user_email === 'dineshtkp14@gmail.com') {
            // Admin can delete without any date restrictions
            $validator = Validator::make($req->all(), [
                'invoiceid' => 'required',
            ]);
        } else {
            // Regular users can delete only if the current date matches the date in the database
            $validator = Validator::make($req->all(), [
                'invoiceid' => 'required',
            ]);
    
            // Retrieve the date associated with the invoice from the database
            $invoiceDate = DB::table('customerledgerdetails')
                ->where('invoiceid', $req->invoiceid)
                ->value('date');
    
            if (!empty($invoiceDate) && !Carbon::parse($invoiceDate)->isToday()) {
                // If the date doesn't match today's date, return an error message
                return redirect()->route($redirectRoute)->with('error', 'Regular users can only delete on the current date.');
            }
        }
    
        // If validation fails, redirect with an error message
        if ($validator->fails()) {
            return redirect()->route($redirectRoute)->withErrors($validator)->withInput();
        }
    
        // Retrieve the items from the bill before deleting
        $items = DB::table('salesitems')->where('invoiceid', $req->invoiceid)->get();
    
        // Backup data before deleting
        foreach ($items as $item) {
            $backupSalesItem = new BackupSalesItem();
            $backupSalesItem->invoiceid = $item->invoiceid;
            $backupSalesItem->itemid = $item->itemid;
            $backupSalesItem->unstockedname = $item->unstockedname;
            $backupSalesItem->quantity = $item->quantity;
            $backupSalesItem->price = $item->price;
            $backupSalesItem->subtotal = $item->subtotal;
            $backupSalesItem->added_by = $user_email;
            $backupSalesItem->save();
        }
    
        // Backup invoice data
        $invoice = DB::table('invoices')->where('id', $req->invoiceid)->first();
        if ($invoice) {
            $backupInvoice = new BackupInvoice();
            $backupInvoice->customerid = $invoice->customerid;
            $backupInvoice->subtotal = $invoice->subtotal;
            $backupInvoice->discount = $invoice->discount;
            $backupInvoice->total = $invoice->total;
            $backupInvoice->notes = $invoice->notes;
            $backupInvoice->invoice_id = $req->invoiceid;
            $backupInvoice->inv_type = $invoice->inv_type;
            $backupInvoice->inv_date = $invoice->inv_date;
            $backupInvoice->added_by = $user_email;
            $backupInvoice->save();
        } else {
            // Handle the case when the invoice does not exist
            return redirect()->route($redirectRoute)->with('error', 'Invalid invoiceid provided');
        }
    
        // Backup customer ledger details
        $ledgerDetails = DB::table('customerledgerdetails')->where('invoiceid', $req->invoiceid)->get();
        foreach ($ledgerDetails as $ledger) {
            $backupLedger = new BackupCustomerLedgerDetails();
            $backupLedger->customerid = $ledger->customerid;
            $backupLedger->invoiceid = $ledger->invoiceid;
            $backupLedger->particulars = $ledger->particulars;
            $backupLedger->voucher_type = $ledger->voucher_type;
            $backupLedger->date = $ledger->date;
            $backupLedger->debit = $ledger->debit;
            $backupLedger->credit = $ledger->credit;
            $backupLedger->invoicetype = $ledger->invoicetype;
            $backupLedger->notes = $ledger->notes;
            $backupLedger->added_by = $user_email;
            $backupLedger->save();
        }
    
        // Adjust stock quantities before deleting
        foreach ($items as $item) {
            $product = Item::find($item->itemid);
            if ($product) {
                $product->quantity += $item->quantity;
                $product->save();
            }
        }
    
        // Delete records from salesitem_tbl
        $salesItemsDeleted = DB::table('salesitems')->where('invoiceid', $req->invoiceid)->delete();
    
        // Delete records from invoices_tbl
        $invoicesDeleted = DB::table('invoices')->where('id', $req->invoiceid)->delete();
    
        // Delete records from customerledgerdetails_tbl
        $ledgerDetailsDeleted = DB::table('customerledgerdetails')->where('invoiceid', $req->invoiceid)->delete();
    
        // Check if any records were deleted
        if ($salesItemsDeleted || $invoicesDeleted || $ledgerDetailsDeleted) {
            // Insert into track table

            $billno=$req->invoiceid;
            Trackinvoice::create([
                'bill_no' => $billno, // Assuming $billno contains the invoice ID
                'title' => "invoice_deleted",
                'updated_by' => $user_email,
                'notes' => 'Invoice Id: ' . $billno . ' is deleted by ' . $user_email
            ]);

            // Query-builder deletes do not trigger the Eloquent audit observer.
            // Record the deletion explicitly so it appears in Smart Tools.
            if (Schema::hasTable('audit_logs')) {
                AuditLog::create([
                    'auditable_type' => invoice::class,
                    'auditable_id' => $billno,
                    'event' => 'deleted',
                    'title' => 'Deleted Invoice #' . $billno,
                    'old_values' => (array) $invoice,
                    'new_values' => [],
                    'url' => $req->fullUrl(),
                    'ip_address' => $req->ip(),
                    'user_agent' => substr((string) $req->userAgent(), 0, 500),
                    'user_id' => Auth::id(),
                    'user_name' => $user_email ?: (Auth::user()->email ?? 'System'),
                ]);
            }

            return redirect()->route($redirectRoute)->with('deletesuccess', 'Deleted Successfully !!');
        } else {
            return redirect()->route($redirectRoute)->with('error', 'No records found for the provided invoiceid');
        }
    }
    



    public function deletebillfromdatabasefor_user(Request $req)
    {
       
        
        // Check if the user's email is the admin's email
        $user_email = $req->session()->get('user_email');
    
        if ($user_email === 'dineshtkp14@gmail.com') {
            // Admin can delete without any date restrictions
            $validator = Validator::make($req->all(), [
                // 'invoiceid' => 'required',
            ]);
        } else {
            // Regular users can delete only if the current date matches the date in the database
            $validator = Validator::make($req->all(), [
                // 'invoiceid' => 'required',
            ]);
    
            // Retrieve the date associated with the invoice from the database
            $invoiceDate = DB::table('customerledgerdetails')
                ->where('invoiceid', $req->invoiceid)
                ->value('date');
    
            if (!empty($invoiceDate) && !Carbon::parse($invoiceDate)->isToday()) {
                // If the date doesn't match today's date, return an error message
                return redirect()->route('onlyviewbillafterbill')->with('error', 'Regular users can only delete on the current date.');
            }
        }
    
        // If validation fails, redirect with an error message
        if ($validator->fails()) {
            return redirect()->route('onlyviewbillafterbill')->withErrors($validator)->withInput();
        }
    
        // Retrieve the items from the bill before deleting
        $items = DB::table('salesitems')->where('invoiceid', $req->invoiceid)->get();
    
        // Backup data before deleting
        foreach ($items as $item) {
            $backupSalesItem = new BackupSalesItem();
            $backupSalesItem->invoiceid = $item->invoiceid;
            $backupSalesItem->itemid = $item->itemid;
            $backupSalesItem->unstockedname = $item->unstockedname;
            $backupSalesItem->quantity = $item->quantity;
            $backupSalesItem->price = $item->price;
            $backupSalesItem->subtotal = $item->subtotal;
            $backupSalesItem->added_by = $user_email;
            $backupSalesItem->save();
        }
    
        // Backup invoice data
        $invoice = DB::table('invoices')->where('id', $req->invoiceid)->first();
        if ($invoice) {
            $backupInvoice = new BackupInvoice();
            $backupInvoice->customerid = $invoice->customerid;
            $backupInvoice->subtotal = $invoice->subtotal;
            $backupInvoice->discount = $invoice->discount;
            $backupInvoice->total = $invoice->total;
            $backupInvoice->notes = $invoice->notes;
            $backupInvoice->invoice_id = $req->invoiceid;
            $backupInvoice->inv_type = $invoice->inv_type;
            $backupInvoice->inv_date = $invoice->inv_date;
            $backupInvoice->added_by = $user_email;
            $backupInvoice->save();
        } else {
            // Handle the case when the invoice does not exist
            return redirect()->route('onlyviewbillafterbill')->with('error', 'Invalid invoiceid provided');
        }
    
        // Backup customer ledger details
        $ledgerDetails = DB::table('customerledgerdetails')->where('invoiceid', $req->invoiceid)->get();
        foreach ($ledgerDetails as $ledger) {
            $backupLedger = new BackupCustomerLedgerDetails();
            $backupLedger->customerid = $ledger->customerid;
            $backupLedger->invoiceid = $ledger->invoiceid;
            $backupLedger->particulars = $ledger->particulars;
            $backupLedger->voucher_type = $ledger->voucher_type;
            $backupLedger->date = $ledger->date;
            $backupLedger->debit = $ledger->debit;
            $backupLedger->credit = $ledger->credit;
            $backupLedger->invoicetype = $ledger->invoicetype;
            $backupLedger->notes = $ledger->notes;
            $backupLedger->added_by = $user_email;
            $backupLedger->save();
        }
    
        // Adjust stock quantities before deleting
        foreach ($items as $item) {
            $product = Item::find($item->itemid);
            if ($product) {
                $product->quantity += $item->quantity;
                $product->save();
            }
        }
    
        // Delete records from salesitem_tbl
        $salesItemsDeleted = DB::table('salesitems')->where('invoiceid', $req->invoiceid)->delete();
    
        // Delete records from invoices_tbl
        $invoicesDeleted = DB::table('invoices')->where('id', $req->invoiceid)->delete();
    
        // Delete records from customerledgerdetails_tbl
        $ledgerDetailsDeleted = DB::table('customerledgerdetails')->where('invoiceid', $req->invoiceid)->delete();
    
        // Check if any records were deleted
        if ($salesItemsDeleted || $invoicesDeleted || $ledgerDetailsDeleted) {
            // Insert into track table
            $query = Trackinvoice::create([
                'title' => "invoice_deleted",
                'updated_by' => $user_email,
                'notes' => 'Invoice Id: ' . $req->invoiceid . ' is deleted by ' . $user_email
            ]);
            return redirect()->route('onlyviewbillafterbill')->with('deletesuccess', 'Deleted Successfully !!');
        } else {
            return redirect()->route('customer.deletebillnoforuser')->with('error', 'No records found for the provided invoiceid');
        }
    }
    








    public function updatecustomername(Request $req)
    {
        // Check if the user's email is the admin's email
        $user_email = $req->session()->get('user_email');
    
        if ($user_email === 'dineshtkp14@gmail.com') {
            // Admin can update on any date
            $validator = Validator::make($req->all(), [
                'Bill_No' => 'required',
                'customerid' => 'required',
            ]);
    
            if ($validator->passes()) {


                 //retrivecustomerid
                 $initial_customer_id = DB::table('customerledgerdetails')
                 ->where('invoiceid', $req->Bill_No)
                 ->value('customerid');


                // Update customerledgerdetails table
                DB::table('customerledgerdetails')
                    ->where('invoiceid', $req->Bill_No)
                    ->update(['customerid' => $req->customerid]);
    
                // Update invoices table
                DB::table('invoices')
                    ->where('id', $req->Bill_No)
                    ->update(['customerid' => $req->customerid]);
    
                // Insert into track table
                Trackinvoice::create([
                    'bill_no' => $req->Bill_No,
                    'title' => "customer_name_updated",
                    'updated_by' => $user_email,
                    'notes' => 'Initial Customer ID ' . $initial_customer_id . ' updated to Customer ID ' . $req->customerid . ' for invoice/bill No (' . $req->Bill_No .  ') by ' . $user_email
                ]);
    
                return redirect()->route('customer.billno')->with('updatesuccesscusname', 'Updated customer name Successfully !!');
            } else {
                // Redirect with an error message if validation fails
                return redirect()->route('customer.billno')->withErrors($validator)->withInput();
            }
        } else {
            // Check if the date of the request is today's date for regular users
            $ledgerDate = DB::table('customerledgerdetails')
                ->where('invoiceid', $req->Bill_No)
                ->value('date');
    
            if (!empty($ledgerDate) && Carbon::parse($ledgerDate)->isToday()) {
                $validator = Validator::make($req->all(), [
                    'Bill_No' => 'required',
                    'customerid' => 'required',
                ]);
    
                if ($validator->passes()) {

                   
                    //retrivecustomerid
                    $initial_customer_id = DB::table('customerledgerdetails')
                    ->where('invoiceid', $req->Bill_No)
                    ->value('customerid');


                    // Update customerledgerdetails table
                    DB::table('customerledgerdetails')
                        ->where('invoiceid', $req->Bill_No)
                        ->update(['customerid' => $req->customerid]);
    
                    // Update invoices table
                    DB::table('invoices')
                        ->where('id', $req->Bill_No)
                        ->update(['customerid' => $req->customerid]);
    
                    // Insert into track table
                    Trackinvoice::create([

                    // DB::table('Trackinvoice')->insert([thistablemakechange
                        'bill_no' => $req->Bill_No,
                        'title' => "customer_name_updated",
                        'updated_by' => $user_email,

                        'notes' => 'Initial Customer ID ' . $initial_customer_id . ' updated to  Customer ID ' . $req->customerid . ' for invoice/bill No (' . $req->Bill_No .  ') by ' . $user_email

                    ]);
    
                    return redirect()->route('customer.billno')->with('updatesuccesscusname', 'Updated customer name Successfully !!');
                } else {
                    // Redirect with an error message if validation fails
                    return redirect()->route('customer.billno')->withErrors($validator)->withInput();
                }
            } else {
                return redirect()->route('customer.billno')->with('updateerrorcusname', 'Regular users can only update on the current date.');
            }
        }
    }
    







   
    public function updateinvoiicetype(Request $req)
    {
        // Check if the user's email is the admin's email
        $user_email = $req->session()->get('user_email');
    
        if ($user_email === 'dineshtkp14@gmail.com') {
            // Admin can update without any date restrictions
            $validator = Validator::make($req->all(), [
                'updateinvoiceid' => 'required',
                'invoicetype' => 'required|in:credit,cash',
            ]);
        } else {
            // Regular users can update only if the current date matches the date in the database
            $validator = Validator::make($req->all(), [
                'updateinvoiceid' => 'required',
                'invoicetype' => 'required|in:credit,cash',
            ]);
    
            // Retrieve the date associated with the invoice type from the database
            $invoiceDate = DB::table('customerledgerdetails')
                ->where('invoiceid', $req->updateinvoiceid)
                ->value('date');
    
            // Check if the date is today's date
            if (!empty($invoiceDate) && Carbon::parse($invoiceDate)->isToday()) {
                // Validation passes
            } else {
                // Date doesn't match today's date, return with an error message
                return redirect()->route('customer.billno')->with('updateerror', 'Regular users can only update on the current date.');
            }
        }
    
        if ($validator->fails()) {
            // Redirect with an error message if validation fails
            return redirect()->route('customer.billno')->withErrors($validator)->withInput();
        }
    
        // Check if the selected value is not the default "Open this select menu"
        $invoiceExists = DB::table('customerledgerdetails')->where('invoiceid', $req->updateinvoiceid)->exists();
    
        if (!$invoiceExists) {
            return redirect()->route('customer.billno')->with('updateerror', 'No records found for the provided invoiceid');
        }
    
        // Retrieve the initial invoice type from customerledgerdetails
        $initialinvoicetype = DB::table('customerledgerdetails')
            ->where('invoiceid', $req->updateinvoiceid)
            ->value('invoicetype');
    
        // Update customerledgerdetails table
        DB::table('customerledgerdetails')
            ->where('invoiceid', $req->updateinvoiceid)
            ->update(['invoicetype' => $req->invoicetype]);
    
        // Update invoices table
        DB::table('invoices')
            ->where('id', $req->updateinvoiceid)
            ->update(['inv_type' => $req->invoicetype]);
    
        // Insert into track table
        Trackinvoice::create([
            'bill_no' => $req->updateinvoiceid,
            'title' => "invoice_type_updated",
            'updated_by' => $user_email,
            'notes' => 'Initial invoice type : ' . $initialinvoicetype . ' is updated to invoicetype: ' . $req->invoicetype . ' of invoice/bill No (' . $req->updateinvoiceid . ')  by ' . $user_email
        ]);
    
        return redirect()->route('customer.billno')->with('updatesuccess', 'Updated Invoice Type Successfully !!');
    }
    








            public function returnBillsDEtailsByInvoiceid(Request $req)
            {
                if(Auth::check()){

                $breadcrumb = [
                    'subtitle' => '',
                    'title' => 'Search Bill No',
                    'link' => 'Search Bill No'
                ];
                $forinvoicetype=NULL;
            
                $itemsname = item::where('id', $req->customerid)->get();
                $invoiceid = $this->resolveInvoiceId($req->invoiceid);
                if (!$invoiceid && $req->filled('invoiceid')) {
                    return redirect()->route('customer.billno')->with('error', 'Invoice not found.');
                }
            
                $allInvoices = $invoiceid ? invoice::where('id', $invoiceid)->get() : collect();
            
                $allcusbyid = $invoiceid ? salesitem::where('invoiceid', $invoiceid)->orderBy('id')->get() : collect();
                $customerinfodetails = null;

                $cusleddetaiforinvoicetype = $invoiceid
                    ? customerledgerdetails::where('invoiceid', $invoiceid)->get()
                    : collect();
                $forinvoicetype = $cusleddetaiforinvoicetype->first(); // G  
                
              // Check if any record is found


       
            
                foreach ($allcusbyid as $data) {
                    $item = item::where('id', $data->itemid)->select('id','itemsname', 'mrp','unit')->first();
                    if ($item) {
                        $data->itemid = $item->itemsname;
                        $data->itemidorg = $item->id;

                        $data->mrp = $item->mrp;
                        $data->unit = $item->unit;
                    } else {
                        $data->itemid = $data->unstockedname;
                    }
                }
            
                foreach ($allInvoices as $data) {
                    if ($data->customerid) {
                        $customerinfodetails = customerinfo::where('id', $data->customerid)->get();
                    }
                }
            
                return view('customerledgerhistory.customerBillsDetailsByInvoideId', [
                    'allinvoices' => $allInvoices,
                    'allcusbyid' => $allcusbyid,
                    'itemsname' => $itemsname,
                    'invoiceid' => $invoiceid,
                    'cinfodetails' => $customerinfodetails,
                    'forinvoicetype'=>$forinvoicetype,
                    'breadcrumb' => $breadcrumb
                ]);
            }
        }

//deletedbill
            public function returndeletedBillsDEtailsByInvoiceid(Request $req)
            {
                if(Auth::check()){

                $breadcrumb = [
                    'subtitle' => '',
                    'title' => 'Search Deleted Bill No00o',
                    'link' => 'Search Deleted Bill No'
                ];
            
                $itemsname = item::where('id', $req->customerid)->get();
                $invoiceid = $req->invoiceid;
            
                $allInvoices = BackupInvoice::where('invoice_id', $req->invoiceid)->get();
            
                $allcusbyid = BackupSalesItem::where('invoiceid', $req->invoiceid)->get();
                $displayaddedby = BackupSalesItem::where('invoiceid', $req->invoiceid)->pluck('added_by')->first();
                $displayaddedbydate = BackupSalesItem::where('invoiceid', $req->invoiceid)->pluck('created_at')->first();

                $customerinfodetails = null;

                $cusleddetaiforinvoicetype = BackupCustomerLedgerDetails::where('invoiceid', $req->invoiceid)->get();
                $forinvoicetype = $cusleddetaiforinvoicetype->first();           
            
                foreach ($allcusbyid as $data) {
                    $item = item::where('id', $data->itemid)->select('itemsname', 'mrp','unit')->first();
                    if ($item) {
                        $data->itemid = $item->itemsname;
                        $data->mrp = $item->mrp;
                        $data->unit = $item->unit;
                    } else {
                        $data->itemid = $data->unstockedname;
                    }
                }
            
                foreach ($allInvoices as $data) {
                    if ($data->customerid) {
                        $customerinfodetails = customerinfo::where('id', $data->customerid)->get();
                    }
                }
               
                return view('deletedbill.deletedbillview', [
                    'allinvoices' => $allInvoices,
                    'allcusbyid' => $allcusbyid,
                    'itemsname' => $itemsname,
                    'invoiceid' => $invoiceid,
                    'cinfodetails' => $customerinfodetails,
                    'forinvoicetype'=>$forinvoicetype,
                    'displayaddedby' => $displayaddedby,
                    'displayaddedbydate' => $displayaddedbydate,
                    'breadcrumb' => $breadcrumb
                ]);
            }
            


        return redirect('/login');
    }

    public function showDeletedInvoicePDF(Request $req)
    {
        if (Auth::check()) {
            $invoiceid = $req->invoiceid;
            $allInvoices = BackupInvoice::where('invoice_id', $invoiceid)->get();
            $allcusbyid = BackupSalesItem::where('invoiceid', $invoiceid)->get();
            $customerinfodetails = null;

            foreach ($allcusbyid as $data) {
                $item = item::where('id', $data->itemid)->select('id', 'itemsname', 'mrp', 'unit')->first();
                if ($item) {
                    $data->itemidorg = $item->id;
                    $data->itemid = $item->itemsname;
                    $data->mrp = $item->mrp;
                    $data->unit = $item->unit;
                } else {
                    $data->itemidorg = $data->itemid ?? '-';
                    $data->itemid = $data->unstockedname;
                }
            }

            foreach ($allInvoices as $data) {
                if ($data->customerid) {
                    $customerinfodetails = customerinfo::where('id', $data->customerid)->get();
                }
            }

            $pdf = FacadePdf::setOptions([
                'dpi' => 150,
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'NotoSansDevanagari',
                'chroot' => public_path(),
            ])
                ->loadView('deletedbill.deletedinvoicepdf', [
                    'allinvoices' => $allInvoices,
                    'allcusbyid' => $allcusbyid,
                    'invoiceid' => $invoiceid,
                    'cinfodetails' => $customerinfodetails,
                ])
                ->setPaper('A5', 'portrait');

            return $pdf->stream('deleted_invoice_' . $invoiceid . '.pdf');
        }

        return redirect('/login');
    }
    


    public function showPDF_InvoiveBillByBillno(Request $req)
    {
        if (Auth::check()) {
            $invoiceid = $this->resolveInvoiceId($req->invoiceid);
            if (!$invoiceid) {
                abort(404, 'Invoice not found.');
            }
            $allInvoices = invoice::where('id', $invoiceid)->get();
            $allcusbyid = salesitem::where('invoiceid', $invoiceid)->orderBy('id')->get();
    
            $cusleddetaiforinvoicetype = customerledgerdetails::where('invoiceid', $invoiceid)->get();
            $forinvoicetype = $cusleddetaiforinvoicetype->first();
    
            foreach ($allcusbyid as  $data) {
                $item = item::where('id', $data->itemid)->select('id','itemsname', 'mrp','unit')->first();
                if ($item) {
                    $data->itemid = $item->itemsname;
                    $data->itemidorg = $item->id;

                    $data->mrp = $item->mrp;
                    $data->unit = $item->unit;
                } else {
                    $data->itemid = $data->unstockedname;
                }
            }
            foreach ($allInvoices as  $data) {
                if ($data->customerid) {
                    $customerinfodetails = customerinfo::where('id', $data->customerid)->get();
                }
            }

            $pdf = FacadePdf::setOptions([
                'dpi' => 150,
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'NotoSansDevanagari',
                'chroot' => public_path(),
                'enable_font_subsetting' => false,   // ← try false for Devanagari
                ])
            ->loadView('customerledgerhistory.customerbillnoinvoiceconvertpdf', [
                'allinvoices'    => $allInvoices,
                'allcusbyid'     => $allcusbyid,
                'invoiceid'      => $invoiceid,
                'cinfodetails'   => $customerinfodetails ?? collect(),
                'forinvoicetype' => $forinvoicetype ?? null,
            ])
            ->setPaper('A5', 'portrait');

        $customerName = optional(($customerinfodetails ?? collect())->first())->name ?: 'customer';
        $customerFilename = trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $customerName), '-');
        $customerFilename = ($customerFilename ?: 'customer') . '-invoice-' . $invoiceid . '.pdf';
        return $pdf->stream($customerFilename);

            }
    }

    public function printAllCustomerInvoices(Request $req)
    {
        if (Auth::check()) {
            $from = $req->date1;
            $to = $req->date2;
            $customerid = $req->customerid;
            $invoiceType = $req->invoice_type;

            $customerinfo = customerinfo::where('id', $customerid)->first();
            
            $allInvoices = invoice::where('customerid', $customerid)
                ->when($invoiceType, function($query) use ($invoiceType) {
                    return $query->where('inv_type', $invoiceType);
                })
                ->when($from && $to, function($query) use ($from, $to) {
                    return $query->whereBetween('inv_date', [$from, $to]);
                })
                ->orderBy('id', 'DESC')
                ->get();

            $invoiceData = [];
            foreach ($allInvoices as $inv) {
                $items = salesitem::where('invoiceid', $inv->id)->orderBy('id')->get();
                foreach ($items as $item) {
                    $itemInfo = item::where('id', $item->itemid)->select('itemsname', 'mrp', 'unit')->first();
                    if ($itemInfo) {
                        $item->itemname = $itemInfo->itemsname;
                        $item->mrp = $itemInfo->mrp;
                        $item->unit = $itemInfo->unit;
                    }
                    // Calculate subtotal if not present
                    if (!isset($item->subtotal)) {
                        $item->subtotal = ($item->price ?? 0) * ($item->quantity ?? 1);
                    }
                    // Set nos field (quantity)
                    $item->nos = $item->quantity ?? 1;
                    // Set itemidorg (original item ID for display)
                    $item->itemidorg = $item->itemid ?? '-';
                }
                $invoiceData[] = [
                    'invoice' => $inv,
                    'items' => $items
                ];
            }

            $pdf = FacadePdf::setOptions([
                'dpi' => 150,
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'NotoSansDevanagari',
                'chroot' => public_path(),
            ])
            ->loadView('customerledgerhistory.print_all_customer_invoices', [
                'customer' => $customerinfo,
                'invoiceData' => $invoiceData,
                'from' => $from,
                'to' => $to,
            ])
            ->setPaper('A5', 'portrait');
        
            return $pdf->stream('all_invoices.pdf');
        }
        return redirect('/login');
    }

    public function printAllCustomerCreditNotes(Request $req)
    {
        if (Auth::check()) {
            $from = $req->date1;
            $to = $req->date2;
            $customerid = $req->customerid;

            $customerinfo = customerinfo::where('id', $customerid)->first();

            $allCreditNotes = CreditnotesInvoice::where('customerid', $customerid)
                ->when($from && $to, function ($query) use ($from, $to) {
                    return $query->whereBetween('inv_date', [$from, $to]);
                })
                ->orderBy('id', 'DESC')
                ->get();

            $creditNoteData = [];
            foreach ($allCreditNotes as $creditNote) {
                $items = CreditnotesSalesitem::where('invoiceid', $creditNote->id)->get();

                foreach ($items as $creditNoteItem) {
                    $itemInfo = item::where('id', $creditNoteItem->itemid)
                        ->select('id', 'itemsname', 'mrp', 'unit')
                        ->first();

                    $creditNoteItem->itemidorg = $itemInfo ? $itemInfo->id : ($creditNoteItem->itemid ?? '-');
                    $creditNoteItem->itemname = $itemInfo ? $itemInfo->itemsname : ($creditNoteItem->unstockedname ?? 'N/A');
                    $creditNoteItem->mrp = $itemInfo ? $itemInfo->mrp : null;
                    $creditNoteItem->unit = $itemInfo ? $itemInfo->unit : ($creditNoteItem->unit ?? 'pcs');
                    $creditNoteItem->nos = $creditNoteItem->quantity ?? 1;
                }

                $creditNoteData[] = [
                    'invoice' => $creditNote,
                    'items' => $items,
                ];
            }

            $pdf = FacadePdf::setOptions([
                'dpi' => 150,
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'NotoSansDevanagari',
                'chroot' => public_path(),
            ])
                ->loadView('customerledgerhistory.print_all_customer_creditnotes', [
                    'customer' => $customerinfo,
                    'creditNoteData' => $creditNoteData,
                    'from' => $from,
                    'to' => $to,
                ])
                ->setPaper('A5', 'portrait');

            return $pdf->stream('all_credit_notes.pdf');
        }

        return redirect('/login');
    }

    public function printAllCashReceipts(Request $req, $customerid)
    {
        if (Auth::check()) {
            $from = $req->date1;
            $to = $req->date2;
            $ledgerMode = $req->input('ledger_mode', 'credit');
            $customerinfo = customerinfo::where('id', $customerid)->first();
            
            $allReceipts = customerledgerdetails::where('customerid', $customerid)
                ->where('invoicetype', 'payment')
                ->when($from && $to, function ($query) use ($from, $to) {
                    return $query->whereBetween('date', [$from, $to]);
                })
                ->orderBy('id', 'DESC')
                ->get();

            $ledgerDueQuery = customerledgerdetails::where('customerid', $customerid);
            if ($from && $to) {
                $ledgerDueQuery->whereBetween('date', [$from, $to]);
            }

            $ledgerRowsForDue = $ledgerDueQuery->get();
            $creditNoteRowsForDue = $this->creditNoteRowsForLedger($customerid, $from, $to);

            if ($ledgerMode === 'cash_credit') {
                $totalDebitForDue = $ledgerRowsForDue->where('invoicetype', '!=', 'cash')->sum('debit');
                $totalCreditForDue = $ledgerRowsForDue->sum('credit') + $creditNoteRowsForDue->sum('credit');
            } else {
                $creditLedgerRowsForDue = $ledgerRowsForDue->whereIn('invoicetype', ['credit', 'payment', 'settlement']);
                $totalDebitForDue = $creditLedgerRowsForDue->sum('debit');
                $totalCreditForDue = $creditLedgerRowsForDue->sum('credit') + $creditNoteRowsForDue->sum('credit');
            }

            $summaryDueAmount = $totalDebitForDue - $totalCreditForDue;
            $receiptData = [];

            foreach ($allReceipts as $receipt) {
                $receipt->totaldueamount = $summaryDueAmount;
                $receiptData[] = $receipt;
            }

            $pdf = FacadePdf::setOptions([
                'dpi' => 150,
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'NotoSansDevanagari',
                'chroot' => public_path(),
            ])
            ->loadView('customerledgerhistory.print_all_cash_receipts', [
                'customer' => $customerinfo,
                'receipts' => $receiptData,
                'from' => $from,
                'to' => $to,
            ])
            ->setPaper('A5', 'landscape');
        
            return $pdf->stream('all_cash_receipts.pdf');
        }
        return redirect('/login');
    }

    public function checkMissingCustomerInvoices(Request $req)
    {
        if (!Auth::check()) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $customerid = $req->customerid;
        $from = $req->date1;
        $to = $req->date2;

        if (!$customerid) {
            return response()->json(['error' => 'Customer is required'], 422);
        }

        $invoiceQuery = invoice::where('customerid', $customerid);
        if ($from && $to) {
            $invoiceQuery->whereBetween('inv_date', [$from, $to]);
        }

        $invoiceNumbers = $invoiceQuery
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $ledgerInvoiceQuery = customerledgerdetails::where('customerid', $customerid)
            ->whereNotNull('invoiceid')
            ->where('invoiceid', '!=', '');
        if ($from && $to) {
            $ledgerInvoiceQuery->whereBetween('date', [$from, $to]);
        }

        $ledgerInvoiceNumbers = $ledgerInvoiceQuery
            ->pluck('invoiceid')
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->sort()
            ->values();

        $missingFromLedger = $invoiceNumbers
            ->diff($ledgerInvoiceNumbers)
            ->values();

        $extraInLedger = $ledgerInvoiceNumbers
            ->diff($invoiceNumbers)
            ->values();

        return response()->json([
            'customerid' => (int) $customerid,
            'date1' => $from,
            'date2' => $to,
            'invoice_count' => $invoiceNumbers->count(),
            'ledger_invoice_count' => $ledgerInvoiceNumbers->count(),
            'missing_count' => $missingFromLedger->count(),
            'invoice_numbers' => $invoiceNumbers,
            'ledger_invoice_numbers' => $ledgerInvoiceNumbers,
            'missing_from_ledger' => $missingFromLedger,
            'extra_in_ledger' => $extraInLedger,
        ]);
    }

    private function customerLedgerDisputeData(Request $req): array
    {
        $customerId = $req->customerid;
        $from = $req->date1;
        $to = $req->date2;
        $customer = $customerId ? customerinfo::find($customerId) : null;

        $invoiceQuery = invoice::where('customerid', $customerId);
        if ($from && $to) {
            $invoiceQuery->whereBetween('inv_date', [$from, $to]);
        }

        $invoices = $customerId
            ? $invoiceQuery->orderBy('id', 'asc')->get()
            : collect();

        $invoiceNumbers = $invoices->pluck('id')->map(fn ($id) => (int) $id)->values();
        $ledgerRows = $customerId
            ? customerledgerdetails::where('customerid', $customerId)
                ->when($from && $to, function ($query) use ($from, $to) {
                    $query->whereBetween('date', [$from, $to]);
                })
                ->get()
            : collect();

        $creditNoteRows = $customerId
            ? $this->creditNoteRowsForLedger($customerId, $from, $to)
            : collect();

        $creditLedgerRows = $ledgerRows->whereIn('invoicetype', ['credit', 'payment', 'settlement']);
        $totalDebit = $creditLedgerRows->sum('debit');
        $totalCredit = $creditLedgerRows->sum('credit') + $creditNoteRows->sum('credit');
        $totalDue = $totalDebit - $totalCredit;

        $customerNumbers = collect(preg_split('/[^0-9]+/', (string) $req->customer_invoice_numbers))
            ->map(fn ($number) => (int) $number)
            ->filter(fn ($number) => $number > 0)
            ->unique()
            ->sort()
            ->values();

        $missingFromCustomer = $customerNumbers->isNotEmpty()
            ? $invoiceNumbers->diff($customerNumbers)->values()
            : collect();

        $notInSystem = $customerNumbers->diff($invoiceNumbers)->values();

        return [
            'customer' => $customer,
            'customerId' => $customerId,
            'from' => $from,
            'to' => $to,
            'invoices' => $invoices,
            'invoiceNumbers' => $invoiceNumbers,
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
            'totalDue' => $totalDue,
            'customerNumbers' => $customerNumbers,
            'missingFromCustomer' => $missingFromCustomer,
            'notInSystem' => $notInSystem,
        ];
    }

    public function customerLedgerDispute(Request $req)
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        $breadcrumb = [
            'subtitle' => 'Check',
            'title' => 'Customer Ledger Dispute / Missing Bills',
            'link' => 'Customer Ledger Dispute / Missing Bills',
        ];

        return view('customerledgerhistory.dispute_missing_bills', array_merge(
            $this->customerLedgerDisputeData($req),
            ['breadcrumb' => $breadcrumb]
        ));
    }

    public function customerLedgerDisputePdf(Request $req)
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        $data = $this->customerLedgerDisputeData($req);
        $pdf = FacadePdf::setOptions([
            'dpi' => 150,
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'defaultFont' => 'dejavu serif',
            'chroot' => public_path(),
        ])
            ->loadView('customerledgerhistory.dispute_missing_bills_pdf', $data)
            ->setPaper('A4', 'portrait');

        return $pdf->stream('customer-ledger-dispute-proof.pdf');
    }

    public function customerLedgerDisputeMissingInvoicesPdf(Request $req)
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        $data = $this->customerLedgerDisputeData($req);
        $customer = $data['customer'];
        $missingInvoiceNumbers = $data['missingFromCustomer'];

        $missingInvoices = invoice::where('customerid', $data['customerId'])
            ->whereIn('id', $missingInvoiceNumbers)
            ->orderBy('id', 'asc')
            ->get();

        $invoiceData = [];
        foreach ($missingInvoices as $inv) {
            $items = salesitem::where('invoiceid', $inv->id)->orderBy('id')->get();

            foreach ($items as $saleItem) {
                $itemInfo = item::where('id', $saleItem->itemid)
                    ->select('id', 'itemsname', 'mrp', 'unit')
                    ->first();

                $saleItem->itemidorg = $itemInfo ? $itemInfo->id : ($saleItem->itemid ?? '-');
                $saleItem->itemname = $itemInfo ? $itemInfo->itemsname : ($saleItem->unstockedname ?? 'N/A');
                $saleItem->mrp = $itemInfo ? $itemInfo->mrp : null;
                $saleItem->unit = $itemInfo ? $itemInfo->unit : ($saleItem->unit ?? 'pcs');
                $saleItem->nos = $saleItem->quantity ?? 1;
                $saleItem->subtotal = $saleItem->subtotal ?? (($saleItem->price ?? 0) * ($saleItem->quantity ?? 1));
            }

            $invoiceData[] = [
                'invoice' => $inv,
                'items' => $items,
            ];
        }

        $pdf = FacadePdf::setOptions([
            'dpi' => 150,
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'defaultFont' => 'NotoSansDevanagari',
            'chroot' => public_path(),
        ])
            ->loadView('customerledgerhistory.print_all_customer_invoices', [
                'customer' => $customer,
                'invoiceData' => $invoiceData,
                'from' => $data['from'],
                'to' => $data['to'],
            ])
            ->setPaper('A5', 'portrait');

        return $pdf->stream('missing_customer_invoices.pdf');
    }

    public function returnchoosendatehistroycashandcredit(Request $req)
    {
        if (Auth::check()) {
            $this->convertBsLedgerDates($req, [
                'date1_bs' => 'date1',
                'date2_bs' => 'date2',
            ]);

            $breadcrumb = [
                'subtitle' => 'View  (CASH / CREDIT)',
                'title' => ' Customers Ledger/ Statement (CASH / CREDIT)',
                'link' => ' Customers Ledger Statement (CASH / CREDIT)'
            ];
    
            $customeridfor = $req->customerid;
    
            $forcashreceiptno = customerledgerdetails::where('invoicetype', 'payment')
                ->where('customerid', $customeridfor)
                ->pluck('id')
                ->first();
    
            $creditNoteQuery = CreditnotesCustomerledgerdetail::where('customerid', $req->customerid);
            if ($req->date1 && $req->date2) {
                $creditNoteQuery->whereBetween('date', [$req->date1, $req->date2]);
            }
            $creditnoteledger = $creditNoteQuery->get();
            $debittotalcrnotes = $creditnoteledger->sum('debit');
    
            $from = $req->date1;
            $to = $req->date2;
    
            $cusinfoforpdf = customerinfo::where('id', $req->customerid)->get();
    
            $allcusinfo = customerinfo::orderBy('id', 'DESC')->get();
    
            $querycheck = customerledgerdetails::where('customerid', $req->customerid)
                ->orderBy('date', 'DESC')
                ->orderBy('id', 'DESC');
            if ($from && $to) {
                $querycheck->whereBetween('date', [$from, $to]);
            }
    
            // Calculate sum values for debit, credit, and debit not cash
            $ledgerRows = $querycheck->get();
            $creditNoteRows = $this->creditNoteRowsForLedger($req->customerid, $from, $to);
            $mergedLedgerRows = $this->sortLedgerRows($ledgerRows->concat($creditNoteRows));
            $debittotalsumwithdate = $ledgerRows->sum('debit');
            $credittotalsumwithdate = $ledgerRows->sum('credit') + $creditNoteRows->sum('credit');
            $debitnotcash = $ledgerRows->where('invoicetype', '!=', 'cash')->sum('debit');
    
            // Pagination settings
            $perPage = 200; // Adjust according to your needs
            $page = LengthAwarePaginator::resolveCurrentPage();
            $cusledgertails = new LengthAwarePaginator(
                $mergedLedgerRows->forPage($page, $perPage)->values(),
                $mergedLedgerRows->count(),
                $perPage,
                $page,
                ['path' => $req->url(), 'query' => $req->query()]
            );
    
            // Calculate allnotcash and cts before storing them in the session
            $allnotcash = $debitnotcash;
            $cts = $credittotalsumwithdate;
    
          
    
            return view('customerledgerhistory.view_customerallledger_cashandcredit', [
                'cusinfoforpdfok' => $cusinfoforpdf,
                'debittotalcrnotes' => $debittotalcrnotes,
                'creditnoteledger' => $creditnoteledger,
                'allnotcash' => $allnotcash,
                'all' => $cusledgertails,
                'allcus' => $allcusinfo,
                'dts' => $debittotalsumwithdate,
                'cts' => $cts,
                'breadcrumb' => $breadcrumb,
                'cid' => $customeridfor,
                'from' => $from,
                'to' => $to,
                'forcashreceiptno' => $forcashreceiptno,
            ]);
        }
    }
    
    


   
    



public function pdfreturnchoosendatehistroycashandcredit(Request $req)
{
    // Check if user is authenticated
    if (Auth::check()) {
        
        // Breadcrumb information
        $breadcrumb = [
            'subtitle' => 'View',
            'title' => 'Customers Ledger Details Cash Credit',
            'link' => 'Customers Ledger Details'
        ];

        $customeridfor=$req->customerid;
        // Get date range from request
        $from = $req->date1;
        $to = $req->date2;

        // Fetch credit note ledger details
        $creditNoteQuery = CreditnotesCustomerledgerdetail::where('customerid', $req->customerid);
        if ($from && $to) {
            $creditNoteQuery->whereBetween('date', [$from, $to]);
        }
        $creditnoteledger = $creditNoteQuery->get();
        $debittotalcrnotes = $creditnoteledger->sum('debit');

        $cusinfoforpdf= customerinfo::where('id',$req->customerid)->get();
        // Initialize variables
        $cusledgertails = null;
        $debittotalsumwithdate = null;
        $credittotalsumwithdate = null;
        $debitnotcash = null;

        // Get all customer information
        $allcusinfo = customerinfo::orderBy('id', 'DESC')->get();

        if ($from == "" || $to == "") {
            // No date range specified, fetch data without filtering by date

            $cusledgertails = customerledgerdetails::where('customerid', $req->customerid)->get();

            $querycheck = customerledgerdetails::where('customerid', $req->customerid)->get();
            $creditNoteRows = $this->creditNoteRowsForLedger($req->customerid);

            // Calculate sums for debit and credit without date filtering
            $debittotalsumwithdate = $querycheck->sum('debit');
            $credittotalsumwithdate = $querycheck->sum('credit');
            $debitnotcash = $querycheck->where('invoicetype', '!=', 'cash')->sum('debit');
        } else {
            // Date range specified, fetch data within the date range

            $betweendate = customerledgerdetails::where('customerid', $req->customerid)
                ->whereBetween('date', [$from, $to])
                ->get();
            $creditNoteRows = $this->creditNoteRowsForLedger($req->customerid, $from, $to);

            // Calculate sums for debit and credit within the specified date range
            $debittotalsumwithdate = $betweendate->sum('debit');
            $credittotalsumwithdate = $betweendate->sum('credit');

            $debitnotcash = $betweendate->where('invoicetype', '!=', 'cash')->sum('debit');

            // Fetch customer ledger details within the specified date range
            $cusledgertails = customerledgerdetails::whereBetween('date', [$from, $to])->where('customerid', $req->customerid)->get();
        }

        $cusledgertails = $this->sortLedgerRows($cusledgertails->concat($creditNoteRows ?? collect()));
        $cusledgertails = $this->attachInvoiceNotes($cusledgertails);
        $credittotalsumwithdate += ($creditNoteRows ?? collect())->sum('credit');

        // Generate PDF view
        $pdfview = view('customerledgerhistory.view_customerallledger_cashandcredit_PDF', [
            'debittotalcrnotes' => $debittotalcrnotes,
            'creditnoteledger' => $creditnoteledger,
            'allnotcash' => $debitnotcash,
            'all' => $cusledgertails,
            'allcus' => $allcusinfo,
            'dts' => $debittotalsumwithdate,
            'cts' => $credittotalsumwithdate,
            'cusinfoforpdfok' => $cusinfoforpdf,
            'breadcrumb' => $breadcrumb,
            'cid' => $customeridfor,
            'from' => $from,
            'to' => $to,
        ]);

        // Generate PDF using FacadePdf
        $pdf = FacadePdf::setOptions(['dpi' => 150, 'defaultFont' => 'dejavu serif'])
            ->loadHtml($pdfview)
            ->setPaper('a4', 'landscape');
    
        // Save the PDF to a temporary file
        $pdfFile = tempnam(sys_get_temp_dir(), 'invoice');
        $pdf->save($pdfFile);

        // Send headers to instruct the browser to open the PDF in a new tab
        return response()->file($pdfFile, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="invoice.pdf"',
        ]);
    }
}

public function oldpricecheck(Request $req)
{
    if (!Auth::check()) return redirect()->route('login');

    $this->convertBsLedgerDates($req, [
        'date1_bs' => 'date1',
        'date2_bs' => 'date2',
    ]);

    $breadcrumb = [
        'subtitle' => '',
        'title'    => 'Check Old Price',
        'link'     => 'Check Old Price',
    ];

    // inputs
    $customerid = $req->input('customerid');
    $from       = $req->input('date1');
    $to         = $req->input('date2');
    $searchxx   = trim($req->input('searchxx', ''));
    $like       = "%{$searchxx}%";
    $excludedIds = collect(explode(',', (string) $req->input('exclude_ids', '')))
        ->filter(fn ($id) => ctype_digit(trim((string) $id)))
        ->map(fn ($id) => (int) $id)
        ->unique()
        ->values();

    // only load data after any filter/search
    $searched = $req->filled('customerid') || $req->filled('searchxx') || $req->filled('date1') || $req->filled('date2');

    // resolve table names from your models (you said you already import them)
    $tblSales = (new salesitem)->getTable();
    $tblItem  = (new item)->getTable();
    $tblInv   = (new invoice)->getTable();
    $tblCust  = (new customerinfo)->getTable();

    // defaults so Blade never errors
    $cus = new \Illuminate\Pagination\LengthAwarePaginator(
        collect(), 0, 100, $req->input('page', 1), ['path' => $req->url(), 'query' => $req->query()]
    );
    $cid = null;
    // $allnotcash = 0; $cts = 0; $dts = 0;
    $betweendate = customerledgerdetails::where('customerid', $req->customerid)->get();

    $debittotalsumwithdate = $betweendate->sum('debit');
    $credittotalsumwithdate = $betweendate->sum('credit');

    $debitnotcash = $betweendate->where('invoicetype', '!=', 'cash')->sum('debit');
    $all = new \Illuminate\Pagination\LengthAwarePaginator(
        collect(), 0, 100, $req->input('page', 1), ['path' => $req->url(), 'query' => $req->query()]
    );
    $cusinfoforpdfok = collect();
    $itemQuantitySummary = collect();

    if ($searched) {
        $q = salesitem::from($tblSales.' as s')
            ->leftJoin($tblItem.' as it', 'it.id', '=', 's.itemid')
            ->leftJoin($tblInv.' as inv', 'inv.id', '=', 's.invoiceid')
            ->leftJoin($tblCust.' as c', 'c.id', '=', 'inv.customerid');

        if (!empty($customerid)) {
            $q->where('inv.customerid', $customerid);
            $cid = $customerid;

             $cinfo = customerinfo::select('id','name','address','email','phoneno','alternate_phoneno','remarks','is_safe_customer')
                    ->find($customerid);
            if ($cinfo) $cusinfoforpdfok = collect([$cinfo]);
        }

        if (!empty($from) && !empty($to)) {
            $q->whereBetween('s.date', [$from, $to]);
        }

        if ($searchxx !== '') {
            $q->where(function ($qq) use ($like) {
                $qq->orWhere('it.itemsname', 'like', $like)
                   ->orWhere('s.unstockedname', 'like', $like)
                   ->orWhere('c.name', 'like', $like)
                   ->orWhere('s.invoiceid', 'like', $like)
                   ->orWhere('s.date', 'like', $like)
                   ->orWhereRaw('CAST(s.quantity AS CHAR) LIKE ?', [$like])
                   ->orWhereRaw('CAST(s.price AS CHAR) LIKE ?',    [$like])
                   ->orWhereRaw('CAST(s.subtotal AS CHAR) LIKE ?', [$like]);
            });

            $summaryRows = salesitem::from($tblSales.' as s')
                ->leftJoin($tblItem.' as it', 'it.id', '=', 's.itemid')
                ->leftJoin($tblInv.' as inv', 'inv.id', '=', 's.invoiceid')
                ->when(!empty($customerid), fn ($query) => $query->where('inv.customerid', $customerid))
                ->when(!empty($from) && !empty($to), fn ($query) => $query->whereBetween('s.date', [$from, $to]))
                ->when($excludedIds->isNotEmpty(), fn ($query) => $query->whereNotIn('s.id', $excludedIds))
                ->where(function ($query) use ($like) {
                    $query->where('it.itemsname', 'like', $like)
                        ->orWhere('s.unstockedname', 'like', $like);
                })
                ->select(['s.quantity', 's.unit'])
                ->get();

            $itemQuantitySummary = $summaryRows
                ->groupBy(fn ($row) => strtolower(trim((string) ($row->unit ?: 'unit'))))
                ->map(function ($rows, $unit) {
                    return (object) [
                        'unit' => $unit,
                        'quantity' => $rows->sum(fn ($row) => (float) $row->quantity),
                    ];
                })->values();
        }

        $cus = $q->orderByDesc('s.id')
            ->select([
                's.id','s.date','s.created_at','s.invoiceid','s.unstockedname','s.quantity','s.price','s.subtotal','s.unit',
                'inv.inv_type as inv_type',
                'c.id as customeridx','c.name as customername',
                'it.itemsname as itemname','it.mrp as itemprice','it.costprice as itemdlp',
            ])
            ->paginate(100)
            ->appends($req->only(['customerid','date1','date2','searchxx']));
    }

    // === AJAX branch: return only the HTML block for table+pagination ===
    if ($req->ajax() || $req->boolean('ajax')) {
        $html = view('customerledgerhistory._items_block', [
            'cus'                  => $cus,
            'searchxx'             => $searchxx,
            'itemQuantitySummary' => $itemQuantitySummary,
        ])->render();

        return response()->json(['html' => $html]);
    }

    // Full page (first load or non-AJAX navigation)
    return view('customerledgerhistory.customersoldpricecheck', [
        'breadcrumb'      => $breadcrumb,
        'cus'             => $cus,
        'cid'             => $cid,
        'from'            => $from,
        'to'              => $to,
        'allnotcash' => $debitnotcash,
        'dts' => $debittotalsumwithdate,
        'cts' => $credittotalsumwithdate,
        
        'all'             => $all,
        'cusinfoforpdfok' => $cusinfoforpdfok,
        'searchxx'        => $searchxx,
        'searched'        => $searched,
        'itemQuantitySummary' => $itemQuantitySummary,
    ]);
}







    public function returndeletedinvoice()
    {
        if(Auth::check()){

            $breadcrumb= [
                'subtitle'=>'View',
                'title'=>'View Deleted Invoices',
                'link'=>'View Deleted Invoices'
            ];
       
         $alldata=BackupInvoice::orderBy('id','DESC')->get();
       

         return view('deletedbill.deletedinvoice',['all'=>$alldata,'breadcrumb'=>$breadcrumb]);

       
    }

    return redirect('/login');
    }



    public function onlyviewbillafterbill( Request $req)
    {
        if(Auth::check()){

            $breadcrumb = [
                'subtitle' => '',
                'title' => 'Search Bill No',
                'link' => 'Search Bill No'
            ];
        
            $itemsname = item::where('id', $req->customerid)->get();
            $invoiceid = $this->resolveInvoiceId($req->invoiceid);
            if (!$invoiceid) {
                return redirect()->route('customer.billno')->with('error', 'Invoice not found.');
            }
        
            // Legacy invoices do not have a vatBill relationship. VAT-system bills
            // are stored separately, so load the legacy invoice by itself here.
            $allInvoices = invoice::where('id', $invoiceid)->get();
        
            $allcusbyid = salesitem::where('invoiceid', $invoiceid)->orderBy('id')->get();
            $customerinfodetails = null;
            $paymentCustomer = null;
            $totalDueAmount = 0;

            $cusleddetaiforinvoicetype = customerledgerdetails::where('invoiceid', $invoiceid)->get();
            $forinvoicetype = $cusleddetaiforinvoicetype->first();           
        
            foreach ($allcusbyid as $data) {
                $item = item::where('id', $data->itemid)->select('id','itemsname', 'mrp','unit')->first();
                if ($item) {
                    $data->itemid = $item->itemsname;
                    $data->itemidorg = $item->id;

                    $data->mrp = $item->mrp;
                    $data->unit = $item->unit;
                } else {
                    $data->itemid = $data->unstockedname;
                }
            }
        
            foreach ($allInvoices as $data) {
                if ($data->customerid) {
                    $customerinfodetails = customerinfo::where('id', $data->customerid)->get();
                    $paymentCustomer = $customerinfodetails->first();
                    $totalDueAmount = $this->customerTotalDueForMessage($data->customerid);
                }
            }
        
            return view('customerledgerhistory.customerbillonlyview', [
                'allinvoices' => $allInvoices,
                'allcusbyid' => $allcusbyid,
                'itemsname' => $itemsname,
                'invoiceid' => $invoiceid,
                'cinfodetails' => $customerinfodetails,
                'paymentCustomer' => $paymentCustomer,
                'totalDueAmount' => $totalDueAmount,
                'forinvoicetype'=>$forinvoicetype,
                'breadcrumb' => $breadcrumb
            ]);
        }
    }
    

    /**
     * Send SMS for a specific invoice
     */
    public function sendInvoiceSms(Request $req, $invoiceid)
    {
        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        try {
            $invoice = invoice::find($invoiceid);
            if (!$invoice) {
                return response()->json(['success' => false, 'message' => 'Invoice not found'], 404);
            }

            if ($invoice->inv_type !== 'credit') {
                return response()->json([
                    'success' => false,
                    'message' => 'SMS is only sent for credit invoices.',
                ], 400);
            }

            $customer = customerinfo::find($invoice->customerid);
            if (!$customer || !$customer->phoneno) {
                return response()->json(['success' => false, 'message' => 'Customer or phone number not found'], 404);
            }

            // Format phone number
            $phone = preg_replace('/\D+/', '', ($customer->phoneno ? $customer->phoneno : ''));
            if (strlen($phone) === 10) {
                $phone = '977' . $phone;
            }

            $existingLog = SmsLog::where('invoice_id', $invoice->id)
                ->where('sms_type', 'invoice_created')
                ->latest()
                ->first();

            if ($req->boolean('auto_send') && $existingLog && $existingLog->status === 'sent') {
                return response()->json([
                    'success' => true,
                    'message' => 'SMS already sent to ' . $phone,
                    'phone' => $phone,
                    'already_sent' => true,
                ]);
            }

            $totalDueAmount = $this->customerTotalDueForMessage($invoice->customerid);

            $invoice->load(['customer', 'salesitems.item']);
            $invoiceMessage = InvoiceSmsHelper::invoiceCreatedMessage($invoice, $totalDueAmount);

            // Send SMS
            $smsService = new SmsService();
            $smsResponse = $smsService->send($phone, $invoiceMessage);

            if ($smsResponse['success']) {
                if (!$existingLog) {
                    SmsLog::create([
                        'invoice_id' => $invoice->id,
                        'customer_id' => $invoice->customerid,
                        'phone_number' => $phone,
                        'message' => $invoiceMessage,
                        'sms_type' => 'invoice_created',
                        'status' => 'sent',
                        'api_response' => json_encode($smsResponse),
                        'sent_at' => now(),
                    ]);
                } else {
                    $existingLog->update([
                        'status' => 'sent',
                        'api_response' => json_encode($smsResponse),
                        'sent_at' => now(),
                    ]);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'SMS sent successfully to ' . $phone,
                    'phone' => $phone
                ]);
            } else {
                $smsError = $smsResponse['error'] ?? $smsResponse['body'] ?? json_encode($smsResponse['data'] ?? $smsResponse);

                if ($existingLog) {
                    $existingLog->update([
                        'status' => 'failed',
                        'api_response' => json_encode($smsResponse),
                    ]);
                } else {
                    SmsLog::create([
                        'invoice_id' => $invoice->id,
                        'customer_id' => $invoice->customerid,
                        'phone_number' => $phone,
                        'message' => $invoiceMessage,
                        'sms_type' => 'invoice_created',
                        'status' => 'failed',
                        'api_response' => json_encode($smsResponse),
                    ]);
                }

                return response()->json([
                    'success' => false,
                    'message' => 'Failed to send SMS: ' . ($smsError ?: 'Unknown error'),
                ], 400);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }


    }
