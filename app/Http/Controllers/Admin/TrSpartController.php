<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Mesin;
use App\Models\Admin\BarangSpek;
use App\Models\Admin\TrSpart;
use App\Models\Admin\TrSpartDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class TrSpartController extends Controller
{
    public function userAuth()
    {
        $user = Auth::guard('web')->user();

        return $user;
    }

    public function create(Request $request)
    {
        $user = $this->userAuth();

        $lastEntry = TrSpart::orderBy('no_spart', 'desc')->first();
        $lastMonth = $lastEntry ? date('m', strtotime($lastEntry->created_at)) : null;
        $currentMonth = date('m');

        if ($lastMonth !== $currentMonth) {
            $newNumber = 1;
        } else {
            $newNumber = $lastEntry ? intval(substr($lastEntry->no_sj, -3)) + 1 : 1;
        }
        $no_spart = 'SPT/' . date('y/m/') . str_pad($newNumber, 3, '0', STR_PAD_LEFT);

        $mesins = Mesin::where('status', 0)->get();

        if ($request->ajax()) {
            $speks = DB::table('m_brg_spek as a')
                ->join('m_brg as b', 'a.brg_id', '=', 'b.brg_id')
                ->select('b.brg_id', 'b.nm_brg', 'a.satuan1', 'a.satuan2', 'a.konversi1', 'a.spek_id', 'a.spek')
                ->where('a.status', 0)
                ->get();

            return DataTables::of($speks)->make(true);
        }

        return view('pages.pemakaian-sparepart.create', compact('user', 'no_spart', 'mesins'));
    }

    public function store(Request $request)
    {
        $no_spart = $request->no_spart;

        $check = TrSpart::where('no_spart', $no_spart)->first();
        if ($check) {
            return response()->json(['message' => 'No. Pemakaian Sparepart Sudah Tersedia', 'code' => 409], 200);
        }

        DB::beginTransaction();
        try {
            TrSpart::create([
                'no_spart' => $no_spart,
                'tgl' => $request->tgl,
                'mesin_id' => $request->mesin_id,
                'ket' => $request->ket,
            ]);

            foreach ($request->items as $item) {
                TrSpartDetail::create([
                    'no_spart' => $no_spart,
                    'spek_id' => $item['spek_id'],
                    'qty' => $item['qty'],
                    'satuan' => $item['satuan'],
                    'qty_std' => $item['qty_std'],
                    'satuan_std' => $item['satuan_std'],
                ]);
            }
            DB::commit();

            return response()->json(['message' => 'Data Pemakaian Sparepart berhasil ditambahkan', 'code' => 200], 200);
        } catch (\Exception $ex) {
            DB::rollBack();

            return response()->json(['message' => $ex->getMessage(), 'code' => 500], 200);
        }
    }

    public function indexHistory(Request $request)
    {
        $user = $this->userAuth();
        $path = 'pemakaian-sparepart.';

        if ($request->ajax()) {
            $spareparts = DB::table('tr_spart as a')
                ->join('m_mesin as b', 'a.mesin_id', '=', 'b.mesin_id')
                ->select('a.no_spart', 'a.tgl', 'b.nama', 'a.ket')
                ->where('a.status', 0);

            $request->date_start ? $spareparts->where('tgl', '>=', $request->date_start) : null;
            $request->date_end ? $spareparts->where('tgl', '<=', $request->date_end) : null;
            $spareparts = $spareparts->orderBy('a.no_spart', 'desc')
                ->get();

            return DataTables::of($spareparts)
                ->addColumn('action', function ($object) use ($path) {
                    $no = str_replace('/', '-', $object->no_spart);
                    $html = '<a href="' . route($path . 'editHistory', ['no_spart' => $no]) . '" class="btn btn-success waves-effect waves-light mx-1">'
                        . ' <i class="bx bx-edit align-middle me-2 font-size-18"></i> Edit</a>';
                    $html .= '<button class="btn btn-secondary waves-effect waves-light btn-detail me-2" data-bs-toggle="modal" data-bs-target="#detailModal">'
                        . '<i class="bx bx-detail font-size-18 align-middle me-2"></i>Detail</button>';

                    return $html;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.pemakaian-sparepart.index', compact('user'));
    }

    public function detailHistory(Request $request)
    {
        $details = DB::table('tr_spart as a')
            ->join('tr_spart_d as b', 'a.no_spart', '=', 'b.no_spart')
            ->join('m_brg_spek as c', 'b.spek_id', '=', 'c.spek_id')
            ->where('b.no_spart', $request->no_spart)
            ->where('a.status', 0)
            ->where('b.status', 0)
            ->select('a.no_spart', 'c.spek', 'b.qty', 'b.satuan')
            ->get();

        return DataTables::of($details)->make(true);
    }

    function editHistory(Request $request, string $no_spart)
    {
        $user = $this->userAuth();
        $users = auth()->user();
        $no_sparts = str_replace('-', '/', $no_spart);

        $tgl = TrSpart::where('no_spart', $no_sparts)
            ->where('status', 0)
            ->value('tgl');

        $data_mesin = TrSpart::where('no_spart', $no_sparts)
            ->where('status', 0)
            ->value('mesin_id');

        $mesins = Mesin::where('status', 0)->get();

        $ket = TrSpart::where('no_spart', $no_sparts)
            ->where('status', 0)
            ->value('ket');

        if ($request->ajax()) {
            $details = DB::table('tr_spart_d as a')
            ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
            ->join('m_brg as c', 'b.brg_id', '=', 'c.brg_id')
            ->select('a.id', 'b.spek_id', 'c.nm_brg', 'b.spek', 'a.qty', 'a.satuan', 'a.qty_std', 'a.satuan_std', 'b.konversi1')
            ->where('a.no_spart', $no_sparts)
            ->where('a.status', 0)
            ->get();

            return DataTables::of($details)->make(true);
        }

        return view('pages.pemakaian-sparepart.edit', compact('user', 'tgl', 'no_sparts', 'no_spart', 'users', 'data_mesin','mesins', 'ket'));
    }

    function updateHistory(Request $request, string $no_spart)
    {
        $no_sparts = str_replace('-', '/', $no_spart);
        $responseMessage = '';

        if (!empty($request->items)) {
            foreach ($request->items as $item) {
                $data_tr_spart_detail = TrSpartDetail::where('no_spart', operator: $no_sparts)
                    ->where('id', $item['id'])
                    ->where('spek_id', $item['spek_id'])
                    ->first();

                if ($data_tr_spart_detail) {
                    $nama = BarangSpek::where('spek_id', $item['spek_id'])->value('spek');
                    $data_tr_spart_detail->update([
                        'qty' => $item['qty'],
                        'qty_std' => $item['qty_std'],
                        'cek' => 1
                    ]);
                    $responseMessage = 'Data ' . $nama . ' berhasil diubah. Menjadi Qty : ' . $item['qty'];
                }
            }
        } else {
            $data_tr_spart = TrSpart::where('no_spart', $no_sparts)->first();
            $data_tr_spart->update([
                'tgl' => $request->tgl,
                'mesin_id' => $request->mesin_id,
                'ket' => $request->ket,
            ]);
            $responseMessage = 'Data transaksi berhasil diubah.';
        }
        return response()->json(['success' => true, 'message' => $responseMessage], 200);
    }
}
