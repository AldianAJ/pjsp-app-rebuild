<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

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
            ->join('m_brg_spek as f', 'b.spek_id', '=', 'f.spek_id')
            ->select('c.no_po', 'f.spek', 'e.qty_po', 'e.satuan_po', 'e.harga_po', 'e.total as total_po', 'c.no_sj', 'c.tgl', 'd.qty_karton', 'a.no_inv', 'b.total as total_inv', 'a.tgl_inv')
            ->where('f.status', 0)
            ->whereBetween('a.tgl_inv', [$this->dateStart, $this->dateEnd])
            ->orderBy('a.no_inv', 'ASC')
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
