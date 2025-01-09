<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Barang;
use App\Models\Admin\BarangSpek;
use App\Models\Admin\Gudang;
use App\Models\Admin\TrKrmSKM;
use App\Models\Admin\TrKrmSKMDetail;
use App\Models\Admin\TrReqSKM;
use App\Models\Admin\TrReqSKMDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class TrReqSKMController extends Controller
{
    public function userAuth()
    {
        $user = Auth::guard('web')->user();
        return $user;
    }

    public function create(Request $request)
    {
        $user = $this->userAuth();

        $lastEntry = TrReqSKM::orderBy('no_reqskm', 'desc')
            ->first();

        $newNumber = $lastEntry ? intval(substr($lastEntry->no_reqskm, -3)) + 1 : 1;
        $no_reqskm = 'FPB/SKM/' . date('y/m/' . str_pad($newNumber, 3, '0', STR_PAD_LEFT));

        if ($request->ajax()) {
            $type = $request->input('type');

            if ($type == 'barangs') {
                $barangs = Barang::where('status', 0)
                    ->where('brg_id', 'LIKE', 'BBI%')
                    ->orwhere('brg_id', 'LIKE', 'BPR%')
                    ->orderBy('brg_id', 'asc')
                    ->get();

                return DataTables::of($barangs)->make(true);
            } elseif ($type == 'speks') {
                $speks = DB::table('m_brg_spek as a')
                    ->join('m_brg as b', 'a.brg_id', '=', 'b.brg_id')
                    ->select('b.brg_id', 'b.nm_brg', 'a.satuan1', 'a.satuan2', 'a.konversi1', 'a.spek_id', 'a.spek')
                    ->where('a.brg_id', $request->brg_id)
                    ->where('a.status', 0)
                    ->get();

                return DataTables::of($speks)->make(true);
            }
        }
        return view('pages.permintaan-skm.create', compact('user', 'no_reqskm'));
    }

    public function store(Request $request)
    {
        $no_reqskm = $request->no_reqskm;

        $check = TrReqSKM::where('no_reqskm', $no_reqskm)->first();
        if ($check) {
            return response()->json(['message' => 'No. Permintaan Sudah Tersedia', 'code' => 409], 200);
        }

        DB::beginTransaction();
        try {
            TrReqSKM::create([
                'no_reqskm' => $no_reqskm,
                'tgl' => $request->tgl,
            ]);

            foreach ($request->items as $item) {
                TrReqSKMDetail::create([
                    'no_reqskm' => $no_reqskm,
                    'brg_id' => $item['brg_id'],
                    'spek_id' => $item['spek_id'],
                    'qty_beli' => $item['qty_beli'],
                    'satuan_beli' => $item['satuan_beli'],
                    'qty_std' => $item['qty_std'],
                    'satuan_std' => $item['satuan_std'],
                    'ket' => $item['ket'],
                ]);
            }

            DB::commit();
            return response()->json(['message' => 'Data transaksi berhasil ditambahkan', 'code' => 200], 200);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['message' => $ex->getMessage(), 'code' => 500], 200);
        }
    }

    public function indexHistory(Request $request)
    {
        $user = $this->userAuth();
        $path = 'permintaan-skm.';
        $asals = DB::table('tr_reqskm as a')
            ->join('m_gudang as b', 'a.gdg_asal', '=', 'b.gudang_id')
            ->select('a.gdg_asal', 'b.nama')
            ->where('a.status', 0)
            ->distinct()
            ->get();

        $tujuans = DB::table('tr_reqskm as a')
            ->join('m_gudang as b', 'a.gdg_tujuan', '=', 'b.gudang_id')
            ->select('a.gdg_tujuan', 'b.nama')
            ->where('a.status', 0)
            ->distinct()
            ->get();

        if ($request->ajax()) {
            $query = DB::table('tr_reqskm')
                ->select('no_reqskm', 'tgl', 'status', 'aktif')
                ->where('status', 0);
            $request->date_start ? $query->where('tgl', '>=', $request->date_start) : null;
            $request->date_end ? $query->where('tgl', '<=', $request->date_end) : null;
            $request->gudang_asal ? $query->where('gdg_asal', $request->gudang_asal) : null;
            $request->gudang_tujuan ? $query->where('gdg_tujuan', $request->gudang_tujuan) : null;
            $permintaans = $query->orderBy('no_reqskm', 'desc')
                ->get();

            return DataTables::of($permintaans)
                ->addColumn('action', function ($object) use ($path, $user) {
                    $no = str_replace('/', '-', $object->no_reqskm);
                    $html = '';
                    if ($object->aktif == 0) {
                        $html .= '<a href="' . route($path . 'editHistory', ['no_reqskm' => $no]) . '" class="btn btn-success waves-effect waves-light mx-1">'
                            . ' <i class="bx bx-edit align-middle me-2 font-size-18"></i> Edit</a>';
                        $html .= '<button class="btn btn-secondary waves-effect waves-light btn-detail mx-1" data-bs-toggle="modal" data-bs-target="#detailModal">'
                            . '<i class="bx bx-detail font-size-18 align-middle me-2"></i> Detail</button>';
                        if ($user->role == 'devi1' || $user->role == 'devi2' || $user->role == 'skm') {
                            $html .= '<button class="btn btn-danger waves-effect waves-light mx-1 btn-delete">'
                                . ' <i class="bx bx-trash align-middle me-2 font-size-18" ></i> Hapus</button>';
                        }
                    } elseif ($object->aktif == 1) {
                        $html .= '<button class="btn btn-secondary waves-effect waves-light btn-detail mx-1" data-bs-toggle="modal" data-bs-target="#detailModal">'
                            . '<i class="bx bx-detail font-size-18 align-middle me-2"></i> Detail</button>';
                        if ($user->role == 'devi1' || $user->role == 'devi2' || $user->role == 'skm') {
                            $html .= '<button class="btn btn-danger waves-effect waves-light mx-1 btn-delete">'
                                . ' <i class="bx bx-trash align-middle me-2 font-size-18" ></i> Hapus</button>';
                        }
                    }
                    return $html;
                })
                ->rawColumns(['action'])
                ->make(true);
        }
        return view('pages.permintaan-skm.index', compact('user', 'asals', 'tujuans'));
    }

    public function detailHistory(Request $request)
    {
        $details = DB::table('tr_reqskm as a')
            ->join('tr_reqskm_detail as b', 'a.no_reqskm', '=', 'b.no_reqskm')
            ->join('m_brg as c', 'b.brg_id', '=', 'c.brg_id')
            ->join('m_brg_spek as d', 'b.spek_id', '=', 'd.spek_id')
            ->where('a.no_reqskm', $request->no_reqskm)
            ->select('c.nm_brg', 'd.spek', 'b.qty_beli', 'b.satuan_beli')
            ->get();

        return DataTables::of($details)->make(true);
    }

    public function editHistory(Request $request, string $no_reqskm)
    {
        $user = $this->userAuth();
        $no_req = str_replace('-', '/', $no_reqskm);

        $tgl = TrReqSKM::where('no_reqskm', $no_req)
            ->where('status', 0)
            ->value('tgl');

        if ($request->ajax()) {
            $type = $request->input('type');

            if ($type == 'newItems') {
                $newItems = DB::table('m_brg as a')
                    ->join('m_brg_spek as b', 'a.brg_id', '=', 'b.brg_id')
                    ->select('a.brg_id', 'a.nm_brg', 'b.spek_id', 'b.spek', 'b.satuan1', 'b.konversi1', 'b.satuan2')
                    ->where('a.status', 0)
                    ->where('b.status', 0)
                    ->get();

                $groupedItems = $newItems->groupBy('brg_id');

                return response()->json([
                    'groupedItems' => $groupedItems,
                ]);
            } elseif ($type == 'details') {

                $details = DB::table('tr_reqskm_detail as a')
                    ->join('m_brg as b', 'a.brg_id', '=', 'b.brg_id')
                    ->join('m_brg_spek as c', 'a.spek_id', '=', 'c.spek_id')
                    ->select('a.id', 'b.brg_id', 'b.nm_brg', 'a.qty_beli', 'a.satuan_beli', 'a.qty_std', 'a.satuan_std', 'c.konversi1', 'c.spek_id', 'c.spek')
                    ->where('no_reqskm', $no_req)
                    ->where('a.status', 0)
                    ->get();

                return DataTables::of($details)->make(true);
            }
        }
        return view('pages.permintaan-skm.edit', compact('user', 'tgl', 'no_reqskm', 'no_req'));
    }

    public function updateHistory(Request $request, string $no_reqskm)
    {
        $no_req = str_replace('-', '/', $no_reqskm);
        $responseMessageEdit = '';
        $responseMessageCreate = '';
        $last = $request->input('last');

        DB::beginTransaction();
        try {
            if (!empty($request->items)) {
                foreach ($request->items as $item) {
                    if ($last == 'edit') {
                        $data_tr_krmskm_detail = TrReqSKMDetail::where('no_reqskm', $no_req)
                            ->where('id', $item['id'])
                            ->where('brg_id', $item['brg_id'])
                            ->where('spek_id', $item['spek_id'])
                            ->first();

                        if ($data_tr_krmskm_detail) {
                            $nama = Barang::where('brg_id', $item['brg_id'])->value('nm_brg');
                            $data_tr_krmskm_detail->update([
                                'qty_beli' => $item['qty_beli'],
                                'qty_std' => $item['qty_std'],
                            ]);
                            $responseMessageEdit = 'Data ' . $nama . ' berhasil diubah. Menjadi Qty : ' . $item['qty_beli'];
                        }
                    } elseif ($last == 'create') {
                        $nama = Barang::where('brg_id', $item['brg_id'])->value('nm_brg');
                        TrReqSKMDetail::create([
                            'no_reqskm' => $no_req,
                            'brg_id' => $item['brg_id'],
                            'spek_id' => $item['spek_id'],
                            'qty_beli' => $item['qty_beli'],
                            'qty_std' => $item['qty_std'],
                            'satuan_beli' => $item['satuan_beli'],
                            'satuan_std' => $item['satuan_std'],
                            'ket' => $item['spek'],
                        ]);
                        $responseMessageCreate = 'Data ' . $nama . ' berhasil ditambahkan. dengan Qty : ' . $item['qty_beli'] . ' ' . $item['satuan_beli'];
                    }
                }
            }

            DB::commit();
            return response()->json(['code' => 200, 'messageCreate' => $responseMessageCreate, 'messageEdit' => $responseMessageEdit]);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['message' => $ex->getMessage(), 'code' => 500], 200);
        }
    }

    public function destroyHeader(string $no_reqskm)
    {
        $no_req = str_replace('-', '/', $no_reqskm);
        DB::beginTransaction();

        try {
            TrReqSkm::where('no_krmskm', $no_req)->update(['status' => 1]);
            DB::commit();
            return response()->json(['message' => 'Data transaksi berhasil dihapus']);
        } catch (\Exception $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
        }
    }

    public function destroyDetail(Request $request, string $no_reqskm)
    {
        $no_req = str_replace('-', '/', $no_reqskm);
        $responseMessage = '';
        DB::beginTransaction();

        try {
            $brg_id = $request->brg_id;
            $spek_id = $request->spek_id;
            $nama = Barang::where('brg_id', $brg_id)->value('nm_brg');
            $spek = BarangSpek::where('spek_id', $spek_id)->value('spek');

            TrReqSKMDetail::where('no_trm', $no_req)
                ->where('brg_id', $brg_id)
                ->where('spek_id', $spek_id)
                ->update(['status' => 1, 'cek' => 2]);

            $responseMessage = 'Data ' . $nama . ' dengan detail ' . $spek . ' berhasil dihapus';
            DB::commit();
            return response()->json(['code' => 200, 'message' => $responseMessage]);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['message' => $ex->getMessage()], 400);
        }
    }

    public function indexTerima(Request $request)
    {
        $user = $this->userAuth();
        $path = 'penerimaan-barang.';

        if ($request->ajax()) {
            $pengirimans = TrKrmSKM::where('status', 0)
                ->where('aktif', 0)
                ->orderBy('no_krmskm', 'desc')
                ->get();

            return DataTables::of($pengirimans)
                ->addColumn('action', function ($object) use ($path) {
                    $no = str_replace('/', '-', $object->no_krmskm);
                    $html = '';
                    $html .= '<a href="' . route($path . 'createTerima', ['no_krmskm' => $no]) . '" class="btn btn-info waves-effect waves-light mx-1">'
                        . '<i class="bx bx-transfer-alt align-middle me-2 font-size-18"></i> Proses</a>';
                    $html .= '<button class="btn btn-secondary waves-effect waves-light btn-detail me-2" data-bs-toggle="modal" data-bs-target="#detailModal">'
                        . '<i class="bx bx-detail font-size-18 align-middle me-2"></i> Detail</button>';
                    return $html;
                })
                ->rawColumns(['action'])
                ->make(true);
        }
        return view('pages.terima-barang-skm.index', compact('user'));
    }

    public function detailTerima(Request $request)
    {
        $details = DB::table('tr_krmskm as a')
            ->join('tr_krmskm_detail as b', 'a.no_krmskm', '=', 'b.no_krmskm')
            ->join('m_brg as c', 'b.brg_id', '=', 'c.brg_id')
            ->join('m_brg_spek as d', 'b.spek_id', '=', 'd.spek_id')
            ->where('a.no_krmskm', $request->no_krmskm)
            ->where('a.status', 0)
            ->select('c.nm_brg', 'd.spek', 'b.qty_beli', 'b.satuan_beli')
            ->get();

        return DataTables::of($details)->make(true);
    }

    public function createTerima(string $no_krmskm, Request $request)
    {
        $user = $this->userAuth();
        $no_krm = str_replace('-', '/', $no_krmskm);
        $no_req = TrKrmSKMDetail::where('no_krmskm', $no_krm)->value('no_reqskm');

        if ($request->ajax()) {
            $barang_krms = DB::table('tr_krmskm_detail as a')
                ->join('tr_reqskm_detail as b', function ($join) {
                    $join->on('a.no_reqskm', '=', 'b.no_reqskm')
                        ->on('a.spek_id', '=', 'b.spek_id');
                })
                ->join('m_brg_spek as c', 'a.spek_id', '=', 'c.spek_id')
                ->join('m_brg as d', 'c.brg_id', '=', 'd.brg_id')
                ->select(
                    'a.brg_id',
                    'd.nm_brg',
                    'c.spek_id',
                    'c.spek',
                    'b.qty_beli as qty_minta',
                    'a.qty_beli as qty_kirim',
                    'a.satuan_beli'
                )
                ->where('a.no_krmskm', $no_krm)
                ->where('a.status', 0)
                ->groupBy('a.brg_id', 'd.nm_brg', 'c.spek_id', 'c.spek', 'a.satuan_beli', 'b.qty_beli', 'a.qty_beli')
                ->get();

            return DataTables::of($barang_krms)
                ->addColumn('action', function ($object) {
                    return '<div class="d-flex form-check font-size-18">
                        <input type="checkbox" class="form-check-input check-barang" value="' . $object->spek_id . '"></div>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.terima-barang-skm.create', compact('user', 'no_krmskm', 'no_krm', 'no_req'));
    }

    public function storeTerima(Request $request)
    {
        $no_krmskms = $request->no_krmskm;
        $userId = Auth::user();
        $penerima = $userId->user_id;
        $check_barang = $request->spek_id;

        DB::beginTransaction();
        try {
            $gudang_id = TrKrmSKM::where('no_krmskm', $no_krmskms)->value('gudang_id');

            $qty = TrKrmSKMDetail::where('no_krmskm', $no_krmskms)
                ->where('spek_id', $check_barang)
                ->value('qty_beli');

            TrKrmSKM::where('no_krmskm', $no_krmskms)
                ->update([
                    'tgl_trm' => $request->tgl_trm,
                    'penerima' => $penerima,
                    'aktif' => 1,
                ]);

            foreach ($check_barang as $spekId) {
                $detailPengiriman = TrKrmSKMDetail::where('no_krmskm', $no_krmskms)
                    ->where('spek_id', $spekId)
                    ->first();

                if ($detailPengiriman) {
                    $detailPengiriman->update([
                        'diterima' => 0,
                    ]);
                }
            }
            DB::commit();

            return response()->json(['message' => 'Data penerimaan barang berhasil ditambahkan', 'code' => 200], 200);
        } catch (\Exception $ex) {
            DB::rollBack();

            return response()->json(['message' => $ex->getMessage(), 'code' => 500], 200);
        }
    }

    public function indexTerimaHistory(Request $request)
    {
        $user = $this->userAuth();

        if ($request->ajax()) {
            $penerimaans = TrKrmSKM::where('status', 0)
                ->where('aktif', 1);

            $request->date_start ? $penerimaans->where('tgl_trm', '>=', $request->date_start) : null;
            $request->date_end ? $penerimaans->where('tgl_trm', '<=', $request->date_end) : null;
            $penerimaans = $penerimaans->orderBy('no_krmskm', 'desc')
                ->get();

            return DataTables::of($penerimaans)
                ->addColumn('action', function () {
                    return '<button class="btn btn-secondary waves-effect waves-light btn-detail me-2" data-bs-toggle="modal" data-bs-target="#detailModal">'
                        . '<i class="bx bx-detail font-size-18 align-middle me-2"></i>Detail</button>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.terima-barang-skm.history', compact('user'));
    }

    public function detailTerimaHistory(Request $request)
    {
        $details = DB::table('tr_krmskm as a')
            ->join('tr_krmskm_detail as b', 'a.no_krmskm', '=', 'b.no_krmskm')
            ->join('m_brg as c', 'b.brg_id', '=', 'c.brg_id')
            ->join('m_brg_spek as d', 'b.spek_id', '=', 'd.spek_id')
            ->where('a.no_krmskm', $request->no_krmskm)
            ->where('a.status', 0)
            ->where('b.diterima', 0)
            ->select('a.no_krmskm', 'c.nm_brg', 'd.spek', 'b.qty_beli', 'b.satuan_beli')
            ->get();

        return DataTables::of($details)->make(true);
    }
}
