<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Barryvdh\DomPDF\Facade\Pdf as FacadePdf;
use App\Models\item;
use App\Models\customerinfo;
use App\Models\company;
use App\Models\invoice;
use App\Models\CreditnotesInvoice;
use App\Models\CreditnotesSalesitem;
use App\Models\Bank;
use App\Models\Expense;
use App\Models\customerledgerdetails;
use App\Models\salesitem;
use App\Models\BackupInvoice;
use App\Models\BackupSalesItem;
use App\Models\Trackinvoice;
use App\Models\pricelist;
use App\Support\NepaliDate;
use App\Models\VatFirm;
use App\Models\VatStock;
use App\Support\VatInventoryValue;
use App\Models\User;

class ModernDashboardController extends Controller
{
    public function index()
    {
        $breadcrumb = [
            'subtitle' => 'Modern Dashboard',
            'title' => 'Modern Dashboard',
            'link' => 'Modern Dashboard'
        ];

        $today = now()->toDateString();
        $month = now()->month;
        $year = now()->year;
        $todayStart = now()->startOfDay();
        $tomorrowStart = now()->addDay()->startOfDay();
        $monthStart = now()->startOfMonth();
        $nextMonthStart = now()->addMonth()->startOfMonth();

        $stats = [
            'total_items'          => item::count(),
            'low_stock_items'      => item::where('showwarning', '>', 0)->where('quantity', '>=', 1)->where('check_remove_ofs', 0)->whereRaw('quantity <= showwarning')->count(),
            'out_of_stock_items'   => item::where('quantity', '=', 0)->where('check_remove_ofs', 0)->count(),
            'total_customers'      => customerinfo::count(),
            'total_companies'      => company::count(),
            'today_invoices'       => invoice::whereBetween('inv_date', [$todayStart, $tomorrowStart])->count(),
            'month_invoices'       => invoice::whereBetween('inv_date', [$monthStart, $nextMonthStart])->count(),
            'today_credit_notes'   => CreditnotesInvoice::whereBetween('inv_date', [$todayStart, $tomorrowStart])->count(),
            'month_credit_notes'   => CreditnotesInvoice::whereBetween('inv_date', [$monthStart, $nextMonthStart])->count(),
            'bank_balance'         => (float) Bank::sum('amount'),
            'month_expenses'       => (float) Expense::whereBetween('date', [$monthStart, $nextMonthStart])->sum('amount'),
            // Read both totals in one aggregate query.  This preserves the
            // existing balance calculation while avoiding two full-table scans.
            'pending_payments'     => 0,
        ];
        $ledgerTotals = customerledgerdetails::selectRaw(
            'COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit'
        )->first();
        $stats['pending_payments'] = max(
            0,
            (float) $ledgerTotals->total_debit - (float) $ledgerTotals->total_credit
        );
        $onlineUsers = Schema::hasColumn('users', 'last_activity_at')
            ? User::where('last_activity_at', '>=', now()->subMinutes(5))->orderBy('email')->get(['name', 'email', 'last_activity_at', 'last_login_at', 'last_logout_at'])
            : collect();
        $stats['online_users'] = $onlineUsers->count();

        $inventoryValueSummary = $this->actualCostInventoryValueSummary();

        $todaySales = (float) invoice::whereBetween('inv_date', [$todayStart, $tomorrowStart])->sum('total');
        $todayCashSales = (float) invoice::whereBetween('inv_date', [$todayStart, $tomorrowStart])->where('inv_type', 'cash')->sum('total');
        $todayPayments = (float) customerledgerdetails::whereBetween('date', [$todayStart, $tomorrowStart])
            ->where('invoicetype', 'payment')->sum('credit');
        $chequesDueToday = customerledgerdetails::with('customer')
            ->where('invoicetype', 'payment')
            ->where('is_cheque', true)
            ->where('cheque_exchanged', false)
            ->whereBetween('cheque_exchange_date', [$todayStart, $tomorrowStart])
            ->orderBy('id')
            ->get();
        $todayExpenses = (float) Expense::whereBetween('date', [$todayStart, $tomorrowStart])->sum('amount');
        $unmatchedBankTransactions = Schema::hasTable('bank_statement_transactions')
            ? DB::table('bank_statement_transactions')->where('status', 'unmatched')->count()
            : 0;
        $todayPulse = [
            'sales' => $todaySales,
            'collected' => $todayCashSales + $todayPayments,
            'expenses' => $todayExpenses,
            'net_cash' => $todayCashSales + $todayPayments - $todayExpenses,
            'outstanding' => $stats['pending_payments'],
            'bank_unmatched' => $unmatchedBankTransactions,
        ];

        $startDate = now()->subDays(29)->startOfDay();
        $endDate   = now()->endOfDay();
        $dailySalesRaw = invoice::select(DB::raw('DATE(inv_date) as date'), DB::raw('SUM(total) as total'))
            ->whereBetween('inv_date', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('total', 'date');

        $dailyLabels = [];
        $dailyData   = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $dailyLabels[] = now()->subDays($i)->format('M d');
            $dailyData[]   = (float) ($dailySalesRaw[$date] ?? 0);
        }
        $dailySales = ['labels' => $dailyLabels, 'data' => $dailyData];

        $topSellingItems = salesitem::query()
            ->leftJoin('items', 'salesitems.itemid', '=', 'items.id')
            ->select('salesitems.itemid')
            ->selectRaw("COALESCE(items.itemsname, salesitems.unstockedname, 'Unknown') as item_name")
            ->selectRaw('SUM(salesitems.quantity) as total_qty')
            ->selectRaw('SUM(salesitems.subtotal) as total_amount')
            ->selectRaw('COUNT(DISTINCT salesitems.invoiceid) as invoice_count')
            ->selectRaw('MAX(salesitems.date) as last_sale_date')
            ->groupBy('salesitems.itemid', DB::raw("COALESCE(items.itemsname, salesitems.unstockedname, 'Unknown')"))
            ->orderByDesc('total_qty')
            ->limit(100)
            ->get()
            ->map(function ($row) {
                return [
                    'item_id' => $row->itemid,
                    'item_name' => $row->item_name,
                    'total_qty' => (float) $row->total_qty,
                    'total_amount' => (float) $row->total_amount,
                    'invoice_count' => (int) $row->invoice_count,
                    'last_sale_date' => $row->last_sale_date ? NepaliDate::adToBsString($row->last_sale_date, 'en') : '-',
                ];
            });

        $topLabels = [];
        $topData   = [];
        foreach ($topSellingItems->take(5) as $row) {
            $topLabels[] = $row['item_name'];
            $topData[]   = $row['total_qty'];
        }
        if (empty($topLabels)) {
            $topLabels = ['No Data'];
            $topData   = [0];
        }
        $topItems = ['labels' => $topLabels, 'data' => $topData];

        $paymentModesRaw = invoice::select('inv_type', DB::raw('COUNT(*) as count'))
            ->whereBetween('inv_date', [$monthStart, $nextMonthStart])
            ->groupBy('inv_type')
            ->pluck('count', 'inv_type');

        $payLabels = [];
        $payData   = [];
        $modeMap   = ['cash' => 'Cash', 'credit' => 'Credit', 'bank' => 'Bank'];
        foreach ($modeMap as $key => $label) {
            if (isset($paymentModesRaw[$key])) {
                $payLabels[] = $label;
                $payData[]   = (int) $paymentModesRaw[$key];
            }
        }
        if (empty($payLabels)) {
            $payLabels = ['Cash', 'Credit', 'Bank'];
            $payData   = [0, 0, 0];
        }
        $paymentModes = ['labels' => $payLabels, 'data' => $payData];

        $stockCounts = item::where('check_remove_ofs', 0)
            ->selectRaw(''
                . 'SUM(CASE WHEN quantity > 0 THEN 1 ELSE 0 END) as in_stock, '
                . 'SUM(CASE WHEN showwarning > 0 AND quantity >= 1 AND quantity <= showwarning THEN 1 ELSE 0 END) as low_stock, '
                . 'SUM(CASE WHEN quantity = 0 THEN 1 ELSE 0 END) as out_of_stock'
            )->first();
        $inStock    = (int) ($stockCounts->in_stock ?? 0);
        $lowStock   = (int) ($stockCounts->low_stock ?? 0);
        $outOfStock = (int) ($stockCounts->out_of_stock ?? 0);
        $stockStatus = ['labels' => ['In Stock', 'Low Stock', 'Out of Stock'], 'data' => [$inStock, $lowStock, $outOfStock]];

        $recentInvoicesRaw = invoice::join('customerinfos', 'invoices.customerid', '=', 'customerinfos.id')
            ->select('invoices.id', 'invoices.total as amount', 'invoices.inv_type as type', 'invoices.inv_date as date', 'invoices.added_by', 'customerinfos.name as customer')
            ->orderByDesc('invoices.inv_date')
            ->orderByDesc('invoices.id')
            ->limit(100)
            ->get();

        $paidRecentInvoiceIds = customerledgerdetails::whereIn('invoiceid', $recentInvoicesRaw->pluck('id'))
            ->where('credit', '>', 0)
            ->pluck('invoiceid')
            ->flip();
        $invoiceRecords = invoice::whereIn('id', $recentInvoicesRaw->pluck('id'))
            ->get()
            ->keyBy('id');
        $recentInvoices = [];
        foreach ($recentInvoicesRaw as $inv) {
            $invoiceRecord = $invoiceRecords->get($inv->id);
            $isPaid = ($inv->type === 'cash') || isset($paidRecentInvoiceIds[$inv->id]);
            $recentInvoices[] = [
                'invoice_id' => $inv->id,
                'id'       => $invoiceRecord?->visible_invoice_no ?? $inv->id,
                'customer' => $inv->customer,
                'amount'   => (float) $inv->amount,
                'type'     => ucfirst($inv->type),
                'date'     => NepaliDate::adToBsString($inv->date, 'en'),
                'is_today' => $inv->date && date('Y-m-d', strtotime($inv->date)) === $today,
                'status'   => $isPaid ? 'paid' : 'pending',
                'created_by' => $inv->added_by ?? '-',
            ];
        }

        $recentPaymentsRaw = customerledgerdetails::join('customerinfos', 'customerledgerdetails.customerid', '=', 'customerinfos.id')
            ->select('customerinfos.name as customer', 'customerledgerdetails.credit as amount', 'customerledgerdetails.date', 'customerledgerdetails.id', 'customerledgerdetails.added_by', 'customerledgerdetails.bank_deposit', 'customerledgerdetails.counter_deposit', 'customerledgerdetails.particulars', 'customerledgerdetails.voucher_type')
            ->where('customerledgerdetails.invoicetype', 'payment')
            ->orderByDesc('customerledgerdetails.date')
            ->orderByDesc('customerledgerdetails.id')
            ->limit(100)
            ->get();

        $paymentRecords = customerledgerdetails::whereIn('id', $recentPaymentsRaw->pluck('id'))
            ->get()
            ->keyBy('id');
        $recentPayments = [];
        foreach ($recentPaymentsRaw as $pay) {
            $paymentRecord = $paymentRecords->get($pay->id);
            $mode = trim($pay->voucher_type ?? '');
            if (empty($mode)) {
                $mode = trim($pay->particulars ?? '');
            }
            if (empty($mode)) {
                $mode = 'Cash';
            }
            if (str_contains(strtolower($mode), 'fonepay')) {
                $mode = 'FonePay Payment';
            }

            $recentPayments[] = [
                'payment_id' => $pay->id,
                'customer' => $pay->customer,
                'amount'   => (float) $pay->amount,
                'mode'     => $mode,
                'date'     => NepaliDate::adToBsString($pay->date, 'en'),
                'is_today' => $pay->date && date('Y-m-d', strtotime($pay->date)) === $today,
                'receipt'  => $paymentRecord?->display_receipt_no ?? $pay->id,
                'created_by' => $pay->added_by ?? '-',
            ];
        }

        $recentCreditNotesRaw = CreditnotesInvoice::leftJoin('customerinfos', 'creditnotes_invoices.customerid', '=', 'customerinfos.id')
            ->select('creditnotes_invoices.id', 'creditnotes_invoices.total as amount', 'creditnotes_invoices.inv_date as date', 'creditnotes_invoices.added_by', 'customerinfos.name as customer')
            ->orderByDesc('creditnotes_invoices.inv_date')
            ->orderByDesc('creditnotes_invoices.id')
            ->limit(100)
            ->get();

        $recentCreditNotes = [];
        foreach ($recentCreditNotesRaw as $note) {
            $recentCreditNotes[] = [
                'credit_note_id' => $note->id,
                'id' => 'CN-' . $note->id,
                'customer' => $note->customer ?? 'N/A',
                'amount' => (float) $note->amount,
                'date' => $note->date ? NepaliDate::adToBsString($note->date, 'en') : '-',
                'is_today' => $note->date && date('Y-m-d', strtotime($note->date)) === $today,
                'created_by' => $note->added_by ?? '-',
            ];
        }

        $recentDeletedInvoicesRaw = BackupInvoice::leftJoin('customerinfos', 'backup_invoices.customerid', '=', 'customerinfos.id')
            ->select('backup_invoices.id', 'backup_invoices.invoice_id', 'backup_invoices.total as amount', 'backup_invoices.inv_type as type', 'backup_invoices.inv_date as date', 'backup_invoices.created_at', 'backup_invoices.added_by', 'customerinfos.name as customer')
            ->orderByDesc('backup_invoices.created_at')
            ->orderByDesc('backup_invoices.id')
            ->limit(100)
            ->get();

        $deletionActors = Trackinvoice::where('title', 'invoice_deleted')
            ->whereIn('bill_no', $recentDeletedInvoicesRaw->pluck('invoice_id')->all())
            ->orderByDesc('id')
            ->get()
            ->unique('bill_no')
            ->pluck('updated_by', 'bill_no');

        $recentDeletedInvoices = [];
        foreach ($recentDeletedInvoicesRaw as $deleted) {
            $recentDeletedInvoices[] = [
                'backup_id' => $deleted->id,
                'invoice_id' => $deleted->invoice_id,
                'id' => 'INV-' . $deleted->invoice_id,
                'customer' => $deleted->customer ?? 'N/A',
                'amount' => (float) $deleted->amount,
                'type' => ucfirst($deleted->type ?? '-'),
                'date' => $deleted->date ? NepaliDate::adToBsString($deleted->date, 'en') : '-',
                'deleted_at' => $deleted->created_at ? \Carbon\Carbon::parse($deleted->created_at)->format('Y-m-d H:i') : '-',
                'is_today' => $deleted->date && date('Y-m-d', strtotime($deleted->date)) === $today,
                'deleted_by' => $deletionActors[$deleted->invoice_id] ?? ($deleted->added_by ?? '-'),
            ];
        }

        $lowStockAlertsRaw = item::where('showwarning', '>', 0)
            ->where('quantity', '>=', 1)
            ->where('check_remove_ofs', 0)
            ->whereRaw('quantity <= showwarning')
            ->select('itemsname as item', 'quantity as current', 'showwarning as threshold', 'companyid')
            ->with('company')
            ->limit(5)
            ->get();

        $lowStockAlerts = [];
        foreach ($lowStockAlertsRaw as $alert) {
            $lowStockAlerts[] = [
                'item'      => $alert->item,
                'current'   => (float) $alert->current,
                'threshold' => (float) $alert->threshold,
                'company'   => $alert->company->name ?? 'Unknown',
            ];
        }

        return view('dashboard.moderndashboard', compact(
            'breadcrumb',
            'stats',
            'dailySales',
            'topItems',
            'paymentModes',
            'stockStatus',
            'recentInvoices',
            'recentPayments',
            'recentCreditNotes',
            'recentDeletedInvoices',
            'lowStockAlerts',
            'topSellingItems'
            ,'todayPulse', 'onlineUsers', 'chequesDueToday', 'inventoryValueSummary'
        ));
    }

    private function actualCostInventoryValueSummary(): array
    {
        $firmNames = [
            'durga_dinesh' => 'DURGA AND DINESH TRADERS',
            'malika_nawadurga' => 'MALIKA AND NAWADURGA TRADERS',
        ];

        $values = [];
        foreach ($firmNames as $key => $firmName) {
            $firm = VatFirm::query()
                ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($firmName)])
                ->first();

            $values[$key] = $firm
                ? VatInventoryValue::totals(
                    VatStock::query()
                        ->where('firm_id', $firm->id)
                        ->get(['quantity', 'actual_cost_price', 'purchase_rate'])
                )['actual']
                : 0.0;
        }

        return [
            'durga_dinesh' => (float) $values['durga_dinesh'],
            'malika_nawadurga' => (float) $values['malika_nawadurga'],
            'total' => (float) ($values['durga_dinesh'] + $values['malika_nawadurga']),
        ];
    }

    public function getInvoiceData(Request $req)
    {
        // This endpoint is also used by the customer ledger's ordinary
        // invoice viewer. Keep that viewer available, but only serialize
        // cost/profit fields for an authenticated administrator.
        $isAdmin = auth()->check() && auth()->user()->isAdmin();

        $invoiceId = $req->query('invoiceid');

        $invoice = invoice::with('customer')->find($invoiceId);
        if (!$invoice) {
            return response()->json(['error' => 'Invoice not found'], 404);
        }

        $salesRows = salesitem::where('invoiceid', $invoiceId)
            ->with('item')
            ->orderBy('id')
            ->get();

        $invoiceSubtotal = (float) ($invoice->subtotal ?? 0);
        $invoiceDiscount = max(0, (float) ($invoice->discount ?? 0));
        $totalMatchedCost = 0.0;
        $totalNetProfit = 0.0;
        $matchedLineCount = 0;

        $items = $salesRows->map(function($si) use ($invoiceSubtotal, $invoiceDiscount, $isAdmin, &$totalMatchedCost, &$totalNetProfit, &$matchedLineCount) {
                $lineSubtotal = (float) ($si->subtotal ?? 0);
                // Invoice-level discount is allocated once, proportionally to
                // each line, while line discounts are already in subtotal.
                $discountShare = $invoiceSubtotal > 0
                    ? $invoiceDiscount * ($lineSubtotal / $invoiceSubtotal)
                    : 0.0;
                $netLineSales = round($lineSubtotal - $discountShare, 2);
                $quantity = (float) ($si->quantity ?? 0);
                $priceList = $this->matchPriceListForInvoiceLine($si);
                $unitCost = $priceList?->costprice;
                $mrp = $si->list_price !== null
                    ? $si->list_price
                    : ($si->item?->mrp ?? $priceList?->saleprice);
                $discountPercent = $mrp !== null && (float) $mrp > 0 && $quantity > 0
                    ? (((float) $mrp * $quantity - $netLineSales) / ((float) $mrp * $quantity)) * 100
                    : null;
                $lineProfit = $unitCost === null
                    ? null
                    : $netLineSales - ((float) $unitCost * $quantity);
                $lineCost = $unitCost === null ? null : (float) $unitCost * $quantity;
                $lineProfitPercent = $lineCost !== null && $lineCost > 0
                    ? ($lineProfit / $lineCost) * 100
                    : null;

                if ($lineProfit !== null) {
                    $matchedLineCount++;
                    $totalMatchedCost += (float) $unitCost * $quantity;
                    $totalNetProfit += $lineProfit;
                }

                $row = [
                    'item_id' => $si->itemid,
                    'item_name' => $si->item ? $si->item->itemsname : $si->unstockedname,
                    'quantity' => $quantity,
                    'unit' => $si->unit,
                    'price' => $si->price,
                    'subtotal' => $isAdmin ? $netLineSales : $si->subtotal,
                ];

                if ($isAdmin) {
                    $row['mrp'] = $mrp;
                    $row['cost_price'] = $unitCost;
                    $row['discount_percent'] = $discountPercent !== null ? round($discountPercent, 2) : null;
                    $row['net_profit'] = $lineProfit;
                    $row['profit_percent'] = $lineProfitPercent !== null ? round($lineProfitPercent, 2) : null;
                }

                return $row;
            });

        // The dashboard percentage is the invoice profit margin: profit as a
        // percentage of the invoice's net sales total. Line profit and cost
        // totals remain based only on matched Price List items.
        $overallProfitPercent = $matchedLineCount > 0 && (float) $invoice->total > 0
            ? ($totalNetProfit / (float) $invoice->total) * 100
            : null;

        $isPaid = ($invoice->inv_type === 'cash') || customerledgerdetails::where('invoiceid', $invoiceId)->where('credit', '>', 0)->exists();

        $response = [
            'invoice_id' => $invoice->id,
            'invoice_no' => $invoice->visible_invoice_no,
            'type' => $invoice->inv_type,
            'date' => $invoice->inv_date,
            'nepali_date' => NepaliDate::adToBsString($invoice->inv_date, 'en'),
            'subtotal' => $invoice->subtotal,
            'discount' => $invoice->discount,
            'total' => $invoice->total,
            'notes' => $invoice->notes,
            'added_by' => $invoice->added_by,
            'status' => $isPaid ? 'paid' : 'pending',
            'customer' => [
                'id' => $invoice->customerid,
                'name' => $invoice->customer ? $invoice->customer->name : 'N/A',
                'address' => $invoice->customer ? $invoice->customer->address : 'N/A',
                'pan_no' => $invoice->customer ? $invoice->customer->pan_no : null,
                'phoneno' => $invoice->customer ? $invoice->customer->phoneno : null,
                'email' => $invoice->customer ? $invoice->customer->email : null,
            ],
            'items' => $items,
        ];

        if ($isAdmin) {
            $response['profit'] = [
                'total_net_profit' => $matchedLineCount > 0 ? round($totalNetProfit, 2) : null,
                'total_matched_cost' => $matchedLineCount > 0 ? round($totalMatchedCost, 2) : null,
                'overall_percent_on_cost' => $overallProfitPercent !== null ? round($overallProfitPercent, 2) : null,
                'matched_line_count' => $matchedLineCount,
                'total_line_count' => $salesRows->count(),
            ];
        }

        return response()->json($response);
    }

    private function matchPriceListForInvoiceLine(salesitem $salesItem): ?pricelist
    {
        // Newer sales rows retain the exact Price List link selected at sale time.
        if (Schema::hasColumn('salesitems', 'price_list_id') && $salesItem->price_list_id) {
            $linkedPriceList = pricelist::find($salesItem->price_list_id);
            if ($linkedPriceList) return $linkedPriceList;
        }

        $item = $salesItem->item;
        $priceListColumns = ['item_id', 'product_id', 'itemid', 'productid', 'sku', 'item_sku', 'product_sku', 'itemcode', 'code'];
        $salesColumns = Schema::getColumnListing('salesitems');
        $itemColumns = Schema::getColumnListing('items');
        $availableSalesColumns = array_flip($salesColumns);
        $availableItemColumns = array_flip($itemColumns);

        foreach (['item_id', 'product_id', 'itemid', 'productid'] as $column) {
            $value = $column === 'item_id' || $column === 'product_id'
                ? $salesItem->itemid
                : ($availableSalesColumns[$column] ?? false ? $salesItem->{$column} : null);
            if ($value === null || $value === '') continue;
            foreach ($priceListColumns as $priceListColumn) {
                if (Schema::hasColumn('pricelists', $priceListColumn)) {
                    $matches = pricelist::where($priceListColumn, $value)->get();
                    if ($matches->count() === 1) return $matches->first();
                }
            }
        }

        foreach (['sku', 'item_sku', 'product_sku', 'itemcode', 'code'] as $column) {
            $value = $availableSalesColumns[$column] ?? false
                ? $salesItem->{$column}
                : ($item && ($availableItemColumns[$column] ?? false) ? $item->{$column} : null);
            if ($value === null || trim((string) $value) === '') continue;
            foreach (['sku', 'item_sku', 'product_sku', 'itemcode', 'code'] as $priceListColumn) {
                if (Schema::hasColumn('pricelists', $priceListColumn)) {
                    $matches = pricelist::where($priceListColumn, trim((string) $value))->get();
                    if ($matches->count() === 1) return $matches->first();
                }
            }
        }

        $itemName = trim((string) ($item?->itemsname ?? $salesItem->unstockedname ?? ''));
        if ($itemName === '') return null;
        $matches = pricelist::whereRaw('LOWER(TRIM(itemname)) = ?', [mb_strtolower($itemName)])->get();

        return $matches->count() === 1 ? $matches->first() : null;
    }

    public function getCreditNoteData(Request $req)
    {
        $invoiceId = $req->query('invoiceid');

        $invoice = CreditnotesInvoice::find($invoiceId);
        if (!$invoice) {
            return response()->json(['error' => 'Credit note not found'], 404);
        }

        $customer = customerinfo::find($invoice->customerid);
        $items = CreditnotesSalesitem::where('invoiceid', $invoiceId)
            ->get()
            ->map(function ($si) {
                $itemInfo = item::where('id', $si->itemid)->select('id', 'itemsname', 'mrp', 'unit')->first();

                return [
                    'item_id' => $itemInfo ? $itemInfo->id : ($si->itemid ?? '-'),
                    'item_name' => $itemInfo ? $itemInfo->itemsname : ($si->unstockedname ?? ''),
                    'mrp' => $itemInfo ? $itemInfo->mrp : ($si->mrp ?? null),
                    'quantity' => $si->quantity,
                    'unit' => $itemInfo ? $itemInfo->unit : ($si->unit ?? null),
                    'price' => $si->price,
                    'subtotal' => $si->subtotal,
                ];
            });

        return response()->json([
            'invoice_id' => $invoice->id,
            'invoice_no' => 'CN-' . $invoice->id,
            'type' => 'Credit Note',
            'date' => $invoice->inv_date,
            'nepali_date' => $invoice->inv_date ? NepaliDate::adToBsString($invoice->inv_date, 'en') : null,
            'subtotal' => $invoice->subtotal,
            'discount' => $invoice->discount,
            'total' => $invoice->total,
            'notes' => $invoice->notes,
            'added_by' => $invoice->added_by,
            'customer' => [
                'id' => $invoice->customerid,
                'name' => $customer ? $customer->name : 'N/A',
                'address' => $customer ? $customer->address : 'N/A',
                'pan_no' => $customer ? $customer->pan_no : null,
                'phoneno' => $customer ? $customer->phoneno : null,
                'email' => $customer ? $customer->email : null,
            ],
            'items' => $items,
        ]);
    }

    public function getDeletedInvoiceData(Request $req)
    {
        $invoiceId = $req->query('invoiceid');

        $invoice = BackupInvoice::where('invoice_id', $invoiceId)->latest('id')->first();
        if (!$invoice) {
            return response()->json(['error' => 'Deleted invoice not found'], 404);
        }

        $customer = customerinfo::find($invoice->customerid);
        $items = BackupSalesItem::where('invoiceid', $invoiceId)
            ->get()
            ->map(function ($si) {
                $itemInfo = item::where('id', $si->itemid)->select('id', 'itemsname', 'mrp', 'unit')->first();

                return [
                    'item_id' => $itemInfo ? $itemInfo->id : ($si->itemid ?? '-'),
                    'item_name' => $itemInfo ? $itemInfo->itemsname : ($si->unstockedname ?? ''),
                    'mrp' => $itemInfo ? $itemInfo->mrp : null,
                    'quantity' => $si->quantity,
                    'unit' => $itemInfo ? $itemInfo->unit : ($si->unit ?? null),
                    'price' => $si->price,
                    'subtotal' => $si->subtotal,
                ];
            });

        return response()->json([
            'invoice_id' => $invoice->invoice_id,
            'invoice_no' => 'INV-' . $invoice->invoice_id,
            'type' => $invoice->inv_type,
            'date' => $invoice->inv_date,
            'nepali_date' => $invoice->inv_date ? NepaliDate::adToBsString($invoice->inv_date, 'en') : null,
            'deleted_at' => $invoice->created_at ? \Carbon\Carbon::parse($invoice->created_at)->format('Y-m-d H:i') : null,
            'subtotal' => $invoice->subtotal,
            'discount' => $invoice->discount,
            'total' => $invoice->total,
            'notes' => $invoice->notes,
            'added_by' => $invoice->added_by,
            'customer' => [
                'id' => $invoice->customerid,
                'name' => $customer ? $customer->name : 'N/A',
                'address' => $customer ? $customer->address : 'N/A',
                'pan_no' => $customer ? $customer->pan_no : null,
                'phoneno' => $customer ? $customer->phoneno : null,
                'email' => $customer ? $customer->email : null,
            ],
            'items' => $items,
        ]);
    }

    public function getPaymentData(Request $req)
    {
        $paymentId = $req->query('paymentid');

        $payment = customerledgerdetails::with('customer')
            ->where('id', $paymentId)
            ->where('invoicetype', 'payment')
            ->first();

        if (!$payment) {
            return response()->json(['error' => 'Payment not found'], 404);
        }

        // Determine payment mode
        $mode = trim($payment->voucher_type ?? '');
        if (empty($mode)) {
            $mode = trim($payment->particulars ?? '');
        }
        if (empty($mode)) {
            $mode = 'Cash';
        }

        return response()->json([
            'payment_id' => $payment->id,
            'receipt_no' => $payment->display_receipt_no,
            'amount' => $payment->credit,
            'date' => $payment->date,
            'nepali_date' => NepaliDate::adToBsString($payment->date, 'en'),
            'mode' => $mode,
            'bank_deposit' => $payment->bank_deposit,
            'counter_deposit' => $payment->counter_deposit,
            'particulars' => $payment->particulars,
            'voucher_type' => $payment->voucher_type,
            'customer' => [
                'id' => $payment->customerid,
                'name' => $payment->customer ? $payment->customer->name : 'N/A',
                'address' => $payment->customer ? $payment->customer->address : 'N/A',
                'phoneno' => $payment->customer ? $payment->customer->phoneno : null,
                'email' => $payment->customer ? $payment->customer->email : null,
            ],
        ]);
    }

    public function printAllTodayInvoices(Request $req)
    {
        $today = now()->toDateString();
        $nepaliToday = NepaliDate::adToBsString($today, 'en');

        // Fetch all invoices for today with customer and items
        $invoices = invoice::with(['customer', 'salesitems.item'])
            ->whereDate('inv_date', $today)
            ->orderBy('id', 'asc')
            ->get()
            ->map(function($inv) {
                $isPaid = ($inv->inv_type === 'cash') || customerledgerdetails::where('invoiceid', $inv->id)->where('credit', '>', 0)->exists();
                return [
                    'id' => $inv->id,
                    'invoice_no' => $inv->visible_invoice_no,
                    'type' => $inv->inv_type,
                    'date' => $inv->inv_date,
                    'nepali_date' => NepaliDate::adToBsString($inv->inv_date, 'en'),
                    'subtotal' => $inv->subtotal,
                    'discount' => $inv->discount,
                    'total' => $inv->total,
                    'notes' => $inv->notes,
                    'added_by' => $inv->added_by,
                    'status' => $isPaid ? 'paid' : 'pending',
                    'customer' => [
                        'id' => $inv->customerid,
                        'name' => $inv->customer ? $inv->customer->name : 'N/A',
                        'address' => $inv->customer ? $inv->customer->address : 'N/A',
                        'pan_no' => $inv->customer ? $inv->customer->pan_no : null,
                        'phoneno' => $inv->customer ? $inv->customer->phoneno : null,
                        'email' => $inv->customer ? $inv->customer->email : null,
                    ],
                    'items' => $inv->salesitems->map(function($si) {
                        return [
                            'item_id' => $si->itemid,
                            'item_name' => $si->item ? $si->item->itemsname : $si->unstockedname,
                            'quantity' => $si->quantity,
                            'unit' => $si->unit,
                            'price' => $si->price,
                            'subtotal' => $si->subtotal,
                        ];
                    }),
                ];
            });

        // Calculate totals
        $totalInvoices = $invoices->count();
        $totalAmount = $invoices->sum('total');
        $totalPaid = $invoices->where('status', 'paid')->sum('total');
        $totalPending = $invoices->where('status', 'pending')->sum('total');

        $pdf = FacadePdf::setOptions([
            'dpi' => 150,
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'defaultFont' => 'sans-serif',
            'chroot' => public_path(),
            'enable_font_subsetting' => false,
        ])
        ->loadView('dashboard.print_all_invoices_today', [
            'invoices' => $invoices,
            'today' => $today,
            'nepaliToday' => $nepaliToday,
            'totalInvoices' => $totalInvoices,
            'totalAmount' => $totalAmount,
            'totalPaid' => $totalPaid,
            'totalPending' => $totalPending,
        ])
        ->setPaper('A5', 'portrait');

        return $pdf->stream('all_invoices_' . $today . '.pdf');
    }

    public function printAllTodayPayments(Request $req)
    {
        $today = now()->toDateString();
        $nepaliToday = NepaliDate::adToBsString($today, 'en');

        // Fetch all payments for today with customer
        $payments = customerledgerdetails::with('customer')
            ->whereDate('date', $today)
            ->where('invoicetype', 'payment')
            ->orderBy('id', 'asc')
            ->get()
            ->map(function($pay) {
                // Determine payment mode
                $mode = trim($pay->voucher_type ?? '');
                if (empty($mode)) {
                    $mode = trim($pay->particulars ?? '');
                }
                if (empty($mode)) {
                    $mode = 'Cash';
                }

                return [
                    'id' => $pay->id,
                    'receipt_no' => $pay->display_receipt_no,
                    'amount' => $pay->credit,
                    'date' => $pay->date,
                    'nepali_date' => NepaliDate::adToBsString($pay->date, 'en'),
                    'mode' => $mode,
                    'bank_deposit' => $pay->bank_deposit,
                    'counter_deposit' => $pay->counter_deposit,
                    'particulars' => $pay->particulars,
                    'customer' => [
                        'id' => $pay->customerid,
                        'name' => $pay->customer ? $pay->customer->name : 'N/A',
                        'address' => $pay->customer ? $pay->customer->address : 'N/A',
                        'phoneno' => $pay->customer ? $pay->customer->phoneno : null,
                        'email' => $pay->customer ? $pay->customer->email : null,
                    ],
                ];
            });

        // Calculate totals
        $totalPayments = $payments->count();
        $totalAmount = $payments->sum('amount');

        $pdf = FacadePdf::setOptions([
            'dpi' => 150,
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'defaultFont' => 'sans-serif',
            'chroot' => public_path(),
            'enable_font_subsetting' => false,
        ])
        ->loadView('dashboard.print_all_payments_today', [
            'payments' => $payments,
            'today' => $today,
            'nepaliToday' => $nepaliToday,
            'totalPayments' => $totalPayments,
            'totalAmount' => $totalAmount,
        ])
        ->setPaper('A5', 'portrait');

        return $pdf->stream('all_payments_' . $today . '.pdf');
    }

    public function checkToday()
    {
        $breadcrumb = [
            'subtitle' => 'Check Today',
            'title' => 'Today\'s Transactions',
            'link' => 'Check Today'
        ];

        $today = now()->toDateString();

        // Get today's invoices
        $recentInvoicesRaw = invoice::join('customerinfos', 'invoices.customerid', '=', 'customerinfos.id')
            ->select('invoices.id', 'invoices.customerid', 'invoices.total as amount', 'invoices.inv_type as type', 'invoices.inv_date as date', 'invoices.created_at', 'customerinfos.name as customer')
            ->whereDate('invoices.inv_date', $today)
            ->orderByDesc('invoices.inv_date')
            ->orderByDesc('invoices.id')
            ->get();

        $paidRecentInvoiceIds = customerledgerdetails::whereIn('invoiceid', $recentInvoicesRaw->pluck('id'))
            ->where('credit', '>', 0)
            ->pluck('invoiceid')
            ->flip();
        $invoiceRecords = invoice::whereIn('id', $recentInvoicesRaw->pluck('id'))
            ->get()
            ->keyBy('id');
        $recentInvoices = [];
        foreach ($recentInvoicesRaw as $inv) {
            $invoiceRecord = $invoiceRecords->get($inv->id);
            $isPaid = ($inv->type === 'cash') || isset($paidRecentInvoiceIds[$inv->id]);
            $recentInvoices[] = [
                'invoice_id' => $inv->id,
                'customer_id' => $inv->customerid,
                'id'       => $invoiceRecord?->visible_invoice_no ?? $inv->id,
                'customer' => $inv->customer,
                'amount'   => (float) $inv->amount,
                'type'     => ucfirst($inv->type),
                'date'     => NepaliDate::adToBsString($inv->date, 'en'),
                'time'     => $inv->created_at ? \Carbon\Carbon::parse($inv->created_at)->format('h:i A') : '-',
                'status'   => $isPaid ? 'paid' : 'pending',
            ];
        }

        // Get today's payments
        $recentPaymentsRaw = customerledgerdetails::join('customerinfos', 'customerledgerdetails.customerid', '=', 'customerinfos.id')
            ->select('customerinfos.name as customer', 'customerledgerdetails.credit as amount', 'customerledgerdetails.date', 'customerledgerdetails.created_at', 'customerledgerdetails.id', 'customerledgerdetails.bank_deposit', 'customerledgerdetails.counter_deposit', 'customerledgerdetails.particulars', 'customerledgerdetails.voucher_type')
            ->where('customerledgerdetails.invoicetype', 'payment')
            ->whereDate('customerledgerdetails.date', $today)
            ->orderByDesc('customerledgerdetails.date')
            ->orderByDesc('customerledgerdetails.id')
            ->get();

        $paymentRecords = customerledgerdetails::whereIn('id', $recentPaymentsRaw->pluck('id'))
            ->get()
            ->keyBy('id');
        $recentPayments = [];
        foreach ($recentPaymentsRaw as $pay) {
            $paymentRecord = $paymentRecords->get($pay->id);
            $mode = trim($pay->voucher_type ?? '');
            if (empty($mode)) {
                $mode = trim($pay->particulars ?? '');
            }
            if (empty($mode)) {
                $mode = 'Cash';
            }
            if (str_contains(strtolower($mode), 'fonepay')) {
                $mode = 'FonePay Payment';
            }

            $recentPayments[] = [
                'payment_id' => $pay->id,
                'customer' => $pay->customer,
                'amount'   => (float) $pay->amount,
                'mode'     => $mode,
                'date'     => NepaliDate::adToBsString($pay->date, 'en'),
                'time'     => $pay->created_at ? \Carbon\Carbon::parse($pay->created_at)->format('h:i A') : '-',
                'receipt'  => $paymentRecord?->display_receipt_no ?? $pay->id,
            ];
        }

        $todayInvoiceTotal = collect($recentInvoices)->sum('amount');
        $todayPaymentTotal = collect($recentPayments)->sum('amount');

        // Cheque exchange dates are stored in A.D. after converting the
        // B.S. date entered on the payment form. Keep the comparison date-only
        // and use the Kathmandu application date so the B.S. day does not
        // shift around midnight/server timezone boundaries.
        $today = now('Asia/Kathmandu')->toDateString();
        $chequesDueToday = customerledgerdetails::with('customer')
            ->where('invoicetype', 'payment')
            ->where('is_cheque', true)
            ->where('cheque_exchanged', false)
            ->whereNotNull('cheque_exchange_date')
            ->whereDate('cheque_exchange_date', '<=', $today)
            ->orderBy('id')
            ->get();

        return view('dashboard.checktoday', compact(
            'breadcrumb',
            'recentInvoices',
            'recentPayments',
            'todayInvoiceTotal',
            'todayPaymentTotal',
            'chequesDueToday'
        ));
    }
}
