<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\BarangController;
use App\Http\Controllers\Admin\ClosingController;
use App\Http\Controllers\Admin\GudangController;
use App\Http\Controllers\Admin\MesinController;
use App\Http\Controllers\Admin\JenisMesinController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\TrTrmSupController;
use App\Http\Controllers\Admin\TrSpartController;
use App\Http\Controllers\Admin\KinerjaController;
use App\Http\Controllers\Admin\TrReqSKMController;
use App\Http\Controllers\Admin\TrKrmSKMController;
use App\Http\Controllers\Admin\TrKrmMsnController;
use App\Http\Controllers\Admin\TrMutasiController;
use App\Http\Controllers\Admin\PenjualanController;
use App\Http\Controllers\Admin\LogProdController;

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

Route::controller(UserController::class)->group(function () {
    Route::get('/auth', 'index')->name('auth');
    Route::post('/auth/login', 'login')->name('auth.login');
    Route::get('/auth/logout', 'logout')->name('auth.logout');
});

Route::middleware('user')->group(function () {
    Route::controller(DashboardController::class)->group(function () {
        Route::get('/dashboard', 'index')->name('dashboard');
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

        Route::get('/stok', 'indexStok')->name('stok');
    });

    Route::controller(GudangController::class)->group(function () {
        Route::get('/gudang', 'index')->name('gudang');
        Route::get('/gudang/create', 'create')->name('gudang.create');
        Route::get('/gudang/edit/{gudang_id}', 'edit')->name('gudang.edit');
        Route::post('/gudang/store', 'store')->name('gudang.store');
        Route::post('/gudang/update/{gudang_id}', 'update')->name('gudang.update');
    });

    Route::controller(MesinController::class)->group(function () {
        Route::get('/mesin', 'index')->name('mesin');
        Route::get('/mesin/create', 'create')->name('mesin.create');
        Route::get('/mesin/edit/{mesin_id}', 'edit')->name('mesin.edit');
        Route::post('/mesin/store', 'store')->name('mesin.store');
        Route::post('/mesin/update/{mesin_id}', 'update')->name('mesin.update');
    });

    Route::controller(JenisMesinController::class)->group(function () {
        Route::get('/jenis-mesin', 'index')->name('jenis-mesin');
        Route::get('/jenis-mesin/create', 'create')->name('jenis-mesin.create');
        Route::get('/jenis-mesin/edit/{jenis_id}', 'edit')->name('jenis-mesin.edit');
        Route::post('/jenis-mesin/store', 'store')->name('jenis-mesin.store');
        Route::post('/jenis-mesin/update/{jenis_id}', 'update')->name('jenis-mesin.update');
    });

    Route::controller(SupplierController::class)->group(function () {
        Route::get('/supplier', 'index')->name('supplier');
        Route::get('/supplier/create', 'create')->name('supplier.create');
        Route::get('/supplier/edit/{supplier_id}', 'edit')->name('supplier.edit');
        Route::post('/supplier/store', 'store')->name('supplier.store');
        Route::post('/supplier/update/{supplier_id}', 'update')->name('supplier.update');
    });


    Route::controller(KinerjaController::class)->group(function () {
        Route::get('/kinerja-minggu', 'index')->name('kinerja-minggu');
        Route::get('/kinerja-minggu/create', 'create')->name('kinerja-minggu.create');
        Route::get('/kinerja-minggu/edit/{supplier_id}', 'edit')->name('kinerja-minggu.edit');
        Route::post('/kinerja-minggu/store', 'store')->name('kinerja-minggu.store');
        Route::post('/kinerj-minggu/update/', 'update')->name('kinerja-minggu.update');

        Route::get('/kinerja-hari', 'indexhari')->name('kinerja-hari');
        Route::get('/kinerja-hari/create', 'createhari')->name('kinerja-hari.create');
        Route::post('/kinerja-hari/store', 'storehari')->name('kinerja-hari.store');
        Route::get('/kinerja-hari/detail/', 'detailhari')->name('kinerja-hari.detail');
        Route::post('/kinerj-hari/update/', 'updatehari')->name('kinerja-hari.update');

        Route::get('/kinerja-shift', 'indexshift')->name('kinerja-shift');
        Route::get('/kinerja-shift/create', 'createshift')->name('kinerja-shift.create');
        Route::post('/kinerja-shift/store', 'storeshift')->name('kinerja-shift.store');
        Route::get('/kinerja-shift/detail/', 'detailshift')->name('kinerja-shift.detail');
        Route::post('/kinerj-shift/update/', 'updateshift')->name('kinerja-shift.update');

        Route::get('/kinerja-mesin', 'indexmesin')->name('kinerja-mesin');
        Route::get('/kinerja-mesin/create', 'createmesin')->name('kinerja-mesin.create');
        Route::post('/kinerja-mesin/store', 'storemesin')->name('kinerja-mesin.store');
        Route::get('/kinerja-mesin/detail/', 'detailmesin')->name('kinerja-mesin.detail');
        Route::post('/kinerj-mesin/update/', 'updatemesin')->name('kinerja-mesin.update');
    });

    Route::controller(ClosingController::class)->group(function () {
        Route::get('/closing-mesin', 'index')->name('closing-mesin');
        Route::get('/closing-mesin/create', 'create')->name('closing-mesin.create');
        Route::post('/closing-mesin/store', 'store')->name('closing-mesin.store');
        Route::post('/closing-mesin/store-hlp', 'storeHlp')->name('closing-mesin.storeHlp');
        Route::get('/closing-mesin/edit', 'edit')->name('closing-mesin.edit');
        Route::get('/closing-mesin/edit-hlp', 'editHlp')->name('closing-mesin.editHlp');
        Route::post('/closing-mesin/update', 'update')->name('closing-mesin.update');
        Route::post('/closing-mesin/update-hlp', 'updateHlp')->name('closing-mesin.updateHlp');
        Route::get('/closing-mesin/detail', 'detail')->name('closing-mesin.detail');
        Route::get('/closing-mesin/detail-hlp', 'detailHlp')->name('closing-mesin.detailHlp');
    });

    Route::controller(LogProdController::class)->group(function () {
        Route::get('/log-produksi', 'index')->name('log-produksi');
        Route::get('/log-produksi/create', 'create')->name('log-produksi.create');
        Route::post('/log-produksi/store', 'store')->name('log-produksi.store');
        Route::get('/log-produksi/edit', 'edit')->name('log-produksi.edit');
        Route::post('/log-produksi/update', 'update')->name('log-produksi.update');
        Route::get('/log-produksi/detail', 'detail')->name('log-produksi.detail');
    });

    Route::controller(TrReqSKMController::class)->group(function () {
        Route::get('/permintaan-skm', 'index')->name('permintaan-skm');
        Route::get('/permintaan-skm/detail', 'detail')->name('permintaan-skm.detail');
        Route::get('/permintaan-skm/create', 'create')->name('permintaan-skm.create');
        Route::post('/permintaan-skm/store', 'store')->name('permintaan-skm.store');
        Route::get('/permintaan-skm/edit/{no_reqskm}', 'edit')->name('permintaan-skm.edit');
        Route::post('/permintaan-skm/update/{no_reqskm}', 'update')->name('permintaan-skm.update');
        Route::get('/permintaan-skm/history', 'indexHistory')->name('permintaan-skm.history');
        Route::get('/permintaan-skm/history/detail', 'detailHistory')->name('permintaan-skm.detailHistory');

        Route::get('/penerimaan-barang', 'indexTerima')->name('penerimaan-barang');
        Route::get('/penerimaan-barang/create/{no_krmskm}', 'createTerima')->name('penerimaan-barang.create');
        Route::post('/penerimaan-barang/store', 'storeTerima')->name('penerimaan-barang.store');
        Route::get('/penerimaan-barang/detail', 'terimaDetail')->name('penerimaan-barang.terimaDetail');
        Route::get('/penerimaan-barang/history', 'indexTerimaHistory')->name('penerimaan-barang.history');
        Route::get('/penerimaan-barang/history/detail', 'detailTerimaHistory')->name('penerimaan-barang.detailHistory');
    });

    Route::controller(TrKrmSKMController::class)->group(function () {
        Route::get('/pengiriman-gudang-utama', 'index')->name('pengiriman-gudang-utama');
        Route::get('/pengiriman-gudang-utama/create/{no_reqskm}', 'create')->name('pengiriman-gudang-utama.create');
        Route::post('/pengiriman-gudang-utama/store', 'store')->name('pengiriman-gudang-utama.store');
        Route::get('/pengiriman-gudang-utama/detail', 'detail')->name('pengiriman-gudang-utama.detail');
        Route::get('/pengiriman-gudang-utama/edit/{no_krmskm}', 'edit')->name('pengiriman-gudang-utama.edit');
        Route::post('/pengiriman-gudang-utama/update/{no_krmskm}', 'update')->name('pengiriman-gudang-utama.update');
        Route::get('/pengiriman-gudang-utama/history', 'indexHistory')->name('pengiriman-gudang-utama.history');
        Route::get('/pengiriman-gudang-utama/history/detail', 'detailHistory')->name('pengiriman-gudang-utama.detailHistory');
    });

    Route::controller(TrKrmMsnController::class)->group(function () {
        Route::get('/pengiriman-skm', 'index')->name('pengiriman-skm');
        Route::get('/pengiriman-skm/detail', 'Detail')->name('pengiriman-skm.Detail');
        Route::get('/pengiriman-skm/create', 'create')->name('pengiriman-skm.create');
        Route::post('/pengiriman-skm/store', 'store')->name('pengiriman-skm.store');
        Route::get('/pengiriman-skm/edit/{no_krmmsn}', 'edit')->name('pengiriman-skm.edit');
        Route::post('/pengiriman-skm/update/{no_krmmsn}', 'update')->name('pengiriman-skm.update');
        Route::get('/pengiriman-skm/history', 'indexHistory')->name('pengiriman-skm.history');
        Route::get('/pengiriman-skm/history/detail', 'DetailHistory')->name('pengiriman-skm.DetailHistory');
    });

    Route::controller(TrMutasiController::class)->group(function () {
        Route::get('/return-barang', 'index')->name('return-barang');
        Route::get('/return-barang/create', 'create')->name('return-barang.create');
        Route::post('/return-barang/store', 'store')->name('return-barang.store');
        Route::get('/return-barang/detail', 'detail')->name('return-barang.detail');
        Route::get('/return-barang/edit/{mutasi_id}', 'edit')->name('return-barang.edit');
        Route::post('/return-barang/update/{mutasi_id}', 'update')->name('return-barang.update');

        Route::get('/pengiriman-batangan/create', 'createBTG')->name('pengiriman-batangan.create');
        Route::post('/pengiriman-batangan/store', 'storeBTG')->name('pengiriman-batangan.store');
        Route::get('/pengiriman-batangan/history', 'indexBTG')->name('pengiriman-batangan.indexBTG');
        Route::get('/pengiriman-batangan/history/edit/{mutasi_id}', 'editBTG')->name('pengiriman-batangan.editBTG');
        Route::post('/pengiriman-batangan/history/update/{mutasi_id}', 'updateBTG')->name('pengiriman-batangan.updateBTG');
        Route::get('/pengiriman-batangan/history/detail', 'detailBTG')->name('pengiriman-batangan.detailBTG');

        Route::get('/pengiriman-bjsk/create', 'createBJSK')->name('pengiriman-bjsk.create');
        Route::post('/pengiriman-bjsk/store', 'storeBJSK')->name('pengiriman-bjsk.store');
        Route::get('/pengiriman-bjsk/history', 'indexBJSK')->name('pengiriman-bjsk.indexBJSK');
        Route::get('/pengiriman-bjsk/history/edit/{mutasi_id}', 'editBJSK')->name('pengiriman-bjsk.editBJSK');
        Route::post('/pengiriman-bjsk/history/update/{mutasi_id}', 'updateBJSK')->name('pengiriman-bjsk.updateBJSK');
        Route::get('/pengiriman-bjsk/history/detail', 'detailBJSK')->name('pengiriman-bjsk.detailBJSK');
    });


    Route::controller(TrTrmSupController::class)->group(function () {
        Route::get('/penerimaan-supplier/create', 'create')->name('penerimaan-supplier.create');
        Route::post('/penerimaan-supplier/store', 'store')->name('penerimaan-supplier.store');
        Route::get('/penerimaan-supplier/history', 'indexHistory')->name('penerimaan-supplier.indexHistory');
        Route::get('/penerimaan-supplier/history/edit/{no_trm}', 'editHistory')->name('penerimaan-supplier.editHistory');
        Route::post('/penerimaan-supplier/history/update/{no_trm}', 'updateHistory')->name('penerimaan-supplier.updateHistory');
        Route::get('/penerimaan-supplier/history/detail', 'detailHistory')->name('penerimaan-supplier.detailHistory');
        Route::get('/penjualan/exportPDF/history/{no_trm}', 'exportPDF')->name('penerimaan-supplier.exportPDF');
    });

    Route::controller(TrSpartController::class)->group(function () {
        Route::get('/pemakaian-sparepart', 'index')->name('pemakaian-sparepart');
        Route::get('/pemakaian-sparepart/create', 'create')->name('pemakaian-sparepart.create');
        Route::post('/pemakaian-sparepart/store', 'store')->name('pemakaian-sparepart.store');
        Route::get('/pemakaian-sparepart/edit/{no_spart}', 'edit')->name('pemakaian-sparepart.edit');
        Route::post('/pemakaian-sparepart/update/{no_spart}', 'update')->name('pemakaian-sparepart.update');
        Route::get('/pemakaian-sparepart/detail', 'detail')->name('pemakaian-sparepart.detail');
    });

    Route::controller(PenjualanController::class)->group(function () {
        Route::get('/penjualan/create', 'create')->name('penjualan.create');
        Route::post('/penjualan/store', 'store')->name('penjualan.store');
        Route::get('/penjualan/history', 'indexHistory')->name('penjualan.indexHistory');
        Route::get('/penjualan/history/edit/{no_sj}', 'editHistory')->name('penjualan.editHistory');
        Route::post('/penjualan/history/update/{no_sj}', 'updateHistory')->name('penjualan.updateHistory');
        Route::get('/penjualan/history/detail', 'detailHistory')->name('penjualan.detailHistory');
        Route::get('/penjualan/exportPDF/{no_sj}', 'exportPDF')->name('penjualan.exportPDF');
    });
});
