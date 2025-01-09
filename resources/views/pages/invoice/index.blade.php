@extends('layouts.app')

@section('title')
History Invoice
@endsection

@push('after-app-style')
<!-- Sweet Alert-->
<link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
<style>
    .text-right {
        text-align: right;
    }

    .text-center {
        text-align: center;
    }

    .form-control {
        border-radius: 10px;
        border: 3px solid #ddd;
        font-weight: 600;
        font-size: 14px;
    }

    .form-control:focus {
        border-color: #f1b44c;
        box-shadow: rgba(253, 174, 75, 0.5);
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
<!-- Responsive examples -->
<script src="{{ asset('assets/libs/datatables.net-responsive/js/dataTables.responsive.min.js') }}"></script>
<script src="{{ asset('assets/libs/datatables.net-responsive-bs4/js/responsive.bootstrap4.min.js') }}"></script>
<script src="{{ asset('assets/js/pages/datatables.init.js') }}"></script>
<script src="{{ asset('assets/libs/sweetalert2/sweetalert2.min.js') }}"></script>
<script>
    let mainTable;

        function initializeDataTable(filters = {}) {
            mainTable = $('#datatable').DataTable({
                ajax: {
                    url: "{{ route('penjualan.indexHistoryINV') }}",
                    data: filters,
                },
                ordering: false,
                columns: [{
                        data: 'no_inv'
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

                const filters = {
                    date_start: dateStart,
                    date_end: dateEnd,
                };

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
                        let api = this.api();
                        const calculateTotal = (columnIndex) => {
                            return api.column(columnIndex).data()
                                .map(value => Number(value))
                                .filter(num => !isNaN(num))
                                .reduce((total, num) => total + num, 0);
                        };

                        const totalQty = calculateTotal(3);
                        const totalFaktur = calculateTotal(7);

                        const formatNumber = (number, isCurrency = false) => {
                            if (isCurrency) {
                                return new Intl.NumberFormat('id-ID', {
                                    style: 'currency',
                                    currency: 'IDR',
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 0
                                }).format(number);
                            } else {
                                return new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(number);
                            }
                        };

                        $(api.column(3).footer()).html(formatNumber(totalQty));
                        $(api.column(7).footer()).html(formatNumber(totalFaktur, true));
                    }
                });

                $('#detailModal').modal('show');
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
                            success: function(response) {
                                Swal.fire('Berhasil', response.message, 'success').then(
                                    (
                                        result) => {
                                        if (result.isConfirmed) {
                                            location.reload();
                                        }
                                    });
                            },
                            error: function() {
                                Swal.fire('Gagal',
                                    'Terjadi kesalahan, coba lagi nanti.', 'error');
                            }
                        });
                    }
                });
            });
        });
</script>
@endpush

@section('content')
<!-- start page title -->
<div class="row">
    <div class="col-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0 font-size-18">History Invoice</h4>
        </div>
    </div>
</div>
<!-- end page title -->

<div class="mb-3 d-flex flex-wrap align-items-center">
    <div class="col-12 col-sm-5 col-md-2 mb-2 mb-sm-0">
        <input type="date" id="date-start" class="form-control" value="{{ now()->startOfMonth()->format('Y-m-d') }}">
    </div>
    <span class="mx-2 fw-bolder">s/d</span>
    <div class="col-12 col-sm-5 col-md-2 mb-2 mb-sm-0 me-2">
        <input type="date" id="date-end" class="form-control" value="{{ now()->format('Y-m-d') }}">
    </div>
    <div class="col-12 col-sm-auto">
        <button id="filter-btn" class="btn btn-primary waves-effect waves-light btn-custom">
            <i class="bx bx-search align-middle me-1 font-size-18"></i>Tampilkan
        </button>
    </div>
</div>

<div class="row" id="rowShow" style="display:none;">
    <div class="col-sm-12">
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle table-nowrap table-bordered" id="datatable">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center">No. Dokumen</th>
                                <th class="text-center">Tanggal Invoice</th>
                                <th class="text-center">Tanggal Jatuh Tempo</th>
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
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-center">Total :</th>
                                <th></th>
                                <th colspan="3"></th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection