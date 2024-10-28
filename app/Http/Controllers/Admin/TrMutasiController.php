<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Admin\BarangSpek;
use App\Models\Admin\TrMutasi;
use App\Models\Admin\TrMutasiDetail;
use App\Models\Admin\Gudang;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\DataTables;

class TrMutasiController extends Controller
{
    public function userAuth()
    {
        $user = Auth::guard('user')->user();
        return $user;
    }

    /*
    ! START CODE KIRIM MESIN
    */
    public function createKRMMSN(Request $request)
    {
        $user = $this->userAuth();
        $prefix = 'TBI/SKM/';

        $lastEntry = TrMutasi::where('mutasi_id', 'LIKE', "{$prefix}%")
            ->orderBy('mutasi_id', 'desc')
            ->first();
        $newNumber = $lastEntry ? intval(substr($lastEntry->mutasi_id, -3)) + 1 : 1;
        $mutasi_id = "{$prefix}" . date('y/m/' . str_pad($newNumber, 3, '0', STR_PAD_LEFT));

        $gdg_asal = Gudang::select('gudang_id', 'nama')->where('gudang_id', 'GU004')->first();

        $date = $request->tgl;
        $msn_tujuan = DB::table('tr_target_harian as a')
            ->join('tr_target_shift as b', 'a.harian_id', '=', 'b.harian_id')
            ->join('tr_target_mesin as c', 'b.shift_id', '=', 'c.shift_id')
            ->join('m_mesin as d', 'c.mesin_id', '=', 'd.mesin_id')
            ->join('m_mesin_brg as e', 'd.jenis_id', '=', 'e.jenis_id')
            ->where('c.status', 0)
            ->whereDate('a.tgl', $date)
            ->select('a.tgl', 'c.msn_trgt_id', 'b.shift', 'e.jenis_id', 'd.mesin_id', 'd.nama')
            ->get();

        $mesins = $msn_tujuan->pluck('jenis_id')->toArray();
        $tgls = $msn_tujuan->pluck('tgl')->toArray();

        $jenis_mesins = DB::table('m_mesin_brg as a')
            ->join('m_mesin as b', 'a.jenis_id', '=', 'b.jenis_id')
            ->join('tr_target_mesin as c', 'b.mesin_id', '=', 'c.mesin_id')
            ->join('tr_target_shift as d', 'c.shift_id', '=', 'd.shift_id')
            ->join('tr_target_harian as e', 'd.harian_id', '=', 'e.harian_id')
            ->select('b.mesin_id', 'a.jenis_id', 'b.nama', 'c.msn_trgt_id', 'd.shift')
            ->where('a.status', 0)
            ->where('b.status', 0)
            ->whereIn('a.jenis_id', $mesins)
            ->whereIn('e.tgl', $tgls)
            ->get();

        if ($request->ajax()) {
            $speks = DB::table('m_brg_spek as a')
                ->join('m_brg as b', 'a.brg_id', '=', 'b.brg_id')
                ->select('b.brg_id', 'b.nm_brg', 'a.satuan1', 'a.satuan2', 'a.satuan3', 'a.konversi1', 'a.konversi2', 'a.spek_id', 'a.spek')
                ->where('a.status', 0)
                ->where('a.brg_id', $request->brg_id)
                ->orderBy('b.nm_brg', 'asc')
                ->get();

            return DataTables::of($speks)->make(true);
        }

        if ($request->tgl) {
            return response()->json([
                'jenis_mesins' => $jenis_mesins,
                'msn_tujuan' => $msn_tujuan
            ]);
        }

        return view('pages.pengiriman-skm.create', compact('user', 'mutasi_id', 'msn_tujuan', 'gdg_asal'));
    }


    public function storeKRMMSN(Request $request)
    {
        $mutasi_id = $request->mutasi_id;
        $gdg_asal = $request->gdg_asal;
        $msn_tujuan = $request->msn_tujuan;
        $msn_trgt_id = $request->msn_trgt_id;

        $check = TrMutasi::where('mutasi_id', $mutasi_id)->first();
        if ($check) {
            return response()->json(["message" => "No. Pengiriman sudah tersedia", "code" => 409], 200);
        }

        DB::beginTransaction();
        try {
            TrMutasi::create([
                'mutasi_id' => $mutasi_id,
                'tgl' => $request->tgl,
            ]);

            foreach ($request->items as $item) {
                TrMutasiDetail::create([
                    'mutasi_id' => $mutasi_id,
                    'spek_id' => $item['spek_id'],
                    'gdg_asal' => $gdg_asal,
                    'gdg_tujuan' => $msn_tujuan,
                    'qty1' => $item['qty_beli'],
                    'satuan1' => $item['satuan_beli'],
                    'qty2' => $item['qty_kecil'],
                    'satuan2' => $item['satuan_kecil'],
                    'qty_std' => $item['qty_std'],
                    'satuan_std' => $item['satuan_std'],
                    'msn_trgt_id' => $msn_trgt_id,
                    'ket' => $item['ket'],
                ]);

                // $id = str_pad(TrStok::count() + 1, 3, '0', STR_PAD_LEFT);
                // $stok_id = "{$gudang_id}/{$item['spek_id']}/{$id}";
                // $keluar = $item['qty_beli2'];
                // $gudangs = Gudang::where('gudang_id', $gudang_id)->value('nama');
                // $ket = "Pengiriman barang dari " . $gudangs;

                // TrStok::create([
                //     'stok_id' => $stok_id,
                //     'tgl' => $request->tgl,
                //     'spek_id' => $item['spek_id'],
                //     'gudang_id' => $gudang_id,
                //     'doc_id' => $no_krmmsn,
                //     'ket' => $ket,
                //     'awal' => 0,
                //     'masuk' => 0,
                //     'keluar' => $keluar,
                //     'akhir' => 0,
                //     'cek' => 1,
                // ]);
            }
            DB::commit();
            return response()->json(["message" => "Data pengiriman ke mesin berhasil ditambahkan", "code" => 200], 200);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(["message" => $ex->getMessage(), "code" => 500], 200);
        }
    }

    public function indexKRMMSN(Request $request)
    {
        $user = $this->userAuth();
        $path = 'pengiriman-skm.';

        if ($request->ajax()) {
            $pengirimans = TrMutasi::where('status', 0)
                ->where('mutasi_id', 'LIKE', 'TBI/SKM%')
                ->orderBy('mutasi_id', 'desc')
                ->get();

            return DataTables::of($pengirimans)
                ->addColumn('action', function ($object) use ($path) {
                    $no = str_replace('/', '-', $object->mutasi_id);
                    $html = '<a href="' . route($path . "edit", ["no_krmmsn" => $no]) . '" class="btn btn-success waves-effect waves-light mx-1">'
                        . ' <i class="bx bx-edit align-middle me-2 font-size-18"></i> Edit</a>';
                    $html .= '<button class="btn btn-secondary waves-effect waves-light btn-detail me-2" >'
                        . '<i class="bx bx-detail font-size-18 align-middle me-2"></i>Detail</button>';
                    return $html;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.pengiriman-skm.index', compact('user'));
    }

    function editKRMMSN(Request $request, $mutasi_id)
    {
        $user = $this->userAuth();
        $users = auth()->user();
        $no_mutasi = str_replace('-', '/', $mutasi_id);
        $mesins = Mesin::where('status', 0)->get();
        $gudang_id = DB::table('m_user_gdg as a')
            ->where('a.user_id', $users->user_id)
            ->value('gudang_id');
        $gudangs = Gudang::where('gudang_id', $gudang_id)->where('jenis', 2)->where('status', 0)->get();

        $tgl = TrMutasi::where('mutasi_id', $no_mutasi)
            ->where('status', 0)
            ->value('tgl');

        $gdg_tujuan = TrMutasiDetail::where('mutasi_id', $no_mutasi)
            ->where('status', 0)
            ->value('gdg_tujuan');

        if ($request->ajax()) {

            $details = DB::table('tr_mutasi_detail as a')
                ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
                ->join('m_brg as c', 'b.brg_id', '=', 'c.brg_id')
                ->select('b.spek_id', 'c.nm_brg', 'a.qty1', 'a.satuan1', 'a.qty2', 'a.satuan2', 'a.qty_std', 'a.satuan_std', 'b.konversi1', 'b.konversi2')
                ->where('a.mutasi_id', $no_mutasi)
                ->where('a.status', 0)
                ->get();

            return DataTables::of($details)->make(true);
        }
        return view('pages.pengiriman-skm.edit', compact('user', 'tgl', 'mutasi_id', 'no_mutasi', 'users', 'mesins', 'gudangs', 'gdg_tujuan', 'gudang_id'));
    }

    function updateKRMMSN(Request $request, $mutasi_id)
    {
        $no_mutasi = str_replace('-', '/', $mutasi_id);
        $responseMessage = '';

        if (!empty($request->items)) {
            foreach ($request->items as $item) {
                $data_tr_mutasi_detail = TrMutasiDetail::where('mutasi_id', operator: $no_mutasi)
                    ->where('spek_id', $item['spek_id'])
                    ->first();

                if ($data_tr_mutasi_detail) {
                    $nama = BarangSpek::where('spek_id', $item['spek_id'])->value('spek');
                    $data_tr_mutasi_detail->update([
                        'qty' => $item['qty'],
                        'qty_kcl' => $item['qty_kcl'],
                        'qty_std' => $item['qty_std'],
                        'cek' => 1
                    ]);
                    // $keluar = $item['qty2'];
                    // $data_stok = TrStok::where('doc_id', $no_mutasi);
                    // $data_stok->update([
                    //     'keluar' => $keluar,
                    //     'cek' => 1,
                    // ]);
                    $responseMessage = 'Data ' . $nama . ' berhasil diubah. Menjadi Qty : ' . $item['qty'];
                }
            }
        } else {
            $data_tr_mutasi = TrMutasi::where('mutasi_id', $no_mutasi)->first();
            $data_tr_mutasi->update([
                'tgl' => $request->tgl,
                'cek' => 1
            ]);
            $data_tr_mutasi_detail = TrMutasiDetail::where('mutasi_id', operator: $no_mutasi)
                ->update([
                    'gdg_tujuan' => $request->gdg_tujuan,
                    'ket' => $request->msn_trgt_id,
                ]);

            $responseMessage = 'Data transaksi berhasil diubah.';
        }
        return response()->json(['success' => true, 'message' => $responseMessage], 200);
    }

    public function detailKRMMSN(Request $request)
    {
        $details = DB::table('tr_mutasi as a')
            ->join('tr_mutasi_detail as b', 'a.mutasi_id', '=', 'b.mutasi_id')
            ->join('m_brg_spek as c', 'b.spek_id', '=', 'c.spek_id')
            ->join('m_brg as d', 'c.brg_id', '=', 'd.brg_id')
            ->where('a.mutasi_id', $request->mutasi_id)
            ->select('d.nm_brg', 'c.spek', 'b.qty', 'b.satuan')
            ->get();

        return DataTables::of($details)->make(true);
    }
    /*
    ! END CODE KIRIM MESIN
    */

    /*
    ! START CODE KIRIM BATANGAN
    */
    public function createBTG(Request $request)
    {
        $user = $this->userAuth();
        $prefix = 'MKR/SKM/';

        $lastEntry = TrMutasi::where('mutasi_id', 'LIKE', "{$prefix}%")
            ->orderBy('mutasi_id', 'desc')
            ->first();
        $newNumber = $lastEntry ? intval(substr($lastEntry->mutasi_id, -3)) + 1 : 1;
        $mutasi_id = "{$prefix}" . date('y/m/' . str_pad($newNumber, 3, '0', STR_PAD_LEFT));

        $date = $request->tgl;
        $msn_asal = DB::table('tr_target_harian as a')
            ->join('tr_target_shift as b', 'a.harian_id', '=', 'b.harian_id')
            ->join('tr_target_mesin as c', 'b.shift_id', '=', 'c.shift_id')
            ->join('m_mesin as d', 'c.mesin_id', '=', 'd.mesin_id')
            ->where('c.status', 0)
            ->where('d.mesin_id', 'LIKE', 'MK%')
            ->whereDate('a.tgl', $date)
            ->select('a.tgl', 'c.msn_trgt_id', 'b.shift', 'd.mesin_id', 'd.nama')
            ->distinct()
            ->get();

        $msn_tujuan = DB::table('tr_target_harian as a')
            ->join('tr_target_shift as b', 'a.harian_id', '=', 'b.harian_id')
            ->join('tr_target_mesin as c', 'b.shift_id', '=', 'c.shift_id')
            ->join('m_mesin as d', 'c.mesin_id', '=', 'd.mesin_id')
            ->where('c.status', 0)
            ->where('d.mesin_id', 'LIKE', 'HLP%')
            ->whereDate('a.tgl', $date)
            ->select('a.tgl', 'c.msn_trgt_id', 'b.shift', 'd.mesin_id', 'd.nama')
            ->distinct()
            ->get();

        if ($request->ajax()) {
            $speks = DB::table('m_brg_spek as a')
                ->join('m_brg as b', 'a.brg_id', '=', 'b.brg_id')
                ->select('a.spek_id', 'b.nm_brg', 'a.satuan1', 'a.satuan2', 'a.konversi1', 'a.spek_id', 'a.spek')
                ->where('a.spek_id', 'LIKE', 'WIP%')
                ->where('a.satuan1', 'TRAY')
                ->where('a.status', 0)
                ->get();

            return DataTables::of($speks)->make(true);
        }

        if ($request->tgl) {
            return response()->json([
                'msn_asal' => $msn_asal,
                'msn_tujuan' => $msn_tujuan
            ]);
        }

        return view('pages.pengiriman-batangan.create', compact('user', 'mutasi_id', 'msn_asal', 'msn_tujuan'));
    }

    public function storeBTG(Request $request)
    {
        $mutasi_id = $request->mutasi_id;
        $mesin_tujuan_id = $request->msn_tujuan;
        $mesin_asal_id = $request->msn_asal;
        $msn_trgt_id = $request->msn_trgt_id;

        $check = TrMutasi::where('mutasi_id', $mutasi_id)->first();
        if ($check) {
            return response()->json(["message" => "No. Pengiriman Sudah Tersedia", "code" => 409], 200);
        }

        DB::beginTransaction();
        try {
            TrMutasi::create([
                'mutasi_id' => $mutasi_id,
                'tgl' => $request->tgl,
            ]);

            foreach ($request->items as $item) {
                TrMutasiDetail::create([
                    'mutasi_id' => $mutasi_id,
                    'gdg_asal' => $mesin_asal_id,
                    'gdg_tujuan' => $mesin_tujuan_id,
                    'spek_id' => $item['spek_id'],
                    'qty1' => $item['qty1'],
                    'satuan1' => $item['satuan1'],
                    'qty_std' => $item['qty_std'],
                    'satuan_std' => $item['satuan_std'],
                    'msn_trgt_id' => $msn_trgt_id,
                    'ket' => $item['ket']
                ]);
            }

            DB::commit();
            return response()->json(["message" => "Data pengiriman batangan berhasil ditambahkan", "code" => 200], 200);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(["message" => $ex->getMessage(), "code" => 500], 200);
        }
    }

    public function indexBTG(Request $request)
    {
        $user = $this->userAuth();
        $path = 'pengiriman-batangan.';

        if ($request->ajax()) {
            $mutasis = TrMutasi::where('status', 0)
                ->where('mutasi_id', 'LIKE', 'MKR%')
                ->orderBy('mutasi_id', 'desc')
                ->get();

            return DataTables::of($mutasis)
                ->addColumn('action', function ($object) use ($path) {
                    $no = str_replace('/', '-', $object->mutasi_id);
                    $html = '<a href="' . route($path . "editBTG", ["mutasi_id" => $no]) . '" class="btn btn-success waves-effect waves-light mx-1">'
                        . ' <i class="bx bx-edit align-middle me-2 font-size-18"></i> Edit</a>';
                    $html .= '<button class="btn btn-secondary waves-effect waves-light btn-detail me-2" data-bs-toggle="modal" data-bs-target="#detailModal">'
                        . '<i class="bx bx-detail font-size-18 align-middle me-2"></i>Detail</button>';
                    return $html;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.pengiriman-batangan.index', compact('user'));
    }

    public function editBTG(Request $request, string $mutasi_id)
    {
        $user = $this->userAuth();
        $no_mutasi = str_replace('-', '/', $mutasi_id);

        $tgl = TrMutasi::where('mutasi_id', $no_mutasi)
            ->where('status', 0)
            ->value('tgl');

        $msn_asal = TrMutasiDetail::where('mutasi_id', $no_mutasi)
            ->where('status', 0)
            ->value('gdg_asal');

        $msn_tujuan = TrMutasiDetail::where('mutasi_id', $no_mutasi)
            ->where('status', 0)
            ->value('gdg_tujuan');

        if ($request->ajax()) {
            $details = DB::table('tr_mutasi_detail as a')
                ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
                ->join('m_brg as c', 'b.brg_id', '=', 'c.brg_id')
                ->select('a.id', 'b.spek_id', 'b.spek', 'c.nm_brg', 'a.qty1', 'a.satuan1', 'a.qty_std', 'a.satuan_std', 'b.konversi1')
                ->where('a.mutasi_id', $no_mutasi)
                ->where('a.status', 0)
                ->get();

            return DataTables::of($details)->make(true);
        }
        return view('pages.pengiriman-batangan.edit', compact('user', 'tgl', 'mutasi_id', 'no_mutasi', 'msn_asal', 'msn_tujuan'));
    }

    public function updateBTG(Request $request, string $mutasi_id)
    {
        $no_mutasi = str_replace('-', '/', $mutasi_id);
        $responseMessage = '';

        DB::beginTransaction();
        try {
            if (!empty($request->items)) {
                foreach ($request->items as $item) {
                    $data_tr_mutasi_detail = TrMutasiDetail::where('mutasi_id', operator: $no_mutasi)
                        ->where('id', $item['id'])
                        ->where('spek_id', $item['spek_id'])
                        ->first();

                    if ($data_tr_mutasi_detail) {
                        $nama = BarangSpek::where('spek_id', $item['spek_id'])->value('spek');
                        $data_tr_mutasi_detail->update([
                            'qty1' => $item['qty1'],
                            'qty_std' => $item['qty_std']
                        ]);
                        $responseMessage = 'Data ' . $nama . ' berhasil diubah. Menjadi Qty : ' . $item['qty1'];
                    }
                }
            } else {
                $data_tr_mutasi = TrMutasi::where('mutasi_id', $no_mutasi)->first();
                $data_tr_mutasi->update([
                    'tgl' => $request->tgl,
                ]);
                $responseMessage = 'Data transaksi berhasil diubah.';
            }
            DB::commit();
            return response()->json(["message" => $responseMessage, "code" => 200], 200);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(["message" => 'Terjadi kesalahan: ' . $ex->getMessage(), "code" => 500], 500);
        }
    }

    public function detailBTG(Request $request)
    {
        $details = DB::table('tr_mutasi as a')
            ->join('tr_mutasi_detail as b', 'a.mutasi_id', '=', 'b.mutasi_id')
            ->join('m_brg_spek as c', 'b.spek_id', '=', 'c.spek_id')
            ->join('m_brg as d', 'c.brg_id', '=', 'd.brg_id')
            ->where('a.mutasi_id', $request->mutasi_id)
            ->where('a.status', 0)
            ->select('d.nm_brg', 'c.spek', 'b.qty1', 'b.satuan1')
            ->get();

        return DataTables::of($details)->make(true);
    }
    /*
        ! END CODE KIRIM BATANGAN
    */

    public function createBJSK(Request $request)
    {
        $user = $this->userAuth();
        $prefix = 'PKG/SKM/';

        $lastEntry = TrMutasi::where('mutasi_id', 'LIKE', "{$prefix}%")
            ->orderBy('mutasi_id', 'desc')
            ->first();
        $newNumber = $lastEntry ? intval(substr($lastEntry->mutasi_id, -3)) + 1 : 1;
        $mutasi_id = "{$prefix}" . date('y/m/' . str_pad($newNumber, 3, '0', STR_PAD_LEFT));

        $date = $request->tgl;

        $msn_asal = DB::table('tr_target_harian as a')
            ->join('tr_target_shift as b', 'a.harian_id', '=', 'b.harian_id')
            ->join('tr_target_mesin as c', 'b.shift_id', '=', 'c.shift_id')
            ->join('m_mesin as d', 'c.mesin_id', '=', 'd.mesin_id')
            ->where('c.status', 0)
            ->where('d.mesin_id', 'LIKE', 'HLP%')
            ->whereDate('a.tgl', $date)
            ->select('a.tgl', 'c.msn_trgt_id', 'b.shift', 'd.mesin_id', 'd.nama')
            ->distinct()
            ->get();

        $gdg_tujuan = Gudang::select('gudang_id', 'nama')->where('gudang_id', 'GU006')->first();

        if ($request->ajax()) {
            $speks = DB::table('m_brg_spek as a')
                ->join('m_brg as b', 'a.brg_id', '=', 'b.brg_id')
                ->select('a.spek_id', 'b.nm_brg', 'a.satuan1', 'a.satuan2', 'a.konversi1', 'a.spek')
                ->where('a.spek_id', 'LIKE', 'BJR%')
                ->where('a.satuan1', 'Karton')
                ->where('a.status', 0)
                ->get();

            return DataTables::of($speks)->make(true);
        }

        if ($request->tgl) {
            return response()->json([
                'msn_asal' => $msn_asal,
            ]);
        }

        return view('pages.pengiriman-bjsk.create', compact('user', 'mutasi_id', 'gdg_tujuan', 'msn_asal'));
    }

    public function storeBJSK(Request $request)
    {
        $mutasi_id = $request->mutasi_id;
        $mesin_asal_id = $request->msn_asal;
        $msn_trgt_id = $request->msn_trgt_id;

        $check = TrMutasi::where('mutasi_id', $mutasi_id)->first();
        if ($check) {
            return response()->json(["message" => "No. Pengiriman Sudah Tersedia", "code" => 409], 200);
        }

        DB::beginTransaction();
        try {
            TrMutasi::create([
                'mutasi_id' => $mutasi_id,
                'tgl' => $request->tgl,
            ]);

            foreach ($request->items as $item) {
                TrMutasiDetail::create([
                    'mutasi_id' => $mutasi_id,
                    'gdg_asal' => $mesin_asal_id,
                    'gdg_tujuan' => $request->gudang_id,
                    'spek_id' => $item['spek_id'],
                    'qty1' => $item['qty1'],
                    'satuan1' => $item['satuan1'],
                    'qty_std' => $item['qty_std'],
                    'satuan_std' => $item['satuan_std'],
                    'msn_trgt_id' => $msn_trgt_id,
                    'ket' => $item['ket'],
                ]);
            }

            DB::commit();
            return response()->json(["message" => "Data pengiriman BJSK berhasil ditambahkan", "code" => 200], 200);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(["message" => $ex->getMessage(), "code" => 500], 200);
        }
    }

    public function indexBJSK(Request $request)
    {
        $user = $this->userAuth();
        $path = 'pengiriman-bjsk.';

        if ($request->ajax()) {
            $mutasis = TrMutasi::where('status', 0)
                ->where('mutasi_id', 'LIKE', 'PKG%')
                ->orderBy('mutasi_id', 'desc')
                ->get();

            return DataTables::of($mutasis)
                ->addColumn('action', function ($object) use ($path) {
                    $no = str_replace('/', '-', $object->mutasi_id);
                    $html = '<a href="' . route($path . "editBJSK", ["mutasi_id" => $no]) . '" class="btn btn-success waves-effect waves-light mx-1">'
                        . ' <i class="bx bx-edit align-middle me-2 font-size-18"></i> Edit</a>';
                    $html .= '<button class="btn btn-secondary waves-effect waves-light btn-detail me-2" data-bs-toggle="modal" data-bs-target="#detailModal">'
                        . '<i class="bx bx-detail font-size-18 align-middle me-2"></i>Detail</button>';
                    return $html;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.pengiriman-bjsk.index', compact('user'));
    }


    public function detailBJSK(Request $request)
    {
        $details = DB::table('tr_mutasi as a')
            ->join('tr_mutasi_detail as b', 'a.mutasi_id', '=', 'b.mutasi_id')
            ->join('m_brg_spek as c', 'b.spek_id', '=', 'c.spek_id')
            ->join('m_brg as d', 'c.brg_id', '=', 'd.brg_id')
            ->where('a.mutasi_id', $request->mutasi_id)
            ->where('a.status', 0)
            ->where('b.status', 0)
            ->select('d.nm_brg', 'c.spek', 'b.qty1', 'b.satuan1')
            ->get();

        return DataTables::of($details)->make(true);
    }

    public function editBJSK(Request $request, string $mutasi_id)
    {
        $user = $this->userAuth();
        $no_mutasi = str_replace('-', '/', $mutasi_id);

        $tgl = TrMutasi::where('mutasi_id', $no_mutasi)
            ->where('status', 0)
            ->value('tgl');

        $msn_asal = TrMutasiDetail::where('mutasi_id', $no_mutasi)
            ->where('status', 0)
            ->value('gdg_asal');

        $gdg_tujuan = Gudang::select('gudang_id', 'nama')->where('gudang_id', 'GU006')->value('nama');

        if ($request->ajax()) {
            $details = DB::table('tr_mutasi_detail as a')
                ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
                ->join('m_brg as c', 'b.brg_id', '=', 'c.brg_id')
                ->select('a.id', 'b.spek_id', 'c.nm_brg', 'b.spek', 'a.qty1', 'a.satuan1', 'a.qty_std', 'a.satuan_std', 'b.konversi1')
                ->where('a.mutasi_id', $no_mutasi)
                ->where('a.status', 0)
                ->get();

            return DataTables::of($details)->make(true);
        }

        return view('pages.pengiriman-bjsk.edit', compact('user', 'tgl', 'mutasi_id', 'no_mutasi', 'msn_asal', 'gdg_tujuan'));
    }

    public function updateBJSK(Request $request, string $mutasi_id)
    {
        $no_mutasi = str_replace('-', '/', $mutasi_id);
        $responseMessage = '';

        DB::beginTransaction();
        try {
            if (!empty($request->items)) {
                foreach ($request->items as $item) {
                    $data_tr_mutasi_detail = TrMutasiDetail::where('mutasi_id', operator: $no_mutasi)
                        ->where('id', $item['id'])
                        ->where('spek_id', $item['spek_id'])
                        ->first();

                    if ($data_tr_mutasi_detail) {
                        $nama = BarangSpek::where('spek_id', $item['spek_id'])->value('spek');
                        $data_tr_mutasi_detail->update([
                            'qty1' => $item['qty1'],
                            'qty_std' => $item['qty_std'],
                        ]);
                        $responseMessage = 'Data ' . $nama . ' berhasil diubah. Menjadi Qty : ' . $item['qty1'];
                    }
                }
            } else {
                $data_tr_mutasi = TrMutasi::where('mutasi_id', $no_mutasi)->first();
                $data_tr_mutasi->update([
                    'tgl' => $request->tgl,
                ]);
                $responseMessage = 'Data transaksi berhasil diubah.';
            }

            DB::commit();
            return response()->json(["message" => $responseMessage, "code" => 200], 200);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(["message" => 'Terjadi kesalahan: ' . $ex->getMessage(), "code" => 500], 500);
        }
    }

    public function index(Request $request)
    {
        $user = $this->userAuth();
        $path = 'return-barang.';

        if ($request->ajax()) {
            $mutasis = TrMutasi::where('status', 0)
                ->where('mutasi_id', 'LIKE', 'FMB%')
                ->orderBy('mutasi_id', 'desc')
                ->get();

            return DataTables::of($mutasis)
                ->addColumn('action', function ($object) use ($path) {
                    $no = str_replace('/', '-', $object->mutasi_id);
                    $html = '<a href="' . route($path . "edit", ["mutasi_id" => $no]) . '" class="btn btn-success waves-effect waves-light mx-1">'
                        . ' <i class="bx bx-edit align-middle me-2 font-size-18"></i> Edit</a>';
                    $html .= '<button class="btn btn-secondary waves-effect waves-light btn-detail me-2" data-bs-toggle="modal" data-bs-target="#detailModal">'
                        . '<i class="bx bx-detail font-size-18 align-middle me-2"></i>Detail</button>';
                    return $html;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.return-barang.index', compact('user'));
    }

    public function create(Request $request)
    {
        $user = $this->userAuth();
        $mutasi_id = 'FMB/RSR' . '/' . date('y/m/' . str_pad(TrMutasi::count() + 1, 3, '0', STR_PAD_LEFT));
        $gdg_asal = Gudang::where('jenis', 2)->where('status', 0)->get();
        $gdg_tujuan = Gudang::where('jenis', 2)->where('status', 0)->get();

        if ($request->ajax()) {
            $speks = DB::table('m_brg_spek as a')
                ->join('m_brg as b', 'a.brg_id', '=', 'b.brg_id')
                ->select('a.spek_id', 'b.nm_brg', 'a.satuan1', 'a.satuan2', 'a.konversi1', 'a.spek_id', 'a.spek')
                ->where('a.status', 0)
                ->get();

            return DataTables::of($speks)->make(true);
        }

        return view('pages.return-barang.create', compact('user', 'mutasi_id', 'gdg_asal', 'gdg_tujuan'));
    }

    public function store(Request $request)
    {
        $mutasi_id = $request->mutasi_id;
        TrMutasi::create([
            'mutasi_id' => $mutasi_id,
            'tgl' => $request->tgl,
        ]);

        foreach ($request->items as $item) {
            TrMutasiDetail::create([
                'mutasi_id' => $mutasi_id,
                'gdg_asal' => $request->gdg_asal,
                'gdg_tujuan' => $request->gdg_tujuan,
                'spek_id' => $item['spek_id'],
                'qty1' => $item['qty1'],
                'satuan1' => $item['satuan1'],
                'qty_std' => $item['qty_std'],
                'satuan_std' => $item['satuan_std'],
                'ket' => $item['ket'],
            ]);
        }

        return redirect()->route('return-barang')->with('success', 'Data return barang berhasil ditambahkan.');
    }

    public function detail(Request $request)
    {
        $details = DB::table('tr_mutasi as a')
            ->join('tr_mutasi_detail as b', 'a.mutasi_id', '=', 'b.mutasi_id')
            ->join('m_brg_spek as c', 'b.spek_id', '=', 'c.spek_id')
            ->join('m_brg as d', 'c.brg_id', '=', 'd.brg_id')
            ->where('a.mutasi_id', $request->mutasi_id)
            ->select('d.nm_brg', 'c.spek', 'b.qty', 'b.satuan1')
            ->get();

        return DataTables::of($details)->make(true);
    }

    public function edit(Request $request, string $mutasi_id)
    {
        $user = $this->userAuth();
        $no_mutasi = str_replace('-', '/', $mutasi_id);

        $tgl = TrMutasi::where('mutasi_id', $no_mutasi)
            ->where('status', 0)
            ->value('tgl');

        if ($request->ajax()) {
            $details = DB::table('tr_mutasi_detail as a')
                ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
                ->join('m_brg as c', 'b.brg_id', '=', 'c.brg_id')
                ->select('b.spek_id', 'c.nm_brg', 'a.qty', 'a.satuan1', 'a.qty_std', 'a.satuan_std', 'b.konversi1')
                ->where('a.mutasi_id', $no_mutasi)
                ->where('a.status', 0)
                ->get();

            return DataTables::of($details)->make(true);
        }
        return view('pages.return-barang.edit', compact('user', 'tgl', 'mutasi_id', 'no_mutasi'));
    }

    public function update(Request $request, string $mutasi_id)
    {
        $no_mutasi = str_replace('-', '/', $mutasi_id);
        $responseMessage = '';

        if (!empty($request->items)) {
            foreach ($request->items as $item) {
                $data_tr_mutasi_detail = TrMutasiDetail::where('mutasi_id', operator: $no_mutasi)
                    ->where('spek_id', $item['spek_id'])
                    ->first();

                if ($data_tr_mutasi_detail) {
                    $nama = BarangSpek::where('spek_id', $item['spek_id'])->value('spek');
                    $data_tr_mutasi_detail->update([
                        'qty' => $item['qty'],
                        'qty_std' => $item['qty_std']
                    ]);
                    $responseMessage = 'Data ' . $nama . ' berhasil diubah. Menjadi Qty : ' . $item['qty'];
                }
            }
        } else {
            $data_tr_mutasi = TrMutasi::where('mutasi_id', $no_mutasi)->first();
            $data_tr_mutasi->update([
                'tgl' => $request->tgl,
            ]);
            $responseMessage = 'Data transaksi berhasil diubah.';
        }
        return response()->json(['success' => true, 'message' => $responseMessage], 200);
    }
}
