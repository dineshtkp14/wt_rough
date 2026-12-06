@extends('layouts.master')
@include('layouts.breadcrumb')

@section('content')
<div class="main-content"> 
    @yield('breadcrumb')

    <div class="container">
        @if (Session::has('error'))
        <div class="alert bg-danger text-white w-50">
            {{ Session::get('error') }}
        </div>
        @endif
    </div>

    <div class="payment-page-actions">
        <a href="{{ route('cashreceipt.search') }}" class="btn btn-primary"><i class="fas fa-search"></i> Search Cash Receipt</a>
        <a href="{{ route('customerinfos.create') }}" class="btn btn-success"><i class="fas fa-user-plus"></i> Add New Customer</a>
    </div>

    <!-- Fetch data of the item being edited and populate form fields -->
    <div class="container">
        @if ($payment)
        <h4 class="payment-receipt-title">Edit Cash Receipt No: {{$payment->display_receipt_no}}</h4>
        <form class="row gx-5 gy-3" action="{{ route('cpayments.update', $payment->id) }}" method="post">
        @method('PUT')
        @else
        <h4>Cash Receipt No: {{$displayReceiptNo ?? $nextUserId}}</h4>
        <form class="row gx-5 gy-3" action="{{ route('cpayments.store') }}" method="post">
        @endif
            @csrf
            <input type="hidden" id="customerIdInput" name="customerid" value="{{ old('customerid', $payment ? $payment->customerid : '') }}">
            <input type="hidden" name="redirect_to" value="{{ old('redirect_to', request('redirect_to', '')) }}">

            <div class="py-4 d-flex justify-content-between align-items-center payment-search-row has-prefilled-customer">
                <div style="width:340px"><div class="search-box"><input type="text" class="search-input" placeholder="Search Customer" id="searchCustomerInput" value="{{ $customer?->name }}" autocomplete="off"><i class="fas fa-search search-icon"></i><div class="result-wrapper" id="customerResultWrapper" style="display:none"><div id="customerResultList"></div></div></div></div>
                <strong class="customer-summary-slot">{{ $customer?->name ?? 'Customer not found' }}</strong>
                <div style="width:250px"><div class="input-group mb-1"><span class="input-group-text">Date: <span style="color:red">*</span></span><input type="date" class="form-control @error('date') is-invalid @enderror" id="salesDate" value="{{ old('date', $payment->date) }}" name="date"></div></div>
            </div>

            <div class="col-md-3"><div class="form-check d-flex align-items-center"><input class="form-check-input me-2" type="checkbox" id="isCheque" name="is_cheque" value="1" style="width:22px;height:22px" @checked(old('is_cheque', $payment->is_cheque))><label class="form-check-label" for="isCheque">If Cheque</label></div></div>
            <div class="col-md-4"><div class="form-check d-flex align-items-center"><input class="form-check-input me-2" type="checkbox" id="nilaccount" name="nilaccount" style="width:22px;height:22px"><label class="form-check-label" for="nilaccount">Nil Account</label></div></div>
            <div class="col-md-12"><div class="form-check d-flex align-items-center"><input class="form-check-input me-2" type="checkbox" id="disableFields" name="disableFields" style="width:22px;height:22px"><label class="form-check-label" for="disableFields">If Sales Return</label></div></div>

            <div class="col-md-12 row g-3" id="chequeDetails" style="display:{{ old('is_cheque', $payment->is_cheque) ? 'flex' : 'none' }}"><div class="col-md-4"><label>Cheque Bank *</label><input name="cheque_bank" id="chequeBank" class="form-control" value="{{ old('cheque_bank', $payment->cheque_bank) }}"></div><div class="col-md-4"><label>Cheque No. *</label><input name="cheque_no" id="chequeNo" class="form-control" value="{{ old('cheque_no', $payment->cheque_no) }}"></div><div class="col-md-4"><label>Cheque Date (B.S.) *</label><input name="cheque_exchange_date_bs" id="chequeExchangeDate" class="form-control" value="{{ old('cheque_exchange_date_bs', $payment->cheque_exchange_date ? \App\Support\NepaliDate::adToBsString($payment->cheque_exchange_date, 'en') : '') }}" placeholder="YYYY-MM-DD"></div></div>

            <div class="col-md-6"><label class="form-label">Particulars <span style="color:red">*</span></label><select id="particularsSelect" class="form-select"><option value="">-- Select Particulars --</option><option>NMB BANK - DURGA AND DINESH TRADERS</option><option>RBB BANK - MALIKA AND NAWADURGA TRADERS</option><option>CASH IN HAND</option><option>ESEWA HARI PRASAD BAJAIN</option><option value="__other__">Other</option></select><input id="otherParticulars" class="form-control mt-2" placeholder="Enter particulars"><input id="particulars" type="hidden" name="particulars" value="{{ old('particulars', $payment->particulars) }}"><input id="hiddenParticulars" type="hidden" name="hiddenParticulars" value="{{ old('particulars', $payment->particulars) }}"></div>
            <div class="col-md-6"><label class="form-label">Voucher Type <span style="color:red">*</span></label><input id="vt" class="form-control" name="vt" value="{{ old('vt', $payment->voucher_type) }}"><input id="hiddenVt" type="hidden" name="hiddenVt" value="{{ old('vt', $payment->voucher_type) }}"></div>
            <div class="col-md-6" id="additionalFieldContainer" style="display:none"><label>Credit Notes Invoice ID</label><input type="number" class="form-control" id="cninvoiceid" name="cninvoiceid" value="{{ old('cninvoiceid', $payment->cninvoiceid) }}"></div>
            <div class="col-md-6"><label class="form-label">Amount <span style="color:red">*</span></label><input type="number" class="form-control" id="amount" name="amount" value="{{ old('amount', $payment->credit) }}" style="font-weight:bold;font-size:20px"></div>
            <div class="col-md-6"><label class="form-label">Notes</label><textarea maxlength="60" class="form-control" name="notes" placeholder="Maximum 60 characters">{{ old('notes', $payment->notes) }}</textarea></div>
            <div class="col-md-12"><label class="form-label">Amount in Words:</label> <strong id="amountInWords"></strong></div>
            <div class="d-grid gap-2 pt-2 pb-4"><button type="submit" id="submitBtn" class="btn btn-lg btn-primary"><i class="fas fa-save"></i> Save Payment</button></div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const salesReturn = document.getElementById('disableFields');
    const cheque = document.getElementById('isCheque');
    const chequeDetails = document.getElementById('chequeDetails');
    const particularsSelect = document.getElementById('particularsSelect');
    const otherParticulars = document.getElementById('otherParticulars');
    const particulars = document.getElementById('particulars');
    const hiddenParticulars = document.getElementById('hiddenParticulars');
    const voucher = document.getElementById('vt');
    const hiddenVoucher = document.getElementById('hiddenVt');
    const additional = document.getElementById('additionalFieldContainer');
    const savedParticulars = particulars.value.trim();

    function syncParticulars(value) {
        const isOther = value === '__other__';
        otherParticulars.style.display = isOther ? 'block' : 'none';
        if (!isOther) otherParticulars.value = '';
        particulars.value = isOther ? otherParticulars.value.trim() : value;
        hiddenParticulars.value = particulars.value;
    }

    const matching = Array.from(particularsSelect.options).find(option => option.value === savedParticulars || option.text === savedParticulars);
    if (matching) particularsSelect.value = matching.value;
    else if (savedParticulars) { particularsSelect.value = '__other__'; otherParticulars.value = savedParticulars; }
    syncParticulars(particularsSelect.value);
    particularsSelect.addEventListener('change', () => syncParticulars(particularsSelect.value));
    otherParticulars.addEventListener('input', () => syncParticulars('__other__'));

    function syncCheque() {
        const active = cheque.checked;
        chequeDetails.style.display = active ? 'flex' : 'none';
        if (active) { voucher.value = voucher.value || 'CHEQUE DEPOSIT'; hiddenVoucher.value = voucher.value; }
    }
    cheque.addEventListener('change', syncCheque);
    syncCheque();

    salesReturn.addEventListener('change', function () {
        if (this.checked) {
            particulars.value = hiddenParticulars.value = 'salesreturn';
            voucher.value = hiddenVoucher.value = 'return';
            additional.style.display = 'block';
            particularsSelect.disabled = true;
            otherParticulars.disabled = true;
        } else {
            particularsSelect.disabled = false;
            otherParticulars.disabled = false;
            additional.style.display = 'none';
            syncParticulars(particularsSelect.value);
        }
    });

    const form = document.querySelector('form[action*="cpayments"]');
    if (form) form.addEventListener('submit', () => document.getElementById('submitBtn').disabled = true);
});
</script>

<style>
    .main-content:has(form[action*="cpayments"]){background:#eef4fb;min-height:calc(100vh - 70px);padding-bottom:50px}
    .main-content:has(form[action*="cpayments"])>.container{max-width:none!important;width:100%!important;padding-left:24px!important;padding-right:24px!important}
    .payment-page-actions{display:flex;justify-content:flex-end;gap:58px;margin:20px 5% 0 0}
    .payment-page-actions .btn{align-items:center;border:0;border-radius:10px;display:inline-flex;font-size:16px;font-weight:900;gap:8px;min-height:46px;padding:0 18px;box-shadow:0 8px 18px rgba(37,99,235,.18)}
    .payment-page-actions .btn-success{background:#198754}
    .payment-receipt-title{color:#173b72;font-size:27px;font-weight:900;margin:22px 0 12px!important}
    form[action*="cpayments"]{max-width:none;width:100%;margin:28px 0 0!important;padding:28px 32px!important;background:#fff;border:1px solid #dce6f2;border-radius:18px;box-shadow:0 12px 32px rgba(23,59,114,.10)!important;align-items:stretch!important}
    form[action*="cpayments"] .payment-search-row{padding:0 0 24px!important;margin-bottom:8px;border-bottom:1px solid #e4ebf4}
    form[action*="cpayments"] .search-input{height:46px!important;border:1px solid #c9d7e8!important;border-radius:10px!important;padding-left:42px!important}
    form[action*="cpayments"] .search-icon{top:14px!important}
    form[action*="cpayments"] .has-prefilled-customer .search-input,
    form[action*="cpayments"] .has-prefilled-customer .search-icon{display:none}
    form[action*="cpayments"] .customer-summary-slot{background:#173b72;border-radius:8px;color:#fff;font-size:16px;font-weight:900;padding:10px 14px}
    form[action*="cpayments"] .input-group-text{background:#f8fbff!important;border-color:#c9d7e8!important;color:#526987;font-weight:700}
    form[action*="cpayments"]>.col-md-3,form[action*="cpayments"]>.col-md-4,form[action*="cpayments"]>.col-md-6,form[action*="cpayments"]>.col-md-12{padding:14px 16px;border:1px solid #e2eaf4;border-radius:12px;background:#f8fbff}
    form[action*="cpayments"] .form-check-input{accent-color:#2563eb}
    form[action*="cpayments"] .form-check-label{font-weight:800;color:#173b72}
    form[action*="cpayments"] label:not(.form-check-label){display:block;margin-bottom:7px;color:#405675;font-size:12px;font-weight:900;text-transform:uppercase}
    form[action*="cpayments"] .form-control,form[action*="cpayments"] .form-select{min-height:46px;border:1px solid #c9d7e8;border-radius:9px;background:#fbfdff;font-size:15px}
    form[action*="cpayments"] textarea.form-control{min-height:110px}
    form[action*="cpayments"] #chequeDetails{align-items:stretch!important;padding:18px!important;margin:4px 0!important;border:1px solid #f4d58b;border-radius:14px;background:linear-gradient(135deg,#fff9e8,#fffdf6)}
    form[action*="cpayments"] #chequeDetails>div{padding:0 8px!important;border:0;background:transparent}
    form[action*="cpayments"] #chequeDetails input{background:#fff;border-color:#e7c979}
    form[action*="cpayments"] #amount{font-size:20px!important;font-weight:800!important;color:#173b72}
    form[action*="cpayments"] #submitBtn{height:54px;border:0;border-radius:11px;background:linear-gradient(135deg,#2563eb,#1744a0);font-size:17px;font-weight:900;box-shadow:0 8px 18px #2563eb35}
</style>
@stop
