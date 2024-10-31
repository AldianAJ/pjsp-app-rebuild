@extends('layouts.app')

@section('title')
    Laporan Mutasi Stok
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

        #pilihNamaBarang,
        #spek {
            display: none;
            font-weight: bolder;
            font-size: 14px;
            width: 20%;
        }

        @media (max-width: 575.98px) {
            #gudangInput {
                width: 100%;
            }

            #pilihNamaBarang,
            #spek {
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
            const $filterButton = $('#filterButton');
            const $spek_idInput = $('#spek_id');
            const $pilihNamaBarang = $('#pilihNamaBarang');
            const $spek = $('#spek');
            const $startDateInput = $('#date-start');
            const $endDateInput = $('#date-end');
            const $stokRow = $('#stokRow');
            const $dataBarangModal = $('#dataBarang');

            $stokRow.hide();
            $pilihNamaBarang.hide();
            $spek.hide();
            $filterButton.prop('disabled', true);
            $startDateInput.prop('disabled', true);
            $endDateInput.prop('disabled', true);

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

            function checkFilterButtonState() {
                const isPilihNamaBarangFilled = $pilihNamaBarang.val().trim() !== '';
                const isSpekFilled = $spek.val().trim() !== '';
                const areDatesFilled = $startDateInput.val().trim() !== '' && $endDateInput.val().trim() !== '';

                const isFilterButtonEnabled = isPilihNamaBarangFilled && isSpekFilled && areDatesFilled;

                $startDateInput.prop('disabled', !(isPilihNamaBarangFilled && isSpekFilled));
                $endDateInput.prop('disabled', !(isPilihNamaBarangFilled && isSpekFilled));
                $filterButton.prop('disabled', !isFilterButtonEnabled);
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

            function showBarangModal(gudangId) {
                if ($.fn.dataTable.isDataTable('#datatable-barang')) {
                    $('#datatable-barang').DataTable().clear().destroy();
                }

                $('#datatable-barang').DataTable({
                    ordering: false,
                    ajax: {
                        url: "{{ route('mutasi-stok') }}",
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
                        }
                    ]
                }).on('click', 'tbody tr', function() {
                    const rowData = $('#datatable-barang').DataTable().row(this).data();
                    selectBarang(rowData.spek_id, rowData.nm_brg, rowData.spek);
                });

                $dataBarangModal.modal('show');
            }

            window.selectBarang = function(barangId, barangName, barangSpek) {
                $spek_idInput.val(barangId);
                $pilihNamaBarang.val(barangName).show();
                $spek.val(barangSpek).show();
                $dataBarangModal.modal('hide');
                checkFilterButtonState()
            }

            function loadStockData() {
                let gudangId = $gudangSelect.is(':visible') ? $gudangSelect.val() : $gudangInputHidden.val();
                let spek_id = $spek_idInput.val() || null;
                let startDate = $startDateInput.val() || null;
                let endDate = $endDateInput.val() || null;

                if ($.fn.dataTable.isDataTable('#datatable')) {
                    $('#datatable').DataTable().clear().destroy();
                }

                $('#datatable').DataTable({
                    ordering: false,
                    ajax: {
                        url: "{{ route('mutasi-stok') }}",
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
                            data: "doc_id"
                        },
                        {
                            data: "ket"
                        },
                        {
                            data: "awal",
                            render: function(data) {
                                return new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);
                            },
                            className: 'text-right'
                        },
                        {
                            data: "masuk",
                            render: function(data) {
                                return new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);
                            },
                            className: 'text-right'
                        },
                        {
                            data: "keluar",
                            render: function(data) {
                                return new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);
                            },
                            className: 'text-right'
                        },
                        {
                            data: "akhir",
                            render: function(data) {
                                return new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);
                            },
                            className: 'text-right'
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
                <h4 class="mb-sm-0 font-size-18">Laporan Mutasi Stok</h4>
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
        <button type="button" class="btn btn-dark waves-effect waves-light me-2" id="showDataBarangButton" disabled>
            <i class="bx bx-plus-circle align-middle me-2 font-size-18"></i> Pilih Barang
        </button>
    </div>

    <!-- Pindahkan input di bawah tombol -->
    <div class="mb-3 d-flex align-items-center">
        <input type="text" id="pilihNamaBarang" class="form-control me-2" placeholder="Barang yang dipilih" readonly />
        <input type="text" id="spek" class="form-control" placeholder="Detail Barang" readonly />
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

    <!-- Hidden Inputs -->
    <input type="hidden" id="spek_id" value="">

    <!-- Barang Modal -->
    <div class="modal modal-md fade" id="dataBarang" tabindex="-1" role="dialog" aria-labelledby="dataModalLabel"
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
                                            <th>Detail Barang</th>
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
