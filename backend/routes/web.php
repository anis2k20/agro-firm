<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BreedController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\CustomerPortalAccountController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\FeedingController;
use App\Http\Controllers\Admin\TreatmentController;
use App\Http\Controllers\Admin\VaccineScheduleController;
use App\Http\Controllers\Admin\WaterLogController;
use App\Http\Controllers\Admin\ItemController;
use App\Http\Controllers\Admin\LivestockUnitController;
use App\Http\Controllers\Admin\LocaleController;
use App\Http\Controllers\Admin\PondController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductionController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\PurchaseController;
use App\Http\Controllers\Admin\SaleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\ShedController;
use App\Http\Controllers\Admin\SpeciesController;
use App\Http\Controllers\Admin\StockController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\SaleReturnController;
use App\Http\Controllers\Admin\VoucherController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('users')->name('users.')->middleware('permission:users.view')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/create', [UserController::class, 'create'])
            ->middleware('permission:users.create')
            ->name('create');
        Route::post('/', [UserController::class, 'store'])
            ->middleware('permission:users.create')
            ->name('store');
        Route::get('/{user}/edit', [UserController::class, 'edit'])
            ->middleware('permission:users.update')
            ->name('edit');
        Route::match(['put', 'patch'], '/{user}', [UserController::class, 'update'])
            ->middleware('permission:users.update')
            ->name('update');
        Route::delete('/{user}', [UserController::class, 'destroy'])
            ->middleware('permission:users.delete')
            ->name('destroy');
    });

    Route::get('/settings', [SettingsController::class, 'edit'])
        ->middleware('permission:settings.view')
        ->name('settings.edit');
    Route::put('/settings', [SettingsController::class, 'update'])
        ->middleware('permission:settings.update')
        ->name('settings.update');

    Route::get('/activity-log', [ActivityLogController::class, 'index'])
        ->middleware('permission:activity_log.view')
        ->name('activity-log.index');

    Route::prefix('species')->name('species.')->middleware('permission:species.view')->group(function () {
        Route::get('/', [SpeciesController::class, 'index'])->name('index');
        Route::get('/create', [SpeciesController::class, 'create'])
            ->middleware('permission:species.create')
            ->name('create');
        Route::post('/', [SpeciesController::class, 'store'])
            ->middleware('permission:species.create')
            ->name('store');
        Route::get('/{species}/edit', [SpeciesController::class, 'edit'])
            ->middleware('permission:species.update')
            ->name('edit');
        Route::match(['put', 'patch'], '/{species}', [SpeciesController::class, 'update'])
            ->middleware('permission:species.update')
            ->name('update');
        Route::delete('/{species}', [SpeciesController::class, 'destroy'])
            ->middleware('permission:species.delete')
            ->name('destroy');
    });

    Route::prefix('breeds')->name('breeds.')->middleware('permission:breeds.view')->group(function () {
        Route::get('/', [BreedController::class, 'index'])->name('index');
        Route::get('/create', [BreedController::class, 'create'])
            ->middleware('permission:breeds.create')
            ->name('create');
        Route::post('/', [BreedController::class, 'store'])
            ->middleware('permission:breeds.create')
            ->name('store');
        Route::get('/{breed}/edit', [BreedController::class, 'edit'])
            ->middleware('permission:breeds.update')
            ->name('edit');
        Route::match(['put', 'patch'], '/{breed}', [BreedController::class, 'update'])
            ->middleware('permission:breeds.update')
            ->name('update');
        Route::delete('/{breed}', [BreedController::class, 'destroy'])
            ->middleware('permission:breeds.delete')
            ->name('destroy');
    });

    Route::prefix('sheds')->name('sheds.')->middleware('permission:sheds.view')->group(function () {
        Route::get('/', [ShedController::class, 'index'])->name('index');
        Route::get('/create', [ShedController::class, 'create'])
            ->middleware('permission:sheds.create')
            ->name('create');
        Route::post('/', [ShedController::class, 'store'])
            ->middleware('permission:sheds.create')
            ->name('store');
        Route::get('/{shed}/edit', [ShedController::class, 'edit'])
            ->middleware('permission:sheds.update')
            ->name('edit');
        Route::match(['put', 'patch'], '/{shed}', [ShedController::class, 'update'])
            ->middleware('permission:sheds.update')
            ->name('update');
        Route::delete('/{shed}', [ShedController::class, 'destroy'])
            ->middleware('permission:sheds.delete')
            ->name('destroy');
    });

    Route::prefix('ponds')->name('ponds.')->middleware('permission:ponds.view')->group(function () {
        Route::get('/', [PondController::class, 'index'])->name('index');
        Route::get('/create', [PondController::class, 'create'])
            ->middleware('permission:ponds.create')
            ->name('create');
        Route::post('/', [PondController::class, 'store'])
            ->middleware('permission:ponds.create')
            ->name('store');
        Route::get('/{pond}/edit', [PondController::class, 'edit'])
            ->middleware('permission:ponds.update')
            ->name('edit');
        Route::match(['put', 'patch'], '/{pond}', [PondController::class, 'update'])
            ->middleware('permission:ponds.update')
            ->name('update');
        Route::delete('/{pond}', [PondController::class, 'destroy'])
            ->middleware('permission:ponds.delete')
            ->name('destroy');
    });

    Route::prefix('suppliers')->name('suppliers.')->middleware('permission:suppliers.view')->group(function () {
        Route::get('/', [SupplierController::class, 'index'])->name('index');
        Route::get('/create', [SupplierController::class, 'create'])
            ->middleware('permission:suppliers.create')
            ->name('create');
        Route::post('/', [SupplierController::class, 'store'])
            ->middleware('permission:suppliers.create')
            ->name('store');
        Route::get('/{supplier}/edit', [SupplierController::class, 'edit'])
            ->middleware('permission:suppliers.update')
            ->name('edit');
        Route::match(['put', 'patch'], '/{supplier}', [SupplierController::class, 'update'])
            ->middleware('permission:suppliers.update')
            ->name('update');
        Route::delete('/{supplier}', [SupplierController::class, 'destroy'])
            ->middleware('permission:suppliers.delete')
            ->name('destroy');
    });

    Route::prefix('items')->name('items.')->middleware('permission:items.view')->group(function () {
        Route::get('/', [ItemController::class, 'index'])->name('index');
        Route::get('/create', [ItemController::class, 'create'])
            ->middleware('permission:items.create')
            ->name('create');
        Route::post('/', [ItemController::class, 'store'])
            ->middleware('permission:items.create')
            ->name('store');
        Route::get('/{item}/edit', [ItemController::class, 'edit'])
            ->middleware('permission:items.update')
            ->name('edit');
        Route::match(['put', 'patch'], '/{item}', [ItemController::class, 'update'])
            ->middleware('permission:items.update')
            ->name('update');
        Route::delete('/{item}', [ItemController::class, 'destroy'])
            ->middleware('permission:items.delete')
            ->name('destroy');
    });

    Route::prefix('products')->name('products.')->middleware('permission:products.view')->group(function () {
        Route::get('/', [ProductController::class, 'index'])->name('index');
        Route::get('/create', [ProductController::class, 'create'])
            ->middleware('permission:products.create')
            ->name('create');
        Route::post('/', [ProductController::class, 'store'])
            ->middleware('permission:products.create')
            ->name('store');
        Route::get('/{product}/edit', [ProductController::class, 'edit'])
            ->middleware('permission:products.update')
            ->name('edit');
        Route::match(['put', 'patch'], '/{product}', [ProductController::class, 'update'])
            ->middleware('permission:products.update')
            ->name('update');
        Route::delete('/{product}', [ProductController::class, 'destroy'])
            ->middleware('permission:products.delete')
            ->name('destroy');
    });

    Route::prefix('livestock-units')->name('livestock-units.')->middleware('permission:livestock_units.view')->group(function () {
        Route::get('/', [LivestockUnitController::class, 'index'])->name('index');
        Route::get('/create', [LivestockUnitController::class, 'create'])
            ->middleware('permission:livestock_units.manage')
            ->name('create');
        Route::post('/', [LivestockUnitController::class, 'store'])
            ->middleware('permission:livestock_units.manage')
            ->name('store');
        Route::get('/{livestockUnit}', [LivestockUnitController::class, 'show'])->name('show');
        Route::post('/{livestockUnit}/events', [LivestockUnitController::class, 'storeEvent'])
            ->name('events.store');
        Route::post('/{livestockUnit}/events/{unitEvent}/void', [LivestockUnitController::class, 'voidEvent'])
            ->middleware('permission:rows.void')
            ->name('events.void');
        Route::post('/{livestockUnit}/close', [LivestockUnitController::class, 'close'])
            ->middleware('permission:livestock_units.manage')
            ->name('close');
    });

    Route::get('/stock', [StockController::class, 'index'])
        ->middleware('permission:stock.view')
        ->name('stock.index');

    Route::prefix('purchases')->name('purchases.')->middleware('permission:purchases.view')->group(function () {
        Route::get('/', [PurchaseController::class, 'index'])->name('index');
        Route::get('/create', [PurchaseController::class, 'create'])
            ->middleware('permission:purchases.manage')
            ->name('create');
        Route::post('/', [PurchaseController::class, 'store'])
            ->middleware('permission:purchases.manage')
            ->name('store');
        Route::get('/{purchase}', [PurchaseController::class, 'show'])->name('show');
        Route::post('/{purchase}/void', [PurchaseController::class, 'void'])
            ->middleware('permission:rows.void')
            ->name('void');
    });

    Route::prefix('feedings')->name('feedings.')->middleware('permission:feedings.view')->group(function () {
        Route::get('/', [FeedingController::class, 'index'])->name('index');
        Route::post('/', [FeedingController::class, 'store'])
            ->middleware('permission:feedings.manage')
            ->name('store');
        Route::post('/{feeding}/void', [FeedingController::class, 'void'])
            ->middleware('permission:rows.void')
            ->name('void');
    });

    Route::prefix('treatments')->name('treatments.')->middleware('permission:treatments.view')->group(function () {
        Route::get('/', [TreatmentController::class, 'index'])->name('index');
        Route::post('/', [TreatmentController::class, 'store'])
            ->middleware('permission:treatments.manage')
            ->name('store');
        Route::post('/{treatment}/void', [TreatmentController::class, 'void'])
            ->middleware('permission:rows.void')
            ->name('void');
    });

    Route::prefix('vaccine-schedules')->name('vaccine-schedules.')->middleware('permission:treatments.view')->group(function () {
        Route::get('/', [VaccineScheduleController::class, 'index'])->name('index');
        Route::post('/', [VaccineScheduleController::class, 'store'])
            ->middleware('permission:treatments.manage')
            ->name('store');
        Route::post('/{vaccineSchedule}/status', [VaccineScheduleController::class, 'updateStatus'])
            ->middleware('permission:treatments.manage')
            ->name('status');
    });

    Route::prefix('expenses')->name('expenses.')->middleware('permission:expenses.view')->group(function () {
        Route::get('/', [ExpenseController::class, 'index'])->name('index');
        Route::get('/create', [ExpenseController::class, 'create'])
            ->middleware('permission:expenses.manage')
            ->name('create');
        Route::post('/', [ExpenseController::class, 'store'])
            ->middleware('permission:expenses.manage')
            ->name('store');
        Route::post('/{expense}/void', [ExpenseController::class, 'void'])
            ->middleware('permission:rows.void')
            ->name('void');
    });

    Route::prefix('water-logs')->name('water-logs.')->middleware('permission:water_logs.view')->group(function () {
        Route::get('/', [WaterLogController::class, 'index'])->name('index');
        Route::post('/', [WaterLogController::class, 'store'])
            ->middleware('permission:water_logs.manage')
            ->name('store');
    });

    Route::prefix('productions')->name('productions.')->middleware('permission:productions.view')->group(function () {
        Route::get('/', [ProductionController::class, 'index'])->name('index');
        Route::post('/', [ProductionController::class, 'store'])
            ->middleware('permission:productions.manage')
            ->name('store');
        Route::post('/{production}/void', [ProductionController::class, 'void'])
            ->middleware('permission:rows.void')
            ->name('void');
    });

    Route::prefix('customers')->name('customers.')->middleware('permission:customers.view')->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->name('index');
        Route::get('/create', [CustomerController::class, 'create'])
            ->middleware('permission:customers.manage')
            ->name('create');
        Route::post('/', [CustomerController::class, 'store'])
            ->middleware('permission:customers.manage')
            ->name('store');
        Route::get('/{customer}', [CustomerController::class, 'show'])
            ->name('show');
        Route::post('/{customer}/portal-account', [CustomerPortalAccountController::class, 'store'])
            ->name('portal-account.store');
        Route::post('/{customer}/portal-account/reset', [CustomerPortalAccountController::class, 'reset'])
            ->name('portal-account.reset');
        Route::post('/{customer}/collect-due', [CustomerController::class, 'collectDue'])
            ->middleware('permission:dues.collect')
            ->name('collect-due');
        Route::post('/{customer}/ledger-adjustments', [CustomerController::class, 'adjustLedger'])
            ->middleware('permission:ledger.adjust')
            ->name('ledger-adjustments.store');
        Route::get('/{customer}/edit', [CustomerController::class, 'edit'])
            ->middleware('permission:customers.manage')
            ->name('edit');
        Route::match(['put', 'patch'], '/{customer}', [CustomerController::class, 'update'])
            ->middleware('permission:customers.manage')
            ->name('update');
        Route::delete('/{customer}', [CustomerController::class, 'destroy'])
            ->middleware('permission:customers.manage')
            ->name('destroy');
    });

    Route::prefix('sales')->name('sales.')->middleware('permission:sales.view')->group(function () {
        Route::get('/', [SaleController::class, 'index'])->name('index');
        Route::get('/create', [SaleController::class, 'create'])
            ->middleware('permission:sales.create')
            ->name('create');
        Route::post('/', [SaleController::class, 'store'])
            ->middleware('permission:sales.create')
            ->name('store');
        Route::get('/{sale}', [SaleController::class, 'show'])->name('show');
        Route::get('/{sale}/print', [SaleController::class, 'print'])
            ->middleware('permission:sales.print')
            ->name('print');
        Route::get('/{sale}/receipt.pdf', [SaleController::class, 'receiptPdf'])
            ->middleware('permission:sales.print')
            ->name('receipt.pdf');
        Route::post('/{sale}/cancel', [SaleController::class, 'cancel'])
            ->middleware('permission:sales.cancel')
            ->name('cancel');
        Route::get('/{sale}/returns/create', [SaleReturnController::class, 'create'])
            ->middleware('permission:returns.create')
            ->name('returns.create');
        Route::post('/{sale}/returns', [SaleReturnController::class, 'store'])
            ->middleware('permission:returns.create')
            ->name('returns.store');
    });

    Route::prefix('vouchers')->name('vouchers.')->middleware('permission:vouchers.view')->group(function () {
        Route::get('/', [VoucherController::class, 'index'])->name('index');
        Route::get('/create', [VoucherController::class, 'create'])
            ->middleware('permission:vouchers.issue')
            ->name('create');
        Route::post('/', [VoucherController::class, 'store'])
            ->middleware('permission:vouchers.issue')
            ->name('store');
        Route::get('/{voucher}', [VoucherController::class, 'show'])->name('show');
        Route::post('/{voucher}/cancel', [VoucherController::class, 'cancel'])
            ->middleware('permission:vouchers.issue')
            ->name('cancel');
    });

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/export/{type}', [ReportController::class, 'export'])
            ->where('type', 'units|sectors|farm|usage|fcr|mortality|dues|sales|stock')
            ->name('export');
        Route::middleware('permission:reports.profit')->group(function () {
            Route::get('/units', [ReportController::class, 'units'])->name('units');
            Route::get('/sectors', [ReportController::class, 'sectors'])->name('sectors');
            Route::get('/farm', [ReportController::class, 'farm'])->name('farm');
            Route::get('/fcr', [ReportController::class, 'fcr'])->name('fcr');
            Route::get('/dues', [ReportController::class, 'dues'])->name('dues');
            Route::get('/sales', [ReportController::class, 'sales'])->name('sales');
        });
        Route::middleware('permission:reports.operational')->group(function () {
            Route::get('/usage', [ReportController::class, 'usage'])->name('usage');
            Route::get('/mortality', [ReportController::class, 'mortality'])->name('mortality');
            Route::get('/stock', [ReportController::class, 'stock'])->name('stock');
        });
    });
});
