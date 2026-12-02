@extends('layouts.master')

@section('content')
<div class="main-content vat-stock-page">
    <div class="container-fluid p-3 p-md-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div><h1 class="fw-bold mb-1"><i class="fa fa-shield-halved me-2"></i>Deleted Stock Audit</h1><p class="text-muted mb-1">Deleted stock remains available here with its complete movement history.</p></div>
            <a href="{{ route('vat-system.stock.index') }}" class="btn btn-outline-secondary"><i class="fa fa-arrow-left me-1"></i>Back to Stock</a>
        </div>
        <div class="stock-card overflow-hidden">
            <div class="p-3 border-bottom"><h4 class="mb-1 fw-bold">Deleted Stock Items</h4><small class="text-muted">Only administrators can view this audit trail.</small></div>
            <div class="table-responsive"><table class="table table-hover mb-0 align-middle"><thead><tr><th>Item</th><th>Unit</th><th>Quantity at deletion</th><th>Deleted at</th><th>Movements</th><th></th></tr></thead><tbody>
                @forelse($deletedStocks as $stock)
                    <tr><td class="fw-bold">{{ $stock->item_name }}</td><td>{{ $stock->unit }}</td><td>{{ number_format($stock->quantity,3) }}</td><td>{{ $stock->deleted_at?->format('Y-m-d H:i') }}</td><td>{{ $stock->movements_count }}</td><td><a href="{{ route('vat-system.stock.history',$stock->id) }}" class="btn btn-outline-primary btn-sm"><i class="fa fa-clock-rotate-left me-1"></i>View History</a></td></tr>
                @empty
                    <tr><td colspan="6" class="text-center p-5">No deleted stock items found.</td></tr>
                @endforelse
            </tbody></table></div>
            <div class="p-3">{{ $deletedStocks->links() }}</div>
        </div>
    </div>
</div>
@endsection
