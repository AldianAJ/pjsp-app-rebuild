<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Admin\user;
use App\Models\Admin\Barang;
use App\Models\Admin\TrStok;
use App\Models\Admin\TrMutasi;
use App\Models\Admin\TrMutasiDetail;
use App\Models\Admin\Gudang;
use App\Models\Admin\TargetMesin;
use App\Models\Admin\TrSJ;
use App\Models\Admin\TrSJDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\DataTables;

class DashboardController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function userAuth()
    {
        $user = Auth::guard('web')->user();
        return $user;
    }

    public function index(Request $request)
    {
        $user = $this->userAuth();

        // Ambil tahun yang dipilih dari filter, jika tidak ada default ke tahun sekarang
        $yearPenjualan = $request->get('yearPenjualan', date('Y'));
        $yearPendapatan = $request->get('yearPendapatan', date('Y'));

        // Ambil spek dari request jika ada, jika tidak maka kosong
        $pilihSpekPenjualan = $request->get('spekPenjualan', 'all-qty'); // Default ke 'all-qty'
        $pilihSpekPendapatan = $request->get('spekPendapatan', 'all-revenue'); // Default ke 'all-revenue'

        // Daftar bulan untuk keperluan label di chart
        $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        // Query untuk mengambil data penjualan berdasarkan tahun dan spek (jika ada spek yang dipilih)
        $queryPenjualan = DB::table('tr_sj as a')
            ->join('tr_sj_detail as b', 'a.no_sj', '=', 'b.no_sj')
            ->join('m_brg_spek as c', 'b.spek_id', '=', 'c.spek_id')
            ->select(DB::raw('MONTH(a.tgl) as month'), 'c.spek', DB::raw('SUM(b.qty_karton) as total_qty'))
            ->where('b.status', 0)
            ->whereYear('a.tgl', $yearPenjualan);

        // Jika ada spek yang dipilih selain 'all-qty', filter berdasarkan spek tersebut
        if ($pilihSpekPenjualan && $pilihSpekPenjualan !== 'all-qty') {
            $queryPenjualan->where('c.spek', $pilihSpekPenjualan);
        }

        // Ambil data penjualan
        $data = $queryPenjualan->groupBy(DB::raw('MONTH(a.tgl)'), 'c.spek')
            ->get();

        // Organize the data into datasetPenjualans for each spek
        $chartDataPenjualan = [];
        $spekListPenjualan = [];
        $dataPenjualanBulanan = [];

        // Variabel untuk total penjualan dalam setahun
        $totalPenjualan = 0;

        foreach ($data as $row) {
            // Menambahkan spek ke dalam list
            if (!in_array($row->spek, $spekListPenjualan)) {
                $spekListPenjualan[] = $row->spek;
            }

            // Mengelompokkan data berdasarkan bulan dan spek
            $dataPenjualanBulanan[$row->month][$row->spek] = $row->total_qty;

            // Menambahkan qty ke total penjualan
            $totalPenjualan += $row->total_qty;
        }

        // Warna yang digunakan untuk setiap spek
        $colorsPenjualan = [
            'rgba(255, 187, 0, 0.4)',
            'rgba(255, 60, 60, 0.4)',
            'rgba(153, 102, 255, 0.4)',
            'rgba(153, 102, 255, 0.4)',
            'rgba(255, 217, 0, 0.7)',
            'rgba(80, 255, 88, 0.4)',
            'rgba(194, 255, 80, 0.4)',
            'rgba(255, 55, 55, 0.4)',
            'rgba(255, 220, 220, 0.4)',
            'rgba(45, 20, 184, 0.4)',
            'rgba(238, 123, 16, 0.76)',
            'rgba(234, 238, 16, 0.76)',
            'rgba(234, 238, 16, 0.96)',
            'rgba(238, 160, 16, 0.96)',
            'rgba(56, 56, 53, 0.96)',
            'rgba(243, 174, 26, 0.96)',
        ];

        $colorCountPenjualan = count($colorsPenjualan);
        $spekCountPenjualan = count($spekListPenjualan);

        if ($spekCountPenjualan > $colorCountPenjualan) {
            // Jika ada lebih banyak spek daripada warna, duplikat warna
            $colorsPenjualan = array_merge($colorsPenjualan, array_fill(0, $spekCountPenjualan - $colorCountPenjualan, $colorsPenjualan[$colorCountPenjualan - 1]));
        }

        // Siapkan datasetPenjualan untuk setiap spek
        foreach ($spekListPenjualan as $index => $spekPenjualan) {
            $datasetPenjualan = [];
            for ($i = 1; $i <= 12; $i++) {
                // Jika tidak ada data untuk bulan tertentu, set 0
                $datasetPenjualan[] = isset($dataPenjualanBulanan[$i][$spekPenjualan]) ? $dataPenjualanBulanan[$i][$spekPenjualan] : 0;
            }

            // Masukkan datasetPenjualan untuk spek tersebut
            $chartDataPenjualan[] = [
                'labelPenjualan' => $spekPenjualan,
                'data' => $datasetPenjualan,
                'borderColor' => $colorsPenjualan[$index % count($colorsPenjualan)],
                'backgroundColor' => $colorsPenjualan[$index % count($colorsPenjualan)],
                'fill' => true,
            ];
        }

        // Query untuk mengambil total pendapatan berdasarkan tahun dan spek (untuk tr_inv dan tr_inv_detail)
        $queryPendapatan = DB::table('tr_inv as a')
            ->join('tr_inv_detail as b', 'a.no_inv', '=', 'b.no_inv')
            ->join('m_brg_spek as c', 'b.spek_id', '=', 'c.spek_id')
            ->select(DB::raw('MONTH(a.tgl_inv) as month'), 'c.spek', DB::raw('SUM(b.total) as total_revenue'))
            ->where('b.status', 0)
            ->whereYear('a.tgl_inv', $yearPendapatan);

        // Jika ada spek yang dipilih selain 'all-revenue', filter berdasarkan spek tersebut
        if ($pilihSpekPendapatan && $pilihSpekPendapatan !== 'all-revenue') {
            $queryPendapatan->where('c.spek', $pilihSpekPendapatan);
        }

        // Ambil data pendapatan
        $dataPendapatan = $queryPendapatan->groupBy(DB::raw('MONTH(a.tgl_inv)'), 'c.spek')
            ->get();

        // Organize revenue data by month and spek
        $chartDataPendapatan = [];
        $spekListPendapatan = [];
        $dataPendapatanBulanan = [];
        $totalPendapatan = 0;

        foreach ($dataPendapatan as $row) {
            if (!in_array($row->spek, $spekListPendapatan)) {
                $spekListPendapatan[] = $row->spek;
            }

            $dataPendapatanBulanan[$row->month][$row->spek] = $row->total_revenue;

            // Menambahkan revenue ke total pendapatan
            $totalPendapatan += $row->total_revenue;
        }

        $colorsPendapatan = [
            'rgba(255, 187, 0, 0.4)',
            'rgba(255, 60, 60, 0.4)',
            'rgba(153, 102, 255, 0.4)',
            'rgba(153, 102, 255, 0.4)',
            'rgba(255, 217, 0, 0.7)',
            'rgba(80, 255, 88, 0.4)',
            'rgba(194, 255, 80, 0.4)',
            'rgba(255, 55, 55, 0.4)',
            'rgba(255, 220, 220, 0.4)',
            'rgba(45, 20, 184, 0.4)',
            'rgba(238, 123, 16, 0.76)',
            'rgba(234, 238, 16, 0.76)',
            'rgba(234, 238, 16, 0.96)',
            'rgba(238, 160, 16, 0.96)',
            'rgba(56, 56, 53, 0.96)',
            'rgba(243, 174, 26, 0.96)',
        ];

        $colorCountPendapatan = count($colorsPendapatan);
        $spekCountPendapatan = count($spekListPendapatan);

        if ($spekCountPendapatan > $colorCountPendapatan) {
            // Jika ada lebih banyak spek daripada warna, duplikat warna
            $colorsPendapatan = array_merge($colorsPendapatan, array_fill(0, $spekCountPendapatan - $colorCountPendapatan, $colorsPendapatan[$colorCountPendapatan - 1]));
        }

        // Siapkan datasetPendapatan untuk setiap spek
        foreach ($spekListPendapatan as $index => $spekPendapatan) {
            $datasetPendapatan = [];
            for ($i = 1; $i <= 12; $i++) {
                // Jika tidak ada data untuk bulan tertentu, set 0
                $datasetPendapatan[] = isset($dataPendapatanBulanan[$i][$spekPendapatan]) ? $dataPendapatanBulanan[$i][$spekPendapatan] : 0;
            }

            // Masukkan datasetPendapatan untuk spek tersebut
            $chartDataPendapatan[] = [
                'labelPendapatan' => $spekPendapatan,
                'data' => $datasetPendapatan,
                'borderColor' => $colorsPendapatan[$index % count($colorsPendapatan)],
                'backgroundColor' => $colorsPendapatan[$index % count($colorsPendapatan)],
                'fill' => true,
            ];
        }

        // Ambil daftar tahun untuk dropdown
        $yearsPenjualan = range(2020, date('Y'));
        $yearsPendapatan = range(2020, date('Y'));

        if ($request->ajax()) {
            return response()->json([
                'chartDataPenjualan' => $chartDataPenjualan,
                'totalPenjualan' => $totalPenjualan,
                'chartDataPendapatan' => $chartDataPendapatan,
                'totalPendapatan' => $totalPendapatan,
            ]);
        }

        return view('pages.dashboard.index', compact('chartDataPenjualan', 'totalPenjualan', 'chartDataPendapatan', 'totalPendapatan', 'yearPenjualan', 'yearPendapatan', 'months', 'yearsPenjualan', 'yearsPendapatan', 'spekListPenjualan', 'colorsPenjualan', 'spekListPendapatan', 'colorsPendapatan', 'pilihSpekPenjualan', 'pilihSpekPendapatan'));
    }
}
