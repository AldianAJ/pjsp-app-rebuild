<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\LogProd;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class LogProdController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {

            $logprod = DB::table('tr_log_prod as a')
                ->join('tr_target_mesin as b', 'a.msn_trgt_id', '=', 'b.msn_trgt_id')
                ->join('tr_target_shift as c', 'b.shift_id', '=', 'c.shift_id')
                ->join('tr_target_harian as d', 'c.harian_id', '=', 'd.harian_id')
                ->join('tr_target_week as e', 'd.week_id', '=', 'e.week_id')
                ->join('m_mesin as f', 'b.mesin_id', '=', 'f.mesin_id')
                ->join('m_brg as g', 'e.brg_id', '=', 'g.brg_id')
                ->select('a.logprod_id', 'a.msn_trgt_id', 'b.mesin_id', 'd.tgl', 'a.pic', 'a.lost_time', 'a.lost_time_text')
                ->selectRaw('CONCAT_WS(" - ",a.waktu_mulai,a.waktu_selesai) AS waktu, f.nama as mesin, g.nm_brg as produksi')
                ->orderBy('mesin_id', 'desc')
                ->orderBy('tgl', 'desc');

            if ($request->has('tgl_start') && $request->has('tgl_end') && $request->tgl_start != '' && $request->tgl_end != '') {
                $tgl_start = Carbon::parse($request->tgl_start);
                $tgl_end = Carbon::parse($request->tgl_end);
                $logprod->whereBetween('d.tgl', [$tgl_start, $tgl_end]);
            }

            $logprod->orderBy('a.tgl', 'desc')
                ->orderBy('mesin', 'asc')
                ->get();
            return DataTables::of($logprod)->make(true);
        }
        return view('pages.log-prod.index');
    }

    public function create(Request $request)
    {
        if ($request->ajax()) {
            $type = $request->input('type');
            if ($type == 'shifts') {
                $date = $request->input('date');
                $harian = DB::table('tr_target_harian')->where('tgl', $date)->first();

                $shifts = DB::table('tr_target_shift')
                    ->select('shift_id', 'shift')
                    ->where('harian_id', $harian->harian_id)->get();

                return DataTables::of($shifts)->make(true);
            } elseif ($type == 'machines') {
                $date = $request->input('date');
                $machines = DB::table('tr_target_mesin as a')
                    ->join('tr_target_shift as b', 'a.shift_id', '=', 'b.shift_id')
                    ->join('tr_target_harian as c', 'b.harian_id', '=', 'c.harian_id')
                    ->join('tr_target_week as d', 'c.week_id', '=', 'd.week_id')
                    ->join('m_mesin as e', 'a.mesin_id', '=', 'e.mesin_id')
                    ->join('m_brg as f', 'd.brg_id', '=', 'f.brg_id')
                    ->select('a.msn_trgt_id', 'e.nama', 'b.shift', 'c.tgl', 'f.nm_brg')
                    ->where('tgl', $date)
                    // ->where('a.status', 0)
                    ->get();

                return DataTables::of($machines)->make(true);
            }
        }

        return view('pages.log-prod.create');
    }

    public function store(Request $request)
    {
        $data = $request->all();

        try {
            // Hitung logprod_id secara aman

            // Mulai transaksi
            DB::beginTransaction();

            // Insert setiap item
            foreach ($request->items as $items) {
                $logprod_id = 'LBP/' . date('y/m') . '/' . str_pad(LogProd::where('logprod_id', 'like', 'LBP/' . date('y/m/') . '%')->count() + 1, 3, '0', STR_PAD_LEFT);
                LogProd::create([
                    'logprod_id' => $logprod_id,
                    'msn_trgt_id' => $items['msn_trgt_id'],
                    'tgl' => date('Y-m-d', strtotime($data['tgl'])),
                    'trouble' => $items['trouble'],
                    'penanganan' => $items['penanganan'],
                    'waktu_mulai' => $items['waktu_mulai'],
                    'waktu_selesai' => $items['waktu_selesai'],
                    'lost_time' => $items['lost_time'],
                    'lost_time_text' => $items['lost_time_text'],
                    'ket' => $items['ket'],
                    'pic' => $items['pic'],
                ]);
            }

            // Commit transaksi jika semua insert berhasil
            DB::commit();

            // Redirect dengan pesan sukses
            return redirect()->route('log-produksi')->with('success', 'Data berhasil disimpan!');
        } catch (\Throwable $th) {
            // Rollback jika terjadi error
            DB::rollBack();

            // Redirect atau tampilkan error
            return redirect()->route('log-produksi.create')->with('error', 'Terjadi kesalahan saat menyimpan data.');
        }
    }

    public function edit(Request $request)
    {
        $id = $request->id;
        $data = DB::table('tr_log_prod')->where('logprod_id', $id)->first();

        return view('pages.log-prod.edit', compact('data'));
    }

    public function update(Request $request)
    {
        $id = $request->logprod_id;
        $data = $request->all();
        DB::table('tr_log_prod')->where('logprod_id', $id)
            ->update([
                'trouble' => $data['trouble'],
                'penanganan' => $data['penanganan'],
                'waktu_mulai' => $data['waktu_mulai'],
                'waktu_selesai' => $data['waktu_selesai'],
                'lost_time' => $data['lost_time'],
                'lost_time_text' => $data['lost_time_text'],
                'ket' => $data['ket'],
                'pic' => $data['pic'],
            ]);

        return redirect()->route('log-produksi');
    }

    public function detail(Request $request)
    {
        $id = $request->id;
        $data = DB::table('tr_log_prod')->where('logprod_id', $id)->first();

        return view('pages.log-prod.detail', compact('data'));
    }
}
