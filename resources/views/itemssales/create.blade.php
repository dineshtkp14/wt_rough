@extends('layouts.master')
@include('layouts.breadcrumb')
@section('content')

    <div class="main-content">




        <div class="card customer-card mb-4" id="customerCard" style="display: none;" style="">
            <div class="card-body">

                <h5 class="card-title">Customer Information</h5>
                <p>
                    <span>ID: </span><span id="customerId"  class="custoinfo-bold-text">...</span>
                </p>
                <p class="card-text">
                    <span>Name: </span><span id="customerName" class="custoinfo-bold-text">...</span>
                </p>
                <p>
                    <span>Addres: </span><span id="customerAddress" class="custoinfo-bold-text">...</span>
                </p>
                <p>
                    <span>E-mail: </span><span id="customerEmail" class="custoinfo-bold-text">...</span>
                </p>
                <p>
                    <span>PhoneNo: </span><span id="customerPhone" class="custoinfo-bold-text">...</span>
                </p>
            </div>

            <div class="toggle-box p-3 d-flex justify-content-center align-items-center" id="toggleBox" data-toggle="close">
                <i class="fas fa-user"></i>
            </div>
            
        </div>
        @yield('breadcrumb')
        
      
            
        
        



        <div class="container-fluid invoice-create-page">

        <div class="invoice-quick-actions">
            <button type="button" class="percent-system-toggle" id="percentSystemToggle" aria-pressed="false">
                <i class="fa-solid fa-percent"></i>
                <span>% System</span>
                <strong>OFF</strong>
            </button>
            <button type="button" class="btn btn-primary m" data-bs-toggle="modal" data-bs-target="#quickCustomerModal">
                <i class="fa-solid fa-plus"></i> Add New Customer
            </button>
            <a href="{{ route('customer.billno') }}" class="btn" style="background-color: #556B2F; border-color:rgb(29, 3, 3); color: #ffffff;"> <i class="fa-solid fa-eye"></i> Search Invoice</a>
        </div>
            <form action="{{ route('itemsales.store') }}" method="post">


                

               



                @csrf
                <div class="invoice-top-controls">
                    
                    <div class="invoice-control customer-control">
                        <div class="selected-customer-inline" id="selectedCustomerInline" style="display: none;">
                            <span>Address:</span> <strong id="selectedCustomerAddress">-</strong>
                            <span class="selected-customer-separator">Contact No:</span> <strong id="selectedCustomerPhone">-</strong>
                        </div>
                        <div class="search-box">
                            <input type="text" class="search-input" placeholder="Search Customer"
                                id="searchCustomerInput" data-api="customer_search" autocomplete="off">
                            <i class="fas fa-search search-icon"> </i>
                            <div class="invoice-price-actions" id="peerPriceToggleBox" style="display: none;">
                                <div class="peer-price-toggle">
                                    <input class="peer-price-toggle-input" type="checkbox" id="peerPriceToggle">
                                    <label class="peer-price-toggle-label" for="peerPriceToggle">
                                        <span class="peer-price-toggle-switch"></span>
                                        <span id="peerPriceToggleText">Suggest Me Price</span>
                                    </label>
                                </div>
                                <button type="button" class="quick-price-list-btn" id="quickPriceListBtn">
                                    <i class="fa-solid fa-bolt"></i> Quick Price List
                                </button>
                            </div>
                            <div class="result-wrapper" id="customerResultWrapper" style="display: none;">
                                <div class="result-box d-flex justify-content-start align-items-center"
                                    id="customerLoadingResultBox">
                                    <i class="fas fa-spinner" id="spinnerIcon"> </i>
                                    <h1 class="m-0 px-2"> Loading</h1>
                                </div>

                                <div class="result-box d-flex justify-content-start align-items-center d-none"
                                    id="customerNotFoundResultBox">
                                    <i class="fas fa-triangle-exclamation"> </i>
                                    <h1 class="m-0 px-2"> Record Not Found</h1>
                                </div>

                                <div id="customerResultList">
                                </div>
                            </div>
                        </div>
                    </div>


                    



                    <div class="invoice-control type-control invoice-step-after-customer">
                        <label class="invoice-field-label" for="invoice_type">Invoice Type</label>
                        <select id="invoice_type" name="invoice_type" class="d-inline form-select select-background"  onchange="changeBackgroundColor(this)">
                            <option value="">--Choose Invoice Type--</option>
                            <option value="cash">CASH </option>
                            <option value="credit">CREDIT </option>
                           
                        </select>
                        <small class="invoice-help-text">Cash / Credit</small>
                    </div>

                    
                    @php($todayAd = now('Asia/Kathmandu')->toDateString())
                    <div class="invoice-control date-control">
                        <label class="invoice-field-label" for="salesDate">Date</label>
                        <div class="input-group mb-1">
                            <span class="input-group-text">Date:</span>
                            <input type="date" class="form-control" placeholder="" id="salesDate"
                                class="form-control foritemsaledatecss" value="{{ old('date', $todayAd) }}" name="date">
                        </div>
                        <small class="text-muted invoice-help-text">
                            Nepali Date: <span id="nepaliDateLabel">{{ \App\Support\NepaliDate::adToBsString(old('date', $todayAd), 'en') }}</span>
                        </small>
                        
                    </div>
                  
                   
                
                   

                </div>
                <input type="hidden" id="salesArrInput" name="sales_arr" value="" />
                <input type="hidden" id="finalArrInput" name="final_arr" value="" />
                <input type="hidden" id="percentSystemEnabledInput" name="percent_system_enabled" value="0" />
                <div class="invoice-table-shell invoice-work-field">
                    <table class="invoicetable table-responsive bg-white">
                        <tbody id="invoiceTableBody" style="max-height: none;">
                            <tr>
                                <th class="invoice-row-number-header">
                                    <button type="button" id="bulkAddRowsBtn" class="bulk-add-rows-btn" title="Add multiple rows">#</button>
                                </th> <!-- Serial number column -->

                                <th>
                                    <button type="button" class="btn btn-success" id="addRowBtn"><i class="fa-solid fa-plus"></i></button>
                                </th>
                                
                                <th>Item</th>
                                <th class="unstockedth">Unstocked Item</th>
                                <th>Quantity</th>
                                <th>
                                    <div class="unit-header-control">
                                        <span>UNIT</span>
                                        <button type="button" class="default-unit-btn" id="defaultPcsUnitBtn">PCS</button>
                                    </div>
                                </th>
                                <th class="percent-system-col">MRP</th>
                                <th class="percent-system-col">
                                    <div class="discount-header-control">
                                        <span>Discount %</span>
                                        <button type="button" class="default-discount-btn" id="applyBulkDiscountBtn" title="Set discount for all rows">Set %</button>
                                        <button type="button" class="category-discount-btn" id="applyCategoryDiscountBtn" title="Set different discounts by category">Cat %</button>
                                    </div>
                                </th>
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

                <div class="invoice-bottom-grid invoice-step-bottom-grid">
                    <div class="invoice-notes-panel">
                        <div class="">
                            <label class="my-3 invoice-work-field"><b>Amount in words: </b><span id="totalAmountWords"
                                    style="text-transform: capitalize;">...</span></label><br>
                            <textarea autocomplete="off" placeholder="Additional notes" class="form-control invoice-work-field" id="noteInput" rows="3" cols="20"></textarea>

                            {{-- /forcreditdaystextbox --}}
                            <div class="d-flex justify-content-center credit-days-holder invoice-credit-days-field">
                                <div class="d-inline-flex align-items-center mt-3 px-3 py-2 border rounded shadow-sm"
                                     id="creditDaysWrapper" style="display:none; background:#f8f9fa;">
                            
                                    <span class="fw-semibold me-2" style="font-size:16px;">
                                        ⏳ Credit Days
                                    </span>
                            
                                    <input type="number"
                                        class="form-control"
                                        id="creditDays"
                                        name="credit_days"
                                        placeholder="Enter days"
                                        min="1"
                                        step="1"
                                        oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                        style="width:130px; font-size:16px; font-weight:600; text-align:center;">

                                    </div>
                            </div>
                            
                       {{-- //endforcredidays --}}

                        </div>
                    </div>
                    <div class="invoice-total-panel invoice-work-field">
                        <div class="invoice-total-box">
                            <div class="input-group mb-1">
                                <span class="input-group-text">Sub Total (Rs.)</span>
                                <input autocomplete="off" type="text" class="form-control" placeholder="0.00" id="subTotalInputFinal"
                                    data-name="subtotal" name="test" disabled>
                            </div>
                            <div class="input-group mb-3">
                                <span class="input-group-text">Discount (Rs.)</span>
                                <input autocomplete="off" type="text" class="form-control sales-input-final" placeholder="0.00"
                                    id="discountInputFinal" data-name="discount">
                            </div>
                            <div class="input-group">
                                <span class="input-group-text">Total (Rs.)</span>
                                <input autocomplete="off" type="text" class="form-control" placeholder="0.00" id="totalInputFinal"
                                    data-name="total" disabled>
                            </div>
                            <br>
                            <div class="error-message mb-2" id="invoiceErrorBox">
                                <i class="fa-solid fa-circle-info"></i>
                                <small class="fw-bold" id="errorText">Ready to verify invoice.</small>
                            </div>
                            <button type="button" class="btn btn-primary btn-md invoice-action-btn" id="verifyBtn">
                                <i class="fa-solid fa-check"></i> Verify
                            </button>
                            <button class="btn btn-success btn-md invoice-action-btn" type="submit" id="submitBtn" style="display: none;" disabled>
                                <i class="fa-solid fa-floppy-disk"></i> Save Invoice
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div id="itemDeleteConfirmModal" class="item-delete-modal" hidden role="dialog" aria-modal="true" aria-labelledby="itemDeleteConfirmTitle">
            <div class="item-delete-dialog">
                <h3 id="itemDeleteConfirmTitle">Delete item?</h3>
                <p>Are you sure you want to delete <strong id="itemDeleteItemName">this item</strong> with quantity <strong id="itemDeleteQuantity">0</strong>?</p>
                <div class="item-delete-actions">
                    <button type="button" class="btn btn-secondary" id="cancelItemDelete">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmItemDelete">Delete Item</button>
                </div>
            </div>
        </div>
        <div id="itemUndoToast" class="item-undo-toast" hidden role="status">
            <span id="itemUndoMessage">Item deleted.</span>
            <button type="button" id="undoItemDelete">Undo</button>
        </div>
        <div id="categoryDiscountModal" class="category-discount-modal" hidden role="dialog" aria-modal="true" aria-labelledby="categoryDiscountTitle">
            <div class="category-discount-dialog">
                <div class="category-discount-header"><div><h3 id="categoryDiscountTitle">Category-wise Discount</h3><p>Set a discount for each category in this invoice.</p></div><button type="button" class="category-discount-close" id="closeCategoryDiscountModal">&times;</button></div>
                <div class="category-discount-table-wrap"><div class="category-discount-grid category-discount-grid-head"><div>Category</div><div>Discount (%)</div></div><div id="categoryDiscountRows"></div></div>
                <div class="category-discount-actions"><button type="button" class="btn btn-secondary" id="cancelCategoryDiscount">Cancel</button><button type="button" class="btn btn-primary" id="applyCategoryDiscounts">Apply Discounts</button></div>
            </div>
        </div>
        <style>
            .category-discount-btn{background:#7c3aed;border:0;border-radius:6px;color:#fff;font-size:11px;font-weight:800;padding:4px 7px;white-space:nowrap}.category-discount-btn:hover{background:#6d28d9}
            .category-discount-modal{position:fixed;inset:0;z-index:100002;background:rgba(15,23,42,.55);display:grid;place-items:center;padding:20px}.category-discount-modal[hidden]{display:none!important}.category-discount-dialog{background:#fff;border-radius:14px;box-shadow:0 18px 50px rgba(15,23,42,.3);width:min(560px,100%);padding:22px}.category-discount-header{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;border-bottom:1px solid #e2e8f0;padding-bottom:12px}.category-discount-header h3{margin:0;color:#173b72;font-weight:800}.category-discount-header p{margin:4px 0 0;color:#64748b;font-size:13px}.category-discount-close{border:0;background:transparent;font-size:28px;color:#64748b;line-height:1}.category-discount-table-wrap{max-height:300px;overflow:auto;padding:14px 0}.category-discount-table-wrap table{width:100%;border-collapse:collapse}.category-discount-table-wrap th,.category-discount-table-wrap td{padding:9px;border-bottom:1px solid #e2e8f0;text-align:left}.category-discount-table-wrap th{color:#475569;font-size:12px;text-transform:uppercase}.category-discount-table-wrap input{width:130px;min-height:38px;border:1px solid #cbd5e1;border-radius:7px;padding:6px 9px}.category-discount-actions{display:flex;justify-content:flex-end;gap:8px;padding-top:12px}
            .item-delete-modal{position:fixed;inset:0;z-index:100000;background:rgba(15,23,42,.55);display:grid;place-items:center;padding:20px}
            .item-delete-modal[hidden],.item-undo-toast[hidden]{display:none!important}
            .item-delete-dialog{width:min(440px,100%);background:#fff;border-radius:14px;padding:24px;box-shadow:0 18px 50px rgba(15,23,42,.3)}
            .item-delete-dialog h3{margin:0 0 10px;color:#173b72;font-weight:800}.item-delete-dialog p{color:#475569;margin:0 0 22px;line-height:1.5}.item-delete-actions{display:flex;justify-content:flex-end;gap:10px}
            .item-undo-toast{position:fixed;right:24px;bottom:24px;z-index:100001;display:flex;align-items:center;gap:16px;background:#173b72;color:#fff;border-radius:10px;padding:12px 16px;box-shadow:0 10px 25px rgba(15,23,42,.25);font-weight:700}.item-undo-toast button{border:0;border-radius:6px;background:#fbbf24;color:#111827;padding:6px 12px;font-weight:800;cursor:pointer}
            #invoiceTableBody tr.delete-pending{background:#fff3cd!important;outline:3px solid #f59e0b;outline-offset:-3px;position:relative;z-index:2}
            #invoiceTableBody tr.delete-pending>td:first-child{background:#f59e0b!important;color:#111827!important;font-weight:900}
            #invoiceTableBody tr.delete-pending input,
            #invoiceTableBody tr.delete-pending select{background:#000!important;color:#fff!important;border-color:#000!important;font-weight:800!important}
            #invoiceTableBody tr.delete-pending input::placeholder{color:#fff!important;opacity:.9}
            #invoiceTableBody tr.delete-pending select option{background:#000;color:#fff}
        </style>
        <style>
            .quick-last-selected{color:#475569;font-size:12px;font-weight:700;margin-left:4px;max-width:300px;display:inline-block;overflow:hidden;text-overflow:ellipsis;vertical-align:middle;white-space:nowrap}
            .quick-price-list-result-selected h1{color:#14532d!important}
            .quick-price-list-result-selected .price-list-result-top strong,
            .quick-price-list-result-selected .price-list-result-meta,
            .quick-price-list-result-selected .price-list-result-meta span{color:#166534!important}
            .quick-price-list-result-selected .price-list-result-badge{background:#15803d!important;border-color:#166534!important;color:#fff!important}
        </style>
        <style>
            .category-discount-modal{align-items:start!important;overflow-y:auto!important;padding:34px 20px 20px!important}
            .category-discount-dialog{display:flex!important;flex-direction:column!important;max-height:calc(100vh - 54px)!important;min-height:0!important}
            .category-discount-header{flex:0 0 auto!important;padding-bottom:9px!important}
            .category-discount-table-wrap{flex:0 1 auto!important;min-height:0!important;max-height:calc(100vh - 220px)!important;padding:9px 0!important}
            .category-discount-grid-head>div,.category-discount-grid-row>div{padding:7px 10px!important}
            .category-discount-grid-row input{min-height:32px!important;height:32px!important;padding:4px 8px!important}
            .category-discount-actions{flex:0 0 auto!important;padding-top:9px!important}
            .category-discount-dialog{width:min(680px,calc(100vw - 32px))!important}
            .category-discount-table-wrap{max-width:100%!important;overflow-y:auto!important;overflow-x:hidden!important}
            .category-discount-grid{display:grid!important;grid-template-columns:minmax(0,1fr) 150px!important;gap:0!important;width:100%!important;max-width:100%!important}
            .category-discount-grid-head{background:#3048cc;color:#fff;font-size:12px;font-weight:900;text-transform:uppercase}
            .category-discount-grid-head>div,.category-discount-grid-row>div{min-width:0;padding:10px 12px;overflow-wrap:anywhere;white-space:normal}
            .category-discount-grid-row{border-bottom:1px solid #cbd5e1;align-items:center;background:#fff}
            .category-discount-grid-row:nth-child(even){background:#f8fafc}
            .category-discount-grid-row>div:last-child{display:flex;align-items:center;gap:6px}
            .category-discount-grid-row input{box-sizing:border-box;width:100%!important;min-height:38px;border:1px solid #cbd5e1;border-radius:7px;padding:6px 9px}
        </style>

        <div class="modal fade" id="quickCustomerModal" tabindex="-1" aria-labelledby="quickCustomerModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content quick-customer-modal">
                    <div class="modal-header">
                        <h5 class="modal-title" id="quickCustomerModalLabel">
                            <i class="fa-solid fa-user-plus"></i>
                            Quick Add Customer
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="quickCustomerForm">
                        <div class="modal-body">
                            <div class="quick-customer-status" id="quickCustomerStatus" style="display:none;"></div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="name" id="quickCustomerName" placeholder="Customer name">
                                    <span class="quick-customer-error" data-error-for="name"></span>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Address <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="address" placeholder="Address">
                                    <span class="quick-customer-error" data-error-for="address"></span>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone No <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="phoneno" placeholder="10 digit phone" maxlength="10" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                                    <span class="quick-customer-error" data-error-for="phoneno"></span>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Alternate Phone</label>
                                    <input type="text" class="form-control" name="alternate_phoneno" placeholder="Alternate phone" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                                    <span class="quick-customer-error" data-error-for="alternate_phoneno"></span>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" name="email" placeholder="Email">
                                    <span class="quick-customer-error" data-error-for="email"></span>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Customer Type <span class="text-danger">*</span></label>
                                    <select class="form-select" name="type" id="quickCustomerType" required>
                                        <option value="">-- Select Type --</option>
                                        <option value="shop">Shop</option>
                                        <option value="customer">Customer</option>
                                    </select>
                                    <span class="quick-customer-error" data-error-for="type"></span>
                                </div>
                                <div class="col-md-6" id="quickCustomerVatBox" style="display:none;">
                                    <label class="form-label">VAT No</label>
                                    <input type="text" class="form-control" name="vat_no" id="quickCustomerVatNo" placeholder="VAT no">
                                    <span class="quick-customer-error" data-error-for="vat_no"></span>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Notes</label>
                                    <textarea class="form-control" name="remarks" rows="2" placeholder="Notes"></textarea>
                                    <span class="quick-customer-error" data-error-for="remarks"></span>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary" id="quickCustomerSaveBtn">
                                <i class="fa-solid fa-floppy-disk"></i>
                                Save & Select
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="invoice-submit-overlay" id="invoiceSubmitOverlay" aria-live="polite" style="display: none;">
            <div class="invoice-submit-card">
                <div class="invoice-submit-receipt">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
                <h2>Creating invoice</h2>
                <p>Please wait...</p>
            </div>
        </div>

        <div class="modal-wrapper" id="modalWrapper" style="display: none;">
            <div class="modal-container flex-css" id="modalContainer" data-close="true">
                <div class="modal-box">
                    <div class="title flex-css mb-4">
                        <h1 id="productPickerTitle">Select Items</h1>
                        <small id="productPickerHint" style="display:none;">Choose an item, enter quantity, then press Enter for the next item.</small>
                    </div>
                    <div id="quickPriceListControls" class="quick-price-list-controls" hidden>
                        <div id="quickCategoryFilters" class="quick-category-filters"></div>
                        <div class="quick-selection-bar"><span><strong id="quickSelectedCount">0</strong> selected <small id="quickLastSelectedItem" class="quick-last-selected" hidden></small></span><button type="button" id="addQuickSelectedItems" class="btn btn-success btn-sm">Add Selected Items</button></div>
                    </div>
                    <div class="search-box">
                        <input type="text" class="search-input" placeholder="Search Items" id="searchProductInput" autocomplete="off">
                        <i class="fas fa-search search-icon modal-search-icon"> </i>
                        <div class="result-wrapper modal-result-wrapper" id="productResultWrapper"
                            style="display: none;">
                            <div class="result-box d-flex justify-content-start align-items-center"
                                id="productLoadingResultBox">
                                <i class="fas fa-spinner" id="spinnerIcon"> </i>
                                <h1 class="m-0 px-2"> Loading</h1>
                            </div>

                            <div class="result-box d-flex justify-content-start align-items-center d-none"
                                id="productNotFoundResultBox">
                                <i class="fas fa-triangle-exclamation"> </i>
                                <h1 class="m-0 px-2"> Record Not Found</h1>
                            </div>

                            <div id="productResultList">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <script>

        window.INVOICE_PREFILLED_CUSTOMER = @json($prefilledCustomer ?? null);

        function syncAutomaticInvoiceNotes() {
            const noteField = $("#noteInput");
            if (!noteField.length) return;

            const items = [];
            $("#invoiceTableBody tr[id^='inputRow']").each(function () {
                const row = $(this);
                const itemName = String(row.find("#selectProductLink h6").text() || row.find("#unstockedInput").val() || "").trim();
                const quantity = String(row.find("#quantityInput").val() || "").trim();
                const unit = String(row.find("#unitInput").val() || "").trim();

                if (itemName && quantity && unit && unit.toLowerCase() !== "choose" && unit.toLowerCase() !== "select") {
                    items.push(`${itemName} ${quantity}${unit}`.replace(/\s+/g, " ").trim().toUpperCase());
                }
            });

            const maxNoteCharacters = 50;
            let autoNote = "";
            if (items.length) {
                const selectedItems = [];
                for (let index = 0; index < items.length; index++) {
                    const remaining = items.length - index - 1;
                    const suffix = remaining > 0 ? ` +${remaining} more` : "";
                    const candidate = `${[...selectedItems, items[index]].join(", ")}${suffix}`;
                    if (candidate.length <= maxNoteCharacters) {
                        selectedItems.push(items[index]);
                    } else {
                        break;
                    }
                }

                const remaining = items.length - selectedItems.length;
                autoNote = selectedItems.join(", ");
                if (remaining > 0) autoNote += ` +${remaining} more`;

                // Keep the generated note within the hard 50-character limit
                // even when one unusually long item name is entered.
                if (autoNote.length > maxNoteCharacters) {
                    autoNote = `${autoNote.slice(0, maxNoteCharacters - 3).trim()}...`;
                }
            }

            const oldAutoNote = String(noteField.data("auto-note") || "").trim();
            let manualNote = String(noteField.val() || "").trim();
            if (oldAutoNote) {
                manualNote = manualNote.replace(oldAutoNote, "").trim();
            }

            noteField.val([manualNote, autoNote].filter(Boolean).join("\n"));
            noteField.data("auto-note", autoNote);
        }

        $(document).on("input change", "#invoiceTableBody input, #invoiceTableBody select", function () {
            syncAutomaticInvoiceNotes();
        });

$(document).ready(function () {
        let invoiceSubmitting = false;
        $('.invoice-create-page form').on('submit', function (event) {
            if (invoiceSubmitting) {
                event.preventDefault();
                return;
            }
            syncAllRowsFromDom();
            finalData[0]["note"] = $("#noteInput").val().trim();
            $("#salesArrInput").val(JSON.stringify(salesData));
            $("#finalArrInput").val(JSON.stringify(finalData));
            const invalidRow = salesData.find(function (row) {
                const rowElement = $("#inputRow" + row.id);
                const product = String(row.product || "").trim();
                const unstocked = String(rowElement.find("#unstockedInput").val() || row.unstocked || "").trim();
                const quantity = String(rowElement.find("#quantityInput").val() || row.quantity || "").trim();
                const price = String(rowElement.find("#priceInput").val() || row.price || "").trim();
                const unit = String(rowElement.find("#unitInput").val() || row.unit || "").trim().toLowerCase();

                row.unstocked = unstocked;
                row.quantity = quantity;
                row.price = price;
                row.unit = unit;

                const meaningfulUnit = row.unit && !["choose", "select"].includes(String(row.unit).trim().toLowerCase());
                const hasAnyValue = Boolean(String(row.product || row.item_name || row.unstocked || row.quantity || row.price || (meaningfulUnit ? row.unit : "") || "").trim());
                if (!hasAnyValue) return false;

                return (product === "" && unstocked === "")
                    || quantity === ""
                    || !Number.isFinite(Number(quantity))
                    || Number(quantity) <= 0
                    || price === ""
                    || !Number.isFinite(Number(price))
                    || Number(price) < 0
                    || unit === ""
                    || unit === "choose"
                    || unit === "select";
            });

            if (invalidRow) {
                event.preventDefault();
                const rowElement = $("#inputRow" + invalidRow.id);
                const product = String(invalidRow.product || "").trim();
                const unstocked = String(rowElement.find("#unstockedInput").val() || "").trim();
                const quantity = String(rowElement.find("#quantityInput").val() || "").trim();
                const price = String(rowElement.find("#priceInput").val() || "").trim();
                const unit = String(rowElement.find("#unitInput").val() || "").trim().toLowerCase();
                let field = rowElement.find("#unstockedInput");
                let message = "Please select an item or enter an unstocked item before saving.";

                if (product === "" && unstocked === "") {
                    field = rowElement.find("#unstockedInput");
                } else if (quantity === "" || !Number.isFinite(Number(quantity)) || Number(quantity) <= 0) {
                    field = rowElement.find("#quantityInput");
                    message = "Please enter a valid quantity before saving.";
                } else if (price === "" || !Number.isFinite(Number(price)) || Number(price) < 0) {
                    field = rowElement.find("#priceInput");
                    message = "Please enter a valid price before saving.";
                } else if (unit === "" || unit === "choose" || unit === "select") {
                    field = rowElement.find("#unitInput");
                    message = "Please select a unit before saving.";
                }

                setInvoiceError(message, field);
                field.focus();
                return;
            }

            const invalidUnitRow = salesData.find(function (row) {
                const unit = String(row.unit || "").trim().toLowerCase();
                return unit === "" || unit === "choose" || unit === "select";
            });

            if (invalidUnitRow) {
                event.preventDefault();
                const invalidField = $("#inputRow" + invalidUnitRow.id + " #unitInput");
                setInvoiceError("Please select a unit before saving.", invalidField);
                invalidField.focus();
                $("#submitBtn").prop("disabled", false);
                return;
            }

            // Keep the hidden JSON fields synchronized with the latest rows.
            // This prevents an item selected after Verify from being omitted.
            syncAutomaticInvoiceNotes();
            $("#salesArrInput").val(JSON.stringify(salesData));
            finalData[0]["note"] = $("#noteInput").val().trim();
            $("#finalArrInput").val(JSON.stringify(finalData));

            $('#invoiceSubmitOverlay').css('display', 'flex');
            invoiceSubmitting = true;
            $('#submitBtn')
                .prop('disabled', true)
                .html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Creating...');
            $('#verifyBtn').prop('disabled', true);
        });
    });


        function changeBackgroundColor(selectElement) {
            var selectedValue = selectElement.value;
    
            if (selectedValue === 'cash') {
                selectElement.classList.remove('credit-bg');
                selectElement.classList.add('cash-bg');
            } else if (selectedValue === 'credit') {
                selectElement.classList.remove('cash-bg');
                selectElement.classList.add('credit-bg');
            } else {
                selectElement.classList.remove('cash-bg', 'credit-bg');
            }

            if (typeof updateCreditDaysVisibility === 'function') {
                updateCreditDaysVisibility();
            }
        }
    
        // Set the initial background color based on the default selected value
        changeBackgroundColor(document.querySelector('select[name="invoice_type"]'));

        document.getElementById('testNepaliVoiceBtn')?.addEventListener('click', function () {
            return;
            if (!('speechSynthesis' in window)) {
                alert('Speech is not supported by this browser.');
                return;
            }

            let hasSpoken = false;
            const speakTest = function () {
                if (hasSpoken) return;
                hasSpoken = true;
                window.speechSynthesis.cancel();
                const utterance = new SpeechSynthesisUtterance();
                utterance.lang = 'ne-NP';
                utterance.text = 'यो ग्राहकको नगद बिल हो। कुल रकम एक हजार रुपैयाँ हो।';
                utterance.rate = 0.82;
                utterance.volume = 1;
                const voice = window.speechSynthesis.getVoices().find(function (item) {
                    return /^ne(-|_)/i.test(item.lang) || /nepali|nepal/i.test((item.name || '') + ' ' + (item.lang || ''));
                });
                if (voice) utterance.voice = voice;
                utterance.onerror = function () {
                    alert('The browser could not play speech. Please check your speaker volume and browser sound permissions.');
                };
                window.speechSynthesis.speak(utterance);
            };

            // Speak immediately. Some browsers never fire voiceschanged on localhost.
            speakTest();
            window.speechSynthesis.resume();
        });

        // Use the local Piper Nepali voice instead of relying on Windows browser voices.
        document.getElementById('testNepaliVoiceBtn')?.addEventListener('click', async function (event) {
            event.stopImmediatePropagation();
            const button = this;
            const originalText = button.textContent;
            button.disabled = true;
            button.textContent = 'Generating Nepali audio...';

            try {
                const response = await fetch('#', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'audio/wav'
                    },
                    body: JSON.stringify({
                        text: 'यो ग्राहकको नगद बिल हो। कुल रकम एक हजार रुपैयाँ हो।'
                    })
                });

                if (!response.ok) {
                    throw new Error(await response.text());
                }

                const audioUrl = URL.createObjectURL(await response.blob());
                const audio = new Audio(audioUrl);
                audio.onended = function () {
                    URL.revokeObjectURL(audioUrl);
                };
                await audio.play();
            } catch (error) {
                console.error('Piper Nepali TTS error:', error);
                alert('Nepali audio failed: ' + error.message);
            } finally {
                button.disabled = false;
                button.textContent = originalText;
            }
        }, true);

        const nepaliVoiceButton = document.getElementById('testNepaliVoiceBtn');
        if (nepaliVoiceButton) {
            nepaliVoiceButton.textContent = '\uD83D\uDD0A Test Nepali Voice';
        }

        //forboldtext
        $("#customerId").css("font-weight", "bold");


    </script>
    
    <style>
        .quick-price-list-controls{margin:0 0 12px}.quick-category-filters{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:9px}.quick-category-filter{background:#fff;border:1px solid #cbd5e1;border-radius:999px;color:#475569;font-size:12px;font-weight:800;padding:6px 10px}.quick-category-filter.active,.quick-category-filter:hover{background:#2563eb;border-color:#2563eb;color:#fff}.quick-selection-bar{align-items:center;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;color:#173b72;display:flex;justify-content:space-between;padding:7px 10px}.quick-selection-bar button{font-weight:800}.quick-price-list-controls[hidden]{display:none!important}.quick-price-list-result-selected{background:#dcfce7!important;outline:2px solid #16a34a;outline-offset:-2px}.price-list-result-box{gap:8px!important;margin:4px 0!important;padding:7px 9px!important;min-height:0!important}.price-list-result-icon{height:32px!important;width:32px!important;font-size:14px!important}.price-list-result-top{gap:5px!important;margin-bottom:2px!important}.price-list-result-badge{font-size:9px!important;padding:3px 6px!important}.price-list-result-top strong{font-size:10px!important}.price-list-result-box h1{font-size:14px!important;line-height:1.1!important;margin:0 0 3px!important}.price-list-result-meta{gap:5px!important;font-size:11px!important}
        .select-background {
            background-color: white;
            font-size: 18px;
        }
    
        .cash-bg {
            background-color: white;
        }
    
        .credit-bg {
            background-color: rgb(216, 18, 141) !important;
            color: white;
        }

        .invoice-submit-overlay {
            align-items: center;
            backdrop-filter: blur(3px);
            background: rgba(15, 23, 42, .36);
            inset: 0;
            justify-content: center;
            position: fixed;
            z-index: 9999;
        }

        .quick-customer-modal .modal-header {
            background: #f8fafc;
            border-bottom: 1px solid #dbe4f0;
        }

        .quick-customer-modal .modal-title {
            align-items: center;
            color: #111827;
            display: inline-flex;
            font-size: 20px;
            font-weight: 900;
            gap: 8px;
        }

        .quick-customer-modal .form-label {
            color: #172033;
            font-size: 13px;
            font-weight: 900;
            margin-bottom: 6px;
            text-transform: uppercase;
        }

        .quick-customer-modal .form-control,
        .quick-customer-modal .form-select {
            min-height: 44px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 700;
        }

        .quick-customer-error {
            color: #b91c1c;
            display: block;
            font-size: 12px;
            font-weight: 900;
            margin-top: 5px;
        }

        .quick-customer-status {
            border-radius: 8px;
            font-size: 14px;
            font-weight: 900;
            margin-bottom: 12px;
            padding: 10px 12px;
        }

        .quick-customer-status.is-error {
            background: #fef2f2;
            border: 1px solid #fca5a5;
            color: #b91c1c;
        }

        .quick-customer-status.is-success {
            background: #ecfdf5;
            border: 1px solid #86efac;
            color: #166534;
        }

        .invoice-submit-card {
            align-items: center;
            background: #ffffff;
            border: 1px solid #dbe4f0;
            border-radius: 10px;
            box-shadow: 0 24px 70px rgba(15, 23, 42, .28);
            display: grid;
            gap: 8px;
            justify-items: center;
            max-width: 320px;
            padding: 28px 32px;
            text-align: center;
            width: calc(100% - 32px);
        }

        .invoice-submit-card h2 {
            color: #111827;
            font-size: 22px;
            font-weight: 900;
            margin: 0;
        }

        .invoice-submit-card p {
            color: #64748b;
            font-size: 15px;
            font-weight: 700;
            margin: 0;
        }

        .invoice-submit-receipt {
            animation: invoiceReceiptFloat 1.15s ease-in-out infinite;
            background: #f8fafc;
            border: 2px solid #1d4ed8;
            border-radius: 8px;
            display: grid;
            gap: 7px;
            height: 74px;
            padding: 14px 12px;
            position: relative;
            width: 64px;
        }

        .invoice-submit-receipt::after {
            background:
                linear-gradient(135deg, transparent 7px, #ffffff 0) left,
                linear-gradient(225deg, transparent 7px, #ffffff 0) right;
            background-repeat: no-repeat;
            background-size: 50% 100%;
            bottom: -2px;
            content: "";
            height: 10px;
            left: 0;
            position: absolute;
            right: 0;
        }

        .invoice-submit-receipt span {
            animation: invoiceLinePulse 1.15s ease-in-out infinite;
            background: #2563eb;
            border-radius: 999px;
            height: 6px;
        }

        .invoice-submit-receipt span:nth-child(2) {
            animation-delay: .15s;
            width: 78%;
        }

        .invoice-submit-receipt span:nth-child(3) {
            animation-delay: .3s;
            width: 55%;
        }

        @keyframes invoiceReceiptFloat {
            0%, 100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(-8px);
            }
        }

        @keyframes invoiceLinePulse {
            0%, 100% {
                opacity: .35;
                transform: scaleX(.72);
                transform-origin: left;
            }
            50% {
                opacity: 1;
                transform: scaleX(1);
            }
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

        .invoicetable td {
            overflow: visible !important;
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

        .old-price-result-item small {
            color: #6c757d;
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

        .old-price-empty {
            color: #dc3545;
            font-size: 14px;
            padding: 8px 10px;
        }

        .price-list-result-box {
            align-items: center;
            background: #050505;
            border: 1px solid #27272a;
            border-left: 5px solid #22c55e;
            border-radius: 8px;
            box-shadow: 0 8px 18px rgba(15, 23, 42, .08);
            display: grid;
            gap: 12px;
            grid-template-columns: 42px minmax(0, 1fr);
            margin: 8px 0;
            padding: 12px;
            transition: background .15s ease, border-color .15s ease, transform .15s ease;
        }

        .price-list-result-box:hover {
            background: #111827;
            border-color: #22c55e;
            transform: translateY(-1px);
        }

        .price-list-result-icon {
            align-items: center;
            background: #22c55e;
            border-radius: 8px;
            color: #052e16;
            display: flex;
            font-size: 18px;
            height: 42px;
            justify-content: center;
            width: 42px;
        }

        .price-list-result-main {
            min-width: 0;
        }

        .price-list-result-top {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
            margin-bottom: 5px;
        }

        .price-list-result-badge {
            background: #22c55e;
            border: 1px solid #86efac;
            border-radius: 999px;
            color: #052e16;
            font-size: 11px;
            font-weight: 900;
            line-height: 1;
            padding: 5px 8px;
            text-transform: uppercase;
        }

        .price-list-result-top strong {
            color: #d1d5db;
            font-size: 12px;
            font-weight: 900;
            text-transform: uppercase;
        }

        .price-list-result-box h1 {
            color: #ffffff;
            font-size: 17px !important;
            font-weight: 900;
            line-height: 1.15;
            margin: 0 0 6px !important;
            overflow-wrap: anywhere;
        }

        .price-list-result-meta {
            align-items: center;
            color: #e5e7eb;
            display: flex;
            flex-wrap: wrap;
            font-size: 13px;
            font-weight: 800;
            gap: 8px;
        }

        .price-list-result-sale {
            color: #ffffff;
            font-size: 16px;
            font-weight: 900;
        }

        .stock-result-box {
            align-items: center;
            background: #ffffff;
            border: 1px solid #dbe3ef;
            border-left: 5px solid #2563eb;
            border-radius: 8px;
            box-shadow: 0 6px 16px rgba(15, 23, 42, .07);
            display: grid;
            gap: 10px;
            grid-template-columns: 46px minmax(0, 1fr) 24px;
            margin: 8px 0;
            padding: 11px 12px;
            transition: background .15s ease, border-color .15s ease, transform .15s ease;
        }

        .stock-result-box:hover {
            background: #eff6ff;
            border-color: #93c5fd;
            transform: translateY(-1px);
        }

        .stock-result-id {
            align-items: center;
            background: #dbeafe;
            border-radius: 8px;
            color: #1d4ed8;
            display: flex;
            font-size: 14px;
            font-weight: 900;
            height: 40px;
            justify-content: center;
            width: 46px;
        }

        .stock-result-main {
            min-width: 0;
        }

        .stock-result-box h1 {
            color: #111827;
            font-size: 16px !important;
            font-weight: 900;
            line-height: 1.18;
            margin: 0 0 7px !important;
            overflow-wrap: anywhere;
        }

        .stock-result-meta {
            align-items: center;
            color: #475569;
            display: flex;
            flex-wrap: wrap;
            font-size: 12px;
            font-weight: 800;
            gap: 7px;
        }

        .stock-result-meta span {
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 999px;
            line-height: 1;
            padding: 5px 8px;
        }

        .stock-result-qty {
            background: #fee2e2 !important;
            border-color: #fecaca !important;
            color: #b91c1c;
            font-size: 13px;
            font-weight: 900;
        }

        .stock-result-action {
            color: #94a3b8;
            font-size: 15px;
            text-align: center;
        }

        .invoice-action-btn {
            align-items: center;
            display: inline-flex;
            font-size: 18px;
            font-weight: 900;
            gap: 8px;
            justify-content: center;
            min-height: 54px;
            width: 100%;
        }

        .invoice-step-after-customer,
        .invoice-step-bottom-grid,
        .invoice-work-field {
            display: none;
        }

        .invoice-create-page {
            padding-bottom: 24px;
            width: 100%;
            max-width: none;
            margin: 0;
        }

        .main-content {
            flex: 1 1 auto;
            min-width: 0;
            width: 100%;
            padding-right: 24px;
        }

        .invoice-quick-actions {
            display: flex;
            gap: 14px;
            justify-content: flex-end;
            margin: -86px 0 24px;
        }

        .invoice-quick-actions .btn {
            align-items: center;
            display: inline-flex;
            gap: 7px;
            min-height: 42px;
            white-space: nowrap;
        }

        .percent-system-toggle {
            align-items: center;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            color: #334155;
            display: inline-flex;
            font-size: 15px;
            font-weight: 900;
            gap: 8px;
            min-height: 42px;
            padding: 0 13px;
            white-space: nowrap;
        }

        .percent-system-toggle strong {
            background: #e2e8f0;
            border-radius: 6px;
            color: #475569;
            font-size: 12px;
            line-height: 1;
            padding: 5px 7px;
        }

        .percent-system-toggle.is-on {
            background: #0f766e;
            border-color: #0f766e;
            color: #ffffff;
        }

        .percent-system-toggle.is-on strong {
            background: #ccfbf1;
            color: #115e59;
        }

        .invoice-top-controls {
            align-items: start;
            display: grid;
            gap: 14px;
            grid-template-columns: minmax(340px, 1.7fr) minmax(230px, .72fr) minmax(210px, .58fr);
            margin: 0 0 14px;
        }

        .invoice-control {
            min-width: 0;
        }

        .invoice-control .search-box,
        .invoice-control .search-input,
        .invoice-control .form-select {
            width: 100%;
        }

        .invoice-field-label {
            color: #172033;
            display: block;
            font-size: 13px;
            font-weight: 900;
            margin-bottom: 6px;
            text-transform: uppercase;
        }

        .invoice-help-text {
            color: #64748b !important;
            display: block;
            font-size: 13px !important;
            font-weight: 800;
            margin-top: 5px;
            padding: 0 !important;
        }

        .peer-price-toggle {
            margin-top: 0;
        }

        .invoice-price-actions {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 8px;
        }

        .quick-price-list-btn {
            background: #0f766e;
            border: 1px solid #0f766e;
            border-radius: 999px;
            color: #fff;
            cursor: pointer;
            font-size: 12px;
            font-weight: 900;
            line-height: 1;
            padding: 8px 12px;
            text-transform: uppercase;
        }

        .quick-price-list-btn:hover {
            background: #115e59;
            border-color: #115e59;
        }

        .peer-price-toggle-input {
            display: none;
        }

        .peer-price-toggle-label {
            align-items: center;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 999px;
            color: #475569;
            cursor: pointer;
            display: inline-flex;
            font-size: 12px;
            font-weight: 900;
            gap: 7px;
            line-height: 1;
            margin: 0;
            padding: 5px 9px 5px 5px;
            text-transform: uppercase;
            user-select: none;
        }

        .peer-price-toggle-switch {
            background: #94a3b8;
            border-radius: 999px;
            display: inline-block;
            height: 16px;
            position: relative;
            width: 30px;
        }

        .peer-price-toggle-switch::after {
            background: #ffffff;
            border-radius: 50%;
            content: "";
            height: 12px;
            left: 2px;
            position: absolute;
            top: 2px;
            transition: transform .15s ease;
            width: 12px;
        }

        .peer-price-toggle-input:checked + .peer-price-toggle-label {
            background: #ecfeff;
            border-color: #67e8f9;
            color: #155e75;
        }

        .peer-price-toggle-input:checked + .peer-price-toggle-label .peer-price-toggle-switch {
            background: #0891b2;
        }

        .peer-price-toggle-input:checked + .peer-price-toggle-label .peer-price-toggle-switch::after {
            transform: translateX(14px);
        }

        .invoice-control .search-input,
        .invoice-control .form-select,
        .invoice-control .form-control {
            min-height: 44px;
            border-radius: 8px;
            font-size: 17px;
            font-weight: 700;
        }

        .unit-header-control {
            align-items: center;
            display: inline-flex;
            gap: 6px;
            justify-content: center;
        }

        .discount-header-control {
            align-items: center;
            display: inline-flex;
            gap: 5px;
            justify-content: center;
        }

        .default-unit-btn {
            background: #0891b2;
            border: 0;
            border-radius: 6px;
            color: #ffffff;
            font-size: 12px;
            font-weight: 900;
            line-height: 1;
            padding: 5px 8px;
            text-transform: uppercase;
        }

        .default-unit-btn:hover {
            background: #0e7490;
        }

        .default-discount-btn {
            background: #0891b2;
            border: 0;
            border-radius: 5px;
            color: #ffffff;
            font-size: 11px;
            font-weight: 900;
            line-height: 1;
            padding: 5px 5px;
        }

        .default-discount-btn:hover {
            background: #0e7490;
        }

        .row-discount-reset-btn {
            background: #e2e8f0;
            border: 1px solid #cbd5e1;
            color: #334155;
            font-size: 11px;
            font-weight: 900;
            line-height: 1;
            padding: 0 6px;
        }

        .row-discount-reset-btn:hover {
            background: #cbd5e1;
        }

        .invoice-table-shell {
            background: #ffffff;
            border: 1px solid #d5deea;
            border-radius: 8px;
            box-shadow: 0 8px 22px rgba(15, 23, 42, .06);
            overflow-x: auto;
            overflow-y: visible;
        }

        .invoice-table-shell::after {
            color: #64748b;
            content: "Swipe table left/right on mobile";
            display: none;
            font-size: 12px;
            font-weight: 800;
            padding: 8px 12px;
            text-align: center;
        }

        .invoicetable {
            display: table !important;
            min-width: 1360px;
            width: 100%;
            margin: 0;
            table-layout: auto;
        }

        /* Keep the invoice rows tied to the full table width. The shared
         * stylesheet makes tbody a block, which leaves an empty strip after
         * the last cell when the table is wider than its content. */
        .invoice-create-page .invoicetable tbody {
            display: table-row-group;
            width: auto;
        }

        .invoice-create-page .invoicetable tbody tr {
            display: table-row;
            width: auto;
        }

        .invoice-row-number-header {
            position: relative;
        }

        .bulk-add-rows-btn {
            align-items: center;
            background: #111827;
            border: 0;
            border-radius: 4px;
            color: #fff;
            cursor: pointer;
            display: inline-flex;
            font-size: 11px;
            font-weight: 800;
            height: 20px;
            justify-content: center;
            line-height: 1;
            margin-left: 4px;
            padding: 0;
            width: 20px;
        }

        .bulk-add-rows-btn:hover {
            background: #000;
        }

        .invoicetable th,
        .invoicetable td {
            padding: 4px 8px;
            vertical-align: middle;
        }

        .invoicetable th {
            background: #f1f5f9;
            color: #111827;
            font-size: 13px;
            font-weight: 900;
            line-height: 1.1;
            white-space: nowrap;
        }

        .invoice-create-page .invoicetable th:nth-child(1),
        .invoice-create-page .invoicetable td:nth-child(1) {
            width: 42px;
            text-align: center;
        }

        .invoice-create-page .invoicetable th:nth-child(2),
        .invoice-create-page .invoicetable td:nth-child(2) {
            width: 56px;
            text-align: center;
        }

        .invoice-create-page .invoicetable th:nth-child(3),
        .invoice-create-page .invoicetable td:nth-child(3) {
            width: 95px;
        }

        .invoice-create-page .invoicetable th:nth-child(4),
        .invoice-create-page .invoicetable td:nth-child(4) {
            width: 28%;
        }

        .invoice-create-page .invoicetable th:nth-child(5),
        .invoice-create-page .invoicetable td:nth-child(5) {
            min-width: 170px;
            width: 170px;
        }

        .invoice-create-page .invoicetable th:nth-child(6),
        .invoice-create-page .invoicetable td:nth-child(6) {
            min-width: 130px;
            width: 130px;
        }

        .invoice-create-page .invoicetable th:nth-child(7),
        .invoice-create-page .invoicetable td:nth-child(7) {
            min-width: 180px;
            width: 180px;
        }

        .invoice-create-page .invoicetable th:nth-child(8),
        .invoice-create-page .invoicetable td:nth-child(8) {
            min-width: 150px;
            width: 150px;
        }

        .invoice-create-page .invoicetable th:nth-child(9),
        .invoice-create-page .invoicetable td:nth-child(9) {
            min-width: 190px;
            width: 190px;
        }

        .invoice-create-page .invoicetable th:nth-child(10),
        .invoice-create-page .invoicetable td:nth-child(10) {
            min-width: 180px;
            width: 180px;
        }

        .invoice-create-page .invoicetable #priceInput,
        .invoice-create-page .invoicetable #subTotalInput {
            min-width: 0;
            width: 100%;
        }

        .percent-system-col {
            display: none;
        }

        .percent-system-on .percent-system-col {
            display: table-cell;
        }

        .percent-list-price-input,
        .percent-discount-input {
            min-width: 110px;
            text-align: right;
        }

        .percent-system-on .price-cell #priceInput {
            background: #f8fafc;
        }

        .invoicetable .form-control,
        .invoicetable .form-select {
            min-height: 34px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            padding-bottom: 4px;
            padding-top: 4px;
        }

        .invoicetable .btn {
            min-height: 32px;
            min-width: 32px;
            padding: 4px 8px;
        }

        .invoicetable .input-group {
            flex-wrap: nowrap;
            min-width: 0;
        }

        .invoicetable .input-group-text {
            flex: 0 0 auto;
            padding-bottom: 4px;
            padding-left: 8px;
            padding-right: 8px;
            padding-top: 4px;
            font-weight: 800;
        }

        .invoicetable #priceInput,
        .invoicetable #subTotalInput {
            min-width: 120px;
            padding-left: 8px;
            padding-right: 8px;
            text-align: right;
        }

        .unstocked-cell,
        .price-cell,
        .subtotal-cell {
            position: relative;
        }

        .unstocked-cell #unstockedInput {
            font-weight: 500;
            line-height: 1;
        }

        .price-cell #priceInput,
        .subtotal-cell #subTotalInput {
            font-weight: 700;
            line-height: 1;
        }

        .price-cell #priceInput,
        .subtotal-cell #subTotalInput {
            font-size: clamp(13px, 1vw, 16px);
            letter-spacing: 0;
        }

        .quantity-cell {
            display: grid;
            gap: 3px;
        }

        .quantity-cell #quantityInput {
            min-width: 140px;
        }

        .invoice-row-pager {
            align-items: center;
            background: #ffffff;
            border: 1px solid #d5deea;
            border-radius: 8px;
            box-shadow: 0 8px 22px rgba(15, 23, 42, .06);
            display: flex;
            gap: 12px;
            justify-content: center;
            margin-top: 10px;
            padding: 10px 12px;
        }

        .invoice-row-pager strong {
            color: #111827;
            font-size: 16px;
            font-weight: 900;
            min-width: 130px;
            text-align: center;
        }

        .invoice-row-page-btn {
            align-items: center;
            background: #1f2937;
            border: 0;
            border-radius: 6px;
            color: #ffffff;
            display: inline-flex;
            font-size: 15px;
            font-weight: 900;
            gap: 8px;
            min-height: 40px;
            padding: 0 14px;
        }

        .invoice-row-page-btn:disabled {
            background: #94a3b8;
            cursor: not-allowed;
            opacity: .75;
        }

        .select-product-link h6 {
            display: -webkit-box;
            font-size: 11px !important;
            line-height: 1.05;
            max-height: 24px;
            overflow: hidden;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 2;
        }

        .select-product-link p {
            font-size: 11px !important;
            line-height: 1;
            margin-top: 0 !important;
        }

        .invoice-total-box {
            background: #ffffff;
            border: 1px solid #d5deea;
            border-radius: 8px;
            box-shadow: 0 12px 28px rgba(15, 23, 42, .1);
            padding: 14px;
            position: sticky;
            top: 14px;
        }

        .invoice-total-box .input-group-text {
            font-weight: 800;
        }

        .invoice-total-box .form-control {
            min-height: 46px;
            font-size: 18px;
            font-weight: 800;
            text-align: right;
        }

        .invoice-bottom-grid {
            align-items: start;
            display: grid;
            gap: 18px;
            grid-template-columns: minmax(0, 1fr) minmax(320px, 350px);
            margin: 22px 0 24px;
        }

        .invoice-notes-panel textarea {
            min-height: 96px;
            font-size: 16px;
        }

        .error-message {
            align-items: flex-start;
            background: #f8fafc;
            border: 1px solid #d5deea;
            border-radius: 8px;
            color: #64748b;
            display: flex;
            gap: 8px;
            min-height: 42px;
            padding: 10px 11px;
        }

        .error-message.has-error {
            background: #fef2f2;
            border-color: #fca5a5;
            color: #b91c1c;
        }

        .error-message.has-success {
            background: #ecfdf5;
            border-color: #86efac;
            color: #166534;
        }

        .invoice-field-invalid,
        .invoice-field-invalid:focus {
            border-color: #dc2626 !important;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, .12) !important;
        }

        .field-error-text {
            color: #b91c1c;
            display: block;
            font-size: 12px;
            font-weight: 900;
            line-height: 1.2;
            margin-top: 5px;
        }

        #creditDaysWrapper {
            max-width: 100%;
        }

        @media (max-width: 1200px) {
            .invoice-quick-actions {
                display: flex;
                justify-content: flex-end;
                gap: 14px;
                margin: -72px 0 22px;
                padding-right: 0;
            }

            .invoice-top-controls {
                grid-template-columns: 1fr 1fr;
            }

            .customer-control {
                grid-column: 1 / -1;
            }

            .invoice-bottom-grid {
                grid-template-columns: minmax(0, 1fr) minmax(300px, 340px);
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding-left: 10px;
                padding-right: 10px;
            }

            .invoice-create-page {
                padding-left: 0;
                padding-right: 0;
            }

            .invoice-quick-actions {
                align-items: stretch;
                flex-direction: column;
                gap: 10px;
                margin: 0 0 12px;
            }

            .invoice-quick-actions .btn {
                justify-content: center;
                margin-left: 0 !important;
                width: 100%;
            }

            .invoice-top-controls {
                grid-template-columns: 1fr;
            }

            .select-background {
                font-size: 18px;
                min-height: 48px;
            }

            .invoice-control small {
                display: block;
                padding: 6px 0 0 !important;
            }

            .invoice-table-shell {
                overflow-x: auto;
                overflow-y: visible;
                -webkit-overflow-scrolling: touch;
            }

            .invoice-table-shell::after {
                display: block;
            }

            .invoicetable {
                min-width: 1220px;
            }

            .invoicetable th,
            .invoicetable td {
                padding: 5px 7px;
            }

            .invoicetable th {
                background: #f1f5f9;
                color: #111827;
                font-size: 14px;
            }

            .invoicetable .form-control,
            .invoicetable .form-select {
                min-height: 36px;
                font-size: 14px;
            }

            .invoicetable .btn {
                min-height: 34px;
                min-width: 34px;
            }

            .invoice-bottom-grid {
                grid-template-columns: 1fr;
                margin-top: 18px !important;
            }

            .credit-days-holder {
                justify-content: stretch !important;
            }

            #creditDaysWrapper {
                align-items: stretch !important;
                flex-direction: column;
                gap: 8px;
                width: 100%;
            }

            #creditDays {
                width: 100% !important;
            }

            .invoice-total-box {
                margin-top: 14px;
                position: static;
            }

            .invoice-total-box .form-control {
                min-height: 44px;
                font-size: 17px;
            }

            .invoice-action-btn {
                min-height: 48px;
                min-width: 0;
                width: 100%;
            }

            .customer-card {
                left: 10px !important;
                max-width: calc(100vw - 20px);
                right: auto !important;
                width: calc(100vw - 20px);
            }

            .modal-box {
                width: min(94vw, 560px);
            }

            .modal-result-wrapper,
            .result-wrapper {
                max-width: calc(100vw - 28px);
            }
        }

        @media (max-width: 480px) {
            .invoicetable {
                min-width: 1160px;
            }

            .old-price-result-box {
                left: 12px !important;
                min-width: 0;
                width: calc(100vw - 24px) !important;
            }

            .invoice-total-box .input-group {
                align-items: stretch;
                flex-direction: column;
            }

            .invoice-total-box .input-group-text,
            .invoice-total-box .form-control {
                border-radius: 6px !important;
                width: 100%;
            }
        }
        
        /* Keep the item picker large and close to the row that opened it. */
        #modalContainer {
            align-items: flex-start;
            justify-content: flex-start;
        }

        #modalContainer .modal-box {
            width: min(600px, calc(100vw - 32px));
            min-width: 0;
            padding: 26px 28px 30px;
            border: 1px solid #dbe4f0;
            border-radius: 12px;
            box-shadow: 0 18px 45px rgba(15, 23, 42, .24);
        }

        #modalContainer .modal-box .title {
            margin-bottom: 18px !important;
        }

        #modalContainer .modal-box .title h1 {
            color: #172033;
            font-size: 22px;
            font-weight: 800;
            text-transform: uppercase;
        }

        #searchProductInput {
            height: 50px;
            padding-left: 42px;
            border: 1px solid #94a3b8;
            border-radius: 8px;
            font-size: 17px;
        }

        @media (max-width: 700px) {
            #modalContainer .modal-box {
                width: calc(100vw - 28px);
                padding: 22px 18px 24px;
            }
        }
    </style>
    <style>
        /* Invoice layout refinements: keep MRP unchanged while making long item names readable. */
        .invoice-create-page .invoicetable th:nth-child(4),
        .invoice-create-page .invoicetable td:nth-child(4) { width: 32% !important; }
        .invoice-create-page .invoicetable th:nth-child(5),
        .invoice-create-page .invoicetable td:nth-child(5) { min-width: 136px !important; width: 136px !important; }
        .invoice-create-page .invoicetable th:nth-child(7),
        .invoice-create-page .invoicetable td:nth-child(7) { min-width: 166px !important; width: 166px !important; }
        .invoice-create-page .invoicetable th:nth-child(6),
        .invoice-create-page .invoicetable td:nth-child(6) { min-width: 104px !important; width: 104px !important; }
        .invoice-create-page .invoicetable #unitInput { min-width:0; width:100%; padding-left:5px; padding-right:17px; white-space:nowrap; overflow:visible; text-overflow:clip; }
        .invoice-create-page .invoicetable th:nth-child(8),
        .invoice-create-page .invoicetable td:nth-child(8) { min-width: 136px; width: 136px; }
        .invoice-create-page .invoicetable th:nth-child(9),
        .invoice-create-page .invoicetable td:nth-child(9) { min-width: 176px !important; width: 176px !important; }
        .invoice-create-page .discount-header-control { align-items:center; display:flex; flex-wrap:wrap; gap:3px; justify-content:center; line-height:1; }
        .invoice-create-page .discount-header-control > span { display:block; flex:0 0 100%; text-align:center; }
        .invoice-create-page .discount-header-control .default-discount-btn,
        .invoice-create-page .discount-header-control .category-discount-btn { font-size:10px; padding:3px 5px; }
        .invoice-create-page .discount-percent-cell .percent-discount-input { min-width:66px; width:66px; }
        .invoice-create-page .unstocked-cell #unstockedInput {
            display: block;
            min-height: 50px !important;
            height: 50px !important;
            line-height: 1.2 !important;
            overflow-wrap: anywhere !important;
            white-space: pre-wrap !important;
            resize: vertical;
        }
    </style>

@stop
