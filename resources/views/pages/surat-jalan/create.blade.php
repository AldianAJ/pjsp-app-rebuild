@extends('layouts.app')

@section('title')
Tambah Surat Jalan
@endsection

@push('after-app-style')
<link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .card {
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.4);
    }

    .select2-container .select2-selection--single {
        padding: 0.25rem 0.25rem;
        height: 40px;
        border-radius: 10px;
        border: 2px solid #ddd;
        font-weight: 600;
        font-size: 14px;
    }

    .select2-container .select2-selection--single:focus,
    .select2-container--open .select2-selection--single {
        border-color: #DDB808;
    }

    .select2-container--default .select2-results__option {
        font-weight: 600;
        font-size: 14px;
    }

    .text-right {
        text-align: right;
    }

    .text-center {
        text-align: center;
    }

    .form-control {
        border-radius: 10px;
        border: 2px solid #ddd;
        font-weight: 600;
        font-size: 14px;
    }

    .form-control:focus {
        border-color: #DDB808;
    }

    .btn-custom {
        border-radius: 10px;
        font-size: 14px;
        font-weight: 600;
    }

    #datatable-barang tbody tr {
        cursor: pointer;
    }

    #datatable-barang tbody tr:hover {
        background-color: #FFE4A5;
    }
</style>
@endpush

@push('after-app-script')
<script src="{{ asset('assets/libs/datatables.net/js/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('assets/libs/datatables.net-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
            let index = 0;
            let selectedItems = [];

            $('#no_po').change(function() {
                var no_po = $(this).val();
                if (no_po) {
                    $.ajax({
                        url: '{{ route('penjualan.createSJ') }}',
                        method: 'GET',
                        data: {
                            no_po: no_po
                        },
                        success: function(data) {
                            // Hapus DataTable lama dan konten tbody
                            var table = $('#datatable-barang').DataTable();
                            table.clear().destroy(); // Clear the old DataTable

                            $('#datatable-barang tbody').empty();

                            // Loop untuk menambahkan data ke tabel
                            $.each(data.data, function(index, spek) {
                                var row =
                                    `<tr data-spek-id="${spek.spek_id}" data-selisih="${spek.selisih}"`;

                                row += spek.selisih == 0 ?
                                    ' class="disabled" style="cursor: not-allowed; color: #b0b0b0;"' :
                                    ` onclick="selectSpek('${spek.spek}', '${spek.satuan1}', ${spek.konversi1}, '${spek.satuan2}', '${spek.spek_id}', ${spek.selisih})"`;

                                row += `>
                        <td>${index + 1}</td>
                        <td>${spek.nm_brg}</td>
                        <td>${spek.spek}</td>
                        <td class="text-end">${spek.qty_po}</td>
                        <td class="text-end">${spek.selisih}</td>
                        <td>${spek.satuan1}</td>
                    </tr>`;

                                $('#datatable-barang tbody').append(row);
                            });

                            // Inisialisasi DataTable kembali
                            $('#datatable-barang').DataTable({
                                "pageLength": 10,
                                "destroy": true,
                                "ordering": false,
                            });

                            // Tampilkan modal setelah data dimuat
                            $('#spekModal').modal('show');
                        }
                    });
                }
            });


            window.selectSpek = (spek, satuan1, konversi1, satuan2, spekId, selisih) => {
                const $selisih = $('#selisih');
                const $spek = $('#spek');
                const $satuan = $('#satuan');

                $spek.val(spek).data('spek-id', spekId);
                $selisih.val(selisih).data({
                    satuan1,
                    konversi1,
                    satuan2,
                    'max-qty': selisih
                });
                $satuan.text(satuan1);

                updateKeterangan(selisih, satuan1, konversi1, satuan2);

                $('#spekModal').modal('hide');
                $('#qtyModal').modal('show');
            };

            // Perbarui keterangan ketika selisih diubah
            $('#selisih').on('input', function() {
                const selisih = $(this).val();
                const satuan1 = $(this).data('satuan1');
                const konversi1 = $(this).data('konversi1');
                const satuan2 = $(this).data('satuan2');
                updateKeterangan(selisih, satuan1, konversi1, satuan2);
            });

            function updateKeterangan(selisih, satuan1, konversi1, satuan2) {
                const keteranganText = `${selisih} ${satuan1} @${konversi1} ${satuan2}`;
                $('#keterangan').val(keteranganText);
            }

            $('#qtyModal .tutup-input-qty-btn').on('click', function() {
                $('#qtyModal').modal('hide');
                $('#spekModal').modal('show');
            });

            window.removeItem = function(button) {
                const row = $(button).closest('tr');
                const spekId = row.data('spek-id');

                selectedItems = selectedItems.filter(item => item.spek_id !== spekId);
                row.remove();

                if ($('#selected-items tbody tr').length === 0) {
                    $('#list-pengiriman').hide();
                }
            };

            function addItem() {
                var spek = $('#spek').val();
                var selisih = parseInt($('#selisih').val());
                var no_batch = $('#no_batch').val();
                var keterangan = $('#keterangan').val();
                var spekId = $('#spek').data('spek-id');
                var satuan1 = $('#selisih').data('satuan1');
                var konversi1 = parseInt($('#selisih').data('konversi1')) || 0;
                var maxQty = parseInt($('#selisih').data('max-qty'));

                if (isNaN(selisih) || selisih === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Pemberitahuan',
                        text: 'Qty tidak boleh kosong atau 0!',
                    });
                } else if (selisih > maxQty) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Pemberitahuan',
                        text: `Qty tidak boleh melebihi : ${maxQty} ${satuan1}`,
                    });
                    $('#selisih').val(maxQty);
                    updateKeterangan(maxQty, satuan1, konversi1, satuan1);
                } else {
                    let totalQty = 0;
                    $('#selected-items tbody tr').each(function() {
                        if ($(this).data('spek-id') === spekId) {
                            totalQty += parseInt($(this).find('td').eq(3).text().split(' ')[0]);
                        }
                    });

                    if ((totalQty + selisih) > maxQty) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Pemberitahuan',
                            text: 'Qty yang diinput melebihi sisa PO, Harap melakukan pengecekan ulang qty',
                        });
                    } else {
                        let qtyPack = selisih * konversi1;

                        $('#selected-items tbody').append(`
                        <tr data-spek-id="${spekId}" data-selisih="${selisih}">
                            <td>${index + 1}</td>
                            <td>${spek}</td>
                            <td>${no_batch}</td>
                            <td>${keterangan}</td>
                            <td class="text-center">
                                <button class="btn btn-danger waves-effect waves-light btn-custom" onclick="removeItem(this)">
                                    <i class="bx bxs-trash align-middle font-size-14"></i>
                                </button>
                            </td>
                        </tr>
                    `);

                        $('#selected-items tbody tr:last-child').data('qty-pack', qtyPack);
                        $('#selisih').val('');
                        $('#no_batch').val('');
                        $('#keterangan').val('');
                        $('#qtyModal').modal('hide');
                        $('#spekModal').modal('show');
                        index++;

                        $('#list-pengiriman').show();
                    }
                }
            }

            $('#qtyModal .addItem').on('click', function() {
                addItem();
            });

            $('#saveButton').click(function(e) {
                e.preventDefault();

                const date = $('#tgl').val();
                const noPO = $('#no_po').val();
                const noSegel = $('#no_segel').val();
                const noPol = $('#no_pol').val();
                const driver = $('#driver').val();

                const warnings = [{
                        condition: !date,
                        message: 'Data tanggal, diisi terlebih dahulu!'
                    },
                    {
                        condition: !noPO,
                        message: 'Data no. po, diisi terlebih dahulu!'
                    },
                    {
                        condition: !noSegel,
                        message: 'Data no. segel kosong, diisi terlebih dahulu!'
                    },
                    {
                        condition: !noPol,
                        message: 'Data armada kosong, diisi terlebih dahulu!'
                    },
                    {
                        condition: !driver,
                        message: 'Data driver / helper kosong, diisi terlebih dahulu!'
                    }
                ];

                for (let warning of warnings) {
                    if (warning.condition) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Pemberitahuan',
                            text: warning.message,
                        });
                        return;
                    }
                }

                Swal.fire({
                    title: 'Apakah data yang anda inputkan pada list sudah benar?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sudah',
                    cancelButtonText: 'Cek Lagi',
                }).then((result) => {
                    if (result.isConfirmed) {
                        let items = [];
                        $('#selected-items tbody tr').each(function() {
                            const row = $(this);
                            const spek_id = row.data('spek-id');
                            const no_batch = row.find('td').eq(2).text();
                            const selisih = parseInt(row.find('td').eq(3).text().split(' ')[
                                0]);
                            const qty_total = row.data('qty-pack');

                            items.push({
                                spek_id: spek_id,
                                no_batch: no_batch,
                                selisih: selisih,
                                qty_total: qty_total,
                                ket: row.find('td').eq(3).text()
                            });
                        });

                        if (items.length === 0) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Pemberitahuan',
                                text: 'Silakan tambahkan setidaknya satu item.',
                            });
                            return;
                        }

                        $('<input>').attr({
                            type: 'hidden',
                            name: 'items',
                            value: JSON.stringify(items),
                        }).appendTo('form');

                        $.ajax({
                            url: "{{ route('penjualan.storeSJ') }}",
                            method: 'POST',
                            data: {
                                tgl: date,
                                no_po: noPO,
                                no_segel: noSegel,
                                no_pol: noPol,
                                driver: driver,
                                items: JSON.stringify(items),
                                _token: '{{ csrf_token() }}',
                            },
                            cache: false,
                            success: response => {
                                Swal.fire({
                                    icon: response.code === 200 ? 'success' :
                                        'error',
                                    title: response.code === 200 ? 'Sukses' :
                                        'Error',
                                    text: response.message,
                                }).then(() => location.reload());
                            },
                            error: () => {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: 'Terjadi kesalahan, silakan coba lagi.',
                                }).then(() => location.reload());
                            }
                        });

                    }
                });
            });

            $('#no_po, #no_pol').select2({
                width: 'resolve'
            });
        });
</script>
@endpush

@section('content')
<div class="row">
    <div class="col-xl-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0 font-size-18">Tambah Surat Jalan</h4>

            <div class="page-title-right">
                <ol class="breadcrumb m-0">
                    <li class="breadcrumb-item"><a href="{{ route('penjualan.indexHistorySJ') }}">History Surat Jalan</a></li>
                    <li class="breadcrumb-item active">Tambah Surat Jalan</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-xl-6">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Data Transaksi</h5>
                <form action="{{ route('penjualan.storeSJ') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group row">
                        <div class="col-md-6 mt-3">
                            <label for="tgl">Tanggal :</label>
                            <input type="date" class="form-control" name="tgl" id="tgl"
                                value="{{ old('tgl', \Carbon\Carbon::now()->format('Y-m-d')) }}" required>
                        </div>
                        <div class="col-md-6 mt-3">
                            <label for="no_po">No. PO :</label>
                            <select name="no_po" id="no_po" style="width: 100%" class="form-control" required>
                                <option value="">-- Pilih No. PO --</option>
                                @foreach ($hms_poo as $hms_po)
                                <option value="{{ $hms_po->no_po }}">{{ $hms_po->no_po }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-group row">
                        <div class="col-md-6 mt-3">
                            <label for="no_segel">No. Segel :</label>
                            <input type="text" class="form-control" id="no_segel" name="no_segel"
                                value="{{ old('no_segel') }}" placeholder="Masukkan Nomor Segel" required>
                        </div>
                        <div class="col-md-6 mt-3">
                            <label for="no_pol">Armada :</label>
                            <select name="no_pol" id="no_pol" style="width: 100%" class="form-control" required>
                                <option value="">-- Pilih Armada --</option>
                                @foreach ($armadas as $armada)
                                <option value="{{ $armada->no_pol }}">{{ $armada->no_pol }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-group row">
                        <div class="col-md-12 mt-3">
                            <label for="driver">Pengantar :</label>
                            <input type="text" class="form-control" id="driver" name="driver"
                                value="{{ old('driver') }}" placeholder="Driver / Helper" required>
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary waves-effect waves-light btn-custom"
                            id="saveButton">
                            <i class="mdi mdi-content-save align-middle me-2 font-size-18"></i>Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal modal-lg fade" id="spekModal" tabindex="-1" role="dialog" aria-labelledby="dataModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title fw-bolder">Pilih Barang</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <div class="table-responsive">
                            <table class="table align-middle table-nowrap table-bordered" id="datatable-barang">
                                <thead class="table-light">
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Barang</th>
                                        <th>Detail Barang</th>
                                        <th>Qty PO</th>
                                        <th>Qty Sisa PO</th>
                                        <th>Satuan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="mt-3">
                    <button type="button" class="btn btn-secondary btn-custom" data-bs-dismiss="modal">Selesai</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal untuk input qty -->
<div class="modal fade" id="qtyModal" tabindex="-1" role="dialog" aria-labelledby="qtyModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title fw-bolder">Input Qty</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="spek" class="form-label">Nama Barang :</label>
                    <input type="text" id="spek" class="form-control" readonly>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="selisih" class="form-label">Qty PO :</label>
                        <div class="d-flex align-items-center">
                            <input type="text" inputmode="numeric" id="selisih" class="form-control text-end me-2"
                                required>
                            <label for="satuan" class="form-label fw-bolder" id="satuan"></label>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="no_batch" class="form-label">No. Batch :</label>
                        <input type="text" id="no_batch" class="form-control" value="0" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="keterangan" class="form-label">Keterangan :</label>
                    <input type="text" translate="no" id="keterangan" class="form-control" readonly>
                </div>
                <button type="button" class="btn btn-primary btn-custom addItem me-2" id="addItem">Tambah</button>
                <button type="button" class="btn btn-secondary tutup-input-qty-btn btn-custom"
                    data-bs-dismiss="modal">Sebelumnya</button>
            </div>
        </div>
    </div>
</div>

<div class="row" id="list-pengiriman" style="display: none;">
    <div class="col-md-8 mt-2">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title fw-bolder mb-4">List Pengiriman</h4>
                <div class="table-responsive">
                    <table class="table align-middle table-nowrap table-bordered" id="selected-items">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center">No</th>
                                <th class="text-center">Nama Barang</th>
                                <th class="text-center">No. Batch</th>
                                <th class="text-center">Ket</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
