@extends('layouts.master')
@section('content')
<div class="main-content" style="background:#eef3f9;min-height:100vh"><div class="container-fluid p-4">
<div class="d-flex justify-content-between mb-4"><div><h1 class="fw-bold">Company Purchase Bills</h1><p class="text-muted mb-1">Bills received from companies and suppliers.</p><span class="badge text-bg-primary px-3 py-2"><i class="fa fa-building me-1"></i>Selected Firm: {{ $firm->name }}</span></div><div class="d-flex gap-2 align-self-start"><a href="{{ route('vat-system.purchase-party-ledger.companies') }}" class="btn btn-outline-success"><i class="fa fa-book-open me-1"></i>Purchase Ledger</a><a href="{{ route('vat-system.firm.switch', ['next' => 'purchase']) }}" class="btn btn-outline-primary"><i class="fa fa-repeat me-1"></i>Change Firm</a><a href="{{ route('vat-system.company-bills.export.excel', request()->only('search','bs_month','bs_from','bs_to')) }}" class="btn btn-success"><i class="fa fa-file-excel me-1"></i>Excel</a><a href="{{ route('vat-system.company-bills.create') }}" class="btn btn-primary">+ Add Company Bill</a></div></div>
@php($selectedBsParts = !empty($bsMonth) ? explode('-', $bsMonth) : explode('-', \App\Support\NepaliDate::adToBsString(now()->toDateString(), 'en')))
<form method="GET" action="{{ route('vat-system.company-bills.index') }}" class="d-flex align-items-end gap-2 mb-3" id="purchaseBsMonthForm">
    <input type="hidden" name="bs_month" id="purchaseBsMonthValue" value="{{ $bsMonth ?? '' }}">
    <div><label class="form-label mb-1 fw-bold">B.S. year</label><select name="bs_year" class="form-select"><option value="">Select year</option>@for($year=2080;$year<=2090;$year++)<option value="{{ $year }}" {{ (string)$year === (string)($selectedBsParts[0] ?? '') ? 'selected' : '' }}>{{ $year }}</option>@endfor</select></div>
    <div><label class="form-label mb-1 fw-bold">B.S. month</label><select name="bs_month_number" class="form-select"><option value="">Select month</option>@foreach(['Baisakh','Jestha','Asar','Shrawan','Bhadra','Ashwin','Kartik','Mangsir','Poush','Magh','Falgun','Chaitra'] as $monthIndex => $monthName)<option value="{{ str_pad($monthIndex + 1, 2, '0', STR_PAD_LEFT) }}" {{ str_pad($monthIndex + 1, 2, '0', STR_PAD_LEFT) === ($selectedBsParts[1] ?? '') ? 'selected' : '' }}>{{ $monthName }}</option>@endforeach</select></div>
    <button class="btn btn-outline-primary">Apply Month</button>
    @if(!empty($bsMonth))<a href="{{ route('vat-system.company-bills.index') }}" class="btn btn-outline-secondary">Clear</a>@endif
</form>
<form method="GET" action="{{ route('vat-system.company-bills.index') }}" class="d-flex align-items-end flex-wrap gap-2 mb-3" id="purchaseBsDateRangeForm">
    <div><label class="form-label mb-1 fw-bold">B.S. From</label><input type="text" name="bs_from" value="{{ $bsFrom ?? '' }}" class="form-control" placeholder="2083-04-01" pattern="\d{4}-\d{1,2}-\d{1,2}"></div>
    <div><label class="form-label mb-1 fw-bold">B.S. To</label><input type="text" name="bs_to" value="{{ $bsTo ?? '' }}" class="form-control" placeholder="2083-04-31" pattern="\d{4}-\d{1,2}-\d{1,2}"></div>
    <button class="btn btn-outline-primary">Search Date Range</button>
    @if(!empty($bsFrom) || !empty($bsTo))<a href="{{ route('vat-system.company-bills.index') }}" class="btn btn-outline-secondary">Clear Range</a>@endif
</form>
<script>document.getElementById('purchaseBsMonthForm')?.addEventListener('submit',function(){const y=this.querySelector('[name="bs_year"]').value,m=this.querySelector('[name="bs_month_number"]').value;this.querySelector('#purchaseBsMonthValue').value=y&&m?y+'-'+m:'';});</script>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="bill-search-card"><i class="fa fa-search"></i><input id="companyBillSearch" type="search" value="{{ $search ?? '' }}" placeholder="Search by bill no., supplier, VAT or PAN..." autocomplete="off"><button type="button" id="clearCompanyBillSearch" aria-label="Clear search">&times;</button><span id="companyBillSearchStatus"></span></div>
<div id="purchaseFilteredGrandTotal" data-server-total="{{ (float)($grandTotal ?? 0) }}" data-server-taxable="{{ (float)($taxableTotal ?? 0) }}" class="alert alert-primary d-flex justify-content-between align-items-center py-2 mb-3"><strong><i class="fa fa-calculator me-1"></i>Selected Totals</strong><strong>Taxable (Without VAT): Rs <span class="taxable-total">{{ number_format((float)($taxableTotal ?? 0), 2) }}</span> &nbsp; | &nbsp; Grand Total (With VAT): Rs <span class="grand-total">{{ number_format((float)($grandTotal ?? 0), 2) }}</span></strong></div>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0"><thead class="table-primary"><tr><th>Bill No.</th><th>Date</th><th>Company ID</th><th>Company</th><th>VAT/PAN</th><th class="text-end">Grand Total (VAT Included)</th><th>Actions</th></tr></thead><tbody>
@forelse($bills as $bill)@php($total=$bill->items->sum(fn($i)=>(float)$i->quantity*(float)$i->rate))@php($taxable=$bill->items->where('is_taxable',true)->sum(fn($i)=>(float)$i->quantity*(float)$i->rate))@php($grand=$total+round($taxable*.13,2))
<tr><td><strong>#{{ $bill->bill_no }}</strong></td><td>{{ $bill->bill_date->format('Y-m-d') }}<br><small class="text-primary fw-bold">B.S. {{ \App\Support\NepaliDate::adToBsString($bill->bill_date->format('Y-m-d'),'en') }}</small></td><td>{{ $bill->supplier_id ? '#'.$bill->supplier_id : '-' }}</td><td>{{ $bill->company_name }}</td><td>{{ $bill->company_vat_no ?: ($bill->company_pan_no ?: '-') }}</td><td class="text-end fw-bold">{{ number_format($grand,2) }}</td><td><a href="{{ route('vat-system.company-bills.show',$bill) }}" class="btn btn-info btn-sm text-white">View</a> <a href="{{ route('vat-system.company-bills.edit',$bill) }}" class="btn btn-warning btn-sm">Edit</a><form class="d-inline company-bill-delete-form" method="post" action="{{ route('vat-system.company-bills.destroy',$bill) }}" data-bill-no="{{ $bill->bill_no }}" data-company="{{ $bill->company_name }}" data-amount="{{ number_format($grand,2) }}">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete</button></form></td></tr>
@empty<tr><td colspan="7" class="text-center p-5">No purchase bills saved for {{ $firm->name }}.</td></tr>@endforelse
</tbody></table></div><div class="p-3">{{ $bills->links() }}</div></div></div></div>
<style>
.bill-search-card{position:relative;display:flex;align-items:center;gap:10px;background:#fff;border:1px solid #cbd9eb;border-radius:12px;padding:8px 14px;margin:0 0 16px;box-shadow:0 5px 16px rgba(23,59,114,.08)}
.bill-search-card>i{color:#1769ff;font-size:17px}.bill-search-card input{flex:1;border:0;outline:0;color:#173b72;font-size:16px;padding:8px 2px}.bill-search-card input::placeholder{color:#8292aa}.bill-search-card:focus-within{border-color:#1769ff;box-shadow:0 0 0 3px rgba(23,105,255,.14)}.bill-search-card button{display:none;border:0;background:#eaf1ff;color:#1769ff;border-radius:50%;width:28px;height:28px;font-size:22px;line-height:20px}.bill-search-card button.show{display:block}.bill-search-card span{font-size:12px;color:#64748b;white-space:nowrap}.company-bills-loading{opacity:.45;pointer-events:none}
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const input=document.getElementById('companyBillSearch'), clear=document.getElementById('clearCompanyBillSearch'), status=document.getElementById('companyBillSearchStatus'), table=document.querySelector('.table'), body=table?.querySelector('tbody'), card=table?.closest('.card');
    if(!input||!body||!card)return;
    let timer, controller;
    const esc=value=>String(value??'').replace(/[&<>'"]/g, character=>({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[character]));
    const render=items=>{body.innerHTML=items.length?items.map(b=>{const total=Number(b.total)||0,taxable=Number(b.taxable)||0,grand=total+Math.round(taxable*.13*100)/100;return `<tr><td><strong>#${esc(b.bill_no)}</strong></td><td>${esc(b.date)}</td><td>${b.supplier_id?'#'+esc(b.supplier_id):'-'}</td><td>${esc(b.company_name)}</td><td>${esc(b.vat_pan)}</td><td class="text-end fw-bold">${grand.toFixed(2)}</td><td><a href="${esc(b.show_url)}" class="btn btn-info btn-sm text-white">View</a> <a href="${esc(b.edit_url)}" class="btn btn-warning btn-sm">Edit</a></td></tr>`}).join(''):`<tr><td colspan="7" class="text-center p-5">No purchase bills match your search.</td></tr>`};
    const search=()=>{const q=input.value.trim();clear.classList.toggle('show',!!q);if(controller)controller.abort();if(!q){location.href=location.pathname;return}controller=new AbortController();card.classList.add('company-bills-loading');status.textContent='Searching...';fetch(`${location.pathname}?search=${encodeURIComponent(q)}`,{headers:{Accept:'application/json'},signal:controller.signal}).then(r=>r.json()).then(data=>{render(data.items||[]);status.textContent=(data.total||0)+' result'+((data.total||0)===1?'':'s')}).catch(e=>{if(e.name!=='AbortError')status.textContent='Search failed'}).finally(()=>card.classList.remove('company-bills-loading'))};
    input.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(search,250)});clear.addEventListener('click',()=>{input.value='';search();input.focus()});
});
</script>
<script>
document.addEventListener('DOMContentLoaded',function(){const table=document.querySelector('.company-bills-loading')?.closest('.card')?.querySelector('table')||document.querySelector('.card table'),body=table?.querySelector('tbody'),summary=document.getElementById('purchaseFilteredGrandTotal'),search=document.getElementById('companyBillSearch');if(!body||!summary)return;const update=()=>{let grand=Number(summary.dataset.serverTotal||0),taxable=Number(summary.dataset.serverTaxable||0);if(search?.value.trim()){grand=0;taxable=0;body.querySelectorAll('tr').forEach(row=>{const cell=row.querySelector('td:nth-child(6)');if(cell){const value=parseFloat(cell.textContent.replace(/[^0-9.-]/g,''));if(Number.isFinite(value))grand+=value;}taxable+=Number(row.dataset.taxable||0);});}summary.querySelector('.taxable-total').textContent=taxable.toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});summary.querySelector('.grand-total').textContent=grand.toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});};new MutationObserver(update).observe(body,{childList:true});search?.addEventListener('input',update);update();});
</script>
<script>
document.addEventListener('DOMContentLoaded',function(){const originalFetch=window.fetch;window.fetch=function(input,init){try{const url=new URL(typeof input==='string'?input:input.url,window.location.origin);if(url.searchParams.has('search')){const current=new URLSearchParams(window.location.search);['bs_month','bs_from','bs_to'].forEach(k=>{if(current.has(k)&&!url.searchParams.has(k))url.searchParams.set(k,current.get(k));});input=url.toString();}}catch(e){}return originalFetch.call(this,input,init);};});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.company-bill-delete-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const billNo = form.dataset.billNo || '-';
            const company = form.dataset.company || '-';
            const amount = form.dataset.amount || '0.00';
            const message = 'Do you want to delete this company bill?\n\n' +
                'Bill No: #' + billNo + '\n' +
                'Company: ' + company + '\n' +
                'Amount: Rs ' + amount + '\n\n' +
                'The related stock quantity will also be reversed.';
            if (!window.confirm(message)) event.preventDefault();
        });
    });
});
</script>
@endsection
