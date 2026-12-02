<?php

use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\UnitController;
use App\Http\Controllers\Admin\WebOrderController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\ProductionBatchController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPageController::class, 'home'])->name('public.home');
Route::get('/profil', fn () => view('public.profile'))->name('public.profile');
Route::get('/katalog', [PublicPageController::class, 'catalog'])->name('public.catalog');
Route::get('/pesan', [PublicPageController::class, 'orderCreate'])->name('public.order.create');
Route::post('/pesan', [PublicPageController::class, 'orderStore'])
    ->middleware('throttle:10,1')
    ->name('public.order.store');
Route::get('/pesan/{order}/berhasil', [PublicPageController::class, 'orderSuccess'])
    ->middleware('signed')
    ->name('public.order.success');
Route::get('/lacak-pesanan', [PublicPageController::class, 'orderTracking'])->name('public.order.track');
Route::post('/lacak-pesanan', [PublicPageController::class, 'trackOrder'])
    ->middleware('throttle:5,1')
    ->name('public.order.track.lookup');
Route::get('/bantuan', [PublicPageController::class, 'help'])->name('public.help');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::middleware('role:admin,operator')->prefix('pembelian-gabah')->name('purchases.')->group(function () {
        Route::get('/', [PurchaseController::class, 'index'])->name('index');
        Route::get('/create', [PurchaseController::class, 'create'])->name('create');
        Route::post('/', [PurchaseController::class, 'store'])->name('store');
        Route::get('/{purchase}', [PurchaseController::class, 'show'])->name('show');
        Route::post('/{purchase}/payments', [PurchaseController::class, 'storePayment'])->name('payments.store');
    });
    Route::middleware('role:admin,operator')->prefix('produksi')->name('productions.')->group(function () {
        Route::get('/', [ProductionBatchController::class, 'index'])->name('index');
        Route::get('/create', [ProductionBatchController::class, 'create'])->name('create');
        Route::post('/', [ProductionBatchController::class, 'store'])->name('store');
        Route::get('/{batch}', [ProductionBatchController::class, 'show'])->name('show');
    });
    Route::middleware('role:admin,operator')->prefix('stok')->name('stocks.')->group(function () {
        Route::get('/', [StockController::class, 'index'])->name('index');
        Route::post('/adjustments', [StockController::class, 'storeAdjustment'])->name('adjustments.store');
    });
    Route::middleware('role:admin,kasir')->prefix('penjualan')->name('sales.')->group(function () {
        Route::get('/', [SaleController::class, 'index'])->name('index');
        Route::get('/create', [SaleController::class, 'create'])->name('create');
        Route::post('/', [SaleController::class, 'store'])->name('store');
        Route::get('/{sale}', [SaleController::class, 'show'])->name('show');
        Route::post('/{sale}/payments', [SaleController::class, 'storePayment'])->name('payments.store');
    });
    Route::middleware('role:admin,kasir')->prefix('keuangan')->name('finance.')->group(function () {
        Route::get('/', [FinanceController::class, 'index'])->name('index');
        Route::post('/kas', [FinanceController::class, 'store'])->name('cash.store');
    });
    Route::middleware('role:admin,kasir')->prefix('pesanan-website')->name('admin.web-orders.')->group(function () {
        Route::get('/', [WebOrderController::class, 'index'])->name('index');
        Route::get('/{webOrder}', [WebOrderController::class, 'show'])->name('show');
        Route::put('/{webOrder}/status', [WebOrderController::class, 'updateStatus'])->name('status');
    });
    Route::middleware('role:admin')->prefix('laporan')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/cetak', [ReportController::class, 'print'])->name('print');
        Route::get('/export', [ReportController::class, 'export'])->name('export');
    });
    Route::middleware('can:manage-master-data')->prefix('administrasi')->name('admin.')->group(function () {
        Route::resource('suppliers', SupplierController::class)->except(['show']);
        Route::resource('customers', CustomerController::class)->except(['show']);
        Route::resource('units', UnitController::class)->except(['show']);
        Route::resource('products', ProductController::class)->except(['show']);
    });

});
