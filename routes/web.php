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
        Route::get('/log-produksi/create', 'create')->name('log-produksi.create');
        Route::post('/log-produksi/store', 'store')->name('log-produksi.store');
        Route::get('/log-produksi/history', 'indexHistory')->name('log-produksi.indexHistory');
        Route::get('/log-produksi/detail', 'detailHistory')->name('log-produksi.detailHistory');
        Route::get('/log-produksi/history/edit', 'editHistory')->name('log-produksi.editHistory');
        Route::post('/log-produksi/history/update', 'updateHistory')->name('log-produksi.updateHistory');
    });

    Route::controller(TrReqSKMController::class)->group(function () {
        Route::get('/permintaan-skm/create', 'create')->name('permintaan-skm.create');
        Route::post('/permintaan-skm/store', 'store')->name('permintaan-skm.store');
        Route::get('/permintaan-skm/history/edit/{no_reqskm}', 'editHistory')->name('permintaan-skm.editHistory');
        Route::get('/permintaan-skm/history/get-new-items', 'getNewItems')->name('permintaan-skm.getNewItems');
        Route::post('/permintaan-skm/history/update/{no_reqskm}', 'updateHistory')->name('permintaan-skm.updateHistory');
        Route::get('/permintaan-skm/history', 'indexHistory')->name('permintaan-skm.indexHistory');
        Route::get('/permintaan-skm/history/detail', 'detailHistory')->name('permintaan-skm.detailHistory');
        Route::get('/permintaan-skm/history/destroy/{no_reqskm}', 'destroyHeader')->name('permintaan-skm.destroyHeader');
        Route::get('/permintaan-skm/history/edit/destroy/{no_reqskm}', 'destroyDetail')->name('permintaan-skm.destroyDetail');

        Route::get('/penerimaan-barang', 'indexTerima')->name('penerimaan-barang.indexTerima');
        Route::get('/penerimaan-barang/detail', 'detailTerima')->name('penerimaan-barang.detailTerima');
        Route::get('/penerimaan-barang/create/{no_krmskm}', 'createTerima')->name('penerimaan-barang.createTerima');
        Route::post('/penerimaan-barang/store', 'storeTerima')->name('penerimaan-barang.storeTerima');
        Route::get('/penerimaan-barang/history', 'indexTerimaHistory')->name('penerimaan-barang.indexTerimaHistory');
        Route::get('/penerimaan-barang/history/detail', 'detailTerimaHistory')->name('penerimaan-barang.detailTerimaHistory');
    });

    Route::controller(TrKrmSKMController::class)->group(function () {
        Route::get('/pengiriman-gudang-utama', 'indexKRMSKM')->name('pengiriman-gudang-utama.indexKRMSKM');
        Route::get('/pengiriman-gudang-utama/detail', 'detailKRMSKM')->name('pengiriman-gudang-utama.detailKRMSKM');
        Route::get('/pengiriman-gudang-utama/create/{no_reqskm}', 'create')->name('pengiriman-gudang-utama.create');
        Route::post('/pengiriman-gudang-utama/store', 'store')->name('pengiriman-gudang-utama.store');
        Route::get('/pengiriman-gudang-utama/history', 'indexHistory')->name('pengiriman-gudang-utama.indexHistory');
        Route::get('/pengiriman-gudang-utama/history/detail', 'detailHistory')->name('pengiriman-gudang-utama.detailHistory');
        Route::get('/pengiriman-gudang-utama/history/edit/{no_krmskm}', 'editHistory')->name('pengiriman-gudang-utama.editHistory');
        Route::post('/pengiriman-gudang-utama/history/update/{no_krmskm}', 'updateHistory')->name('pengiriman-gudang-utama.updateHistory');
        Route::get('/pengiriman-gudang-utama/history/destroy/{no_krmskm}', 'destroyHeader')->name('pengiriman-gudang-utama.destroyHeader');
    });

    Route::controller(TrMutasiController::class)->group(function () {
        Route::get('/pengiriman-skm/create', 'createKRMMSN')->name('pengiriman-skm.createKRMMSN');
        Route::post('/pengiriman-skm/store', 'storeKRMMSN')->name('pengiriman-skm.storeKRMMSN');
        Route::get('/pengiriman-skm/history', 'indexKRMMSN')->name('pengiriman-skm.indexKRMMSN');
        Route::get('/pengiriman-skm/history/detail', 'detailKRMMSN')->name('pengiriman-skm.detailKRMMSN');
        Route::get('/pengiriman-skm/history/edit/{mutasi_id}', 'editKRMMSN')->name('pengiriman-skm.editKRMMSN');
        Route::post('/pengiriman-skm/history/update/{mutasi_id}', 'updateKRMMSN')->name('pengiriman-skm.updateKRMMSN');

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

        Route::get('/return-barang', 'index')->name('return-barang');
        Route::get('/return-barang/create', 'create')->name('return-barang.create');
        Route::post('/return-barang/store', 'store')->name('return-barang.store');
        Route::get('/return-barang/detail', 'detail')->name('return-barang.detail');
        Route::get('/return-barang/edit/{mutasi_id}', 'edit')->name('return-barang.edit');
        Route::post('/return-barang/update/{mutasi_id}', 'update')->name('return-barang.update');
    });


    Route::controller(TrTrmSupController::class)->group(function () {
        Route::get('/penerimaan-supplier/create', 'create')->name('penerimaan-supplier.create');
        Route::post('/penerimaan-supplier/store', 'store')->name('penerimaan-supplier.store');
        Route::get('/penerimaan-supplier/history', 'indexHistory')->name('penerimaan-supplier.indexHistory');
        Route::get('/penerimaan-supplier/history/edit/{no_trm}', 'editHistory')->name('penerimaan-supplier.editHistory');
        Route::post('/penerimaan-supplier/history/update/{no_trm}', 'updateHistory')->name('penerimaan-supplier.updateHistory');
        Route::get('/penerimaan-supplier/history/detail', 'detailHistory')->name('penerimaan-supplier.detailHistory');
        Route::get('/penerimaan-supplier/history/destroy/{no_trm}', 'destroyHeader')->name('penerimaan-supplier.destroyHeader');
        Route::get('/penerimaan-supplier/history/edit/destroy/{no_trm}', 'destroyDetail')->name('penerimaan-supplier.destroyDetail');
        Route::get('/penjualan/exportPDF/history/{no_trm}', 'exportPDF')->name('penerimaan-supplier.exportPDF');
    });

    Route::controller(TrSpartController::class)->group(function () {
        Route::get('/pemakaian-sparepart/create', 'create')->name('pemakaian-sparepart.create');
        Route::post('/pemakaian-sparepart/store', 'store')->name('pemakaian-sparepart.store');
        Route::get('/pemakaian-sparepart', 'indexHistory')->name('pemakaian-sparepart.indexHistory');
        Route::get('/pemakaian-sparepart/history/edit/{no_spart}', 'editHistory')->name('pemakaian-sparepart.editHistory');
        Route::post('/pemakaian-sparepart/history/update/{no_spart}', 'updateHistory')->name('pemakaian-sparepart.updateHistory');
        Route::get('/pemakaian-sparepart/history/detail', 'detailHistory')->name('pemakaian-sparepart.detailHistory');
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

        Route::get('/penjualan-invoice/create', 'createINV')->name('penjualan.createINV');
        Route::post('/penjualan-invoice/store', 'storeINV')->name('penjualan.storeINV');
        Route::get('/penjualan-invoice/history', 'indexHistoryINV')->name('penjualan.indexHistoryINV');
        Route::get('/penjualan-invoice/history/edit/{no_inv}', 'editHistoryINV')->name('penjualan.editHistoryINV');
        Route::post('penjualan-invoice/history/update/{no_inv}', 'updateHistoryINV')->name('penjualan.updateHistoryINV');
        Route::get('/penjualan-invoice/history/detail', 'detailHistoryINV')->name('penjualan.detailHistoryINV');
        Route::get('/penjualan-invoice/history/destroy/{no_inv}', 'INVdestroyHeader')->name('penjualan.INVdestroyHeader');
        Route::get('penjualan-invoice/history/edit/destroy/{no_inv}', 'INVdestroyDetail')->name('penjualan.INVdestroyDetail');
        Route::get('/penjualan-invoice/exportPDF/{no_inv}', 'INVexportPDF')->name('penjualan.INVexportPDF');
        Route::get('/penjualan-invoice/exportExcel', 'INVexportExcel')->name('penjualan.INVexportExcel');
        Route::get('/penjualan-invoice/tagih/{no_inv}', 'INVtagih')->name('penjualan.INVtagih');
        Route::get('/penjualan-invoice/lunas/{rn}', 'INVlunas')->name('penjualan.INVlunas');
    });
});
