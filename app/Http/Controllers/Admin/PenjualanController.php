<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\ActUser;
use App\Models\Admin\Armada;
use App\Models\Admin\BarangSpek;
use App\Models\Admin\TrHMSPO;
use App\Models\Admin\TrHMSPODetail;
use App\Models\Admin\TrInv;
use App\Models\Admin\TrInvDetail;
use App\Models\Admin\TrInvSum;
use App\Models\Admin\TrSJ;
use App\Models\Admin\TrSJDetail;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\HistoryInvoiceExport;
use NumberToWords\NumberToWords;
use Yajra\DataTables\DataTables;

class PenjualanController extends Controller
{
    public function userAuth()
    {
        $user = Auth::guard('web')->user();
        return $user;
    }

    public function createPO(Request $request)
    {
        $user = $this->userAuth();

        if ($request->ajax()) {
            $speks = DB::table('m_brg as a')
                ->join('m_brg_spek as b', 'a.brg_id', '=', 'b.brg_id')
                ->where('a.status', 0)
                ->where('b.status', 0)
                ->where('b.spek_id', 'LIKE', 'BJR%')
                ->where('b.satuan1', 'Karton')
                ->orderBy('a.brg_id', 'ASC')
                ->get();

            return DataTables::of($speks)->make(true);
        }

        return view('pages.po.create', compact('user'));
    }

    public function storePO(Request $request)
    {
        $no_po = $request->no_po;

        if (TrHMSPO::where('no_po', $no_po)->exists()) {
            return response()->json(['message' => 'No. PO Sudah Tersedia', 'code' => 409], 200);
        }

        DB::beginTransaction();
        try {
            $tr_po = TrHMSPO::create([
                'no_po' => $no_po,
                'tgl' => $request->tgl,
            ]);

            foreach ($request->items as $item) {
                TrHMSPODetail::create([
                    'no_po' => $tr_po->no_po,
                    'spek_id' => $item['spek_id'],
                    'qty_po' => $item['qty_po'],
                    'harga_po' => $item['harga_per_unit'],
                    'total' => $item['total_harga'],
                    'isi_karton' => $item['konversi1'],
                    'harga_pack' => $item['harga_per_unit'] / $item['konversi1'],
                    'tgl_krm' => $item['tgl_krm'],
                ]);
            }

            ActUser::create([
                'user_id' => Auth::id(),
                'modul' => 'PO',
                'aktivitas' => 'Tambah',
            ]);

            DB::commit();

            return response()->json(['message' => 'Data PO berhasil ditambahkan', 'code' => 200], 200);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['message' => $ex->getMessage(), 'code' => 500], 200);
        }
    }

    public function indexHistoryPO(Request $request)
    {
        $user = $this->userAuth();
        $path = 'penjualan.';

        if ($request->ajax()) {
            $tr_po = TrHMSPO::where('status', 0);

            $request->date_start ? $tr_po->where('tgl', '>=', $request->date_start) : null;
            $request->date_end ? $tr_po->where('tgl', '<=', $request->date_end) : null;
            $tr_po = $tr_po->orderBy('tgl', 'DESC')->orderBy('no_po', 'DESC')->get();

            return DataTables::of($tr_po)
                ->addColumn('action', function ($object) use ($path, $user) {
                    $no = str_replace('/', '_', $object->no_po);
                    $html = '';
                    if ($user->role == 'gdb' || $user->role == 'finance1') {
                        $html = '<a href="' . route($path . 'editHistoryPO', ['no_po' => $no]) . '" class="btn btn-success waves-effect waves-light mx-1" style="border-radius: 10px; font-size: 14px; font-weight: 600;">'
                            . ' <i class="bx bx-edit align-middle me-2 font-size-18"></i> Edit</a>';
                    }

                    $html .= '<button class="btn btn-secondary waves-effect waves-light btn-detail mx-1" style="border-radius: 10px; font-size: 14px; font-weight: 600;" data-bs-toggle="modal" data-bs-target="#detailModal">'
                        . '<i class="bx bx-detail font-size-18 align-middle me-2"></i> Detail</button>';

                    if ($user->role == 'gdb') {
                        $html .= '<button class="btn btn-danger waves-effect waves-light mx-1 btn-delete" style="border-radius: 10px; font-size: 14px; font-weight: 600;">'
                            . ' <i class="bx bx-trash align-middle me-2 font-size-18" ></i> Hapus</button>';
                    }

                    return $html;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.po.index', compact('user'));
    }

    public function detailHistoryPO(Request $request)
    {
        $details = DB::table('tr_hms_po as a')
            ->join('tr_hms_po_detail as b', 'a.no_po', '=', 'b.no_po')
            ->join('m_brg_spek as c', 'b.spek_id', '=', 'c.spek_id')
            ->join('m_brg as d', 'c.brg_id', '=', 'd.brg_id')
            ->where('a.status', 0)
            ->where('b.status', 0)
            ->where('c.status', 0)
            ->where('d.status', 0)
            ->where('b.no_po', $request->no_po)
            ->orderby('c.spek_id', 'ASC')
            ->get();

        return DataTables::of($details)->make(true);
    }

    public function editHistoryPO(Request $request, string $no_po)
    {
        $user = $this->userAuth();
        $no_pos = str_replace('_', '/', $no_po);

        $tgl = TrHMSPO::where('no_po', $no_pos)
            ->where('status', 0)
            ->value('tgl');

        if ($request->ajax()) {
            $type = $request->type;
            if ($type == 'newItems') {
                $newItems = DB::table('m_brg as a')
                    ->join('m_brg_spek as b', 'a.brg_id', '=', 'b.brg_id')
                    ->select('a.brg_id', 'a.nm_brg', 'b.spek_id', 'b.spek', 'b.satuan1', 'b.konversi1')
                    ->where('a.status', 0)
                    ->where('b.status', 0)
                    ->where('b.spek_id', 'LIKE', 'BJR%')
                    ->where('b.satuan1', 'Karton')
                    ->orderby('b.spek_id', 'ASC')
                    ->get();

                $groupedItems = $newItems->groupBy('brg_id');

                return response()->json([
                    'groupedItems' => $groupedItems,
                ]);
            } elseif ($type == 'details') {
                $details = DB::table('tr_hms_po_detail as a')
                    ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
                    ->join('m_brg as c', 'b.brg_id', '=', 'c.brg_id')
                    ->select('a.id', 'b.spek_id', 'b.spek', 'c.brg_id', 'c.nm_brg', 'a.qty_po', 'a.satuan_po', 'a.harga_po', 'a.total', 'a.tgl_krm', 'b.konversi1')
                    ->where('a.status', 0)
                    ->where('b.status', 0)
                    ->where('c.status', 0)
                    ->where('a.no_po', $no_pos)
                    ->orderby('b.spek_id', 'ASC')
                    ->get();

                return DataTables::of($details)->make(true);
            }
        }

        return view('pages.po.edit', compact('user', 'no_po', 'no_pos', 'tgl'));
    }

    public function updateHistoryPO(Request $request)
    {
        $no_po = $request->no_po;
        $responseMessageEdit = '';
        $responseMessageCreate = '';
        $last = $request->last;

        DB::beginTransaction();
        try {
            if (!empty($request->items)) {
                foreach ($request->items as $item) {
                    if ($last == 'edit') {
                        $data_tr_po_detail = TrHMSPODetail::where('no_po', $no_po)
                            ->where('id', $item['id'])
                            ->where('spek_id', $item['spek_id'])
                            ->first();

                        if ($data_tr_po_detail) {
                            $nama = BarangSpek::where('spek_id', $item['spek_id'])->value('spek');
                            $data_tr_po_detail->update([
                                'qty_po' => $item['qty_po'],
                                'harga_po' => $item['harga_po'],
                                'total' => $item['total'],
                                'tgl_krm' => $item['tgl_krm'],
                            ]);
                            $responseMessageEdit = 'Data ' . $nama . ' berhasil diubah. Menjadi Qty : ' . $item['qty_po'];
                        }
                    } elseif ($last == 'create') {
                        $nama = BarangSpek::where('spek_id', $item['spek_id'])->value('spek');
                        TrHMSPODetail::create([
                            'no_po' => $no_po,
                            'spek_id' => $item['spek_id'],
                            'qty_po' => $item['qty_po'],
                            'satuan_po' => $item['satuan_po'],
                            'harga_po' => $item['harga_po'],
                            'total' => $item['total'],
                            'isi_karton' => $item['isi_karton'],
                            'harga_pack' => $item['harga_po'] / $item['isi_karton'],
                            'tgl_krm' => $item['tgl_krm'],
                        ]);
                        $responseMessageCreate = 'Data ' . $nama . ' berhasil ditambahkan. dengan Qty : ' . $item['qty_po'] . ' ' . $item['satuan_po'];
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

    public function POdestroyHeader(string $no_po)
    {
        $no_pos = str_replace('-', '/', $no_po);

        DB::beginTransaction();
        try {
            TrHMSPO::where('no_po', $no_pos)->update(['status' => 1]);
            DB::commit();

            return response()->json(['message' => 'Data transaksi berhasil dihapus']);
        } catch (\Exception $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
        }
    }

    public function POdestroyDetail(Request $request, string $no_po)
    {
        $no_pos = str_replace('-', '/', $no_po);
        $responseMessage = '';
        DB::beginTransaction();

        try {
            $spek_id = $request->spek_id;
            $spek = BarangSpek::where('spek_id', $spek_id)->value('spek');

            TrHMSPODetail::where('no_po', $no_pos)
                ->where('spek_id', $spek_id)
                ->update(['status' => 1]);

            $responseMessage = 'Data ' . $spek . ' berhasil dihapus';
            DB::commit();

            return response()->json(['code' => 200, 'message' => $responseMessage]);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['message' => $ex->getMessage()], 400);
        }
    }

    public function createSJ(Request $request)
    {
        $user = $this->userAuth();
        $hms_poo = TrHMSPO::with('tr_hms_po_detail')->where('status', 0)->get();
        $armadas = Armada::where('status', 0)->get();

        if ($request->ajax()) {
            $no_po = $request->no_po;
            $speks = DB::table('v_updatehms as a')
                ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
                ->join('m_brg as c', 'b.brg_id', '=', 'c.brg_id')
                ->select('b.spek_id', 'c.nm_brg', 'b.spek', 'a.qty_po', 'a.qty_krm', 'a.selisih', 'b.satuan1', 'b.konversi1', 'b.satuan2')
                ->where('a.status', 0)
                ->where('b.status', 0)
                ->where('c.status', 0)
                ->where('a.no_po', $no_po)
                ->orderby('b.spek_id', 'ASC')
                ->get();

            return DataTables::of($speks)->make(true);
        }

        return view('pages.surat-jalan.create', compact('user', 'hms_poo', 'armadas'));
    }

    public function storeSJ(Request $request)
    {
        $no_sj = $request->no_sj;
        $tgl = $request->tgl;
        $items = json_decode($request->items, true);

        $prefix = 'SJ/PJSP-SCL/';

        // Mengambil tahun dan bulan dari tgl (misal '2024-12-05' -> '24/12')
        $yearMonth = date('y/m', strtotime($tgl));

        // Mendapatkan entri terakhir untuk tahun/bulan yang sama berdasarkan no_sj
        $lastEntry = TrSJ::where('no_sj', 'LIKE', "{$prefix}{$yearMonth}%")
            ->orderBy('no_sj', 'desc')
            ->first();

        // Menentukan nomor urut baru
        $newNumber = $lastEntry
            ? intval(substr($lastEntry->no_sj, -3)) + 1 // Jika ada entri sebelumnya, ambil 3 digit terakhir dari no_sj dan tambahkan 1
            : 1; // Jika tidak ada entri sebelumnya, mulai dengan nomor urut 1

        // Format no_sj
        $no_sj = "{$prefix}{$yearMonth}/" . str_pad($newNumber, 3, '0', STR_PAD_LEFT);

        // Periksa jika nomor invoice sudah ada
        if (TrSJ::where('no_sj', $no_sj)->exists()) {
            return response()->json(['message' => 'No. Surat Jalan Sudah Tersedia', 'code' => 409], 200);
        }

        DB::beginTransaction();
        try {
            $trSj = TrSJ::create([
                'no_sj' => $no_sj,
                'tgl' => $tgl,
                'no_po' => $request->no_po,
                'no_segel' => $request->no_segel,
                'no_pol' => $request->no_pol,
                'driver' => $request->driver,
            ]);

            foreach ($items as $item) {
                $id_po = DB::table('tr_hms_po as a')
                    ->join('tr_hms_po_detail as b', 'a.no_po', '=', 'b.no_po')
                    ->select('b.id')
                    ->where('b.spek_id', $item['spek_id'])
                    ->where('a.no_po', $request->no_po)
                    ->value('id');

                TrSJDetail::create([
                    'no_sj' => $trSj->no_sj,
                    'spek_id' => $item['spek_id'],
                    'qty_karton' => $item['selisih'],
                    'qty_total' => $item['qty_total'],
                    'no_batch' => ($item['no_batch'] === null) ? 0 : $item['no_batch'],
                    'ket' => $item['ket'] ?? $request->ket,
                    'id_po_detail' => $id_po,
                ]);
            }

            ActUser::create([
                'user_id' => Auth::id(),
                'modul' => 'Surat Jalan',
                'aktivitas' => 'Tambah',
            ]);

            DB::commit();

            return response()->json(['message' => 'Data surat jalan berhasil ditambahkan', 'code' => 200], 200);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['message' => $ex->getMessage(), 'code' => 500], 200);
        }
    }

    public function indexHistorySJ(Request $request)
    {
        $user = $this->userAuth();
        $path = 'penjualan.';

        $date_start = $request->date_start;
        $date_end = $request->date_end;

        $customers = DB::table('m_cust')->select('cust_id', 'nama')->where('status', 0)->get();
        $po_list = DB::table('tr_hms_po')->select('no_po')->where('status', 0)->get();

        $sj_list = DB::table('tr_sj')->select('no_sj')->where('status', 0)->whereMonth('tgl', '=', now()->month)->get();

        if ($request->ajax()) {
            $query = DB::table('tr_sj as a')
                ->join('m_cust as b', 'a.cust_id', '=', 'b.cust_id')
                ->join('m_armada as c', 'a.no_pol', '=', 'c.no_pol')
                ->select('a.no_sj', 'a.tgl', 'b.nama', 'a.no_po', 'a.no_segel', 'c.no_pol', 'a.driver')
                ->where('a.status', 0)
                ->where('b.status', 0)
                ->where('c.status', 0);

            $request->customer ? $query->where('a.cust_id', $request->customer) : null;
            $date_start ? $query->where('a.tgl', '>=', $date_start) : null;
            $date_end ? $query->where('a.tgl', '<=', $date_end) : null;
            $request->no_po ? $query->where('a.no_po', $request->no_po) : null;
            $request->no_sj ? $query->where('a.no_sj', $request->no_sj) : null;

            $no_suja = $query->distinct()->orderBy('a.tgl', 'DESC')->orderBy('a.no_sj', 'DESC')->get();

            return DataTables::of($no_suja)
                ->addColumn('action', function ($object) use ($path, $user) {
                    $no = str_replace('/', '_', $object->no_sj);
                    $html = '';
                    if ($user->role == 'gdb' || $user->role == 'gbj1') {
                        $html = '<a href="' . route($path . 'editHistorySJ', ['no_sj' => $no]) . '" class="btn btn-success waves-effect waves-light me-2" style="border-radius: 10px; font-size: 14px; font-weight: 600;">'
                            . ' <i class="bx bx-edit align-middle me-2 font-size-18"></i> Edit</a>';
                    }

                    $html .= '<button class="btn btn-secondary waves-effect waves-light btn-detail me-2" style="border-radius: 10px; font-size: 14px; font-weight: 600;" data-bs-toggle="modal" data-bs-target="#detailModal">'
                        . '<i class="bx bx-detail font-size-18 align-middle me-2"></i> Detail</button>';

                    $html .= '<a href="' . route($path . 'SJexportPDF', ['no_sj' => $no]) . '" class="btn btn-primary waves-effect waves-light" style="border-radius: 10px; font-size: 14px; font-weight: 600;">'
                        . ' <i class="bx bx-printer align-middle me-2 font-size-18"></i> Cetak PDF</a>';

                    return $html;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.surat-jalan.index', compact('user', 'customers', 'po_list', 'sj_list'));
    }

    public function editHistorySJ(Request $request, string $no_sj)
    {
        $user = $this->userAuth();
        $no_suja = str_replace('_', '/', $no_sj);

        $no_pos = TrSJ::where('no_sj', $no_suja)
            ->where('status', 0)->value('no_po');

        $tgl = TrSJ::where('no_sj', $no_suja)
            ->where('status', 0)->value('tgl');

        $segels = TrSJ::where('no_sj', $no_suja)
            ->where('status', 0)->value('no_segel');

        $data_pol = DB::table('tr_sj as a')
            ->join('m_armada as b', 'a.no_pol', '=', 'b.no_pol')
            ->where('a.status', 0)
            ->where('b.status', 0)
            ->where('a.no_sj', $no_suja)
            ->value('a.no_pol');

        $pols = Armada::where('status', 0)->get();

        $drivers = TrSJ::where('no_sj', $no_suja)
            ->where('status', 0)->value('driver');

        if ($request->ajax()) {
            $type = $request->type;

            if ($type == 'newItems') {
                $newItems = DB::table('v_updatehms as a')
                    ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
                    ->join('m_brg as c', 'b.brg_id', '=', 'c.brg_id')
                    ->select('b.spek_id', 'c.nm_brg', 'b.spek', 'a.qty_po', 'a.selisih', 'b.satuan1', 'b.konversi1', 'b.satuan2', 'a.no_po')
                    ->where('a.status', 0)
                    ->where('b.status', 0)
                    ->where('c.status', 0)
                    ->where('a.no_po', $no_pos)
                    ->orderby('b.spek_id', 'ASC')
                    ->get();

                return DataTables::of($newItems)->make(true);
            } elseif ($type == 'details') {
                $details = DB::table('tr_sj_detail as a')
                    ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
                    ->join('m_brg as c', 'b.brg_id', '=', 'c.brg_id')
                    ->join('v_updatehms as d', 'a.id_po_detail', '=', 'd.id')
                    ->select('a.id', 'b.spek_id', 'b.spek', 'a.qty_karton', 'a.qty_total', 'b.konversi1', 'a.no_batch', 'b.satuan1', 'b.satuan2', 'c.nm_brg', 'd.qty_po', 'a.id_po_detail', 'd.selisih')
                    ->where('a.status', 0)
                    ->where('b.status', 0)
                    ->where('c.status', 0)
                    ->where('d.status', 0)
                    ->where('a.no_sj', $no_suja)
                    ->orderby('b.spek_id', 'ASC')
                    ->get();

                return DataTables::of($details)->make(true);
            }
        }

        return view('pages.surat-jalan.edit', compact('user', 'no_pos', 'tgl', 'segels', 'data_pol', 'pols', 'drivers', 'no_sj', 'no_suja'));
    }

    public function updateHistorySJ(Request $request, string $no_sj)
    {
        $no_suja = str_replace('_', '/', $no_sj);
        $responseMessageEdit = '';
        $responseMessageCreate = '';
        $responseMessageHeader = '';
        $last = $request->last;

        DB::beginTransaction();
        try {
            if (!empty($request->items)) {
                foreach ($request->items as $item) {
                    if ($last == 'edit') {
                        $data_tr_sj_detail = TrSJDetail::where('no_sj', operator: $no_suja)
                            ->where('id', $item['id'])
                            ->where('spek_id', $item['spek_id'])
                            ->first();

                        if ($data_tr_sj_detail) {
                            $nama = BarangSpek::where('spek_id', $item['spek_id'])->value('spek');
                            $ket = "{$item['qty_karton']} {$item['satuan1']} @{$item['qty_total']} {$item['satuan2']}";
                            $data_tr_sj_detail->update([
                                'qty_karton' => $item['qty_karton'],
                                'qty_total' => $item['qty_total'],
                                'no_batch' => $item['no_batch'],
                                'ket' => $ket,
                                'cek' => 1,
                            ]);
                            $responseMessageEdit = 'Data ' . $nama . ' berhasil diubah. Menjadi Qty : ' . $item['qty_karton'] . ' ' . $item['satuan1'];
                        }

                        ActUser::create([
                            'user_id' => Auth::id(),
                            'modul' => 'Surat Jalan',
                            'aktivitas' => 'Edit detail',
                        ]);
                    } elseif ($last == 'create') {
                        $nama = BarangSpek::where('spek_id', $item['spek_id'])->value('spek');
                        $id_po = DB::table('tr_hms_po as a')
                            ->join('tr_hms_po_detail as b', 'a.no_po', '=', 'b.no_po')
                            ->where('b.spek_id', $item['spek_id'])
                            ->where('a.no_po', $item['no_po'])
                            ->first()->id;

                        TrSJDetail::create([
                            'no_sj' => $no_suja,
                            'spek_id' => $item['spek_id'],
                            'qty_karton' => $item['qty_karton'],
                            'qty_total' => $item['qty_total'],
                            'no_batch' => ($item['no_batch'] === null) ? 0 : $item['no_batch'],
                            'ket' => "{$item['qty_karton']} {$item['satuan1']} @{$item['konversi1']} {$item['satuan2']}",
                            'id_po_detail' => $id_po,
                        ]);
                        $responseMessageCreate = 'Data barang berhasil ditambahkan.';

                        ActUser::create([
                            'user_id' => Auth::id(),
                            'modul' => 'Surat Jalan',
                            'aktivitas' => 'Tambah item di edit',
                        ]);
                    }
                }
            } else {
                $data_tr_sj = TrSJ::where('no_sj', $no_suja)->first();
                $data_tr_sj->update([
                    'no_segel' => $request->no_segel,
                    'no_pol' => $request->no_pol,
                    'driver' => $request->driver,
                ]);
                $responseMessageHeader = 'Data transaksi berhasil diubah.';

                ActUser::create([
                    'user_id' => Auth::id(),
                    'modul' => 'Surat Jalan',
                    'aktivitas' => 'Edit header',
                ]);
            }

            DB::commit();

            return response()->json(['code' => 200, 'messageCreate' => $responseMessageCreate, 'messageEdit' => $responseMessageEdit, 'messageHeader' => $responseMessageHeader]);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['message' => $ex->getMessage(), 'code' => 500], 200);
        }
    }

    public function detailHistorySJ(Request $request)
    {
        $details = DB::table('tr_sj as a')
            ->join('tr_sj_detail as b', 'a.no_sj', '=', 'b.no_sj')
            ->join('m_brg_spek as c', 'b.spek_id', '=', 'c.spek_id')
            ->join('m_brg as d', 'c.brg_id', '=', 'd.brg_id')
            ->select('c.spek', 'd.nm_brg', 'c.pc', 'b.qty_karton', 'b.qty_total', 'b.no_batch')
            ->where('a.status', 0)
            ->where('b.status', 0)
            ->where('c.status', 0)
            ->where('d.status', 0)
            ->where('a.no_sj', $request->no_sj)
            ->orderby('c.spek_id', 'ASC')
            ->get();

        return DataTables::of($details)->make(true);
    }

    public function SJdestroyHeader(string $no_sj)
    {
        $no_suja = str_replace('_', '/', $no_sj);
        DB::beginTransaction();

        try {
            TrSJ::where('no_sj', $no_suja)->update(['status' => 1]);
            DB::commit();

            return response()->json(['message' => 'Data transaksi berhasil dihapus']);
        } catch (\Exception $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
        }
    }

    public function SJdestroyDetail(Request $request, string $no_sj)
    {
        $no_suja = str_replace('_', '/', $no_sj);
        $responseMessage = '';

        DB::beginTransaction();
        try {
            $id = $request->id;
            $spek_id = $request->spek_id;
            $spek = BarangSpek::where('spek_id', $spek_id)->value('spek');

            TrSJDetail::where('no_sj', $no_suja)
                ->where('id', $id)
                ->where('spek_id', $spek_id)
                ->update(['status' => 1, 'cek' => 2]);

            $responseMessage = 'Data ' . $spek . ' berhasil dihapus';
            DB::commit();

            return response()->json(['code' => 200, 'message' => $responseMessage]);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['message' => $ex->getMessage()], 400);
        }
    }

    public function SJexportPDF(string $no_sj)
    {
        $no_suja = str_replace('_', '/', $no_sj);
        $sj_header = DB::table('tr_sj as a')
            ->join('m_cust as b', 'a.cust_id', '=', 'b.cust_id')
            ->select('a.no_sj', 'a.tgl', 'b.nama', 'b.alamat_line1', 'b.alamat_line2', 'b.alamat_line3', 'b.alamat_line4', 'a.no_po', 'a.no_segel', 'a.no_pol', 'a.driver')
            ->where('a.status', 0)
            ->where('b.status', 0)
            ->where('a.no_sj', $no_suja)
            ->first();

        $sj_details = DB::table('tr_sj as a')
            ->join('tr_sj_detail as b', 'a.no_sj', '=', 'b.no_sj')
            ->join('m_brg_spek as c', 'b.spek_id', '=', 'c.spek_id')
            ->select('a.no_sj', 'c.spek', 'c.pc', 'b.qty_karton', 'b.qty_total', 'b.ket', 'b.no_batch')
            ->where('a.status', 0)
            ->where('b.status', 0)
            ->where('c.status', 0)
            ->where('a.no_sj', $no_suja)
            ->orderby('c.spek_id', 'ASC')
            ->get();

        $title = 'Laporan Surat Jalan ' . $no_sj;

        $pdf = PDF::loadView('pages.export.penjualan-sj', compact('sj_header', 'sj_details', 'title'));

        return $pdf->download($title . '.pdf');
    }

    public function trackingPO(Request $request)
    {
        $user = $this->userAuth();
        $customers = DB::table('m_cust')->select('cust_id', 'nama')->where('status', 0)->get();

        if ($request->ajax()) {
            $type = $request->input('type');

            if ($type == 'po') {
                $po = DB::table('tr_hms_po as a')
                    ->select('a.no_po', 'a.tgl')
                    ->where('a.status', 0);

                if ($request->customer) {
                    $query->where('a.cust_id', $request->customer);
                }
                if ($request->date_start) {
                    $query->where('a.tgl', '>=', $request->date_start);
                }
                if ($request->date_end) {
                    $query->where('a.tgl', '<=', $request->date_end);
                }

                $po_data = $query->select('b.no_po', 'a.tgl')
                    ->distinct()
                    ->orderBy('b.no_po', 'desc')
                    ->get();

                return DataTables::of($barangs)->make(true);
            } elseif ($type == 'detail_po') {
                $detail_po = DB::table('tr_hms_po_detail as a')
                    ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
                    ->select('a.no_po', 'a.spek_id', 'b.spek', 'a.qty_po', 'qty_krm', 'selisih')
                    ->where('a.status', 0)
                    ->where('a.no_po', $po)
                    ->get();
            } elseif ($type == 'rincian_sj') {
                $rincian_sj = DB::table('tr_sj as a')
                    ->join('tr_sj_detail as b', 'a.no_sj', '=', 'b.no_sj')
                    ->join('tr_hms_po as c', 'a.no_po', '=', 'c.no_po')
                    ->join('tr_hms_po_detail as d', 'c.no_po', '=', 'd.no_po')
                    ->join('m_brg_spek as e', 'd.spek_id', '=', 'e.spek_id')
                    ->select('a.no_sj', 'a.tgl', 'b.qty_karton', 'b.no_batch', 'a.no_pol', 'a.no_segel', 'a.driver')
                    ->where('a.status', 0)
                    ->where('b.status', 0)
                    ->where('a.tgl', $tgl)
                    ->where('c.no_po', $po)
                    ->where('e.spek_id', $detail_po)
                    ->distinct()
                    ->get();
            }
        }

        return view('pages.penjualan.tracking', compact('user', 'customers'));
    }

    public function createInv(Request $request)
    {
        $user = $this->userAuth();

        if ($request->ajax()) {
            $type = $request->type;

            if ($type == 'list_sj') {
                $list_sj = DB::table('tr_sj as a')
                    ->join('m_cust as b', 'a.cust_id', '=', 'b.cust_id')
                    ->select('a.no_sj', 'b.nama')
                    ->where('a.status', 0)
                    ->where('b.status', 0)
                    ->where('a.inv', 0)
                    ->orderBy('a.no_sj', 'ASC')
                    ->get();

                return DataTables::of($list_sj)->make(true);
            } elseif ($type == 'list_sj_detail') {
                $list_sj_detail = DB::table('tr_sj as a')
                    ->join('tr_sj_detail as b', 'a.no_sj', '=', 'b.no_sj')
                    ->join('m_brg_spek as c', 'b.spek_id', '=', 'c.spek_id')
                    ->join('m_brg as d', 'c.brg_id', '=', 'd.brg_id')
                    ->select('a.no_sj', 'a.tgl', 'd.nm_brg', 'c.spek', 'b.qty_karton', 'b.qty_total', 'b.no_batch')
                    ->where('a.status', 0)
                    ->where('b.status', 0)
                    ->where('c.status', 0)
                    ->where('d.status', 0)
                    ->where('a.no_sj', $request->no_sj)
                    ->orderBy('c.spek_id', 'ASC')
                    ->get();

                return DataTables::of($list_sj_detail)->make(true);
            }
        }

        return view('pages.invoice.create', compact('user'));
    }

    public function storeINV(Request $request)
    {
        $no_suja = $request->no_sj;
        $sj = TrSJ::whereIn('no_sj', $no_suja)->where('status', 0)->first();

        if (!$sj) {
            return response()->json(['message' => 'Data SJ tidak ditemukan', 'code' => 404], 200);
        }

        $tgl_inv = $sj->tgl;
        $tgl_jt = Carbon::parse($tgl_inv)->addDays(7)->format('Y-m-d');

        $prefix = 'INV/PJSP-SCL/';
        $yearMonth = date('y/m', strtotime($tgl_inv));

        // Generate nomor invoice baru
        $lastEntry = TrInv::where('no_inv', 'LIKE', "{$prefix}{$yearMonth}%")
            ->orderBy('no_inv', 'desc')
            ->first();

        $newNumber = $lastEntry ? intval(substr($lastEntry->no_inv, -3)) + 1 : 1;

        $no_inv = "{$prefix}{$yearMonth}/" . str_pad($newNumber, 3, '0', STR_PAD_LEFT);

        // Periksa jika nomor invoice sudah ada
        if (TrInv::where('no_inv', $no_inv)->exists()) {
            return response()->json(['message' => 'No. Invoice Sudah Tersedia', 'code' => 409], 200);
        }

        DB::beginTransaction();
        try {
            // Simpan data invoice utama
            $tr_inv = TrInv::create([
                'no_inv' => $no_inv,
                'tgl_inv' => $tgl_inv,
                'tgl_jt' => $tgl_jt,
            ]);

            foreach ($request->no_sj as $no_sj) {
                // Ambil detail SJ berdasarkan no_sj
                $sj_details = DB::table('tr_sj_detail as a')
                    ->join('tr_sj as b', 'a.no_sj', '=', 'b.no_sj')
                    ->join('m_brg_spek as c', 'a.spek_id', '=', 'c.spek_id')
                    ->join('m_brg as d', 'c.brg_id', '=', 'd.brg_id')
                    ->join('tr_hms_po_detail as e', function ($join) {
                        $join->on('b.no_po', '=', 'e.no_po')
                            ->on('a.spek_id', '=', 'e.spek_id');
                    })
                    ->select('a.id', 'b.no_sj', 'a.spek_id', 'a.qty_karton', 'e.harga_po', DB::raw('a.qty_karton * e.harga_po as total_harga'), 'e.satuan_po')
                    ->where('a.status', 0)
                    ->where('b.status', 0)
                    ->where('c.status', 0)
                    ->where('d.status', 0)
                    ->where('e.status', 0)
                    ->where('a.no_sj', $no_sj)
                    ->get();

                // Simpan detail invoice
                foreach ($sj_details as $detail) {
                    TrInvDetail::create([
                        'no_inv' => $tr_inv->no_inv,
                        'no_sj' => $detail->no_sj,
                        'spek_id' => $detail->spek_id,
                        'qty' => $detail->qty_karton,
                        'harga' => $detail->harga_po,
                        'total' => $detail->total_harga,
                        'satuan' => $detail->satuan_po,
                        'rn' => $detail->id,
                    ]);
                }
            }

            $update_sj_to_inv = TrSJ::whereIn('no_sj', $no_suja)
                ->where('status', 0)
                ->update(['inv' => 1]);

            // Tambahkan log aktivitas
            ActUser::create([
                'user_id' => Auth::id(),
                'modul' => 'Invoice',
                'aktivitas' => 'Tambah',
            ]);

            DB::commit();

            return response()->json(['message' => 'Data Invoice berhasil ditambahkan', 'code' => 200], 200);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['message' => $ex->getMessage(), 'code' => 500], 200);
        }
    }

    public function indexHistoryINV(Request $request)
    {
        $user = $this->userAuth();
        $path = 'penjualan.';

        $date_start = $request->date_start;
        $date_end = $request->date_end;

        if ($request->ajax()) {
            $tr_inv = TrInv::where('status', 0);

            $date_start ? $tr_inv->where('tgl_inv', '>=', $date_start) : null;
            $date_end ? $tr_inv->where('tgl_inv', '<=', $date_end) : null;
            $tr_inv = $tr_inv->orderBy('tgl_inv', 'DESC')->orderBy('no_inv', 'DESC')->get();

            return DataTables::of($tr_inv)
                ->addColumn('status_pembayaran', function ($object) {
                    $invSum = TrInvSum::where('rn', $object->rn)->first();

                    if ($invSum && $invSum->lunas == 1) {
                        return '<span class="badge badge-pill badge-soft-success rounded-pill font-size-12">Dibayar</span>';
                    } else {
                        return '<span class="badge badge-pill badge-soft-danger rounded-pill font-size-12">Belum Dibayar</span>';
                    }
                })
                ->addColumn('action', function ($object) use ($path, $user) {
                    $no = str_replace('/', '_', $object->no_inv);
                    $invSum = TrInvSum::where('rn', $object->rn)->first();

                    $html = '<button class="btn btn-warning waves-effect waves-light btn-tagih mx-1" style="border-radius: 10px; font-size: 14px; font-weight: 600;" data-no-inv="' . $object->no_inv . '">'
                        . '<i class="bx bx-money align-middle me-2 font-size-18"></i> Tagih</button>';
                    if ($invSum) {
                        if ($invSum->lunas == 0) {
                            $html = '<button class="btn btn-success waves-effect waves-light btn-lunas mx-1" style="border-radius: 10px; font-size: 14px; font-weight: 600;" data-no-inv="' . $object->no_inv . '" data-rn="' . $object->rn . '">'
                                . '<i class="bx bx-check align-middle me-2 font-size-18"></i> Lunas</button>';
                        } elseif ($invSum->lunas == 1) {
                            $html = '';  // Clear HTML content or make both buttons invisible
                        }
                    }


                    $html .= '<button class="btn btn-secondary waves-effect waves-light btn-detail mx-1" style="border-radius: 10px; font-size: 14px; font-weight: 600;" data-bs-toggle="modal" data-bs-target="#detailModal">'
                        . '<i class="bx bx-detail font-size-18 align-middle me-2"></i> Detail</button>';

                    if ($user->role == 'gdb') {
                        $html .= '<button class="btn btn-danger waves-effect waves-light mx-1 btn-delete" style="border-radius: 10px; font-size: 14px; font-weight: 600;">'
                            . ' <i class="bx bx-trash align-middle me-2 font-size-18" ></i> Hapus</button>';
                    }

                    $html .= '<a href="' . route($path . 'INVexportPDF', ['no_inv' => $no]) . '" class="btn btn-primary waves-effect waves-light mx-1" style="border-radius: 10px; font-size: 14px; font-weight: 600;">'
                        . ' <i class="bx bx-printer align-middle me-2 font-size-18"></i> Cetak PDF</a>';


                    return $html;
                })
                ->rawColumns(['status_pembayaran', 'action'])
                ->make(true);
        }

        return view('pages.invoice.index', compact('user'));
    }

    public function INVtagih($no_inv)
    {
        $no_invs = str_replace('_', '/', $no_inv);
        $tr_inv = TrInv::where('status', 0)->where('no_inv', $no_invs)->first();

        if ($tr_inv) {
            $nominal = TrInvDetail::where('no_inv', $no_invs)->sum('total');
            $inv_sum = TrInvSum::create([
                'tgl_krm' => now()->format('Y-m-d'),
                'nominal' => $nominal,
            ]);

            $tr_inv->update(['rn' => $inv_sum->rn]);

            return response()->json(['message' => 'Invoice berhasil ditagih.']);
        }

        return response()->json(['message' => 'Invoice tidak ditemukan.'], 404);
    }

    public function INVlunas($rn)
    {
        $inv_sum = TrInvSum::where('rn', $rn)->first();

        if ($inv_sum) {
            $inv_sum->update([
                'tgl_byr' => now()->format('Y-m-d'),
                'lunas' => 1,
            ]);

            return response()->json(['message' => 'Invoice telah lunas.']);
        }

        return response()->json(['message' => 'Data tidak ditemukan.'], 404);
    }


    public function detailHistoryINV(Request $request)
    {
        $details = DB::table('tr_inv as a')
            ->join('tr_inv_detail as b', 'a.no_inv', '=', 'b.no_inv')
            ->join('m_brg_spek as c', 'b.spek_id', '=', 'c.spek_id')
            ->join('m_brg as d', 'c.brg_id', '=', 'd.brg_id')
            ->select('a.no_inv', 'c.spek', 'd.nm_brg', 'b.qty', 'b.satuan', 'b.harga', 'b.disc_inv', 'b.total')
            ->where('a.status', 0)
            ->where('b.status', 0)
            ->where('c.status', 0)
            ->where('d.status', 0)
            ->where('b.no_inv', $request->no_inv)
            ->orderby('c.spek_id', 'ASC')
            ->get();

        return DataTables::of($details)->make(true);
    }

    public function INVexportPDF(string $no_inv)
    {
        $no_invs = str_replace('_', '/', $no_inv);

        $inv_header = DB::table('tr_inv as a')
            ->join('tr_inv_detail as b', 'a.no_inv', '=', 'b.no_inv')
            ->join('tr_sj as c', 'b.no_sj', '=', 'c.no_sj')
            ->join('m_cust as d', 'c.cust_id', '=', 'd.cust_id')
            ->select('a.no_inv', 'c.no_sj', 'c.no_po', 'a.tgl_inv', 'a.tgl_jt', 'd.nama', 'd.alamat_inv')
            ->where('a.status', 0)
            ->where('b.status', 0)
            ->where('c.status', 0)
            ->where('d.status', 0)
            ->where('a.no_inv', $no_invs)
            ->first();

        $inv_details = DB::table('tr_inv as a')
            ->join('tr_inv_detail as b', 'a.no_inv', '=', 'b.no_inv')
            ->join('m_brg_spek as c', 'b.spek_id', '=', 'c.spek_id')
            ->select('a.no_inv', 'c.spek', 'b.qty', 'b.satuan', 'b.harga', 'b.disc_inv', 'b.total')
            ->where('a.status', 0)
            ->where('b.status', 0)
            ->where('c.status', 0)
            ->where('a.no_inv', $no_invs)
            ->orderby('c.spek_id', 'ASC')
            ->get();

        $total_faktur = $inv_details->sum('total');
        $terbilang = $this->convertToWords($total_faktur);

        $title = 'Laporan Invoice ' . $no_inv;
        $pdf = PDF::loadView('pages.export.penjualan-inv', compact('inv_header', 'inv_details', 'total_faktur', 'terbilang', 'title'));

        return $pdf->download($title . '.pdf');
    }

    private function convertToWords($number)
    {
        $numberToWords = new NumberToWords;
        $numberTransformer = $numberToWords->getNumberTransformer('id');

        return $numberTransformer->toWords($number);
    }

    public function INVexportExcel(Request $request)
    {
        $date_start = $request->date_start;
        $date_end = $request->date_end;

        // Menentukan nama file berdasarkan filter tanggal
        $fileName = 'Laporan Invoice_' . $date_start . '_to_' . $date_end . '.xlsx';

        // Menjalankan ekspor menggunakan HistoryInvoiceExport yang akan dibuat di langkah berikutnya
        return Excel::download(new HistoryInvoiceExport($date_start, $date_end), $fileName);
    }
}
