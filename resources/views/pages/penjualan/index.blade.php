@extends('layouts.app')

@section('title')
    Surat Jalan
@endsection

@push('after-app-style')
    <!-- Sweet Alert-->
    <link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container .select2-selection--single {
            padding: 0.30rem 0.45rem;
            height: 38.2px;
        }

        .form-control {
            border-radius: 8px;
            border: 1px solid #ddd;
        }

        .form-control:focus {
            border-color: red;
            box-shadow: 0 0 5px rgba(153, 0, 0, 0.705);
        }
    </style>
@endpush

@push('after-app-script')
    <script src="{{ asset('assets/libs/datatables.net/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net-responsive-bs4/js/responsive.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/js/pages/datatables.init.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        let mainTable;

        function initializeDataTable(filters = {}) {
            mainTable = $('#datatable').DataTable({
                ajax: {
                    url: "{{ route('penjualan.indexHistory') }}",
                    data: filters
                },
                ordering: false,
                columns: [{
                        data: "no_sj"
                    },
                    {
                        data: "no_pol"
                    },
                    {
                        data: "driver"
                    },
                    {
                        data: "action"
                    }
                ],
            });
        }

        $(document).ready(function() {
            function toggleFilters() {
                const customerSelected = $('#customer-filter').val() !== '';
                $('#filter-btn, #date-start, #date-end, #po-filter, #sj-filter').prop('disabled', !
                customerSelected);
            }

            toggleFilters();

            $('#customer-filter').change(function() {
                toggleFilters();
            });

            $('#filter-btn').click(function() {
                const customer = $('#customer-filter').val();
                const dateStart = $('#date-start').val();
                const dateEnd = $('#date-end').val();
                const po = $('#po-filter').val();
                const sj = $('#sj-filter').val();

                const filters = {
                    customer: customer,
                    date_start: dateStart,
                    date_end: dateEnd,
                    no_po: po,
                    no_sj: sj
                };

                if ($.fn.DataTable.isDataTable('#datatable')) {
                    $('#datatable').DataTable().destroy();
                }

                initializeDataTable(filters);
                $('#rowShow').show();
            });

            $('#datatable').on('click', '.btn-detail', function() {
                let selectedData = mainTable.row($(this).closest('tr')).data();
                $("#id-terima").text(selectedData.no_sj);
                $("#id-cust").text(selectedData.nama);
                $("#id-po").text(selectedData.no_po);
                $("#id-segel").text(selectedData.no_segel);
                $("#id-pol").text(selectedData.no_pol);
                $("#id-driver").text(selectedData.driver);

                if ($.fn.DataTable.isDataTable('#detail-datatable')) {
                    $('#detail-datatable').DataTable().destroy();
                }
                $('#detail-datatable').DataTable({
                    processing: true,
                    serverSide: true,
                    ajax: {
                        type: "GET",
                        url: "{{ route('penjualan.detailHistory') }}",
                        data: {
                            no_sj: selectedData.no_sj
                        }
                    },
                    lengthMenu: [5],
                    columns: [{
                            data: null,
                            render: (data, type, row, meta) => meta.row + 1
                        },
                        {
                            data: 'spek'
                        },
                        {
                            data: 'pc',
                            render: function(data) {
                                return new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0
                                }).format(data);
                            }
                        },
                        {
                            data: 'qty_karton',
                            render: function(data) {
                                return new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0
                                }).format(data);
                            }
                        },
                        {
                            data: 'qty_total',
                            render: function(data) {
                                return new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0
                                }).format(data);
                            }
                        },
                        {
                            data: 'no_batch'
                        }
                    ],
                    footerCallback: function(row, data, start, end, display) {
                        let api = this.api();
                        const calculateTotal = (columnIndex) => {
                            return api.column(columnIndex).data()
                                .map(value => Number(value))
                                .filter(num => !isNaN(num))
                                .reduce((total, num) => total + num, 0);
                        };

                        const totalKarton = calculateTotal(3);
                        const totalPack = calculateTotal(4);

                        $(api.column(3).footer()).html(totalKarton);
                        $(api.column(4).footer()).html(totalPack);
                    }
                });
            });

            $('#customer-filter, #po-filter, #sj-filter').select2({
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
                <h4 class="mb-sm-0 font-size-18">Surat Jalan</h4>
            </div>
        </div>
    </div>
    <!-- end page title -->
    <div class="d-flex align-items-center mb-3">
        <div class="me-2">
            <select id="customer-filter" class="form-select">
                <option value="">-- Pilih Customer --</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->cust_id }}">{{ $customer->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <button id="filter-btn" class="btn btn-primary waves-effect waves-light fw-bolder" disabled>
                <i class="bx bx-search align-middle me-2 font-size-18"></i>Tampilkan
            </button>
        </div>
    </div>

    <div class="mb-3 d-flex align-items-center">
        <div class="col-sm-2">
            <input type="date" id="date-start" class="form-control" value="{{ now()->startOfMonth()->format('Y-m-d') }}"
                disabled>
        </div>
        <span class="mx-2 fw-bolder">s/d</span>
        <div class="col-sm-2">
            <input type="date" id="date-end" class="form-control" value="{{ now()->format('Y-m-d') }}" disabled>
        </div>
    </div>

    <div class="mb-3 d-flex">
        <div class="col-sm-2">
            <select id="po-filter" class="form-select" style="width: 100%" disabled>
                <option value="">-- Pilih No. PO --</option>
                @foreach ($po_list as $po)
                    <option value="{{ $po->no_po }}">{{ $po->no_po }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-sm-3 mx-2">
            <select id="sj-filter" class="form-select" style="width: 100%" disabled>
                <option value="">-- Pilih No. SJ --</option>
                @foreach ($sj_list as $sj)
                    <option value="{{ $sj->no_sj }}">{{ $sj->no_sj }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="row" id="rowShow" style="display:none;">
        <div class="col-md-10">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="datatable" class="table align-middle table-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th>No. SJ</th>
                                    <th>Armada</th>
                                    <th>Driver</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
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
                    <h4 class="modal-title fw-bolder" id="exampleModalLabel">Detail Barang - <span id="id-terima"></span>
                    </h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="font-size-14 mb-1">
                        <strong>Nama Cust :</strong> <span id="id-cust"></span>
                    </div>
                    <div class="font-size-14 mb-1">
                        <strong>No. PO :</strong> <span id="id-po"></span>
                    </div>
                    <div class="font-size-14 mb-1">
                        <strong>No. Segel :</strong> <span id="id-segel"></span>
                    </div>
                    <div class="font-size-14 mb-1">
                        <strong>No. Pol :</strong> <span id="id-pol"></span>
                    </div>
                    <div class="font-size-14 mb-2">
                        <strong>Driver :</strong> <span id="id-driver"></span>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle table-nowrap" id="detail-datatable">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Nama Barang</th>
                                    <th>Pita Cukai</th>
                                    <th>Qty Karton</th>
                                    <th>Qty Pack</th>
                                    <th>No. Batch</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" class="text-center">Total :</th>
                                    <th></th>
                                    <th></th>
                                    <th>-</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
