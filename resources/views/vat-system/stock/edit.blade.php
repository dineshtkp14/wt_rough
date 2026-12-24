@extends('layouts.master')

@section('content')
@include('vat-system._unit-dropdown')
<div class="main-content" style="background:#f1f5fb;min-height:calc(100vh - 70px)">
    <div class="container-fluid p-3 p-md-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div><h1 class="fw-bold text-primary mb-1"><i class="fa fa-pen-to-square me-2"></i>Edit Stock Item</h1><p class="text-muted mb-0">Update item details without changing the available quantity.</p></div>
            <a href="{{ route('vat-system.stock.index') }}" class="btn btn-outline-secondary"><i class="fa fa-arrow-left me-1"></i>Back to Stock</a>
        </div>
        @if($errors->any())<div class="alert alert-danger shadow-sm">{{ $errors->first() }}</div>@endif
        <div class="card border-0 shadow-sm"><div class="card-header bg-white"><h4 class="mb-0 fw-bold">Stock Details</h4></div><div class="card-body">
            <form method="post" action="{{ route('vat-system.stock.update',$stock) }}" class="row g-3">
                @csrf @method('PUT')
                <div class="col-md-6"><label class="form-label fw-bold">Item Name *</label><input name="item_name" class="form-control" value="{{ old('item_name',$stock->item_name) }}" required></div>
                <div class="col-md-3"><label class="form-label fw-bold">Category</label><select name="category_id" class="form-select"><option value="">Uncategorized</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string)old('category_id',$stock->category_id) === (string)$category->id)>{{ $category->name }}</option>@endforeach</select></div>
                <div class="col-md-3"><label class="form-label fw-bold">HSN Code</label><input name="hs_code" class="form-control" value="{{ old('hs_code',$stock->hs_code) }}"></div>
                <div class="col-md-3"><label class="form-label fw-bold">Unit *</label><input name="unit" class="form-control" value="{{ old('unit',$stock->unit) }}" required></div>
                <div class="col-md-3"><label class="form-label fw-bold">Available Quantity</label><input class="form-control" value="{{ number_format($stock->quantity,3) }}" readonly></div>
                <div class="col-md-3"><label class="form-label fw-bold">Purchase Rate</label><input name="purchase_rate" type="number" min="0" step=".01" class="form-control" value="{{ old('purchase_rate',$stock->purchase_rate) }}"></div>
                <div class="col-md-3"><label class="form-label fw-bold">Actual Cost Price</label><input name="actual_cost_price" type="number" min="0" step=".01" class="form-control" value="{{ old('actual_cost_price',$stock->actual_cost_price ?? $stock->purchase_rate) }}"><small class="text-muted">Updates valuation only; quantity is unchanged.</small></div>
                <div class="col-md-3"><label class="form-label fw-bold">Sale Rate</label><input name="sale_rate" type="number" min="0" step=".01" class="form-control" value="{{ old('sale_rate',$stock->sale_rate) }}"></div>
                <div class="col-md-3"><label class="form-label fw-bold">Reorder Level</label><input name="reorder_level" type="number" min="0" step=".001" class="form-control" value="{{ old('reorder_level',$stock->reorder_level) }}"></div>
                <div class="col-12"><label class="form-label fw-bold">Notes</label><textarea name="notes" class="form-control" rows="3">{{ old('notes',$stock->notes) }}</textarea></div>
            <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2"><div><button class="btn btn-primary"><i class="fa fa-save me-1"></i>Save Changes</button><a href="{{ route('vat-system.stock.history',$stock->id) }}" class="btn btn-outline-primary ms-2"><i class="fa fa-clock-rotate-left me-1"></i>View History</a></div>@if(\App\Support\VatStockPermission::canCurrentUserEditDelete())<button type="submit" form="deleteStockForm" class="btn btn-outline-danger"><i class="fa fa-trash me-1"></i>Delete Stock</button>@endif</div>
            </form>
            <form id="deleteStockForm" method="post" action="{{ route('vat-system.stock.destroy',$stock) }}" onsubmit="return confirm('Delete this stock item? Its current quantity and movement history will be preserved in the audit trail.');">@csrf @method('DELETE')</form>
        </div></div>
    </div>
</div>
@endsection
