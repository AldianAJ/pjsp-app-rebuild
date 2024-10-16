<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Admin\BarangSpek;
use App\Models\Admin\TrMutasi;
use App\Models\Admin\TrMutasiDetail;
use App\Models\Admin\Gudang;
use App\Models\Admin\Mesin;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\DataTables;

class TrMutasiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function userAuth()
    {
        $user = Auth::guard('user')->user();
        return $user;
    }
    /**
     * Display a listing of the resource.
     */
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

    /**
     *  the form for creating a new resource.
     */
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

    /**
     * Store a newly created resource in storage.
     */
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
                'qty' => $item['qty'],
                'satuan' => $item['satuan'],
                'qty_std' => $item['qty_std'],
                'satuan_std' => $item['satuan_std'],
                'ket' => $item['ket'],
            ]);
        }

        return redirect()->route('return-barang')->with('success', 'Data return barang berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function detail(Request $request)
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

    /**
     *  the form for editing the specified resource.
     */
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
                ->select('b.spek_id', 'c.nm_brg', 'a.qty', 'a.satuan', 'a.qty_std', 'a.satuan_std', 'b.konversi1')
                ->where('a.mutasi_id', $no_mutasi)
                ->where('a.status', 0)
                ->get();

            return DataTables::of($details)->make(true);
        }
        return view('pages.return-barang.edit', compact('user', 'tgl', 'mutasi_id', 'no_mutasi'));
    }

    /**
     * Update the specified resource in storage.
     */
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
                    $html = '<a href="' . route($path . "edit", ["mutasi_id" => $no]) . '" class="btn btn-success waves-effect waves-light mx-1">'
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

    public function createBTG(Request $request)
    {
        $user = $this->userAuth();
        $prefix = 'MKR/SKM/';
        $lastEntry = TrMutasi::where('mutasi_id', 'LIKE', $prefix . '%')
            ->orderBy('mutasi_id', 'desc')
            ->first();

        $mutasi_id = $prefix . date('y/m/' . str_pad(($lastEntry ? intval(substr($lastEntry->mutasi_id, strlen($prefix), 3)) + 1 : 1), 3, '0', STR_PAD_LEFT));

        $date = $request->tgl;

        $msn_asal = DB::table('tr_target_week as a')
            ->join('tr_target_harian as b', 'a.week_id', '=', 'b.week_id')
            ->join('tr_target_shift as c', 'b.harian_id', '=', 'c.harian_id')
            ->join('tr_target_mesin as d', 'c.shift_id', '=', 'd.shift_id')
            ->join('m_mesin as e', 'd.mesin_id', '=', 'e.mesin_id')
            ->where('d.status', 0)
            ->where('e.mesin_id', 'LIKE', 'MK%')
            ->whereDate('b.tgl', $date)
            ->select('b.tgl', 'd.msn_trgt_id', 'c.shift', 'd.mesin_id', 'e.nama')
            ->distinct()
            ->get();

        $msn_tujuan = DB::table('tr_target_week as a')
            ->join('tr_target_harian as b', 'a.week_id', '=', 'b.week_id')
            ->join('tr_target_shift as c', 'b.harian_id', '=', 'c.harian_id')
            ->join('tr_target_mesin as d', 'c.shift_id', '=', 'd.shift_id')
            ->join('m_mesin as e', 'd.mesin_id', '=', 'e.mesin_id')
            ->where('d.status', 0)
            ->where('e.mesin_id', 'LIKE', 'HLP%')
            ->whereDate('b.tgl', $date)
            ->select('b.tgl', 'd.msn_trgt_id', 'c.shift', 'd.mesin_id', 'e.nama')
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


    /**
     * Store a newly created resource in storage.
     */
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
                    'qty' => $item['qty'],
                    'satuan' => $item['satuan'],
                    'qty_std' => $item['qty_std'],
                    'satuan_std' => $item['satuan_std'],
                    'ket' => $msn_trgt_id,
                ]);
            }

            DB::commit();
            return response()->json(["message" => "Data pengiriman batangan berhasil ditambahkan", "code" => 200], 200);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(["message" => $ex->getMessage(), "code" => 500], 200);
        }
    }


    /**
     * Display the specified resource.
     */
    public function detailBTG(Request $request)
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

    /**
     *  the form for editing the specified resource.
     */
    public function editBTG(Request $request, string $mutasi_id)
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
                ->select('b.spek_id', 'c.nm_brg', 'a.qty', 'a.satuan', 'a.qty_std', 'a.satuan_std', 'b.konversi1')
                ->where('a.mutasi_id', $no_mutasi)
                ->where('a.status', 0)
                ->get();

            return DataTables::of($details)->make(true);


        }
        return view('pages.pengiriman-batangan.edit', compact('user', 'tgl', 'mutasi_id', 'no_mutasi'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function updateBTG(Request $request, string $mutasi_id)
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
                    $html = '<a href="' . route($path . "edit", ["mutasi_id" => $no]) . '" class="btn btn-success waves-effect waves-light mx-1">'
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

    /**
     *  the form for creating a new resource.
     */
    public function createBJSK(Request $request)
    {
        $user = $this->userAuth();
        $prefix = 'PKG/SKM/';
        $lastEntry = TrMutasi::where('mutasi_id', 'LIKE', $prefix . '%')
            ->orderBy('mutasi_id', 'desc')
            ->first();

        $mutasi_id = $prefix . date('y/m/' . str_pad(($lastEntry ? intval(substr($lastEntry->mutasi_id, strlen($prefix), 3)) + 1 : 1), 3, '0', STR_PAD_LEFT));

        $date = $request->tgl;

        $msn_asal = DB::table('tr_target_week as a')
            ->join('tr_target_harian as b', 'a.week_id', '=', 'b.week_id')
            ->join('tr_target_shift as c', 'b.harian_id', '=', 'c.harian_id')
            ->join('tr_target_mesin as d', 'c.shift_id', '=', 'd.shift_id')
            ->join('m_mesin as e', 'd.mesin_id', '=', 'e.mesin_id')
            ->where('d.status', 0)
            ->where('e.mesin_id', 'LIKE', 'HLP%')
            ->whereDate('b.tgl', $date)
            ->select('b.tgl', 'd.msn_trgt_id', 'c.shift','d.mesin_id', 'e.nama')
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
                    'qty' => $item['qty'],
                    'satuan' => $item['satuan'],
                    'qty_std' => $item['qty_std'],
                    'satuan_std' => $item['satuan_std'],
                    'ket' => $msn_trgt_id,
                ]);
            }

            DB::commit();
            return response()->json(["message" => "Data pengiriman BJSK berhasil ditambahkan", "code" => 200], 200);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(["message" => $ex->getMessage(), "code" => 500], 200);
        }

    }


    public function detailBJSK(Request $request)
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

    /**
     *  the form for editing the specified resource.
     */
    public function editBJSK(Request $request, string $mutasi_id)
    {
        $user = $this->userAuth();
        $no_mutasi = str_replace('-', '/', $mutasi_id);

        $tgl = TrMutasi::where('mutasi_id', $no_mutasi)
            ->where('status', 0)
            ->value('tgl');

        $msn_asal = DB::table('tr_target_week as a')
            ->join('tr_target_harian as b', 'a.week_id', '=', 'b.week_id')
            ->join('tr_target_shift as c', 'b.harian_id', '=', 'c.harian_id')
            ->join('tr_target_mesin as d', 'c.shift_id', '=', 'd.shift_id')
            ->join('m_mesin as e', 'd.mesin_id', '=', 'e.mesin_id')
            ->where('d.status', 0)
            ->where('e.mesin_id', 'LIKE', 'HLP%')
            ->whereDate('b.tgl', Carbon::today())
            ->select('b.tgl', 'd.msn_trgt_id', 'd.mesin_id', 'e.nama')
            ->distinct()
            ->get();

        $data_mutasi = DB::table('tr_mutasi as a')
            ->join('tr_mutasi_detail as b', 'a.mutasi_id', '=', 'b.mutasi_id')
            ->join('m_mesin as c', 'b.gdg_asal', '=', 'c.mesin_id')
            ->where('a.mutasi_id', $no_mutasi)
            ->value('c.nama');

        $gdg_tujuan = DB::table('tr_mutasi as a')
            ->join('tr_mutasi_detail as b', 'a.mutasi_id', '=', 'b.mutasi_id')
            ->join('m_gudang as c', 'b.gdg_tujuan', '=', 'c.gudang_id')
            ->where('a.mutasi_id', $no_mutasi)
            ->where('a.status', 0)
            ->where('b.status', 0)
            ->value('c.nama');

        if ($request->ajax()) {
            $details = DB::table('tr_mutasi_detail as a')
                ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
                ->join('m_brg as c', 'b.brg_id', '=', 'c.brg_id')
                ->select('a.id', 'b.spek_id', 'c.nm_brg', 'b.spek', 'a.qty', 'a.satuan', 'a.qty_std', 'a.satuan_std', 'b.konversi1')
                ->where('a.mutasi_id', $no_mutasi)
                ->where('a.status', 0)
                ->get();

            return DataTables::of($details)->make(true);
        }

        return view('pages.pengiriman-bjsk.edit', compact('user', 'tgl', 'mutasi_id', 'no_mutasi', 'msn_asal', 'data_mutasi', 'gdg_tujuan'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function updateBJSK(Request $request, string $mutasi_id)
    {
        $no_mutasi = str_replace('-', '/', $mutasi_id);
        $responseMessage = '';

        if (!empty($request->items)) {
            foreach ($request->items as $item) {
                $data_tr_mutasi_detail = TrMutasiDetail::where('mutasi_id', operator: $no_mutasi)
                    ->where('id', $item['id'])
                    ->where('spek_id', $item['spek_id'])
                    ->first();


                if ($data_tr_mutasi_detail) {
                    $nama = BarangSpek::where('spek_id', $item['spek_id'])->value('spek');
                    $data_tr_mutasi_detail->update([
                        'gdg_asal' => $item['mesin_id'],
                        'qty' => $item['qty'],
                        'qty_std' => $item['qty_std'],
                        'ket' => $item['msn_trgt_id']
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
