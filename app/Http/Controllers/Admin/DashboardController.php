<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function userAuth()
    {
        return Auth::guard('web')->user();
    }

    private function getWeeksForYear($year)
    {
        $weeks = [];
        $date = Carbon::createFromDate($year, 1, 1)->startOfWeek(Carbon::MONDAY);
        $endDate = Carbon::createFromDate($year, 12, 31);

        while ($date <= $endDate) {
            $weeks[] = [
                'week_num' => $date->weekOfYear,
                'label' => 'Minggu ' . $date->weekOfYear . ' (' . $date->format('d M') . ' - ' . $date->copy()->endOfWeek(Carbon::SUNDAY)->format('d M') . ')'
            ];
            $date->addWeek();
        }
        return collect($weeks)->unique('week_num')->values()->all();
    }

    public function getWeeks(Request $request)
    {
        $request->validate(['year' => 'required|numeric']);
        $weeks = $this->getWeeksForYear($request->year);
        return response()->json($weeks);
    }

    private function getChartData($tableHeader, $tableDetail, $tanggalField, $spekFilter, $year, $valueField, $defaultColorList, $labelKey, $weekStart, $weekEnd)
    {
        $isWeeklyFilter = !empty($weekStart) || !empty($weekEnd);

        $query = DB::table("$tableHeader as a")
            ->join("$tableDetail as b", 'a.' . ($tableHeader == 'tr_sj' ? 'no_sj' : 'no_inv'), '=', 'b.' . ($tableHeader == 'tr_sj' ? 'no_sj' : 'no_inv'))
            ->join('m_brg_spek as c', 'b.spek_id', '=', 'c.spek_id')
            ->whereYear("a.$tanggalField", $year);

        if ($spekFilter !== 'all-qty' && $spekFilter !== 'all-revenue') {
            $query->where('c.spek', $spekFilter);
        }

        $processedData = [];
        $spekList = [];
        $total = 0;
        $labels = [];
        $chartData = [];

        if ($isWeeklyFilter) {
            // --- WEEKLY LOGIC ---
            $start = $weekStart ?: $weekEnd;
            $end = $weekEnd ?: $weekStart;
            if ($start > $end) list($start, $end) = [$end, $start];

            $query->select(DB::raw("WEEK(a.$tanggalField, 1) as period"), 'c.spek', DB::raw("SUM(b.$valueField) as total_value"))
                ->whereBetween(DB::raw("WEEK(a.$tanggalField, 1)"), [$start, $end])
                ->groupBy('period', 'c.spek')
                ->orderBy('period', 'ASC');

            $result = $query->get();

            foreach ($result as $row) {
                if (!in_array($row->spek, $spekList)) $spekList[] = $row->spek;
                $processedData[$row->period][$row->spek] = $row->total_value;
                $total += $row->total_value;
            }

            for ($i = $start; $i <= $end; $i++) {
                $labels[] = 'Minggu ' . $i;
            }

            foreach ($spekList as $index => $spek) {
                $dataPoints = [];
                for ($i = $start; $i <= $end; $i++) {
                    $dataPoints[] = $processedData[$i][$spek] ?? 0;
                }
                $chartData[] = [
                    $labelKey => $spek,
                    'data' => $dataPoints,
                    'borderColor' => $defaultColorList[$index % count($defaultColorList)],
                    'backgroundColor' => $defaultColorList[$index % count($defaultColorList)],
                    'fill' => true,
                ];
            }
        } else {
            // --- MONTHLY LOGIC (DEFAULT) ---
            $query->select(DB::raw("MONTH(a.$tanggalField) as period"), 'c.spek', DB::raw("SUM(b.$valueField) as total_value"))
                ->groupBy('period', 'c.spek')
                ->orderBy('period', 'ASC');

            $result = $query->get();

            foreach ($result as $row) {
                if (!in_array($row->spek, $spekList)) $spekList[] = $row->spek;
                $processedData[$row->period][$row->spek] = $row->total_value;
                $total += $row->total_value;
            }

            for ($m = 1; $m <= 12; $m++) {
                $labels[] = Carbon::create()->month($m)->locale('id')->isoFormat('MMMM');
            }

            foreach ($spekList as $index => $spek) {
                $dataPoints = [];
                for ($m = 1; $m <= 12; $m++) {
                    $dataPoints[] = $processedData[$m][$spek] ?? 0;
                }
                $chartData[] = [
                    $labelKey => $spek,
                    'data' => $dataPoints,
                    'borderColor' => $defaultColorList[$index % count($defaultColorList)],
                    'backgroundColor' => $defaultColorList[$index % count($defaultColorList)],
                    'fill' => true,
                ];
            }
        }

        $spekFromDb = DB::table('m_brg_spek')->pluck('spek')->toArray();
        $colors = array_slice($defaultColorList, 0, count($spekFromDb));

        return [
            'chartData' => $chartData,
            'total' => $total,
            'spekList' => $spekFromDb,
            'colors' => $colors,
            'labels' => $labels,
        ];
    }

    public function index(Request $request)
    {
        $defaultColors = [
            'rgba(54, 162, 235, 0.6)',
            'rgba(192, 75, 75, 0.6)',
            'rgba(255, 232, 99, 0.6)',
            'rgba(153, 102, 255, 0.6)',
        ];
        $defaultColorsSolid = [
            'rgba(54, 162, 235, 0.6)',
            'rgba(192, 75, 75, 0.6)',
            'rgba(255, 232, 99, 0.6)',
            'rgba(153, 102, 255, 0.6)',
        ];

        // Penjualan
        $yearPenjualan = $request->get('yearPenjualan', date('Y'));
        $weekStartPenjualan = $request->get('weekStartPenjualan');
        $weekEndPenjualan = $request->get('weekEndPenjualan');
        $pilihSpekPenjualan = $request->get('spekPenjualan', 'all-qty');

        $penjualan = $this->getChartData('tr_sj', 'tr_sj_detail', 'tgl', $pilihSpekPenjualan, $yearPenjualan, 'qty_karton', $defaultColors, 'labelPenjualan', $weekStartPenjualan, $weekEndPenjualan);

        // Pendapatan
        $yearPendapatan = $request->get('yearPendapatan', date('Y'));
        $weekStartPendapatan = $request->get('weekStartPendapatan');
        $weekEndPendapatan = $request->get('weekEndPendapatan');
        $pilihSpekPendapatan = $request->get('spekPendapatan', 'all-revenue');

        $pendapatan = $this->getChartData('tr_inv', 'tr_inv_detail', 'tgl_inv', $pilihSpekPendapatan, $yearPendapatan, 'total', $defaultColorsSolid, 'labelPendapatan', $weekStartPendapatan, $weekEndPendapatan);

        if ($request->ajax()) {
            if ($request->has('yearPenjualan')) {
                return response()->json([
                    'chartDataPenjualan' => $penjualan['chartData'],
                    'totalPenjualan' => $penjualan['total'],
                    'labelsPenjualan' => $penjualan['labels'],
                ]);
            }
            if ($request->has('yearPendapatan')) {
                return response()->json([
                    'chartDataPendapatan' => $pendapatan['chartData'],
                    'totalPendapatan' => $pendapatan['total'],
                    'labelsPendapatan' => $pendapatan['labels'],
                ]);
            }
        }

        return view('pages.dashboard.index', [
            'chartDataPenjualan' => $penjualan['chartData'],
            'totalPenjualan' => $penjualan['total'],
            'chartDataPendapatan' => $pendapatan['chartData'],
            'totalPendapatan' => $pendapatan['total'],
            'yearPenjualan' => $yearPenjualan,
            'yearPendapatan' => $yearPendapatan,
            'months' => $penjualan['labels'], // This will now correctly be months by default
            'yearsPenjualan' => range(2020, date('Y')),
            'yearsPendapatan' => range(2020, date('Y')),
            'spekListPenjualan' => $penjualan['spekList'],
            'colorsPenjualan' => $penjualan['colors'],
            'spekListPendapatan' => $pendapatan['spekList'],
            'colorsPendapatan' => $pendapatan['colors'],
            'pilihSpekPenjualan' => $pilihSpekPenjualan,
            'pilihSpekPendapatan' => $pilihSpekPendapatan,
        ]);
    }
}
