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
            font-weight: bolder;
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
    <h3>Sales Order</h3>

    <table class="header-table">
        <tr>
            <td class="header-left">
                CUSTOMER <span style="margin-left: 42px;">: {{ $so_header->nama }}<br>
                    <div style="margin-bottom: 3px"></div>
                    TANGGAL <span style="margin-left: 49px;">:
                        {{ \Carbon\Carbon::parse($so_header->tgl)->locale('id')->isoFormat('D MMMM YYYY') }}
                        <br>
                        <div style="margin-bottom: 3px"></div>
                        NO. SO <span style="margin-left: 64px;">: {{ $so_header->no_so }}<br>
                            <div style="margin-bottom: 3px"></div>
                            PRODUCER <span style="margin-left: 41px;">: PUTERA JAYA SAKTI PERKASA<br>
                                <div style="margin-bottom: 3px"></div>
                                WEEK <span style="margin-left: 68px;">: {{ $so_header->week }}<br>
            </td>
        </tr>
    </table>
    <br>

    <table class="details">
        <thead>
            <tr>
                <th>NO. PO</th>
                <th>NAMA BARANG</th>
                <th>DETAIL BARANG</th>
                <th>PITA CUKAI</th>
                <th>QTY (KARTON)</th>
                <th>QTY (PACK)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($so_details as $index => $detail)
                <tr>
                    <td style="text-align: center;">{{ $detail->no_po }}</td>
                    <td>{{ $detail->nm_brg }}</td>
                    <td>{{ $detail->spek }}</td>
                    <td style="text-align: center;">{{ $detail->thn_pc }}</td>
                    <td style="text-align: right;">{{ number_format($detail->qty_karton, 0, ',', '.') }}</td>
                    <td style="text-align: right;">{{ number_format($detail->qty_pack, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <br>

    <table class="ttd-section">
        <tr>
            <td>Menyetujui</td>
            <td>Mengetahui</td>
        </tr>
        <tr>
            <td style="height: 150px">(<span style="display: inline-block; margin-left: 10px;"></span> SUNG KHIUN N.
                <span style="display: inline-block; margin-left: 10px;"></span>)
            </td>
            <td style="height: 150px">(<span style="display: inline-block; margin-left: 10px;"></span> ALBERTUS OKKI S.
                <span style="display: inline-block; margin-left: 10px;"></span>)
            </td>
        </tr>
    </table>
</body>

</html>
