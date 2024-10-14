<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            margin-left: -20px;
            font-family: 'Consolas', monospace;
            font-weight: bolder;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table,
        th,
        td {
            border: 1px solid black;
        }

        th,
        td {
            padding: 5px;
        }

        .header-table {
            width: 100%;
            border: none !important;
            margin-bottom: 10px;
            font-size: 12px;
        }

        .header-table td {
            border: none;
        }

        .no-border {
            border: none !important;
            font-size: 12px;
        }

        .second-header {
            border: none !important;
            font-size: 12px;
        }

        .header-left {
            width: 35%;
        }

        .header-center {
            width: 30%;
        }

        .header-right {
            width: 30%;
        }

        .details {
            text-align: center;
            font-size: 12px;
        }

        .ttd-section {
            text-align: center;
            border: none !important;
            font-size: 12px;
        }

        .ttd-section td {
            padding: 20px 40px;
            border: none;
        }

        .total-row {}

        h3 {
            text-align: center
        }

        .no-padding {
            padding: 0 !important;
        }

        .no-top-border {
            border-top: none;
        }

        .no-bottom-border {
            border-bottom: none;
        }
    </style>
</head>

<body>

    <h3>SURAT JALAN</h3>

    <table class="header-table">
        <tr>
            <td class="header-left">
                PT. Rajawali Sumber Rejeki<br><br>
                Jl. Raya Ngranggon - Kutorejo KM 03<br><br>
                Dusun Tamping, Desa Mojotamping<br><br>
                Kec. Bangsal, Kabupaten Mojokerto<br><br>
                Phone: (+2321)3761287
            </td>
            <td class="header-center">

            </td>
            <td class="header-right">
                Mojokerto,
                {{ $sj_header? \Carbon\Carbon::parse($sj_header->tgl)->locale('id')->translatedFormat('d F Y'): ''
                }}
                <br><br>
                Kepada : {{ $sj_header->nama }}<br><br>
                Alamat : {{ $sj_header->alamat_sj }}<br><br>
                {{ $sj_header->kota_sj }}
            </td>
        </tr>
    </table>
    <table class="second-header">
        <tr>
            <td class="second-header">
                No. Surat Jalan :<br><br>
                {{ $sj_header->no_sj }}<br><br><br>
                Bersama ini kami menyerahkan barang sesuai dengan Purchase Order No :
                {{ $sj_header->no_po }}
                <br><br>
                Dengan perincian sebagai berikut:
            </td>
        </tr>
    </table>
    <table class="details">
        <thead>
            <tr>
                <th>No</th>
                <th>Jenis Rokok</th>
                <th>Pita Cukai</th>
                <th>Qty Pack</th>
                <th>Keterangan</th>
                <th>No. Batch</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sj_details as $index => $detail)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td style="text-align: left;">{{ $detail->spek }}</td>
                <td>{{ number_format($detail->pc, 0, ',', '.') }}</td>
                <td>{{ number_format($detail->qty_total, 0, ',', '.') }}</td>
                <td style="text-align: left;">{{ $detail->ket }}</td>
                <td>{{ $detail->no_batch ?? '-' }}</td>
            </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="3">Total</td>
                <td>{{ number_format($sj_details->sum('qty_total'), 0, ',', '.') }}</td>
                <td style="text-align: left;">{{ number_format($sj_details->sum('qty_karton'), 0, ',', '.') }} Karton
                </td>
                <td>-</td>
            </tr>
        </tbody>
    </table>
    <br>
    <table class="no-border">
        <tr>
            <td class="no-border">
                No. Pol Kendaraan : {{ $sj_header->no_pol }}
            </td>
            <td class="no-border" style="width: 15%">

            </td>
            <td class="no-border">
                No. Segel Kendaraan : {{ $sj_header->no_segel }}
            </td>
        </tr>
    </table>

    <table class="ttd-section">
        <tr>
            <td>Penerima</td>
            <td>Pengantar</td>
            <td>Hormat Kami</td>
        </tr>
        <tr>
            <td style="height: 100px">(<span style="display: inline-block; margin-left: 120px;"></span>)</td>
            <td style="height: 100px">( {{ $sj_header->driver }} )</td>
            <td style="height: 100px">( Lisna )</td>
        </tr>
    </table>
</body>

</html>