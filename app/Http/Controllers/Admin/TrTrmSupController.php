<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Barang;
use App\Models\Admin\BarangSpek;
use App\Models\Admin\Gudang;
use App\Models\Admin\Supplier;
use App\Models\Admin\TrTrmSup;
use App\Models\Admin\TrTrmSupDetail;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class TrTrmSupController extends Controller
{
    public function userAuth()
    {
        $user = Auth::guard('web')->user();

        return $user;
    }

    public function create(Request $request)
    {
        $user = $this->userAuth();

        $lastEntry = TrTrmSup::orderBy('no_trm', 'desc')
            ->first();

        $newNumber = $lastEntry ? intval(substr($lastEntry->no_trm, -3)) + 1 : 1;
        $no_trm = 'RCV/GU/' . date('y/m/' . str_pad($newNumber, 3, '0', STR_PAD_LEFT));
        $gudang_id = Gudang::where('gudang_id', 'GU001')->value('gudang_id');
        $suppliers = Supplier::where('status', 0)->get();

        if ($request->ajax()) {
            $type = $request->input('type');

            if ($type == 'barangs') {
                $barangs = Barang::where('status', 0)
                    ->orderBy('brg_id', 'asc')
                    ->where('brg_id', 'LIKE', 'BPR%')
                    ->get();

                return DataTables::of($barangs)->make(true);
            } elseif ($type == 'speks') {
                $speks = DB::table('m_brg_spek as a')
                    ->join('m_brg as b', 'a.brg_id', '=', 'b.brg_id')
                    ->select('b.brg_id', 'b.nm_brg', 'a.satuan1', 'a.satuan2', 'a.konversi1', 'a.spek_id', 'a.spek')
                    ->where('spek_id', 'LIKE', 'BPR%')
                    ->where('a.brg_id', $request->brg_id)
                    ->where('a.status', 0)
                    ->get();

                return DataTables::of($speks)->make(true);
            }
        }

        return view('pages.penerimaan-supplier.create', compact('user', 'no_trm', 'gudang_id', 'suppliers'));
    }

    public function store(Request $request)
    {
        $no_trm = $request->no_trm;
        $gudang_id = $request->gudang_id;

        $check = TrTrmSup::where('no_trm', $no_trm)->first();
        if ($check) {
            return response()->json(['message' => 'No. Penerimaan Sudah Tersedia', 'code' => 409], 200);
        }

        DB::beginTransaction();
        try {
            TrTrmSup::create([
                'no_trm' => $no_trm,
                'tgl_trm' => $request->tgl_trm,
                'tgl_jth_tmp' => $request->tgl_jth_tmp,
                'no_sj' => $request->no_sj,
                'supplier_id' => $request->supplier_id,
                'gudang_id' => $gudang_id,
            ]);

            foreach ($request->items as $item) {
                TrTrmSupDetail::create([
                    'no_trm' => $no_trm,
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

            return response()->json(['message' => 'Data penerimaan supplier berhasil ditambahkan', 'code' => 200], 200);
        } catch (\Exception $ex) {
            DB::rollBack();

            return response()->json(['message' => $ex->getMessage(), 'code' => 500], 200);
        }
    }

    public function indexHistory(Request $request)
    {
        $user = $this->userAuth();
        $path = 'penerimaan-supplier.';
        $suppliers = Supplier::where('status', 0)->get();

        if ($request->ajax()) {
            $tr_trmsups = DB::table('tr_trmsup as a')
                ->join('m_supplier as b', 'a.supplier_id', '=', 'b.supplier_id')
                ->select('a.no_trm', 'a.tgl_trm', 'a.tgl_jth_tmp', 'a.no_sj', 'b.nama', 'a.status')
                ->where('a.status', 0);

            $request->supplier ? $tr_trmsups->where('b.supplier_id', $request->supplier) : null;
            $request->month ? $tr_trmsups->whereRaw('DATE_FORMAT(a.tgl_trm, "%Y-%m") = ?', [$request->month]) : null;
            $terima = $tr_trmsups->orderBy('no_trm', 'desc')->get();

            return DataTables::of($terima)
                ->addColumn('action', function ($object) use ($path, $user) {
                    $no = str_replace('/', '-', $object->no_trm);
                    $html = '';

                    $html = '<a href="' . route($path . 'editHistory', ['no_trm' => $no]) . '" class="btn btn-success waves-effect waves-light mx-1">'
                        . '<i class="bx bx-edit align-middle me-2 font-size-18"></i> Edit</a>';
                    $html .= '<button class="btn btn-secondary waves-effect waves-light btn-detail mx-1" data-bs-toggle="modal" data-bs-target="#detailModal">'
                        . '<i class="bx bx-detail font-size-18 align-middle me-2"></i>Detail</button>';

                    if ($user->role == 'devi1' || $user->role == 'devi2' || $user->role == 'gdb' || $user->role == 'skm') {
                        $html .= '<button class="btn btn-danger waves-effect waves-light mx-1 btn-delete">'
                            . '<i class="bx bx-trash align-middle me-2 font-size-18"></i> Hapus</button>';
                    }

                    return $html;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.penerimaan-supplier.index', compact('user', 'suppliers'));
    }

    public function editHistory(Request $request, string $no_trm)
    {
        $user = $this->userAuth();
        $no_trms = str_replace('-', '/', $no_trm);

        $data_supplier = DB::table('tr_trmsup as a')
            ->join('m_supplier as b', 'a.supplier_id', '=', 'b.supplier_id')
            ->where('a.no_trm', $no_trms)
            ->value('a.supplier_id');

        $suppliers = Supplier::where('status', 0)->get();

        $tgl_trm = TrTrmSup::where('no_trm', $no_trms)
            ->where('status', 0)
            ->value('tgl_trm');

        $tgl_jth_tmp = TrTrmSup::where('no_trm', $no_trms)
            ->where('status', 0)
            ->value('tgl_jth_tmp');

        $no_sj = TrTrmSup::where('no_trm', $no_trms)
            ->where('status', 0)
            ->value('no_sj');

        if ($request->ajax()) {
            $details = DB::table('tr_trmsup_detail as a')
                ->join('m_brg as b', 'a.brg_id', '=', 'b.brg_id')
                ->join('m_brg_spek as c', 'a.spek_id', '=', 'c.spek_id')
                ->select('a.id', 'b.brg_id', 'b.nm_brg as nama', 'a.qty_beli', 'a.satuan_beli', 'a.qty_std', 'a.satuan_std', 'c.konversi1')
                ->where('no_trm', $no_trms)
                ->where('a.status', 0)
                ->get();

            return DataTables::of($details)->make(true);
        }

        return view('pages.penerimaan-supplier.edit', compact('user', 'no_sj', 'data_supplier', 'suppliers', 'tgl_trm', 'tgl_jth_tmp', 'no_trm', 'no_trms'));
    }

    public function updateHistory(Request $request, string $no_trm)
    {
        $no_trms = str_replace('-', '/', $no_trm);
        $responseMessageEdit = '';
        $responseMessageCreate = '';
        $last = $request->input('last');

        DB::beginTransaction();
        try {
            if (!empty($request->items)) {
                foreach ($request->items as $item) {
                    if ($last == 'edit') {
                        $data_tr_trmsup_detail = TrTrmSupDetail::where('no_trm', $no_trms)
                            ->where('id', $item['id'])
                            ->where('brg_id', $item['brg_id'])
                            ->where('spek_id', $item['spek_id'])
                            ->first();

                        if ($data_tr_trmsup_detail) {
                            $nama = Barang::where('brg_id', $item['brg_id'])->value('nm_brg');
                            $data_tr_trmsup_detail->update([
                                'qty_beli' => $item['qty_beli'],
                                'qty_std' => $item['qty_std'],
                                'cek' => 1,
                            ]);
                            $responseMessage = 'Data ' . $nama . ' berhasil diubah. Menjadi Qty : ' . $item['qty_beli'];
                        }
                    } elseif ($last == 'create') {
                        $nama = Barang::where('brg_id', $item['brg_id'])->value('nm_brg');
                        TrTrmSupDetail::create([
                            'no_trm' => $no_trms,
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
            } else {
                $data_tr_trmsup = TrTrmSup::where('no_trm', $no_trms)->first();
                if ($data_tr_trmsup) {
                    $data_tr_trmsup->update([
                        'tgl_trm' => $request->tgl_trm,
                        'tgl_jth_tmp' => $request->tgl_jth_tmp,
                        'no_sj' => $request->no_sj,
                        'supplier_id' => $request->supplier_id,
                        'cek' => 1,
                    ]);
                    $responseMessage = 'Data transaksi berhasil diubah.';
                }
            }
            DB::commit();

            return response()->json(['code' => 200, 'messageCreate' => $responseMessageCreate, 'messageEdit' => $responseMessageEdit, 'message' => $responseMessage]);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['message' => 'Terjadi kesalahan: ' . $ex->getMessage(), 'code' => 500], 500);
        }
    }

    public function detailHistory(Request $request)
    {
        $details = DB::table('tr_trmsup as a')
            ->join('tr_trmsup_detail as b', 'a.no_trm', '=', 'b.no_trm')
            ->join('m_brg as c', 'b.brg_id', '=', 'c.brg_id')
            ->join('m_brg_spek as d', 'b.spek_id', '=', 'd.spek_id')
            ->where('a.no_trm', $request->no_trm)
            ->where('a.status', 0)
            ->where('b.status', 0)
            ->select('c.nm_brg', 'd.spek', 'b.qty_beli', 'b.satuan_beli')
            ->get();

        return DataTables::of($details)->make(true);
    }

    public function destroyHeader(string $no_trm)
    {
        $no_terima = str_replace('-', '/', $no_trm);
        DB::beginTransaction();

        try {
            TrTrmSup::where('no_trm', $no_terima)->update(['status' => 1, 'cek' => 2]);
            DB::commit();

            return response()->json(['message' => 'Data transaksi berhasil dihapus']);
        } catch (\Exception $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
        }
    }

    public function destroyDetail(Request $request, string $no_trm)
    {
        $no_terima = str_replace('-', '/', $no_trm);
        $responseMessage = '';
        DB::beginTransaction();

        try {
            $brg_id = $request->brg_id;
            $spek_id = $request->spek_id;
            $nama = Barang::where('brg_id', $brg_id)->value('nm_brg');
            $spek = BarangSpek::where('spek_id', $spek_id)->value('spek');

            TrTrmSupDetail::where('no_trm', $no_terima)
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

    public function exportPDF(string $no_trm)
    {
        $no_trms = str_replace('_', '/', $no_trm);
        $sj_header = DB::table('tr_sj as a')
            ->join('m_cust as b', 'a.cust_id', '=', 'b.cust_id')
            ->select('a.no_sj', 'a.tgl', 'b.nama', 'b.alamat_sj', 'b.kota_sj', 'a.no_po', 'a.no_segel', 'a.no_pol', 'a.driver')
            ->where('a.no_sj', $no_suja)
            ->where('a.status', 0)
            ->first();

        $sj_details = DB::table('tr_sj as a')
            ->join('tr_sj_detail as b', 'a.no_sj', '=', 'b.no_sj')
            ->join('m_brg_spek as c', 'b.spek_id', '=', 'c.spek_id')
            ->select('a.no_sj', 'c.spek', 'c.pc', 'b.qty_karton', 'b.qty_total', 'b.ket', 'b.no_batch')
            ->where('a.no_sj', $no_suja)
            ->where('a.status', 0)
            ->get();

        $title = 'Laporan Surat Jalan ' . $no_sj;

        $pdf = PDF::loadView('pages.export.penerimaan-supplier', compact('sj_header', 'sj_details', 'title'));

        return $pdf->download($title . '.pdf');
    }
}
