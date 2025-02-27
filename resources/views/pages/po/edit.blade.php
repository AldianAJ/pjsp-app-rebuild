@extends('layouts.app')

@section('title')
    Edit PO
@endsection

@push('after-app-style')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/datatables.net-colresize-unofficial@latest/jquery.dataTables.colResize.css"
        rel="stylesheet">

    <style>
        .card {
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.4);
        }

        .select2-container .select2-selection--single {
            padding: 0.30rem 0.45rem;
            height: 38.2px;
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

        .text-right {
            text-align: right;
        }

        #datatable-spek tbody tr {
            cursor: pointer;
        }

        #datatable-spek tbody tr:hover {
            background-color: #ffE4A5;
        }

        .btn-custom {
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
        }
    </style>
@endpush

@push('after-app-script')
    <script src="{{ asset('assets/libs/datatables.net/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net-responsive-bs4/js/responsive.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/js/pages/datatables.init.js') }}"></script>
    <script src="{{ asset('assets/libs/sweetalert2/sweetalert2.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/autonumeric/4.10.5/autoNumeric.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/datatables.net-colresize-unofficial@latest/jquery.dataTables.colResize.js">
    </script>

    <script>
        let table;
        let addedRow = null;

        $(document).ready(function() {
            var no_po = "{{ $no_po }}";
            var dataTableInitialized = false;

            const formatTanggal = (date) => {
                const d = new Date(date);
                return isNaN(d) ? 'Invalid date' : d.toLocaleDateString('id-ID');
            };

            const formatTanggalToDB = (date) => {
                const d = new Date(date);
                return isNaN(d) ? 'Invalid date' : d.toISOString().split('T')[0];
            };

            function initializeDataTable() {
                table = $('#datatable-detail').DataTable({
                    ajax: {
                        url: "{{ url('penjualan-po/history/edit') }}/" + no_po,
                        data: {
                            type: 'details'
                        },
                    },
                    ordering: false,
                    columns: [{
                            data: null,
                            render: (data, type, row, meta) => meta.row + 1,
                            className: 'text-center'
                        },
                        {
                            data: "nm_brg",
                        },
                        {
                            data: "spek",
                        },
                        {
                            data: "qty_po",
                            render: function(data) {
                                var formattedData = new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);
                                return `
                        <span class="qty-po" style="width: 5.5rem;">${formattedData}</span>
                        <input type="text" inputmode="numeric" class="form-control text-right qty-po-input d-none" style="width: 8rem;" value="${formattedData}">
                    `;
                            },
                            className: 'text-right'
                        },
                        {
                            data: "satuan_po",
                            className: 'text-center'
                        },
                        {
                            data: "harga_po",
                            render: function(data) {
                                var formattedData = new Intl.NumberFormat('id-ID', {
                                    style: 'currency',
                                    currency: 'IDR',
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);
                                return `
                        <span class="harga-po" style="width: 5.5rem;">${formattedData}</span>
                        <input type="text" inputmode="numeric" class="form-control text-right harga-po-input d-none" style="width: 8rem;" value="${data}">
                    `;
                            },
                            className: 'text-right'
                        },
                        {
                            data: "total",
                            render: function(data) {
                                var formattedData = new Intl.NumberFormat('id-ID', {
                                    style: 'currency',
                                    currency: 'IDR',
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);
                                return `<span class="total" style="width: 5.5rem;">${formattedData}</span>`;
                            },
                            className: 'text-right'
                        },
                        {
                            data: "tgl_krm",
                            render: function(data) {
                                return `
                        <span class="tgl-krm">${formatTanggal(data)}</span>
                        <input type="date" class="form-control tgl-krm-input d-none" value="${formatTanggalToDB(data)}">
                    `;
                            },
                            className: 'text-center'
                        },
                        {
                            data: null,
                            render: function(data, type, row) {
                                return `
                        <button class="btn btn-success waves-effect btn-custom waves-light edit-btn me-1"><i class="bx bx-edit align-middle font-size-14"></i> Edit</button>
                        <button class="btn btn-danger waves-effect btn-custom waves-light delete-btn"><i class="bx bx-trash align-middle font-size-14"></i> Hapus</button>
                        <button class="btn btn-danger waves-effect btn-custom waves-light cancel-btn me-1 d-none"><i class="bx bx-x-circle align-middle font-size-14"></i> Batal</button>
                        <button class="btn btn-primary waves-effect btn-custom waves-light save-btn d-none"><i class="bx bx-save align-middle font-size-14"></i> Simpan</button>
                    `;
                            },
                            className: 'text-center'
                        }
                    ],
                    rowCallback: function(row, data) {
                        $(row).attr('data-id', data.id);
                        $(row).attr('data-spek-id', data.spek_id);
                        $(row).data('konversi1', data.konversi1);
                        $(row).find('td').eq(7).html(`
                    <span class="tgl-krm">${formatTanggal(data.tgl_krm)}</span>
                    <input type="date" class="form-control tgl-krm-input d-none" value="${formatTanggalToDB(data.tgl_krm)}">
                `);
                    }
                });

            }

            $('#editDataBarangButton').on('click', function() {
                $('#editDataBarangModal').modal('show');
                if (!dataTableInitialized) {
                    initializeDataTable();
                    dataTableInitialized = true;
                }
            });

            $('#editDataBarangModal').on('click', '.edit-btn', function() {
                var $row = $(this).closest('tr');

                $row.find('.tgl-krm').addClass('d-none');
                $row.find('.tgl-krm-input').removeClass('d-none');

                $row.find('.qty-po').addClass('d-none');
                $row.find('.harga-po').addClass('d-none');
                $row.find('.qty-po-input').removeClass('d-none');
                $row.find('.harga-po-input').removeClass('d-none');

                $(this).addClass('d-none');
                $row.find('.save-btn').removeClass('d-none');
                $row.find('.cancel-btn').removeClass('d-none');
                $row.find('.delete-btn').addClass('d-none');
            });

            $('#editDataBarangModal').on('click', '.save-btn', function() {
                var $row = $(this).closest('tr');
                var qtyPO = parseInt($row.find('.qty-po-input').val()) || 0;
                var hargaPO = parseInt($row.find('.harga-po-input').val()) || 0;
                var total = qtyPO * hargaPO;
                var id = $row.data('id');
                var spek_id = $row.data('spek-id');
                var tglKrm = formatTanggalToDB($row.find('.tgl-krm-input').val());

                Swal.fire({
                    title: 'Apakah data yang anda inputkan sudah benar?',
                    showCancelButton: true,
                    confirmButtonText: 'Sudah',
                    cancelButtonText: 'Cek Lagi',
                    icon: 'question',
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ route('penjualan.updateHistoryPO', ['no_po' => $no_po]) }}",
                            method: 'POST',
                            data: {
                                _token: "{{ csrf_token() }}",
                                no_po: "{{ $no_po }}",
                                last: 'edit',
                                items: [{
                                    id: id,
                                    spek_id: spek_id,
                                    qty_po: qtyPO,
                                    harga_po: hargaPO,
                                    total: total,
                                    tgl_krm: tglKrm
                                }]
                            },
                            success: function(response) {
                                if (response.code === 200) {
                                    $row.find('.qty-po').text(qtyPO).removeClass(
                                        'd-none');
                                    $row.find('.harga-po').text(hargaPO).removeClass(
                                        'd-none');
                                    $row.find('.total').text(total);
                                    $row.find('.tgl-krm').text(formatTanggal(tglKrm))
                                        .removeClass('d-none');
                                    $row.find('.tgl-krm-input').addClass('d-none');
                                    $row.find('.qty-po-input').addClass('d-none');
                                    $row.find('.harga-po-input').addClass('d-none');
                                    $row.find('.save-btn').addClass('d-none');
                                    $row.find('.edit-btn').removeClass('d-none');
                                    $row.find('.cancel-btn').addClass('d-none');
                                    $row.find('.delete-btn').removeClass('d-none');

                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Sukses',
                                        text: response.messageEdit,
                                    }).then(() => {
                                        location.reload();
                                    });
                                } else {
                                    Swal.fire({
                                        icon: 'error',
                                        title: response.message,
                                    }).then(() => {
                                        location.reload();
                                    });
                                }
                            },
                        });
                    }
                });
            });


            $('#editDataBarangModal').on('click', '.cancel-btn', function() {
                var $row = $(this).closest('tr');
                var qtyPO = $row.find('.qty-po').text();
                var hargaPO = $row.find('.harga-po').text();
                var tglKrm = $row.find('.tgl-krm').text();

                $row.find('.qty-po').text(qtyPO).removeClass('d-none');
                $row.find('.harga-po').text(hargaPO).removeClass('d-none');
                $row.find('.tgl-krm').text(tglKrm).removeClass('d-none');
                $row.find('.qty-po-input').addClass('d-none');
                $row.find('.harga-po-input').addClass('d-none');
                $row.find('.tgl-krm-input').addClass('d-none');
                $(this).addClass('d-none');
                $row.find('.save-btn').addClass('d-none');
                $row.find('.edit-btn').removeClass('d-none');
                $row.find('.delete-btn').removeClass('d-none');
            });

            $('#editDataBarangModal').on('input', '.qty-po-input, .harga-po-input', function() {
                var $row = $(this).closest('tr');
                var qtyValue = $row.find('.qty-po-input').val();
                var hargaValue = $row.find('.harga-po-input').val();

                var total = qtyValue * hargaValue;
                var formattedTotal = total.toLocaleString('id-ID', {
                    style: 'decimal',
                    maximumFractionDigits: 0
                });

                $row.find('.total').text(formattedTotal);
            });

            $('#editDataBarangModal').on('click', '.delete-btn', function() {
                var $row = $(this).closest('tr');
                var no_po = "{{ $no_po }}";
                var id = $row.data('id');
                var spek_id = $row.data('spek-id');

                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    text: "Data ini akan dihapus dan tidak dapat dikembalikan.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ route('penjualan.POdestroyDetail', ['no_po' => $no_po]) }}",
                            method: 'GET',
                            data: {
                                _token: "{{ csrf_token() }}",
                                no_po: no_po,
                                id: id,
                                spek_id: spek_id
                            },
                            success: (response) => {
                                const {
                                    code,
                                    message
                                } = response;
                                const icon = code === 200 ? 'success' : 'error';
                                const title = code === 200 ? 'Sukses' : 'Error';
                                Swal.fire({
                                    icon,
                                    title,
                                    text: message
                                }).then(() => {
                                    if (code === 200) {
                                        $('#datatable-detail').DataTable().row(
                                            $row).remove().draw();
                                    }
                                    location.reload();
                                });
                            },
                            error: (xhr) => Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Terjadi kesalahan, silakan coba lagi.',
                            }),

                        });
                    }
                });
            });

        });
    </script>
@endpush

@section('content')
    <!-- Page Title -->
    <div class="row">
        <div class="col-lg-12">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <h4 class="mb-sm-0 font-size-18">Edit PO</h4>
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('penjualan.indexHistoryPO') }}">History PO</a></li>
                        <li class="breadcrumb-item active">Edit PO</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-body">
                    <h3 class="card-title fw-bolder">Data Transaksi</h3>
                    <form id="updateForm" action="{{ route('penjualan.updateHistoryPO', ['no_po' => $no_po]) }}"
                        method="post" enctype="multipart/form-data">
                        @csrf
                        <div class="form-group mt-3">
                            <label for="no_po">No. PO :</label>
                            <input type="text" id="no_po" class="form-control" name="no_po"
                                value="{{ $no_pos }}" readonly>
                        </div>
                        <div class="form-group mt-3">
                            <label for="tgl">Tanggal PO :</label>
                            <input type="date" id="tgl" class="form-control" name="tgl" value="{{ $tgl }}" required
                                readonly>
                        </div>
                        <div class="mt-3">
                            <a href="{{ route('penjualan.indexHistoryPO') }}"
                                class="btn btn-secondary waves-effect waves-light btn-custom">
                                <i class="bx bx-caret-left align-middle me-2 font-size-18"></i>Kembali
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="row">
                <div class="col-md-12 mb-3">
                    <button type="button" class="btn btn-dark waves-effect waves-light btn-custom" id="editDataBarangButton"
                        data-toggle="modal" data-target="#editDataBarangModal">
                        <i class="bx bx-edit align-middle me-2 font-size-18"></i>Edit Data Barang
                    </button>
                </div>
                <div class="col-md-12">
                    <button type="button" class="btn btn-dark waves-effect waves-light btn-custom"
                        id="showTambahDataBarangButton">
                        <i class="bx bx-plus-circle align-middle me-2 font-size-18"></i>Tambah Data Barang
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal modal-xl fade" id="editDataBarangModal" tabindex="-1" role="dialog"
        aria-labelledby="editDataBarangModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title fw-bolder" id="editDataBarangModalLabel">Data Barang</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table align-middle table-nowrap table-bordered" id="datatable-detail">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center">No</th>
                                    <th class="text-center">Nama Barang</th>
                                    <th class="text-center">Detail Barang</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-center">Satuan</th>
                                    <th class="text-center">Harga / Unit</th>
                                    <th class="text-center">Total Harga</th>
                                    <th class="text-center">Tgl Kirim</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer justify-content-start">
                    <button type="button" class="btn btn-secondary btn-selesai btn-custom"
                        data-bs-dismiss="modal">Selesai</button>
                </div>
            </div>
        </div>
    </div>


    <div class="modal fade" id="dataSpek" tabindex="-1" role="dialog" aria-labelledby="dataSpekLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title fw-bolder" id="dataSpekLabel">Data Barang</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="table-responsive">
                                <table class="table align-middle table-nowrap table-bordered" id="datatable-spek">
                                    <thead class="table-light">
                                        <tr>
                                            <th>No</th>
                                            <th>Nama Barang</th>
                                            <th>Detail Barang</th>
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

    <div class="modal fade" id="qtyModal" tabindex="-1" role="dialog" aria-labelledby="qtyModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title fw-bolder" id="qtyModalLabel">Input Qty</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="modal-spek-id">
                    <div class="mb-3 d-flex">
                        <div class="me-2 w-50">
                            <label for="modal-spek" class="form-label">Nama Barang :</label>
                            <input type="text" class="form-control" id="modal-spek" readonly>
                        </div>
                        <div class="w-50">
                            <label for="tgl">Tanggal Kirim :</label>
                            <input type="date" class="form-control" name="tgl_krm" id="tgl_krm"
                                value="{{ old('tgl', \Carbon\Carbon::now()->format('Y-m-d')) }}" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-lg-6 mb-3">
                            <label for="modal-qty-po" class="form-label">Qty :</label>
                            <div class="d-flex align-items-center">
                                <input type="text" inputmode="numeric" class="form-control text-end me-2"
                                    id="modal-qty-po" min="1" value="0" required>
                                <label for="modal-satuan1" class="form-label fw-bolder" id="modal-satuan1"></label>
                            </div>
                        </div>
                        <div class="col-lg-6 mb-3">
                            <label for="modal-harga-per-unit" class="form-label">Harga per unit :</label>
                            <div class="input-group">
                                <span class="input-group-text fw-bolder">Rp</span>
                                <input type="text" inputmode="numeric" class="form-control text-end"
                                    id="modal-harga-per-unit" min="1" value="0" required>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label for="modal-total-harga" class="form-label">Total Harga :</label>
                        <div class="input-group">
                            <span class="input-group-text fw-bolder">Rp</span>
                            <input type="text" inputmode="numeric" class="form-control text-end"
                                id="modal-total-harga" min="1" readonly>
                        </div>
                    </div>
                    <input type="hidden" id="modal-isi-karton">
                    <input type="hidden" id="modal-harga-pack">
                    <div class="mt-3">
                        <button type="button" class="btn btn-primary btn-custom me-2"
                            onclick="addItem()">Tambah</button>
                        <button type="button" class="btn btn-secondary tutup-input-qty-btn btn-custom"
                            data-bs-dismiss="modal">Sebelumnya</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row" id="list-po" style="display: none;">
        <div class="col-lg-12 mt-2">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title fw-bolder mb-4">List PO</h4>
                    <div class="table-responsive">
                        <table class="table align-middle table-nowrap table-bordered" id="selected-items-table">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center">No</th>
                                    <th class="text-center">Nama</th>
                                    <th class="text-center">Tgl Kirim</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-center">Satuan</th>
                                    <th class="text-center">Harga / Unit</th>
                                    <th class="text-center">Total Harga</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody id="selected-items">
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
