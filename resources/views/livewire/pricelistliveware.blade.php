<div class="container price-list-container">
<style>
    .price-list-container .price-list-toolbar-modern{align-items:center;display:flex;gap:18px;justify-content:space-between;padding:14px 18px 14px 60px!important}
    .price-list-container .price-list-heading-modern{align-items:center;display:flex;gap:10px;min-width:210px}
    .price-list-container .price-list-heading-modern strong{color:#172033;font-size:22px;font-weight:900;line-height:1.1}
    .price-list-container .price-list-heading-modern .price-list-count{color:#64748b;font-size:12px;font-weight:800;margin-left:6px;white-space:nowrap}
    .price-list-container .price-list-toolbar-modern .price-list-toolbar-right{align-items:center;display:flex;flex:1;gap:8px;justify-content:flex-end;min-width:0}
    .price-list-container .price-list-toolbar-modern .price-list-search-wrap{flex:1 1 360px;max-width:420px;min-width:240px}
    .price-list-container .price-list-toolbar-modern .price-list-search{font-size:15px;min-height:44px}
    .price-list-container .price-list-toolbar-modern .price-list-search-wrap i{top:15px}
    .price-list-container .price-list-toolbar-modern .form-select{flex:0 1 205px;height:40px;min-width:0!important;width:205px}
    .price-list-container .price-list-toolbar-modern .btn,
    .price-list-container .price-list-toolbar-modern .price-list-add-btn{align-items:center;display:inline-flex;font-size:13px;height:40px;justify-content:center;padding-left:10px;padding-right:10px;white-space:nowrap}
    .price-list-container .price-columns-control{position:relative}
    .price-list-container .price-columns-button{background:#fff;border:1px solid #cbd5e1;border-radius:8px;color:#172033;font-weight:800}
    .price-list-container .price-columns-menu{background:#fff;border:1px solid #cbd5e1;border-radius:9px;box-shadow:0 12px 28px rgba(15,23,42,.16);min-width:165px;padding:8px;position:absolute;right:0;top:calc(100% + 7px);z-index:30}
    .price-list-container .price-columns-menu[hidden]{display:none}
    .price-list-container .price-columns-menu label{align-items:center;color:#172033;display:flex;font-size:13px;font-weight:700;gap:8px;padding:6px 5px;white-space:nowrap}
    .price-list-container .price-columns-menu label:hover{background:#f1f5f9;border-radius:6px}
    .price-list-container .price-list-bulk-toolbar{align-items:center;background:#f8fafc;display:flex;flex-wrap:wrap;gap:10px;padding:9px 18px!important}
    .price-list-container .price-list-bulk-toolbar .form-check{align-items:center;display:flex;gap:5px;margin:0!important}
    .price-list-container .price-list-bulk-toolbar .price-selected-count{color:#64748b;font-size:12px;font-weight:800;margin-right:auto}
    .price-list-container .price-list-bulk-toolbar .form-select{height:36px;max-width:220px}
    .price-list-container .price-list-bulk-toolbar .btn{height:36px;white-space:nowrap}
    @media(max-width:1100px){.price-list-container .price-list-toolbar-modern{align-items:stretch;flex-direction:column;gap:10px;padding-left:18px!important}.price-list-container .price-list-heading-modern{justify-content:space-between}.price-list-container .price-list-toolbar-modern .price-list-toolbar-right{flex-wrap:wrap;justify-content:flex-start}.price-list-container .price-list-toolbar-modern .price-list-search-wrap{flex:1 1 100%;max-width:none;min-width:220px}.price-list-container .price-list-toolbar-modern .form-select{flex:1;min-width:170px!important}}
    @media(max-width:600px){.price-list-container .price-list-toolbar-modern .price-list-toolbar-right>*{flex:1 1 100%}.price-list-container .price-list-toolbar-modern .price-list-search-wrap{min-width:100%}.price-list-container .price-list-bulk-toolbar .price-selected-count{margin-right:0;width:100%}}
</style>
  
    <div class="card text-center price-list-card">
        <div class="price-list-toolbar price-list-toolbar-modern">
            <div class="price-list-heading price-list-heading-modern">
                <span class="price-list-heading-icon"><i class="fa-solid fa-tags"></i></span>
                <div><strong>Items Price List <span class="price-list-count">({{ $pricelist->total() }} items)</span></strong></div>
            </div>
            <div class="price-list-toolbar-right">
                <div class="price-list-search-wrap">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" class="price-list-search" placeholder="Search item name, size, model or ID" wire:key="price-list-search-input" wire:model.debounce.500ms="searchTerm" autocomplete="off" aria-label="Search price list items">
                </div>
                <select class="form-select" wire:model="categoryFilter" style="min-width:190px"><option value="">All Categories</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select>
                <button type="button" class="btn btn-outline-secondary" wire:click="clearFilters"><i class="fa-solid fa-rotate-left me-1"></i>Show All</button>
                <div class="price-columns-control">
                    <button type="button" class="btn price-columns-button" id="priceColumnsButton" aria-expanded="false"><i class="fa-solid fa-table-columns me-1"></i>Columns</button>
                    <div class="price-columns-menu" id="priceColumnsMenu" hidden>
                        <label><input type="checkbox" data-price-column="id"> ID</label>
                        <label><input type="checkbox" data-price-column="note"> Note</label>
                        <label><input type="checkbox" data-price-column="date"> Date</label>
                        <label><input type="checkbox" data-price-column="action"> Action</label>
                    </div>
                </div>
                <a href="{{ route('item-categories.index') }}" class="price-list-add-btn"><i class="fa-solid fa-folder-plus"></i> Add Category</a>
                <a href="{{ route('pricelists.create') }}" class="price-list-add-btn"><i class="fa-solid fa-plus"></i> Add Price</a>
            </div>
        </div>
        @if (session('success'))<div class="alert alert-success m-3 mb-0">{{ session('success') }}</div>@endif
        <div class="price-list-bulk-toolbar border-bottom">
            <label class="form-check mb-0"><input class="form-check-input" type="checkbox" wire:model="uncategorizedOnly"> <span class="form-check-label fw-bold">Uncategorized only</span></label>
            <span class="price-selected-count">{{ count($selectedItems) }} selected</span>
            <select class="form-select form-select-sm" wire:model="bulkCategory" style="max-width:240px"><option value="">Assign category...</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select>
            <button type="button" class="btn btn-primary btn-sm" wire:click="bulkAssignCategory" @disabled(!count($selectedItems))><i class="fa-solid fa-tags me-1"></i>Assign Category</button>
        </div>
        <div class="price-list-table-wrap">
            <table class="price-list-table">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="selectAllPriceItems" title="Select all visible items"></th>
                        <th>S.N.</th>
                        <th class="price-column-id">Id</th>
                        <th>Items Name</th>
                        <th>Category</th>
                        <th>Unit</th>
                        <th>MRP</th>
                        <th class="price-column-note">Note</th>
                        <th class="price-column-date">Date</th>
                        <th>More</th>
                        <th class="price-column-action">Action</th>
            
                        
                    </tr>
                </thead>
                <tbody>
                   
                @if ($pricelist->count())
                                    @foreach ($pricelist as $i)
                    <tr>
                        <td data-label="Select"><input type="checkbox" class="price-item-checkbox" value="{{ $i->id }}" wire:model="selectedItems"></td>
                        <td data-label="S.N.">{{ $pricelist->firstItem() + $loop->index }}</td>
                        <td class="price-column-id" data-label="Id">{{$i->id}}</td>
                        <td data-label="Name">{{ $i->itemname }}</td>
                        <td data-label="Category">{{ $i->itemCategory?->name ?: ($i->category ?: '-') }}</td>
                        <td data-label="Unit">{{ $i->unit ?: '-' }}</td>
                        <td data-label="Address">{{ $i->saleprice}}</td>
                        <td class="price-column-note" data-label="Contact No.">{{ $i->note }}</td>
                        <td class="price-column-date" data-label="Amount">{{ $i->created_at }}</td>
                        <td data-label="More">
                            <!-- Button trigger modal -->
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#exampleModal{{$i->id}}">
                View  More
              </button>
              
              <!-- Modal -->
              <div class="modal fade" id="exampleModal{{$i->id}}" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
            
                  <div class="modal-content">
                    <div class="modal-header">
                      <h1 class="modal-title fs-5" id="exampleModalLabel">View Addtional Details</h1>
                      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                     <h2>Category: {{ $i->category ?: '-' }}</h2>
                     <h2>Cost Price: {{$i->costprice}}  /-<br></h2>
                    <h2> Unit: {{ $i->unit ?: '-' }}</h2>
                    <h2> WholeSale Price: {{$i->wholesaleprice}}  /-</h2>
                    
                    </div>
                    <div class="modal-footer">
                      
                    </div>
                  </div>
                </div>
              </div>
                        </td>
            
                        
                       
                       
                        <td class="price-column-action"><div class="price-list-action-cell">
                        <a href="{{Route('pricelists.edit',$i->id)}}" class="btn btn-info"  rel="noopener noreferrer">EDIT</a>
            
                     
            <a href="#" onclick="delfunctionusers({{$i->id}})" class="btn btn-danger"  rel="noopener noreferrer">Delete</a>
            <form id="eea{{$i->id}}" action="{{ route('pricelists.destroy',$i->id)}}" method="post">
            @csrf
            @method('delete')
            
            </form>
                        </div></td>
                        
                    </tr>
                    @endforeach
                    
                @else
                 <tr><td colspan="11" class="price-list-empty">No price-list records found.</td></tr>
                    
                 @endif
                </tbody>
            </table>
        </div>
<script>
(function(){
    const storageKey='price-list-column-visibility';
    const defaults={id:false,note:false,date:false,action:false};
    const readPrefs=function(){try{return Object.assign({},defaults,JSON.parse(localStorage.getItem(storageKey)||'{}'));}catch(e){return Object.assign({},defaults);}};
    const applyColumns=function(){
        const prefs=readPrefs();
        document.querySelectorAll('[data-price-column]').forEach(function(input){input.checked=!!prefs[input.dataset.priceColumn];});
        Object.keys(defaults).forEach(function(name){
            document.querySelectorAll('.price-column-'+name).forEach(function(cell){cell.style.display=prefs[name]?'':'none';});
        });
    };
    const bind=function(){
        if(window.priceListColumnsBound)return;
        window.priceListColumnsBound=true;
        document.addEventListener('change',function(event){
            if(event.target.id==='selectAllPriceItems'){
                document.querySelectorAll('.price-item-checkbox').forEach(function(box){if(box.checked!==event.target.checked){box.checked=event.target.checked;box.dispatchEvent(new Event('change',{bubbles:true}));}});
            }
            if(!event.target.matches('[data-price-column]'))return;
            const prefs=readPrefs(); prefs[event.target.dataset.priceColumn]=event.target.checked;
            localStorage.setItem(storageKey,JSON.stringify(prefs)); applyColumns();
        });
        document.addEventListener('click',function(event){
            const button=event.target.closest('#priceColumnsButton'), menu=document.getElementById('priceColumnsMenu');
            if(button&&menu){menu.hidden=!menu.hidden;button.setAttribute('aria-expanded',String(!menu.hidden));return;}
            if(menu&&!menu.hidden&&!event.target.closest('.price-columns-control')){menu.hidden=true;const control=document.getElementById('priceColumnsButton');if(control)control.setAttribute('aria-expanded','false');}
        });
        applyColumns();
    };
    const bindLivewire=function(){if(window.Livewire&&!window.priceListColumnsHooked){window.priceListColumnsHooked=true;Livewire.hook('message.processed',applyColumns);}};
    document.addEventListener('livewire:load',bindLivewire);
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',function(){bind();bindLivewire();});else{bind();bindLivewire();}
})();
</script>
        <div class="price-list-footer text-muted">
            {{ $pricelist->links() }}
        
        </div>
      </div>

    
    
    </div>
    
