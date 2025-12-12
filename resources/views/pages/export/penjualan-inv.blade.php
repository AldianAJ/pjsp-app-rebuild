<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    <style>
        @font-face {
            font-family: "source_sans_proregular";
            src: local("Source Sans Pro"), url("fonts/sourcesans/sourcesanspro-regular-webfont.ttf") format("truetype");
            font-weight: normal;
            font-style: normal;
        }

        body {
            font-family: "source_sans_proregular", Calibri, Candara, Segoe, Segoe UI, Optima, Arial, sans-serif;
            margin-top: -30px;
            font-size: 11px;
        }

        .table-custom {
            width: 100%;
            margin-bottom: 10px;
        }

        th,
        td {
            text-align: left;
        }

        th {
            text-align: center;
        }

        .title {
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            text-decoration: underline;
            margin-top: 20px;
        }


        .align-right {
            text-align: right;
        }

        .align-center {
            text-align: center;
        }
    </style>
</head>

<body>
    <table class="table-custom" cellpadding="1" cellspacing="0">
        <tr>
            <td>
                <table class="table-custom" style="width:100%; padding: 0;">
                    <tr>
                        <td rowspan="3" style="width:10%; padding: 0;">
                            <img src="{{ public_path('assets/images/pjsp-logo.png') }}" alt="Logo"
                                style="width: 55px; height: 50px;" />
                        </td>
                        <td style="width:35%;  font-size: 12px;"></td>
                    </tr>
                    <tr>
                        <td style="font-size: 12px;"><strong>PT. PUTERA JAYA SAKTI PERKASA</strong></td>
                    </tr>
                    <tr>
                        <td style="font-size: 12px;"><strong>Jl. Bojonegoro - Surabaya No. 567<br>Baureno,
                                Bojonegoro</strong></td>
                    </tr>
                </table>
                <table style="width:90%; font-size: 11px;">
                    <tr>
                        <td>Kepada Yth:</td>
                    </tr>
                    <tr>
                        <td><b>{{ $inv_header->nama }}</b></td>
                    </tr>
                    <tr>
                        <td>ESA SAMPOERNA CENTER, Lt. 5 <br>{{ $inv_header->alamat_inv }}</td>
                    </tr>
                    <tr>
                        <td height="10px"></td>
                    </tr>
                </table>
            </td>
            <td style="width:10%"></td>
            <td style="width:40%">
                <table style="width:100%; font-size: 12px;">
                    <tr>
                        <td class="align-center" style="font-size: 20px;"><b>FAKTUR</b>
                            <hr style="margin-top: 2px; border-style: solid">
                        </td>
                    </tr>
                    <tr>
                        <td>No. Invoice <span style="display: inline-block; margin-left: 65px;"></span>:
                            {{ $inv_header->no_inv }}
                        </td>
                    </tr>
                </table>
                <table style="width:100%; font-size: 12px;">
                    <tr>
                        <td>Tanggal <span style="display: inline-block; margin-left: 80px;"></span>:
                            {{ \Carbon\Carbon::parse($inv_header->tgl_inv)->locale('id')->isoFormat('DD MMMM YYYY') }}
                        </td>
                    </tr>
                    <tr>
                        <td>No. PO <span style="display: inline-block; margin-left: 84px;"></span>:
                            {{ $inv_header->no_po }}
                        </td>
                    </tr>
                    <tr>
                        <td>No. SJ <span style="display: inline-block; margin-left: 87px;"></span>:
                            {{ $inv_header->no_sj }}
                        </td>
                    </tr>
                    <tr>
                        <td><b>Tgl Jatuh Tempo <span style="display: inline-block; margin-left: 27px;"></span>:
                                {{ \Carbon\Carbon::parse($inv_header->tgl_jt)->locale('id')->isoFormat('DD MMMM YYYY') }}</b>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="table-custom" border="1" cellpadding="1" cellspacing="0">
        <tr>
            <th width="5%">NO</th>
            <th width="25%">Jenis Rokok</th>
            <th width="10%">Qty</th>
            <th width="15%">Satuan</th>
            <th width="15%">Harga</th>
            <th width="10%">Disc %</th>
            <th width="19%">Jumlah</th>
        </tr>

        @php
            $total = 0;
            $no = 1;
        @endphp

        @foreach ($inv_details as $detail)
                <tr>
                    <td class="align-center">{{ $no++ }}</td>
                    <td>{{ $detail->spek }}</td>
                    <td class="align-right">{{ $detail->qty }}</td>
                    <td class="align-center">{{ $detail->satuan }}</td>
                    <td class="align-right">{{ number_format($detail->harga, 0, ',', '.') }}</td>
                    <td class="align-right">{{ $detail->disc_inv }}</td>
                    <td class="align-right">{{ number_format($detail->total, 0, ',', '.') }}</td>
                </tr>
                @php
                    $total += $detail->total;
                @endphp
        @endforeach
    </table>

    <table class="table-custom">
        <tr>
            <td style="width:50%">
                <table class="table-custom">
                    <tr>
                        <td>Terbilang: {{ $terbilang }}</td>
                    </tr>
                </table>
                <table class="table-custom" style="width:80%; text-align: center;" border="1" cellpadding="1"
                    cellspacing="0" align="center">
                    <tr>
                        <td><b style="display: block; text-align: center;">No. Rek : IBK ac. 030000-14800-1001 <br>
                                An. PT. Putera Jaya Sakti Perkasa</b>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width:5%"></td>
            <td style="width:45%">
                <table class="table-custom" border="1" cellpadding="1" cellspacing="0">
                    <tr>
                        <td style="border-right: none;">Total Faktur <span
                                style="display: inline-block; margin-left: 45px;"></span>:</td>
                        <td style="text-align: right; border-left: none;">{{ number_format($total, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td style="border-right: none;">Uang Muka <span
                                style="display: inline-block; margin-left: 47px;"></span>:</td>
                        <td style="text-align: right; border-left: none;"> </td>
                    </tr>
                </table>

                <table class="table-custom" border="1" cellpadding="1" cellspacing="0">
                    <tr>
                        <td style="border-right: none;">Biaya Ongkos Kirim <span
                                style="display: inline-block; margin-left: 8px;"></span>:</td>
                        <td style="text-align: right; border-left: none;"> </td>
                    </tr>
                    <tr>
                        <td style="border-right: none;">Sisa Pembayaran <span
                                style="display: inline-block; margin-left: 19px;"></span>:</td>
                        <td style="text-align: right; border-left: none;">
                            <b>{{ number_format($total, 0, ',', '.') }}</b>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table style="width:100%" cellpadding="1" cellspacing="0">
        <tr>
            <th>Administrasi</th>
            <th>Mengetahui</th>
            <th>Pengirim</th>
            <th>Penerima</th>
        </tr>
        <tr align="center">
            <td width="15%" height="100px"><span style="display: inline-block; margin-left: 10px;"></span>( <span
                    style="display: inline-block; margin-left: 10px;"></span><b>N A D Y
                    A</b><span style="display: inline-block; margin-left: 10px;"></span> )</td>
            <td width="15%" height="10px"><span style="display: inline-block; margin-left: 18px;">( <span
                        style="display: inline-block; margin-left: 10px;"></span><b>N I T
                        A</b><span style="display: inline-block; margin-left: 10px;"></span> )</td>
            <td width="14%" height="10px"><span style="display: inline-block; margin-left: 10px;">(<span
                        style="display: inline-block; margin-left: 10px;"></span><b>D H A N U</b><span
                        style="display: inline-block; margin-left: 10px;"></span>)</td>
            <td width="15%" height="10px"><span style="display: inline-block; margin-left: 7px;">( <span
                        style="display: inline-block; margin-left: 80px;"></span>)</td>
            <td width="40%"></td>
        </tr>
    </table>
</body>

</html>