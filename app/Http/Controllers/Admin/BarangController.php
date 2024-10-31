<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Barang;
use App\Models\Admin\Supplier;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class BarangController extends Controller
{
    public function userAuth()
    {
        $user = Auth::guard('web')->user();
        return $user;
    }

    public function index(Request $request)
    {
        $user = $this->userAuth();
        $path = 'barang.';
        if ($request->ajax()) {
            $barangs = Barang::where('status', 0)->get();
            return DataTables::of($barangs)
                ->addColumn('action', function ($object) use ($path) {
                    $html = '<a href="' . route($path . "edit", ["spek_id" => $object->spek_id]) . '" class="btn btn-success waves-effect waves-light">'
                        . ' <i class="bx bx-edit align-middle me-2 font-size-18"></i> Edit</a>';
                    return $html;
                })
                ->rawColumns(['action'])
                ->make(true);
        }
        return view('pages.barang.index', compact('user'));
    }

    public function create()
    {
        $user = $this->userAuth();
        $barang_id = 'B' . str_pad(Barang::count() + 1, 3, '0', STR_PAD_LEFT);
        $suppliers = Supplier::where('status', 0)->get();
        return view('pages.barang.create', compact('barang_id', 'user', 'suppliers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'brg_id' => 'required|unique:m_brg,brg_id',
            'supplier_id' => 'required|exists:m_supplier,supplier_id',
            'nm_brg' => 'required|string|max:50',
            'satuan_beli' => 'required|string|max:10',
            'konversi1' => 'required|integer',
            'satuan_besar' => 'required|string|max:10',
            'konversi2' => 'required|integer',
            'satuan_kecil' => 'required|string|max:10',
        ]);

        Barang::create([
            'brg_id' => $request->brg_id,
            'supplier_id' => $request->supplier_id,
            'nm_brg' => $request->nm_brg,
            'satuan_beli' => $request->satuan_beli,
            'konversi1' => $request->konversi1,
            'satuan_besar' => $request->satuan_besar,
            'konversi2' => $request->konversi2,
            'satuan_kecil' => $request->satuan_kecil,
        ]);

        return redirect()->route('barang')->with('success', 'Data barang berhasil ditambahkan.');
    }

    public function edit(string $brg_id)
    {
        $data = Barang::where('brg_id', $brg_id)->first();
        $suppliers = Supplier::where('status', 0)->get();
        return view('pages.barang.edit', compact('data', 'suppliers', 'brg_id'));
    }

    public function update(Request $request, string $brg_id)
    {
        $request->validate([
            'supplier_id' => 'required|exists:m_supplier,supplier_id',
            'nm_brg' => 'required|string|max:50',
            'satuan_beli' => 'required|string|max:10',
            'konversi1' => 'required|integer',
            'satuan_besar' => 'required|string|max:10',
            'konversi2' => 'required|integer',
            'satuan_kecil' => 'required|string|max:10',
        ]);

        $barang = Barang::where('brg_id', $brg_id)->first();
        $barang->update([
            'supplier_id' => $request->supplier_id,
            'nm_brg' => $request->nm_brg,
            'satuan_beli' => $request->satuan_beli,
            'konversi1' => $request->konversi1,
            'satuan_besar' => $request->satuan_besar,
            'konversi2' => $request->konversi2,
            'satuan_kecil' => $request->satuan_kecil,
        ]);

        return redirect()->route('barang')->with('success', 'Data barang berhasil diperbarui.');
    }

    public function getSidebarData()
    {
        $totalBarangs = Barang::where('status', 0)->count();

        return response()->json([
            'totalBarangs' => $totalBarangs
        ]);
    }


    public function indexMutasiStok(Request $request)
    {
        $user = $this->userAuth();

        $gudangs = DB::table('m_user_gdg as a')
            ->join('m_gudang as b', 'a.gudang_id', '=', 'b.gudang_id')
            ->join('m_user as c', 'a.user_id', '=', 'c.user_id')
            ->select('b.gudang_id', 'b.nama')
            ->where('c.user_id', $user->user_id)
            ->where('b.status', 0)
            ->where('c.status', 0)
            ->get();

        $MultipleGudang = $gudangs->count() > 1;

        if ($request->ajax()) {
            $type = $request->input('type');

            if ($type == 'barangs') {
                $gudang_id = $request->input('gudang_id');

                $barangs = DB::table('tr_stok as a')
                    ->join('m_gudang as b', 'a.gudang_id', '=', 'b.gudang_id')
                    ->join('m_brg_spek as c', 'a.spek_id', '=', 'c.spek_id')
                    ->join('m_brg as d', 'c.brg_id', '=', 'd.brg_id')
                    ->select('c.spek_id', 'd.brg_id', 'd.nm_brg', 'c.spek')
                    ->where('b.gudang_id', $gudang_id)
                    ->groupBy('c.spek_id')
                    ->get();

                return DataTables::of($barangs)->make(true);

            } elseif ($type == 'data_stoks') {
                $gudang_id = $request->input('gudang_id');
                $spek_id = $request->input('spek_id', null);
                $startDate = $request->input('start_date', null);
                $endDate = $request->input('end_date', null);

                $query = DB::table('tr_stok as a')
                    ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
                    ->select('a.tgl', 'b.spek', 'a.doc_id', 'a.ket', 'a.awal', 'a.masuk', 'a.keluar', 'a.akhir')
                    ->where('a.gudang_id', $gudang_id);

                if ($spek_id) {
                    $query->where('a.spek_id', $spek_id);
                }

                if ($startDate && $endDate) {
                    $query->whereBetween('a.tgl', [$startDate, $endDate]);
                }

                $data_stoks = $query->orderBy('a.tgl', 'asc')->get();

                return DataTables::of($data_stoks)->make(true);
            }
        }

        return view('pages.stok.mutasi-stok', compact('user', 'gudangs', 'MultipleGudang'));
    }

    public function indexStok(Request $request)
    {
        $user = $this->userAuth();

        $gudangs = DB::table('m_user_gdg as a')
            ->join('m_gudang as b', 'a.gudang_id', '=', 'b.gudang_id')
            ->join('m_user as c', 'a.user_id', '=', 'c.user_id')
            ->select('b.gudang_id', 'b.nama')
            ->where('c.user_id', $user->user_id)
            ->where('b.status', 0)
            ->where('c.status', 0)
            ->get();

        $MultipleGudang = $gudangs->count() > 1;

        if ($request->ajax()) {
            $gudang_id = $request->input('gudang_id');
            $startDate = $request->input('start_date', null);
            $endDate = $request->input('end_date', null);

            $query = DB::table('tr_stok_harian as a')
                ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
                ->join('m_brg as c', 'b.brg_id', '=', 'c.brg_id')
                ->select('nm_brg','b.spek', 'a.qty1', 'a.satuan1', 'a.qty2', 'a.satuan2', 'a.qty_std', 'a.satuan_std')
                ->where('a.gudang_id', $gudang_id);

            if ($startDate && $endDate) {
                $query->whereBetween('a.tgl', [$startDate, $endDate]);
            }

            $data_stoks = $query->orderBy('a.tgl', 'asc')->get();

            return DataTables::of($data_stoks)->make(true);
        }

        return view('pages.stok.stok-harian', compact('user', 'gudangs', 'MultipleGudang'));
    }


    // public function indexMutasi(Request $request)
    // {
    //     $user = $this->userAuth();

    //     $gudangs = DB::table('m_user_gdg as a')
    //         ->join('m_gudang as b', 'a.gudang_id', '=', 'b.gudang_id')
    //         ->join('m_user as c', 'a.user_id', '=', 'c.user_id')
    //         ->select('b.gudang_id', 'b.nama')
    //         ->where('c.user_id', $user->user_id)
    //         ->where('b.status', 0)
    //         ->where('c.status', 0)
    //         ->get();

    //     $MultipleGudang = $gudangs->count() > 1;

    //     $today = now();
    //     $endDate = $today->format('Y-m-d');
    //     $startDate = $today->subDays(14)->format('Y-m-d');

    //     if ($request->ajax()) {
    //         $type = $request->input('type');

    //         if ($type == 'barangs') {
    //             $gudang_id = $request->input('gudang_id');

    //             $barangs = DB::table('tr_stok as a')
    //                 ->join('m_gudang as b', 'a.gudang_id', '=', 'b.gudang_id')
    //                 ->join('m_brg_spek as c', 'a.spek_id', '=', 'c.spek_id')
    //                 ->join('m_brg as d', 'c.brg_id', '=', 'd.brg_id')
    //                 ->select('c.spek_id', 'd.brg_id', 'd.nm_brg', 'c.spek')
    //                 ->where('b.gudang_id', $gudang_id)
    //                 ->where('a.cek', 1)
    //                 ->get();

    //             return DataTables::of($barangs)->make(true);

    //         } elseif ($type == 'data_stoks') {
    //             $gudang_id = $request->input('gudang_id');
    //             $spek_id = $request->input('spek_id');
    //             $startDate = $request->input('start_date');
    //             $endDate = $request->input('end_date');

    //             $query = DB::table('tr_stok as a')
    //                 ->join('m_brg_spek as b', 'a.spek_id', '=', 'b.spek_id')
    //                 ->select('a.tgl', 'b.spek', 'a.doc_id', 'a.ket', 'a.awal','a.masuk','a.keluar','a.akhir')
    //                 ->where('a.gudang_id', $gudang_id)
    //                 ->where('a.spek_id', $spek_id);

    //             if ($startDate && $endDate) {
    //                 $query->whereBetween('a.tgl', [$startDate, $endDate]);
    //             }

    //             $data_stoks = $query->orderBy('a.tgl', 'desc')->get();

    //             return DataTables::of($data_stoks)->make(true);
    //         }
    //     }

    //     return view('pages.stok.index', compact('user', 'gudangs', 'MultipleGudang', 'startDate', 'endDate'));
    // }



}
