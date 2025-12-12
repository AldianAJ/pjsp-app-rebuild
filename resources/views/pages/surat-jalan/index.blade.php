@extends('layouts.app')

@section('title')
    History Surat Jalan
@endsection

@push('after-app-style')
    <link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .card {
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.4);
        }

        .select2-container .select2-selection--single {
            padding: 0.2rem 0.2rem;
            height: 38.2px;
            border-radius: 10px;
            border: 2px solid #ddd;
            font-weight: 600;
        }

        .select2-container .select2-selection--single:focus,
        .select2-container--open .select2-selection--single {
            border-color: #DDB808;
        }

        .select2-container--default .select2-results__option {
            font-weight: 600;
            font-size: 12px;
        }

        .select2-container .select2-selection__rendered {
            text-align: center;
        }

        @media (max-width: 768px) {
            #filter-btn {
                width: 100%;
            }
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
        }

        .form-control:focus {
            border-color: #DDB808;
        }

        .btn-custom {
            border-radius: 10px;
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
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        let mainTable;

        function initializeDataTable(filters = {}) {
            mainTable = $('#datatable').DataTable({
                ajax: {
                    url: "{{ route('penjualan.indexHistorySJ') }}",
                    data: filters
                },
                ordering: false,
                columns: [{
                        data: 'no_sj',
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
                        data: 'no_pol',
                        className: 'text-center'
                    },
                    {
                        data: 'driver',
                        className: 'text-center'
                    },
                    {
                        data: 'action'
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
                    ajax: {
                        type: "GET",
                        url: "{{ route('penjualan.detailHistorySJ') }}",
                        data: {
                            no_sj: selectedData.no_sj
                        }
                    },
                    autoWidth: false,
                    responsive: false,
                    ordering: false,
                    columns: [{
                            data: null,
                            render: (data, type, row, meta) => meta.row + 1,
                            className: 'text-center'
                        },
                        {
                            data: 'nm_brg',
                        },
                        {
                            data: 'spek',
                        },
                        {
                            data: 'pc',
                            render: function(data) {
                                return new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);
                            },
                            className: 'text-right'
                        },
                        {
                            data: 'qty_karton',
                            render: function(data) {
                                return new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);
                            },
                            className: 'text-right'
                        },
                        {
                            data: 'qty_total',
                            render: function(data) {
                                return new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);
                            },
                            className: 'text-right'
                        },
                        {
                            data: 'no_batch',
                            className: 'text-center'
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

                        const totalKarton = calculateTotal(4);
                        const totalPack = calculateTotal(5);

                        const formatNumber = (number) => {
                            return new Intl.NumberFormat('id-ID', {
                                minimumFractionDigits: 0,
                                maximumFractionDigits: 2
                            }).format(number);
                        };

                        $(api.column(4).footer()).html(formatNumber(totalKarton));
                        $(api.column(5).footer()).html(formatNumber(totalPack));
                    }

                });
            });

            $('#customer-filter, #gudang-filter, #po-filter, #sj-filter').select2({
                width: 'resolve'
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

    <div class="row mb-3">
        <div class="col-md-3 mb-3">
            <label for="customer" class="form-label fw-bold">Pilih Customer</label>
            <select id="customer-filter" class="form-select" style="width: 100%">
                <option value="">-- Nama Customer --</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->cust_id }}">{{ $customer->nama }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-sm-6 col-md-4 col-xl-2 mb-3 mb-md-0">
            <label for="date-start" class="form-label fw-bold">Pilih Tanggal Awal</label>
            <input type="date" id="date-start" class="form-control" value="{{ now()->startOfMonth()->format('Y-m-d') }}"
                disabled>
        </div>

        <div class="col-12 col-sm-6 col-md-4 col-xl-2">
            <label for="date-akhir" class="form-label fw-bold">Pilih Tanggal Akhir</label>
            <input type="date" id="date-end" class="form-control" value="{{ now()->format('Y-m-d') }}" disabled>
        </div>
    </div>

    <div class="row">
        <div class="col-md-3 mb-3">
            <label for="po-filter" class="form-label fw-bold">Pilih No. PO (optional)</label>
            <select id="po-filter" class="form-select" style="width: 100%;" disabled>
                <option value="">-- No. PO --</option>
                @foreach ($po_list as $po)
                    <option value="{{ $po->no_po }}">{{ $po->no_po }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label for="sj-filter" class="form-label fw-bold">Pilih No. SJ (optional)</label>
            <select id="sj-filter" class="form-select text-center" style="width: 100%" disabled>
                <option value="">-- No. SJ --</option>
                @foreach ($sj_list as $sj)
                    <option value="{{ $sj->no_sj }}">{{ $sj->no_sj }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3" style="margin-top: 1.7rem;">
            <button id="filter-btn" class="btn btn-primary waves-effect waves-light btn-custom" disabled>
                <i class="bx bx-search align-middle me-1 font-size-16"></i>Tampilkan
            </button>
        </div>
    </div>

    <div class="row" id="rowShow" style="display:none;">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table align-middle table-nowrap table-bordered" id="datatable">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center">No. SJ</th>
                                    <th class="text-center">Tanggal</th>
                                    <th class="text-center">Armada</th>
                                    <th class="text-center">Driver</th>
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
                        <table class="table align-middle table-nowrap table-bordered" id="detail-datatable">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center">No</th>
                                    <th class="text-center">Nama Barang</th>
                                    <th class="text-center">Detail Barang</th>
                                    <th class="text-center">Pita Cukai</th>
                                    <th class="text-center">Qty Karton</th>
                                    <th class="text-center">Qty Pack</th>
                                    <th class="text-center">No. Batch</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <th colspan="4" class="text-center">Total :</th>
                                    <th></th>
                                    <th></th>
                                    <th>-</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div class="mt-3">
                        <button type="button" class="btn btn-secondary btn-custom"
                            data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
