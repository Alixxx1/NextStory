<?php

use Illuminate\Support\Facades\Route;

// استدعاء الكنترولرات الفعلية
use App\Http\Controllers\POS\PosSalesController;
use App\Http\Controllers\POS\DeliveryRunController;
use App\Http\Controllers\Inventory\InventoryItemController;
use App\Http\Controllers\Inventory\InventorySubController;
use App\Http\Controllers\Customers\CustomerController;
use App\Http\Controllers\Customers\IndexController;
use App\Http\Controllers\Customers\ShowController;
use App\Http\Controllers\Orders\OrderArchiveController;
use App\Http\Controllers\Returns\SalesReturnController;
use App\Http\Controllers\Purchases\PurchaseController;
use App\Http\Controllers\Suppliers\SupplierController;
use App\Http\Controllers\Expenses\ExpenseController;
use App\Http\Controllers\Reports\WorkReportController;
use App\Http\Controllers\Employees\EmployeeController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\SecurityAlertController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SystemUpdateController;
use App\Support\SystemSettings;

/*
|--------------------------------------------------------------------------
| Web Routes - NextStore SaaS
|--------------------------------------------------------------------------
*/

// ================= المتجر الإلكتروني: <slug>.STORE_DOMAIN (سيرفر المالك بس، ومقفول "قريباً" لحد ما يتفتح) =================
Route::domain('{shop}.' . config('license.store_domain'))->middleware('webshop')->name('store.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Store\ShopController::class, 'home'])->name('home');
    Route::get('/products', [\App\Http\Controllers\Store\ShopController::class, 'list'])->name('list');
    Route::get('/home-more', [\App\Http\Controllers\Store\ShopController::class, 'homeMore'])->middleware('throttle:60,1');
    Route::get('/suggest', [\App\Http\Controllers\Store\ShopController::class, 'suggest'])->middleware('throttle:120,1');
    Route::get('/offers', [\App\Http\Controllers\Store\ShopController::class, 'list'])->name('offers');
    Route::get('/c/{category}', [\App\Http\Controllers\Store\ShopController::class, 'list'])->name('category');
    Route::get('/p/{id}', [\App\Http\Controllers\Store\ShopController::class, 'item'])->whereNumber('id')->name('item');
    Route::get('/cart', [\App\Http\Controllers\Store\ShopController::class, 'cart'])->name('cart');
    Route::get('/cart/prices', [\App\Http\Controllers\Store\ShopController::class, 'prices'])->middleware('throttle:60,1');
    Route::post('/checkout', [\App\Http\Controllers\Store\ShopController::class, 'checkout'])->middleware('throttle:6,1');
    Route::get('/o/{code}', [\App\Http\Controllers\Store\ShopController::class, 'order'])->where('code', '[a-z0-9]{10}')->middleware('throttle:60,1')->name('order');
    Route::post('/o/{code}/add', [\App\Http\Controllers\Store\ShopController::class, 'add'])->where('code', '[a-z0-9]{10}')->middleware('throttle:10,1');
    Route::get('/orders', [\App\Http\Controllers\Store\ShopController::class, 'orders'])->name('orders');
    Route::post('/orders/lookup', [\App\Http\Controllers\Store\ShopController::class, 'ordersLookup'])->middleware('throttle:30,1');
    Route::get('/support', [\App\Http\Controllers\Store\ShopController::class, 'support'])->name('support');
    Route::post('/support', [\App\Http\Controllers\Store\ShopController::class, 'supportSend'])->middleware('throttle:6,1');
    Route::get('/storage/{path}', [\App\Http\Controllers\StorageFileController::class, 'show'])->where('path', 'web/.*');
    Route::get('/search-index', [\App\Http\Controllers\Store\ShopController::class, 'searchIndex'])->middleware('throttle:30,1');
    Route::get('/robots.txt', [\App\Http\Controllers\Store\ShopController::class, 'robots']);
    Route::get('/sitemap.xml', [\App\Http\Controllers\Store\ShopController::class, 'sitemap'])->middleware('throttle:20,1');
    Route::get('/manifest.webmanifest', [\App\Http\Controllers\Store\ShopController::class, 'manifest']);
    Route::any('/{any}', [\App\Http\Controllers\Store\ShopController::class, 'notFound'])->where('any', '.*'); // أي صفحة تانية من البرنامج ما تفتحش من دومين المتجر
});

// ================= 0. بوابة تسجيل الدخول الإجبارية والصفحة الرئيسية =================
Route::get('/login', [AdminAuthController::class, 'loginView'])->name('login');
Route::post('/api/auth/login', [AdminAuthController::class, 'loginSubmit'])->name('api.auth.login')->middleware('throttle:20,1');
Route::post('/api/auth/logout', [AdminAuthController::class, 'logout'])->name('api.auth.logout');
Route::get('/logout', [AdminAuthController::class, 'logout'])->name('logout');
Route::post('/api/auth/authorize-manager', [AdminAuthController::class, 'authorizeManagerAction'])->middleware('throttle:10,1');
Route::post('/api/auth/close-shift', [AdminAuthController::class, 'closeShiftAndSwitch'])->middleware('throttle:10,1');

// النسخ الاحتياطي والتصفير: تتحقق بنفسها من صلاحية المدير وترجع 401/403
Route::get('/admin/backup/download', [AdminAuthController::class, 'downloadEncryptedBackup'])->name('admin.backup.download');
Route::post('/admin/backup/restore', [AdminAuthController::class, 'restoreEncryptedBackup'])->middleware('throttle:3,1')->name('admin.backup.restore');
Route::post('/admin/system/factory-reset', [AdminAuthController::class, 'factoryZeroReset'])->middleware('throttle:3,1')->name('admin.system.reset');

// "/": على سيرفر المالك الموقع العام، وعلى جهاز الكاشير الدخول/الأرشيف
Route::get('/', [\App\Http\Controllers\SiteController::class, 'home'])->name('home');
Route::get('/download/{version?}', [\App\Http\Controllers\SiteController::class, 'download'])->middleware(['hq', 'throttle:30,1'])->where('version', '[0-9A-Za-z.\-]+');

// اللوجو والصور المرفوعة (من غير junction، عشان التحديث ما يمسحهاش)
Route::get('/storage/{path}', [\App\Http\Controllers\StorageFileController::class, 'show'])->where('path', '.*');

// كل الصفحات والـ APIs التالية تتطلب تسجيل الدخول
Route::middleware('pos.auth')->group(function () {


// ================= 1. قسم الكاشير والمبيعات (POS) =================
Route::prefix('pos')->group(function () {
    Route::get('/archive', [PosSalesController::class, 'archive'])->name('pos.archive');

    Route::get('/sales', [PosSalesController::class, 'index'])->name('pos.sales');
    Route::get('/returns/partial', [SalesReturnController::class, 'partialView'])->name('pos.returns.partial');
});

Route::prefix('api/pos')->group(function () {
    Route::get('/bootstrap', [PosSalesController::class, 'bootstrapData']);
    Route::post('/zones/save', [PosSalesController::class, 'saveZone']);
    Route::post('/customers/save', [PosSalesController::class, 'saveCustomer']);
    Route::get('/suspended', [\App\Http\Controllers\POS\SuspendedInvoiceController::class, 'index']);
    Route::post('/suspended', [\App\Http\Controllers\POS\SuspendedInvoiceController::class, 'store']);
    Route::delete('/suspended/{clientId}', [\App\Http\Controllers\POS\SuspendedInvoiceController::class, 'destroy']);
    Route::post('/invoices/store', [PosSalesController::class, 'storeInvoice'])->middleware('pos.auth:pos.sales');
    Route::get('/invoices/next-number', [PosSalesController::class, 'nextNumber']);
    Route::post('/coupons/check', [\App\Http\Controllers\CouponsController::class, 'check'])->middleware('pos.auth:pos.sales');
    Route::get('/changes', [PosSalesController::class, 'changes']);
    Route::get('/customer-prices', [\App\Http\Controllers\POS\CustomerPriceController::class, 'index'])->middleware('pos.auth:pos.sales');
    Route::post('/customer-prices', [\App\Http\Controllers\POS\CustomerPriceController::class, 'save'])->middleware(['pos.auth:pos.sales', 'throttle:60,1']);
    Route::get('/customer-prices/below-cost', [\App\Http\Controllers\POS\CustomerPriceController::class, 'belowCost'])->middleware('pos.auth:pos.sales|purchases.manage|inventory.items');
    Route::get('/customer-prices/is-loss', [\App\Http\Controllers\POS\CustomerPriceController::class, 'isLoss'])->middleware('pos.auth:pos.sales');
    Route::post('/drafts/check', [PosSalesController::class, 'draftsCheck']);
    Route::post('/drafts/discard', [PosSalesController::class, 'draftDiscard']);
    Route::get('/live', [\App\Http\Controllers\LiveController::class, 'stamp']);
    Route::post('/client-error', [\App\Http\Controllers\Admin\SecurityAlertController::class, 'clientError'])->middleware('throttle:20,1');
    Route::post('/feedback', [\App\Http\Controllers\Admin\SecurityAlertController::class, 'feedback'])->middleware(['pos.auth', 'throttle:5,10']);
    Route::post('/drawer/open', [\App\Http\Controllers\Admin\SecurityAlertController::class, 'drawerOpen'])->middleware(['pos.auth', 'throttle:30,1']);
    Route::post('/print-jobs/claim', [\App\Http\Controllers\POS\RemotePrintController::class, 'claim'])->middleware('pos.auth');
    Route::post('/print-jobs/{id}/done', [\App\Http\Controllers\POS\RemotePrintController::class, 'done'])->middleware('pos.auth');
    Route::get('/handovers', [\App\Http\Controllers\POS\CashHandoverController::class, 'index'])->middleware('pos.auth:pos.sales');
    Route::post('/handovers', [\App\Http\Controllers\POS\CashHandoverController::class, 'store'])->middleware('pos.auth:pos.sales');
    Route::put('/handovers/{id}', [\App\Http\Controllers\POS\CashHandoverController::class, 'update'])->middleware('pos.auth:pos.sales');
    Route::delete('/handovers/{id}', [\App\Http\Controllers\POS\CashHandoverController::class, 'destroy'])->middleware('pos.auth:pos.sales');
    Route::get('/riders', [DeliveryRunController::class, 'riders']);
    Route::post('/riders/save', [DeliveryRunController::class, 'saveRider'])->middleware('pos.auth:delivery.riders');
    Route::get('/dispatch/order', [DeliveryRunController::class, 'order'])->middleware('pos.auth:pos.sales');
    Route::get('/dispatch/pending', [DeliveryRunController::class, 'pending'])->middleware('pos.auth:pos.sales');
    Route::get('/dispatch/runs', [DeliveryRunController::class, 'runs'])->middleware('pos.auth:delivery.riders');
    Route::post('/dispatch', [DeliveryRunController::class, 'store'])->middleware(['pos.auth:pos.sales', 'throttle:20,1']);
});

// ================= 2. قسم المخازن والتصنيع والجرد (Inventory) =================
Route::prefix('inventory')->group(function () {
    Route::get('/items', [InventoryItemController::class, 'index'])->name('inventory.items')->middleware('pos.auth:inventory.items|purchases.manage');
    Route::get('/api/pos-items', [InventoryItemController::class, 'posItemsApi']);
    Route::get('/items/{id}/movements', [InventoryItemController::class, 'movements'])->middleware('pos.auth:inventory.items|inventory.movement');

    Route::get('/categories', [InventorySubController::class, 'categoriesView'])->name('inventory.categories')->middleware('pos.auth:inventory.categories');
    Route::get('/categories/assign', [InventorySubController::class, 'categoriesAssignView'])->name('inventory.categories.assign')->middleware('pos.auth:inventory.categories');
    Route::get('/units', [InventorySubController::class, 'unitsView'])->name('inventory.units')->middleware('pos.auth:inventory.categories');
    Route::get('/movement', [InventorySubController::class, 'movementView'])->name('inventory.movement')->middleware('pos.auth:inventory.movement');
    Route::get('/stocktaking', [InventorySubController::class, 'stocktakingView'])->name('inventory.stocktaking')->middleware('pos.auth:inventory.stocktaking');

    Route::get('/manufacturing', [InventorySubController::class, 'manufacturingView'])->name('inventory.manufacturing')->middleware('pos.auth:inventory.manufacturing');
    Route::get('/manufacturing-log', [InventorySubController::class, 'manufacturingLogView'])->name('inventory.manufacturing.log')->middleware('pos.auth:inventory.manufacturing');

    Route::get('/adjustments', [InventorySubController::class, 'adjustmentsView'])->name('inventory.adjustments')->middleware('pos.auth:inventory.adjustments');
    Route::get('/adjustments-log', [InventorySubController::class, 'adjustmentsLogView'])->name('inventory.adjustments.log')->middleware('pos.auth:inventory.adjustments');
    Route::get('/adjustments-movement', [InventorySubController::class, 'adjustmentsMovementView'])->name('inventory.adjustments.movement')->middleware('pos.auth:inventory.adjustments');

    Route::get('/orders', [InventorySubController::class, 'ordersView'])->name('inventory.orders')->middleware('pos.auth:inventory.orders');
    Route::get('/orders-log', [InventorySubController::class, 'ordersLogView'])->name('inventory.orders.log')->middleware('pos.auth:inventory.orders');
    Route::get('/orders-movement', [InventorySubController::class, 'ordersLogView'])->name('inventory.orders.movement')->middleware('pos.auth:inventory.orders');

    Route::get('/permissions', [InventorySubController::class, 'permissionsView'])->name('inventory.permissions')->middleware('pos.auth:inventory.orders');
    Route::get('/permissions-log', [InventorySubController::class, 'permissionsLogView'])->name('inventory.permissions.log')->middleware('pos.auth:inventory.orders');
    Route::get('/permissions-movement', [InventorySubController::class, 'permissionsLogView'])->name('inventory.permissions.movement')->middleware('pos.auth:inventory.orders');
        Route::get('/import-items', [InventorySubController::class, 'importItemsView'])->name('inventory.import_items')->middleware('pos.auth:inventory.items');

});

Route::get('/api/inventory/pos-items', [InventoryItemController::class, 'posItemsApi'])->middleware('pos.auth'); // شاشة البيع والعروض
Route::prefix('api/inventory')->middleware('pos.auth:inventory.items|inventory.categories|inventory.movement|inventory.stocktaking|inventory.manufacturing|inventory.adjustments|inventory.orders')->group(function () {
    Route::post('/import-items/process', [InventorySubController::class, 'importItemsProcessApi']);
    Route::post('/items/set-category', [InventorySubController::class, 'bulkSetCategory']);
    Route::post('/items/{id}/quick-update-pos', [InventoryItemController::class, 'quickUpdateFromPos']);
    Route::match(['get', 'post'], '/price-edit-mode', [InventoryItemController::class, 'priceEditMode']);
    Route::post('/items/save', [InventoryItemController::class, 'saveItem']);
    Route::post('/items/{id}/units', [InventoryItemController::class, 'addUnit']);
    Route::post('/items/merge', [InventoryItemController::class, 'mergeItems']);
    Route::post('/categories/quick', [InventoryItemController::class, 'quickCategory']);
    Route::post('/items/batch', [InventoryItemController::class, 'batchAction']);

    Route::get('/categories/list', [InventorySubController::class, 'categoriesListApi']);
    Route::post('/categories/save', [InventorySubController::class, 'saveCategory']);
    Route::post('/categories/{id}/toggle-delete', [InventorySubController::class, 'toggleDeleteCategory']);

    Route::get('/units/list', [InventorySubController::class, 'unitsListApi']);
    Route::post('/units/save', [InventorySubController::class, 'saveUnit']);
    Route::delete('/units/{id}', [InventorySubController::class, 'deleteUnit']);
    Route::post('/units/reset-defaults', [InventorySubController::class, 'resetDefaultUnits']);

    Route::get('/movements/report', [InventorySubController::class, 'movementsReportApi']);
    Route::get('/movements/ledger/{id}', [InventorySubController::class, 'movementLedgerApi']);

    Route::get('/manufacturing/bootstrap', [InventorySubController::class, 'manufacturingBootstrapApi']);
    Route::post('/manufacturing/save', [InventorySubController::class, 'saveManufacturingBatch']);
    Route::delete('/manufacturing/{id}', [InventorySubController::class, 'deleteManufacturingBatch']);
    Route::post('/manufacturing/item-quick-update', [InventorySubController::class, 'quickUpdateItemFromManufacturing']);

    Route::get('/adjustments/bootstrap', [InventorySubController::class, 'adjustmentsBootstrapApi']);
    Route::post('/adjustments/save', [InventorySubController::class, 'saveAdjustment']);
    Route::post('/adjustments/{id}/toggle-delete', [InventorySubController::class, 'toggleDeleteAdjustment']);
    Route::post('/adjustments/zero-all-stock', [InventorySubController::class, 'zeroAllStock'])->middleware('pos.auth:inventory.adjustments');

    Route::get('/orders/bootstrap', [InventorySubController::class, 'ordersBootstrapApi']);
    Route::post('/orders/save', [InventorySubController::class, 'saveWarehouseOrder']);
    Route::post('/orders/{id}/toggle-delete', [InventorySubController::class, 'toggleDeleteWarehouseOrder']);
    Route::post('/orders/quick-item', [InventorySubController::class, 'quickCreateOrderItem']);

    Route::get('/permissions/bootstrap', [InventorySubController::class, 'permissionsBootstrapApi']);
    Route::post('/permissions/save', [InventorySubController::class, 'saveAdminPermission']);
    Route::post('/permissions/{id}/toggle-delete', [InventorySubController::class, 'toggleDeleteAdminPermission']);

    Route::get('/stocktaking/data', [InventorySubController::class, 'stocktakingDataApi']);
    Route::post('/stocktaking/{id}/quick-qty', [InventorySubController::class, 'quickUpdateStockFromAudit']);
});

// ================= 3. قسم العملاء ومناطق التوصيل (Customers) =================
Route::prefix('customers')->group(function () {
    Route::get('/', [IndexController::class, 'index'])->name('customers.index');
    Route::get('/show', [ShowController::class, 'show'])->name('customers.show');
    Route::get('/delivery-areas', [CustomerController::class, 'deliveryAreas'])->name('customers.delivery_areas');
    Route::get('/payment', [ShowController::class, 'paymentView'])->name('customers.payment');
    Route::get('/payments-report', [ShowController::class, 'paymentsReportView'])->name('customers.payments_report');
    Route::get('/links', [\App\Http\Controllers\Customers\PartyLinkController::class, 'page'])->middleware('pos.auth:customers.manage');
    Route::get('/party-statement', [\App\Http\Controllers\Customers\PartyLinkController::class, 'statement'])->middleware('pos.auth:customers.manage|suppliers.manage');
});

Route::prefix('api/customers')->name('api.customers.')->middleware('pos.auth:customers.manage,write')->group(function () {
    Route::get('/delivery-zones', [CustomerController::class, 'getDeliveryZones'])->name('zones.index');
    Route::post('/delivery-zones', [CustomerController::class, 'storeDeliveryZone'])->name('zones.store');
    Route::put('/delivery-zones/{id}', [CustomerController::class, 'updateDeliveryZone'])->name('zones.update');
    Route::delete('/delivery-zones/{id}', [CustomerController::class, 'destroyDeliveryZone'])->name('zones.destroy');

    Route::get('/init-data', [IndexController::class, 'getInitData']);
    Route::post('/save', [IndexController::class, 'saveCustomer']);
    Route::post('/{id}/toggle-delete', [IndexController::class, 'toggleDeleteCustomer']);
    Route::post('/{id}/vip', [IndexController::class, 'toggleVip']);
    Route::post('/{id}/set-balance', [IndexController::class, 'setBalance']);
    Route::get('/party-links', [\App\Http\Controllers\Customers\PartyLinkController::class, 'index']);
    Route::post('/party-links', [\App\Http\Controllers\Customers\PartyLinkController::class, 'link'])->middleware('throttle:60,1');
    Route::delete('/party-links/{id}', [\App\Http\Controllers\Customers\PartyLinkController::class, 'unlink']);
    Route::post('/party-links/{id}/settle', [\App\Http\Controllers\Customers\PartyLinkController::class, 'settle'])->middleware('throttle:30,1');
    Route::post('/{id}/wa-group-reset', [IndexController::class, 'resetWaGroup']);
    Route::get('/contacts.vcf', [IndexController::class, 'exportVcf'])->middleware('pos.auth:customers.manage');
    Route::post('/zones/quick', [IndexController::class, 'quickCreateZone']);

    Route::get('/payments/bootstrap', [ShowController::class, 'paymentsBootstrap']);
    Route::post('/payments/save', [ShowController::class, 'savePaymentVoucher'])->middleware('pos.auth:customers.manage');
    Route::delete('/payments/{id}', [ShowController::class, 'deletePaymentVoucher'])->middleware('pos.auth:customers.manage');

    Route::get('/search-list', [ShowController::class, 'getCustomersList']);
    Route::get('/{id}/account-details', [ShowController::class, 'getAccountDetails']);
    Route::post('/{id}/quick-update', [ShowController::class, 'updateCustomerQuick']);
    Route::post('/{id}/transactions', [ShowController::class, 'storeTransaction']);
    Route::post('/{id}/notes', [ShowController::class, 'storeNote']);
});

// ================= 4. قسم أرشيف الطلبات (Orders Archive) =================
Route::prefix('orders')->group(function () {
    Route::get('/archive', [OrderArchiveController::class, 'index'])->name('orders.archive');
});

// العروض (المبيعات ← العروض)
Route::get('/sales/offers', [\App\Http\Controllers\OffersController::class, 'index'])->middleware('pos.auth:inventory.items')->name('sales.offers');
Route::get('/api/offers', [\App\Http\Controllers\OffersController::class, 'list'])->middleware('pos.auth:inventory.items');
Route::post('/api/offers/save', [\App\Http\Controllers\OffersController::class, 'save'])->middleware('pos.auth:inventory.items');
Route::post('/api/offers/{id}/stop', [\App\Http\Controllers\OffersController::class, 'stop'])->middleware('pos.auth:inventory.items');
Route::get('/api/coupons', [\App\Http\Controllers\CouponsController::class, 'list'])->middleware('pos.auth:inventory.items');
Route::post('/api/coupons/save', [\App\Http\Controllers\CouponsController::class, 'save'])->middleware('pos.auth:inventory.items');
Route::get('/api/coupons/{id}/codes', [\App\Http\Controllers\CouponsController::class, 'codes'])->middleware('pos.auth:inventory.items');
Route::post('/api/coupons/{id}/stop', [\App\Http\Controllers\CouponsController::class, 'stop'])->middleware('pos.auth:inventory.items');

Route::prefix('api/orders')->name('api.orders.')->group(function () {
    Route::get('/archive', [OrderArchiveController::class, 'getOrders'])->name('index');
    Route::get('/last', [OrderArchiveController::class, 'last'])->name('last');
    Route::patch('/{id}/cost', [OrderArchiveController::class, 'updateCost'])->middleware('pos.auth:orders.delete')->name('update_cost');
    Route::delete('/{id}', [OrderArchiveController::class, 'destroy'])->middleware('pos.auth:orders.delete')->name('destroy');
    Route::post('/{id}/restore', [OrderArchiveController::class, 'restore'])->middleware('pos.auth:orders.delete')->name('restore');
});

// ================= 5. قسم المرتجعات (Returns) =================
Route::prefix('returns')->group(function () {
    Route::get('/log', [\App\Http\Controllers\Purchases\LogController::class, 'page'])->defaults('kind', 'sales-returns')->name('returns.log');
    Route::get('/suppliers', [\App\Http\Controllers\Purchases\LogController::class, 'page'])->defaults('kind', 'supplier-returns')->name('returns.suppliers');
    Route::get('/suppliers/create', [PurchaseController::class, 'supplierReturnCreate'])->middleware('pos.auth:purchases.manage')->name('returns.suppliers.create');
});

Route::prefix('api/returns')->name('api.returns.')->group(function () {
    Route::delete('/{returnId}', [SalesReturnController::class, 'deleteReturn'])->middleware('pos.auth:pos.returns')->name('delete');
    Route::get('/invoice-details', [SalesReturnController::class, 'getInvoiceForReturn'])->name('invoice_details');
    Route::post('/partial/save', [SalesReturnController::class, 'savePartialReturn'])->middleware('pos.auth:pos.returns')->name('partial_save');
});

Route::get('/api/logs/{kind}', [\App\Http\Controllers\Purchases\LogController::class, 'rows'])->middleware('pos.auth');
Route::get('/api/logs/{kind}/{id}', [\App\Http\Controllers\Purchases\LogController::class, 'show'])->middleware('pos.auth')->whereNumber('id');

// ================= 6. قسم المشتريات (Purchases) =================
Route::prefix('purchases')->name('purchases.')->middleware('pos.auth:purchases.manage')->group(function () {
    Route::get('/create', [PurchaseController::class, 'create'])->name('create');
    Route::get('/invoices', [\App\Http\Controllers\Purchases\LogController::class, 'page'])->defaults('kind', 'purchases')->name('invoices');
    Route::redirect('/log', '/purchases/invoices')->name('log');
    Route::redirect('/index', '/purchases/invoices')->name('index');
});

Route::prefix('api/purchases')->name('api.purchases.')->middleware('pos.auth:purchases.manage')->group(function () {
    Route::get('/bootstrap', [PurchaseController::class, 'bootstrapData'])->name('bootstrap');
    Route::post('/save', [PurchaseController::class, 'saveInvoice'])->middleware('pos.auth:purchases.manage')->name('save');
    Route::delete('/{id}', [PurchaseController::class, 'deleteInvoice'])->middleware('pos.auth:purchases.manage')->name('delete');

    Route::get('/returns/bootstrap', [PurchaseController::class, 'supplierReturnBootstrapApi'])->name('returns.bootstrap');
    Route::post('/returns/save', [PurchaseController::class, 'saveSupplierReturn'])->name('returns.save');
    Route::delete('/returns/{id}', [PurchaseController::class, 'deleteSupplierReturn'])->name('returns.delete');
});

// ================= 7. قسم الموردين (Suppliers) =================
Route::prefix('suppliers')->name('suppliers.')->middleware('pos.auth:suppliers.manage|purchases.manage')->group(function () {
    Route::get('/', [SupplierController::class, 'index'])->name('index');
    Route::get('/show', [SupplierController::class, 'show'])->name('show');
    Route::get('/payments', [SupplierController::class, 'payments'])->name('payments');
});

Route::prefix('api/suppliers')->name('api.suppliers.')->middleware('pos.auth:suppliers.manage|purchases.manage')->group(function () {
    Route::get('/list', [SupplierController::class, 'listApi'])->name('list');
    Route::post('/save', [SupplierController::class, 'save'])->name('save');
    Route::delete('/{id}', [SupplierController::class, 'destroy'])->name('delete');

    Route::get('/show-bootstrap', [SupplierController::class, 'showBootstrapApi'])->name('show.bootstrap');
    Route::get('/payments-report', [SupplierController::class, 'paymentsReportApi'])->name('payments.report');
    Route::post('/transactions/save', [SupplierController::class, 'saveTransaction'])->name('transactions.save');
    Route::delete('/transactions/{id}', [SupplierController::class, 'deleteTransaction'])->name('transactions.delete');
});

// ================= 8. قسم المصروفات (Expenses) =================
Route::prefix('expenses')->name('expenses.')->group(function () {
    Route::get('/', [ExpenseController::class, 'index'])->name('index');
    Route::get('/reports', [ExpenseController::class, 'reports'])->name('reports');
});

Route::prefix('api/expenses')->name('api.expenses.')->middleware('pos.auth:expenses.manage,write')->group(function () {
    Route::get('/bootstrap', [ExpenseController::class, 'bootstrapApi'])->name('bootstrap');
    Route::post('/tree/save', [ExpenseController::class, 'saveTree'])->name('tree.save');
    Route::post('/save', [ExpenseController::class, 'saveExpense'])->name('save');
    Route::delete('/{id}', [ExpenseController::class, 'destroy'])->name('delete');
});

// ================= 9. الإعدادات (Settings) =================
Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
Route::post('/api/settings/save', [SettingsController::class, 'save'])->middleware('throttle:30,1')->name('api.settings.save');
Route::post('/api/settings/reset-image', [SettingsController::class, 'resetImage'])->middleware('throttle:20,1')->name('api.settings.reset-image');
Route::get('/api/settings/printers', [SettingsController::class, 'printers'])->middleware('throttle:60,1')->name('api.settings.printers');
Route::get('/api/system/update/info', [SystemUpdateController::class, 'info'])->middleware('pos.auth:settings.manage')->name('api.system.update.info');
Route::get('/api/system/update/check', [SystemUpdateController::class, 'check'])->middleware('pos.auth:settings.manage');
Route::post('/api/system/update/backup', [SystemUpdateController::class, 'preBackup'])->middleware(['pos.auth:settings.manage', 'throttle:5,1']);
Route::post('/api/system/update/upload', [SystemUpdateController::class, 'upload'])->middleware(['pos.auth:settings.manage', 'throttle:5,1'])->name('api.system.update.upload');
Route::post('/api/system/update/online', [SystemUpdateController::class, 'online'])->middleware(['pos.auth:settings.manage', 'throttle:5,1'])->name('api.system.update.online');

// ================= 10. قسم تقارير العمل وتقارير الموقع (Work Reports) =================
Route::prefix('reports')->name('reports.')->middleware('pos.auth:reports.shift|reports.comprehensive')->group(function () {
    Route::get('/shift', [WorkReportController::class, 'shiftSummaryView'])->name('shift');
    Route::get('/comprehensive', [WorkReportController::class, 'comprehensiveView'])->name('comprehensive');
    Route::get('/cash-counts', [\App\Http\Controllers\Reports\CashCountController::class, 'view'])->name('cash_counts');
    Route::get('/period', [\App\Http\Controllers\Reports\PeriodReportController::class, 'view'])->middleware('pos.auth:reports.comprehensive')->name('period');
    Route::get('/income', fn () => redirect('/reports/comprehensive?tab=profits'))->name('income');
    Route::get('/accounts-summary', fn () => redirect('/reports/comprehensive?tab=customers'))->name('accounts');
    Route::get('/website', fn () => redirect('/reports/comprehensive?tab=website'))->name('website');
});

Route::prefix('api/reports')->name('api.reports.')->middleware('pos.auth:reports.shift|reports.comprehensive')->group(function () {
    Route::get('/comprehensive-data', [WorkReportController::class, 'comprehensiveDataApi'])->name('comprehensive.data');
    Route::get('/shift-data', [WorkReportController::class, 'shiftSummaryDataApi'])->name('shift.data');
    Route::get('/period-data', [\App\Http\Controllers\Reports\PeriodReportController::class, 'data'])->middleware('pos.auth:reports.comprehensive')->name('period.data');
    Route::post('/custody', [\App\Http\Controllers\Reports\CashCountController::class, 'setCustody']);
    Route::post('/count', [\App\Http\Controllers\Reports\CashCountController::class, 'count']);
    Route::get('/cash-counts', [\App\Http\Controllers\Reports\CashCountController::class, 'list']);
    Route::post('/cash-counts/{id}/settle', [\App\Http\Controllers\Reports\CashCountController::class, 'settle']);
});

// ================= 11. قسم شئون العاملين وإدارة الموظفين (Employees) =================
Route::prefix('employees')->name('employees.')->middleware('pos.auth:employees.manage')->group(function () {
    Route::get('/create', [EmployeeController::class, 'createView'])->name('create');
    Route::get('/log', [EmployeeController::class, 'logView'])->name('log');
});

Route::prefix('api/employees')->name('api.employees.')->middleware('pos.auth:employees.manage')->group(function () {
    Route::get('/bootstrap', [EmployeeController::class, 'bootstrapApi'])->name('bootstrap');
    Route::post('/save', [EmployeeController::class, 'saveEmployee'])->name('save');
    Route::post('/{id}/transactions', [EmployeeController::class, 'storeTransaction'])->name('transactions.store');
    Route::delete('/transactions/{txId}', [EmployeeController::class, 'deleteTransaction'])->name('transactions.delete');
    Route::post('/{id}/settle', [EmployeeController::class, 'settleAccount'])->name('settle');
    Route::post('/{id}/toggle-status', [EmployeeController::class, 'toggleStatus'])->name('toggle_status');
});

// ================= 12. قسم الأدوات والإدارة والأمان والخزائن (Tools & Admin) =================
Route::prefix('tools')->name('tools.')->group(function () {
    Route::get('/stocktaking', [InventorySubController::class, 'stocktakingView'])->name('stocktaking')->middleware('pos.auth:inventory.stocktaking');
    Route::get('/barcode-print', [\App\Http\Controllers\ToolsController::class, 'barcodePrint'])->name('barcode');
    Route::get('/scale-barcode-print', [\App\Http\Controllers\ToolsController::class, 'scaleBarcodePrint'])->name('scale_barcode');
        Route::get('/import-items', [InventorySubController::class, 'importItemsView'])->name('import_items');
        Route::get('/import-customers', [InventorySubController::class, 'importCustomersView'])->name('import_customers');
Route::get('/import-suppliers', [InventorySubController::class, 'importSuppliersView'])->name('import_suppliers');


});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/security-alerts', [SecurityAlertController::class, 'page'])->name('security_alerts');
    Route::get('/users', [AdminAuthController::class, 'usersView'])->name('users');
    Route::get('/shifts-log', [AdminAuthController::class, 'shiftsLogView'])->name('shifts_log');
    Route::get('/login-log', [AdminAuthController::class, 'loginLogView'])->name('login_log');
    Route::get('/permissions', [AdminAuthController::class, 'usersView'])->name('permissions');
    Route::get('/safes', [AdminAuthController::class, 'safesView'])->middleware('pos.auth:admin.safes')->name('safes');

    Route::get('/riders', [DeliveryRunController::class, 'ridersPage'])->middleware('pos.auth:delivery.riders')->name('riders');
});

// مسارات الـ API الخاصة بقسم الإدارة (المستخدمين، الورديات، سجل الدخول، الخزائن)
Route::prefix('api/security')->group(function () {
    Route::post('/event', [SecurityAlertController::class, 'event'])->middleware('throttle:120,1');
    Route::get('/pending', [SecurityAlertController::class, 'pending']);
    Route::post('/ack', [SecurityAlertController::class, 'ack']);
    Route::get('/list', [SecurityAlertController::class, 'list']);
    Route::post('/cart-audit', [\App\Http\Controllers\Admin\CartAuditController::class, 'store'])->middleware('throttle:120,1');
    Route::get('/cart-audits', [\App\Http\Controllers\Admin\CartAuditController::class, 'list']);
    Route::post('/cart-audits/seen', [\App\Http\Controllers\Admin\CartAuditController::class, 'seen']);
    Route::post('/cart-audits/delete', [\App\Http\Controllers\Admin\CartAuditController::class, 'destroy']);
});

Route::prefix('api/admin')->group(function () {
    Route::get('/users/bootstrap', [AdminAuthController::class, 'usersBootstrapApi']);
    Route::post('/users/save', [AdminAuthController::class, 'saveUserApi']);
    Route::post('/users/{id}/password', [AdminAuthController::class, 'changeUserPasswordApi']);
    Route::post('/users/{id}/toggle-delete', [AdminAuthController::class, 'toggleDeleteUserApi']);

    Route::get('/shifts/log', [AdminAuthController::class, 'shiftsLogApi']);
    Route::get('/login-log/list', [AdminAuthController::class, 'loginLogApi']);

    Route::get('/safes/bootstrap', [AdminAuthController::class, 'safesBootstrapApi'])->middleware('pos.auth:admin.safes');
    Route::post('/safes/save', [AdminAuthController::class, 'saveSafeApi'])->middleware('pos.auth:admin.safes');
    Route::post('/safes/transaction', [AdminAuthController::class, 'safeTransactionApi'])->middleware('pos.auth:admin.safes');
});




Route::prefix('api/tools')->middleware('pos.auth:customers.manage|suppliers.manage|inventory.items')->group(function () {
    Route::post('/import-customers-process', [InventorySubController::class, 'importCustomersProcessApi']);
    Route::post('/import-suppliers-process', [InventorySubController::class, 'importSuppliersProcessApi']);
});

// ================= واتساب: الربط وطابور الرسايل (الإعدادات) =================
Route::prefix('api/whatsapp')->middleware('pos.auth:settings.manage')->controller(\App\Http\Controllers\WhatsAppController::class)->group(function () {
    Route::get('/status', 'status');
    Route::get('/queue', 'queue');
    Route::post('/restart', 'restart')->middleware('throttle:10,1');
    Route::post('/logout', 'logout')->middleware('throttle:5,1');
    Route::post('/test', 'test')->middleware('throttle:5,1');
    Route::post('/retry', 'retry')->middleware('throttle:20,1');
    Route::post('/delete', 'destroy')->middleware('throttle:30,1');
});
Route::get('/api/pos/whatsapp/pending', [\App\Http\Controllers\WhatsAppController::class, 'appPending'])->middleware('pos.auth:pos.sales|settings.manage');
Route::post('/api/pos/whatsapp/{id}/opened', [\App\Http\Controllers\WhatsAppController::class, 'appOpened'])->middleware(['pos.auth:pos.sales|settings.manage', 'throttle:120,1']);




}); // نهاية مجموعة pos.auth

// نتيجة إرسال رسالة واتساب من الخدمة المحلية (مفتاح X-NS-Token، مش جلسة)
Route::post('/api/whatsapp/report', [\App\Http\Controllers\WhatsAppController::class, 'report'])->middleware('throttle:600,1');

// ================= الترخيص والتفعيل (مفتوحة دائماً) =================
Route::prefix('license')->group(function () {
    Route::get('/activate', [\App\Http\Controllers\LicenseController::class, 'activate']);
    Route::get('/expired', [\App\Http\Controllers\LicenseController::class, 'expired']);
    Route::get('/device', [\App\Http\Controllers\LicenseController::class, 'device']);
    Route::post('/reapply', [\App\Http\Controllers\LicenseController::class, 'reapply'])->middleware('throttle:10,1');
    Route::get('/status', [\App\Http\Controllers\LicenseController::class, 'status']);
    Route::post('/request', [\App\Http\Controllers\LicenseController::class, 'request'])->middleware('throttle:10,1');
    Route::post('/check', [\App\Http\Controllers\LicenseController::class, 'check']);
    Route::post('/reset', [\App\Http\Controllers\LicenseController::class, 'reset']);
    Route::post('/heartbeat', [\App\Http\Controllers\LicenseController::class, 'heartbeat']);
    Route::post('/become-main', [\App\Http\Controllers\LicenseController::class, 'becomeMain'])->middleware('throttle:10,1');
    Route::get('/client', [\App\Http\Controllers\LicenseController::class, 'client']);
    Route::post('/client/request', [\App\Http\Controllers\LicenseController::class, 'clientRequest'])->middleware('throttle:10,1');
    Route::post('/client/check', [\App\Http\Controllers\LicenseController::class, 'clientCheck']);
    Route::post('/client/reset', [\App\Http\Controllers\LicenseController::class, 'clientReset']);
    Route::post('/client/install', [\App\Http\Controllers\LicenseController::class, 'clientInstall'])->middleware('throttle:20,1');
});

Route::post('/api/count-lock/override', [\App\Http\Controllers\CountLockController::class, 'override'])->middleware(['pos.auth', 'throttle:10,1']);

// ================= سندات الموبايل المعلقة (اعتماد الكاشير) =================
Route::middleware('pos.auth')->group(function () {
    Route::get('/admin/remote-vouchers', [\App\Http\Controllers\RemoteVoucherController::class, 'index']);
    Route::post('/admin/remote-vouchers/sync', [\App\Http\Controllers\RemoteVoucherController::class, 'sync'])->middleware('pos.auth:settings.manage');
    Route::post('/admin/remote-vouchers/pull', [\App\Http\Controllers\RemoteVoucherController::class, 'pull']);
    Route::get('/admin/remote-vouchers/state', [\App\Http\Controllers\RemoteVoucherController::class, 'state']);
    Route::post('/admin/remote-vouchers/{id}', [\App\Http\Controllers\RemoteVoucherController::class, 'decide'])->middleware('pos.auth:settings.manage');
});

// ================= موبايل Cloud Pro وسيرفر المالك (HQ_ENABLED=true فقط) =================
Route::redirect('/cloud-mobile', '/cloud');

// ================= موقع التاجر Cloud Pro (HQ_ENABLED=true فقط) =================
Route::prefix('cloud')->middleware(['hq', 'throttle:300,1'])->group(function () {
    $c = \App\Http\Controllers\CloudPortalController::class;
    Route::get('/', [$c, 'index']);
    Route::post('/login', [$c, 'login'])->middleware('throttle:10,1');
    Route::post('/logout', [$c, 'logout']);
    Route::post('/api/password', [$c, 'password'])->middleware('throttle:10,1');
    Route::get('/api/summary', [$c, 'summary']);
    Route::get('/api/shifts', [$c, 'shiftList']);
    Route::get('/api/stock', [$c, 'stock']);
    Route::get('/api/branches-report', [$c, 'branchesReport']);
    Route::get('/analysis', [$c, 'analysisPage']);
    Route::get('/api/analysis', [$c, 'analysis']);
    Route::get('/api/minstock', [$c, 'minStock']);
    Route::post('/api/minstock', [$c, 'minStockSave'])->middleware('throttle:60,1');
    Route::post('/api/item-adjust', [$c, 'itemAdjust'])->middleware('throttle:60,1');
    Route::get('/api/safes', [$c, 'safes']);
    Route::post('/api/branch-op', [$c, 'branchOp'])->middleware('throttle:60,1');
    Route::get('/api/parties', [$c, 'parties']);
    Route::post('/api/voucher', [$c, 'voucher'])->middleware('throttle:60,1');
    Route::get('/api/users', [$c, 'users']);
    Route::post('/api/users/{id?}', [$c, 'userSave']);
    Route::get('/api/counts', [$c, 'counts']);
    Route::post('/api/counts', [$c, 'countCreate']);
    Route::get('/count/{id}', [$c, 'countPage']);
    Route::get('/api/counts/{id}/items', [$c, 'countItems']);
    Route::get('/api/counts/{id}/changes', [$c, 'countChanges']);
    Route::post('/api/counts/{id}/lock', [$c, 'countLock']);
    Route::post('/api/counts/{id}/save', [$c, 'countSave']);
    Route::post('/api/counts/{id}/zero-rest', [$c, 'countZeroRest']);
    Route::get('/api/counts/{id}/report', [$c, 'countReport']);
    Route::post('/api/counts/{id}/action', [$c, 'countAction']);
    Route::post('/api/stores/{id}/unlock', [$c, 'unlockStore']);
    Route::get('/sell', [$c, 'sellPage']);
    Route::get('/buy', [$c, 'buyPage']);
    Route::get('/api/sell/data', [$c, 'sellData']);
    Route::get('/api/sell/invoice', [$c, 'sellInvoice']);
    Route::post('/api/orders', [$c, 'orderCreate'])->middleware('throttle:60,1');
    Route::get('/api/orders/{id}', [$c, 'orderStatus']);
    Route::get('/api/approvals', [$c, 'approvals']);
    Route::post('/api/approvals', [$c, 'approvalDecide']);
    Route::get('/api/activity', [$c, 'activity']);
    Route::get('/api/invoices', [$c, 'invoices']);
    Route::get('/api/invoices/{id}', [$c, 'invoiceLines'])->whereNumber('id');
    $w = \App\Http\Controllers\Cloud\StoreAdminController::class;
    Route::get('/store', [$w, 'page']);
    Route::get('/api/store', [$w, 'data']);
    Route::post('/api/store', [$w, 'save'])->middleware('throttle:60,1');
    Route::post('/api/store/upload', [$w, 'upload'])->middleware('throttle:30,1');
    Route::get('/api/store/cats', [$w, 'cats']);
    Route::get('/api/store/cats/items', [$w, 'catItems']);
    Route::post('/api/store/cats/item', [$w, 'itemFix'])->middleware('throttle:300,1');
    Route::post('/api/store/cats/rename', [$w, 'catRename'])->middleware('throttle:60,1');
    Route::post('/api/store/cats/image', [$w, 'catImage'])->middleware('throttle:60,1');
    Route::get('/api/store/orders', [$w, 'webOrders']);
    Route::post('/api/store/orders/{id}', [$w, 'webOrderStatus'])->whereNumber('id')->middleware('throttle:120,1');
    Route::get('/api/store/orders/{id}/receipt', [$w, 'receipt'])->whereNumber('id');
    Route::post('/api/store/orders/{id}/pay', [$w, 'payDecide'])->whereNumber('id')->middleware('throttle:120,1');
    $pr = \App\Http\Controllers\Cloud\StoreProductsController::class;
    Route::get('/store/products', [$pr, 'page']);
    Route::get('/api/store/products', [$pr, 'items']);
    Route::post('/api/store/products/link', [$pr, 'link'])->middleware('throttle:120,1');
    Route::post('/api/store/products/update', [$pr, 'update'])->middleware('throttle:300,1');
    Route::post('/api/store/products/cutout', [$pr, 'cutout'])->middleware('throttle:40,1');
    Route::post('/api/store/products/ai', [$pr, 'ai'])->middleware('throttle:60,1');
    Route::post('/api/store/products/ai-choose', [$pr, 'aiChoose'])->middleware('throttle:120,1');
    $p = \App\Http\Controllers\Cloud\StorePickController::class;
    Route::get('/store/pick', [$p, 'view']);
    Route::get('/store/prepare', [$p, 'view']);
    Route::get('/api/store/pick', [$p, 'items']);
    Route::post('/api/store/pick', [$p, 'pick'])->middleware('throttle:300,1');
    Route::get('/api/store/ready', [$p, 'ready']);
    Route::post('/api/store/items', [$p, 'update'])->middleware('throttle:300,1');
    Route::post('/api/store/items/image', [$p, 'image'])->middleware('throttle:60,1');
    Route::post('/api/store/ai', [$p, 'ai'])->middleware('throttle:60,1');
    Route::post('/api/store/ai/choose', [$p, 'aiChoose'])->middleware('throttle:120,1');
});

// لوحة المالك السرية (المسار من HQ_PORTAL_PATH)
Route::prefix(config('license.portal'))->middleware('hq')->group(function () {
    $c = \App\Http\Controllers\Admin\HqPortalController::class;
    Route::get('/', [$c, 'login']);
    Route::post('/login', [$c, 'loginSubmit'])->middleware('throttle:10,1');
    Route::middleware('hq:auth')->group(function () use ($c) {
        Route::post('/logout', [$c, 'logout']);
        Route::get('/requests', [$c, 'requests']);
        Route::post('/requests/{id}/approve', [$c, 'approve']);
        Route::post('/requests/{id}/reject', [$c, 'reject']);
        Route::get('/plans', [$c, 'plans']);
        Route::post('/plans', [$c, 'savePlans']);
        Route::get('/stores', [$c, 'stores']);
        Route::post('/stores/{id}', [$c, 'storeAction']);
        Route::get('/merchants', [$c, 'merchants']);
        Route::post('/merchants/{id}', [$c, 'merchantSave']);
        Route::post('/merchants/{id}/account', [$c, 'merchantAccount']);
        Route::post('/merchants/{id}/delete', [$c, 'merchantDelete']);
        Route::post('/devices/{id}', [$c, 'deviceAction']);
        Route::get('/server', [$c, 'server']);
        Route::get('/errors', [$c, 'errors']);
        Route::post('/errors/{id}', [$c, 'errorAction']);
        Route::get('/feedback', [$c, 'feedback']);
        Route::post('/feedback/{id}', [$c, 'feedbackAction']);
        Route::get('/releases', [$c, 'releases']);
        Route::post('/releases/chunk', [$c, 'releaseChunk']);
        Route::post('/releases', [$c, 'releaseSave']);
        Route::post('/releases/{id}', [$c, 'releaseAction']);
        Route::get('/account', [$c, 'accountPage']);
        Route::post('/account', [$c, 'account']);
        Route::get('/shops', [\App\Http\Controllers\Admin\WebShopsController::class, 'index']);
        Route::post('/shops/{id}', [\App\Http\Controllers\Admin\WebShopsController::class, 'action'])->whereNumber('id');
        Route::get('/web-match', [\App\Http\Controllers\Admin\WebMatchController::class, 'page']);
        Route::get('/web-match/data', [\App\Http\Controllers\Admin\WebMatchController::class, 'data']);
        Route::post('/web-match', [\App\Http\Controllers\Admin\WebMatchController::class, 'save']);
    });
});

// ================= الموقع (طلبات المتجر الإلكتروني وبياناته من برنامج الفرع) =================
Route::middleware('pos.auth:pos.sales')->group(function () {
    $s = \App\Http\Controllers\Site\BranchSiteController::class;
    Route::get('/site', [$s, 'page']);
    Route::get('/api/site/orders', [$s, 'orders']);
    Route::get('/api/site/orders/{id}', [$s, 'show'])->whereNumber('id');
    Route::post('/api/site/orders/{id}', [$s, 'update'])->whereNumber('id')->middleware('throttle:120,1');
    Route::post('/api/site/orders/{id}/invoice', [$s, 'invoice'])->whereNumber('id')->middleware('throttle:60,1');
    Route::get('/api/site/orders/{id}/print', [$s, 'print'])->whereNumber('id');
    Route::get('/api/site/orders/{id}/receipt', [$s, 'receipt'])->whereNumber('id');
    Route::get('/api/site/items', [$s, 'items']);
    Route::post('/api/site/refresh', [$s, 'refresh'])->middleware('throttle:30,1');
    Route::get('/api/site/settings', [$s, 'settings']);
    Route::post('/api/site/settings', [$s, 'saveSettings'])->middleware(['pos.auth:settings.manage', 'throttle:30,1']);
    Route::get('/api/site/web/{op}', [$s, 'web'])->where('op', 'cats|cat-items|products');
    Route::post('/api/site/unify', [$s, 'unify'])->middleware(['pos.auth:settings.manage', 'throttle:20,1']);
    Route::post('/api/site/web/{op}', [$s, 'web'])->where('op', 'item-fix|cat-rename|cat-image|upload|products-link|products-update|products-cutout|products-ai|products-ai-choose')->middleware(['pos.auth:settings.manage', 'throttle:60,1']);
});
