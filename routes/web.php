<?php

use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\Daybookcontroller;
use App\Http\Controllers\BankController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CompanyLedger;
use App\Http\Controllers\CompanyLedgerBillEntryController;
use App\Http\Controllers\CompanyLedgerController;
use App\Http\Controllers\CustomAuthController;
use App\Http\Controllers\Itemscontroller;
use App\Http\Controllers\CustomerinfoController;
use App\Http\Controllers\CreditnotesInvoices_controller;
use App\Http\Controllers\ProfitController;
use App\Http\Controllers\Invoicecontroller;
use App\Http\Controllers\TotalSalesController;
use App\Http\Controllers\Creditnotes_controller;
use App\Http\Controllers\showperday_controller;
use App\Http\Controllers\Purchse_controller;
use App\Http\Controllers\Employee_controller;
use App\Http\Controllers\ViewwholeitembillController;
use App\Http\Controllers\AdminstockController;
use App\Http\Controllers\TrackitemstableController;
use App\Http\Controllers\TransferGoodsController;
use App\Http\Controllers\TrackcompanyledgerController;
use App\Http\Controllers\CashReceiptController;
use App\Http\Controllers\ChequeDepositController;
use App\Http\Controllers\DateConversionController;
use App\Http\Controllers\FiscalDisplaySettingsController;
use App\Http\Controllers\VatStockPermissionController;






















use App\Http\Controllers\BankDeposit_CounterCheckController;
use App\Http\Controllers\CustomerLedgerDetailsController;

use App\Http\Controllers\UserdashboardController;

use App\Http\Controllers\trackinvoiceController;

use App\Http\Controllers\CustomerLedgerHistroy;
use App\Http\Controllers\CustomerPdfGenerator;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemsalesController;
use App\Http\Controllers\openingbalanceController;
use App\Http\Controllers\PricelistController;
use App\Http\Controllers\ItemCategoryController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\ExpensesController;
use App\Http\Controllers\TrackCustomerLedgerPayment;
use App\Http\Controllers\TrackcustomerinfoController;



use App\Http\Controllers\UserController;
use App\Http\Controllers\trackCreditnotesController;
use App\Http\Controllers\ModernDashboardController;
use App\Http\Controllers\TemporaryInvoiceController;
use App\Http\Controllers\SmartToolsController;
use App\Http\Controllers\BankReconciliationController;
use App\Http\Controllers\VatCustomerController;
use App\Http\Controllers\VatSystemBillController;
use App\Http\Controllers\ExtraBalanceConfirmationController;
use App\Http\Controllers\CompanyBillController;
use App\Http\Controllers\VatStockController;
use App\Http\Controllers\VatReportController;
use App\Http\Controllers\VatSupplierController;



Route::get('/', function () {
    return view('login');
});


//onlyredirctuserpages

Route::get('/itemdash',[UserdashboardController::class,'itemdash'])->name('itemdash');
Route::get('/daybookdash',[UserdashboardController::class,'daybookdash'])->name('daybookdash');
Route::get('/companydash',[UserdashboardController::class,'companydash'])->name('companydash');
Route::get('/purchaseorderdash',[UserdashboardController::class,'purchaseorderdash'])->name('purchaseorderdash');
Route::get('/customerdash',[UserdashboardController::class,'customerdash'])->name('customerdash');
Route::get('/bankdash',[UserdashboardController::class,'bankdash'])->name('bankdash');
Route::get('/bank-reconciliation', [BankReconciliationController::class, 'index'])->name('bank-reconciliation.index');
Route::post('/bank-reconciliation/accounts', [BankReconciliationController::class, 'storeAccount'])->name('bank-reconciliation.accounts.store');
Route::post('/bank-reconciliation/import', [BankReconciliationController::class, 'import'])->name('bank-reconciliation.import');
Route::post('/bank-reconciliation/{transaction}/match', [BankReconciliationController::class, 'match'])->name('bank-reconciliation.match');
Route::post('/bank-reconciliation/{transaction}/unmatch', [BankReconciliationController::class, 'unmatch'])->name('bank-reconciliation.unmatch');
Route::post('/bank-reconciliation/adjustments', [BankReconciliationController::class, 'adjustment'])->name('bank-reconciliation.adjustments.store');
Route::get('/invoicedash',[UserdashboardController::class,'invoicedash'])->name('invoicedash');
Route::get('/cndash',[UserdashboardController::class,'cndash'])->name('cndash');

Route::get('/userdash',[UserdashboardController::class,'index'])->name('userdash');

Route::middleware('auth')->group(function () {
    Route::get('/navigation-settings', function () {
        $options = [
            'modern_dashboard' => 'MODERN DASHBOARD',
            'smart_tools' => 'SMART TOOLS',
            'credit_list' => 'CREDIT LIST OF ALL CUSTOMER',
            'check_stock' => 'CHECK STOCK',
            'old_price' => 'CHECK OLD PRICE',
            'price_list' => 'PRICE LIST',
            'sales_details_per_day' => 'SALES DETAILS PER DAY',
        ];
        $saved = json_decode((string) (auth()->user()->nav_visibility ?? ''), true);
        return view('navigation.settings', ['options' => $options, 'visibility' => is_array($saved) ? $saved : []]);
    })->name('navigation.settings');

    Route::post('/navigation-settings', function (Request $request) {
        $keys = ['modern_dashboard', 'smart_tools', 'credit_list', 'check_stock', 'old_price', 'price_list', 'sales_details_per_day'];
        $values = $request->input('nav', []);
        $visibility = [];
        foreach ($keys as $key) {
            $visibility[$key] = (bool) ($values[$key] ?? false);
        }
        $user = auth()->user();
        $user->nav_visibility = json_encode($visibility);
        $user->save();
        return redirect()->route('navigation.settings')->with('success', 'Navigation settings saved.');
    })->name('navigation.settings.save');
});
Route::get('/extra-balance-confirmation', [ExtraBalanceConfirmationController::class, 'create'])->name('extra-balance-confirmation.create');
Route::post('/extra-balance-confirmation', [ExtraBalanceConfirmationController::class, 'generate'])->name('extra-balance-confirmation.generate');
Route::post('/extra-balance-confirmation/firms', [ExtraBalanceConfirmationController::class, 'storeFirm'])->name('extra-balance-confirmation.firms.store');
Route::post('/extra-balance-confirmation/save', [ExtraBalanceConfirmationController::class, 'store'])->name('extra-balance-confirmation.store');
Route::get('/extra-balance-confirmation/{confirmation}/edit', [ExtraBalanceConfirmationController::class, 'edit'])->name('extra-balance-confirmation.edit');
Route::get('/extra-balance-confirmation/{confirmation}/pdf', [ExtraBalanceConfirmationController::class, 'download'])->name('extra-balance-confirmation.download');
Route::get('/extra-balance-confirmation/{confirmation}', [ExtraBalanceConfirmationController::class, 'show'])->name('extra-balance-confirmation.show');
Route::put('/extra-balance-confirmation/{confirmation}', [ExtraBalanceConfirmationController::class, 'update'])->name('extra-balance-confirmation.update');
Route::delete('/extra-balance-confirmation/{confirmation}', [ExtraBalanceConfirmationController::class, 'destroy'])->name('extra-balance-confirmation.destroy');
Route::get('/vat-system', function () {
    abort_unless(auth()->check(), 403);
    if (!session('vat_firm_id') || !session('vat_workspace_ready')) return redirect()->route('vat-system.firm.select', ['next' => 'workspace']);
    $firm = \App\Models\VatFirm::find(session('vat_firm_id'));
    $vatStocks = \App\Models\VatStock::where('firm_id', $firm->id)->get(['quantity', 'actual_cost_price', 'purchase_rate']);
    $hasActualCost = fn ($stock) => $stock->actual_cost_price !== null && (float) $stock->actual_cost_price > 0;
    $inventoryValue = $vatStocks->sum(fn ($stock) => $hasActualCost($stock) ? max(0, (float) $stock->quantity) * (float) $stock->actual_cost_price : 0);
    $combinedInventoryValue = $vatStocks->sum(fn ($stock) => max(0, (float) $stock->quantity) * (float) ($hasActualCost($stock) ? $stock->actual_cost_price : $stock->purchase_rate));
    $rateBasedInventoryValue = $vatStocks->sum(fn ($stock) => max(0, (float) $stock->quantity) * (float) $stock->purchase_rate);
    return view('vat-system.index', compact('firm', 'inventoryValue', 'combinedInventoryValue', 'rateBasedInventoryValue'));
})->name('vat-system.index');
Route::get('/vat-system/create', [VatSystemBillController::class, 'create'])->name('vat-system.create');
Route::get('/vat-system/select-firm', [VatSystemBillController::class, 'selectFirm'])->name('vat-system.firm.select');
Route::post('/vat-system/select-firm', [VatSystemBillController::class, 'setFirm'])->name('vat-system.firm.set');
Route::get('/vat-system/change-firm', [VatSystemBillController::class, 'switchFirm'])->name('vat-system.firm.switch');
  Route::get('/vat-system/items/suggestions', [VatSystemBillController::class, 'itemSuggestions'])->name('vat-system.items.suggestions');
  Route::post('/vat-system/bills', [VatSystemBillController::class, 'store'])->name('vat-system.bills.store');
  Route::get('/vat-system/bills', [VatSystemBillController::class, 'index'])->name('vat-system.bills.index');
  Route::get('/vat-system/bills/export/excel', [VatSystemBillController::class, 'exportExcel'])->name('vat-system.bills.export.excel');
  Route::get('/vat-system/bills/export/sales-summary', [VatSystemBillController::class, 'exportSalesSummaryExcel'])->name('vat-system.bills.export.sales-summary');
  Route::get('/vat-system/bills/export/pan-summary', [VatSystemBillController::class, 'exportPanSummaryExcel'])->name('vat-system.bills.export.pan-summary');
  Route::get('/vat-system/bills/{bill}/edit', [VatSystemBillController::class, 'edit'])->name('vat-system.bills.edit');
  Route::put('/vat-system/bills/{bill}', [VatSystemBillController::class, 'update'])->name('vat-system.bills.update');
  Route::delete('/vat-system/bills/{bill}', [VatSystemBillController::class, 'destroy'])->name('vat-system.bills.destroy');
  Route::get('/vat-system/bills/{bill}', [VatSystemBillController::class, 'show'])->name('vat-system.bills.show');
  Route::get('/vat-system/company-bills/export/excel', [CompanyBillController::class, 'exportExcel'])->name('vat-system.company-bills.export.excel');
  Route::get('/vat-system/company-bills/check-duplicate', [CompanyBillController::class, 'checkDuplicate'])->name('vat-system.company-bills.check-duplicate');
  Route::resource('/vat-system/company-bills', CompanyBillController::class)->names('vat-system.company-bills');
  Route::resource('/vat-system/suppliers', VatSupplierController::class)->except(['show'])->names('vat-system.suppliers');
  Route::get('/vat-system/stock/opening', [VatStockController::class, 'openingCreate'])->name('vat-system.stock.opening.create');
  Route::post('/vat-system/stock/opening', [VatStockController::class, 'openingStore'])->name('vat-system.stock.opening.store');
  Route::get('/vat-system/stock/opening/list', [VatStockController::class, 'openingIndex'])->name('vat-system.stock.opening.index');
  Route::get('/vat-system/stock/opening/{movement}/edit', [VatStockController::class, 'openingEdit'])->name('vat-system.stock.opening.edit');
  Route::put('/vat-system/stock/opening/{movement}', [VatStockController::class, 'openingUpdate'])->name('vat-system.stock.opening.update');
  Route::delete('/vat-system/stock/opening/{movement}', [VatStockController::class, 'openingDestroy'])->name('vat-system.stock.opening.destroy');
  Route::get('/vat-system/stock/audit', [VatStockController::class, 'audit'])->name('vat-system.stock.audit');
  Route::get('/vat-system/stock', [VatStockController::class, 'index'])->name('vat-system.stock.index');
  Route::post('/vat-system/stock/bulk-categories', [VatStockController::class, 'bulkAssignCategories'])->name('vat-system.stock.bulk-categories');
  Route::post('/vat-system/stock/bulk-cost-price', [VatStockController::class, 'bulkUpdateCostPrices'])->name('vat-system.stock.bulk-cost-price');
  Route::get('/vat-system/stock/{stock}/edit', [VatStockController::class, 'edit'])->name('vat-system.stock.edit');
  Route::put('/vat-system/stock/{stock}', [VatStockController::class, 'update'])->name('vat-system.stock.update');
  Route::delete('/vat-system/stock/{stock}', [VatStockController::class, 'destroy'])->name('vat-system.stock.destroy');
  Route::get('/vat-system/stock/export/pdf', [VatStockController::class, 'exportPdf'])->name('vat-system.stock.export.pdf');
  Route::get('/vat-system/stock/export/excel', [VatStockController::class, 'exportExcel'])->name('vat-system.stock.export.excel');
  Route::post('/vat-system/stock/{stock}/adjust', [VatStockController::class, 'adjust'])->name('vat-system.stock.adjust');
  Route::get('/vat-system/stock/{stock}/history', [VatStockController::class, 'history'])->name('vat-system.stock.history');
  Route::get('/vat-system/party-ledger', [VatReportController::class, 'customers'])->name('vat-system.party-ledger.customers');
  Route::get('/vat-system/party-ledger/print-all', [VatReportController::class, 'printAll'])->name('vat-system.party-ledger.print-all');
  Route::get('/vat-system/party-ledger/{customer}', [VatReportController::class, 'ledger'])->name('vat-system.party-ledger');
  Route::get('/vat-system/purchase-party-ledger', [VatReportController::class, 'purchaseCompanies'])->name('vat-system.purchase-party-ledger.companies');
  Route::get('/vat-system/purchase-party-ledger/print-all', [VatReportController::class, 'purchasePrintAll'])->name('vat-system.purchase-party-ledger.print-all');
  Route::get('/vat-system/purchase-party-ledger/{company}', [VatReportController::class, 'purchaseLedger'])->name('vat-system.purchase-party-ledger');
  Route::get('/vat-system/purchase-balance-confirmation/{company}', [VatReportController::class, 'purchaseConfirmation'])->name('vat-system.purchase-balance-confirmation');
  Route::get('/vat-system/purchase-balance-confirmation/{company}/pdf', [VatReportController::class, 'purchaseConfirmationPdf'])->name('vat-system.purchase-balance-confirmation.pdf');
  Route::get('/vat-system/balance-confirmation/{customer}', [VatReportController::class, 'confirmation'])->name('vat-system.balance-confirmation');
  Route::get('/vat-system/balance-confirmation/{customer}/pdf', [VatReportController::class, 'confirmationPdf'])->name('vat-system.balance-confirmation.pdf');
  Route::get('/vat-system/customer-reports/{customer}/print-both', [VatReportController::class, 'printCustomerBoth'])->name('vat-system.customer-reports.print-both');
Route::get('/vat-system/customers', [VatCustomerController::class, 'index'])->name('vat-system.customers.index');
Route::post('/vat-system/extra-customers', [VatSystemBillController::class, 'storeExtraCustomer'])->name('vat-system.extra-customers.store');
Route::put('/vat-system/extra-customers/{extraCustomer}', [VatSystemBillController::class, 'updateExtraCustomer'])->name('vat-system.extra-customers.update');
Route::get('/vat-system/customers/create', [VatCustomerController::class, 'create'])->name('vat-system.customers.create');
Route::post('/vat-system/customers', [VatCustomerController::class, 'store'])->name('vat-system.customers.store');
Route::get('/vat-system/customers/{customer}/edit', [VatCustomerController::class, 'edit'])->name('vat-system.customers.edit');
Route::put('/vat-system/customers/{customer}', [VatCustomerController::class, 'update'])->name('vat-system.customers.update');
Route::delete('/vat-system/customers/{customer}', [VatCustomerController::class, 'destroy'])->name('vat-system.customers.destroy');


Route::get('/convertdate',[DateConversionController::class,'convertdate'])->name('convertdate');

Route::get('/smart-tools',[SmartToolsController::class,'index'])->name('smarttools.index');
Route::get('/itemsales',[ItemsalesController::class,'index'])->name('itemsales.index');
Route::get('/itemsales/create',[ItemsalesController::class,'create'])->name('itemsales.create');
Route::get('/itemsales/old-price-search',[ItemsalesController::class,'oldPriceSearch'])->name('itemsales.old-price-search');
Route::get('/itemsales/{itemsales}/edit',[ItemsalesController::class,'edit'])->name('itemsales.edit');
Route::put('/itemsales/{itemsales}',[ItemsalesController::class,'update'])->name('itemsales.update');
Route::post('/itemsales',[ItemsalesController::class,'store'])->name('itemsales.store');

Route::post('/itemsales/pdf/convert',[ItemsalesController::class,'index'])->name('itemsales.downloadpdf');




// Route::get('/creditnotes/create', [Creditnotes_controller::class, 'showCreditNotesPage'])->name('showCreditNotesPage.check');


Route::get('/creditnotes',[Creditnotes_controller::class,'index'])->name('creditnotes.index');
Route::get('/creditnotes/create',[Creditnotes_controller::class,'create'])->name('creditnotes.create');
Route::get('/creditnotes/{creditnotes}/edit',[Creditnotes_controller::class,'edit'])->name('creditnotes.edit');
Route::put('/creditnotes/{creditnotes}',[Creditnotes_controller::class,'update'])->name('creditnotes.update');
Route::post('/creditnotes',[Creditnotes_controller::class,'store'])->name('creditnotes.store');



Route::get('/creditnotesbillnoonlyview',[Creditnotes_controller::class,'returnBillsDEtailsByInvoiceidforviewingcreditnotebillonlyview'])->name('creditnotescustomeronlyview.billno');
Route::delete('/creditnotesbillnoonlyview/{invoiceid}', [Creditnotes_controller::class, 'deletebillfromdatabaseforcreditnotes_foruser'])->name('customerCreditnotes.deletebillnoforuser');
// Route::get('/creditnotesbillnoonlyview',[Creditnotes_controller::class,'returnBillsDEtailsByInvoiceidforviewingcreditnotebill_foruser'])->name('creditnotescustomerforsearchcninvoice.billno');


Route::get('/creditnotesbillno',[Creditnotes_controller::class,'returnBillsDEtailsByInvoiceidforviewingcreditnotebill'])->name('creditnotescustomer.billno');
Route::delete('/creditnotesbillno', [Creditnotes_controller::class, 'deletebillfromdatabaseforcreditnotes'])->name('creditnotescustomers.deletebillno');
Route::put('/creditnotesbillno', [Creditnotes_controller::class, 'updateinvoiicetypeforcreditnotes'])->name('creditnotescustomers.updatebillinvoicetype');

//updatecredtnotes customername
Route::put('/creditnotesbillno/updatecusnameCN', [Creditnotes_controller::class, 'updatecustomernameCN'])->name('updatecustomernameCN');



Route::get('/creditnotesbillno/pdf/convert/',[Creditnotes_controller::class,'PDF_returnBillsDEtailsByInvoiceidforviewingcreditnotebill'])->name('creditnotesbillno.convert');


Route::get('/deletedcnbillno',[Creditnotes_controller::class,'returndeletedcnBillsDEtailsByInvoiceid'])->name('deletedcncustomer.deletebillno');


Route::get('/cninvoice',[CreditnotesInvoices_controller::class,'index'])->name('cninvoice.index');
Route::get('/cninvoice/{cninvoice}/edit',[CreditnotesInvoices_controller::class,'edit'])->name('cninvoice.edit');
Route::put('/cninvoice/{cninvoice}',[CreditnotesInvoices_controller::class,'update'])->name('cninvoice.update');

Route::get('/deletedCNinvoice',[CreditnotesInvoices_controller::class,'returndeletedcninvoice'])->name('deletedcn.invoice');



Route::get('/pricelists',[PricelistController::class,'index'])->name('pricelists.index');
Route::get('/pricelists/create',[PricelistController::class,'create'])->name('pricelists.create');
Route::post('/pricelists',[PricelistController::class,'store'])->name('pricelists.store');
Route::get('/pricelists/{pricelist}/edit',[PricelistController::class,'edit'])->name('pricelists.edit');
Route::put('/pricelists/{pricelists}',[PricelistController::class,'update'])->name('pricelists.update');
Route::delete('/pricelists/{customerinfo}',[PricelistController::class,'destroy'])->name('pricelists.destroy');
Route::get('/item-categories', [ItemCategoryController::class, 'index'])->name('item-categories.index');
Route::post('/item-categories', [ItemCategoryController::class, 'store'])->name('item-categories.store');
Route::put('/item-categories/{category}', [ItemCategoryController::class, 'update'])->name('item-categories.update');
Route::delete('/item-categories/{category}', [ItemCategoryController::class, 'destroy'])->name('item-categories.destroy');

Route::get('/expenses',[ExpensesController::class,'index'])->name('expenses.index');
Route::get('/expenses/create',[ExpensesController::class,'create'])->name('expenses.create');
Route::post('/expenses',[ExpensesController::class,'store'])->name('expenses.store');
Route::get('/expenses/{pricelist}/edit',[ExpensesController::class,'edit'])->name('expenses.edit');
Route::put('/expenses/{expenses}',[ExpensesController::class,'update'])->name('expenses.update');
Route::delete('/expenses/{customerinfo}',[ExpensesController::class,'destroy'])->name('expenses.destroy');

//searchbydate totalsum
Route::get('/expenses/search', [ExpensesController::class, 'search'])->name('expenses.search');

Route::get('/stocks',[StockController::class,'index'])->name('stocks.index');
// Route::get('/stocks',[StockController::class,'filterStocks'])->name('stocks.filterfirm');
Route::get('/stocks/filter', [StockController::class, 'filterStocks'])->name('stocks.filterfirm');

Route::put('/stocks/{id}', [StockController::class, 'update'])->name('stockpriceupdate');


//checkandrmeoveoutofstock
Route::post('/stocks',[StockController::class,'updateofs'])->name('stocks.updateofs');


//adminstockcontroller
Route::get('/adminstocks',[AdminstockController::class,'index'])->name('adminstocks.index');

Route::get('adminstocks/pdf/convert',[AdminstockController::class,'adminstockpdfgenerate'])->name('adminstock.convert');





// Route::get('/openingbalance/create',[openingbalanceController::class,'create'])->name('opeaning.create');
// Route::get('/openingbalance',[openingbalanceController::class,'store'])->name('opeaning.store');

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');





Route::get('/customerinfos',[CustomerinfoController::class,'index'])->name('customerinfos.index');
Route::get('/customerinfos/pdf',[CustomerinfoController::class,'exportPdf'])->name('customerinfos.pdf');
Route::get('/customerinfos/create',[CustomerinfoController::class,'create'])->name('customerinfos.create');
Route::post('/customerinfos/quick-store',[CustomerinfoController::class,'quickStore'])->name('customerinfos.quick-store');
Route::post('/customerinfos',[CustomerinfoController::class,'store'])->name('customerinfos.store');
Route::get('/customerinfos/{customerinfo}/edit',[CustomerinfoController::class,'edit'])->name('customerinfos.edit');
Route::put('/customerinfos/{customerinfo}',[CustomerinfoController::class,'update'])->name('customerinfos.update');
Route::delete('/customerinfos/{customerinfo}',[CustomerinfoController::class,'destroy'])->name('customerinfos.destroy');

Route::get('/transfergoods',[TransferGoodsController::class,'index'])->name('transfergoods.index');
Route::get('/transfergoods/create',[TransferGoodsController::class,'create'])->name('transfergoods.create');
Route::post('/transfergoods',[TransferGoodsController::class,'store'])->name('transfergoods.store');
Route::get('/transfergoods/{transfergoods}/edit',[TransferGoodsController::class,'edit'])->name('transfergoods.edit');
Route::put('/transfergoods/{transfergoods}',[TransferGoodsController::class,'update'])->name('transfergoods.update');
Route::delete('/transfergoods/{transfergoods}',[TransferGoodsController::class,'destroy'])->name('transfergoods.destroy');




//opeaningbalance

Route::get('/openingbalances',[openingbalanceController::class,'index'])->name('openingbalances.index');
Route::get('/openingbalances/create',[openingbalanceController::class,'create'])->name('openingbalances.create');
Route::post('/openingbalances',[openingbalanceController::class,'store'])->name('openingbalances.store');
Route::get('/openingbalances/{customerinfo}/edit',[openingbalanceController::class,'edit'])->name('openingbalances.edit');
Route::put('/openingbalances/{customerinfo}',[openingbalanceController::class,'update'])->name('openingbalances.update');
Route::delete('/openingbalances/{customerinfo}',[openingbalanceController::class,'destroy'])->name('openingbalances.destroy');




// //forhtmltopdf
Route::get('/pdf/view',[CustomerPdfGenerator::class,'pdfview'])->name('pdf.view');
Route::get('/pdf/convert',[CustomerPdfGenerator::class,'pdfgenerate'])->name('pdf.convert');


//chequedeposit
Route::get('/chequedeposit',[ChequeDepositController::class,'index'])->name('chequedeposit.index');
Route::get('/chequedeposit/create',[ChequeDepositController::class,'create'])->name('chequedeposit.create');
Route::post('/chequedeposit',[ChequeDepositController::class,'store'])->name('chequedeposit.store');
Route::get('/chequedeposit/{chequedeposit}/edit',[ChequeDepositController::class,'edit'])->name('chequedeposit.edit');
Route::put('/chequedeposit/{chequedeposit}',[ChequeDepositController::class,'update'])->name('chequedeposit.update');
Route::delete('/chequedeposit/{chequedeposit}',[ChequeDepositController::class,'destroy'])->name('chequedeposit.destroy');

//chequeReceipt
Route::get('/chequereceipt',[ChequeDepositController::class,'returnReceiptDeyailsbyReceiptNo'])->name('chequereceipt.search');
Route::get('chequereceipt/pdf/convert/',[ChequeDepositController::class,'returnReceiptDeyailsbyReceiptNoPDF'])->name('chequereceipt.convert');

//water

Route::get('/items',[Itemscontroller::class,'index'])->name('items.index');
Route::get('/items/create',[Itemscontroller::class,'create'])->name('items.create');
Route::post('/items',[Itemscontroller::class,'store'])->name('items.store');
Route::get('/items/{items}/edit',[Itemscontroller::class,'edit'])->name('items.edit');
Route::put('/items/{items}',[Itemscontroller::class,'update'])->name('items.update');
Route::delete('/items/{items}',[Itemscontroller::class,'destroy'])->name('items.destroy');

//itemviewwholebilllist
Route::get('/wholebilllist', [ViewwholeitembillController::class, 'returnWholebillitems'])->name('ViewWholeitemsBill.index');
Route::get('/wholebilllist/pdf/convert/',[ViewwholeitembillController::class,'PDF_returnWholebillitems'])->name('wholebilllist.convert');

// Route::get('/wholebilllist-page', [ViewWholeitemsBill::class, 'showwholebilllistpage'])->name('ViewWholeitemsBill.page');

Route::get('/companys',[CompanyController::class,'index'])->name('companys.index');
Route::get('/companys/pdf',[CompanyController::class,'exportPdf'])->name('companys.pdf');
Route::get('/companys/create',[CompanyController::class,'create'])->name('companys.create');
Route::post('/companys',[CompanyController::class,'store'])->name('companys.store');
Route::get('/companys/{companys}/edit',[CompanyController::class,'edit'])->name('companys.edit');
Route::put('/companys/{companys}',[CompanyController::class,'update'])->name('companys.update');
Route::delete('/companys/{companys}',[CompanyController::class,'destroy'])->name('companys.destroy');


    Route::get('/employees',[Employee_controller::class,'index'])->name('employees.index');
    Route::get('/employees/{employees}/edit',[Employee_controller::class,'edit'])->name('employees.edit');
    Route::put('/employees/{employees}',[Employee_controller::class,'update'])->name('employees.update');
    Route::delete('/employees/{employees}',[Employee_controller::class,'destroy'])->name('employees.destroy');
    Route::post('/employees/{employees}/toggle-lock',[Employee_controller::class,'toggleLock'])->name('employees.toggle-lock');
    Route::post('/employees/toggle-all-locks',[Employee_controller::class,'toggleAllLocks'])->name('employees.toggle-all-locks');


Route::get('/purorder',[Purchse_controller::class,'index'])->name('purorder.index');
Route::get('/purorder/create',[Purchse_controller::class,'create'])->name('purorder.create');
Route::post('/purorder',[Purchse_controller::class,'store'])->name('purorder.store');
Route::get('/purorder/{purorder}/edit',[Purchse_controller::class,'edit'])->name('purorder.edit');
Route::put('/purorder/{purorder}',[Purchse_controller::class,'update'])->name('purorder.update');
Route::delete('/purorder/{purorder}',[Purchse_controller::class,'destroy'])->name('purorder.destroy');

Route::get('/daybooks',[Daybookcontroller::class,'index'])->name('daybooks.index');
Route::get('/daybooks/create',[Daybookcontroller::class,'create'])->name('daybooks.create');
Route::post('/daybooks',[Daybookcontroller::class,'store'])->name('daybooks.store');
Route::get('/daybooks/{daybooks}/edit',[Daybookcontroller::class,'edit'])->name('daybooks.edit');
Route::put('/daybooks/{daybooks}',[Daybookcontroller::class,'update'])->name('daybooks.update');
Route::delete('/daybooks/{daybooks}',[Daybookcontroller::class,'destroy'])->name('daybooks.destroy');

Route::get('/banks',[BankController::class,'index'])->name('banks.index');
Route::get('/banks/create',[BankController::class,'create'])->name('banks.create');
Route::post('/banks',[BankController::class,'store'])->name('banks.store');
Route::get('/banks/pdf/convert/',[BankController::class,'show_intopdfbankdetails'])->name('banks.convert');



Route::get('/cpayments',[CustomerLedgerDetailsController::class,'index'])->name('cpayments.index');
Route::get('/cpayments/create',[CustomerLedgerDetailsController::class,'create'])->name('cpayments.create');
Route::post('/cpayments',[CustomerLedgerDetailsController::class,'store'])->name('cpayments.store');
Route::get('/cpayments/{cpayments}/edit',[CustomerLedgerDetailsController::class,'edit'])->name('cpayments.edit');
Route::put('/cpayments/{cpayments}',[CustomerLedgerDetailsController::class,'update'])->name('cpayments.update');
Route::delete('/cpayments/{cpayments}',[CustomerLedgerDetailsController::class,'destroy'])->name('cpayments.destroy');
Route::post('/cpayments/{cpayments}/mark-cheque-exchanged',[CustomerLedgerDetailsController::class,'markChequeExchanged'])->name('cpayments.mark-cheque-exchanged');




//Route::get('/clhs',[CustomerLedgerHistroy::class,'index'])->name('clhs.index');
Route::get('/clhs/item-search',[CustomerLedgerHistroy::class,'searchCustomerItems'])->name('clhs.item-search');
Route::get('/clhs',[CustomerLedgerHistroy::class,'returnchoosendatehistroy'])->name('clhs.returnchoosendatehistroy');
Route::get('/customer-ledger-dispute',[CustomerLedgerHistroy::class,'customerLedgerDispute'])->name('customer.ledger.dispute');
Route::get('/customer-ledger-dispute/pdf',[CustomerLedgerHistroy::class,'customerLedgerDisputePdf'])->name('customer.ledger.dispute.pdf');
Route::get('/customer-ledger-dispute/missing-invoices/pdf',[CustomerLedgerHistroy::class,'customerLedgerDisputeMissingInvoicesPdf'])->name('customer.ledger.dispute.missing-invoices.pdf');
Route::get('/allcashandcredit',[CustomerLedgerHistroy::class,'returnchoosendatehistroycashandcredit'])->name('returnchoosendatehistroycashandcredit');
Route::get('/all-customer-credit-list', function () {
    if (!auth()->check()) {
        return redirect('/login');
    }

    if (!auth()->user()->isAdmin() && !session('customer_credit_list_access')) {
        return view('Auth.customer-credit-list-password');
    }

    $breadcrumb = [
        'subtitle' => 'View',
        'title' => 'Credit List Of All Customer',
        'link' => 'Credit List Of All Customer',
    ];

    return view('customerledgerhistory.all_customer_credit_list', compact('breadcrumb'));
})->name('customer.creditlist.all');

Route::post('/all-customer-credit-list/unlock', function (Request $request) {
    if (!auth()->check()) {
        return redirect('/login');
    }

    if (auth()->user()->isAdmin()) {
        return redirect()->route('customer.creditlist.all');
    }

    $request->validate([
        'password' => ['required', 'string'],
    ]);

    if (!hash_equals('9988', (string) $request->input('password'))) {
        return back()->withErrors(['password' => 'Incorrect password.'])->withInput();
    }

    $request->session()->put('customer_credit_list_access', true);

    return redirect()->route('customer.creditlist.all');
})->name('customer.creditlist.unlock');

Route::get('clhs/pdf/convert/',[CustomerLedgerHistroy::class,'PdfGenerateCustomerDetails'])->name('clhspdf.convert');
Route::get('allcashandcredit/pdf/convert/',[CustomerLedgerHistroy::class,'pdfreturnchoosendatehistroycashandcredit'])->name('pdfreturnchoosendatehistroycashandcredit.convert');
Route::get('allcashandcredit/invoices/pdf/convert/',[CustomerLedgerHistroy::class,'printAllCustomerInvoices'])->name('print.all.customer.invoices');
Route::get('customer/creditnotes/pdf/convert/',[CustomerLedgerHistroy::class,'printAllCustomerCreditNotes'])->name('print.all.customer.creditnotes');
Route::get('customer/{customerid}/cashreceipts/pdf/convert',[CustomerLedgerHistroy::class,'printAllCashReceipts'])->name('customer.printallcashreceipts');

Route::get('/oldpricecheck',[CustomerLedgerHistroy::class,'oldpricecheck'])->name('oldpricecheck');



//cashReceipt
Route::get('/cashreceipt',[CashReceiptController::class,'returnReceiptDeyailsbyReceiptNo'])->name('cashreceipt.search');
Route::get('cashreceipt/pdf/convert/',[CashReceiptController::class,'returnReceiptDeyailsbyReceiptNoPDF'])->name('cashreceipt.convert');





//companyledgerdetails withpdfconverter
Route::get('/companyledgerdetails',[CompanyLedgerBillEntryController::class,'returnchoosendatehistroy'])->name('companyledgerdetails.returnchoosendatehistroy');
Route::get('companyledgerdetails/pdf/convert/',[CompanyLedgerBillEntryController::class,'PdfGenerateCustomerDetails'])->name('companyledgerdetails.convert');


Route::get('/deletedbillno',[CustomerLedgerHistroy::class,'returndeletedBillsDEtailsByInvoiceid'])->name('deletedcustomer.deletebillno');
Route::get('/deletedbillno/pdf/convert/',[CustomerLedgerHistroy::class,'showDeletedInvoicePDF'])->name('deletedinvoice.convert');
Route::get('/deletedinvoice',[CustomerLedgerHistroy::class,'returndeletedinvoice'])->name('deleted.invoice');

// Invoice search is available to every signed-in user; it is not admin-only.
Route::get('/billno',[CustomerLedgerHistroy::class,'returnBillsDEtailsByInvoiceid'])
    ->middleware('auth')
    ->name('customer.billno');
Route::post('/admin/fiscal-display-mode', [FiscalDisplaySettingsController::class, 'update'])
    ->middleware('auth')
    ->name('admin.fiscal-display-mode');
Route::post('/admin/vat-stock-edit-delete', [VatStockPermissionController::class, 'update'])
    ->middleware('auth')
    ->name('admin.vat-stock-edit-delete');
Route::get('/api/invoice-data',[ModernDashboardController::class,'getInvoiceData'])
    ->middleware('auth')
    ->name('api.invoice.data');
Route::get('/api/payment-data',[ModernDashboardController::class,'getPaymentData'])->name('api.payment.data');
Route::get('/api/credit-note-data',[ModernDashboardController::class,'getCreditNoteData'])->name('api.creditnote.data');
Route::get('/api/customer-missing-invoices',[CustomerLedgerHistroy::class,'checkMissingCustomerInvoices'])->name('api.customer.missing-invoices');
Route::get('/api/deleted-invoice-data',[ModernDashboardController::class,'getDeletedInvoiceData'])->name('api.deletedinvoice.data');
Route::get('/invoice/print-all-today',[ModernDashboardController::class,'printAllTodayInvoices'])->name('invoice.print.all.today');
Route::get('/payment/print-all-today',[ModernDashboardController::class,'printAllTodayPayments'])->name('payment.print.all.today');
Route::get('/checktoday',[ModernDashboardController::class,'checkToday'])->name('checktoday.index');
Route::delete('/billno', [CustomerLedgerHistroy::class, 'deletebillfromdatabase'])->name('customer.deletebillno');

Route::put('/billno', [CustomerLedgerHistroy::class, 'updateinvoiicetype'])->name('customer.updatebillinvoicetype');
Route::put('/billno/updatecusname', [CustomerLedgerHistroy::class, 'updatecustomername'])->name('updatecustomername');

Route::get('/onlyviewbill',[CustomerLedgerHistroy::class,'onlyviewbillafterbill'])->name('onlyviewbillafterbill');
Route::delete('/onlyviewbill/{invoiceid}', [CustomerLedgerHistroy::class, 'deletebillfromdatabasefor_user'])->name('customer.deletebillnoforuser');
Route::post('/invoice/{invoiceid}/send-sms', [CustomerLedgerHistroy::class, 'sendInvoiceSms'])->name('invoice.send-sms');
Route::get('/billno/pdf/convert/',[CustomerLedgerHistroy::class,'showPDF_InvoiveBillByBillno'])->name('invoicebillno.convert');

//trackinvoice
Route::get('/trackinvoice',[trackinvoiceController::class,'index'])->name('trackinvoice.index');
Route::get('/trackcreditnotes',[trackCreditnotesController::class,'index'])->name('trackcreditnotes.index');

Route::get('/trackcustomerledger',[TrackCustomerLedgerPayment::class,'index'])->name('trackcustomerledger.index');


//trackitemstable
Route::get('/trackitemstable',[TrackitemstableController::class,'index'])->name('trackitemstable.index');

Route::get('/trackcompanyledger',[TrackcompanyledgerController::class,'index'])->name('Trackcompanyledger.index');
Route::get('/trackcustomerinfo',[TrackcustomerinfoController::class,'index'])->name('Trackcustomerinfo.index');



Route::get('/cbills',[CustomerLedgerHistroy::class,'returncusbills'])->name('cbills.returncusbills');





Route::get('/companyLedgerspay',[CompanyLedgerController::class,'index'])->name('companyLedgerspay.index');
Route::get('/companyLedgerspay/create',[CompanyLedgerController::class,'create'])->name('companyLedgerspay.create');
Route::post('/companyLedgerspay',[CompanyLedgerController::class,'store'])->name('companyLedgerspay.store');
Route::get('/companyLedgerspay/{companyLedgerspay}/edit',[CompanyLedgerController::class,'edit'])->name('companyLedgerspay.edit');
Route::put('/companyLedgerspay/{companyLedgerspay}',[CompanyLedgerController::class,'update'])->name('companyLedgerspay.update');
Route::delete('/companyLedgerspay/{companyLedgerspay}',[CompanyLedgerController::class,'destroy'])->name('companyLedgerspay.destroy');




Route::get('/companybillentry',[CompanyLedgerBillEntryController::class,'index'])->name('companybillentry.index');
Route::get('/companybillentry/create',[CompanyLedgerBillEntryController::class,'create'])->name('companybillentry.create');
Route::post('/companybillentry',[CompanyLedgerBillEntryController::class,'store'])->name('companybillentry.store');
Route::get('/companybillentry/{companybillentry}/edit',[CompanyLedgerBillEntryController::class,'edit'])->name('companybillentry.edit');
Route::put('/companybillentry/{companybillentry}',[CompanyLedgerBillEntryController::class,'update'])->name('companybillentry.update');
Route::delete('/companybillentry/{companybillentry}',[CompanyLedgerBillEntryController::class,'destroy'])->name('companybillentry.destroy');


// Route::get('/profit', 'ProfitController@index')->name('profit.index');

Route::get('profit', [ProfitController::class, 'index'])->name('profit');

Route::get('/invoice',[Invoicecontroller::class,'index'])->name('invoice.index');
Route::get('/invoice/{invoice}/edit',[Invoicecontroller::class,'edit'])->name('invoice.edit');
Route::put('/invoice/{invoice}',[Invoicecontroller::class,'update'])->name('invoice.update');

 
Route::get('/totalsales', [TotalSalesController::class, 'index'])->name('totalsales.index');


Route::get('/allsalesdetails', [CustomerLedgerDetailsController::class, 'showdetails'])->name('allsalesdetails.showdetails');
Route::get('/accl', [CustomerLedgerDetailsController::class, 'showallcuscreditdetails'])->name('allsalesdetails.showallcuscreditdetails');
Route::get('/accl/pdf/convert', [CustomerLedgerDetailsController::class, 'showallcuscreditdetails'])->name('accl.convert');
Route::get('/allsalesdetails/pdf/convert', [CustomerLedgerDetailsController::class, 'showdetails'])->name('allsalesdetails.convert');



//counterandbankcheckcash
Route::get('/CheckBankDeposit/show', [BankDeposit_CounterCheckController::class, 'showBankdeposit_UpdateForm'])->name('CheckBankDeposit.index');
Route::put('/CheckBankDeposit/update', [BankDeposit_CounterCheckController::class, 'BankDeposit_UpdateForm'])->name('CheckBankDeposit.update');

Route::get('/CheckCounterDeposit/show', [BankDeposit_CounterCheckController::class, 'showCounterdeposit_UpdateForm'])->name('CheckCounterDeposit.index');
Route::put('/CheckCounterDeposit/update', [BankDeposit_CounterCheckController::class, 'CounterDeposit_UpdateForm'])->name('CheckCounterDeposit.update');




Route::get('/showsalesperday', [showperday_controller::class, 'showonlysalesperday'])->name('showonlysalesperday.pp');
Route::get('/onetable_showsalesperda', [showperday_controller::class, 'showonlysalesperdayinone_table'])->name('showonlysalesperdayinone_table.pp');
Route::get('/sales-details-per-day', function (Request $request) {
    if (!auth()->check()) {
        return redirect('/login');
    }

    if (!auth()->user()->isAdmin() && !session('sales_details_per_day_access')) {
        return view('Auth.customer-credit-list-password', [
            'unlockRoute' => route('sales.details.perday.unlock'),
            'pageTitle' => 'Sales Details Protected',
            'pageDescription' => 'Enter the password to view sales details per day.',
        ]);
    }

    return app(showperday_controller::class)->salesDetailsPerDay($request);
})->name('sales.details.perday');

Route::post('/sales-details-per-day/unlock', function (Request $request) {
    if (!auth()->check()) {
        return redirect('/login');
    }

    if (auth()->user()->isAdmin()) {
        return redirect()->route('sales.details.perday');
    }

    $request->validate(['password' => ['required', 'string']]);

    if (!hash_equals('9988', (string) $request->input('password'))) {
        return back()->withErrors(['password' => 'Incorrect password.'])->withInput();
    }

    $request->session()->put('sales_details_per_day_access', true);

    return redirect()->route('sales.details.perday');
})->name('sales.details.perday.unlock');





//  Route::get('/dashboard', [CustomAuthController::class, 'dashboard']); 
 Route::get('/login', [CustomAuthController::class, 'forlogin'])->name('login');
 Route::post('postlogin', [CustomAuthController::class, 'login'])->name('postlogin'); 
 Route::get('/forgot-password', [CustomAuthController::class, 'forgotPassword'])->name('password.request');
 Route::post('/forgot-password', [CustomAuthController::class, 'sendPasswordResetOtp'])->name('password.otp.send');
 Route::get('/reset-password-otp', [CustomAuthController::class, 'passwordOtpForm'])->name('password.otp.form');
 Route::post('/reset-password-otp', [CustomAuthController::class, 'resetPasswordWithOtp'])->name('password.otp.reset');
 Route::get('signup', [CustomAuthController::class, 'signup'])->name('register-user');

//  Route::get('changepass', [CustomAuthController::class, 'changepass'])->name('user.password');
 Route::get('/change-password', [CustomAuthController::class, 'changePassword'])->name('change-password');
 Route::post('/change-password', [CustomAuthController::class, 'updatePassword'])->name('update-password');
 
 
 
 Route::post('postsignup', [CustomAuthController::class, 'signupsave'])->name('postsignup'); 
 Route::get('signout', [CustomAuthController::class, 'signOut'])->name('signout');

 Route::get('/modern-dashboard', [ModernDashboardController::class, 'index'])->name('modern.dashboard');

 Route::get('temporaryinvoice/{temporaryinvoice}/print', [TemporaryInvoiceController::class, 'printInvoice'])
    ->name('temporaryinvoice.print');
 Route::get('temporaryinvoice-live-search', [TemporaryInvoiceController::class, 'liveSearch'])
    ->name('temporaryinvoice.live-search');
 Route::get('temporaryinvoice-fixed-item-sets', [TemporaryInvoiceController::class, 'fixedItemSets'])
    ->name('temporaryinvoice.fixed-item-sets.index');
 Route::get('temporaryinvoice-price-list-suggestions', [TemporaryInvoiceController::class, 'priceListSuggestions'])
    ->name('temporaryinvoice.price-list-suggestions');
 Route::post('temporaryinvoice-fixed-item-sets', [TemporaryInvoiceController::class, 'storeFixedItemSet'])
    ->name('temporaryinvoice.fixed-item-sets.store');
 Route::put('temporaryinvoice-fixed-item-sets/{fixedItemSet}', [TemporaryInvoiceController::class, 'updateFixedItemSet'])
    ->name('temporaryinvoice.fixed-item-sets.update');
 Route::delete('temporaryinvoice-fixed-item-sets/{fixedItemSet}', [TemporaryInvoiceController::class, 'destroyFixedItemSet'])
    ->name('temporaryinvoice.fixed-item-sets.destroy');

 Route::resource('temporaryinvoice', TemporaryInvoiceController::class)->only([
    'index',
    'create',
    'store',
    'show',
    'destroy',
 ]);
