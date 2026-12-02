@extends('layouts.master')

@section('content')
<div class="main-content vat-stock-page">
    <div class="container-fluid p-3 p-md-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div><h1 class="fw-bold mb-1"><i class="fa fa-shield-halved me-2"></i>Deleted Stock Audit</h1><p class="text-muted mb-1">Deleted stock remains available here with its complete movement history.</p></div>
            <a href="{{ route('vat-system.stock.index') }}" class="btn btn-outline-secondary"><i class="fa fa-arrow-left me-1"></i>Back to Stock</a>
        </div>
        <div class="stock-card overflow-hidden">
            <div class="p-3 border-bottom"><h4 class="mb-1 fw-bold">Deleted Stock Items</h4><small class="text-muted">Only administrators can view this audit trail.</small><div class="input-group mt-3" style="max-width:620px"><span class="input-group-text bg-white"><i class="fa fa-search text-primary"></i></span><input id="deletedStockSearch" class="form-control" type="search" placeholder="Search deleted item or unit..." value="{{ request('search') }}" autocomplete="off"><span id="deletedStockSearchStatus" class="input-group-text bg-white text-muted"></span></div></div>
            <div class="table-responsive"><table class="table table-hover mb-0 align-middle"><thead><tr><th>Item</th><th>Unit</th><th>Quantity at deletion</th><th>Deleted at</th><th>Movements</th><th></th></tr></thead><tbody id="deletedStockRows">
                @forelse($deletedStocks as $stock)
                    <tr><td class="fw-bold">{{ $stock->item_name }}</td><td>{{ $stock->unit }}</td><td>{{ number_format($stock->quantity,3) }}</td><td>{{ $stock->deleted_at?->format('Y-m-d H:i') }}</td><td>{{ $stock->movements_count }}</td><td><a href="{{ route('vat-system.stock.history',$stock->id) }}" class="btn btn-outline-primary btn-sm"><i class="fa fa-clock-rotate-left me-1"></i>View History</a></td></tr>
                @empty
                    <tr><td colspan="6" class="text-center p-5">No deleted stock items found.</td></tr>
                @endforelse
            </tbody></table></div>
            <div class="p-3" id="deletedStockPagination">{{ $deletedStocks->links() }}</div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded',function(){const input=document.getElementById('deletedStockSearch'),rows=document.getElementById('deletedStockRows'),pager=document.getElementById('deletedStockPagination'),status=document.getElementById('deletedStockSearchStatus');if(!input||!rows)return;let timer,controller;const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));const render=data=>{status.textContent=data.total+' result'+(data.total===1?'':'s');pager.innerHTML='';rows.innerHTML=data.items.length?data.items.map(s=>'<tr><td class="fw-bold">'+esc(s.item_name)+'</td><td>'+esc(s.unit)+'</td><td>'+Number(s.quantity).toFixed(3)+'</td><td>'+esc(s.deleted_at)+'</td><td>'+s.movements+'</td><td><a href="'+esc(s.history_url)+'" class="btn btn-outline-primary btn-sm"><i class="fa fa-clock-rotate-left me-1"></i>View History</a></td></tr>').join(''):'<tr><td colspan="6" class="text-center p-5">No deleted stock items match your search.</td></tr>'};const search=()=>{clearTimeout(timer);timer=setTimeout(()=>{controller?.abort();const q=input.value.trim();if(!q){location.href=location.pathname;return}controller=new AbortController();status.textContent='Searching...';fetch('{{ route('vat-system.stock.audit') }}?search='+encodeURIComponent(q),{headers:{Accept:'application/json'},signal:controller.signal}).then(r=>r.json()).then(render).catch(e=>{if(e.name!=='AbortError')status.textContent='Search failed'})},250)};input.addEventListener('input',search)});
</script>
@endsection
