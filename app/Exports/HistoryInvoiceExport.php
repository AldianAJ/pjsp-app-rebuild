<?php

namespace App\Exports;

use App\Models\Admin\TrInv;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class HistoryInvoiceExport implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    protected $dateStart;
    protected $dateEnd;

    public function __construct($dateStart, $dateEnd)
    {
        $this->dateStart = $dateStart;
        $this->dateEnd = $dateEnd;
    }

    public function collection()
    {
        $exportExcel = DB::table('tr_inv as a')
            ->join('tr_inv_detail as b', 'a.no_inv', '=', 'b.no_inv')
            ->join('tr_sj as c', 'b.no_sj', '=', 'c.no_sj')
            ->join('tr_sj_detail as d', function ($join) {
                $join->on('c.no_sj', '=', 'd.no_sj')
                    ->on('b.spek_id', '=', 'd.spek_id')
                    ->on('b.rn', '=', 'd.id');
            })
            ->join('tr_hms_po_detail as e', function ($join) {
                $join->on('c.no_po', '=', 'e.no_po')
                    ->on('b.spek_id', '=', 'e.spek_id');
            })
            ->join('m_brg_spek as g', 'b.spek_id', '=', 'g.spek_id')
            ->where('g.status', '=', 0)
            ->select('c.no_po', 'g.spek', 'e.qty_po', 'e.satuan_po', 'e.harga_po', 'e.total', 'c.no_sj', 'c.tgl', 'd.qty_karton', 'a.no_inv', 'b.total', 'a.tgl_inv', )
            ->where('g.status', 0)
            ->whereBetween('a.tgl_inv', [$this->dateStart, $this->dateEnd])
            ->orderBy('g.spek', 'ASC')
            ->get();

        return $exportExcel;
    }

    public function headings(): array
    {
        return [
            'No.',
            'No. PO',
            'Produk',
            'Qty PO',
            'Satuan',
            'Harga',
            'Nominal',
            'Delivery Note',
            'Delivery Date',
            'Week',
            'Delivery Qty',
            'Invoice Number',
            'Nominal Invoice',
            'Invoice Date',
        ];
    }

    public function map($invoice): array
    {
        static $no = 1;

        $weekNumber = Carbon::parse($invoice->tgl)->weekOfYear;

        // Format the values for harga_po, total, and nominal invoice with a comma separator and prepend "IDR"
        $hargaPoFormatted = 'IDR ' . number_format($invoice->harga_po, 0, '.', ',');
        $totalFormatted = 'IDR ' . number_format($invoice->total, 0, '.', ',');
        $nominalInvoiceFormatted = 'IDR ' . number_format($invoice->total, 0, '.', ','); // Same for invoice total

        return [
            $no++,
            $invoice->no_po,
            $invoice->spek,
            $invoice->qty_po,
            $invoice->satuan_po,
            $hargaPoFormatted,
            $totalFormatted,
            $invoice->no_sj,
            Carbon::parse($invoice->tgl)->format('d/m/Y'),
            $weekNumber,
            $invoice->qty_karton,
            $invoice->no_inv,
            $nominalInvoiceFormatted,
            Carbon::parse($invoice->tgl_inv)->format('d/m/Y'),
        ];
    }

    // Memberikan judul sheet
    public function title(): string
    {
        return 'Laporan Tagihan';
    }
}
