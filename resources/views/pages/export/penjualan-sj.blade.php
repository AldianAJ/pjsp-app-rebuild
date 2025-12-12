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
            font-family: 'Gill Sans', 'Gill Sans MT', Calibri, 'Trebuchet MS', sans-serif;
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
            padding: 3px;
        }

        .header-table {
            width: 100%;
            border: none !important;
            font-size: 10px;
        }

        .header-table td {
            border: none;
        }

        .no-border {
            border: none !important;
            font-size: 11px;
            margin-top: -0.5rem;
        }

        .second-header {
            border: none !important;
            font-size: 11px;
            margin-top: -1rem;
        }

        .header-left {
            width: 50%;
        }

        .header-center {
            width: 10%;
        }

        .header-right {
            width: 40%;
        }

        .details {
            text-align: center;
            font-size: 11px;
        }

        .ttd-section {
            text-align: center;
            border: none !important;
            font-size: 11px;
        }

        .ttd-section td {
            border: none;
        }

        h3 {
            text-align: center;
            margin-top: -2rem;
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
                <span style="font-size: 11px;">PT. Putera Jaya Sakti Perkasa</span><br>
                <div style="margin-bottom: 3px"></div>
                Jl. Bojonegoro-Surabaya No. 567 <br>
                <div style="margin-bottom: 3px"></div>
                Pasinan, Baureno <br>
                <div style="margin-bottom: 3px"></div>
                Kabupaten Bojonegoro<br>
                <div style="margin-bottom: 3px"></div>
                Jawa Timur <br><br><br>
            </td>
            <td class="header-center">

            </td>
            <td class="header-right">
                Bojonegoro,
                {{ $sj_header ? \Carbon\Carbon::parse($sj_header->tgl)->locale('id')->translatedFormat('d F Y') : '' }}
                <br><br>
                Kepada : {{ $sj_header->nama }} <br>
                <div style="margin-bottom: 3px"></div>
                Alamat : {{ $sj_header->alamat_line1 }} <br>
                <div style="margin-bottom: 3px"></div>
                <span style="display: inline-block; margin-left: 50px"></span>{{ $sj_header->alamat_line2 }} <br>
                <div style="margin-bottom: 3px"></div>
                <span style="display: inline-block; margin-left: 50px"></span>{{ $sj_header->alamat_line3 }} <br>
                <div style="margin-bottom: 3px"></div>
                <span style="display: inline-block; margin-left: 50px"></span>{{ $sj_header->alamat_line4 }}
            </td>
        </tr>
    </table>
    <table class="second-header">
        <tr>
            <td class="second-header">
                No. Surat Jalan : <br>
                <div style="margin-bottom: 3px"></div>
                {{ $sj_header->no_sj }} <br>
                <div style="margin-bottom: 15px"></div>
                Bersama ini kami menyerahkan barang sesuai dengan Purchase Order No : {{ $sj_header->no_po }}<br>
                Dengan perincian sebagai berikut:
            </td>
        </tr>
    </table>
    <table class="details">
        <thead>
            <tr>
                <th>NO</th>
                <th>JENIS ROKOK</th>
                <th>PITA CUKAI</th>
                <th>QTY PACK</th>
                <th>KETERANGAN</th>
                <th>NO. BATCH</th>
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
            <td class="no-border" style="width: 5%">

            </td>
            <td class="no-border">
                No. Segel : {{ $sj_header->no_segel }}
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
            <td style="display: flex; align-items: flex-end;">
                <img src="{{ public_path('assets/images/ttd-pak-totok.png') }}" alt="Logo"
                    style="height: 40px; width: 50px; margin-bottom: -10px;" />
                <p>( Bp. Totok / Bp. Putut )</p>
            </td>
        </tr>
    </table>
</body>

</html>
