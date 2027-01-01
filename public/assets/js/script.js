function getData(url, successCb) {
    $.ajax({
        url: url,
        type: "GET",
        dataType: "json",
        success: successCb,
    });
}

const BASE_URL = window.location.origin + "/api/";
const CUSTOMER_SEARCH_API_URL =
    window.location.origin + "/api/customer_search/";

const PRODUCT_SEARCH_API_URL = window.location.origin + "/api/items_search";
const OLD_PRICE_SEARCH_URL = window.location.origin + "/itemsales/old-price-search";

let customerSearchQuery = "";
let productSearchQuery = "";
let customerCardAutoHideTimer = null;
let selectedCustomerCreditLimitDays = null;
let selectedCustomerDefaultCreditLimitDays = null;
let selectedCustomerType = "";

let currentLink = null;
let currentIndex = null;
let currentID = null;
let quickPriceListMode = false;
let quickPriceCatalog = [];
let quickSelectedItems = {};
let quickCategoryFilter = "";
let quickLastSelectedItem = "";
let quickSelectionOrder = [];

let counter = 0;
let percentSystemEnabled = false;
let salesData = [];
let finalData = [
    {
        customer: "",
        subtotal: 0,
        discount: 0,
        total: 0,
        note: "",
    },
];

function scheduleCustomerCardAutoHide() {
    clearTimeout(customerCardAutoHideTimer);
    customerCardAutoHideTimer = setTimeout(function () {
        $("#customerCard").fadeOut(300);
        $("#toggleBox").addClass("animate");
        $("#toggleBox").data("toggle", "close");
    }, 2000);
}

const pathname = window.location.pathname;
const exactPathname = pathname.split("/")[1];
const quantityCase = exactPathname === "creditnotes" ? "all" : "limited";

function escapeHTML(value) {
    return `${value ?? ""}`
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function clearInvoiceErrors() {
    $(".invoice-field-invalid").removeClass("invoice-field-invalid");
    $(".field-error-text").remove();
    $("#invoiceErrorBox").removeClass("has-error has-success");
    $("#errorText").attr("class", "fw-bold").text("Ready to verify invoice.");
}

function setInvoiceMessage(message, type = "error") {
    const box = $("#invoiceErrorBox");
    box.removeClass("has-error has-success");
    box.addClass(type === "success" ? "has-success" : "has-error");
    $("#errorText")
        .attr("class", type === "success" ? "text-success fw-bold" : "text-danger fw-bold")
        .text(message);
}

function updateCreditDaysVisibility() {
    const invoiceType = $("#invoice_type").val();
    const wrapper = $("#creditDaysWrapper");
    const holder = $(".invoice-credit-days-field");
    const input = $("#creditDays");
    const hasExistingCreditDays = parseInt(selectedCustomerCreditLimitDays, 10) > 0;
    const defaultCreditDays = parseInt(selectedCustomerDefaultCreditLimitDays, 10);

    if (!wrapper.length || !input.length) {
        return;
    }

    if (invoiceType === "credit" && !hasExistingCreditDays) {
        if (defaultCreditDays > 0 && input.val().trim() === "") {
            input.val(defaultCreditDays);
        }

        holder.show();
        wrapper.css("display", "inline-flex");
        input.attr("required", "required");
        return;
    }

    if (invoiceType === "credit" && hasExistingCreditDays) {
        input.val(selectedCustomerCreditLimitDays);
    } else {
        input.val("");
    }

    holder.hide();
    wrapper.hide();
    input.removeAttr("required").removeClass("invoice-field-invalid");
    input.closest(".input-group").next(".field-error-text").remove();
    input.next(".field-error-text").remove();
}

function resetInvoiceVerification() {
    const path = window.location.pathname;
    if (!path.includes('/itemsales') && !path.includes('/creditnotes') && !path.includes('/invoice/')) {
        return;
    }
    $("#submitBtn").attr("disabled", "disabled").hide();
    $("#verifyBtn").show();
}

let pendingItemDeletion = null;
let lastDeletedItem = null;

function syncRowFromDom(row) {
    const rowElement = $(`#inputRow${row.id}`);
    if (!rowElement.length) return row;
    const selectedName = String(rowElement.find("#selectProductLink h6").text() || "").trim();
    if (selectedName && !String(row.product || "").trim()) {
        row.item_name = selectedName;
    }
    ["unstocked", "quantity", "unit", "price", "list_price", "discount_percent"].forEach(function (name) {
        const input = rowElement.find(`[data-name="${name}"]`);
        if (input.length) row[name] = String(input.val() || "").trim();
    });
    row.subtotal = getRowCalculations(String(row.quantity || ""), String(row.price || ""), String(row.discount || ""));
    return row;
}

function syncAllRowsFromDom() {
    salesData.forEach(syncRowFromDom);
    getFinalCalculations();
}

function itemRowLabel(row) {
    const rowElement = $(`#inputRow${row.id}`);
    return String(row.item_name || rowElement.find("#selectProductLink h6").text() || row.unstocked || "Unnamed item").trim();
}

function showItemDeleteDialog(row) {
    pendingItemDeletion = { id: row.id };
    $(`#inputRow${row.id}`).addClass("delete-pending");
    if (window.INVOICE_EDIT_MODE && $("#itemDeletePrompt").length) {
        $("#itemDeletePrompt").text("Are you sure you want to remove this item?");
    } else {
        $("#itemDeleteItemName").text(itemRowLabel(row));
        $("#itemDeleteQuantity").text(String(row.quantity || "not entered"));
    }
    $("#itemDeleteConfirmModal").prop("hidden", false);
    window.setTimeout(() => $("#cancelItemDelete").trigger("focus"), 0);
}

function closeItemDeleteDialog() {
    if (pendingItemDeletion) $(`#inputRow${pendingItemDeletion.id}`).removeClass("delete-pending");
    pendingItemDeletion = null;
    $("#itemDeleteConfirmModal").prop("hidden", true);
}

function showItemUndo(row) {
    $("#itemUndoMessage").text(`${itemRowLabel(row)} deleted.`);
    $("#itemUndoToast").prop("hidden", false);
    window.clearTimeout(window.itemUndoTimer);
    window.itemUndoTimer = window.setTimeout(() => $("#itemUndoToast").prop("hidden", true), 10000);
}

function deleteItemRow(id) {
    syncAllRowsFromDom();
    const index = salesData.findIndex((row) => Number(row.id) === Number(id));
    if (index < 0 || salesData.length <= 1) return;
    const row = JSON.parse(JSON.stringify(salesData[index]));
    $(`#inputRow${id}`).removeClass("delete-pending");
    lastDeletedItem = { row, index };
    $(`#inputRow${id}`).remove();
    salesData.splice(index, 1);
    renumberInvoiceRows();
    getFinalCalculations();
    renderInvoiceRowsPage();
    resetInvoiceVerification();
    showItemUndo(row);
}

$(document).on("click.invoiceDelete", ".remove-row-btn", function (event) {
    event.preventDefault();
    event.stopPropagation();
    syncAllRowsFromDom();
    const row = salesData.find((item) => Number(item.id) === Number($(this).data("id")));
    if (!row) return;
    const filled = Boolean(String(row.product || row.item_name || row.unstocked || row.quantity || row.price || row.unit || "").trim());
    if (filled) showItemDeleteDialog(row);
    else deleteItemRow(row.id);
});

$(document).on("click.invoiceDelete", "#cancelItemDelete", closeItemDeleteDialog);
$(document).on("click.invoiceDelete", "#confirmItemDelete", function () {
    if (pendingItemDeletion) deleteItemRow(pendingItemDeletion.id);
    closeItemDeleteDialog();
});
$(document).on("click.invoiceDelete", "#undoItemDelete", function () {
    if (!lastDeletedItem || !lastDeletedItem.row) return;
    const snapshot = JSON.parse(JSON.stringify(lastDeletedItem));
    appendInputRow(snapshot.row, snapshot.row.id);
    const restored = salesData.pop();
    salesData.splice(Math.min(snapshot.index, salesData.length), 0, restored);
    const restoredElement = $(`#inputRow${snapshot.row.id}`);
    const next = salesData[snapshot.index + 1];
    if (next && $(`#inputRow${next.id}`).length) restoredElement.insertBefore($(`#inputRow${next.id}`));
    renumberInvoiceRows();
    getFinalCalculations();
    resetInvoiceVerification();
    lastDeletedItem = null;
    $("#itemUndoToast").prop("hidden", true);
});
$(document).on("keydown.invoiceDelete", function (event) {
    if (event.key === "Escape" && !$("#itemDeleteConfirmModal").prop("hidden")) {
        event.preventDefault();
        closeItemDeleteDialog();
    }
});

// Enter in an item row is never a form-submit or delete command. Product-picker
// and quick-price handlers run on their own inputs and retain their intentional Enter behavior.
$(document).on("keydown.invoiceRow", "#invoiceTableBody input, #invoiceTableBody select", function (event) {
    if (event.key !== "Enter") return;
    if (this.id === "searchProductInput") return;
    event.preventDefault();
    event.stopPropagation();
});

$(document).on("keydown.invoicePriceAddRow", "#invoiceTableBody #priceInput", function (event) {
    if (event.key !== "Enter") return;
    event.preventDefault();
    event.stopPropagation();
    const beforeCount = salesData.length;
    syncAllRowsFromDom();
    appendInputRow();
    if (salesData.length <= beforeCount) return;
    const newRow = salesData[salesData.length - 1];
    window.setTimeout(function () {
        const target = $(`#inputRow${newRow.id} #unstockedInput`);
        if (target.length) target.trigger("focus");
    }, 0);
    resetInvoiceVerification();
});

$(document).on("keydown.invoiceQuantityAddRow", "#invoiceTableBody #quantityInput", function (event) {
    if (event.key !== "Enter") return;

    // Quick Price List uses Enter to continue to its next picker step.
    if (quickPriceListMode) return;

    event.preventDefault();
    event.stopPropagation();

    const quantityInput = $(this);
    const quantity = String(quantityInput.val() || "").trim();
    if (!quantity || !Number.isFinite(Number(quantity)) || Number(quantity) <= 0) {
        setInvoiceError("Please enter a valid quantity.", quantityInput);
        quantityInput.trigger("focus");
        return;
    }

    // Commit the current row before creating the next one so the latest
    // quantity is retained in the client-side invoice state.
    syncAllRowsFromDom();
    const beforeCount = salesData.length;
    appendInputRow();
    if (salesData.length <= beforeCount) return;

    const newRow = salesData[salesData.length - 1];
    window.setTimeout(function () {
        const target = $(`#inputRow${newRow.id} #unstockedInput`);
        if (target.length) target.trigger("focus");
    }, 0);
    resetInvoiceVerification();
});

function updateInvoiceStepVisibility() {
    const hasCustomer = `${finalData[0]["customer"] || ""}`.trim() !== "";
    const invoiceType = $("#invoice_type").val();
    const creditDays = parseInt($("#creditDays").val(), 10);
    const hasExistingCreditDays = parseInt(selectedCustomerCreditLimitDays, 10) > 0;
    const defaultCreditDays = parseInt(selectedCustomerDefaultCreditLimitDays, 10);
    const creditDaysOk = invoiceType !== "credit" || hasExistingCreditDays || creditDays > 0 || defaultCreditDays > 0;
    const showBottomGrid = hasCustomer && invoiceType !== "";
    const showWorkArea = hasCustomer && invoiceType !== "" && creditDaysOk;

    $(".invoice-step-after-customer").toggle(hasCustomer);
    if (showBottomGrid) {
        $(".invoice-step-bottom-grid").css("display", "grid");
    } else {
        $(".invoice-step-bottom-grid").hide();
    }
    $(".invoice-work-field").toggle(showWorkArea);

    if (!hasCustomer) {
        selectedCustomerCreditLimitDays = null;
        selectedCustomerDefaultCreditLimitDays = null;
        $("#invoice_type").val("");
        updateCreditDaysVisibility();
        resetInvoiceVerification();
        return;
    }

    updateCreditDaysVisibility();
}

function markFieldError(field, message) {
    const target = $(field);
    if (!target.length) return;

    target.addClass("invoice-field-invalid");

    let holder = target.closest(".input-group").length ? target.closest(".input-group") : target;
    if (target.hasClass("search-input") && target.closest(".search-box").length) {
        holder = target.closest(".search-box");
    } else if (target.closest(".old-price-wrapper").length) {
        holder = target.closest(".old-price-wrapper");
    }
    if (!holder.next(".field-error-text").length) {
        holder.after(`<span class="field-error-text">${escapeHTML(message)}</span>`);
    }
}

function setInvoiceError(message, field) {
    setInvoiceMessage(message, "error");
    markFieldError(field, message);

    const target = $(field);
    if (target.length) {
        target.trigger("focus");
        $("html, body").animate({
            scrollTop: Math.max(0, target.offset().top - 130),
        }, 180);
    }
}

function customerResultHTML(value) {
    const phone = [value.phoneno, value.alternate_phoneno]
        .filter((number) => number !== null && number !== undefined && `${number}`.trim() !== "")
        .join(", ");
    const totalDue = value.total_due_formatted || "0.00";
    const todayInvoices = Array.isArray(value.today_invoice_numbers) ? value.today_invoice_numbers : [];
    const todayInvoiceText = todayInvoices.length
        ? `Today: ${todayInvoices.length} invoice${todayInvoices.length === 1 ? "" : "s"}`
        : "Today: No invoice";
    const todayInvoiceStyle = todayInvoices.length
        ? "position:absolute;right:16px;top:50%;transform:translateY(-50%);max-width:42%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;background:#dcfce7;border:1px solid #22c55e;border-radius:999px;box-shadow:0 3px 10px rgba(22,101,52,.16);color:#15803d;font-size:12px;font-weight:800;padding:7px 12px;"
        : "position:absolute;right:16px;top:50%;transform:translateY(-50%);background:#f1f5f9;border:1px solid #cbd5e1;border-radius:999px;color:#64748b;font-size:12px;font-weight:800;padding:7px 12px;";

    return `
     <div class="result-box d-flex justify-content-start align-items-start customer-result-box customer-suggestion-box" style="position:relative;padding-right:45% !important;" data-value="${encodeURIComponent(JSON.stringify(value))}">
            <i class="fas fa-user"> </i>
            <div class="customer-suggestion-content px-2">
                <h1 class="m-0">${escapeHTML(value.name)}</h1>
                <div class="customer-suggestion-address">${escapeHTML(value.address || "No address")}</div>
                <div class="customer-suggestion-meta">
                    <span><i class="fas fa-phone"></i> ${escapeHTML(phone || "No contact no")}</span>
                    <span class="customer-suggestion-due">Due: Rs ${escapeHTML(totalDue)}</span>
                </div>
                <div class="customer-suggestion-today ${todayInvoices.length ? "has-today-invoice" : "no-today-invoice"}" style="${todayInvoiceStyle}"><i class="fas fa-file-invoice"></i> ${todayInvoiceText}</div>
            </div>
     </div>`;
}

function selectCustomerForInvoice(data) {
    if (!data) {
        return;
    }

    let phoneText = data.phoneno || "";

    if (data.alternate_phoneno !== null && data.alternate_phoneno !== undefined && `${data.alternate_phoneno}`.trim() !== "") {
        phoneText += (phoneText ? ", " : "") + data.alternate_phoneno;
    }

    $("#customerName").text(data.name || "");
    $("#customerId").text(data.id || "");
    $("#customerAddress").text(data.address || "");
    $("#customerEmail").text(data.email || "");
    $("#customerPhone").text(phoneText);
    $("#selectedCustomerAddress").text(data.address || "-");
    $("#selectedCustomerPhone").text(phoneText || "-");
    $("#selectedCustomerInline").slideDown(150);
    finalData[0]["customer"] = `${data.id || ""}`;
    selectedCustomerType = `${data.type || ""}`.toLowerCase();
    selectedCustomerCreditLimitDays = parseInt(data.credit_limit_days, 10) > 0
        ? parseInt(data.credit_limit_days, 10)
        : null;
    selectedCustomerDefaultCreditLimitDays = parseInt(data.default_credit_limit_days, 10) > 0
        ? parseInt(data.default_credit_limit_days, 10)
        : null;

    $("#customerCard").show().animate({
        right: "0",
    });

    $("#toggleBox").removeClass("animate");
    $("#toggleBox").data("toggle", "open");
    scheduleCustomerCardAutoHide();

    $("#searchCustomerInput").val(data.name || "");
    $("#customerIdInput").val(data.id || "");
    $("#customerResultWrapper").slideUp();
    $("#peerPriceToggle").prop("checked", false);
    $("#peerPriceToggleText").text("Suggest Me Price");
    // Quick Price List is available for every customer type, including shops.
    $("#peerPriceToggleBox").show();
    $(document).trigger("customer:selected", [data]);
    updateInvoiceStepVisibility();
}

function productResultHTML(value) {
    const encodedValue = encodeURIComponent(JSON.stringify(value));
    const isPriceList = value.source_type === "price_list";

    if (isPriceList) {
        const listPrice = value.list_price !== null && value.list_price !== undefined
            ? escapeHTML(value.list_price)
            : escapeHTML(value.mrp || "0");
        const unitText = value.unit
            ? `<span>Unit ${escapeHTML(value.unit)}</span>`
            : "";
        const wholesalePrice = value.price_list_wholesaleprice !== null && value.price_list_wholesaleprice !== undefined
            ? `<span>Wholesale Rs. ${escapeHTML(value.price_list_wholesaleprice)}</span>`
            : "";

        return `
        <div class="result-box product-result-box price-list-result-box" data-value="${encodedValue}">
            <div class="price-list-result-icon">
                <i class="fa-solid fa-tags"></i>
            </div>
            <div class="price-list-result-main">
                <div class="price-list-result-top">
                    <span class="price-list-result-badge">Price List</span>
                    <strong>Use as unstocked item</strong>
                </div>
                <h1>${escapeHTML(value.itemsname)}</h1>
                <div class="price-list-result-meta">
                    <span class="price-list-result-sale">List Rs. ${listPrice}</span>
                    ${unitText}
                    ${wholesalePrice}
                </div>
            </div>
        </div>`;
    }

    const listPriceText = value.list_price !== null && value.list_price !== undefined
        ? `<span>List Rs. ${escapeHTML(value.list_price)}</span>`
        : "";

    return `
     <div class="result-box product-result-box stock-result-box" data-value="${encodedValue}">
        <div class="stock-result-id">#${escapeHTML(value.id)}</div>
        <div class="stock-result-main">
            <h1>${escapeHTML(value.itemsname)}</h1>
            <div class="stock-result-meta">
                <span class="stock-result-qty">Stock ${escapeHTML(value.quantity)}</span>
                <span>${escapeHTML(value.unit || "unit")}</span>
                ${listPriceText}
            </div>
        </div>
        <div class="stock-result-action">
            <i class="fa-solid fa-chevron-right"></i>
        </div>
     </div>`;
}

$("#searchCustomerInput").on("keyup", function (e) {
    const target = e.target;
    customerSearchQuery = target.value.trim();

    $("#customerCard").hide();
    finalData[0]["customer"] = "";
    selectedCustomerType = "";
    selectedCustomerCreditLimitDays = null;
    selectedCustomerDefaultCreditLimitDays = null;
    $("#customerIdInput").val("");
    $("#selectedCustomerInline").slideUp(100);
    $("#selectedCustomerAddress").text("-");
    $("#selectedCustomerPhone").text("-");
    $("#peerPriceToggle").prop("checked", false);
    $("#peerPriceToggleText").text("Suggest Me Price");
    $("#peerPriceToggleBox").hide();
    updateInvoiceStepVisibility();
    const apiKey = $(this).data("api");

    if (customerSearchQuery.trim() === "") {
        $("#customerResultWrapper").slideUp();
    } else {
        $("#customerResultWrapper").slideDown();
        $("#customerLoadingResultBox").removeClass("d-none");
        $("#customerNotFoundResultBox").addClass("d-none");
        $(".customer-result-box").addClass("d-none");

        getData(
            BASE_URL + apiKey + "/" + customerSearchQuery,

            function (response) {
                if (response) {
                    if (response.length > 0) {
                        $("#customerResultList").empty();
                        $("#customerLoadingResultBox").addClass("d-none");
                        $("#customerNotFoundResultBox").addClass("d-none");
                        $.each(response, function (index, value) {
                            if (index < 20) {
                                $("#customerResultList").append(
                                    customerResultHTML(value)
                                );
                                triggerCustomerResultClick();
                            }
                        });
                    } else {
                        $("#customerResultList").empty();
                        $("#customerLoadingResultBox").addClass("d-none");
                        $("#customerNotFoundResultBox").removeClass("d-none");
                    }
                }
            }
        );
    }
});

function triggerCustomerResultClick() {
    $(".customer-result-box")
        .off()
        .on("click", function () {
            const json = $(this).attr("data-value");
            const data = JSON.parse(decodeURIComponent(json));

            selectCustomerForInvoice(data);
        });
}

$("#toggleBox")
    .off()
    .on("click", function () {
        clearTimeout(customerCardAutoHideTimer);
        const toggleStatus = $(this).data("toggle");
        if (toggleStatus === "close") {
            $("#customerCard").animate({
                right: "0",
            });
            $(this).removeClass("animate");
            $(this).data("toggle", "open");
        } else {
            $("#customerCard").animate({
                right: "-350px",
            });
            $(this).addClass("animate");
            $(this).data("toggle", "close");
        }
    });

function inputHTML(counter) {
    var serialNo = counter;

    return `<tr id="inputRow${counter}">

    <td>${serialNo}</td> <!-- Serial number column -->

                <td><button type="button" tabindex="-1" class="btn btn-danger remove-row-btn" data-id="${counter}"><i class="fa-solid fa-xmark"></i></button></td>
                <td class="item-cell">
                <a href="#" class="select-product-link" id="selectProductLink" style="text-decoration: none;" data-id="${counter}" data-query="">
                        <h6 class="m-0" style="font-size: 14px; color: #000000;"></h6>
                        <p class="m-0" style="font-size: 14px; font-weight: 500;">
                            or select Items
                        </p>
                    </a>
                </td>
                <td class="unstocked-cell">
                    <div class="old-price-wrapper position-relative">
                     <textarea autocomplete="new-password" rows="2" placeholder="Unstocked Name" class="form-control sales-input old-price-input" id="unstockedInput" data-id="${counter}" data-name="unstocked"></textarea>
                        <div class="old-price-result-box" data-id="${counter}" style="display:none;"></div>
                    </div>
                </td>
                <td class="quantity-table-cell">

                    <div class="quantity-cell">
                        <input autocomplete="off" type="text" placeholder="Quantity" class="form-control sales-input" id="quantityInput" value="" data-id="${counter}" data-name="quantity">
                    </div>
                </td>

            <td>

            <select class="form-select sales-input" id="unitInput" data-id="${counter}" data-name="unit">
                        <option value="choose" selected disabled>select</option>         
                        <option value="PCS">PCS</option>
                        <option value="KG">KG</option>
                        <option value="FEET">FEET</option>
                        <option value="MTR">MTR</option>

                       

            </select>

             </td>


                

                <td class="percent-system-col list-price-cell">
                    <div class="input-group">
                        <span class="input-group-text" id="basic-addon1">Rs.</span>
                        <input autocomplete="off" type="text" placeholder="MRP" class="form-control percent-list-price-input" id="listPriceInput" value="" data-id="${counter}" data-name="list_price" disabled>
                    </div>
                </td>

                <td class="percent-system-col discount-percent-cell">
                    <div class="input-group">
                        <input autocomplete="off" type="text" placeholder="0" class="form-control sales-input percent-discount-input" id="discountPercentInput" value="" data-id="${counter}" data-name="discount_percent">
                        <span class="input-group-text" id="basic-addon1">%</span>
                        <button type="button" class="row-discount-reset-btn" title="Set this row discount to 0%">0</button>
                    </div>
                </td>

                <td class="price-cell">
                    <div class="input-group">
                        <span class="input-group-text" id="basic-addon1">Rs.</span>
                        <input autocomplete="off" type="text"  placeholder="Price" class="form-control sales-input" id="priceInput" value="" data-id="${counter}" data-name="price" >
                    </div>
                </td>
                







                <td class="subtotal-cell">
                    <div class="input-group">
                        <span class="input-group-text" id="basic-addon1">Rs.</span>
                        <input autocomplete="off" type="text" placeholder="0.00" class="form-control" id="subTotalInput" value="" data-id="${counter}" data-name="subtotal" disabled>
                    </div>
                </td>
            </tr>`;
}

const INVOICE_ROWS_PER_PAGE = 13;
const MAX_INVOICE_ROWS = 50;
let currentInvoiceRowsPage = 1;

function getInvoiceRowsTotalPages() {
    return Math.max(1, Math.ceil(salesData.length / INVOICE_ROWS_PER_PAGE));
}

function renderInvoiceRowsPage() {
    const totalPages = getInvoiceRowsTotalPages();
    currentInvoiceRowsPage = Math.min(Math.max(1, currentInvoiceRowsPage), totalPages);

    const startIndex = (currentInvoiceRowsPage - 1) * INVOICE_ROWS_PER_PAGE;
    const endIndex = startIndex + INVOICE_ROWS_PER_PAGE;
    const visibleIds = salesData.slice(startIndex, endIndex).map((row) => row.id);

    $("#invoiceTableBody tr[id^='inputRow']").each(function () {
        const rowId = parseInt(this.id.replace("inputRow", ""), 10);
        $(this).toggle(visibleIds.includes(rowId));
    });

    $("#invoiceRowPager").toggle(salesData.length > INVOICE_ROWS_PER_PAGE);
    $("#invoiceRowsPageText").text(`Page ${currentInvoiceRowsPage} of ${totalPages}`);
    $("#invoiceRowsPrevBtn").prop("disabled", currentInvoiceRowsPage <= 1);
    $("#invoiceRowsNextBtn").prop("disabled", currentInvoiceRowsPage >= totalPages);
}

function renumberInvoiceRows() {
    salesData.forEach(function (row, index) {
        const rowElement = $(`#inputRow${row.id}`);
        rowElement.children('td').first().text(index + 1);
    });
}

$(document)
    .off("click.invoiceRowsPager")
    .on("click.invoiceRowsPager", "#invoiceRowsPrevBtn, #invoiceRowsNextBtn", function () {
        const totalPages = getInvoiceRowsTotalPages();
        currentInvoiceRowsPage += this.id === "invoiceRowsNextBtn" ? 1 : -1;
        currentInvoiceRowsPage = Math.min(Math.max(1, currentInvoiceRowsPage), totalPages);
        renderInvoiceRowsPage();
    });

function appendInputRow(rowData = null, forcedId = null) {
    if (salesData.length >= MAX_INVOICE_ROWS) {
        return false;
    }

    const rowId = forcedId === null ? counter + 1 : Number(forcedId);
    counter = Math.max(counter, rowId);
    $("#invoiceTableBody").append(inputHTML(rowId));
    const row = {
        id: rowId,
        product: rowData && rowData.product ? `${rowData.product}` : "",
        unstocked: rowData && rowData.unstocked ? `${rowData.unstocked}` : "",
        quantity: rowData && rowData.quantity ? `${rowData.quantity}` : "",
        unit: rowData && rowData.unit ? `${rowData.unit}` : "",
        price: rowData && rowData.price ? `${rowData.price}` : "",
        discount: "",
        list_price: rowData && rowData.list_price ? `${rowData.list_price}` : "",
        discount_percent: rowData && rowData.discount_percent ? `${rowData.discount_percent}` : "",
        price_list_id: rowData && rowData.price_list_id ? `${rowData.price_list_id}` : "",
        historical_cost_price: rowData && rowData.historical_cost_price !== null && rowData.historical_cost_price !== undefined
            ? `${rowData.historical_cost_price}` : "",
        subtotal: rowData && rowData.subtotal ? `${rowData.subtotal}` : "",
    };

    salesData.push(row);
    renumberInvoiceRows();

    if (rowData) {
        const rowEl = $(`#inputRow${rowId}`);
        rowEl.find("#quantityInput").val(row.quantity);
        rowEl.find("#priceInput").val(row.price);
        rowEl.find("#listPriceInput").val(row.list_price);
        rowEl.find("#discountPercentInput").val(row.discount_percent);
        rowEl.find("#subTotalInput").val(row.subtotal);
        rowEl.find("#unstockedInput").attr("title", row.unstocked);
        rowEl.find("#priceInput").attr("title", row.price);
        rowEl.find("#subTotalInput").attr("title", row.subtotal);
        const savedUnit = String(row.unit || "choose").trim();
        rowEl.find("#unitInput").val(["choose", "select"].includes(savedUnit.toLowerCase()) ? savedUnit.toLowerCase() : savedUnit.toUpperCase());

        if (row.product) {
            rowEl.find("#selectProductLink").data("query", rowData.item_name || "");
            rowEl.find("#selectProductLink h6").text(rowData.item_name || "");
            rowEl.find("#selectProductLink p").text("");
            rowEl.find("#unstockedInput").attr("disabled", "true");
            if (!window.CREDIT_NOTE_EDIT_MODE) {
                rowEl.find("#unitInput").attr("disabled", "true");
            }

            if (rowData.max_quantity) {
                rowEl.find("#quantityInput")
                    .attr("data-max", rowData.max_quantity)
                    .attr("placeholder", `Quantity (Max: ${rowData.max_quantity})`);
            }
        } else {
            rowEl.find("#unstockedInput").val(row.unstocked);
        }

    }

    if (percentSystemEnabled) {
        setPercentSystemState(true);
    }

    triggerRemoveEvent();
    handleInputChange();
    handleOldPriceSearch();
    selectProduct();
    getFinalCalculations();
    currentInvoiceRowsPage = getInvoiceRowsTotalPages();
    renderInvoiceRowsPage();
}

function removeObj(id) {
    let index = salesData.findIndex((obj) => obj.id === id);
    if (index !== -1) {
        salesData.splice(index, 1);
    }
}

function triggerRemoveEvent() {
    // Row deletion is handled by the delegated confirmation/undo handler above.
    // Keeping this function preserves the existing initialization call sites.
}

function getRowCalculations(quantity, price, discount) {
    quantity = quantity.trim() === "" ? 0 : quantity;
    price = price.trim() === "" ? 0 : price;
    discount = discount.trim() === "" ? 0 : discount;

    let totalValue = parseFloat(quantity) * parseFloat(price);
    let discountAmount = parseFloat(discount);
    let finalDiscount = totalValue - discountAmount;
    return finalDiscount.toFixed(2);
}

function calculatePercentSellingPrice(listPrice, discountPercent) {
    listPrice = `${listPrice || ""}`.trim() === "" ? 0 : listPrice;
    discountPercent = `${discountPercent || ""}`.trim() === "" ? 0 : discountPercent;

    const mrp = parseFloat(listPrice) || 0;
    const discount = Math.min(parseFloat(discountPercent) || 0, 100);

    return (mrp - (mrp * discount / 100)).toFixed(2);
}

function normalizeInvoiceUnit(value) {
    const unit = String(value || "").trim().toUpperCase();
    const aliases = { "PCS": "PCS", "PC": "PCS", "PIECE": "PCS", "PIECES": "PCS", "KG": "KG", "KGS": "KG", "FEET": "FEET", "FT": "FEET", "FOOT": "FEET", "MTR": "MTR", "M": "MTR", "METER": "MTR", "METRE": "MTR", "METERS": "MTR", "METRES": "MTR" };
    return aliases[unit] || "";
}

function updatePercentRowPricing(index, dataId) {
    const row = salesData[index];

    if (!percentSystemEnabled || !row || `${row.list_price || ""}`.trim() === "") {
        return;
    }

    row.price = calculatePercentSellingPrice(row.list_price, row.discount_percent);
    $(`#inputRow${dataId} #priceInput`).val(row.price).attr("title", row.price);
}

function getFinalCalculations() {
    let finalSubTotal = 0;
    $.each(salesData, function (index, value) {
        let subTotalValue = value.subtotal.trim() === "" ? 0 : value.subtotal;
        finalSubTotal += parseFloat(subTotalValue);
    });
    finalData[0]["subtotal"] = finalSubTotal.toFixed(2);
    $("#subTotalInputFinal").val(finalData[0]["subtotal"]);

    let discountAmount = finalData[0]["discount"];
    let totalAmount = finalData[0]["subtotal"] - discountAmount;
    finalData[0]["total"] = totalAmount.toFixed(2);
    $("#totalInputFinal").val(finalData[0]["total"]);

    if (finalData[0]["total"] > 0) {
        $("#totalAmountWords").text(
            convertNumberToWords(parseInt(finalData[0]["total"]))
        );
    }
}

function addInputValue(index, inputId, dataId, dataName, value) {
    salesData[index][dataName] = value;

    const unitInput = $(`#inputRow${dataId} #unitInput`);

    // validation
    if (dataName === "unstocked") {
        if (value.trim() !== "") {
            $(`#inputRow${dataId} #selectProductLink`).css({
                "pointer-events": "none",
                color: "#afafaf",
            });
            unitInput.prop("disabled", false); // Enable unit input
            salesData[index]["list_price"] = "";
            $(`#inputRow${dataId} #listPriceInput`).val("");
            $(`#inputRow${dataId} #priceInput`).prop("readonly", false);
        } else {
            unitInput.prop("disabled", true); // Enable unit input
            $(`#inputRow${dataId} #selectProductLink`).css({
                "pointer-events": "all",
                color: "#0d6efd",
            });
            $(`#inputRow${dataId} #selectProductLink p`).text("or select Items");
        }
    }

    if (
        dataName === "quantity" ||
        dataName === "price" ||
        dataName === "discount" ||
        dataName === "discount_percent"
    ) {
        $("#totalAmountWords").text("Calculating...");
        // trim
        salesData[index][dataName] = value.trim();
        $(`#inputRow${dataId} #${inputId}`).val(value.trim());

        const newValue = salesData[index][dataName].replace(/[^0-9\.]/g, "");
        if (newValue !== salesData[index][dataName]) {
            $(`#inputRow${dataId} #${inputId}`).val(newValue);
            salesData[index][dataName] = newValue;
        }

        if (dataName === "discount_percent") {
            if (percentSystemEnabled) {
                const discountPercent = Math.min(parseFloat(newValue) || 0, 100);
                const cleanPercent = newValue === "" ? "" : `${discountPercent}`;
                $(`#inputRow${dataId} #${inputId}`).val(cleanPercent);
                salesData[index][dataName] = cleanPercent;
                updatePercentRowPricing(index, dataId);
            }
        } else if (dataName === "discount") {
            if (
                newValue >
                parseFloat(
                    salesData[index]["quantity"] * salesData[index]["price"]
                )
            ) {
                $(`#inputRow${dataId} #${inputId}`).val("0");
                salesData[index][dataName] = "0";
            }
        }

        // // Add validation for the "unit" field
        // if (dataName === "unit") {
        //     if (value.trim() === "") {
        //         $("#errorText").attr("class", "text-danger fw-bold");
        //         $("#errorText").text("Please enter unit !");
        //         // You can add additional logic here if needed, such as disabling the submit button.
        //         return; // Exit the function to prevent further execution.
        //     }
        // }

        if (dataName === "quantity") {
            const dataMax = $(`#inputRow${dataId} #${inputId}`).attr(
                "data-max"
            );
            const dataCurrent = $(`#inputRow${dataId} #${inputId}`).val();

            if (dataMax) {
                if (parseInt(dataCurrent) > parseInt(dataMax)) {
                    $(`#inputRow${dataId} #${inputId}`).val(dataMax);
                    salesData[index]["quantity"] = dataMax;
                }
            }
        }
    }

    if (dataName === "quantity") {
        updatePercentRowPricing(index, dataId);
    }

    // calculation
    salesData[index]["subtotal"] = getRowCalculations(
        salesData[index]["quantity"],
        salesData[index]["price"],
        salesData[index]["discount"]
    );
    $(`#inputRow${dataId} #subTotalInput`).val(salesData[index]["subtotal"]);
    $(`#inputRow${dataId} #subTotalInput`).attr("title", salesData[index]["subtotal"]);

    if (dataName === "unstocked" || dataName === "price" || dataName === "quantity") {
        $(`#inputRow${dataId} #${inputId}`).attr("title", salesData[index][dataName]);
    }

    getFinalCalculations();
}

function handleInputChange() {
    $(".sales-input")
        .off("input.invoice change.invoice")
        .on("input.invoice change.invoice", function (e) {
        // Change event instead of input event for select dropdowns
        const target = e.target;
        const inputId = $(target).attr("id");
        const dataId = $(target).data("id");
        const dataName = $(target).data("name");
        const value = target.value.trim(); // Trim the selected value

        const index = salesData.findIndex((obj) => obj.id === dataId);
        $(target).removeClass("invoice-field-invalid");
        $(target).closest(".input-group").next(".field-error-text").remove();
        $(target).next(".field-error-text").remove();

        if (inputId !== "unstockedInput") {
            hideOldPriceBoxes();
        }

        if (inputId === "unitInput") {
            // Check if a unit is selected
            if (value === "select" || value === "choose") {
                // If no unit is selected, show the validation error
                setInvoiceError("Please select a unit.", target);
                $("#submitBtn").attr("disabled", "disabled");
            } else {
                // If a unit is selected, clear the validation error and update the salesData
                salesData[index][dataName] = value; // Update the salesData
                if ($(`#${inputId}`).val() !== "select") {
                    // Check if the previous value was "select"
                    $("#submitBtn").removeAttr("disabled"); // Enable the submit button
                }
            }
        } else {
            // For other input types, handle the input value as before
            addInputValue(index, inputId, dataId, dataName, value);
        }
    });
}

function setPercentSystemState(enabled) {
    percentSystemEnabled = enabled;
    $("#percentSystemEnabledInput").val(enabled ? "1" : "0");
    $(".invoice-create-page").toggleClass("percent-system-on", enabled);
    $("#percentSystemToggle")
        .toggleClass("is-on", enabled)
        .attr("aria-pressed", enabled ? "true" : "false")
        .find("strong")
        .text(enabled ? "ON" : "OFF");

    salesData.forEach(function (row) {
        const index = salesData.findIndex((item) => item.id === row.id);
        const rowEl = $(`#inputRow${row.id}`);

        if (enabled && `${row.list_price || ""}`.trim() !== "") {
            updatePercentRowPricing(index, row.id);
            rowEl.find("#priceInput").prop("readonly", true);
        } else {
            // Keep MRP and discount values in the row while the percent
            // columns are hidden. If the system is enabled again, the saved
            // values are restored and the selling price is recalculated.
            rowEl.find("#priceInput").prop("readonly", false);
        }

        row.subtotal = getRowCalculations(row.quantity, row.price, row.discount);
        rowEl.find("#subTotalInput").val(row.subtotal).attr("title", row.subtotal);
    });

    getFinalCalculations();
    resetInvoiceVerification();
}

$(document)
    .off("click.defaultPcsUnit")
    .on("click.defaultPcsUnit", "#defaultPcsUnitBtn", function () {
        $("select#unitInput").each(function () {
            const currentValue = ($(this).val() || "").trim();

            if (!$(this).prop("disabled") && (currentValue === "" || currentValue === "choose")) {
                $(this).val("PCS").trigger("change");
            }
        });
    });

let oldPriceTimers = {};

$(document)
    .off("click.bulkDiscount")
    .on("click.bulkDiscount", "#applyBulkDiscountBtn", function () {
        const rawValue = window.prompt("Enter discount percentage for all rows (0-100):", "0");
        if (rawValue === null) {
            return;
        }

        const cleanValue = rawValue.trim();
        const discount = parseFloat(cleanValue);

        if (cleanValue === "" || !Number.isFinite(discount) || discount < 0 || discount > 100) {
            window.alert("Please enter a discount between 0 and 100%.");
            return;
        }

        const value = discount.toFixed(2).replace(/\.00$/, "");

    $("input#discountPercentInput").each(function () {
            $(this).val(value).trigger("input");
        });
    });

let categoryDiscountRows = [];

function closeCategoryDiscountModal() {
    $("#categoryDiscountModal").prop("hidden", true);
}

$(document)
    .off("click.categoryDiscount")
    .on("click.categoryDiscount", "#applyCategoryDiscountBtn", function () {
        syncAllRowsFromDom();
        const groups = {};
        salesData.forEach(function (row) {
            const category = String(row.category_name || "").trim();
            if (category) groups[category.toLowerCase()] = category;
        });
        const categories = Object.values(groups);
        if (!categories.length) {
            window.alert("Select Price List items with categories first.");
            return;
        }
        categoryDiscountRows = categories.map(function (category) {
            const existing = salesData.find(row => String(row.category_name || "").trim().toLowerCase() === category.toLowerCase());
            return { name: category, discount: existing?.discount_percent || "0" };
        });
        $("#categoryDiscountRows").html(categoryDiscountRows.map(function (item, index) {
            return '<div class="category-discount-grid category-discount-grid-row"><div>' + escapeHTML(item.name) + '</div><div><input type="number" min="0" max="100" step="0.01" class="category-discount-value" data-index="' + index + '" value="' + escapeHTML(item.discount) + '"><span>%</span></div></div>';
        }).join(""));
        $("#categoryDiscountModal").prop("hidden", false);
    });

$(document).on("click.categoryDiscountApply", "#applyCategoryDiscounts", function () {
    if (!percentSystemEnabled) setPercentSystemState(true);
    let valid = true;
    $(".category-discount-value").each(function () {
        const value = parseFloat($(this).val());
        if (!Number.isFinite(value) || value < 0 || value > 100) valid = false;
    });
    if (!valid) { window.alert("Enter a discount between 0 and 100% for every category."); return; }
    $(".category-discount-value").each(function () {
        const item = categoryDiscountRows[Number($(this).data("index"))];
        const value = parseFloat($(this).val()).toFixed(2).replace(/\.00$/, "");
        salesData.forEach(function (row) {
            if (String(row.category_name || "").trim().toLowerCase() !== item.name.toLowerCase()) return;
            $(`#inputRow${row.id} #discountPercentInput`).val(value).trigger("input");
        });
    });
    closeCategoryDiscountModal();
});

$(document).on("click.categoryDiscountClose", "#closeCategoryDiscountModal, #cancelCategoryDiscount", closeCategoryDiscountModal);

$(document)
    .off("click.rowDiscountReset")
    .on("click.rowDiscountReset", ".row-discount-reset-btn", function () {
        $(this).closest(".discount-percent-cell").find("#discountPercentInput")
            .val("0")
            .trigger("input");
    });

function hideOldPriceBoxes() {
    $(".old-price-result-box").hide().empty();
}

function oldPriceResultHTML(value) {
    const encodedValue = encodeURIComponent(JSON.stringify(value));
    const isOtherCustomer = value.source_type === "other_customer";
    const itemClass = isOtherCustomer
        ? "old-price-result-item old-price-result-item-other"
        : "old-price-result-item";
    const sourceText = isOtherCustomer && value.customer_name
        ? `<span class="old-price-customer-pill">Other customer: ${escapeHTML(value.customer_name)}</span>`
        : "";

    return `
        <button type="button" class="${itemClass}" data-value="${encodedValue}">
            <span class="old-price-item-line">
                <b>${escapeHTML(value.item_name || "")}</b>
                ${isOtherCustomer ? '<span class="old-price-smart-badge">Smart suggestion</span>' : ""}
            </span>
            <span class="old-price-price-line">Rs. ${escapeHTML(value.price || "0")}</span>
            <small class="old-price-meta-line">
                <span>${value.nepali_date ? `Miti: ${escapeHTML(value.nepali_date)} | ` : ""}Bill: ${escapeHTML(value.invoiceid || "")}</span>
                ${sourceText}
            </small>
        </button>`;
}

function handleOldPriceSearch() {
    $(".old-price-input")
        .off("input.oldprice")
        .off("focus.oldprice")
        .off("blur.oldprice")
        .on("input.oldprice", function () {
            const input = this;
            const dataId = $(input).data("id");
            const search = input.value.trim();
            const customerId = finalData[0]["customer"];
            const customerName = $("#searchCustomerInput").val().trim();
            const resultBox = $(`.old-price-result-box[data-id="${dataId}"]`);

            clearTimeout(oldPriceTimers[dataId]);

            if ((!customerId && !customerName) || search.length < 2) {
                resultBox.hide().empty();
                return;
            }

            oldPriceTimers[dataId] = setTimeout(function () {
                $.ajax({
                    url: OLD_PRICE_SEARCH_URL,
                    type: "GET",
                    dataType: "json",
                    data: {
                        customerid: customerId,
                        customer_name: customerName,
                        search: search,
                        include_peer_customers: $("#peerPriceToggle").is(":checked") ? 1 : 0,
                    },
                    success: function (response) {
                        resultBox.empty();

                        if (!response || response.length === 0) {
                            positionOldPriceBox(input, resultBox);
                            resultBox
                                .append(
                                    '<div class="old-price-empty">No old price found for this customer.</div>'
                                )
                                .show();
                            return;
                        }

                        $.each(response, function (index, value) {
                            resultBox.append(oldPriceResultHTML(value));
                        });

                        positionOldPriceBox(input, resultBox);
                        resultBox.show();
                        requestAnimationFrame(function () {
                            positionOldPriceBox(input, resultBox);
                        });
                        triggerOldPriceClick();
                    },
                });
            }, 250);
        })
        .on("focus.oldprice", function () {
            const resultBox = $(`.old-price-result-box[data-id="${$(this).data("id")}"]`);
            if (resultBox.children().length > 0) {
                positionOldPriceBox(this, resultBox);
                resultBox.show();
            }
        })
        .on("blur.oldprice", function () {
            const dataId = $(this).data("id");
            setTimeout(function () {
                $(`.old-price-result-box[data-id="${dataId}"]`).hide().empty();
            }, 180);
        });
}

function positionOldPriceBox(input, resultBox) {
    const rect = input.getBoundingClientRect();
    const box = resultBox[0];
    if (!box) return;
    box.style.setProperty("position", "fixed", "important");
    box.style.setProperty("left", rect.left + "px", "important");
    box.style.setProperty("top", rect.bottom + 4 + "px", "important");
    box.style.setProperty("width", Math.max(rect.width, 340) + "px", "important");
    box.style.setProperty("right", "auto", "important");
    box.style.setProperty("z-index", "99999", "important");
}

$(window)
    .off("scroll.oldpricePosition resize.oldpricePosition")
    .on("scroll.oldpricePosition resize.oldpricePosition", function () {
        $(".old-price-result-box:visible").each(function () {
            const dataId = $(this).data("id");
            const input = $(`.old-price-input[data-id="${dataId}"]`)[0];
            if (input) positionOldPriceBox(input, $(this));
        });
    });

function triggerOldPriceClick() {
    $(".old-price-result-item")
        .off("mousedown.oldprice touchstart.oldprice")
        .on("mousedown.oldprice touchstart.oldprice", function (e) {
            e.preventDefault();

            const data = JSON.parse(decodeURIComponent($(this).attr("data-value")));
            const row = $(this).closest("tr");
            const dataId = row.attr("id").replace("inputRow", "");
            const numericDataId = parseInt(dataId);
            const index = salesData.findIndex((obj) => obj.id === numericDataId);

            if (index === -1) return;

            const itemName = data.item_name || "";
            const price = data.price ? String(data.price) : "";
            const unit = data.unit || "";

            row.find("#unstockedInput").val(itemName);
            row.find("#priceInput").val(price);

            addInputValue(index, "unstockedInput", numericDataId, "unstocked", itemName);
            addInputValue(index, "priceInput", numericDataId, "price", price);

            if (unit) {
                row.find("#unitInput").val(unit);
                salesData[index]["unit"] = unit;
                $("#errorText").text("");
            }

            row.find(".old-price-result-box").hide().empty();

            // After choosing an old-price suggestion, continue the normal
            // entry flow in the same row by moving straight to Quantity.
            window.setTimeout(function () {
                const quantityInput = row.find("#quantityInput")[0];
                if (!quantityInput || quantityInput.disabled) return;
                quantityInput.focus({ preventScroll: true });
                quantityInput.select();
            }, 0);
        });
}

function selectProduct() {
    $(".select-product-link").on("click", function (e) {
        e.preventDefault();

        quickPriceListMode = false;
        $("#quickPriceListControls").prop("hidden", true);
        quickSelectedItems = {};
        $("#productPickerTitle").text("Select Items");
        $("#productPickerHint").hide();

        currentLink = this;
        currentID = $(this).data("id");
        currentIndex = salesData.findIndex((obj) => obj.id === currentID);

        productSearchQuery = $(this).data("query");
        $("#searchProductInput").val($(this).data("query"));
        getProductData();

        $("#modalWrapper").show();

        // Put the cursor in the item search immediately when the picker opens.
        // A short delay lets the modal become visible before focusing it.
        window.setTimeout(function () {
            const modalBox = $("#modalContainer .modal-box")[0];
            const anchorRect = currentLink && currentLink.getBoundingClientRect
                ? currentLink.getBoundingClientRect()
                : null;

            if (modalBox && anchorRect && window.innerWidth > 700) {
                const gap = 10;
                const boxRect = modalBox.getBoundingClientRect();
                const top = Math.min(
                    Math.max(anchorRect.bottom + gap, 16),
                    window.innerHeight - boxRect.height - 16
                );
                const left = Math.min(
                    Math.max(anchorRect.left, 16),
                    window.innerWidth - boxRect.width - 16
                );

                modalBox.style.position = "fixed";
                modalBox.style.top = top + "px";
                modalBox.style.left = left + "px";
            }

            $("#searchProductInput").trigger("focus").select();
        }, 50);
    });
}

function openQuickPriceListPicker() {
    quickPriceListMode = true;
    quickPriceCatalog = [];
    quickSelectedItems = {};
    quickLastSelectedItem = "";
    quickSelectionOrder = [];
    quickCategoryFilter = "";

    let lastRow = $("#invoiceTableBody tr[id^='inputRow']").last();
    const lastId = parseInt(lastRow.attr("id")?.replace("inputRow", "") || "", 10);
    const lastData = salesData.find((row) => row.id === lastId);
    if (!lastData || lastData.product || lastData.unstocked || lastData.quantity) {
        appendInputRow();
        lastRow = $("#invoiceTableBody tr[id^='inputRow']").last();
    }

    currentLink = lastRow.find("#selectProductLink")[0];
    currentID = parseInt($(currentLink).data("id"), 10);
    currentIndex = salesData.findIndex((row) => row.id === currentID);
    productSearchQuery = "";
    $(currentLink).data("query", "");
    $("#productPickerTitle").text("Quick Price List");
    $("#productPickerHint").show();
    $("#quickPriceListControls").prop("hidden", false);
    $("#quickCategoryFilters").empty();
    $("#quickSelectedCount").text("0");
    $("#quickLastSelectedItem").text("").prop("hidden", true);
    $("#searchProductInput").val("");
    $("#productResultWrapper").show();
    $("#modalWrapper").show();
    window.setTimeout(function () { $("#searchProductInput").trigger("focus"); getQuickPriceCatalog(); }, 50);
}

function quickPriceSortKey(name) {
    const text = smartNormalize(name);
    const family = text.replace(/\b\d+(?:\.\d+)?\b/g, " ").replace(/\s+/g, " ").trim();
    const number = parseFloat((text.match(/\d+(?:\.\d+)?/) || ["999999"])[0]);
    return { family, number, text };
}

function smartNormalize(value) {
    let text = String(value || "").toLowerCase().normalize("NFKD").replace(/[\u0300-\u036f]/g, "");
    const unicodeFractions = { "½": ".5", "⅓": ".333", "⅔": ".667", "¼": ".25", "¾": ".75", "⅛": ".125", "⅜": ".375", "⅝": ".625", "⅞": ".875" };
    Object.keys(unicodeFractions).forEach(fraction => { text = text.replaceAll(fraction, unicodeFractions[fraction]); });
    text = text.replace(/(\d+)\s+(\d+)\s*\/\s*(\d+)/g, (_, whole, numerator, denominator) => String(Number(whole) + Number(numerator) / Number(denominator)));
    text = text.replace(/(\d+)\s*\/\s*(\d+)/g, (_, numerator, denominator) => String(Number(numerator) / Number(denominator)));
    text = text.replace(/[“”″]/g, '"').replace(/[‘’′]/g, "'").replace(/[×x]/g, " x ");
    text = text.replace(/\b(inches|inch|in)\b/g, " ").replace(/["']/g, " ");
    return text.replace(/[^a-z0-9.]+/g, " ").replace(/\s+/g, " ").trim();
}

function smartLevenshtein(left, right) {
    const row = Array.from({ length: right.length + 1 }, (_, index) => index);
    for (let i = 1; i <= left.length; i++) {
        let previous = row[0];
        row[0] = i;
        for (let j = 1; j <= right.length; j++) {
            const current = row[j];
            row[j] = Math.min(row[j] + 1, row[j - 1] + 1, previous + (left[i - 1] === right[j - 1] ? 0 : 1));
            previous = current;
        }
    }
    return row[right.length];
}

function smartSearchScore(item, query) {
    const name = smartNormalize(item.itemsname);
    const normalizedQuery = smartNormalize(query);
    const terms = normalizedQuery.split(" ").filter(Boolean);
    if (!terms.length) return 0;
    const tokens = name.split(" ");
    const exactTokenCounts = terms.reduce((counts, term) => { counts[term] = (counts[term] || 0) + 1; return counts; }, {});
    const nameTokenCounts = tokens.reduce((counts, token) => { counts[token] = (counts[token] || 0) + 1; return counts; }, {});
    const exactNameAndSize = terms.length === tokens.length && terms.every(term => nameTokenCounts[term] && nameTokenCounts[term] >= exactTokenCounts[term]);
    let score = exactNameAndSize ? 10000 : (name.replace(/\s+/g, "").includes(normalizedQuery.replace(/\s+/g, "")) ? 4000 : 0);
    let exactMatches = 0;
    for (const term of terms) {
        const numeric = /^\d+(?:\.\d+)?$/.test(term);
        let best = -1;
        tokens.forEach(token => {
            if (token === term) { best = Math.max(best, numeric ? 1000 : 700); exactMatches++; }
            else if (token.startsWith(term) || token.includes(term)) best = Math.max(best, 450);
            else if (!numeric && term.length >= 3 && smartLevenshtein(token, term) <= Math.max(1, Math.floor(term.length / 4))) best = Math.max(best, 250);
        });
        if (best < 0) return -1;
        score += best;
    }
    if (!exactNameAndSize && exactMatches === terms.length) score -= Math.max(0, tokens.length - terms.length) * 120;
    return score;
}

function renderQuickCategoryFilters() {
    const categories = [...new Set(quickPriceCatalog.map(item => String(item.category_name || "").trim()).filter(Boolean))].sort((a,b) => a.localeCompare(b));
    $("#quickCategoryFilters").html(['<button type="button" class="quick-category-filter active" data-category="">All</button>'].concat(categories.map(category => '<button type="button" class="quick-category-filter" data-category="' + escapeHTML(category) + '">' + escapeHTML(category) + '</button>')).join(""));
}

function renderQuickPriceResults() {
    const category = smartNormalize(quickCategoryFilter);
    const filtered = quickPriceCatalog.map(item => {
        const itemCategory = smartNormalize(item.category_name);
        const score = smartSearchScore(item, productSearchQuery);
        return { item, score, itemCategory };
    }).filter(result => (!category || result.itemCategory === category) && result.score >= 0).sort((a,b) => {
        if (b.score !== a.score) return b.score - a.score;
        const ca = String(a.item.category_name || "").localeCompare(String(b.item.category_name || ""));
        if (ca) return ca;
        const sa = quickPriceSortKey(a.item.itemsname), sb = quickPriceSortKey(b.item.itemsname);
        return sa.family.localeCompare(sb.family) || sa.number - sb.number || sa.text.localeCompare(sb.text);
    }).map(result => result.item);
    $("#productLoadingResultBox").addClass("d-none");
    $("#productNotFoundResultBox").toggleClass("d-none", filtered.length > 0);
    $("#productResultList").html(filtered.map(productResultHTML).join(""));
    $("#productResultList .product-result-box").each(function () {
        const data = JSON.parse(decodeURIComponent($(this).attr("data-value")));
        if (quickSelectedItems[data.price_list_id]) $(this).addClass("quick-price-list-result-selected");
    });
    triggerProductResultClick();
}

function getQuickPriceCatalog() {
    getData(PRODUCT_SEARCH_API_URL + "?name=&quantity=all&price_list_only=1", function (response) {
        quickPriceCatalog = (response || []).filter(item => item.source_type === "price_list");
        renderQuickCategoryFilters();
        renderQuickPriceResults();
    });
}

function toggleQuickSelection(data, resultElement) {
    const key = String(data.price_list_id || data.id);
    if (quickSelectedItems[key]) {
        delete quickSelectedItems[key];
        quickSelectionOrder = quickSelectionOrder.filter(selectedKey => selectedKey !== key);
        $(resultElement).removeClass("quick-price-list-result-selected");
    } else {
        quickSelectedItems[key] = data;
        quickSelectionOrder = quickSelectionOrder.filter(selectedKey => selectedKey !== key);
        quickSelectionOrder.push(key);
        $(resultElement).addClass("quick-price-list-result-selected");
    }
    const lastKey = [...quickSelectionOrder].reverse().find(selectedKey => quickSelectedItems[selectedKey]);
    quickLastSelectedItem = lastKey ? String(quickSelectedItems[lastKey].itemsname || "") : "";
    $("#quickSelectedCount").text(Object.keys(quickSelectedItems).length);
    $("#quickLastSelectedItem").text(quickLastSelectedItem ? " | Last selected: " + quickLastSelectedItem : "").prop("hidden", !quickLastSelectedItem);
}

function addQuickSelectedItemsToInvoice() {
    // Object keys that look like integer IDs are enumerated in numeric order
    // by JavaScript. Use the explicit click-order list instead so the invoice
    // follows the order in which the user selected the items.
    const items = quickSelectionOrder
        .map(key => quickSelectedItems[key])
        .filter(Boolean);
    if (!items.length) { window.alert("Select at least one item first."); return; }
    const originalMode = quickPriceListMode;
    quickPriceListMode = false;
    items.forEach(function (data, index) {
        if (index > 0) appendInputRow();
        const row = $("#invoiceTableBody tr[id^='inputRow']").last();
        currentLink = row.find("#selectProductLink")[0];
        currentID = parseInt($(currentLink).data("id"), 10);
        currentIndex = salesData.findIndex(item => item.id === currentID);
        const temp = $('<div class="product-result-box"></div>').attr("data-value", encodeURIComponent(JSON.stringify(data))).appendTo("body");
        triggerProductResultClick();
        temp.trigger("click").remove();
    });
    quickSelectedItems = {};
    quickSelectionOrder = [];
    quickLastSelectedItem = "";
    quickPriceCatalog = [];
    $("#quickPriceListControls").prop("hidden", true);
    $("#modalWrapper").hide();
    quickPriceListMode = originalMode;
    renderInvoiceRowsPage();
    getFinalCalculations();
    window.setTimeout(focusFirstInvoiceQuantity, 0);
}

function invoiceRowHasItem(row) {
    const rowElement = $("#inputRow" + row.id);
    return Boolean(String(row.product || row.item_name || row.unstocked || rowElement.find("#selectProductLink h6").text() || "").trim());
}

function focusFirstInvoiceQuantity() {
    const first = salesData.find(row => invoiceRowHasItem(row));
    if (!first) return;
    const field = $("#inputRow" + first.id + " #quantityInput")[0];
    if (field) { field.focus({ preventScroll: true }); field.select(); }
}

$(document)
    .off("keydown.quantityNavigation")
    .on("keydown.quantityNavigation", "#invoiceTableBody #quantityInput", function (event) {
        if (event.key !== "Enter") return;
        event.preventDefault();
        event.stopPropagation();
        const rowId = Number($(this).data("id"));
        const rowIndex = salesData.findIndex(row => Number(row.id) === rowId);
        if (rowIndex < 0) return;
        $(this).trigger("input");
        syncAllRowsFromDom();
        getFinalCalculations();
        const next = salesData.slice(rowIndex + 1).find(row => invoiceRowHasItem(row));
        if (!next) return;
        const nextField = $("#inputRow" + next.id + " #quantityInput")[0];
        if (nextField) { nextField.focus({ preventScroll: true }); nextField.select(); }
    });

$(document).on("click.quickCategory", ".quick-category-filter", function () {
    quickCategoryFilter = String($(this).data("category") || "");
    $(".quick-category-filter").removeClass("active");
    $(this).addClass("active");
    renderQuickPriceResults();
});
$(document).on("click.quickSelected", "#addQuickSelectedItems", addQuickSelectedItemsToInvoice);

let productSearchTimer = null;
$("#searchProductInput").on("keyup", function (e) {
    const target = e.target;
    productSearchQuery = target.value.trim();
    $(currentLink).data("query", productSearchQuery);
    if (quickPriceListMode) {
        renderQuickPriceResults();
        return;
    }
    clearTimeout(productSearchTimer);
    productSearchTimer = setTimeout(getProductData, 180);
});

function getProductData() {
    if (quickPriceListMode) {
        renderQuickPriceResults();
        return;
    }
    if (productSearchQuery.trim() === "") {
        $("#productResultWrapper").slideUp();
    } else {
        $("#productResultWrapper").slideDown();
        $("#productLoadingResultBox").removeClass("d-none");
        $("#productNotFoundResultBox").addClass("d-none");
        $(".product-result-box").addClass("d-none");

        getData(
            PRODUCT_SEARCH_API_URL +
                "?name=" + encodeURIComponent(productSearchQuery) +
                "&quantity=" + quantityCase +
                (quickPriceListMode ? "&price_list_only=1" : ""),
            function (response) {
                if (response) {
                    if (response.length > 0) {
                        $("#productResultList").empty();
                        $("#productResultWrapper").scrollTop(0);
                        $("#productLoadingResultBox").addClass("d-none");
                        $("#productNotFoundResultBox").addClass("d-none");
                        $.each(response, function (index, value) {
                            if (index < 20) {
                                $("#productResultList").append(
                                    productResultHTML(value)
                                );
                                triggerProductResultClick();
                            }
                        });
                    } else {
                        $("#productResultList").empty();
                        $("#productLoadingResultBox").addClass("d-none");
                        $("#productNotFoundResultBox").removeClass("d-none");
                    }
                }
            }
        );
    }
}

function triggerProductResultClick() {
    //forunit

    //forcreditnotes
    const currentUrl = window.location.href;
    $(".product-result-box")
        .off()
        .on("click", function () {
            const data = JSON.parse(decodeURIComponent($(this).attr("data-value")));
            if (quickPriceListMode) {
                toggleQuickSelection(data, this);
                productSearchQuery = "";
                $("#searchProductInput").val("").trigger("focus");
                renderQuickPriceResults();
                return;
            }
            const isPriceList = data.source_type === "price_list";

            $(currentLink).data("query", data.itemsname);
            $(currentLink).find("h6").text(isPriceList ? "" : data.itemsname);
            $(currentLink).find("p").text(isPriceList ? "Price List" : "or select Items");
            salesData[currentIndex]["product"] = isPriceList ? "" : `${data.id}`;
            salesData[currentIndex]["price_list_id"] = data.price_list_id || "";

            const listPrice = data.list_price !== null && data.list_price !== undefined && `${data.list_price}` !== ""
                ? `${data.list_price}`
                : "";
            salesData[currentIndex]["list_price"] = listPrice;
            salesData[currentIndex]["category_id"] = data.category_id || "";
            salesData[currentIndex]["category_name"] = data.category_name || "";
            $(`#inputRow${currentID} #listPriceInput`).val(listPrice);

            const sellingPrice = percentSystemEnabled && listPrice !== ""
                ? calculatePercentSellingPrice(listPrice, salesData[currentIndex]["discount_percent"])
                : `${data.mrp}`;

            const rowEl = $(`#inputRow${currentID}`);
            const unstockedValue = isPriceList ? data.itemsname : "";

            $(`#inputRow${currentID} #priceInput`)
                .val(sellingPrice)
                .prop("readonly", percentSystemEnabled && listPrice !== "");
            salesData[currentIndex]["price"] = sellingPrice;
            salesData[currentIndex]["unstocked"] = unstockedValue;
            rowEl.find("#unstockedInput")
                .val(unstockedValue)
                .attr("title", unstockedValue)
                .prop("disabled", !isPriceList);

            //mywork
            if (isPriceList) {
                const priceListUnit = normalizeInvoiceUnit(data.unit);
                $(`#inputRow${currentID} #unitInput`)
                    .val(priceListUnit || "choose")
                    .prop("disabled", false);
                salesData[currentIndex]["unit"] = priceListUnit;
            } else {
                $(`#inputRow${currentID} #unitInput`)
                    .val(normalizeInvoiceUnit(data.unit) || "choose")
                    .prop("disabled", true);
                salesData[currentIndex]["unit"] = normalizeInvoiceUnit(data.unit);
            }

            if (!isPriceList && currentUrl.indexOf("creditnotes/create") === -1) {
                $(`#inputRow${currentID} #quantityInput`).attr(
                    "placeholder",
                    `Quantity (Max: ${data.quantity})`
                );
                $(`#inputRow${currentID} #quantityInput`).attr(
                    "data-max",
                    data.quantity
                );
            } else {
                $(`#inputRow${currentID} #quantityInput`)
                    .attr("placeholder", "Quantity")
                    .removeAttr("data-max");
            }

            $(`#inputRow${currentID} #quantityInput`).val("");
            salesData[currentIndex]["quantity"] = "";

            if (isPriceList) {
                $(`#inputRow${currentID} #selectProductLink`).css({
                    "pointer-events": "none",
                    color: "#afafaf",
                });
            } else {
                $(`#inputRow${currentID} #selectProductLink`).css({
                    "pointer-events": "all",
                    color: "#0d6efd",
                });
            }

            salesData[currentIndex]["subtotal"] = getRowCalculations(
                salesData[currentIndex]["quantity"],
                salesData[currentIndex]["price"],
                salesData[currentIndex]["discount"]
            );
            $(`#inputRow${currentID} #subTotalInput`).val(salesData[currentIndex]["subtotal"]);

            $("#searchProductInput").val(data.itemsname);
            $("#productResultWrapper").slideUp();

            $("#modalWrapper").hide();

            const focusQuantity = function () {
                const quantityInput = rowEl.find("#quantityInput")[0];
                if (!quantityInput || quantityInput.disabled) return;
                quantityInput.focus({ preventScroll: true });
                quantityInput.select();
            };
            window.setTimeout(focusQuantity, 0);
            window.setTimeout(focusQuantity, 180);

            if (quickPriceListMode) {
                const quantityInput = rowEl.find("#quantityInput");
                quantityInput.off("keydown.quickPriceList").on("keydown.quickPriceList", function (event) {
                    if (event.key !== "Enter") return;
                    event.preventDefault();

                    const quantity = String(quantityInput.val() || "").trim();
                    if (!quantity || parseFloat(quantity) <= 0) {
                        setInvoiceError("Please enter a valid quantity.", quantityInput);
                        return;
                    }

                    quantityInput.trigger("input");
                    getFinalCalculations();
                    resetInvoiceVerification();
                    openQuickPriceListPicker();
                });
            }
        });
}

$("#modalContainer").on("click", function (e) {
    const targetEl = e.target;
    const elId = $(targetEl).attr("id");
    const closeStatus = $(targetEl).data("close");

    if (closeStatus) {
        if (elId === "modalContainer") {
            $("#modalWrapper").hide();
            $("#productPickerTitle").text("Select Items");
            $("#productPickerHint").hide();
            quickPriceListMode = false;
            $("#quickPriceListControls").prop("hidden", true);
            quickSelectedItems = {};
        }
    }
});

// final total input change
$(".sales-input-final").on("input", function () {
    hideOldPriceBoxes();

    const value = $(this).val().trim();
    const dataName = $(this).data("name");
    finalData[0][dataName] = value;

    if (dataName === "discount") {
        // trim
        finalData[0]["discount"] = value.trim();
        $(this).val(value.trim());

        const newValue = finalData[0]["discount"].replace(/[^0-9\.]/g, "");
        if (newValue !== finalData[0]["discount"]) {
            $(this).val(newValue);
            finalData[0]["discount"] = newValue;
        }

        if (newValue > parseFloat(finalData[0]["subtotal"])) {
            $(this).val("");
            finalData[0]["discount"] = "0";
        }
    }

    getFinalCalculations();
});

$(window).on("load", function () {
    const currentUrl = window.location.href;

    if (!window.INVOICE_PREFILLED_CUSTOMER && !window.INVOICE_EDIT_DATA) {
        window.setTimeout(function () {
            $("#searchCustomerInput").trigger("focus").select();
        }, 100);
    }

    if (window.INVOICE_PREFILLED_CUSTOMER && !window.INVOICE_EDIT_DATA) {
        selectCustomerForInvoice(window.INVOICE_PREFILLED_CUSTOMER);
    }

    if (window.INVOICE_EDIT_DATA) {
        finalData[0] = {
            customer: `${window.INVOICE_EDIT_DATA.customer || ""}`,
            subtotal: `${window.INVOICE_EDIT_DATA.subtotal || 0}`,
            discount: `${window.INVOICE_EDIT_DATA.discount || 0}`,
            total: `${window.INVOICE_EDIT_DATA.total || 0}`,
            note: window.INVOICE_EDIT_DATA.note || "",
        };

        $("#searchCustomerInput").val(window.INVOICE_EDIT_DATA.customer_name || "");
        $("#customerIdInput").val(window.INVOICE_EDIT_DATA.customer || "");
        $("#selectedCustomerAddress").text(window.INVOICE_EDIT_DATA.customer_address || "-");
        $("#selectedCustomerPhone").text(window.INVOICE_EDIT_DATA.customer_phone || "-");
        $("#selectedCustomerInline").show();
        selectedCustomerCreditLimitDays = parseInt(window.INVOICE_EDIT_DATA.customer_credit_limit_days, 10) > 0
            ? parseInt(window.INVOICE_EDIT_DATA.customer_credit_limit_days, 10)
            : null;
        selectedCustomerDefaultCreditLimitDays = parseInt(window.INVOICE_EDIT_DATA.customer_default_credit_limit_days, 10) > 0
            ? parseInt(window.INVOICE_EDIT_DATA.customer_default_credit_limit_days, 10)
            : null;
        $("#invoice_type").val(window.INVOICE_EDIT_DATA.invoice_type || "");
        if (typeof changeBackgroundColor === "function") {
            changeBackgroundColor(document.querySelector('select[name="invoice_type"]'));
        }
        updateCreditDaysVisibility();
        updateInvoiceStepVisibility();
        $("#salesDate").val(window.INVOICE_EDIT_DATA.date || "");
        $("#noteInput").val(window.INVOICE_EDIT_DATA.note || "");
        $("#creditDays").val(window.INVOICE_EDIT_DATA.credit_days || "");
        $("#discountInputFinal").val(finalData[0]["discount"]);

        $.each(window.INVOICE_EDIT_DATA.rows || [], function (index, row) {
            appendInputRow(row);
        });

        setPercentSystemState(Boolean(window.INVOICE_EDIT_DATA.percent_system_enabled));

        // Existing invoice rows are loaded one by one. appendInputRow()
        // selects the last page after each append, which otherwise leaves
        // only the final rows visible when an invoice has more than 13 rows.
        // Start editing from the first page so every row can be reached.
        currentInvoiceRowsPage = 1;
        renderInvoiceRowsPage();

        if (salesData.length === 0) {
            appendInputRow();
        }

        getFinalCalculations();
    } else {
        appendInputRow();
    }

    updateCreditDaysVisibility();
    updateInvoiceStepVisibility();

    $("#invoice_type").on("change", function () {
        updateCreditDaysVisibility();
        updateInvoiceStepVisibility();
        resetInvoiceVerification();
        if ($(this).val() === "credit") {
            window.setTimeout(function () {
                const target = $("#invoiceTableBody tr[id^='inputRow'] #unstockedInput").filter(":visible").first();
                if (target.length && !target.prop("disabled")) {
                    target.trigger("focus");
                }
            }, 0);
        }
    });

    $("#creditDays").on("input change", function () {
        updateInvoiceStepVisibility();
        resetInvoiceVerification();
    });

    $("#quickCustomerForm").on("submit", function (e) {
        e.preventDefault();

        const form = $(this);
        const button = $("#quickCustomerSaveBtn");
        const status = $("#quickCustomerStatus");

        $(".quick-customer-error").text("");
        status.hide().removeClass("is-error is-success").text("");
        button
            .prop("disabled", true)
            .html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...');

        $.ajax({
            url: "/customerinfos/quick-store",
            type: "POST",
            dataType: "json",
            data: form.serialize(),
            headers: {
                "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
            },
            success: function (response) {
                status.addClass("is-success").text(response.message || "Customer added successfully.").show();
                selectCustomerForInvoice(response.customer);
                form[0].reset();

                const modalElement = document.getElementById("quickCustomerModal");
                const modal = bootstrap.Modal.getInstance(modalElement);

                setTimeout(function () {
                    if (modal) {
                        modal.hide();
                    }
                    status.hide().removeClass("is-success").text("");
                }, 650);
            },
            error: function (xhr) {
                const response = xhr.responseJSON || {};
                const errors = response.errors || {};

                $.each(errors, function (field, messages) {
                    $(`[data-error-for="${field}"]`).text(messages[0] || "");
                });

                status
                    .addClass("is-error")
                    .text(response.message || "Could not add customer. Please check the details.")
                    .show();
            },
            complete: function () {
                button
                    .prop("disabled", false)
                    .html('<i class="fa-solid fa-floppy-disk"></i> Save & Select');
            },
        });
    });

    function updateQuickCustomerVatNoVisibility() {
        const isShop = $("#quickCustomerType").val() === "shop";
        $("#quickCustomerVatBox").toggle(isShop);

        if (!isShop) {
            $("#quickCustomerVatNo").val("");
        }
    }

    $("#quickCustomerType").on("change", updateQuickCustomerVatNoVisibility);
    $("#quickCustomerModal").on("shown.bs.modal hidden.bs.modal", updateQuickCustomerVatNoVisibility);
    updateQuickCustomerVatNoVisibility();

    $("#peerPriceToggle").on("change", function () {
        hideOldPriceBoxes();
        $(".old-price-input:focus").trigger("input");
    });

    $("#quickPriceListBtn").on("click", function () {
        hideOldPriceBoxes();
        // Price-list MRP is the source price for the discount-percent workflow.
        setPercentSystemState(true);
        openQuickPriceListPicker();
    });

    $("#addRowBtn").on("click", function (e) {
        e.preventDefault();
        appendInputRow();
        // A new row invalidates the previous verification.
        resetInvoiceVerification();
    });

    $("#bulkAddRowsBtn").on("click", function (e) {
        e.preventDefault();

        const remainingRows = MAX_INVOICE_ROWS - salesData.length;
        if (remainingRows <= 0) {
            alert(`You can add a maximum of ${MAX_INVOICE_ROWS} rows.`);
            return;
        }

        const requestedRows = window.prompt(
            `How many rows do you want to add? (1-${remainingRows})`,
            String(Math.min(10, remainingRows))
        );

        if (requestedRows === null) return;

        const rowCount = Number.parseInt(requestedRows, 10);
        if (!Number.isInteger(rowCount) || rowCount < 1 || rowCount > remainingRows) {
            alert(`Please enter a whole number from 1 to ${remainingRows}.`);
            return;
        }

        for (let index = 0; index < rowCount; index += 1) {
            appendInputRow();
        }

        resetInvoiceVerification();
    });

    $("#percentSystemToggle").on("click", function () {
        setPercentSystemState(!percentSystemEnabled);
    });

    $(document).on("keydown", function (e) {
        if (e.key === "F1" && $("#addRowBtn").length) {
            e.preventDefault();
            $("#addRowBtn").trigger("click");
        }
    });

    $("#verifyBtn").on("click", function (e) {
        e.preventDefault();
        hideOldPriceBoxes();
        clearInvoiceErrors();
        syncAllRowsFromDom();

        let hasError = false; // Flag to track if any error occurs
        let populatedRows = 0;

        if ($("#salesDate").val().trim() === "") {
            setInvoiceError("Please select date.", $("#salesDate"));
            hasError = true;
        } else if (finalData[0]["customer"].trim() === "") {
            setInvoiceError("Please select customer name.", $("#searchCustomerInput"));
            hasError = true;
        } else if (
            currentUrl.indexOf("creditnotes/create") === -1 &&
            !window.CREDIT_NOTE_EDIT_MODE &&
            $("#invoice_type").val().trim() === ""
        ) {
            // Check if invoice type is selected, but only if it's not a credit note creation page
            setInvoiceError("Please select invoice type.", $("#invoice_type"));
            hasError = true;
        } else if (
            currentUrl.indexOf("creditnotes/create") === -1 &&
            !window.CREDIT_NOTE_EDIT_MODE &&
            $("#invoice_type").val().trim() === "credit" &&
            !(parseInt(selectedCustomerCreditLimitDays, 10) > 0) &&
            !(parseInt(selectedCustomerDefaultCreditLimitDays, 10) > 0) &&
            ($("#creditDays").val().trim() === "" || parseInt($("#creditDays").val(), 10) <= 0)
        ) {
            setInvoiceError("Please enter credit days for credit invoice.", $("#creditDays"));
            hasError = true;
        } else {
            $.each(salesData, function (index, value) {
                const row = $(`#inputRow${value.id}`);
                const selectedUnit = String(row.find("#unitInput").val() || "").trim();

                const meaningfulUnit = value.unit && !["choose", "select"].includes(String(value.unit).trim().toLowerCase());
                const hasAnyValue = Boolean(String(value.product || value.item_name || value.unstocked || value.quantity || value.price || (meaningfulUnit ? value.unit : "") || "").trim());
                if (!hasAnyValue) return true;
                populatedRows++;

                // Read the actual dropdown value again so validation cannot
                // use stale salesData after a row is added or edited.
                if (selectedUnit !== "") {
                    value.unit = selectedUnit;
                }

                if (selectedUnit !== "" && selectedUnit !== "choose" && selectedUnit !== "select") {
                    row.find("#unitInput").removeClass("invoice-field-invalid");
                    row.find("#unitInput").next(".field-error-text").remove();
                }
                if (
                    value.product.trim() === "" &&
                    value.unstocked.trim() === ""
                ) {
                    setInvoiceError("Please select item or enter unstocked item.", row.find("#unstockedInput"));
                    hasError = true;
                    return false; // Exit the loop early since there's an error
                } else if (
                    value.quantity.trim() === "" ||
                    parseFloat(value.quantity) <= 0
                ) {
                    setInvoiceError("Please enter valid quantity.", row.find("#quantityInput"));
                    hasError = true;
                    return false; // Exit the loop early since there's an error
                } else if (
                    percentSystemEnabled &&
                    value.product.trim() !== "" &&
                    `${value.list_price || ""}`.trim() === ""
                ) {
                    setInvoiceError("Price List MRP/List Price was not found for this item.", row.find("#listPriceInput"));
                    hasError = true;
                    return false;
                } else if (value.price.trim() === "") {
                    setInvoiceError("Please enter valid price.", row.find("#priceInput"));
                    hasError = true;
                    return false; // Exit the loop early since there's an error
                } else if (value.unit.trim() === "" || value.unit.trim() === "choose") {
                    setInvoiceError("Please select unit.", row.find("#unitInput"));
                    hasError = true;
                    return false; // Exit the loop early since there's an error
                }
            });

            if (!populatedRows) {
                setInvoiceError("Add at least one complete invoice item.", $("#invoiceTableBody tr[id^='inputRow'] #unstockedInput").first());
                hasError = true;
            }

            // If there are no errors, set success message and enable submit button
            if (!hasError) {
                finalData[0]["note"] = $("#noteInput").val().trim();
                $("#salesArrInput").val(JSON.stringify(salesData));
                $("#finalArrInput").val(JSON.stringify(finalData));

                setInvoiceMessage("Success, now you can save invoice.", "success");
                $("#submitBtn").removeAttr("disabled");

                if (
                    currentUrl.indexOf("creditnotes/create") !== -1 ||
                    window.CREDIT_NOTE_EDIT_MODE ||
                    currentUrl.indexOf("itemsales/create") !== -1 ||
                    currentUrl.indexOf("/invoice/") !== -1
                ) {
                    $("#verifyBtn").hide();
                    $("#submitBtn").text("Save").show();
                }
            }
        }

        // If there are any errors, disable the submit button
        if (hasError) {
            $("#submitBtn").attr("disabled", "disabled");
            if (
                currentUrl.indexOf("creditnotes/create") !== -1 ||
                window.CREDIT_NOTE_EDIT_MODE ||
                currentUrl.indexOf("itemsales/create") !== -1 ||
                currentUrl.indexOf("/invoice/") !== -1
            ) {
                $("#submitBtn").hide();
                $("#verifyBtn").show();
            }
        }
    });
});
