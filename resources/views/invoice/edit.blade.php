@extends('layouts.master')
@include('layouts.breadcrumb')

@section('content')
<div class="main-content">
    @yield('breadcrumb')

    <div class="container-fluid invoice-create-page">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <h3 class="m-0">Edit Full Invoice #{{ $invoice->id }}</h3>
            <a href="{{ route('onlyviewbillafterbill', ['invoiceid' => $invoice->id]) }}" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left"></i>
                Back To Invoice
            </a>
        </div>

        @if (Session::has('error'))
            <div class="alert alert-danger text-white bg-danger">{{ Session::get('error') }}</div>
        @endif

        <form action="{{ route('invoice.update', $invoice->id) }}" method="post">
            @csrf
            @method('put')
            <input type="hidden" name="redirect_to" value="{{ request('redirect_to', '') }}">

            <div class="invoice-top-controls pt-0 pb-4 d-flex justify-content-between align-items-start flex-wrap gap-3" style="margin-top: 2px;">
                <div class="invoice-control customer-control" style="width: min(620px, 100%)">
                    <div class="search-box">
                        <input id="customerIdInput" name="customerid" hidden>
                        <input type="text" class="search-input" placeholder="Search Customer"
                            id="searchCustomerInput" data-api="customer_search" autocomplete="off">
                        <i class="fas fa-search search-icon"></i>
                        <div class="selected-customer-inline" id="selectedCustomerInline" style="display: none;">
                            <span>Address:</span> <strong id="selectedCustomerAddress">-</strong>
                            <span class="selected-customer-separator">Contact No:</span> <strong id="selectedCustomerPhone">-</strong>
                        </div>
                        <div class="result-wrapper" id="customerResultWrapper" style="display: none;">
                            <div class="result-box d-flex justify-content-start align-items-center" id="customerLoadingResultBox">
                                <i class="fas fa-spinner" id="spinnerIcon"></i>
                                <h1 class="m-0 px-2">Loading</h1>
                            </div>
                            <div class="result-box d-flex justify-content-start align-items-center d-none" id="customerNotFoundResultBox">
                                <i class="fas fa-triangle-exclamation"></i>
                                <h1 class="m-0 px-2">Record Not Found</h1>
                            </div>
                            <div id="customerResultList"></div>
                        </div>
                    </div>
                </div>

                <div class="invoice-control type-control" style="width: 350px">
                    <select id="invoice_type" name="invoice_type" class="d-inline form-select select-background" onchange="changeBackgroundColor(this)">
                        <option value="">--Choose Invoice Type--</option>
                        <option value="cash">CASH</option>
                        <option value="credit">CREDIT</option>
                    </select>
                    <small style="font-size: 14px; padding:20px; color:#02090f;">Choose mode of invoice &nbsp; (cash / Credit)</small>
                </div>

                <div class="invoice-control date-control" style="width: 250px;">
                    <div class="input-group mb-1">
                        <span class="input-group-text">Date:</span>
                        <input type="date" class="form-control" id="salesDate" name="date">
                    </div>
                </div>
            </div>

            <input type="hidden" id="salesArrInput" name="sales_arr" value="">
            <input type="hidden" id="finalArrInput" name="final_arr" value="">

            <div class="invoice-table-shell">
                <table class="invoicetable table-responsive bg-white">
                    <tbody id="invoiceTableBody" style="max-height: none;">
                        <tr>
                            <th>#</th>
                            <th><a class="btn btn-success" id="addRowBtn"><i class="fa-solid fa-plus"></i></a></th>
                            <th>Item</th>
                            <th class="unstockedth">Unstocked Item</th>
                            <th>Quantity</th>
                            <th>UNIT</th>
                            <th class="percent-system-col">MRP</th>
                            <th class="percent-system-col">Discount %</th>
                            <th>Price</th>
                            <th>Subtotal</th>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="invoice-row-pager invoice-work-field" id="invoiceRowPager" style="display: none;">
                <button type="button" class="invoice-row-page-btn" id="invoiceRowsPrevBtn">
                    <i class="fa-solid fa-chevron-left"></i>
                    Previous Page
                </button>
                <strong id="invoiceRowsPageText">Page 1 of 1</strong>
                <button type="button" class="invoice-row-page-btn" id="invoiceRowsNextBtn">
                    Next Page
                    <i class="fa-solid fa-chevron-right"></i>
                </button>
            </div>

            <div class="invoice-bottom-grid row mt-5 mb-4 p-0">
                <div class="col-md-9 invoice-notes-panel">
                    <label class="my-3"><b>Amount in words: </b><span id="totalAmountWords" style="text-transform: capitalize;">...</span></label><br>
                    <textarea autocomplete="off" placeholder="Additional notes" class="form-control" id="noteInput" rows="3" cols="20"></textarea>
                    <div class="d-flex justify-content-center credit-days-holder">
                        <div class="d-inline-flex align-items-center mt-3 px-3 py-2 border rounded shadow-sm" id="creditDaysWrapper" style="display:none; background:#f8f9fa;">
                            <span class="fw-semibold me-2" style="font-size:16px;">Credit Days</span>
                            <input type="number" class="form-control" id="creditDays" name="credit_days" placeholder="Enter days" min="1" step="1"
                                oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                style="width:130px; font-size:16px; font-weight:600; text-align:center;">
                        </div>
                    </div>
                </div>
                <div class="col-md-3 invoice-total-panel">
                    <div class="invoice-total-box">
                        <div class="input-group mb-1">
                            <span class="input-group-text">Sub Total (Rs.)</span>
                            <input autocomplete="off" type="text" class="form-control" placeholder="0.00" id="subTotalInputFinal" data-name="subtotal" disabled>
                        </div>
                        <div class="input-group mb-3">
                            <span class="input-group-text">Discount (Rs.)</span>
                            <input autocomplete="off" type="text" class="form-control sales-input-final" placeholder="0.00" id="discountInputFinal" data-name="discount">
                        </div>
                        <div class="input-group">
                            <span class="input-group-text">Total (Rs.)</span>
                            <input autocomplete="off" type="text" class="form-control" placeholder="0.00" id="totalInputFinal" data-name="total" disabled>
                        </div>
                        <br>
                        <div class="error-message mb-2" id="invoiceErrorBox">
                            <small class="fw-bold" id="errorText">Ready to verify invoice.</small>
                        </div>
                        <button class="btn btn-primary btn-md invoice-action-btn" id="verifyBtn">Verify</button>
                        <button class="btn btn-success btn-md invoice-action-btn" type="submit" id="submitBtn" style="display: none;" disabled>Save</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div id="itemDeleteConfirmModal" class="item-delete-modal" hidden role="dialog" aria-modal="true" aria-labelledby="itemDeleteConfirmTitle">
        <div class="item-delete-dialog">
            <h3 id="itemDeleteConfirmTitle">Remove item?</h3>
            <p id="itemDeletePrompt">Are you sure you want to remove this item?</p>
            <div class="item-delete-actions">
                <button type="button" class="btn btn-secondary" id="cancelItemDelete">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmItemDelete">OK</button>
            </div>
        </div>
    </div>
    <div id="itemUndoToast" class="item-undo-toast" hidden role="status">
        <span id="itemUndoMessage">Item removed.</span>
        <button type="button" id="undoItemDelete">Undo</button>
    </div>

    <div class="modal-wrapper" id="modalWrapper" style="display: none;">
        <div class="modal-container flex-css" id="modalContainer" data-close="true">
            <div class="modal-box">
                <div class="title flex-css mb-4">
                    <h1>Select Items</h1>
                </div>
                <div class="search-box">
                    <input type="text" class="search-input" placeholder="Search Items" id="searchProductInput" autocomplete="off">
                    <i class="fas fa-search search-icon modal-search-icon"></i>
                    <div class="result-wrapper modal-result-wrapper" id="productResultWrapper" style="display: none;">
                        <div class="result-box d-flex justify-content-start align-items-center" id="productLoadingResultBox">
                            <i class="fas fa-spinner" id="spinnerIcon"></i>
                            <h1 class="m-0 px-2">Loading</h1>
                        </div>
                        <div class="result-box d-flex justify-content-start align-items-center d-none" id="productNotFoundResultBox">
                            <i class="fas fa-triangle-exclamation"></i>
                            <h1 class="m-0 px-2">Record Not Found</h1>
                        </div>
                        <div id="productResultList"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function changeBackgroundColor(selectElement) {
        if (!selectElement) return;

        if (selectElement.value === 'cash') {
            selectElement.classList.remove('credit-bg');
            selectElement.classList.add('cash-bg');
        } else if (selectElement.value === 'credit') {
            selectElement.classList.remove('cash-bg');
            selectElement.classList.add('credit-bg');
        } else {
            selectElement.classList.remove('cash-bg', 'credit-bg');
        }

        if (typeof updateCreditDaysVisibility === 'function') {
            updateCreditDaysVisibility();
        }
    }

    window.INVOICE_EDIT_MODE = true;
    window.INVOICE_EDIT_DATA = @json($editData);
</script>

<style>
    .select-background {
        background-color: white;
        font-size: 25px;
    }

    .cash-bg {
        background-color: white;
    }

    .credit-bg {
        background-color: rgb(216, 18, 141) !important;
        color: white;
    }

    .item-delete-modal {
        position: fixed;
        inset: 0;
        z-index: 100000;
        background: rgba(15, 23, 42, .55);
        display: grid;
        place-items: center;
        padding: 20px;
    }

    .item-delete-modal[hidden],
    .item-undo-toast[hidden] {
        display: none !important;
    }

    .item-delete-dialog {
        width: min(440px, 100%);
        background: #fff;
        border-radius: 14px;
        padding: 24px;
        box-shadow: 0 18px 50px rgba(15, 23, 42, .3);
    }

    .item-delete-dialog h3 {
        margin: 0 0 10px;
        color: #173b72;
        font-weight: 800;
    }

    .item-delete-dialog p {
        color: #475569;
        margin: 0 0 22px;
        line-height: 1.5;
    }

    .item-delete-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }

    .item-undo-toast {
        position: fixed;
        right: 24px;
        bottom: 24px;
        z-index: 100001;
        display: flex;
        align-items: center;
        gap: 16px;
        background: #173b72;
        color: #fff;
        border-radius: 10px;
        padding: 12px 16px;
        box-shadow: 0 10px 25px rgba(15, 23, 42, .25);
        font-weight: 700;
    }

    .item-undo-toast button {
        border: 0;
        border-radius: 6px;
        background: #fbbf24;
        color: #111827;
        padding: 6px 12px;
        font-weight: 800;
        cursor: pointer;
    }

    #invoiceTableBody tr.delete-pending {
        background: #fff3cd !important;
        outline: 3px solid #f59e0b;
        outline-offset: -3px;
        position: relative;
        z-index: 2;
    }

    .old-price-wrapper {
        position: relative;
    }

    .old-price-result-box {
        background: #ffffff;
        border: 1px solid #ced4da;
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.15);
        max-height: 260px;
        min-width: 320px;
        overflow-y: auto;
        position: fixed;
        z-index: 9999;
    }

    .old-price-result-item {
        background: #ffffff;
        border: 0;
        border-bottom: 1px solid #e9ecef;
        color: #111827;
        display: grid;
        gap: 2px;
        padding: 8px 10px;
        text-align: left;
        width: 100%;
    }

    .old-price-result-item:hover {
        background: #fff3cd;
    }

    .old-price-result-item-other {
        background: #f0f9ff;
        border-left: 4px solid #0ea5e9;
        padding-left: 12px;
    }

    .old-price-result-item-other:hover {
        background: #e0f2fe;
    }

    .old-price-item-line {
        align-items: center;
        display: flex;
        flex-wrap: wrap;
        gap: 7px;
    }

    .old-price-price-line {
        color: #0f172a;
        font-size: 17px;
        font-weight: 900;
    }

    .old-price-smart-badge {
        background: #0369a1;
        border-radius: 999px;
        color: #ffffff;
        font-size: 11px;
        font-weight: 900;
        line-height: 1;
        padding: 4px 7px;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .old-price-meta-line {
        align-items: center;
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .old-price-customer-pill {
        background: #e0f2fe;
        border: 1px solid #7dd3fc;
        border-radius: 999px;
        color: #075985;
        display: inline-flex;
        font-size: 12px;
        font-weight: 900;
        line-height: 1.1;
        padding: 3px 7px;
    }

    .invoice-action-btn {
        min-width: 300px;
        padding-left: 24px;
        padding-right: 24px;
    }

    .invoice-top-controls {
        gap: 18px;
    }

    .invoice-control .search-box,
    .invoice-control .search-input,
    .invoice-control .form-select {
        width: 100%;
    }

    .invoice-table-shell {
        overflow: visible;
    }

    .invoicetable {
        width: 100%;
    }

    .invoicetable td {
        overflow: visible !important;
        vertical-align: middle;
    }

    .invoicetable th {
        font-weight: 900;
        white-space: nowrap;
        vertical-align: middle;
    }

    .invoice-total-box .input-group-text,
    .invoice-total-box .form-control {
        font-weight: 800;
    }

    .invoice-total-box .form-control {
        text-align: right;
    }

    .invoice-row-pager {
        align-items: center;
        background: linear-gradient(135deg, #ffffff, #f1f5ff);
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        box-shadow: 0 5px 16px rgba(30, 64, 175, .12);
        display: flex;
        gap: 14px;
        justify-content: center;
        margin: 12px 0 4px;
        padding: 10px 14px;
    }

    .invoice-row-pager strong {
        color: #172554;
        font-size: 16px;
        font-weight: 800;
        min-width: 110px;
        text-align: center;
    }

    .invoice-row-page-btn {
        align-items: center;
        background: #3150d8;
        border: 0;
        border-radius: 7px;
        color: #ffffff;
        cursor: pointer;
        display: inline-flex;
        font-size: 15px;
        font-weight: 700;
        gap: 8px;
        min-height: 40px;
        padding: 0 16px;
        transition: background .2s ease, transform .2s ease;
    }

    .invoice-row-page-btn:hover:not(:disabled) {
        background: #243bb5;
        transform: translateY(-1px);
    }

    .invoice-row-page-btn:disabled {
        background: #cbd5e1;
        color: #64748b;
        cursor: not-allowed;
    }

    .invoice-create-page:not(.percent-system-on) .percent-system-col {
        display: none !important;
    }

    /* Keep the edit table synchronized with the already-designed create table. */
    .invoice-create-page .invoicetable {
        display: table !important;
        min-width: 1360px;
        table-layout: auto;
        width: 100%;
    }

    .invoice-create-page .invoicetable tbody,
    .invoice-create-page .invoicetable tbody tr {
        display: table-row-group;
        width: auto;
    }

    .invoice-create-page .invoicetable tbody tr { display: table-row; }
    .invoice-create-page .invoicetable th,
    .invoice-create-page .invoicetable td { padding: 4px 8px; vertical-align: middle; }
    .invoice-create-page .invoicetable th { font-size: 13px; line-height: 1.1; white-space: nowrap; }

    .invoice-create-page .invoicetable th:nth-child(1),
    .invoice-create-page .invoicetable td:nth-child(1) { text-align: center; width: 42px; }
    .invoice-create-page .invoicetable th:nth-child(2),
    .invoice-create-page .invoicetable td:nth-child(2) { text-align: center; width: 56px; }
    .invoice-create-page .invoicetable th:nth-child(3),
    .invoice-create-page .invoicetable td:nth-child(3) { width: 95px; }
    .invoice-create-page .invoicetable th:nth-child(4),
    .invoice-create-page .invoicetable td:nth-child(4) { width: 32% !important; }
    .invoice-create-page .invoicetable th:nth-child(5),
    .invoice-create-page .invoicetable td:nth-child(5) { min-width: 136px !important; width: 136px !important; }
    .invoice-create-page .invoicetable th:nth-child(6),
    .invoice-create-page .invoicetable td:nth-child(6) { min-width: 104px !important; width: 104px !important; }
    .invoice-create-page .invoicetable th:nth-child(7),
    .invoice-create-page .invoicetable td:nth-child(7) { min-width: 166px !important; width: 166px !important; }
    .invoice-create-page .invoicetable th:nth-child(8),
    .invoice-create-page .invoicetable td:nth-child(8) { min-width: 136px; width: 136px; }
    .invoice-create-page .invoicetable th:nth-child(9),
    .invoice-create-page .invoicetable td:nth-child(9) { min-width: 176px !important; width: 176px !important; }
    .invoice-create-page .invoicetable th:nth-child(10),
    .invoice-create-page .invoicetable td:nth-child(10) { min-width: 180px; width: 180px; }

    .invoice-create-page .invoicetable .form-control,
    .invoice-create-page .invoicetable .form-select {
        min-height: 34px;
        border-radius: 6px;
        font-size: 14px;
        font-weight: 600;
        padding-bottom: 4px;
        padding-top: 4px;
    }

    .invoice-create-page .invoicetable #unitInput {
        min-width: 0;
        overflow: visible;
        padding-left: 5px;
        padding-right: 17px;
        text-overflow: clip;
        white-space: nowrap;
        width: 100%;
    }

    .invoice-create-page .invoicetable #priceInput,
    .invoice-create-page .invoicetable #subTotalInput { min-width: 0; width: 100%; }
    .invoice-create-page .invoicetable .input-group { flex-wrap: nowrap; min-width: 0; }
    .invoice-create-page .invoicetable .input-group-text { flex: 0 0 auto; padding: 4px 8px; }
    .invoice-create-page .invoicetable .btn { min-height: 32px; min-width: 32px; padding: 4px 8px; }
    .invoice-create-page .unstocked-cell #unstockedInput {
        display: block;
        height: 50px !important;
        line-height: 1.2 !important;
        min-height: 50px !important;
        overflow-wrap: anywhere !important;
        resize: vertical;
        white-space: pre-wrap !important;
    }
</style>
@stop
