<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\BarangController;
use App\Http\Controllers\Admin\GudangController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\PenjualanController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return redirect()->route('auth');
});

Route::get('/404', function () {
    return view('pages.component.404');
})->name('404');

Route::controller(UserController::class)->group(function () {
    Route::get('/auth', 'index')->name('auth');
    Route::post('/auth/login', 'login')->name('auth.login');
    Route::get('/auth/logout', 'logout')->name('auth.logout');
});

Route::middleware('user')->group(function () {
    Route::controller(DashboardController::class)->group(function () {
        Route::get('/dashboard', 'index')->name('dashboard');
        Route::get('/dashboard/get-weeks', 'getWeeks')->name('dashboard.getWeeks');
    });

    Route::controller(UserController::class)->group(function () {
        Route::get('/super-admin', 'indexUser')->name('super-admin');
        Route::get('/super-admin/create', 'create')->name('super-admin.create');
        Route::get('/super-admin/edit/{user_id}', 'edit')->name('super-admin.edit');
        Route::post('/super-admin/store', 'store')->name('super-admin.store');
        Route::post('/super-admin/update/{user_id}', 'update')->name('super-admin.update');
    });

    Route::controller(BarangController::class)->group(function () {
        Route::get('/barang', 'index')->name('barang');
        Route::get('/barang/create', 'create')->name('barang.create');
        Route::get('/barang/edit/{brg_id}', 'edit')->name('barang.edit');
        Route::post('/barang/store', 'store')->name('barang.store');
        Route::post('/barang/update/{brg_id}', 'update')->name('barang.update');
        // Route::get('/', [BarangController::class, 'getSidebarData']);

        Route::get('/stok/mutasi-stok', 'indexMutasiStok')->name('mutasi-stok');
        Route::get('/stok/stok-harian', 'indexStok')->name('stok');
        Route::get('/stok/laporan', 'indexLaporan')->name('laporan');
    });

    Route::controller(GudangController::class)->group(function () {
        Route::get('/gudang', 'index')->name('gudang');
        Route::get('/gudang/create', 'create')->name('gudang.create');
        Route::get('/gudang/edit/{gudang_id}', 'edit')->name('gudang.edit');
        Route::post('/gudang/store', 'store')->name('gudang.store');
        Route::post('/gudang/update/{gudang_id}', 'update')->name('gudang.update');
    });


    Route::controller(SupplierController::class)->group(function () {
        Route::get('/supplier', 'index')->name('supplier');
        Route::get('/supplier/create', 'create')->name('supplier.create');
        Route::get('/supplier/edit/{supplier_id}', 'edit')->name('supplier.edit');
        Route::post('/supplier/store', 'store')->name('supplier.store');
        Route::post('/supplier/update/{supplier_id}', 'update')->name('supplier.update');
    });

    Route::controller(PenjualanController::class)->group(function () {
        Route::get('/penjualan-po/create', 'createPO')->name('penjualan.createPO');
        Route::post('/penjualan-po/store', 'storePO')->name('penjualan.storePO');
        Route::get('/penjualan-po/history', 'indexHistoryPO')->name('penjualan.indexHistoryPO');
        Route::get('/penjualan-po/history/edit/{no_po}', 'editHistoryPO')->name('penjualan.editHistoryPO');
        Route::post('/penjualan-po/history/update/{no_po}', 'updateHistoryPO')->name('penjualan.updateHistoryPO');
        Route::get('/penjualan-po/history/detail', 'detailHistoryPO')->name('penjualan.detailHistoryPO');
        Route::get('/penjualan-po/history/destroy/{no_po}', 'POdestroyHeader')->name('penjualan.POdestroyHeader');
        Route::get('/penjualan-po/history/edit/destroy/{no_po}', 'POdestroyDetail')->name('penjualan.POdestroyDetail');

        Route::get('/penjualan-sj/create', 'createSJ')->name('penjualan.createSJ');
        Route::post('/penjualan-sj/store', 'storeSJ')->name('penjualan.storeSJ');
        Route::get('/penjualan-sj/history', 'indexHistorySJ')->name('penjualan.indexHistorySJ');
        Route::get('/penjualan-sj/history/edit/{no_sj}', 'editHistorySJ')->name('penjualan.editHistorySJ');
        Route::post('/penjualan-sj/history/update/{no_sj}', 'updateHistorySJ')->name('penjualan.updateHistorySJ');
        Route::get('/penjualan-sj/history/detail', 'detailHistorySJ')->name('penjualan.detailHistorySJ');
        Route::get('/penjualan-sj/history/destroy/{no_sj}', 'SJdestroyHeader')->name('penjualan.SJdestroyHeader');
        Route::get('/penjualan-sj/history/edit/destroy/{no_sj}', 'SJdestroyDetail')->name('penjualan.SJdestroyDetail');
        Route::get('/penjualan-sj/exportPDF/{no_sj}', 'SJexportPDF')->name('penjualan.SJexportPDF');
        Route::get('/penjualan/tracking', 'trackingPO')->name('penjualan.trackingPO');

        Route::get('/penjualan-so/create', 'createSO')->name('penjualan.createSO');
        Route::post('/penjualan-so/store', 'storeSO')->name('penjualan.storeSO');
        Route::get('/penjualan-so/history', 'indexHistorySO')->name('penjualan.indexHistorySO');
        Route::get('/penjualan-so/history/detail', 'detailHistorySO')->name('penjualan.detailHistorySO');
        Route::get('/penjualan-so/history/destroy/{no_so}', 'SOdestroyHeader')->name('penjualan.SOdestroyHeader');
        Route::get('/penjualan-so/exportPDF/{no_so}', 'SOexportPDF')->name('penjualan.SOexportPDF');

        Route::get('/penjualan-invoice/create', 'createINV')->name('penjualan.createINV');
        Route::post('/penjualan-invoice/store', 'storeINV')->name('penjualan.storeINV');
        Route::get('/penjualan-invoice/history', 'indexHistoryINV')->name('penjualan.indexHistoryINV');
        Route::get('/penjualan-invoice/history/edit/{no_inv}', 'editHistoryINV')->name('penjualan.editHistoryINV');
        Route::post('penjualan-invoice/history/update/{no_inv}', 'updateHistoryINV')->name('penjualan.updateHistoryINV');
        Route::get('/penjualan-invoice/history/detail', 'detailHistoryINV')->name('penjualan.detailHistoryINV');
        Route::get('/penjualan-invoice/history/destroy/{no_inv}', 'INVdestroyHeader')->name('penjualan.INVdestroyHeader');
        Route::get('penjualan-invoice/history/edit/destroy/{no_inv}', 'INVdestroyDetail')->name('penjualan.INVdestroyDetail');
        Route::get('/penjualan-invoice/exportPDF/{no_inv}', 'INVexportPDF')->name('penjualan.INVexportPDF');
        Route::get('/penjualan-invoice/exportExcel', 'InvoiceExcel')->name('penjualan.InvoiceExcel');

        Route::get('/penjualan-tagihan/create', 'createTAGIH')->name('penjualan.createTAGIH');
        Route::post('/penjualan-tagihan/store', 'storeTAGIH')->name('penjualan.storeTAGIH');
        Route::get('/penjualan-tagihan/history', 'indexHistoryTAGIH')->name('penjualan.indexHistoryTAGIH');
        Route::get('/penjualan-tagihan/exportExcel', 'TagihanExcel')->name('penjualan.TagihanExcel');
        Route::get('/penjualan-tagihan/tagih/{no_inv}', 'INVtagih')->name('penjualan.INVtagih');
        Route::get('/penjualan-tagihan/lunas', 'TagihLunas')->name('penjualan.TagihLunas');
    });
});
