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

        .selected-barang {
            margin-left: 10px;
        }

        #gudangInput {
            display: none;
            font-weight: bolder;
            font-size: 16px;
            width: 20%;
        }

        #selectedBarangField {
            display: none;
            font-size: 16px;
            width: 20%;
        }

        @media (max-width: 575.98px) {
            #gudangInput {
                width: 80%;
            }

            #selectedBarangField {
                width: 55%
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
            const $filterButton = $('#filterButton'); // New filter button
            const $spek_idInput = $('#spek_id');
            const $selectedBarangField = $('#selectedBarangField');
            const $startDateInput = $('#start_date');
            const $endDateInput = $('#end_date');
            const $stokRow = $('#stokRow');
            const $dataBarangModal = $('#dataBarang');

            $stokRow.hide();
            $selectedBarangField.hide();

            @if ($MultipleGudang)
                $gudangSelect.show();
                $gudangInput.hide();
            @else
                $gudangSelect.hide();
                $gudangInput.val('{{ $gudangs->first()->nama }}').show();
                $gudangInputHidden.val('{{ $gudangs->first()->gudang_id }}').hide();
            @endif

            const today = new Date();
            const endDate = today.toISOString().split('T')[0];
            const startDate = new Date(today.setDate(today.getDate() - 14)).toISOString().split('T')[0];

            $endDateInput.val(endDate);
            $startDateInput.val(startDate);

            function updateButtonState() {
                const hasGudangId = $gudangSelect.val() || $gudangInput.val();
                $showDataBarangButton.prop('disabled', !hasGudangId);
            }

            updateButtonState();

            $gudangSelect.change(updateButtonState);
            $gudangInput.on('input', updateButtonState);

            $showDataBarangButton.on('click', function() {
                let gudangId = $gudangSelect.is(':visible') ? $gudangSelect.val() : $gudangInputHidden
                    .val();
                showBarangModal(gudangId);
            });

            $filterButton.on('click', function() {
                loadStockData();
            });

            function showBarangModal(gudangId) {
                if ($.fn.dataTable.isDataTable('#datatable-barang')) {
                    $('#datatable-barang').DataTable().clear().destroy();
                }

                $('#datatable-barang').DataTable({
                    ordering: false,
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
                                `<button type="button" class="btn btn-primary" onclick="selectBarang('${row.spek_id}', '${row.nm_brg}')">Pilih</button>`
                        }
                    ]
                });
                $dataBarangModal.modal('show');
            }

            window.selectBarang = function(barangId, barangName) {
                $spek_idInput.val(barangId);
                $selectedBarangField.val(barangName).show();
                $dataBarangModal.modal('hide');
            }

            function loadStockData() {
                let gudangId = $gudangSelect.is(':visible') ? $gudangSelect.val() : $gudangInput.val();
                let spek_id = $spek_idInput.val();
                let startDate = $startDateInput.val();
                let endDate = $endDateInput.val();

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
                            data: "tgl",
                            render: (data) => new Date(data).toLocaleDateString('id-ID')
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
                            data: "awal"
                        },
                        {
                            data: "masuk"
                        },
                        {
                            data: "keluar"
                        },
                        {
                            data: "akhir"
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
                <h4 class="mb-sm-0 font-size-18">Stok</h4>
            </div>
        </div>
    </div>

    <div class="mb-4">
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

    <div class="mb-4 d-flex align-items-center">
        <button type="button" class="btn btn-dark waves-effect waves-light me-2" id="showDataBarangButton" disabled>
            <i class="bx bx-plus-circle align-middle me-2 font-size-18"></i> Pilih Barang
        </button>
        <input type="text" id="selectedBarangField" class="form-control" placeholder="Barang yang dipilih" readonly />
    </div>

    <div class="mb-4 d-flex align-items-center">
        <div class="me-2">
            <input type="date" id="start_date" class="form-control" placeholder="Pilih Tanggal Awal">
        </div>
        <div class="d-flex align-items-center">
            <span class="me-2 sd-divider">s/d</span>
        </div>
        <div>
            <input type="date" id="end_date" class="form-control" placeholder="Pilih Tanggal Akhir">
        </div>
    </div>

    <div class="mb-4 d-flex align-items-center">
        <button type="button" class="btn btn-primary waves-effect waves-light me-2" id="filterButton">
            <i class="bx bx-filter align-middle me-2 font-size-18"></i> Filter
        </button>
    </div>

    <!-- Hidden Inputs -->
    <input type="hidden" id="spek_id" value="">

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
                    <div class="table-responsive">
                        <table id="datatable" class="table align-middle table-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Spefikasi</th>
                                    <th>No. Dokumen</th>
                                    <th>Keterangan</th>
                                    <th>Stok Awal</th>
                                    <th>Stok Masuk</th>
                                    <th>Stok Keluar</th>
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
