@extends('layouts.app')

@section('title')
    History Invoice
@endsection

@push('after-app-style')
    <link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
    <style>
        .card {
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.4);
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
            font-size: 12px;
        }

        .form-control:focus {
            border-color: #DDB808;
        }

        .btn-custom {
            border-radius: 10px;
            font-size: 12px;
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
    <script>
        let mainTable;

        function getFilters() {
            return {
                date_start: $('#date-start').val(),
                date_end: $('#date-end').val(),
            };
        }

        function initializeDataTable(filters = {}) {
            mainTable = $('#datatable').DataTable({
                ajax: {
                    url: "{{ route('penjualan.indexHistoryINV') }}",
                    data: filters,
                },
                ordering: false,
                columns: [{
                        data: 'no_inv',
                        className: 'text-center'
                    },
                    {
                        data: 'tgl_inv',
                        render: function(data) {
                            return new Date(data).toLocaleDateString('id-ID', {
                                day: 'numeric',
                                month: 'long',
                                year: 'numeric'
                            });
                        },
                        className: 'text-center'
                    },
                    {
                        data: 'tgl_jt',
                        render: function(data) {
                            return new Date(data).toLocaleDateString('id-ID', {
                                day: 'numeric',
                                month: 'long',
                                year: 'numeric'
                            });
                        },
                        className: 'text-center'
                    },
                    {
                        data: 'action'
                    }
                ],
            });
        }

        $(document).ready(function() {
            $('#filter-btn').click(function() {
                const dateStart = $('#date-start').val();
                const dateEnd = $('#date-end').val();

                const filters = getFilters();

                if ($.fn.DataTable.isDataTable('#datatable')) {
                    $('#datatable').DataTable().destroy();
                }

                initializeDataTable(filters);
                $('#rowShow').show();
            });


            $('#datatable').on('click', '.btn-detail', function() {
                let selectedData = mainTable.row($(this).closest('tr')).data();
                $("#id-inv").text(selectedData.no_inv);

                if ($.fn.DataTable.isDataTable('#detail-datatable')) {
                    $('#detail-datatable').DataTable().destroy();
                }
                $('#detail-datatable').DataTable({
                    ajax: {
                        url: "{{ route('penjualan.detailHistoryINV') }}",
                        type: "GET",
                        data: {
                            no_inv: selectedData.no_inv
                        }
                    },
                    autoWidth: false,
                    responsive: false,
                    ordering: false,
                    columns: [{
                            data: null,
                            render: (data, type, row, meta) => meta.row + 1
                        },
                        {
                            data: 'nm_brg'
                        },
                        {
                            data: 'spek'
                        },
                        {
                            data: 'qty',
                            render: function(data) {
                                return new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);
                            },
                            className: 'text-right',
                            // render: function(data, type, row) {
                            //     return row.tr_trmsup_detail[0].qty;
                            // }
                        },
                        {
                            data: 'satuan',
                            className: 'text-center',
                            // render: function(data, type, row) {
                            //     return row.tr_trmsup_detail[0].barang.satuan_beli;
                            // }
                        },
                        {
                            data: 'harga',
                            render: function(data) {
                                return 'Rp. ' + new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);
                            },
                            className: 'text-right'
                        },
                        {
                            data: 'disc_inv',
                            className: 'text-right'
                        },
                        {
                            data: 'total',
                            render: function(data) {
                                return 'Rp. ' + new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);
                            },
                            className: 'text-right'
                        },
                    ],
                    footerCallback: function(row, data, start, end, display) {
                        let totalQty = 0;
                        let totalHarga = 0;

                        data.forEach(item => {
                            totalQty += parseFloat(item.qty) || 0;
                            totalHarga += parseFloat(item.total) || 0;
                        });

                        const formatNumber = (number, isCurrency = false) => {
                            return new Intl.NumberFormat('id-ID', {
                                style: isCurrency ? 'currency' : undefined,
                                currency: isCurrency ? 'IDR' : undefined,
                                minimumFractionDigits: 0,
                                maximumFractionDigits: isCurrency ? 0 : 2
                            }).format(number);
                        };

                        $('#total-qty').html(formatNumber(totalQty));
                        $('#total-harga').html(formatNumber(totalHarga, true));
                    }
                });

                $('#detailModal').modal('show');
            });

            $('#export-excel-btn').click(function() {
                const filters = getFilters();
                const exportUrl =
                    `{{ route('penjualan.InvoiceExcel') }}?date_start=${filters.date_start}&date_end=${filters.date_end}`;
                window.location.href = exportUrl;
            });


            $("#datatable").on("click", ".btn-delete", function() {
                let selectedData = '';
                let no_inv = '';
                let indexRow = mainTable.rows().nodes().to$().index($(this).closest('tr'));
                selectedData = mainTable.row(indexRow).data();
                no_inv = selectedData.no_inv;

                Swal.fire({
                    title: 'Apakah anda yakin?',
                    text: "Menghapus Dokumen Transaksi " + selectedData.no_inv,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yakin, Hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: '/penjualan-invoice/history/destroy/' + no_inv,
                            type: 'GET',
                            data: {
                                _token: '{{ csrf_token() }}',
                            },
                            success: response => Swal.fire('Berhasil', response.message,
                                'success').then(result => result.isConfirmed && location
                                .reload()),
                            error: () => Swal.fire('Gagal',
                                'Terjadi kesalahan, coba lagi nanti.', 'error')
                        });
                    }
                });
            });
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <h4 class="mb-sm-0 font-size-18">Data @yield('title')</h4>
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="javascript: void(0);">Tables</a></li>
                        <li class="breadcrumb-item active">Data @yield('title')</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 col-sm-6 col-md-4 col-xl-2 mb-3 mb-md-0">
            <label for="date-start" class="form-label fw-bold">Pilih Tanggal Awal</label>
            <input type="date" id="date-start" class="form-control"
                value="{{ now()->startOfMonth()->format('Y-m-d') }}">
        </div>
        <div class="col-12 col-sm-6 col-md-4 col-xl-2">
            <label for="date-end" class="form-label fw-bold">Pilih Tanggal Akhir</label>
            <input type="date" id="date-end" class="form-control" value="{{ now()->format('Y-m-d') }}">
        </div>
        <div class="col-12 col-sm-auto" style="margin-top: 1.7rem;">
            <button id="filter-btn" class="btn btn-primary waves-effect waves-light btn-custom">
                <i class="bx bx-search align-middle me-1 font-size-16"></i>Tampilkan
            </button>
        </div>
    </div>

    <div class="row mt-3" id="rowShow" style="display:none;">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-body">
                    <button id="export-excel-btn" class="btn btn-success waves-effect waves-light btn-custom mb-3">
                        <i class="bx bx-file align-middle me-1 font-size-16"></i> Export Excel
                    </button>
                    <div class="table-responsive">
                        <table class="table align-middle table-nowrap table-bordered" id="datatable">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center">No. Dokumen</th>
                                    <th class="text-center">Tanggal Invoice</th>
                                    <th class="text-center">Tanggal Jatuh Tempo</th>
                                    <th>Action</th>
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

    <div class="modal modal-xl fade" id="detailModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title fw-bolder" id="exampleModalLabel">Detail Barang Invoice - <span
                            id="id-inv"></span>
                    </h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table align-middle table-nowrap table-bordered" id="detail-datatable">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center">No</th>
                                    <th class="text-center">Nama Barang</th>
                                    <th class="text-center">Detail Barang</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-center">Satuan</th>
                                    <th class="text-center">Harga</th>
                                    <th class="text-center">Disc %</th>
                                    <th class="text-center">Total Harga</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <th colspan="3" class="text-center">Total :</th>
                                    <th id="total-qty"></th>
                                    <th colspan="3"></th>
                                    <th id="total-harga"></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div class="mt-3">
                        <button type="button" class="btn btn-secondary btn-custom" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
