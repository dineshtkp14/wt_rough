<?php

namespace App\Http\Livewire;

use App\Helpers\InvoiceSmsHelper;
use App\Models\customerledgerdetails;
use App\Models\customerinfo;
use App\Models\Trackcustomerinfos;
use App\Models\TrackCustomerLedger;
use App\Services\CustomerSmsNotifier;
use Barryvdh\DomPDF\Facade\Pdf as FacadePdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Livewire\WithPagination;

class AllCustomerCreditListLivewire extends Component
{
    use WithPagination;

    private const MIN_VISIBLE_BALANCE = 1.00;

    protected $paginationTheme = 'bootstrap';

    public $searchTerm = '';
    public $sortBy = 'high_to_low';
    public $safetyFilter = 'all';
    public $showQuickPaymentModal = false;
    public $showAgeBreakdownModal = false;
    public $ageBreakdownModalTitle = '';
    public $ageBreakdownModalCustomers = [];
    public $ageBreakdownIsSummary = false;
    public $quickPaymentCustomerId;
    public $quickPaymentCustomerName = '';
    public $quickPaymentCustomerPhone = '';
    public $quickPaymentDueAmount = 0;
    public $quickPaymentAmount = '';
    public $quickPaymentDate = '';
    public $quickPaymentMode = 'CASH';
    public $quickPaymentNotes = '';
    public $quickPaymentNilAccount = false;
    public $customerNotes = [];
    public $noteSaved = null;

    public function updatingSearchTerm()
    {
        $this->resetPage();
    }

    public function updatingSortBy()
    {
        $this->resetPage();
    }

    public function updatingSafetyFilter()
    {
        $this->resetPage();
    }

    public function setCustomerSafety(int $customerId, string $status): void
    {
        if (!Auth::check() || !Schema::hasColumn('customerinfos', 'is_safe_customer')) {
            return;
        }

        if (!in_array($status, ['safe', 'unsafe'], true)) {
            return;
        }

        $customer = customerinfo::findOrFail($customerId);
        $isSafe = $status === 'safe';
        $oldStatus = (bool) $customer->is_safe_customer ? 'safe' : 'unsafe';

        if ($oldStatus !== $status) {
            $customer->is_safe_customer = $isSafe;
            $customer->save();

            Trackcustomerinfos::create([
                'title' => 'Customer safety status updated',
                'updated_by' => session('user_email') ?: Auth::user()->email,
                'notes' => "Customer ID: {$customer->id} ({$customer->name}) changed from {$oldStatus} to {$status}.",
            ]);
        }

        $this->dispatchBrowserEvent('customer-safety-updated', [
            'customerId' => $customerId,
            'isSafe' => $isSafe,
        ]);
        $this->skipRender();
    }

    public function toggleCustomerSafety(int $customerId): void
    {
        if (!Auth::check() || !Schema::hasColumn('customerinfos', 'is_safe_customer')) {
            return;
        }

        $customer = customerinfo::findOrFail($customerId);
        $this->setCustomerSafety($customerId, $customer->is_safe_customer ? 'unsafe' : 'safe');
    }

    public function openQuickPayment($customerId)
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        [$ledgerTotals, $creditNoteTotals] = $this->creditSummarySubqueries();
        $query = $this->buildCustomerCreditQuery($ledgerTotals, $creditNoteTotals);
        $customer = $query->where('c.id', $customerId)->first();

        if (!$customer) {
            $this->addError('quickPaymentCustomerId', 'Customer not found.');
            return;
        }

        $this->resetValidation();
        $this->quickPaymentCustomerId = $customer->id;
        $this->quickPaymentCustomerName = trim(($customer->name ?? '') . ' | ' . ($customer->address ?? '') . ' | ' . ($customer->phoneno ?? ''));
        $this->quickPaymentCustomerPhone = preg_replace('/\D+/', '', $customer->phoneno ?? '');
        $this->quickPaymentDueAmount = max(0, (float) $customer->total_due);
        $this->quickPaymentAmount = number_format($this->quickPaymentDueAmount, 2, '.', '');
        $this->quickPaymentDate = now()->toDateString();
        $this->quickPaymentMode = 'CASH';
        $this->quickPaymentNotes = '';
        $this->quickPaymentNilAccount = false;
        $this->showQuickPaymentModal = true;
    }

    public function closeQuickPayment()
    {
        $this->showQuickPaymentModal = false;
        $this->resetValidation();
    }

    public function openAgeBreakdownModal($filter)
    {
        $allowedFilters = [
            'shop_recent_6_months',
            'customer_recent_6_months',
            'shop_old_6_months',
            'customer_old_6_months',
        ];

        if (!in_array($filter, $allowedFilters, true)) {
            return;
        }

        [$ledgerTotals, $creditNoteTotals] = $this->creditSummarySubqueries();
        $query = $this->buildCustomerCreditQuery($ledgerTotals, $creditNoteTotals);
        $this->sortBy = $filter;
        $this->applyFilters($query);
        $this->applySorting($query);

        $this->ageBreakdownModalCustomers = $query->get()->map(function ($customer) {
            return [
                'name' => $customer->name ?? '-',
                'type' => ucfirst($customer->type ?? 'Customer'),
                'address' => $customer->address ?? '-',
                'latest_date' => $customer->latest_date ?? '-',
                'total_due' => max(0, (float) $customer->total_due),
            ];
        })->values()->all();
        $this->ageBreakdownModalTitle = $this->selectedFilterLabel();
        $this->ageBreakdownIsSummary = false;
        if (method_exists($this, 'openAllAgeBreakdownModal') && $this->ageBreakdownModalTitle === 'Shop and Customer Â· 6-Month Details') {
            $this->ageBreakdownModalCustomers = collect($this->ageBreakdownModalCustomers)
                ->groupBy('category')
                ->map(function ($customers, $category) {
                    return [
                        'type' => $customers->first()['type'] ?? '-',
                        'category' => $category,
                        'total_due' => $customers->sum('total_due'),
                    ];
                })
                ->values()
                ->all();
            $this->ageBreakdownModalTitle = 'Shop and Customer - Total Amounts';
            $this->ageBreakdownIsSummary = true;
        }
        $this->showAgeBreakdownModal = true;
    }

    public function closeAgeBreakdownModal()
    {
        $this->showAgeBreakdownModal = false;
        $this->ageBreakdownModalCustomers = [];
        $this->ageBreakdownIsSummary = false;
    }

    public function openAllAgeBreakdownModal()
    {
        [$ledgerTotals, $creditNoteTotals] = $this->creditSummarySubqueries();
        $query = $this->buildCustomerCreditQuery($ledgerTotals, $creditNoteTotals);
        $currentSort = $this->sortBy;
        $this->sortBy = 'high_to_low';
        $this->applyCommonFilters($query);
        $this->sortBy = $currentSort;

        $cutoff = now()->subDays(180)->startOfDay();
        $this->ageBreakdownModalCustomers = $query->get()->filter(function ($customer) {
            return in_array(strtolower((string) ($customer->type ?? '')), ['shop', 'customer'], true)
                && !empty($customer->latest_date);
        })->map(function ($customer) use ($cutoff) {
            $latestDate = \Carbon\Carbon::parse($customer->latest_date);
            $type = strtolower((string) $customer->type);
            $period = $latestDate->gte($cutoff) ? 'Within 6 Months' : 'More Than 6 Months';

            return [
                'name' => $customer->name ?? '-',
                'type' => ucfirst($type),
                'category' => ucfirst($type) . ' · ' . $period,
                'address' => $customer->address ?? '-',
                'latest_date' => $customer->latest_date ?? '-',
                'total_due' => max(0, (float) $customer->total_due),
            ];
        })->values()->all();
        $this->ageBreakdownModalTitle = 'Shop and Customer · 6-Month Details';
        $this->showAgeBreakdownModal = true;

        $this->ageBreakdownModalCustomers = collect($this->ageBreakdownModalCustomers)
            ->groupBy('category')
            ->map(function ($customers, $category) {
                $type = $customers->first()['type'] ?? '-';
                $period = str_contains($category, 'Within 6 Months') ? 'Within 6 Months' : 'More Than 6 Months';

                return [
                    'type' => $type,
                    'category' => $type . ' - ' . $period,
                    'total_due' => $customers->sum('total_due'),
                ];
            })
            ->values()
            ->all();
        $this->ageBreakdownModalTitle = 'Shop and Customer - Total Amounts';
        $this->ageBreakdownIsSummary = true;
    }

    public function saveQuickPayment()
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        $this->validate([
            'quickPaymentCustomerId' => 'required|exists:customerinfos,id',
            'quickPaymentAmount' => 'required|numeric|min:0.01',
            'quickPaymentDate' => 'required|date',
            'quickPaymentMode' => 'required|in:CASH,FONEPAY,BANK,OTHER',
            'quickPaymentNotes' => 'nullable|string|max:1000',
        ]);

        $mode = $this->quickPaymentModeText();
        $payment = null;

        DB::transaction(function () use ($mode, &$payment) {
            $payment = new customerledgerdetails();
            $payment->customerid = $this->quickPaymentCustomerId;
            $payment->date = $this->quickPaymentDate;
            $payment->particulars = $mode;
            $payment->voucher_type = $mode;
            $payment->invoicetype = 'payment';
            $payment->credit = $this->quickPaymentAmount;
            $payment->notes = $this->quickPaymentNotes;
            $payment->added_by = session('user_email');
            $payment->save();

            if ($this->quickPaymentNilAccount) {
                $settlement = new customerledgerdetails();
                $settlement->customerid = $this->quickPaymentCustomerId;
                $settlement->date = $this->quickPaymentDate;
                $settlement->particulars = 'NIL ACCOUNT / ACCOUNT SETTLED';
                $settlement->voucher_type = 'SETTLEMENT';
                $settlement->invoicetype = 'settlement';
                $settlement->debit = 0;
                $settlement->credit = 0;
                $settlement->notes = trim(($this->quickPaymentNotes ?? '') . ' Settlement marker after payment receipt CR-(' . $payment->id . ') for amount ' . $this->quickPaymentAmount . '.');
                $settlement->added_by = session('user_email');
                $settlement->save();
            }

            TrackCustomerLedger::create([
                'title' => $this->quickPaymentNilAccount ? 'Inserted_Quick_Payment_With_Nil_Account' : 'Inserted_Quick_Payment',
                'updated_by' => session('user_email'),
                'notes' => 'Customer ID ' . $this->quickPaymentCustomerId
                    . ' inserted quick payment with particulars: ' . $mode
                    . ', voucher type: ' . $mode
                    . ', credit: ' . $this->quickPaymentAmount
                    . ', date: ' . $this->quickPaymentDate
                    . ', by ' . session('user_email'),
            ]);
        });

        $remainingDue = $this->quickPaymentNilAccount
            ? 0
            : max(0, (float) $this->quickPaymentDueAmount - (float) $this->quickPaymentAmount);
        $whatsappPhone = $this->quickPaymentCustomerPhone;

        if ($payment) {
            (new CustomerSmsNotifier())->paymentCreated($payment);
        }

        if (strlen($whatsappPhone) === 10) {
            $whatsappPhone = '977' . $whatsappPhone;
        }

        $paymentMessage = InvoiceSmsHelper::paymentReceivedMessage(
            $this->quickPaymentCustomerName ?: 'Customer',
            (float) $this->quickPaymentAmount,
            $payment->id,
            $remainingDue,
            $payment->voucher_type,
            $payment->particulars
        );

        $redirect = redirect()->route('cashreceipt.search', ['receiptno' => $payment->id])
            ->with('success', 'Payment received successfully.')
            ->with('payment_whatsapp_message', $paymentMessage);

        if ($whatsappPhone) {
            $redirect->with('payment_whatsapp_url', 'https://wa.me/' . $whatsappPhone . '?text=' . rawurlencode($paymentMessage));
        }

        return $redirect;
    }

    public function markReminderSent($customerId, $whatsappUrl)
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        if ($this->hasReminderColumn()) {
            DB::table('customerinfos')
                ->where('id', $customerId)
                ->update(['last_credit_reminder_sent_at' => now()]);
        }

        $this->dispatchBrowserEvent('open-whatsapp-reminder', ['url' => $whatsappUrl]);
    }

    public function render()
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        [$ledgerTotals, $creditNoteTotals] = $this->creditSummarySubqueries();
        $query = $this->buildCustomerCreditQuery($ledgerTotals, $creditNoteTotals);
        $this->applyFilters($query);
        $this->applySorting($query);

        // Keep the page responsive on large customer databases. Pagination
        // still exposes every customer without rendering hundreds of rows at
        // once or changing any balances.
        $customers = $query->paginate(100);

        foreach ($customers as $customer) {
            if (!array_key_exists($customer->id, $this->customerNotes)) {
                $this->customerNotes[$customer->id] = (string) ($customer->credit_list_note ?? '');
            }
        }

        [$ledgerTotalsForTotal, $creditNoteTotalsForTotal] = $this->creditSummarySubqueries();
        $totalQuery = $this->buildCustomerCreditQuery($ledgerTotalsForTotal, $creditNoteTotalsForTotal);
        $this->applyFilters($totalQuery);

        $summaryRows = $totalQuery->get();

        $totalDue = $summaryRows->sum(function ($row) {
            return max(0, (float) $row->total_due);
        });

        $creditCustomerCount = $summaryRows->count();
        $expiredCustomerCount = $summaryRows->filter(function ($row) {
            if (empty($row->latest_credit_date) || empty($row->credit_limit_days)) {
                return false;
            }

            return now()->startOfDay()->gt(
                \Carbon\Carbon::parse($row->latest_credit_date)->addDays((int) $row->credit_limit_days)->startOfDay()
            );
        })->count();
        $oldDueCustomerCount = $summaryRows->filter(function ($row) {
            return !empty($row->latest_date)
                && \Carbon\Carbon::parse($row->latest_date)->lte(now()->subDays(45));
        })->count();
        $veryOldDueCustomerCount = $summaryRows->filter(function ($row) {
            return !empty($row->latest_date)
                && \Carbon\Carbon::parse($row->latest_date)->lte(now()->subDays(180));
        })->count();
        $sixMonthCutoff = now()->subDays(180)->startOfDay();
        $ageBreakdown = [
            'shop_recent' => ['label' => 'Shop · Within 6 Months', 'count' => 0, 'total' => 0],
            'customer_recent' => ['label' => 'Customer · Within 6 Months', 'count' => 0, 'total' => 0],
            'shop_old' => ['label' => 'Shop · More Than 6 Months', 'count' => 0, 'total' => 0],
            'customer_old' => ['label' => 'Customer · More Than 6 Months', 'count' => 0, 'total' => 0],
        ];
        foreach ($summaryRows as $row) {
            $type = strtolower((string) ($row->type ?? ''));
            if (!in_array($type, ['shop', 'customer'], true)) {
                continue;
            }

            $latestDate = !empty($row->latest_date) ? \Carbon\Carbon::parse($row->latest_date) : null;
            if (!$latestDate) {
                continue;
            }
            $age = $latestDate && $latestDate->gte($sixMonthCutoff) ? 'recent' : 'old';
            $key = $type . '_' . $age;
            $ageBreakdown[$key]['count']++;
            $ageBreakdown[$key]['total'] += max(0, (float) $row->total_due);
        }
        $highestDueCustomer = $summaryRows->sortByDesc('total_due')->first();

        // When the selected filter is already "advance deposit", the summary
        // query contains exactly the same rows. Reuse it instead of running a
        // third full aggregate query.
        if ($this->sortBy === 'advance_deposit') {
            $advanceCustomers = $summaryRows->sortBy('total_due')->values();
        } else {
            [$ledgerTotalsForAdvance, $creditNoteTotalsForAdvance] = $this->creditSummarySubqueries();
            $advanceQuery = $this->buildCustomerCreditQuery($ledgerTotalsForAdvance, $creditNoteTotalsForAdvance);
            $this->applyCommonFilters($advanceQuery);
            $advanceQuery->having('total_due', '<', -self::MIN_VISIBLE_BALANCE);
            $advanceQuery->orderBy('total_due', 'asc');
            $advanceCustomers = $advanceQuery->get();
        }
        $totalAdvanceDeposit = abs($advanceCustomers->sum('total_due'));
        $todayCollectionQuery = DB::table('customerledgerdetails')
            ->where('invoicetype', 'payment')
            ->whereDate('date', now()->toDateString());
        $todayCollectionAmount = (clone $todayCollectionQuery)->sum('credit');
        $todayCollectionCount = (clone $todayCollectionQuery)->count();
        $safetyColumnAvailable = Schema::hasColumn('customerinfos', 'is_safe_customer');

        return view('livewire.all-customer-credit-list-livewire', [
            'customers' => $customers,
            'totalDue' => $totalDue,
            'totalAdvanceDeposit' => $totalAdvanceDeposit,
            'advanceCustomers' => $advanceCustomers,
            'creditCustomerCount' => $creditCustomerCount,
            'expiredCustomerCount' => $expiredCustomerCount,
            'oldDueCustomerCount' => $oldDueCustomerCount,
            'veryOldDueCustomerCount' => $veryOldDueCustomerCount,
            'ageBreakdown' => $ageBreakdown,
            'highestDueCustomer' => $highestDueCustomer,
            'todayCollectionAmount' => $todayCollectionAmount,
            'todayCollectionCount' => $todayCollectionCount,
            'safetyColumnAvailable' => $safetyColumnAvailable,
        ]);
    }

    public function generatePDF()
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        [$ledgerTotals, $creditNoteTotals] = $this->creditSummarySubqueries();
        $query = $this->buildCustomerCreditQuery($ledgerTotals, $creditNoteTotals);
        $this->applyFilters($query);
        $this->applySorting($query);

        $customers = $query->get();
        $totalDue = $customers->sum(function ($row) {
            return max(0, (float) $row->total_due);
        });
        $totalAdvanceDeposit = abs($customers->sum(function ($row) {
            return min(0, (float) $row->total_due);
        }));

        $pdfView = view('customerledgerhistory.all_customer_credit_list_pdf', [
            'customers' => $customers,
            'totalDue' => $totalDue,
            'totalAdvanceDeposit' => $totalAdvanceDeposit,
            'filterLabel' => $this->selectedFilterLabel(),
        ]);

        $pdf = FacadePdf::setOptions(['dpi' => 150, 'defaultFont' => 'dejavu serif'])->loadHtml($pdfView);
        $pdfFile = tempnam(sys_get_temp_dir(), 'all_customer_credit_list');
        $pdf->save($pdfFile);

        $todayDate = date('Y-m-d_H.i.s');
        $filename = 'all_customer_credit_list_' . $todayDate . '.pdf';

        return response()->file($pdfFile, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    private function creditSummarySubqueries()
    {
        $ledgerTotals = DB::table('customerledgerdetails')
            ->select(
                'customerid',
                DB::raw('MAX(date) as latest_date'),
                DB::raw('MAX(CASE WHEN invoicetype = "credit" THEN date END) as latest_credit_date'),
                DB::raw('MAX(CASE WHEN invoicetype = "credit" THEN credit_limit_days END) as credit_limit_days'),
                DB::raw('COALESCE(SUM(debit), 0) as total_debit'),
                DB::raw('COALESCE(SUM(credit), 0) as total_credit')
            )
            ->whereIn('invoicetype', ['credit', 'payment'])
            ->groupBy('customerid');

        $creditNoteTotals = DB::table('creditnotes_customerledgerdetails as cn')
            ->select(
                'cn.customerid',
                DB::raw('COALESCE(SUM(COALESCE(cn.debit, cn.credit, 0)), 0) as credit_note_credit')
            )
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('customerledgerdetails as oldcl')
                    ->whereColumn('oldcl.customerid', 'cn.customerid')
                    ->where(function ($match) {
                        $match->whereColumn('oldcl.cninvoiceid', 'cn.invoiceid')
                            ->orWhereColumn('oldcl.returnidforcreditnotes', 'cn.invoiceid')
                            ->orWhere(function ($sameReturn) {
                                $sameReturn->whereColumn('oldcl.date', 'cn.date')
                                    ->where(function ($returnType) {
                                        $returnType->whereIn('oldcl.particulars', ['salesreturn', 'Goods_Return'])
                                            ->orWhereIn('oldcl.voucher_type', ['return', 'Return']);
                                    })
                                    ->whereRaw('oldcl.credit BETWEEN COALESCE(cn.debit, cn.credit, 0) - 0.01 AND COALESCE(cn.debit, cn.credit, 0) + 0.01');
                            });
                    });
            })
            ->groupBy('cn.customerid');

        return [$ledgerTotals, $creditNoteTotals];
    }

    private function buildCustomerCreditQuery($ledgerTotals, $creditNoteTotals)
    {
        $selectColumns = [
            'c.id',
            'c.name',
            'c.address',
            'c.phoneno',
            'c.alternate_phoneno',
            'c.email',
            'c.type',
            'lt.latest_date',
            'lt.latest_credit_date',
            'lt.credit_limit_days',
            DB::raw('COALESCE(lt.total_debit, 0) as total_debit'),
            DB::raw('COALESCE(lt.total_credit, 0) as total_credit'),
            DB::raw('COALESCE(cnt.credit_note_credit, 0) as credit_note_credit'),
            DB::raw('(COALESCE(lt.total_debit, 0) - COALESCE(lt.total_credit, 0) - COALESCE(cnt.credit_note_credit, 0)) as total_due'),
        ];

        if ($this->hasReminderColumn()) {
            $selectColumns[] = 'c.last_credit_reminder_sent_at';
        }

        if (Schema::hasColumn('customerinfos', 'is_safe_customer')) {
            $selectColumns[] = 'c.is_safe_customer';
        }

        // Keep the page readable during deployment before the note migration
        // has been executed on the server.
        if (Schema::hasColumn('customerinfos', 'credit_list_note')) {
            $selectColumns[] = 'c.credit_list_note';
        }

        return DB::table('customerinfos as c')
            ->leftJoinSub($ledgerTotals, 'lt', function ($join) {
                $join->on('lt.customerid', '=', 'c.id');
            })
            ->leftJoinSub($creditNoteTotals, 'cnt', function ($join) {
                $join->on('cnt.customerid', '=', 'c.id');
            })
            ->select($selectColumns);
    }

    public function saveCustomerNote(int $customerId): void
    {
        if (!Auth::check()) {
            return;
        }

        if (!Schema::hasColumn('customerinfos', 'credit_list_note')) {
            $this->addError('customerNotes.' . $customerId, 'Run the latest database migration before saving notes.');
            return;
        }

        $note = (string) ($this->customerNotes[$customerId] ?? '');
        $this->validate([
            'customerNotes.' . $customerId => 'nullable|string|max:1000',
        ]);

        $customer = customerinfo::findOrFail($customerId);
        $oldNote = (string) ($customer->credit_list_note ?? '');

        if ($oldNote !== $note) {
            $customer->credit_list_note = $note !== '' ? $note : null;
            $customer->save();

            Trackcustomerinfos::create([
                'title' => 'Customer note updated',
                'updated_by' => session('user_email') ?: Auth::user()->email,
                'notes' => "Customer ID: {$customer->id} ({$customer->name}). Old note: "
                    . ($oldNote !== '' ? $oldNote : '[empty]')
                    . '. New note: ' . ($note !== '' ? $note : '[empty]'),
            ]);
        }

        $this->noteSaved = $customerId;
    }

    private function applyFilters($query)
    {
        $this->applyCommonFilters($query);

        if ($this->sortBy === 'advance_deposit') {
            $query->having('total_due', '<', -self::MIN_VISIBLE_BALANCE);
            return;
        }

        $query->having('total_due', '>', self::MIN_VISIBLE_BALANCE);
    }

    private function applyCommonFilters($query)
    {
        if (trim($this->searchTerm) !== '') {
            $search = '%' . trim($this->searchTerm) . '%';

            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('c.name', 'like', $search)
                    ->orWhere('c.address', 'like', $search)
                    ->orWhere('c.phoneno', 'like', $search)
                    ->orWhere('c.alternate_phoneno', 'like', $search)
                    ->orWhere('c.email', 'like', $search)
                    ->orWhere('c.id', 'like', $search);
            });
        }

        if ($this->sortBy === 'shop') {
            $query->where('c.type', 'shop');
        }

        if ($this->sortBy === 'customer') {
            $query->where('c.type', 'customer');
        }

        if ($this->sortBy === 'shop_more_than_30_days') {
            $query->where('c.type', 'shop')
                ->whereNotNull('lt.latest_date')
                ->whereDate('lt.latest_date', '<=', now()->subDays(30)->toDateString());
        }

        if (Schema::hasColumn('customerinfos', 'is_safe_customer')) {
            if ($this->safetyFilter === 'safe') {
                $query->where('c.is_safe_customer', true);
            } elseif ($this->safetyFilter === 'unsafe') {
                $query->where(function ($statusQuery) {
                    $statusQuery->where('c.is_safe_customer', false)
                        ->orWhereNull('c.is_safe_customer');
                });
            }
        }

        if ($this->sortBy === 'more_than_45_days') {
            $query->whereDate('lt.latest_date', '<=', now()->subDays(45)->toDateString());
        }

        if ($this->sortBy === 'more_than_90_days') {
            $query->whereDate('lt.latest_date', '<=', now()->subDays(90)->toDateString());
        }

        if ($this->sortBy === 'more_than_180_days') {
            $query->whereDate('lt.latest_date', '<=', now()->subDays(180)->toDateString());
        }

        if ($this->sortBy === 'latest_within_6_months') {
            $query->whereNotNull('lt.latest_date')
                ->whereDate('lt.latest_date', '>=', now()->subDays(180)->toDateString());
        }

        if (in_array($this->sortBy, ['shop_recent_6_months', 'shop_old_6_months'], true)) {
            $query->where('c.type', 'shop');
        }

        if (in_array($this->sortBy, ['customer_recent_6_months', 'customer_old_6_months'], true)) {
            $query->where('c.type', 'customer');
        }

        if (in_array($this->sortBy, ['shop_recent_6_months', 'customer_recent_6_months'], true)) {
            $query->whereNotNull('lt.latest_date')
                ->whereDate('lt.latest_date', '>=', now()->subDays(180)->toDateString());
        }

        if (in_array($this->sortBy, ['shop_old_6_months', 'customer_old_6_months'], true)) {
            $query->whereNotNull('lt.latest_date')
                ->whereDate('lt.latest_date', '<', now()->subDays(180)->toDateString());
        }

        if ($this->sortBy === 'credit_time_expired') {
            $query->whereNotNull('lt.latest_credit_date')
                ->whereNotNull('lt.credit_limit_days')
                ->whereRaw('DATE_ADD(lt.latest_credit_date, INTERVAL lt.credit_limit_days DAY) < CURDATE()');
        }
    }

    private function applySorting($query)
    {
        if ($this->sortBy === 'advance_deposit') {
            $query->orderBy('total_due', 'asc');
            return;
        }

        if ($this->sortBy === 'low_to_high') {
            $query->orderBy('total_due', 'asc');
            return;
        }

        if ($this->sortBy === 'newest') {
            $query->orderByDesc('lt.latest_date');
            return;
        }

        if ($this->sortBy === 'oldest') {
            $query->orderBy('lt.latest_date', 'asc');
            return;
        }

        $query->orderByDesc('total_due');
    }

    private function selectedFilterLabel()
    {
        return [
            'high_to_low' => 'High to Low',
            'low_to_high' => 'Low to High',
            'credit_time_expired' => 'Credit Time Expired',
            'shop' => 'Shop Only',
            'customer' => 'Customer Only',
            'advance_deposit' => 'Advance Deposit Only',
            'shop_more_than_30_days' => 'Shop · More Than 30 Days',
            'more_than_45_days' => 'More Than 45 Days',
            'more_than_90_days' => 'More Than 90 Days',
            'more_than_180_days' => 'More Than 180 Days',
            'latest_within_6_months' => 'Latest Within 6 Months',
            'shop_recent_6_months' => 'Shop · Within 6 Months',
            'customer_recent_6_months' => 'Customer · Within 6 Months',
            'shop_old_6_months' => 'Shop · More Than 6 Months',
            'customer_old_6_months' => 'Customer · More Than 6 Months',
            'newest' => 'Newest',
            'oldest' => 'Oldest',
        ][$this->sortBy] ?? 'High to Low';
    }

    private function quickPaymentModeText()
    {
        return [
            'CASH' => 'CASH',
            'FONEPAY' => 'FONEPAY',
            'BANK' => 'BANK',
            'OTHER' => 'PAYMENT',
        ][$this->quickPaymentMode] ?? 'CASH';
    }

    private function hasReminderColumn()
    {
        return Schema::hasColumn('customerinfos', 'last_credit_reminder_sent_at');
    }
}
