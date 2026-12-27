@extends('layouts.master')

@section('content')
<style>
    .vat-stock-page{background:#f1f5fb;min-height:calc(100vh - 70px)}
    .stock-hero{background:linear-gradient(135deg,#173b72,#2563eb);color:#fff;border-radius:18px;padding:28px 32px;box-shadow:0 10px 25px #173b7226}
    .stock-hero h1{font-weight:800;margin:0;font-size:clamp(28px,4vw,42px)}
    .stock-hero p{margin:6px 0 0;color:#dbeafe}
    .stock-card{background:#fff;border:0;border-radius:16px;box-shadow:0 8px 25px #173b7212}
    .metric{padding:20px 22px;display:flex;align-items:center;gap:15px}
    .metric-icon{width:48px;height:48px;border-radius:13px;display:grid;place-items:center;font-size:20px}
    .metric small{display:block;color:#6b7b93;font-weight:700;text-transform:uppercase;font-size:10px;letter-spacing:.5px}
    .metric strong{display:block;color:#172554;font-size:24px}
    .search-panel{padding:18px}
    .search-panel .form-control{height:48px;border-radius:10px}
    .table-scroll{width:100%;overflow-x:auto;overflow-y:hidden;-webkit-overflow-scrolling:touch}
    .main-content .stock-table{margin:0;table-layout:fixed !important;width:1460px !important;min-width:1460px;max-width:1460px}
    .stock-table th{background:#243dba;color:#fff;border:0;font-size:11px;letter-spacing:.3px;padding:15px 12px;white-space:normal;line-height:1.2}
    .stock-table td{padding:16px 14px;vertical-align:middle;color:#233b61;border-color:#e4eaf3;white-space:nowrap;overflow:hidden}
    .stock-table th:nth-child(1){width:20%}.stock-table th:nth-child(2){width:10%}.stock-table th:nth-child(3){width:12%}.stock-table th:nth-child(4),.stock-table th:nth-child(5){width:12%}.stock-table th:nth-child(6),.stock-table th:nth-child(7){width:10%}.stock-table th:nth-child(8){width:14%}.stock-table th:nth-child(9){width:10%}
    .main-content .stock-table th:nth-child(1),.main-content .stock-table td:nth-child(1){width:20% !important}.main-content .stock-table th:nth-child(2),.main-content .stock-table td:nth-child(2){width:10% !important}.main-content .stock-table th:nth-child(3),.main-content .stock-table td:nth-child(3){width:12% !important}.main-content .stock-table th:nth-child(4),.main-content .stock-table td:nth-child(4){width:12% !important}.main-content .stock-table th:nth-child(5),.main-content .stock-table td:nth-child(5){width:12% !important}.main-content .stock-table th:nth-child(6),.main-content .stock-table td:nth-child(6){width:10% !important}.main-content .stock-table th:nth-child(7),.main-content .stock-table td:nth-child(7){width:10% !important}.main-content .stock-table th:nth-child(8),.main-content .stock-table td:nth-child(8){width:14% !important}.main-content .stock-table th:nth-child(9),.main-content .stock-table td:nth-child(9){width:10% !important}
    .item-name{font-weight:800;color:#172554;display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:2;overflow:hidden;white-space:normal;line-height:1.25;overflow-wrap:anywhere}.opening-stock-label{font-size:10px;color:#2563eb;font-weight:800;line-height:1.25;margin-top:4px}.item-unit{font-size:11px;color:#7a8ba3;line-height:1.25;margin-top:3px}
    .status-badge{display:inline-flex;align-items:center;gap:6px;border-radius:30px;padding:7px 11px;font-size:11px;font-weight:800;white-space:nowrap}
    .status-ok{background:#dcfce7;color:#15803d}.status-low{background:#fef3c7;color:#a16207}.status-out{background:#fee2e2;color:#b91c1c}
    .adjust-form{display:flex;gap:6px;align-items:center;width:100%;white-space:nowrap}.adjust-form select{flex:0 0 58px;width:58px}.adjust-form input{flex:1 1 auto;width:1px;min-width:0}.adjust-form .form-control,.adjust-form .form-select{font-size:11px;height:38px;padding:5px 7px}.adjust-form button{flex:0 0 66px;height:38px;min-width:0;font-size:11px;font-weight:800;padding:5px 6px}.stock-table td:last-child .btn-outline-primary{height:38px;padding-top:9px;padding-bottom:9px;font-size:11px;font-weight:700}
    .stock-table td:last-child{padding-left:8px;padding-right:8px}
    @media(max-width:1100px){.stock-table{min-width:1460px}.stock-hero{padding:22px}.metric strong{font-size:20px}}
    @media(max-width:600px){.stock-hero .actions{margin-top:18px}.metric{padding:15px}.metric-icon{width:40px;height:40px}.stock-table{min-width:1460px}}
</style>
<div class="main-content vat-stock-page">
    <div class="container-fluid p-3 p-md-4">
        @if(auth()->user()?->isAdmin())<div class="text-end mb-2"><a href="{{ route('vat-system.stock.audit') }}" class="btn btn-outline-danger btn-sm"><i class="fa fa-shield-halved me-1"></i>Deleted Stock Audit</a></div>@endif
        <div class="stock-hero d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div><h1><i class="fa fa-boxes-stacked me-2"></i>VAT Stock</h1><p>Track inventory received from company purchase bills.</p><span class="badge text-bg-light text-primary px-3 py-2">Selected Firm: {{ $firm->name }}</span></div>
            <div class="actions"><a href="{{ route('vat-system.create') }}" class="btn btn-success fw-bold"><i class="fa fa-file-invoice me-1"></i>Create Sales Bill</a><a href="{{ route('vat-system.stock.opening.create') }}" class="btn btn-warning fw-bold ms-2"><i class="fa fa-box-open me-1"></i>Add Opening Stock</a><a href="{{ route('vat-system.stock.opening.index') }}" class="btn btn-info fw-bold ms-2 text-white"><i class="fa fa-list-check me-1"></i>View/Edit Opening Stock</a><a href="{{ route('vat-system.stock.export.pdf', request()->only('search','status','sort')) }}" class="btn btn-light fw-bold ms-2"><i class="fa fa-file-pdf text-danger me-1"></i>PDF</a><a href="{{ route('vat-system.stock.export.excel', request()->only('search','status','sort')) }}" class="btn btn-light fw-bold ms-2"><i class="fa fa-file-excel text-success me-1"></i>Excel</a><a href="{{ route('vat-system.company-bills.create') }}" class="btn btn-light fw-bold ms-2"><i class="fa fa-plus me-1"></i>Add Purchase Bill</a><a href="{{ route('vat-system.index') }}" class="btn btn-outline-light ms-2">Back</a></div>
        </div>
        @php $allStocks=$stocks->getCollection(); $totalItems=$stocks->total(); $low=$allStocks->filter(fn($s)=>$s->quantity<0||($s->reorder_level>0&&$s->quantity<=$s->reorder_level))->count(); $out=$allStocks->filter(fn($s)=>$s->quantity<=0)->count(); @endphp
        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3"><div class="stock-card metric"><div class="metric-icon bg-primary-subtle text-primary"><i class="fa fa-cubes"></i></div><div><small>Total Items</small><strong>{{ $totalItems }}</strong></div></div></div>
            <div class="col-6 col-xl-3"><div class="stock-card metric"><div class="metric-icon bg-success-subtle text-success"><i class="fa fa-box-open"></i></div><div><small>On This Page</small><strong>{{ number_format($allStocks->sum(fn($s)=>(float)$s->quantity),3) }}</strong></div></div></div>
            <div class="col-6 col-xl-3"><div class="stock-card metric"><div class="metric-icon bg-info-subtle text-info"><i class="fa fa-coins"></i></div><div><small>Actual Cost Inventory Value</small><strong>Rs {{ number_format($inventoryValue ?? 0, 2) }}</strong></div></div></div>
            <div class="col-6 col-xl-3"><div class="stock-card metric"><div class="metric-icon bg-primary-subtle text-primary"><i class="fa fa-scale-balanced"></i></div><div><small>Combined Inventory Value</small><strong>Rs {{ number_format($combinedInventoryValue ?? 0, 2) }}</strong></div></div></div>
            <div class="col-6 col-xl-3"><div class="stock-card metric"><div class="metric-icon bg-warning-subtle text-warning"><i class="fa fa-tag"></i></div><div><small>Rate-Based Inventory Value</small><strong>Rs {{ number_format($rateBasedInventoryValue ?? 0, 2) }}</strong></div></div></div>
            <div class="col-6 col-xl-3"><a class="stock-filter-card {{ request('status')==='low'?'active':'' }}" href="{{ route('vat-system.stock.index', ['status'=>'low'] + (request('search') ? ['search'=>request('search')] : [])) }}"><div class="stock-card metric"><div class="metric-icon bg-warning-subtle text-warning"><i class="fa fa-triangle-exclamation"></i></div><div><small>Low Stock</small><strong>{{ $low }}</strong></div></div></a></div>
            <div class="col-6 col-xl-3"><a class="stock-filter-card {{ request('status')==='out'?'active':'' }}" href="{{ route('vat-system.stock.index', ['status'=>'out'] + (request('search') ? ['search'=>request('search')] : [])) }}"><div class="stock-card metric"><div class="metric-icon bg-danger-subtle text-danger"><i class="fa fa-circle-xmark"></i></div><div><small>Out of Stock</small><strong>{{ $out }}</strong></div></div></a></div>
        </div>
        @if(session('success'))<div class="alert alert-success border-0 shadow-sm">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger border-0 shadow-sm">{{ $errors->first() }}</div>@endif
        <form method="get" action="{{ route('vat-system.stock.index') }}" class="stock-card stock-category-selector mb-4" id="categoryFilterForm"><div class="category-selector-heading"><span class="category-filter-label">View category</span><span class="text-muted small">Filter stock by category</span></div><input type="hidden" name="search" value="{{ request('search') }}"><input type="hidden" name="status" value="{{ request('status') }}"><input type="hidden" name="sort" value="{{ request('sort','newest') }}"><select name="category" id="vatCategorySelect" class="form-select category-native-select" onchange="this.form.submit()"><option value="">All Categories</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string)request('category') === (string)$category->id)>{{ $category->name }}</option>@endforeach</select><button class="btn btn-primary btn-sm" type="submit"><i class="fa fa-filter me-1"></i>Apply Category Filter</button></form>
        <div class="stock-card mb-4"><form class="search-panel row g-2" id="stockSearchForm"><input type="hidden" name="status" value="{{ request('status') }}"><input type="hidden" name="category" value="{{ request('category') }}"><div class="col-md-8"><div class="input-group"><span class="input-group-text bg-white"><i class="fa fa-search text-primary"></i></span><input id="stockSearch" name="search" class="form-control border-start-0" value="{{ request('search') }}" placeholder="Search by item name..." autocomplete="off"></div></div><div class="col-md-2"><select id="stockSort" name="sort" class="form-select h-100"><option value="newest" {{ request('sort','newest')==='newest'?'selected':'' }}>New to Old</option><option value="oldest" {{ request('sort')==='oldest'?'selected':'' }}>Old to New</option></select></div><div class="col-md-2"><button class="btn btn-primary w-100 h-100" type="submit"><i class="fa fa-search me-1"></i>Search</button></div></form><div class="stock-filter-links"><a href="{{ route('vat-system.stock.index') }}" class="{{ !request('status')&&!request('category')?'active':'' }}">All Items</a><a href="{{ route('vat-system.stock.index', ['status'=>'low']) }}" class="{{ request('status')==='low'?'active':'' }}"><i class="fa fa-triangle-exclamation"></i> Low Stock</a><a href="{{ route('vat-system.stock.index', ['status'=>'out']) }}" class="{{ request('status')==='out'?'active':'' }}"><i class="fa fa-circle-xmark"></i> Out of Stock</a><a href="{{ route('vat-system.stock.index', ['status'=>'opening']) }}" class="{{ request('status')==='opening'?'active':'' }}"><i class="fa fa-box-open"></i> Opening Stock</a></div><div class="stock-category-links"><span class="category-filter-label">Categories:</span><a href="{{ route('vat-system.stock.index', request()->except('category','page')) }}" class="{{ !request('category')?'active':'' }}">All</a>@foreach($categories as $category)<a href="{{ route('vat-system.stock.index', array_merge(request()->except('page'), ['category'=>$category->id])) }}" class="{{ (string)request('category')===(string)$category->id?'active':'' }}">{{ $category->name }}</a>@endforeach<a href="{{ route('item-categories.index') }}" class="manage-categories"><i class="fa fa-gear me-1"></i>Manage Categories</a></div></div>
        <div class="stock-card overflow-hidden"><div class="p-3 border-bottom d-flex justify-content-between align-items-center"><div><h4 class="mb-1 fw-bold text-dark">Inventory Overview</h4></div><div class="d-flex align-items-center gap-2"><span id="stockRecordCount" class="badge rounded-pill bg-primary-subtle text-primary">{{ $stocks->total() }} records</span><button type="button" id="toggleStockDetails" class="btn btn-primary btn-sm"><i class="fa fa-expand me-1"></i>Show Details</button></div></div><form method="post" action="{{ url('/vat-system/stock/bulk-categories') }}" id="bulkCategoryForm" class="bulk-category-toolbar">@csrf <div class="bulk-selection-summary"><strong><span id="selectedStockCount">0</span> selected</strong><button type="button" class="btn btn-link btn-sm p-0" id="clearStockSelection">Clear</button></div><label for="bulkCategorySelect" class="mb-0 fw-bold">Assign categories</label><select id="bulkCategorySelect" name="category_ids[]" class="form-select form-select-sm" multiple size="1" required>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select><button class="btn btn-primary btn-sm" type="submit" id="bulkCategorySubmit" disabled><i class="fa fa-tags me-1"></i>Apply to selected</button></form><form method="post" action="{{ url('/vat-system/stock/bulk-cost-price') }}" id="bulkCostForm" class="bulk-cost-toolbar">@csrf <div class="bulk-cost-heading"><i class="fa fa-coins me-1"></i><strong>Bulk cost prices</strong></div><label for="bulkCostPrice" class="mb-0 fw-bold">Same cost for all</label><input id="bulkCostPrice" name="actual_cost_price" type="number" min="0" step=".01" class="form-control form-control-sm" placeholder="Cost price"><button class="btn btn-outline-success btn-sm" type="button" id="applySameCost"><i class="fa fa-copy me-1"></i>Fill all</button><button class="btn btn-success btn-sm" type="submit" id="bulkCostSubmit" disabled><i class="fa fa-save me-1"></i>Save cost prices</button><div id="bulkCostItems" class="bulk-cost-items"></div></form><div class="table-scroll"><table class="table stock-table compact-stock-view align-middle"><thead><tr><th class="select-column"><input type="checkbox" id="selectAllStock" title="Select all visible items"></th><th>Item</th><th>Category</th><th>HSN Code</th><th>Available</th><th>Purchase Rate</th><th>Actual Cost Price</th><th>Inventory Value</th><th>Sale Rate</th><th>Reorder</th><th>Status</th><th>Quick Adjustment</th><th>Edit</th></tr></thead><tbody id="stockRows">
        @forelse($stocks as $stock)
            @php $status=$stock->quantity<=0?'Out of stock':($stock->reorder_level>0&&$stock->quantity<=$stock->reorder_level?'Low stock':'In stock'); $class=$status==='Out of stock'?'status-out':($status==='Low stock'?'status-low':'status-ok'); @endphp
            <tr><td class="select-column"><input type="checkbox" class="stock-row-check" value="{{ $stock->id }}" data-item-name="{{ e($stock->item_name) }}" data-cost="{{ number_format((float)($stock->actual_cost_price ?? $stock->purchase_rate), 2, '.', '') }}" name="visible_stock_ids[]"></td><td><div class="item-name">{{ $stock->item_name }}</div>@if($stock->has_opening_stock)<div class="opening-stock-label"><i class="fa fa-box-open me-1"></i>Opening Stock</div>@endif<div class="item-unit">Updated {{ $stock->updated_at?->format('Y-m-d') }}</div></td><td class="stock-category-cell">@forelse($stock->categories as $stockCategory)<span class="stock-category-badge">{{ $stockCategory->name }}</span>@empty<span class="text-muted">Uncategorized</span>@endforelse</td><td>{{ $stock->hs_code ?: '-' }}</td><td class="fw-bold">{{ number_format($stock->quantity,3) }} {{ $stock->unit }}</td><td>Rs {{ number_format($stock->purchase_rate,2) }}</td><td>Rs {{ number_format($stock->actual_cost_price ?? $stock->purchase_rate,2) }}</td><td>Rs {{ number_format((float)$stock->quantity*(float)($stock->actual_cost_price ?? $stock->purchase_rate),2) }}</td><td>Rs {{ number_format($stock->sale_rate,2) }}</td><td>{{ number_format($stock->reorder_level,3) }}</td><td><span class="status-badge {{ $class }}"><i class="fa fa-circle fa-xs"></i>{{ $status }}</span></td><td><form method="post" action="{{ route('vat-system.stock.adjust',$stock) }}" class="adjust-form">@csrf<select name="type" class="form-select form-select-sm"><option value="in">IN</option><option value="out">OUT</option></select><input name="quantity" type="number" min=".001" step=".001" class="form-control form-control-sm" placeholder="Qty" required><button class="btn btn-success btn-sm">Save</button></form><a href="{{ route('vat-system.stock.history',$stock) }}" class="btn btn-outline-primary btn-sm w-100 mt-1"><i class="fa fa-clock-rotate-left me-1"></i>History</a></td><td>@if($canManageStock)<a href="{{ route('vat-system.stock.edit',$stock) }}" class="btn btn-warning btn-sm w-100"><i class="fa fa-pen-to-square me-1"></i>Edit</a><form method="post" action="{{ route('vat-system.stock.destroy',$stock) }}" onsubmit="return confirm('Delete this stock item? Its current quantity and movement history will be preserved in the audit trail.');" class="mt-1">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm w-100"><i class="fa fa-trash me-1"></i>Delete</button></form>@else<span class="text-muted small">Restricted</span>@endif</td></tr>
        @empty<tr><td colspan="13" class="text-center p-5"><i class="fa fa-box-open fa-3x text-muted mb-3"></i><h5>No VAT stock yet</h5><p class="text-muted">Save a company purchase bill to add inventory.</p></td></tr>@endforelse
        </tbody></table></div><div class="p-3" id="stockPagination">{{ $stocks->links() }}</div></div>
</div>
</div>
<script>
document.addEventListener('DOMContentLoaded',()=>{const input=document.querySelector('#stockSearch'),form=document.querySelector('#stockSearchForm'),sort=document.querySelector('#stockSort'),rows=document.querySelector('#stockRows'),count=document.querySelector('#stockRecordCount'),pager=document.querySelector('#stockPagination'),stockBase=@json(url('/vat-system/stock')),csrf=document.querySelector('meta[name="csrf-token"]')?.content||document.querySelector('input[name="_token"]')?.value||'',canDelete=@json($canManageStock);let timer;const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));const render=data=>{count.textContent=data.total+' records';pager.innerHTML='';if(!data.items.length){rows.innerHTML='<tr><td colspan="13" class="text-center p-5"><i class="fa fa-box-open fa-3x text-muted mb-3"></i><h5>No matching VAT stock</h5></td></tr>';return}rows.innerHTML=data.items.map(s=>{const status=s.quantity<=0?'Out of stock':(s.reorder_level>0&&s.quantity<=s.reorder_level?'Low stock':'In stock');const cls=status==='Out of stock'?'status-out':(status==='Low stock'?'status-low':'status-ok');const categoryNames=(s.category_names||[]).map(esc).join(', ')||'Uncategorized';const deleteForm=canDelete?'<form method="post" action="'+stockBase+'/'+s.id+'" class="delete-stock-form" onsubmit="return confirm(&quot;Delete this stock item? Its current quantity and movement history will be preserved in the audit trail.&quot;);"><input type="hidden" name="_token" value="'+csrf+'"><input type="hidden" name="_method" value="DELETE"><button class="btn btn-sm btn-outline-danger"><i class="fa fa-trash me-1"></i>Delete</button></form>':'';return '<tr><td><div class="item-name">'+esc(s.item_name)+'</div>'+(s.has_opening_stock?'<div class="opening-stock-label"><i class="fa fa-box-open me-1"></i>Opening Stock</div>':'')+'<div class="item-unit">Live result</div></td><td class="stock-category-cell">'+categoryNames+'</td><td>'+esc(s.hs_code||'-')+'</td><td class="fw-bold">'+s.quantity.toFixed(3)+' '+esc(s.unit)+'</td><td>Rs '+s.purchase_rate.toFixed(2)+'</td><td>Rs '+s.actual_cost_price.toFixed(2)+'</td><td>Rs '+s.stock_value.toFixed(2)+'</td><td>Rs '+s.sale_rate.toFixed(2)+'</td><td>'+s.reorder_level.toFixed(3)+'</td><td><span class="status-badge '+cls+'"><i class="fa fa-circle fa-xs"></i>'+status+'</span></td><td><a class="btn btn-sm btn-outline-primary" href="'+stockBase+'">Refresh</a></td><td><a class="btn btn-sm btn-warning" href="'+stockBase+'/'+s.id+'/edit"><i class="fa fa-pen-to-square me-1"></i>Edit</a>'+deleteForm+'</td></tr>'}).join('')};const search=()=>{clearTimeout(timer);timer=setTimeout(()=>{const params=new URLSearchParams({search:input.value,status:form.querySelector('[name=status]')?.value||'',sort:sort.value});fetch(@json(route('vat-system.stock.index'))+'?'+params.toString(),{headers:{Accept:'application/json'}}).then(r=>r.json()).then(render)},250)};input.addEventListener('input',search);sort.addEventListener('change',search);form.addEventListener('submit',e=>{e.preventDefault();search()})});
</script>
<style>
.vat-stock-page .stock-hero h1{font-size:clamp(25px,3vw,34px)!important;color:#fff!important;text-shadow:0 2px 7px rgba(0,0,0,.2)}
.vat-stock-page .stock-hero .badge{font-size:12px!important;font-weight:800;padding:7px 12px!important}
.vat-stock-page #stockSearchForm .col-md-8{width:66.666667%!important;flex:0 0 66.666667%!important}.vat-stock-page #stockSearchForm .col-md-2{display:block!important}.vat-stock-page #stockSearchForm .form-select{border-radius:10px}
.vat-stock-page #stockSearchForm{padding:14px!important}.vat-stock-page #stockSearch{font-size:15px!important}
</style>
<style>
.stock-filter-card{display:block;text-decoration:none;color:inherit;height:100%}.stock-filter-card .stock-card{transition:.18s}.stock-filter-card:hover .stock-card,.stock-filter-card.active .stock-card{transform:translateY(-2px);box-shadow:0 0 0 2px #2563eb,0 10px 25px rgba(37,99,235,.16)}.stock-filter-links,.stock-category-links{display:flex;gap:8px;flex-wrap:wrap;padding:0 18px 16px;align-items:center}.stock-filter-links a,.stock-category-links a{padding:7px 12px;border:1px solid #d5e1ef;border-radius:999px;text-decoration:none;color:#526987;font-size:12px;font-weight:800;background:#fff}.stock-filter-links a:hover,.stock-filter-links a.active,.stock-category-links a:hover,.stock-category-links a.active{background:#2563eb;border-color:#2563eb;color:#fff}.category-filter-label{font-size:12px;font-weight:900;color:#172554}.stock-category-links .manage-categories{margin-left:auto;color:#7c3aed}.stock-category-links .manage-categories:hover{background:#7c3aed;border-color:#7c3aed;color:#fff}
</style>

<style>
/* Stock dashboard polish */
.vat-stock-page { background: linear-gradient(145deg, #f3f7fc 0%, #eaf1fa 100%); }
.vat-stock-page > .container-fluid { max-width: 1660px; margin: 0 auto; }
.vat-stock-page .stock-hero { padding: 25px 29px; border: 1px solid rgba(255,255,255,.2); }
.vat-stock-page .stock-hero .actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; max-width: 720px; }
.vat-stock-page .stock-hero .actions .ms-2 { margin-left: 0 !important; }
.vat-stock-page .stock-hero .actions .btn { border-radius: 10px; padding: 9px 13px; font-size: 12px; }
.vat-stock-page .stock-card { border: 1px solid #e0e9f4; box-shadow: 0 10px 28px rgba(30,64,110,.08); }
.vat-stock-page .metric { min-height: 92px; transition: transform .18s ease, box-shadow .18s ease; }
.vat-stock-page .metric:hover { transform: translateY(-2px); box-shadow: 0 14px 28px rgba(30,64,110,.13); }
.vat-stock-page .search-panel { padding: 20px; }
.vat-stock-page .search-panel .form-control, .vat-stock-page .search-panel .form-select { height: 52px; border-color: #cbd9eb; font-size: 15px; }
.vat-stock-page .search-panel .btn { border-radius: 11px; font-weight: 800; }
.vat-stock-page .stock-filter-links { padding: 0 20px 19px; }
.vat-stock-page .stock-filter-links a { padding: 8px 14px; }
.vat-stock-page .table-scroll { overflow-x: auto; overflow-y: hidden; }
.vat-stock-page .stock-table {
    width: 100% !important;
    min-width: 1120px !important;
    max-width: none !important;
    table-layout: fixed !important;
    border-collapse: separate;
    border-spacing: 0;
}
.vat-stock-page .stock-table th {
    background: linear-gradient(110deg, #2945c5, #344ddb) !important;
    border-right: 1px solid rgba(255,255,255,.2);
    padding: 15px 13px;
    font-size: 11px;
    letter-spacing: .5px;
    text-transform: uppercase;
}
.vat-stock-page .stock-table th:nth-child(1), .vat-stock-page .stock-table td:nth-child(1) { width: 20% !important; }
.vat-stock-page .stock-table th:nth-child(2), .vat-stock-page .stock-table td:nth-child(2) { width: 10% !important; }
.vat-stock-page .stock-table th:nth-child(3), .vat-stock-page .stock-table td:nth-child(3) { width: 12% !important; }
.vat-stock-page .stock-table th:nth-child(4), .vat-stock-page .stock-table td:nth-child(4),
.vat-stock-page .stock-table th:nth-child(5), .vat-stock-page .stock-table td:nth-child(5) { width: 12% !important; }
.vat-stock-page .stock-table th:nth-child(6), .vat-stock-page .stock-table td:nth-child(6),
.vat-stock-page .stock-table th:nth-child(7), .vat-stock-page .stock-table td:nth-child(7) { width: 10% !important; }
.vat-stock-page .stock-table th:nth-child(8), .vat-stock-page .stock-table td:nth-child(8) { width: 14% !important; }
.vat-stock-page .stock-table th:nth-child(9), .vat-stock-page .stock-table td:nth-child(9) { width: 10% !important; }
.vat-stock-page .stock-table td { height: 122px; padding: 14px 13px; border-right: 1px solid #dce5f0; border-bottom: 1px solid #dce5f0; background: #fff; text-align: center; }
.vat-stock-page .stock-table tbody tr:nth-child(even) td { background: #f8fbff; }
.vat-stock-page .stock-table tbody tr:hover td { background: #eef6ff; }
.vat-stock-page .stock-table td:first-child { text-align: left; white-space: normal; }
.vat-stock-page .stock-table td:nth-child(2), .vat-stock-page .stock-table td:nth-child(3), .vat-stock-page .stock-table td:nth-child(4), .vat-stock-page .stock-table td:nth-child(5), .vat-stock-page .stock-table td:nth-child(6) { color: #173b72; font-size: 15px; }
.vat-stock-page .stock-table .item-name { font-size: 15px; }
.vat-stock-page .stock-table .item-unit { color: #8192aa; }
.vat-stock-page .stock-table .status-badge { justify-content: center; min-width: 100px; }
.vat-stock-page .stock-table td:nth-child(8) { padding: 10px 9px; }
.vat-stock-page .adjust-form { display: grid; grid-template-columns: 58px minmax(0, 1fr); gap: 6px; align-items: center; }
.vat-stock-page .adjust-form select, .vat-stock-page .adjust-form input { width: 100%; min-width: 0; height: 38px; }
.vat-stock-page .adjust-form button { grid-column: 1 / -1; width: 100%; height: 36px; border-radius: 9px; }
.vat-stock-page .stock-table td:nth-child(8) .btn-outline-primary { border-radius: 9px; height: 34px; padding: 7px 5px; }
.vat-stock-page .stock-table td:nth-child(9) { padding-left: 7px; padding-right: 7px; }
.vat-stock-page .stock-table td:nth-child(9) .btn { border-radius: 9px; padding: 9px 6px; font-size: 11px; font-weight: 800; }
.vat-stock-page #stockPagination { background: #fff; border-top: 1px solid #e2eaf4; }
@media (max-width: 900px) {
    .vat-stock-page .stock-hero .actions { justify-content: flex-start; margin-top: 17px; }
    .vat-stock-page .stock-table { min-width: 1120px !important; }
}
</style>

<style>
.vat-stock-page #toggleStockDetails { border-radius: 9px; font-weight: 800; white-space: nowrap; }
.vat-stock-page #toggleStockDetails.active { background: #173b72; border-color: #173b72; color: #fff; }
.vat-stock-page .stock-table.compact-stock-view th:nth-child(4),
.vat-stock-page .stock-table.compact-stock-view td:nth-child(4),
.vat-stock-page .stock-table.compact-stock-view th:nth-child(5),
.vat-stock-page .stock-table.compact-stock-view td:nth-child(5),
.vat-stock-page .stock-table.compact-stock-view th:nth-child(6),
.vat-stock-page .stock-table.compact-stock-view td:nth-child(6),
.vat-stock-page .stock-table.compact-stock-view th:nth-child(7),
.vat-stock-page .stock-table.compact-stock-view td:nth-child(7),
.vat-stock-page .stock-table.compact-stock-view th:nth-child(8),
.vat-stock-page .stock-table.compact-stock-view td:nth-child(8) { display: none; }
.vat-stock-page .stock-table.compact-stock-view { min-width: 760px !important; }
.vat-stock-page .stock-table.compact-stock-view th:nth-child(1),
.vat-stock-page .stock-table.compact-stock-view td:nth-child(1) { width: 43% !important; }
.vat-stock-page .stock-table.compact-stock-view th:nth-child(2),
.vat-stock-page .stock-table.compact-stock-view td:nth-child(2) { width: 15% !important; }
.vat-stock-page .stock-table.compact-stock-view th:nth-child(3),
.vat-stock-page .stock-table.compact-stock-view td:nth-child(3) { width: 26% !important; }
.vat-stock-page .stock-table.compact-stock-view th:nth-child(9),
.vat-stock-page .stock-table.compact-stock-view td:nth-child(9) { width: 16% !important; }
.vat-stock-page .stock-table.compact-stock-view td { height: 86px; }
.vat-stock-page .stock-table.compact-stock-view td:nth-child(2),
.vat-stock-page .stock-table.compact-stock-view td:nth-child(3),
.vat-stock-page .stock-table.compact-stock-view td:nth-child(9) { text-align: center; }
.vat-stock-page .stock-table td:nth-child(9) > a,
.vat-stock-page .stock-table td:nth-child(9) > form { display: inline-block !important; vertical-align: middle; width: calc(50% - 5px) !important; margin: 0 !important; }
.vat-stock-page .stock-table td:nth-child(9) > form button { width: 100%; }
.vat-stock-page .stock-table td:nth-child(9) > a { padding-left: 3px !important; padding-right: 3px !important; }
@media(max-width:600px) { .vat-stock-page #toggleStockDetails { font-size: 0; width: 36px; height: 34px; padding: 0; } .vat-stock-page #toggleStockDetails i { margin: 0 !important; font-size: 13px; } }
</style>
<style>
.bulk-category-toolbar,.bulk-cost-toolbar{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:12px 20px;background:#f8fbff;border-bottom:1px solid #e2eaf4}.bulk-category-toolbar .bulk-selection-summary{display:flex;align-items:center;gap:10px;margin-right:auto;color:#173b72}.bulk-category-toolbar select{min-width:220px;max-width:360px}.bulk-category-toolbar .btn,.bulk-cost-toolbar .btn{border-radius:8px;font-weight:800}.bulk-cost-toolbar{background:#f4fff8}.bulk-cost-toolbar input{width:150px}.stock-table .select-column{width:48px!important;text-align:center!important}.stock-table .select-column input{width:17px;height:17px;accent-color:#2563eb}.vat-stock-page .stock-table.compact-stock-view th:nth-child(n+5),.vat-stock-page .stock-table.compact-stock-view td:nth-child(n+5){display:none}.vat-stock-page .stock-table.compact-stock-view{min-width:760px!important}.vat-stock-page .stock-table.compact-stock-view th:nth-child(1),.vat-stock-page .stock-table.compact-stock-view td:nth-child(1){width:7%!important}.vat-stock-page .stock-table.compact-stock-view th:nth-child(2),.vat-stock-page .stock-table.compact-stock-view td:nth-child(2){width:40%!important}.vat-stock-page .stock-table.compact-stock-view th:nth-child(3),.vat-stock-page .stock-table.compact-stock-view td:nth-child(3){width:18%!important}.vat-stock-page .stock-table.compact-stock-view th:nth-child(4),.vat-stock-page .stock-table.compact-stock-view td:nth-child(4){width:35%!important}.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(1),.vat-stock-page .stock-table:not(.compact-stock-view) td:nth-child(1){width:4%!important}.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(2),.vat-stock-page .stock-table:not(.compact-stock-view) td:nth-child(2){width:17%!important}
.stock-category-selector{padding:14px 20px;display:flex;align-items:center;gap:12px;flex-wrap:wrap}.category-selector-heading{display:flex;flex-direction:column;min-width:150px}.vat-category-picker{position:relative;flex:1;min-width:260px}.vat-category-picker>input{height:38px;border-color:#cbd9eb;border-radius:9px}.category-selector-options{display:none;position:absolute;z-index:20;top:43px;left:0;right:0;max-height:260px;overflow-y:auto;gap:5px;flex-wrap:wrap;padding:10px;background:#fff;border:1px solid #cbd5e1;border-radius:10px;box-shadow:0 12px 28px rgba(15,23,42,.18)}.vat-category-picker:focus-within .category-selector-options{display:flex}.category-pill{display:inline-flex;align-items:center;gap:6px;padding:7px 11px;border:1px solid #d5e1ef;border-radius:999px;background:#fff;color:#526987;font-size:12px;font-weight:800;cursor:pointer}.category-pill:has(input:checked){background:#eaf2ff;border-color:#2563eb;color:#1d4ed8}.category-pill input{accent-color:#2563eb}
.stock-category-cell{white-space:normal!important;text-align:center!important}.stock-category-badge{display:inline-block;margin:2px;padding:4px 8px;border-radius:999px;background:#eaf2ff;color:#1d4ed8;font-size:11px;font-weight:800}.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(2),.vat-stock-page .stock-table:not(.compact-stock-view) td:nth-child(2){width:15%!important}.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(3),.vat-stock-page .stock-table:not(.compact-stock-view) td:nth-child(3){width:13%!important}.vat-stock-page .stock-table.compact-stock-view th:nth-child(n+6),.vat-stock-page .stock-table.compact-stock-view td:nth-child(n+6){display:none}.vat-stock-page .stock-table.compact-stock-view th:nth-child(1),.vat-stock-page .stock-table.compact-stock-view td:nth-child(1){width:6%!important}.vat-stock-page .stock-table.compact-stock-view th:nth-child(2),.vat-stock-page .stock-table.compact-stock-view td:nth-child(2){width:32%!important}.vat-stock-page .stock-table.compact-stock-view th:nth-child(3),.vat-stock-page .stock-table.compact-stock-view td:nth-child(3){width:23%!important}.vat-stock-page .stock-table.compact-stock-view th:nth-child(4),.vat-stock-page .stock-table.compact-stock-view td:nth-child(4){width:16%!important}.vat-stock-page .stock-table.compact-stock-view th:nth-child(5),.vat-stock-page .stock-table.compact-stock-view td:nth-child(5){width:23%!important}
.stock-category-links{display:none!important}.category-native-select{width:min(360px,100%);height:42px;border:2px solid #b8d0f5;border-radius:9px;color:#172033;font-size:15px;background:#fff}.category-native-select:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.15)}
.vat-stock-page .bulk-category-toolbar,.vat-stock-page .bulk-cost-toolbar{display:inline-flex;vertical-align:top;box-sizing:border-box;width:55%;min-height:58px;padding:8px 12px;gap:8px}.vat-stock-page .bulk-cost-toolbar{width:45%;border-left:1px solid #d8eee0}.vat-stock-page .bulk-category-toolbar .bulk-selection-summary{margin-right:auto}.vat-stock-page .bulk-category-toolbar select{min-width:170px;max-width:240px}.vat-stock-page .bulk-cost-heading{display:none}.vat-stock-page .bulk-cost-toolbar .bulk-cost-items{padding-top:5px;gap:6px}.vat-stock-page .bulk-cost-toolbar .bulk-cost-item{padding:5px 7px}.vat-stock-page .bulk-cost-toolbar .bulk-cost-item input{width:105px;min-width:105px}@media(max-width:900px){.vat-stock-page .bulk-category-toolbar,.vat-stock-page .bulk-cost-toolbar{display:flex;width:100%;border-left:0}.vat-stock-page .bulk-cost-toolbar{border-top:1px solid #d8eee0}}
.vat-stock-page .stock-table:not(.compact-stock-view){min-width:1900px!important;width:1900px!important;table-layout:fixed!important}.vat-stock-page .stock-table:not(.compact-stock-view) th,.vat-stock-page .stock-table:not(.compact-stock-view) td{white-space:normal!important;overflow-wrap:anywhere;word-break:normal}.vat-stock-page .stock-table:not(.compact-stock-view) th{font-size:11px!important;line-height:1.15!important;padding:12px 9px!important}.vat-stock-page .stock-table:not(.compact-stock-view) td{font-size:14px!important;line-height:1.25!important;padding:13px 9px!important}.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(1),.vat-stock-page .stock-table:not(.compact-stock-view) td:nth-child(1){width:50px!important;min-width:50px!important}.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(2),.vat-stock-page .stock-table:not(.compact-stock-view) td:nth-child(2){width:220px!important;min-width:220px!important}.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(3),.vat-stock-page .stock-table:not(.compact-stock-view) td:nth-child(3){width:180px!important;min-width:180px!important}.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(4),.vat-stock-page .stock-table:not(.compact-stock-view) td:nth-child(4){width:120px!important;min-width:120px!important}.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(5),.vat-stock-page .stock-table:not(.compact-stock-view) td:nth-child(5){width:150px!important;min-width:150px!important}.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(6),.vat-stock-page .stock-table:not(.compact-stock-view) td:nth-child(6){width:140px!important;min-width:140px!important}.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(7),.vat-stock-page .stock-table:not(.compact-stock-view) td:nth-child(7){width:150px!important;min-width:150px!important}.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(8),.vat-stock-page .stock-table:not(.compact-stock-view) td:nth-child(8){width:170px!important;min-width:170px!important}.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(9),.vat-stock-page .stock-table:not(.compact-stock-view) td:nth-child(9){width:140px!important;min-width:140px!important}.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(10),.vat-stock-page .stock-table:not(.compact-stock-view) td:nth-child(10){width:110px!important;min-width:110px!important}.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(11),.vat-stock-page .stock-table:not(.compact-stock-view) td:nth-child(11){width:150px!important;min-width:150px!important}.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(12),.vat-stock-page .stock-table:not(.compact-stock-view) td:nth-child(12){width:210px!important;min-width:210px!important}.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(13),.vat-stock-page .stock-table:not(.compact-stock-view) td:nth-child(13){width:140px!important;min-width:140px!important}.vat-stock-page .stock-table:not(.compact-stock-view) .item-name{font-size:15px;line-height:1.2}.vat-stock-page .stock-table:not(.compact-stock-view) .stock-category-badge{white-space:normal;line-height:1.15}
.vat-stock-page .stock-table.compact-stock-view th:nth-child(-n+5),.vat-stock-page .stock-table.compact-stock-view td:nth-child(-n+5){display:table-cell!important}
@if(!$canManageStock).vat-stock-page .stock-table th:last-child,.vat-stock-page .stock-table td:last-child{display:none!important}@endif
@if(!$canManageStock).vat-stock-page .bulk-cost-toolbar{display:none!important}@endif
.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(12),.vat-stock-page .stock-table:not(.compact-stock-view) td:nth-child(12){width:150px!important;min-width:150px!important}.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(13),.vat-stock-page .stock-table:not(.compact-stock-view) td:nth-child(13){width:125px!important;min-width:125px!important;position:sticky;right:0;z-index:3;background:#fff!important;box-shadow:-5px 0 10px rgba(23,59,114,.08)}.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(12),.vat-stock-page .stock-table:not(.compact-stock-view) td:nth-child(12){position:sticky;right:125px;z-index:3;background:#fff!important;box-shadow:-5px 0 10px rgba(23,59,114,.05)}.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(12),.vat-stock-page .stock-table:not(.compact-stock-view) th:nth-child(13){background:linear-gradient(110deg,#2945c5,#344ddb)!important;color:#fff!important;z-index:4}
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const table = document.querySelector('.vat-stock-page .stock-table');
    const toggle = document.getElementById('toggleStockDetails');
    if (!table || !toggle) return;
    toggle.addEventListener('click', function () {
        const compact = table.classList.toggle('compact-stock-view');
        toggle.classList.toggle('active', compact);
        toggle.innerHTML = compact
            ? '<i class="fa fa-expand me-1"></i>Show Details'
            : '<i class="fa fa-compress me-1"></i>Hide Details';
    });
});
</script>
<script>
document.addEventListener('DOMContentLoaded',function(){
    const body=document.getElementById('stockRows'), bulk=document.getElementById('bulkCategoryForm'), costForm=document.getElementById('bulkCostForm'), selectAll=document.getElementById('selectAllStock'), selectedCount=document.getElementById('selectedStockCount'), submit=document.getElementById('bulkCategorySubmit'), costSubmit=document.getElementById('bulkCostSubmit'), clear=document.getElementById('clearStockSelection');
    if(!body||!bulk)return;
    const checks=()=>Array.from(body.querySelectorAll('.stock-row-check'));
    const refresh=()=>{const selected=checks().filter(x=>x.checked);selectedCount.textContent=selected.length;submit.disabled=!selected.length;costSubmit.disabled=!selected.length;selectAll.checked=checks().length>0&&selected.length===checks().length;selectAll.indeterminate=selected.length>0&&selected.length<checks().length;};
    const addMissingChecks=()=>{body.querySelectorAll('tr').forEach(row=>{if(row.querySelector('.stock-row-check'))return;const edit=row.querySelector('a[href*="/edit"]');const match=edit?.getAttribute('href')?.match(/\/([^/]+)\/edit(?:$|\?)/);if(!match)return;const cell=document.createElement('td');cell.className='select-column';cell.innerHTML='<input type="checkbox" class="stock-row-check" value="'+match[1]+'">';row.insertBefore(cell,row.firstElementChild);});body.querySelectorAll('td[colspan="11"]').forEach(x=>x.colSpan=12);refresh();};
    body.addEventListener('change',e=>{if(e.target.matches('.stock-row-check'))refresh();});
    selectAll.addEventListener('change',()=>{checks().forEach(x=>x.checked=selectAll.checked);refresh();});
    clear.addEventListener('click',()=>{checks().forEach(x=>x.checked=false);refresh();});
    const addSelectedIds=form=>{form.querySelectorAll('input[name="stock_ids[]"]').forEach(x=>x.remove());checks().filter(x=>x.checked).forEach(x=>{const input=document.createElement('input');input.type='hidden';input.name='stock_ids[]';input.value=x.value;form.appendChild(input);});};
    bulk.addEventListener('submit',e=>{const selected=checks().filter(x=>x.checked);if(!selected.length){e.preventDefault();return;}addSelectedIds(bulk);});
    costForm.addEventListener('submit',e=>{const selected=checks().filter(x=>x.checked);if(!selected.length){e.preventDefault();return;}addSelectedIds(costForm);});
    new MutationObserver(addMissingChecks).observe(body,{childList:true});
    addMissingChecks();
});
</script>
<script>
document.addEventListener('DOMContentLoaded',function(){
    const body=document.getElementById('stockRows'),form=document.getElementById('bulkCostForm'),items=document.getElementById('bulkCostItems'),same=document.getElementById('bulkCostPrice'),fill=document.getElementById('applySameCost'),hint=document.getElementById('bulkCostSelectionHint');
    if(!body||!form||!items)return;
    const selected=()=>Array.from(body.querySelectorAll('.stock-row-check:checked'));
    const render=()=>{const rows=selected();hint.textContent=rows.length?rows.length+' selected item(s) — enter each price below':'Select items to enter prices';items.innerHTML=rows.map(check=>{const name=check.dataset.itemName||check.closest('tr')?.querySelector('.item-name')?.textContent?.trim()||('Stock #'+check.value),cost=check.dataset.cost||'';return '<div class="bulk-cost-item"><span>'+name+'</span><input type="number" min="0" step=".01" required name="cost_prices['+check.value+']" value="'+cost+'" placeholder="Actual Cost Price"></div>';}).join('');};
    body.addEventListener('change',e=>{if(e.target.matches('.stock-row-check'))render();});
    document.getElementById('selectAllStock')?.addEventListener('change',()=>setTimeout(render,0));
    document.getElementById('clearStockSelection')?.addEventListener('click',()=>setTimeout(render,0));
    fill.addEventListener('click',()=>{if(same.value==='')return;items.querySelectorAll('input[name^="cost_prices["]').forEach(input=>input.value=same.value);});
    new MutationObserver(render).observe(body,{childList:true});
    render();
});
</script>
<script>
document.addEventListener('DOMContentLoaded',function(){const form=document.getElementById('categoryFilterForm'),all=document.getElementById('allCategoryFilter');if(!form||!all)return;const categoryChecks=()=>Array.from(form.querySelectorAll('input[name="category[]"]'));all.addEventListener('change',()=>{if(all.checked)categoryChecks().forEach(x=>x.checked=false);});categoryChecks().forEach(x=>x.addEventListener('change',()=>{if(x.checked)all.checked=false;if(!categoryChecks().some(x=>x.checked))all.checked=true;}));});
</script>
<script>
document.addEventListener('DOMContentLoaded',function(){const search=document.getElementById('vatCategorySearch'),picker=document.querySelector('.vat-category-picker');if(!search||!picker)return;search.addEventListener('input',()=>{const query=search.value.trim().toLowerCase();picker.querySelectorAll('.category-pill').forEach(label=>{label.style.display=label.textContent.toLowerCase().includes(query)?'inline-flex':'none';});});});
</script>
<script>
document.addEventListener('DOMContentLoaded',function(){const nativeFetch=window.fetch.bind(window);window.fetch=function(input,init){if(typeof input==='string'&&input.includes('/vat-system/stock?')){const url=new URL(input,window.location.origin),current=new URLSearchParams(window.location.search);current.getAll('category[]').forEach(value=>url.searchParams.append('category[]',value));if(current.getAll('category').length)current.getAll('category').forEach(value=>url.searchParams.append('category',value));input=url.toString();}return nativeFetch(input,init);};});
</script>
<style>
.bulk-cost-heading{display:flex;flex-direction:column;margin-right:auto}.bulk-cost-heading small{font-size:11px;color:#64748b;font-weight:600}.bulk-cost-items{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:8px;flex:1 1 100%;width:100%;padding-top:8px;border-top:1px solid #d8eee0}.bulk-cost-item{display:flex;align-items:center;gap:8px;background:#fff;border:1px solid #d7e6dc;border-radius:8px;padding:7px 9px}.bulk-cost-item span{font-size:12px;font-weight:800;color:#173b72;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1}.bulk-cost-item input{width:125px;min-width:125px;font-size:12px}
</style>
@endsection
