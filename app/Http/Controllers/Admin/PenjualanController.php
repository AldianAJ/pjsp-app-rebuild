<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\ActUser;
use App\Models\Admin\Armada;
use App\Models\Admin\BarangSpek;
use App\Models\Admin\TrPO;
use App\Models\Admin\TrPODetail;
use App\Models\Admin\TrSJ;
use App\Models\Admin\TrSJDetail;
use App\Models\Admin\TrSO;
use App\Models\Admin\TrSODetail;
use App\Models\Admin\TrInv;
use App\Models\Admin\TrInvDetail;
use App\Models\Admin\TrInvSum;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\HistoryInvoiceExport;
use App\Exports\HistoryTagihanExport;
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
                ->orderBy('b.spek_id', 'ASC')
                ->get();

            return DataTables::of($speks)->make(true);
        }

        try {
            return view('pages.po.create', compact('user'));
        } catch (\Exception $e) {
            abort(404);
        }
    }

    public function storePO(Request $request)
    {
        $no_po = $request->no_po;

        if (TrPO::where('no_po', $no_po)->exists()) {
            return response()->json(['message' => $no_po . ' Sudah Tersedia', 'code' => 409], 409);
        }

        DB::beginTransaction();
        try {
            $tr_po = TrPO::create([
                'no_po' => $no_po,
                'tgl' => $request->tgl,
            ]);

            foreach ($request->items as $item) {
                TrPODetail::create([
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

            return response()->json(['message' => 'Data ' . $no_po .  ' berhasil ditambahkan', 'code' => 200], 200);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['message' => $ex->getMessage(), 'code' => 500], 500);
        }
    }

    public function indexHistoryPO(Request $request)
    {
        $user = $this->userAuth();
        $path = 'penjualan.';

        if ($request->ajax()) {
            $tr_po = TrPO::where('status', 0);

            $request->date_start ? $tr_po->where('tgl', '>=', $request->date_start) : null;
            $request->date_end ? $tr_po->where('tgl', '<=', $request->date_end) : null;
            $tr_po = $tr_po->orderBy('tgl', 'DESC')->orderBy('no_po', 'DESC')->get();

            return DataTables::of($tr_po)
                ->addColumn('action', function ($object) use ($path, $user) {
                    $no = str_replace('/', '_', $object->no_po);
                    $html = '';
                    if ($user->role == 'gdb') {
                        $html = '<a href="' . route($path . 'editHistoryPO', ['no_po' => $no]) . '" class="btn btn-success waves-effect waves-light mx-1" style="border-radius: 10px; font-weight: 600;">'
                            . ' <i class="bx bx-edit align-middle me-1 font-size-16"></i> Edit</a>';
                    }

                    $html .= '<button class="btn btn-secondary waves-effect waves-light btn-detail mx-1" style="border-radius: 10px; font-weight: 600;" data-bs-toggle="modal" data-bs-target="#detailModal">'
                        . '<i class="bx bx-detail align-middle me-1 font-size-16"></i> Detail</button>';

                    if ($user->role == 'gdb') {
                        $html .= '<button class="btn btn-danger waves-effect waves-light mx-1 btn-delete" style="border-radius: 10px; font-weight: 600;">'
                            . ' <i class="bx bx-trash align-middle me-1 font-size-16" ></i> Hapus</button>';
                    }

                    return $html;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        try {
            return view('pages.po.index', compact('user'));
        } catch (\Exception $e) {
            abort(404);
        }
    }

    private function getDetailNoPO($no_po)
    {
        return DB::table('tr_hms_po as a')
            ->join('tr_hms_po_detail as b', 'a.no_po', '=', 'b.no_po')
            ->join('m_brg_spek as c', 'b.spek_id', '=', 'c.spek_id')
            ->join('m_brg as d', 'c.brg_id', '=', 'd.brg_id')
            ->where('a.status', 0)
            ->where('b.status', 0)
            ->where('c.status', 0)
            ->where('d.status', 0)
            ->where('b.no_po', $no_po)
            ->orderby('b.id', 'ASC')
            ->get();
    }

    public function detailHistoryPO(Request $request)
    {
        $details = $this->getDetailNoPO($request->no_po);

        return DataTables::of($details)->make(true);
    }

    public function editHistoryPO(Request $request, string $no_po)
    {
        $user = $this->userAuth();
        $no_pos = str_replace('_', '/', $no_po);

        $tgl = TrPO::where('no_po', $no_pos)
            ->where('status', 0)
            ->value('tgl');

        if ($request->ajax()) {
            $details = $this->getDetailNoPO($no_pos);

            return DataTables::of($details)->make(true);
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
                        $data_tr_po_detail = TrPODetail::where('no_po', $no_po)
                            ->where('id', $item['id'])
                            ->first();

                        if ($data_tr_po_detail) {
                            $details_po = DB::table('tr_hms_po_detail as a')
                                ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
                                ->select('b.spek', 'a.satuan_po')
                                ->where('a.id', $item['id'])
                                ->first();

                            $data_tr_po_detail->update([
                                'qty_po' => $item['qty_po'],
                                'harga_po' => $item['harga_per_unit'],
                                'total' => $item['total_harga'],
                                'tgl_krm' => $item['tgl_krm'],
                            ]);
                            $responseMessageEdit = 'Data ' . $details_po->spek . ' berhasil diubah. Menjadi Qty : ' . $item['qty_po'] . ' ' . $details_po->satuan_po;
                        }
                    } elseif ($last == 'create') {
                        TrPODetail::create([
                            'no_po' => $no_po,
                            'spek_id' => $item['spek_id'],
                            'qty_po' => $item['qty_po'],
                            'satuan_po' => $item['satuan1'],
                            'harga_po' => $item['harga_po'],
                            'total' => $item['harga_per_unit'],
                            'tgl_krm' => $item['tgl_krm'],
                        ]);
                        $responseMessageCreate = 'Data item baru berhasil ditambahkan';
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
            TrPO::where('no_po', $no_pos)->delete();
            TrPODetail::where('no_po', $no_pos)->delete();

            ActUser::create([
                'user_id' => Auth::id(),
                'modul' => 'PO',
                'aktivitas' => 'Hapus semua',
            ]);
            DB::commit();

            return response()->json(['message' => 'Data ' . $no_pos . ' berhasil dihapus']);
        } catch (\Exception $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
        }
    }

    public function POdestroyDetail(Request $request)
    {
        $responseMessage = '';
        DB::beginTransaction();

        try {
            $id = $request->id;

            $detail_po = DB::table('tr_hms_po_detail as a')
                ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
                ->select('b.spek')
                ->where('a.id', $id)
                ->first();

            TrPoDetail::where('id', $id)->update(['status' => 1]);

            $responseMessage = 'Data ' . $detail_po->spek . ' berhasil dihapus';

            ActUser::create([
                'user_id' => Auth::id(),
                'modul' => 'PO',
                'aktivitas' => 'Hapus detail item',
            ]);
            DB::commit();

            return response()->json(['code' => 200, 'message' => $responseMessage]);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['message' => $ex->getMessage()], 400);
        }
    }

    private function getSisaPO($no_po)
    {
        return DB::table('v_updatehms as a')
            ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
            ->join('m_brg as c', 'b.brg_id', '=', 'c.brg_id')
            ->select('b.spek_id', 'c.nm_brg', 'b.spek', 'a.qty_po', 'a.qty_krm', 'a.selisih', 'b.satuan1', 'b.konversi1', 'b.satuan2')
            ->where('a.status', 0)
            ->where('b.status', 0)
            ->where('c.status', 0)
            ->where('a.no_po', $no_po)
            ->orderby('b.spek_id', 'ASC')
            ->get();
    }

    public function createSJ(Request $request)
    {
        $user = $this->userAuth();
        $poo = TrPO::where('status', 0)->get();
        $armadas = Armada::where('status', 0)->get();

        if ($request->ajax()) {
            $speks = $this->getSisaPO($request->no_po);

            return DataTables::of($speks)->make(true);
        }

        try {
            return view('pages.surat-jalan.create', compact('user', 'poo', 'armadas'));
        } catch (\Exception $e) {
            abort(404);
        }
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
            return response()->json(['message' => $no_sj . ' Sudah Tersedia', 'code' => 409], 409);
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
                    ->where('a.no_po', $request->no_po)
                    ->where('b.spek_id', $item['spek_id'])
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

            return response()->json(['message' => 'Data ' . $no_sj . ' berhasil ditambahkan', 'code' => 200], 200);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['message' => $ex->getMessage(), 'code' => 500], 500);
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
                        $html = '<a href="' . route($path . 'editHistorySJ', ['no_sj' => $no]) . '" class="btn btn-success waves-effect waves-light me-2" style="border-radius: 10px; font-weight: 600;">'
                            . ' <i class="bx bx-edit align-middle me-1 font-size-16"></i> Edit</a>';
                    }

                    $html .= '<button class="btn btn-secondary waves-effect waves-light btn-detail me-2" style="border-radius: 10px; font-weight: 600;" data-bs-toggle="modal" data-bs-target="#detailModal">'
                        . '<i class="bx bx-detail font-size-16 align-middle me-1"></i> Detail</button>';

                    $html .= '<a href="' . route($path . 'SJexportPDF', ['no_sj' => $no]) . '" class="btn btn-primary waves-effect waves-light" style="border-radius: 10px; font-weight: 600;">'
                        . ' <i class="bx bx-printer align-middle me-1 font-size-16"></i> Cetak PDF</a>';

                    return $html;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        try {
            return view('pages.surat-jalan.index', compact('user', 'customers', 'po_list', 'sj_list'));
        } catch (\Exception $e) {
            abort(404);
        }
    }

    private function getDetailNoSJ($no_sj)
    {
        return DB::table('tr_sj as a')
            ->join('tr_sj_detail as b', 'a.no_sj', '=', 'b.no_sj')
            ->join('m_brg_spek as c', 'b.spek_id', '=', 'c.spek_id')
            ->join('m_brg as d', 'c.brg_id', '=', 'd.brg_id')
            ->where('a.status', 0)
            ->where('b.status', 0)
            ->where('c.status', 0)
            ->where('d.status', 0)
            ->where('a.no_sj', $no_sj)
            ->orderby('b.id', 'ASC')
            ->get();
    }

    public function detailHistorySJ(Request $request)
    {
        $details = $this->getDetailNoSJ($request->no_sj);

        return DataTables::of($details)->make(true);
    }

    public function editHistorySJ(Request $request, string $no_sj)
    {
        $user = $this->userAuth();
        $no_suja = str_replace('_', '/', $no_sj);

        $header_sj = TrSJ::where('status', 0)->where('no_sj', $no_suja)->first();

        $no_pos = $header_sj->no_po;
        $tgls = $header_sj->tgl;
        $segels = $header_sj->no_segel;
        $drivers = $header_sj->driver;

        $data_pol = DB::table('tr_sj as a')
            ->join('m_armada as b', 'a.no_pol', '=', 'b.no_pol')
            ->where('a.status', 0)
            ->where('b.status', 0)
            ->where('a.no_sj', $no_suja)
            ->value('a.no_pol');

        $pols = Armada::where('status', 0)->get();

        if ($request->ajax()) {
            $type = $request->type;

            if ($type == 'newItems') {
                $newItems = $this->getSisaPO($no_pos);

                return DataTables::of($newItems)->make(true);
            } elseif ($type == 'details') {
                $details = DB::table('tr_sj_detail as a')
                    ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
                    ->join('m_brg as c', 'b.brg_id', '=', 'c.brg_id')
                    ->join('v_updatehms as d', 'a.id_po_detail', '=', 'd.id')
                    ->select('a.id', 'b.spek_id', 'b.spek', 'a.qty_karton', 'a.qty_total', 'b.konversi1', 'a.no_batch', 'b.satuan1', 'b.satuan2', 'c.nm_brg', 'd.qty_po', 'a.id_po_detail', 'd.selisih', 'd.qty_krm')
                    ->where('a.status', 0)
                    ->where('b.status', 0)
                    ->where('c.status', 0)
                    ->where('d.status', 0)
                    ->where('a.no_sj', $no_suja)
                    ->orderby('a.id', 'ASC')
                    ->get();

                return DataTables::of($details)->make(true);
            }
        }

        try {
            return view('pages.surat-jalan.edit', compact('user', 'no_pos', 'tgls', 'segels', 'data_pol', 'pols', 'drivers', 'no_sj', 'no_suja'));
        } catch (\Exception $e) {
            abort(404);
        }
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
                            ->first();

                        if ($data_tr_sj_detail) {
                            $detail_sj = DB::table('tr_sj_detail as a')
                                ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
                                ->select('b.spek', 'b.satuan1', 'b.konversi1', 'b.satuan2')
                                ->where('a.id', $item['id'])
                                ->first();

                            $konversiFormatted = (int) $detail_sj->konversi1;
                            $ket = "{$item['qty_karton_baru']} {$detail_sj->satuan1} @{$konversiFormatted} {$detail_sj->satuan2}";

                            $data_tr_sj_detail->update([
                                'qty_karton' => $item['qty_karton_baru'],
                                'qty_total' => $item['qty_total'],
                                'no_batch' => $item['no_batch'],
                                'ket' => $ket,
                                'cek' => 1,
                            ]);
                            $responseMessageEdit = 'Data ' . $detail_sj->spek . ' berhasil diubah. Menjadi Qty : ' . $item['qty_karton_baru'] . ' ' . $detail_sj->satuan1;
                        }

                        ActUser::create([
                            'user_id' => Auth::id(),
                            'modul' => 'Surat Jalan',
                            'aktivitas' => 'Edit detail',
                        ]);
                    } elseif ($last == 'create') {
                        $id_po = DB::table('tr_hms_po as a')
                            ->join('tr_hms_po_detail as b', 'a.no_po', '=', 'b.no_po')
                            ->where('a.no_po', $item['no_po'])
                            ->where('b.spek_id', $item['spek_id'])
                            ->value('id');

                        TrSJDetail::create([
                            'no_sj' => $no_suja,
                            'spek_id' => $item['spek_id'],
                            'qty_karton' => $item['qty_karton'],
                            'qty_total' => $item['qty_total'],
                            'no_batch' => ($item['no_batch'] === null) ? 0 : $item['no_batch'],
                            'ket' => "{$item['qty_karton']} {$item['satuan1']} @{$item['konversi1']} {$item['satuan2']}",
                            'id_po_detail' => $id_po,
                        ]);
                        $responseMessageCreate = 'Data item baru berhasil ditambahkan.';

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
                $responseMessageHeader = 'Data No. ' . $no_suja . ' berhasil diubah.';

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
            return response()->json(['message' => $ex->getMessage(), 'code' => 500], 500);
        }
    }

    public function SJdestroyHeader(string $no_sj)
    {
        $no_suja = str_replace('_', '/', $no_sj);
        DB::beginTransaction();

        try {
            TrSJ::where('no_sj', $no_suja)->delete();
            TrSJDetail::where('no_sj', $no_suja)->delete();

            ActUser::create([
                'user_id' => Auth::id(),
                'modul' => 'Surat jalan',
                'aktivitas' => 'Hapus semua',
            ]);
            DB::commit();

            return response()->json(['message' => 'Data ' . $no_suja . ' berhasil dihapus']);
        } catch (\Exception $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
        }
    }

    public function SJdestroyDetail(Request $request)
    {
        $responseMessage = '';

        DB::beginTransaction();
        try {
            $id = $request->id;

            $detail_sj = DB::table('tr_sj_detail as a')
                ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
                ->select('b.spek')
                ->where('id', $id)
                ->first();

            TrSJDetail::where('id', $id)->update(['status' => 1]);

            $responseMessage = 'Data ' . $detail_sj->spek . ' berhasil dihapus';

            ActUser::create([
                'user_id' => Auth::id(),
                'modul' => 'Surat jalan',
                'aktivitas' => 'Hapus detail item',
            ]);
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

        $sj_details = $this->getDetailNoSJ($no_suja);

        try {
            $title = 'Laporan Surat Jalan ' . $no_sj;
            $pdf = PDF::loadView('pages.export.penjualan-sj', compact('sj_header', 'sj_details', 'title'));
            return $pdf->download($title . '.pdf');
        } catch (\Exception $e) {
            abort(404);
        }
    }

    public function trackingPO(Request $request)
    {
        $user = $this->userAuth();
        $customers = DB::table('m_cust')->select('cust_id', 'nama')->where('status', 0)->get();

        if ($request->ajax()) {
            $type = $request->input('type');

            if ($type == 'po') {
                $po = DB::table('tr_po as a')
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
                $detail_po = DB::table('tr_po_detail as a')
                    ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
                    ->select('a.no_po', 'a.spek_id', 'b.spek', 'a.qty_po', 'qty_krm', 'selisih')
                    ->where('a.status', 0)
                    ->where('a.no_po', $po)
                    ->get();
            } elseif ($type == 'rincian_sj') {
                $rincian_sj = DB::table('tr_sj as a')
                    ->join('tr_sj_detail as b', 'a.no_sj', '=', 'b.no_sj')
                    ->join('tr_po as c', 'a.no_po', '=', 'c.no_po')
                    ->join('tr_po_detail as d', 'c.no_po', '=', 'd.no_po')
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
                $list_sj_detail = $this->getDetailNoSJ($request->no_sj);

                return DataTables::of($list_sj_detail)->make(true);
            }
        }

        try {
            return view('pages.invoice.create', compact('user'));
        } catch (\Exception $e) {
            abort(404);
        }
    }

    public function storeINV(Request $request)
    {
        // Ambil array no_sj dari request
        $list_no_sj = $request->no_sj;

        // Validasi jika tidak ada SJ yang dipilih
        if (empty($list_no_sj)) {
            return response()->json(['message' => 'Silakan pilih setidaknya satu Surat Jalan.', 'code' => 400], 400);
        }

        // Mulai transaksi database
        DB::beginTransaction();

        try {
            $created_invoices = [];
            $failed_items = [];

            // Loop melalui setiap no_sj yang dipilih
            foreach ($list_no_sj as $no_sj) {
                // 1. Ambil data SJ yang spesifik, pastikan belum di-invoice (inv = 0)
                $sj = TrSJ::where('no_sj', $no_sj)->where('status', 0)->where('inv', 0)->first();

                // Lanjutkan ke SJ berikutnya jika tidak ditemukan atau sudah diproses
                if (!$sj) {
                    $failed_items[] = "SJ {$no_sj} tidak ditemukan atau sudah diproses menjadi invoice.";
                    continue;
                }

                // 2. Generate nomor invoice dengan mengganti prefix dari no_sj
                $no_inv = str_replace('SJ/', 'INV/', $sj->no_sj);

                // 3. Periksa jika nomor invoice yang digenerate sudah ada
                if (TrInv::where('no_inv', $no_inv)->exists()) {
                    $failed_items[] = "Invoice {$no_inv} sudah ada di database.";
                    continue;
                }

                // 4. Siapkan data untuk tabel TrInv
                $tgl_inv = $sj->tgl;
                $tgl_jt = Carbon::parse($tgl_inv)->addDays(7)->format('Y-m-d'); // Asumsi jatuh tempo 7 hari

                // 5. Simpan data invoice utama (header)
                $tr_inv = TrInv::create([
                    'no_inv' => $no_inv,
                    'tgl_inv' => $tgl_inv,
                    'tgl_jt' => $tgl_jt,
                ]);

                // 6. Ambil semua detail dari SJ yang sedang diproses
                $sj_details = DB::table('tr_sj as a')
                    ->join('tr_sj_detail as b', 'a.no_sj', '=', 'b.no_sj')
                    ->join('m_brg_spek as c', 'b.spek_id', '=', 'c.spek_id')
                    ->join('m_brg as d', 'c.brg_id', '=', 'd.brg_id')
                    ->join('tr_hms_po_detail as e', function ($join) {
                        $join->on('a.no_po', '=', 'e.no_po')
                            ->on('b.spek_id', '=', 'e.spek_id')
                            ->on('b.id_po_detail', '=', 'e.id');
                    })
                    ->select('b.id', 'a.no_sj', 'b.spek_id', 'b.qty_karton', 'e.harga_po', DB::raw('b.qty_karton * e.harga_po as total_harga'), 'e.satuan_po')
                    ->where('a.status', 0)
                    ->where('b.status', 0)
                    ->where('c.status', 0)
                    ->where('d.status', 0)
                    ->where('e.status', 0)
                    ->where('a.no_sj', $no_sj)
                    ->orderBy('b.id', 'ASC')
                    ->get();

                if ($sj_details->isEmpty()) {
                    $failed_items[] = "Tidak ditemukan detail barang untuk SJ {$no_sj}.";
                    continue;
                }

                // 7. Simpan setiap detail ke TrInvDetail
                foreach ($sj_details as $detail) {
                    TrInvDetail::create([
                        'no_inv' => $tr_inv->no_inv, // Gunakan no_inv yang baru dibuat
                        'no_sj' => $detail->no_sj,
                        'spek_id' => $detail->spek_id,
                        'qty' => $detail->qty_karton,
                        'harga' => $detail->harga_po,
                        'total' => $detail->total_harga,
                        'satuan' => $detail->satuan_po,
                        'rn' => $detail->id,
                    ]);
                }

                // 8. Update status 'inv' di tabel TrSJ menjadi 1 (telah di-invoice)
                $sj->update(['inv' => 1]);
                $created_invoices[] = $no_inv;
            }

            // 9. Tambahkan log aktivitas jika ada invoice yang berhasil dibuat
            if (!empty($created_invoices)) {
                ActUser::create([
                    'user_id' => Auth::id(),
                    'modul' => 'Invoice',
                    'aktivitas' => 'Membuat ' . count($created_invoices) . ' invoice baru: ' . implode(', ', $created_invoices),
                ]);
            }

            // 10. Commit transaksi jika semua berhasil
            DB::commit();

            $message = 'Proses selesai. ' . count($created_invoices) . ' invoice berhasil dibuat.';
            if (!empty($failed_items)) {
                $message .= ' Gagal memproses: ' . implode('; ', $failed_items);
            }

            return response()->json(['message' => $message, 'code' => 200], 200);
        } catch (\Exception $ex) {
            // Rollback jika terjadi error
            DB::rollBack();
            return response()->json(['message' => 'Terjadi kesalahan fatal: ' . $ex->getMessage(), 'code' => 500], 500);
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
            $tr_inv = $tr_inv->orderBy('no_inv', 'DESC')->get();

            return DataTables::of($tr_inv)
                ->addColumn('action', function ($object) use ($path, $user) {
                    $no = str_replace('/', '_', $object->no_inv);

                    $html = '<button class="btn btn-secondary waves-effect waves-light btn-detail mx-1" style="border-radius: 10px; font-weight: 600;" data-bs-toggle="modal" data-bs-target="#detailModal">'
                        . '<i class="bx bx-detail font-size-16 align-middle me-2"></i> Detail</button>';

                    if ($user->role == 'gdb') {
                        $html .= '<button class="btn btn-danger waves-effect waves-light mx-1 btn-delete" style="border-radius: 10px; font-weight: 600;">'
                            . ' <i class="bx bx-trash align-middle me-2 font-size-16" ></i> Hapus</button>';
                    }

                    $html .= '<a href="' . route($path . 'INVexportPDF', ['no_inv' => $no]) . '" class="btn btn-primary waves-effect waves-light mx-1" style="border-radius: 10px; font-weight: 600;">'
                        . ' <i class="bx bx-printer align-middle me-2 font-size-16"></i> Cetak PDF</a>';


                    return $html;
                })
                ->rawColumns(['status_pembayaran', 'action'])
                ->make(true);
        }

        try {
            return view('pages.invoice.index', compact('user'));
        } catch (\Exception $e) {
            abort(404);
        }
    }

    public function createTAGIH(Request $request)
    {
        $user = $this->userAuth();

        if ($request->ajax()) {
            $type = $request->type;

            if ($type == 'list_inv') {
                $list_inv = DB::table('tr_inv as a')
                    ->join('tr_inv_detail as b', 'a.no_inv', '=', 'b.no_inv')
                    ->select('a.no_inv', 'a.tgl_inv', 'a.tgl_jt', DB::raw('SUM(b.total) as total_harga'))
                    ->where('a.cek', 0)
                    ->groupBy('a.no_inv', 'a.tgl_inv', 'a.tgl_jt')
                    ->orderBy('no_inv', 'ASC')
                    ->get();
                return DataTables::of($list_inv)->make(true);
            } elseif ($type == 'list_inv_detail') {
                $list_inv_detail = $this->getDetailNoInv($request->no_inv);

                return DataTables::of($list_inv_detail)->make(true);
            }
        }

        try {
            return view('pages.tagihan.create', compact('user'));
        } catch (\Exception $e) {
            abort(404);
        }
    }

    public function storeTAGIH(Request $request)
    {
        $no_invoices = $request->no_inv;
        $nominal = $request->total;

        $tgl_krm = Carbon::now();

        DB::beginTransaction();
        try {
            $invoices = TrInv::whereIn('no_inv', $no_invoices)->get();

            foreach ($invoices as $inv) {
                $inv->update(['cek' => 1]);

                TrInvSum::create([
                    'rn' => $inv->rn ?? null,
                    'tgl_krm' => $tgl_krm,
                    'nominal' => $nominal[$inv->no_inv],
                ]);
            }

            ActUser::create([
                'user_id' => Auth::id(),
                'modul' => 'Tagihan',
                'aktivitas' => 'Tambah',
            ]);

            DB::commit();

            return response()->json(['message' => 'Data invoice berhasil ditagih', 'code' => 200], 200);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['message' => $ex->getMessage(), 'code' => 500], 500);
        }
    }

    public function indexHistoryTAGIH(Request $request)
    {
        $user = $this->userAuth();
        $path = 'penjualan.';

        $date_start = $request->date_start;
        $date_end = $request->date_end;

        if ($request->ajax()) {
            $tr_inv = DB::table('tr_inv as a')
                ->join('tr_inv_sum as b', 'a.rn', '=', 'b.rn')
                ->select('a.no_inv', 'b.rn', 'a.tgl_jt', 'b.tgl_krm', 'b.tgl_byr', 'b.nominal', 'b.lunas')
                ->where('a.status', 0);

            $date_start ? $tr_inv->where('b.tgl_krm', '>=', $date_start) : null;
            $date_end ? $tr_inv->where('b.tgl_krm', '<=', $date_end) : null;

            $tr_inv = $tr_inv->orderBy('a.no_inv', 'DESC')->get();

            return DataTables::of($tr_inv)
                ->addColumn('rn_id', function ($object) {
                    return $object->rn ?? null; // fallback jika null
                })
                ->addColumn('status_pembayaran', function ($object) {
                    return $object->lunas == 1
                        ? '<span class="badge badge-pill badge-soft-success rounded-pill font-size-12">Dibayar</span>'
                        : '<span class="badge badge-pill badge-soft-danger rounded-pill font-size-12">Belum Dibayar</span>';
                })
                ->addColumn('action', function ($object) use ($path, $user) {
                    $no = str_replace('/', '_', $object->no_inv);
                    if ($user->role == 'gdb') {
                        return '<button class="btn btn-danger waves-effect waves-light mx-1 btn-delete"
                            style="border-radius: 10px; font-weight: 600;">
                            <i class="bx bx-trash align-middle me-2 font-size-16" ></i> Hapus</button>';
                    }
                })
                ->rawColumns(['status_pembayaran', 'action'])
                ->make(true);
        }

        try {
            return view('pages.tagihan.index', compact('user'));
        } catch (\Exception $e) {
            abort(404);
        }
    }

    public function TagihLunas(Request $request)
    {
        $rns = $request->rns;

        if (!$rns || !is_array($rns)) {
            return response()->json(['message' => 'Data tidak valid.'], 400);
        }

        TrInvSum::whereIn('rn', $rns)->update([
            'tgl_byr' => now()->format('Y-m-d'),
            'lunas' => 1,
        ]);

        return response()->json(['message' => count($rns) . ' invoice yang sudah ditagih berhasil ditandai sebagai lunas.']);
    }

    private function getDetailNoInv($no_inv)
    {
        return DB::table('tr_inv as a')
            ->join('tr_inv_detail as b', 'a.no_inv', '=', 'b.no_inv')
            ->join('m_brg_spek as c', 'b.spek_id', '=', 'c.spek_id')
            ->join('m_brg as d', 'c.brg_id', '=', 'd.brg_id')
            ->select('a.no_inv', 'c.spek', 'd.nm_brg', 'b.qty', 'b.satuan', 'b.harga', 'b.disc_inv', 'b.total')
            ->where('a.status', 0)
            ->where('b.status', 0)
            ->where('c.status', 0)
            ->where('d.status', 0)
            ->where('b.no_inv', $no_inv)
            ->orderby('b.id', 'ASC')
            ->get();
    }

    public function detailHistoryINV(Request $request)
    {
        $details = $this->getDetailNoInv($request->no_inv);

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

        $inv_details = $this->getDetailNoInv($no_invs);

        $total_faktur = $inv_details->sum('total');
        $terbilang = $this->convertToWords($total_faktur);

        try {
            $title = 'Laporan Invoice ' . $no_inv;
            $pdf = PDF::loadView('pages.export.penjualan-inv', compact('inv_header', 'inv_details', 'total_faktur', 'terbilang', 'title'));
            return $pdf->download($title . '.pdf');
        } catch (\Exception $e) {
            abort(404);
        }
    }

    private function convertToWords($number)
    {
        $numberToWords = new NumberToWords;
        $numberTransformer = $numberToWords->getNumberTransformer('id');

        return $numberTransformer->toWords($number);
    }

    public function InvoiceExcel(Request $request)
    {
        $date_start = $request->date_start;
        $date_end = $request->date_end;

        $fileName = 'Laporan Invoice_' . $date_start . '_to_' . $date_end . '.xlsx';
        return Excel::download(new HistoryInvoiceExport($date_start, $date_end), $fileName);
    }

    public function TagihanExcel(Request $request)
    {
        $date_start = $request->date_start;
        $date_end = $request->date_end;

        $fileName = 'Laporan Tagihan_' . $date_start . '_to_' . $date_end . '.xlsx';
        return Excel::download(new HistoryTagihanExport($date_start, $date_end), $fileName);
    }

    public function CreateSO(Request $request)
    {
        $user = $this->userAuth();
        $path = 'penjualan.';

        $customers = DB::table('m_cust')->select('cust_id', 'nama')->where('status', 0)->get();

        if ($request->ajax()) {
            $type = $request->type;

            if ($type == 'tr_po') {
                $tr_po = TrPO::where('status', 0)->get();
                return DataTables::of($tr_po)->make(true);
            } elseif ($type == 'tr_po_detail') {
                $tr_po_detail = DB::table('v_update_so as a')
                    ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
                    ->join('m_brg as c', 'b.brg_id', '=', 'c.brg_id')
                    ->select('a.id', 'a.no_po', 'b.spek_id', 'c.nm_brg', 'b.spek', 'b.konversi1', 'a.qty_po', DB::raw('a.qty_po * b.konversi1 as qty_pack'), 'a.selisih', DB::raw('a.selisih * b.konversi1 as qty_pack_selisih'))
                    ->where('a.status', 0)
                    ->where('b.status', 0)
                    ->where('c.status', 0)
                    ->where('a.no_po', $request->no_po)
                    ->orderBy('a.id', 'ASC')
                    ->get();

                return DataTables::of($tr_po_detail)->make(true);
            }
        }

        try {
            return view('pages.sales-order.create', compact('user', 'customers'));
        } catch (\Exception $e) {
            abort(404);
        }
    }

    public function storeSO(Request $request)
    {
        $tgl = Carbon::now();
        $week = $request->week;
        $cust_id = $request->cust_id;

        $prefix = 'SO/SCL/';
        $yearMonth = date('y/m', strtotime($tgl));

        // Generate nomor invoice baru
        $lastEntry = TrSO::where('no_so', 'LIKE', "{$prefix}{$yearMonth}%")
            ->orderBy('no_so', 'desc')
            ->first();

        $newNumber = $lastEntry ? intval(substr($lastEntry->no_so, -3)) + 1 : 1;

        $no_so = "{$prefix}{$yearMonth}/" . str_pad($newNumber, 3, '0', STR_PAD_LEFT);

        // Periksa jika nomor invoice sudah ada
        if (TrSO::where('no_so', $no_so)->exists()) {
            return response()->json(['message' => $no_so . ' Sudah Tersedia', 'code' => 409], 200);
        }

        DB::beginTransaction();
        try {
            // Simpan data sales order
            $tr_so = TrSO::create([
                'no_so' => $no_so,
                'tgl' => $tgl,
                'week' => $week,
                'cust_id' => $cust_id,
            ]);

            foreach ($request->items as $item) {
                TrSODetail::create([
                    'no_so' => $tr_so->no_so,
                    'no_po' => $item['no_po'],
                    'spek_id' => $item['spek_id'],
                    'thn_pc' => $item['thn_pc'],
                    'qty_karton' => $item['qty_karton'],
                    'qty_pack' => $item['qty_total'],
                    'id_po_detail' => $item['id']
                ]);
            }

            // Tambahkan log aktivitas
            ActUser::create([
                'user_id' => Auth::id(),
                'modul' => 'Sales Order',
                'aktivitas' => 'Tambah',
            ]);

            DB::commit();

            return response()->json(['message' => 'Data ' . $no_so . ' berhasil ditambahkan', 'code' => 200], 200);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['message' => $ex->getMessage(), 'code' => 500], 200);
        }
    }

    public function indexHistorySO(Request $request)
    {
        $user = $this->userAuth();
        $path = 'penjualan.';

        $customers = DB::table('m_cust')->select('cust_id', 'nama')->where('status', 0)->get();

        if ($request->ajax()) {
            $tr_so = TrSO::where('status', 0);

            $request->customer ? $tr_so->where('cust_id', $request->customer) : null;
            $request->date_start ? $tr_so->where('tgl', '>=', $request->date_start) : null;
            $request->date_end ? $tr_so->where('tgl', '<=', $request->date_end) : null;
            $tr_so = $tr_so->orderBy('tgl', 'DESC')->orderBy('no_so', 'DESC')->get();

            return DataTables::of($tr_so)
                ->addColumn('action', function ($object) use ($path, $user) {
                    $no = str_replace('/', '_', $object->no_so);
                    $html = '<button class="btn btn-secondary waves-effect waves-light btn-detail mx-1" style="border-radius: 10px; font-weight: 600;" data-bs-toggle="modal" data-bs-target="#detailModal">'
                        . '<i class="bx bx-detail font-size-16 align-middle me-2"></i> Detail</button>';

                    if ($user->role == 'gdb') {
                        $html .= '<button class="btn btn-danger waves-effect waves-light mx-1 btn-delete" style="border-radius: 10px; font-weight: 600;">'
                            . ' <i class="bx bx-trash align-middle me-2 font-size-16" ></i> Hapus</button>';
                    }

                    if ($user->role == 'gdb' || $user->role == 'ppic1') {
                        $html .= '<a href="' . route($path . 'SOexportPDF', ['no_so' => $no]) . '" class="btn btn-primary waves-effect waves-light mx-1" style="border-radius: 10px; font-weight: 600;">'
                            . ' <i class="bx bx-printer align-middle me-2 font-size-16"></i> Cetak PDF</a>';
                    }

                    return $html;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        try {
            return view('pages.sales-order.index', compact('user', 'customers'));
        } catch (\Exception $e) {
            abort(404);
        }
    }

    private function getDetailNoSO($no_so)
    {
        return DB::table('tr_so as a')
            ->join('tr_so_detail as b', 'a.no_so', '=', 'b.no_so')
            ->join('m_brg_spek as c', 'b.spek_id', '=', 'c.spek_id')
            ->join('m_brg as d', 'c.brg_id', '=', 'd.brg_id')
            ->where('a.status', 0)
            ->where('b.status', 0)
            ->where('c.status', 0)
            ->where('d.status', 0)
            ->where('b.no_so', $no_so)
            ->orderby('b.id', 'ASC')
            ->get();
    }

    public function detailHistorySO(Request $request)
    {
        $details = $this->getDetailNoSO($request->no_so);

        return DataTables::of($details)->make(true);
    }

    public function SOexportPDF(string $no_so)
    {
        $no_saor = str_replace('_', '/', $no_so);
        $so_header = DB::table('tr_so as a')
            ->join('m_cust as b', 'a.cust_id', '=', 'b.cust_id')
            ->select('a.no_so', 'a.tgl', 'b.nama', 'a.week',)
            ->where('a.status', 0)
            ->where('b.status', 0)
            ->where('a.no_so', $no_saor)
            ->first();

        $so_details = $this->getDetailNoSO($no_saor);

        try {
            $title = 'Laporan Sales Order ' . $no_so;
            $pdf = PDF::loadView('pages.export.penjualan-so', compact('so_header', 'so_details', 'title'));
            return $pdf->download($title . '.pdf');
        } catch (\Exception $e) {
            abort(404);
        }
    }
}
