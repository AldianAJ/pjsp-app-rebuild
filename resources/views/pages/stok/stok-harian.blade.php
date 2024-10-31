@extends('layouts.app')

@section('title')
    Laporan Stok
@endsection

@push('after-app-style')
    <link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/css/bootstrap-datepicker.min.css"
        rel="stylesheet" />
    <style>
        .select2-container .select2-selection--single {
            padding: 0.30rem 0.45rem;
            height: 38.2px;
        }

        .sd-divider {
            position: relative;
            font-weight: bold;
            color: #666;
        }

        .form-label {
            font-weight: 600;
            color: #333;
        }

        .form-control {
            border-radius: 8px;
            border: 1px solid #ddd;
        }

        .form-control:focus {
            border-color: red;
            box-shadow: 0 0 5px rgba(153, 0, 0, 0.705);
        }

        .selected-barang {
            margin-left: 10px;
        }

        .text-right {
            text-align: right;
        }

        #gudangInput {
            display: none;
            font-weight: bolder;
            font-size: 14px;
            width: 40%;
        }

        @media (max-width: 575.98px) {
            #gudangInput {
                width: 100%;
            }
        }

        @media (min-width: 576px) and (max-width: 767.98px) {
            #gudangInput {
                width: 50%;
            }
        }

        @media (min-width: 768px) and (max-width: 991.98px) {
            #gudangInput {
                width: 40%;
            }
        }
    </style>
@endpush

@push('after-app-script')
    <script src="{{ asset('assets/libs/datatables.net/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net-responsive-bs4/js/responsive.bootstrap4.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="{{ asset('assets/js/pages/datatables.init.js') }}"></script>

    <script>
        $(document).ready(function() {
            const $gudangSelect = $('#gudangSelect');
            const $gudangInput = $('#gudangInput');
            const $gudangInputHidden = $('#gudangInputHidden');
            const $showDataBarangButton = $('#showDataBarangButton');
            const $filterButton = $('#filterButton');
            const $startDateInput = $('#date-start');
            const $endDateInput = $('#date-end');
            const $stokRow = $('#stokRow');
            const $dataBarangModal = $('#dataBarang');

            $stokRow.hide();

            @if ($MultipleGudang)
                $gudangSelect.show();
                $gudangInput.hide();
            @else
                $gudangSelect.hide();
                $gudangInput.val('{{ $gudangs->first()->nama }}').show();
                $gudangInputHidden.val('{{ $gudangs->first()->gudang_id }}').hide();
            @endif

            function updateButtonState() {
                const hasGudangId = $gudangSelect.val() || $gudangInputHidden.val();
                $showDataBarangButton.prop('disabled', !hasGudangId);
            }

            updateButtonState();

            $gudangSelect.change(updateButtonState);
            $gudangInputHidden.on('input', updateButtonState);

            $showDataBarangButton.on('click', function() {
                let gudangId = $gudangSelect.is(':visible') ? $gudangSelect.val() : $gudangInputHidden
                    .val();
                showBarangModal(gudangId);
            });

            $filterButton.on('click', function() {
                loadStockData();
            });

            function loadStockData() {
                let gudangId = $gudangSelect.is(':visible') ? $gudangSelect.val() : $gudangInputHidden.val();
                let startDate = $startDateInput.val() || null;
                let endDate = $endDateInput.val() || null;

                if ($.fn.dataTable.isDataTable('#datatable')) {
                    $('#datatable').DataTable().clear().destroy();
                }

                $('#datatable').DataTable({
                    ordering: false,
                    ajax: {
                        url: "{{ route('stok') }}",
                        data: {
                            gudang_id: gudangId,
                            start_date: startDate,
                            end_date: endDate
                        }
                    },
                    columns: [{
                            data: "nm_brg"
                        },
                        {
                            data: "spek"
                        },
                        {
                            data: "qty1",
                            render: function(data) {
                                return new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);
                            },
                            className: 'text-right'
                        },
                        {
                            data: "satuan1",
                        },
                        {
                            data: "qty2",
                            render: function(data) {
                                return new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);
                            },
                            className: 'text-right'
                        },
                        {
                            data: "satuan2",
                        },
                        {
                            data: "qty_std",
                            render: function(data) {
                                return new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);
                            },
                            className: 'text-right'
                        },
                        {
                            data: "satuan_std",
                        }
                    ]
                });
                $stokRow.show();
            }
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <h4 class="mb-sm-0 font-size-18">Laporan Stok</h4>
            </div>
        </div>
    </div>

    <div class="mb-3">
        <select id="gudangSelect" class="form-control">
            <option value="">-- Pilih Gudang --</option>
            @foreach ($gudangs as $gudang)
                <option value="{{ $gudang->gudang_id }}">{{ $gudang->nama }}</option>
            @endforeach
        </select>
        <input type="text" id="gudangInput" class="form-control" value="{{ $gudangs->first()->gudang_id ?? '' }}"
            readonly />
        <input type="hidden" id="gudangInputHidden" class="form-control" value="{{ $gudangs->first()->gudang_id ?? '' }}"
            readonly />
    </div>

    <div class="mb-3 d-flex align-items-center">
        <div class="me-2">
            <input type="date" id="date-start" class="form-control"
                value="{{ now()->startOfMonth()->format('Y-m-d') }}">
        </div>
        <div class="d-flex align-items-center">
            <span class="me-2 sd-divider">s/d</span>
        </div>
        <div>
            <input type="date" id="date-end" class="form-control" value="{{ now()->format('Y-m-d') }}">
        </div>
    </div>

    <div class="mb-4 d-flex align-items-center">
        <button type="button" class="btn btn-primary waves-effect waves-light me-2" id="filterButton">
            <i class="bx bx-search align-middle me-2 font-size-18"></i> Tampilkan
        </button>
    </div>

    <input type="hidden" id="spek_id" value="">

    <div class="row" id="stokRow" style="display: none;">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="datatable" class="table align-middle table-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th>Nama Barang</th>
                                    <th>Detail Barang</th>
                                    <th>Qty1</th>
                                    <th>Satuan1</th>
                                    <th>Qty2</th>
                                    <th>Satuan2</th>
                                    <th>Total Qty</th>
                                    <th>Satuan</th>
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
