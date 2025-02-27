@extends('layouts.app')

@section('title')
Permintaan
@endsection

@push('after-app-style')
<!-- Sweet Alert-->
<link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container .select2-selection--single {
        padding: 0.30rem 0.45rem;
        height: 38.2px;
        border-radius: 10px;
        border: 3px solid #ddd;
        font-weight: 600;
        font-size: 14px;
    }

    .select2-container .select2-selection--single:focus,
    .select2-container--open .select2-selection--single {
        border-color: #fbbf24;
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
        border: 3px solid #ddd;
        cursor: pointer;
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
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    let mainTable;

        function initializeDataTable(filters = {}) {
            mainTable = $('#datatable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('permintaan-skm.indexHistory') }}",
                    data: filters
                },
                ordering: false,
                columns: [{
                        data: "no_reqskm",
                        className: 'text-center'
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
                        data: "action"
                    }
                ],
            });
        }

        $(document).ready(function() {
            $('#filter-btn').click(function() {
                const filters = {
                    date_start: $('#date-start').val(),
                    date_end: $('#date-end').val(),
                    gudang_asal: $('#filterGudangAsal').val(),
                    gudang_tujuan: $('#filterGudangTujuan').val(),
                };

                if ($.fn.DataTable.isDataTable('#datatable')) {
                    $('#datatable').DataTable().destroy();
                }
                initializeDataTable(filters);
                $('#rowShow').show();
            });

            $('#datatable').on('click', '.btn-detail', function() {
                let selectedData = mainTable.row($(this).closest('tr')).data();
                $("#id-req").text(selectedData.no_reqskm);

                if ($.fn.DataTable.isDataTable('#detail-datatable')) {
                    $('#detail-datatable').DataTable().destroy();
                }
                $('#detail-datatable').DataTable({
                    ajax: {
                        type: "GET",
                        url: "{{ route('permintaan-skm.detailHistory') }}",
                        data: {
                            no_reqskm: selectedData.no_reqskm
                        }
                    },
                    ordering: false,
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
                            data: 'spek'
                        },
                        {
                            data: 'qty_beli',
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
                            data: 'satuan_beli',
                            className: 'text-center'
                            // render: function(data, type, row) {
                            //     return row.tr_trmsup_detail[0].barang.satuan_beli;
                            // }
                        },
                    ],
                });

                $('#detailModal').modal('show');
            });

            $('#filterGudangAsal, #filterGudangTujuan').select2({
            width: 'resolve'
        });
        });
</script>
@endpush

@section('content')
<!-- start page title -->
<div class="row">
    <div class="col-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0 font-size-18">Permintaan</h4>
        </div>
    </div>
</div>
<!-- end page title -->

<div class="mb-3 d-flex align-items-center">
    <div class="col-md-2">
        <input type="date" id="date-start" class="form-control" value="{{ now()->startOfMonth()->format('Y-m-d') }}">
    </div>
    <span class="mx-2 fw-bolder">s/d</span>
    <div class="col-md-2">
        <input type="date" id="date-end" class="form-control" value="{{ now()->format('Y-m-d') }}">
    </div>
</div>

<div class="row">
    <div class="col-md-3 mb-3">
        <select id="filterGudangAsal" class="form-control" style="width: 100%">
            <option value="">-- Pilih Gudang Asal --</option>
            @foreach ($asals as $asal)
            <option value="{{ $asal->gdg_asal }}">{{ $asal->nama }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3 mb-3">
        <select id="filterGudangTujuan" class="form-control" style="width: 100%">
            <option value="">-- Pilih Gudang Tujuan --</option>
            @foreach ($tujuans as $tujuan)
            <option value="{{ $tujuan->gdg_tujuan }}">{{ $tujuan->nama }}</option>
            @endforeach
        </select>
    </div>
</div>

<div>
    <button id="filter-btn" class="btn btn-primary waves-effect waves-light btn-custom mb-3">
        <i class="bx bx-search align-middle me-2 font-size-18"></i>Tampilkan
    </button>
</div>

<div class="row" id="rowShow" style="display:none;">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle table-nowrap table-bordered" id="datatable">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center">No. Dokumen</th>
                                <th class="text-center">Tanggal Permintaan</th>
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

<div class="modal modal-lg fade" id="detailModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title fw-bolder" id="exampleModalLabel">Detail Barang - <span id="id-req"></span>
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