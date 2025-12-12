<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

class HistoryTagihanExport implements FromCollection, WithHeadings, WithMapping, WithTitle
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
        $exportExcel = DB::table('tr_inv_sum as a')
            ->join('tr_inv as b', 'a.rn', '=', 'b.rn')
            ->join('tr_inv_detail as c', 'b.no_inv', '=', 'c.no_inv')
            ->join('tr_sj as d', 'c.no_sj', '=', 'd.no_sj')
            ->join('tr_sj_detail as e', function ($join) {
                $join->on('d.no_sj', '=', 'e.no_sj')
                    ->on('c.spek_id', '=', 'e.spek_id')
                    ->on('c.rn', '=', 'e.id');
            })
            ->join('tr_hms_po_detail as f', function ($join) {
                $join->on('d.no_po', '=', 'f.no_po')
                    ->on('c.spek_id', '=', 'f.spek_id');
            })
            ->join('m_brg_spek as h', 'c.spek_id', '=', 'h.spek_id')
            ->select('d.no_po', 'h.spek', 'f.qty_po', 'f.satuan_po', 'f.harga_po', 'f.total as total_po', 'd.no_sj', 'd.tgl', 'e.qty_karton', 'b.no_inv', 'c.total as total_inv', 'b.tgl_inv',)
            ->where('h.status', 0)
            ->whereBetween('b.tgl_inv', [$this->dateStart, $this->dateEnd])
            ->whereNull('a.tgl_byr')
            ->orderBy('b.no_inv', 'ASC')
            ->get();

        return $exportExcel;
    }

    protected $totalDeliveryQty = 0;
    protected $totalNominalInvoice = 0;

    public function headings(): array
    {
        return [
            'No.',
            'Vendor',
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
        $hargaPoFormatted = 'IDR ' . number_format($invoice->harga_po, 0, '.', ',');
        $totalFormatted = 'IDR ' . number_format($invoice->total_po, 0, '.', ',');
        $nominalInvoiceFormatted = 'IDR ' . number_format($invoice->total_inv, 0, '.', ','); // Same for invoice total

        $this->totalDeliveryQty += $invoice->qty_karton;
        $this->totalNominalInvoice += $invoice->total_inv;

        return [
            $no++,
            'PJSP',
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

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $event->sheet->appendRow([
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    $this->totalDeliveryQty,
                    'IDR ' . number_format($this->totalNominalInvoice, 0, '.', ','),
                    ''
                ]);
            },
        ];
    }
    public function title(): string
    {
        return 'Laporan Tagihan';
    }
}
