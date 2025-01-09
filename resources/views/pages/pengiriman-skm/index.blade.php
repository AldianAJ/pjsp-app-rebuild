@extends('layouts.app')

@section('title')
Pengiriman ke Mesin
@endsection

@push('after-app-style')
<!-- Sweet Alert-->
<link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
<link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.10.0/css/bootstrap-datepicker.min.css">
<style>
    .text-right {
        text-align: right;
    }

    .text-center {
        text-align: center;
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
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.10.0/js/bootstrap-datepicker.min.js">
</script>
<script>
    let mainTable;

        function initializeDataTable(filters = {}) {
            mainTable = $('#datatable').DataTable({
                ajax: {
                    url: "{{ route('pengiriman-skm.indexKRMMSN') }}",
                    data: filters,
                },
                ordering: false,
                columns: [{
                        data: "mutasi_id",
                    },
                    {
                        data: "tgl",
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
                        data: "action",
                        className: 'text-center'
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
                $("#id-krm-msn").text(selectedData.mutasi_id);

                if ($.fn.DataTable.isDataTable('#detail-datatable')) {
                    $('#detail-datatable').DataTable().destroy();
                }
                $('#detail-datatable').DataTable({
                    processing: true,
                    serverSide: true,
                    ajax: {
                        type: "GET",
                        url: "{{ route('pengiriman-skm.detailKRMMSN') }}",
                        data: {
                            mutasi_id: selectedData.mutasi_id
                        },
                    },
                    ordering: false,
                    lengthMenu: [5],
                    columns: [{
                            data: null,
                            render: (data, type, row, meta) => meta.row + 1
                        },
                        {
                            data: 'nm_brg',
                            // render: function(data, type, row) {
                            //     return row.tr_trmsup_detail[0].barang.nm_brg;
                            // }
                        },
                        {
                            data: 'spek',
                        },
                        {
                            data: 'nama',
                            className: 'text-center'
                            // render: function(data, type, row) {
                            //     return row.tr_trmsup_detail[0].barang.nm_brg;
                            // }
                        },
                        {
                            data: 'qty1',
                            render: function(data) {
                                return new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);
                            },
                            className: 'text-right'
                            // render: function(data, type, row) {
                            //     return row.tr_trmsup_detail[0].qty;
                            // }
                        },
                        {
                            data: 'satuan1',
                            className: 'text-center'
                            // render: function(data, type, row) {
                            //     return row.tr_trmsup_detail[0].barang.satuan_beli;
                            // }
                        },
                        {
                            data: 'qty2',
                            render: function(data) {
                                return new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);
                            },
                            className: 'text-right'
                            // render: function(data, type, row) {
                            //     return row.tr_trmsup_detail[0].qty;
                            // }
                        },
                        {
                            data: 'satuan2',
                            className: 'text-center'
                            // render: function(data, type, row) {
                            //     return row.tr_trmsup_detail[0].barang.satuan_beli;
                            // }
                        },
                    ],
                });

                $('#detailModal').modal('show');
            });
        });
</script>
@endpush

@section('content')
<!-- start page title -->
<div class="row">
    <div class="col-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0 font-size-18">Pengiriman ke Mesin</h4>
        </div>
    </div>
</div>
<!-- end page title -->

<div class="mb-3 d-flex align-items-center">
    <div class="col-sm-2">
        <input type="date" id="date-start" class="form-control" value="{{ now()->startOfMonth()->format('Y-m-d') }}">
    </div>
    <span class="mx-2 fw-bolder">s/d</span>
    <div class="col-sm-2">
        <input type="date" id="date-end" class="form-control" value="{{ now()->format('Y-m-d') }}">
    </div>
</div>

<div>
    <button id="filter-btn" class="btn btn-primary waves-effect waves-light fw-bolder mb-3">
        <i class="bx bx-search align-middle me-2 font-size-18"></i>Tampilkan
    </button>
</div>

<div class="row" id="rowShow" style="display:none;">
    <div class="col-sm-8">
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle table-nowrap table-bordered" id="datatable">
                        <thead class="table-light">
                            <tr>
                                <th>No. Dokumen</th>
                                <th class="text-center">Tanggal Pengiriman</th>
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
                <h4 class="modal-title fw-bolder" id="exampleModalLabel">Detail Barang - <span id="id-krm-msn"></span>
                </h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table align-middle table-nowrap table-bordered" id="detail-datatable">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Nama Barang</th>
                                <th>Detail Barang</th>
                                <th class="text-center">Mesin</th>
                                <th class="text-center">Qty Besar</th>
                                <th class="text-center">Satuan Besar</th>
                                <th class="text-center">Qty Kecil</th>
                                <th class="text-center">Satuan Kecil</th>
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
