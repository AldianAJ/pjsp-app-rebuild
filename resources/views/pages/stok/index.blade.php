@extends('layouts.app')

@section('title')
    Stok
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
            top: 15px;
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
            border-color: #5a9;
            box-shadow: 0 0 5px rgba(90, 153, 0, 0.3);
        }
    </style>
@endpush

@push('after-app-script')
    <script src="{{ asset('assets/libs/datatables.net/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net-responsive-bs4/js/responsive.bootstrap4.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/js/bootstrap-datepicker.min.js"></script>
    <script src="{{ asset('assets/js/pages/datatables.init.js') }}"></script>

    <script>
        $(document).ready(function() {
            const $gudangIdInput = $('#gudang_id');
            const $spek_idInput = $('#spek_id');
            $('#stokRow').hide();

            $('#start_date, #end_date').on('change', function() {
                loadStockData();
            });

            $('#showDataGudangButton').on('click', function() {
                if ($.fn.dataTable.isDataTable('#datatable-gudang')) {
                    $('#datatable-gudang').DataTable().clear().destroy();
                }
                $('#datatable-gudang').DataTable({
                    ajax: {
                        url: "{{ route('stok') }}",
                        data: {
                            type: 'gudangs'
                        }
                    },
                    lengthMenu: [5],
                    columns: [{
                            data: null,
                            render: (data, type, row, meta) => meta.row + 1
                        },
                        {
                            data: "nama"
                        },
                        {
                            data: null,
                            render: (data, type, row) =>
                                `<button type="button" class="btn btn-primary" onclick="selectGudang('${row.gudang_id}')">Pilih</button>`
                        }
                    ]
                });

                $('#dataGudang').modal('show');
            });

            window.selectGudang = function(gudangId) {
                $gudangIdInput.val(gudangId);
                $('#dataGudang').modal('hide');
                showBarangModal(gudangId);
            }

            function showBarangModal(gudangId) {
                if ($.fn.dataTable.isDataTable('#datatable-barang')) {
                    $('#datatable-barang').DataTable().clear().destroy();
                }

                $('#datatable-barang').DataTable({
                    ajax: {
                        url: "{{ route('stok') }}",
                        data: {
                            type: 'barangs',
                            gudang_id: gudangId
                        }
                    },
                    columns: [{
                            data: null,
                            render: (data, type, row, meta) => meta.row + 1
                        },
                        {
                            data: "nm_brg"
                        },
                        {
                            data: "spek"
                        },
                        {
                            data: null,
                            render: (data, type, row) =>
                                `<button type="button" class="btn btn-primary" onclick="selectBarang('${row.spek_id}')">Pilih</button>`
                        }
                    ]
                });
                $('#dataBarang').modal('show');
            }

            window.selectBarang = function(barangId) {
                $spek_idInput.val(barangId);
                $('#dataBarang').modal('hide');
                loadStockData();
            }

            function loadStockData() {
                let gudangId = $gudangIdInput.val();
                let spek_id = $spek_idInput.val();
                let startDate = $('#start_date').val();
                let endDate = $('#end_date').val();

                if ($.fn.dataTable.isDataTable('#datatable')) {
                    $('#datatable').DataTable().clear().destroy();
                }

                $('#datatable').DataTable({
                    ajax: {
                        url: "{{ route('stok') }}",
                        data: {
                            type: 'data_stoks',
                            gudang_id: gudangId,
                            spek_id: spek_id,
                            start_date: startDate,
                            end_date: endDate
                        }
                    },
                    columns: [{
                            data: null,
                            render: (data, type, row, meta) => meta.row + 1
                        },
                        {
                            data: "tgl",
                            render: (data) => new Date(data).toLocaleDateString('id-ID')
                        },
                        {
                            data: "nm_brg"
                        },
                        {
                            data: "spek"
                        },
                        {
                            data: "doc_id"
                        },
                        {
                            data: "ket"
                        },
                        {
                            data: "akhir"
                        },
                    ],
                    initComplete: function() {
                        $('#stokRow').show();
                    }
                });
            }
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <h4 class="mb-sm-0 font-size-18">Stok</h4>
            </div>
        </div>
    </div>

    <div class="mb-4">
        <button type="button" class="btn btn-dark waves-effect waves-light" id="showDataGudangButton">
            <i class="bx bx-plus-circle align-middle me-2 font-size-18"></i>Pilih Gudang
        </button>
    </div>

    <!-- Hidden Inputs -->
    <input type="hidden" id="gudang_id" value="">
    <input type="hidden" id="spek_id" value="">

    <!-- Gudang Modal -->
    <div class="modal fade" id="dataGudang" tabindex="-1" role="dialog" aria-labelledby="dataModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title fw-bolder" id="dataModalLabel">Data Gudang</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="table-responsive">
                                <table id="datatable-gudang" class="table align-middle table-nowrap">
                                    <thead class="table-light">
                                        <tr>
                                            <th>No</th>
                                            <th>Nama Gudang</th>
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
        </div>
    </div>

    <!-- Barang Modal -->
    <div class="modal modal-lg fade" id="dataBarang" tabindex="-1" role="dialog" aria-labelledby="dataModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title fw-bolder" id="dataModalLabel">Data Barang</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="table-responsive">
                                <table id="datatable-barang" class="table align-middle table-nowrap">
                                    <thead class="table-light">
                                        <tr>
                                            <th>No</th>
                                            <th>Nama Barang</th>
                                            <th>Spek</th>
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
        </div>
    </div>

    <div class="row" id="stokRow" style="display: none;">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="mb-4 d-flex align-items-center">
                        <div class="me-2">
                            <label for="start_date" class="form-label">Tanggal Awal:</label>
                            <input type="date" id="start_date" class="form-control" placeholder="Pilih Tanggal Awal">
                        </div>
                        <div class="d-flex align-items-center">
                            <span class="me-2 sd-divider">s/d</span>
                        </div>
                        <div>
                            <label for="end_date" class="form-label">Tanggal Akhir:</label>
                            <input type="date" id="end_date" class="form-control" placeholder="Pilih Tanggal Akhir">
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table id="datatable" class="table align-middle table-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Tanggal</th>
                                    <th>Nama Barang</th>
                                    <th>Spek</th>
                                    <th>No. Dokumen</th>
                                    <th>Keterangan</th>
                                    <th>Saldo</th>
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
