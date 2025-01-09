<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Barang;
use App\Models\Admin\Gudang;
use App\Models\Admin\TrKrmSKM;
use App\Models\Admin\TrKrmSKMDetail;
use App\Models\Admin\TrReqSKM;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class TrKrmSKMController extends Controller
{
    public function userAuth()
    {
        $user = Auth::guard('web')->user();
        return $user;
    }

    public function indexKRMSKM(Request $request)
    {
        $user = $this->userAuth();
        $path = 'pengiriman-gudang-utama.';

        $permintaans = DB::table('tr_reqskm as a')
            ->leftJoin('tr_krmskm as b', 'a.no_reqskm', '=', 'b.no_reqskm')
            ->select('a.no_reqskm', 'a.tgl as tgl_minta', 'b.tgl_krm', 'b.no_krmskm', 'a.aktif as aktif_minta')
            ->where('a.status', 0)
            ->where('a.aktif', 0)
            ->distinct()
            ->orderBy('a.tgl', 'desc')
            ->get();

        if ($request->ajax()) {
            return DataTables::of($permintaans)
                ->addColumn('action', function ($object) use ($path) {
                    $no = str_replace('/', '-', $object->no_reqskm);
                    $prosesButton = '<a href="' . route($path . 'create', ['no_reqskm' => $no]) . '" class="btn btn-info waves-effect waves-light mx-1">'
                        . '<i class="bx bx-transfer-alt align-middle me-2 font-size-18"></i> Proses</a>';
                    $detailButton = '<button class="btn btn-secondary waves-effect waves-light btn-detail me-2" data-bs-toggle="modal" data-bs-target="#detailModal">'
                        . '<i class="bx bx-detail font-size-18 align-middle me-2"></i>Detail</button>';

                    $html = $prosesButton . $detailButton;

                    return $html;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.pengiriman-gu.index', compact('user'));
    }

    public function detailKRMSKM(Request $request)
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

    public function create(Request $request, string $no_reqskm)
    {
        $user = $this->userAuth();
        $no_req = str_replace('-', '/', $no_reqskm);
        $prefix = 'SJ/GU/';

        $lastEntry = TrKrmSKM::where('no_krmskm', 'LIKE', "{$prefix}%")
            ->orderBy('no_krmskm', 'desc')
            ->first();

        $newNumber = $lastEntry ? intval(substr($lastEntry->no_krmskm, -3)) + 1 : 1;
        $no_krmskm = "{$prefix}" . date('y/m/' . str_pad($newNumber, 3, '0', STR_PAD_LEFT));

        $gudang_id = Gudang::where('gudang_id', 'GU001')->value('gudang_id');

        if ($request->ajax()) {
            $type = $request->input('type');

            if ($type == 'details') {
                $details = DB::table('tr_reqskm_detail as a')
                    ->join('m_brg as b', 'a.brg_id', '=', 'b.brg_id')
                    ->join('m_brg_spek as c', 'a.spek_id', '=', 'c.spek_id')
                    ->select('b.brg_id', 'b.nm_brg', 'a.qty_beli', 'a.qty_std', 'a.satuan_beli', 'c.satuan1', 'c.satuan2', 'c.konversi1', 'c.spek_id', 'c.spek')
                    ->where('a.no_reqskm', $no_req)
                    ->where('a.status', 0)
                    ->get();

                return DataTables::of($details)->make(true);
            } elseif ($type == 'barangs') {
                $barangs = Barang::where('status', 0)
                    ->orderBy('brg_id', 'asc')
                    ->get();

                return DataTables::of($barangs)->make(true);
            }
        }

        return view('pages.pengiriman-gu.create', compact('user', 'no_krmskm', 'no_reqskm', 'no_req', 'gudang_id'));
    }

    public function store(Request $request)
    {
        $no_krmskm = $request->no_krmskm;
        $gudang_id = $request->gudang_id;
        $no_reqskm = $request->no_reqskm;

        $check = TrKrmSKM::where('no_krmskm', $no_krmskm)->first();
        if ($check) {
            return response()->json(['message' => 'No. Pengiriman sudah tersedia', 'code' => 409], 200);
        }

        DB::beginTransaction();
        try {
            TrKrmSKM::create([
                'no_krmskm' => $no_krmskm,
                'no_reqskm' => $no_reqskm,
                'tgl_krm' => $request->tgl_krm,
                'gudang_id' => $gudang_id,
            ]);

            $permintaan = TrReqSKM::where('no_reqskm', $no_reqskm)
                ->where('status', 0)
                ->first();

            if ($permintaan) {
                $permintaan->update([
                    'aktif' => 1,
                ]);
            }

            foreach ($request->items as $item) {
                TrKrmSKMDetail::create([
                    'no_krmskm' => $no_krmskm,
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

            return response()->json(['message' => 'Data pengiriman ke Gudang SKM berhasil ditambahkan', 'code' => 200], 200);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['message' => $ex->getMessage(), 'code' => 500], 200);
        }
    }

    public function indexHistory(Request $request)
    {
        $user = $this->userAuth();
        $path = 'pengiriman-gudang-utama.';

        if ($request->ajax()) {
            $pengirimans = TrKrmSKM::where('status', 0)
                ->orderBy('tgl_krm', 'desc')
                ->get();

            return DataTables::of($pengirimans)
                ->addColumn('action', function ($object) use ($path, $user) {
                    $no = str_replace('/', '-', $object->no_krmskm);
                    $html = '';

                    if ($object->aktif == 0) {
                        $html = '<a href="' . route($path . 'editHistory', ['no_krmskm' => $no]) . '" class="btn btn-success waves-effect waves-light mx-1">'
                            . ' <i class="bx bx-edit align-middle me-2 font-size-18"></i> Edit</a>';
                        $html .= '<button class="btn btn-secondary waves-effect waves-light btn-detail mx-1" data-bs-toggle="modal" data-bs-target="#detailModal">'
                            . '<i class="bx bx-detail font-size-18 align-middle me-2"></i>Detail</button>';
                        if ($user->role == 'devi1' || $user->role == 'devi2' || $user->role == 'gdb' || $user->role == 'skm') {
                            $html .= '<button class="btn btn-danger waves-effect waves-light mx-1 btn-delete">'
                                . ' <i class="bx bx-trash align-middle me-2 font-size-18" ></i> Hapus</button>';
                        }
                    } elseif ($object->aktif == 1) {
                        $html = '<button class="btn btn-secondary waves-effect waves-light btn-detail mx-1" data-bs-toggle="modal" data-bs-target="#detailModal">'
                            . '<i class="bx bx-detail font-size-18 align-middle me-2"></i>Detail</button>';
                        if ($user->role == 'devi1' || $user->role == 'devi2' || $user->role == 'gdb' || $user->role == 'skm') {
                            $html .= '<button class="btn btn-danger waves-effect waves-light mx-1 btn-delete">'
                                . ' <i class="bx bx-trash align-middle me-2 font-size-18" ></i> Hapus</button>';
                        }
                    }

                    return $html;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.pengiriman-gu.history', compact('user'));
    }

    public function detailHistory(Request $request)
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

    public function editHistory(Request $request, string $no_krmskm)
    {
        $user = $this->userAuth();
        $no_krm = str_replace('-', '/', $no_krmskm);

        $no_req = TrKrmSKM::where('no_krmskm', $no_krm)
            ->where('status', 0)
            ->value('no_reqskm');

        $tgl_krm = TrKrmSKM::where('no_krmskm', $no_krm)
            ->where('status', 0)
            ->value('tgl_krm');

        if ($request->ajax()) {
            $details = DB::table('tr_krmskm_detail as a')
                ->join('m_brg as b', 'a.brg_id', '=', 'b.brg_id')
                ->join('m_brg_spek as c', 'a.spek_id', '=', 'c.spek_id')
                ->select('a.id', 'b.brg_id', 'b.nm_brg as nama', 'a.qty_beli', 'a.satuan_beli', 'a.qty_std', 'a.satuan_std', 'c.konversi1', 'c.spek_id')
                ->where('no_krmskm', $no_krm)
                ->where('a.status', 0)
                ->get();

            return DataTables::of($details)->make(true);

        }

        return view('pages.pengiriman-gu.edit', compact('user', 'tgl_krm', 'no_krmskm', 'no_krm', 'no_req'));
    }

    public function updateHistory(Request $request, string $no_krmskm)
    {
        $no_krm = str_replace('-', '/', $no_krmskm);
        $responseMessage = '';

        DB::beginTransaction();
        try {
            if (!empty($request->items)) {
                foreach ($request->items as $item) {
                    $data_tr_krmskm_detail = TrKrmskmDetail::where('no_krmskm', $no_krm)
                        ->where('id', $item['id'])
                        ->where('brg_id', $item['brg_id'])
                        ->where('spek_id', $item['spek_id'])
                        ->first();

                    if ($data_tr_krmskm_detail) {
                        $nama = Barang::where('brg_id', $item['brg_id'])->value('nm_brg');
                        $data_tr_krmskm_detail->update([
                            'qty_beli' => $item['qty_beli'],
                            'qty_std' => $item['qty_std'],
                            'cek' => 1,
                        ]);
                        $responseMessage = 'Data ' . $nama . ' berhasil diubah. Menjadi Qty : ' . $item['qty_beli'];
                    }
                }
            } else {
                $data_tr_krmskm = TrKrmskm::where('no_krmskm', $no_krm)->first();
                $data_tr_krmskm->update([
                    'tgl_krm' => $request->tgl_krm,
                    'cek' => 1,
                ]);
                $responseMessage = 'Data transaksi berhasil diubah.';
            }
            DB::commit();
            return response()->json(['code' => 200, 'message' => $responseMessage]);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['message' => $ex->getMessage(), 'code' => 500], 200);
        }
    }

    public function destroyHeader(string $no_krmskm)
    {
        $no_krm = str_replace('-', '/', $no_krmskm);
        DB::beginTransaction();

        try {
            TrKrmSkm::where('no_krmskm', $no_krm)->update(['status' => 1]);
            DB::commit();
            return response()->json(['message' => 'Data transaksi berhasil dihapus']);
        } catch (\Exception $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
        }
    }
}
