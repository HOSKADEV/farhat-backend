<?php

// Accounts feature hidden: routes and imports are commented out below.
// use App\Http\Controllers\AccountExportImportController;
use App\Http\Controllers\DeviceTokenController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\CcpController;
// use App\Http\Controllers\ImportController;
use App\Http\Controllers\ZakatController;
// Contracts (installment sales) feature hidden: routes and imports are commented out below.
// use App\Http\Controllers\Web\Stats\ContractStatsController;
use App\Http\Controllers\Web\Stats\SaleStatsController;
use App\Http\Controllers\Web\Stats\StatsController;
// use App\Http\Controllers\Web\AccountController;
// use App\Http\Controllers\Web\AccountDrawLockController;
use App\Http\Controllers\Web\ActivityLogController;
use App\Http\Controllers\Web\Auth\AuthController;
use App\Http\Controllers\Web\BatchController;
use App\Http\Controllers\Web\BranchController;
use App\Http\Controllers\Web\BrandController;
use App\Http\Controllers\Web\CategoryController;
use App\Http\Controllers\Web\ClientController;
use App\Http\Controllers\Web\ColorController;
// use App\Http\Controllers\Web\ContractController;
// use App\Http\Controllers\Web\ContractPaymentController;
// use App\Http\Controllers\Web\DrawController;
use App\Http\Controllers\Web\ExpirationController;
// Financial records hidden with the contracts (installment sales) feature.
// use App\Http\Controllers\Web\FinancialRecordController;
// use App\Http\Controllers\Web\InstallmentController;
use App\Http\Controllers\Web\InventoryController;
use App\Http\Controllers\Web\InventoryMovementController;
use App\Http\Controllers\Web\InventoryTransferController;
use App\Http\Controllers\Web\PermissionController;
use App\Http\Controllers\Web\PriceController;
use App\Http\Controllers\Web\ProductController;
use App\Http\Controllers\Web\PurchaseController;
use App\Http\Controllers\Web\PurchasePaymentController;
use App\Http\Controllers\Web\PurchaseReturnController;
use App\Http\Controllers\Web\RestockController;
use App\Http\Controllers\Web\RoleController;
use App\Http\Controllers\Web\SaleController;
use App\Http\Controllers\Web\SaleReturnController;
use App\Http\Controllers\Web\StockController;
// use App\Http\Controllers\Web\SubscriptionController;
use App\Http\Controllers\Web\SupplierController;
use App\Http\Controllers\Web\TypeController;
use App\Http\Controllers\Web\UnitController;
use App\Http\Controllers\Web\UserController;
use App\Http\Controllers\Web\WalletController;
use App\Http\Controllers\Web\WalletMovementController;
use App\Http\Controllers\Web\WalletTransferController;
use App\Http\Controllers\Web\WilayaController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/docs', function () {
    return response()->file(resource_path('views/docs.html'));
});

// Accounts feature hidden: uncomment to re-enable.
// Route::get('/import', [ImportController::class, 'show']);
// Route::post('/import', [ImportController::class, 'store']);

Route::prefix('v1')->middleware('api.key')->group(function () {

    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login'])->middleware('guest');
        Route::middleware(['auth:sanctum', 'client.type:web', 'user.active'])->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('me', [AuthController::class, 'me']);
            Route::put('update-profile', [AuthController::class, 'updateProfile']);
            Route::post('change-password', [AuthController::class, 'changePassword']);
        });
    });

    Route::middleware(['auth:sanctum','user.active'])->group(function () {
        // Accounts feature hidden: uncomment to re-enable.
        // Route::get('export/registrations', [AccountExportImportController::class, 'exportRegistrations']);
        // Route::get('export/cancellations', [AccountExportImportController::class, 'exportCancellations']);
        // Route::get('preview/registrations', [AccountExportImportController::class, 'previewRegistrations']);
        // Route::get('preview/cancellations', [AccountExportImportController::class, 'previewCancellations']);
        // Route::post('import', [AccountExportImportController::class, 'import']);
        Route::post('ccp/info', [CcpController::class, 'info']);
        Route::get('zakat', [ZakatController::class, 'index']);
        Route::get('stats/sales', [SaleStatsController::class, 'index']);
        Route::post('stats/sales', [SaleStatsController::class, 'live']);
        // Contract stats disabled while the contracts (installment sales) feature is hidden.
        // Route::get('stats/contracts', [ContractStatsController::class, 'index']);
        // Route::post('stats/contracts', [ContractStatsController::class, 'live']);
        Route::post('stats', [StatsController::class, 'index']);
    });

    Route::middleware(['auth:sanctum', 'client.type:web', 'user.active'])->group(function () {
        Route::post('device-tokens', [DeviceTokenController::class, 'register']);
        Route::delete('device-tokens', [DeviceTokenController::class, 'destroy']);
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('notifications/{notification}/read', [NotificationController::class, 'read']);
    });

    Route::middleware(['auth:sanctum', 'client.type:web', 'user.active'])->group(function () {
        Route::apiResource('users', UserController::class);
        Route::apiResource('roles', RoleController::class);
        Route::get('permissions', [PermissionController::class, 'index']);
        Route::apiResource('branches', BranchController::class);
        // Accounts feature hidden: uncomment to re-enable.
        // Route::apiResource('accounts', AccountController::class);
        // Route::apiResource('account-draw-locks', AccountDrawLockController::class)->only(['index', 'store']);
        Route::apiResource('wilayas', WilayaController::class);
        Route::apiResource('categories', CategoryController::class);
        Route::apiResource('brands', BrandController::class);
        Route::apiResource('types', TypeController::class);
        Route::apiResource('colors', ColorController::class);
        Route::apiResource('units', UnitController::class);
        Route::get('clients/delinquent', [ClientController::class, 'delinquent']);
        Route::get('clients/find/{keyword}', [ClientController::class, 'find']);
        Route::post('clients/{client}/documents', [ClientController::class, 'storeDocument']);
        Route::delete('clients/{client}/documents/{media}', [ClientController::class, 'destroyDocument']);
        Route::apiResource('clients', ClientController::class);
        Route::put('products/unit-conversions', [ProductController::class, 'updateUnitConversions']);
        Route::apiResource('products', ProductController::class);
        Route::apiResource('inventories', InventoryController::class);
        Route::get('inventory-movements', [InventoryMovementController::class, 'index']);
        Route::apiResource('wallets', WalletController::class);
        Route::post('wallets/{wallet}/deposit', [WalletController::class, 'deposit']);
        Route::post('wallets/{wallet}/withdraw', [WalletController::class, 'withdraw']);
        Route::apiResource('wallet-movements', WalletMovementController::class)->only(['index']);
        Route::apiResource('wallet-transfers', WalletTransferController::class)->only(['index', 'store', 'show', 'destroy']);
        Route::apiResource('suppliers', SupplierController::class);
        Route::apiResource('inventory-transfers', InventoryTransferController::class);
        Route::post('inventory-transfers/{inventory_transfer}/dispatch', [InventoryTransferController::class, 'dispatch']);
        Route::post('inventory-transfers/{inventory_transfer}/receive', [InventoryTransferController::class, 'receive']);
        Route::post('inventory-transfers/{inventory_transfer}/cancel', [InventoryTransferController::class, 'cancel']);
        Route::apiResource('purchases', PurchaseController::class);
        Route::post('purchases/{purchase}/receive', [PurchaseController::class, 'receive']);
        Route::post('purchases/{purchase}/cancel', [PurchaseController::class, 'cancel']);
        Route::apiResource('stocks', StockController::class)->except(['update']);
        Route::post('stocks/convert', [StockController::class, 'convert']);
        Route::apiResource('purchases.payments', PurchasePaymentController::class)->parameters(['payments' => 'purchase_payment'])->only(['index', 'store']);
        Route::post('purchases/{purchase}/payments/{purchase_payment}/cancel', [PurchasePaymentController::class, 'cancel']);
        Route::apiResource('purchase-returns', PurchaseReturnController::class)->parameters(['purchase-returns' => 'purchase_return']);
        Route::post('purchase-returns/{purchase_return}/approve', [PurchaseReturnController::class, 'approve']);
        Route::post('purchase-returns/{purchase_return}/cancel', [PurchaseReturnController::class, 'cancel']);

        Route::apiResource('restocks', RestockController::class);
        Route::post('restocks/{restock}/submit', [RestockController::class, 'submit']);
        Route::post('restocks/{restock}/cancel', [RestockController::class, 'cancel']);
        Route::post('restocks/{restock}/fulfill', [RestockController::class, 'fulfill']);

        Route::apiResource('sales', SaleController::class);
        Route::apiResource('sale-returns', SaleReturnController::class)->parameters(['sale-returns' => 'sale_return']);
        Route::post('sale-returns/{sale_return}/approve', [SaleReturnController::class, 'approve']);
        Route::post('sale-returns/{sale_return}/cancel', [SaleReturnController::class, 'cancel']);

        Route::apiResource('stocks.prices', PriceController::class);
        Route::apiResource('stocks.batches', BatchController::class);
        Route::apiResource('expirations', ExpirationController::class);
        Route::post('expirations/{expiration}/approve', [ExpirationController::class, 'approve']);

        // Contracts (installment sales) feature hidden: uncomment to re-enable.
        // Route::get('contracts/unprocessed', [ContractController::class, 'unprocessed']);
        // Route::get('contracts/delinquent', [ContractController::class, 'delinquent']);
        // Route::apiResource('contracts', ContractController::class)->only(['index', 'store', 'show', 'update']);
        // Route::post('contracts/{contract}/approve', [ContractController::class, 'approve']);
        // Route::post('contracts/{contract}/reject', [ContractController::class, 'reject']);
        // Route::post('contracts/{contract}/configure', [ContractController::class, 'configure']);
        // Route::post('contracts/{contract}/cancel', [ContractController::class, 'cancel']);
        // Route::post('contracts/{contract}/extend', [ContractController::class, 'extend']);

        // Route::apiResource('contracts.payments', ContractPaymentController::class)->parameters(['payments' => 'contract_payment'])->only(['index', 'store']);
        // Route::apiResource('installments', InstallmentController::class)->only(['index']);
        // Route::apiResource('subscriptions', SubscriptionController::class)->only(['index']);
        // Route::apiResource('draws', DrawController::class)->only(['index']);

        // Financial records hidden with the contracts (installment sales) feature.
        // Route::get('financial-records', [FinancialRecordController::class, 'index']);
        // Route::post('financial-records', [FinancialRecordController::class, 'store']);
        // Route::put('financial-records/{financial_record}', [FinancialRecordController::class, 'update']);
        // Route::delete('financial-records/{financial_record}', [FinancialRecordController::class, 'destroy']);

        Route::get('logs', [ActivityLogController::class, 'index']);

    });
});
