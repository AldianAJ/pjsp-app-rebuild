@extends('layouts.app')

@section('title')
Penerimaan Supplier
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

    .text-right {
        text-align: right;
    }

    .text-center {
        text-align: center;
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
<script src="{{ asset('assets/libs/sweetalert2/sweetalert2.min.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    let mainTable;

    function initializeDataTable(filters = {}) {
        $(document).ready(function() {
            mainTable = $('#datatable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('penerimaan-supplier.indexHistory') }}",
                    data: filters
                },
                ordering: false,
                columns: [{
                        data: 'no_trm'
                    },
                    {
                        data: 'tgl_trm',
                        render: function(data) {
                            let date = new Date(data);
                            return date.toLocaleDateString('id-ID', {
                                day: 'numeric',
                                month: 'long',
                                year: 'numeric'
                            });
                        }
                    },
                    {
                        data: 'tgl_jth_tmp',
                        render: function(data) {
                            let date = new Date(data);
                            return date.toLocaleDateString('id-ID', {
                                day: 'numeric',
                                month: 'long',
                                year: 'numeric'
                            });
                        }
                    },
                    {
                        data: 'nama'
                    },
                    {
                        data: 'no_sj'
                    },
                    {
                        data: 'action'
                    }
                ],
            });
        });
    }

        $(document).ready(function() {
            function toggleFilters() {
                const supplierSelected = $('#filterSupplier').val() !== '';
                $('#filter-btn, #filterMonthYear').prop('disabled', !
                    supplierSelected);
            }

            toggleFilters();

            $('#filterSupplier').change(function() {
                toggleFilters();
            });

            $('#filter-btn').click(function() {
                const supplier = $('#filterSupplier').val();
                const month = $('#filterMonthYear').val();

                const filters = {
                    supplier: supplier,
                    month: month,
                };

                if ($.fn.DataTable.isDataTable('#datatable')) {
                    $('#datatable').DataTable().destroy();
                }

                initializeDataTable(filters);
                $('#rowShow').show();
            });

            $('#datatable').on('click', '.btn-detail', function() {
            let selectedData = mainTable.row($(this).closest('tr')).data();
            $("#id-terima").text(selectedData.no_trm);
            $("#id-supplier").text(selectedData.nama);

            if ($.fn.DataTable.isDataTable('#detail-datatable')) {
                $('#detail-datatable').DataTable().destroy();
            }

            $('#detail-datatable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    type: "GET",
                    url: "{{ route('penerimaan-supplier.detailHistory') }}",
                    data: {
                        no_trm: selectedData.no_trm
                    }
                },
                ordering: false,
                lengthMenu: [5],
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
                        data: 'qty_beli',
                        render: function(data) {
                            return new Intl.NumberFormat('id-ID', {
                                minimumFractionDigits: 0
                            }).format(data);
                        },
                        className: 'text-right'
                    },
                    {
                        data: 'satuan_beli',
                        className: 'text-center'
                    },
                ],
            });

            $('#detailModal').modal('show');
        });

        $("#datatable").on("click", ".btn-delete", function() {
            let selectedData = '';
            let no_trm = '';
            let indexRow = mainTable.rows().nodes().to$().index($(this).closest('tr'));
            selectedData = mainTable.row(indexRow).data();
            no_trm = selectedData.no_trm;
            no_trm = no_trm.replace(/\//g, '-');

            Swal.fire({
                title: 'Apakah anda yakin?',
                text: "Menghapus Dokumen Transaksi " + selectedData.no_trm,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yakin, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '/penerimaan-supplier/history/destroy/' + no_trm,
                        type: 'GET',
                        data: {
                            _token: '{{ csrf_token() }}',
                        },
                        success: function(response) {
                            Swal.fire('Berhasil', response.message, 'success').then((
                            result) => {
                                if (result.isConfirmed) {
                                    location.reload();
                                }
                            });
                        },
                        error: function() {
                            Swal.fire('Gagal', 'Terjadi kesalahan, coba lagi nanti.', 'error');
                        }
                    });
                }
            });
        });

        $('#filterSupplier').select2({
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
            <h4 class="mb-sm-0 font-size-18">Penerimaan Supplier</h4>
        </div>
    </div>
</div>
<!-- end page title -->

<div class="form-group row">
    <div class="col-md-3 mb-3">
        <label for="filterSupplier">Pilih Nama Supplier :</label>
        <select id="filterSupplier" class="form-control" style="width: 100%">
            <option value="">-- Pilih Supplier --</option>
            @foreach ($suppliers as $supplier)
            <option value="{{ $supplier->supplier_id }}">{{ $supplier->nama }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-md-3 mb-3">
        <label for="filterMonthYear">Pilih Bulan Penerimaan :</label>
        <div class="input-group">
            <input type="month" id="filterMonthYear" class="form-control" autocomplete="off" />
        </div>
    </div>
</div>

<div class="mb-3">
    <button id="filter-btn" class="btn btn-primary waves-effect waves-light fw-bolder" disabled>
        <i class="bx bx-search align-middle me-2 font-size-18"></i>Tampilkan
    </button>
</div>

<div class="row" id="rowShow" style="display:none;">
    <div class="col-md-12">
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle table-nowrap table-bordered" id="datatable">
                        <thead class="table-light">
                            <tr>
                                <th>No. Penerima</th>
                                <th class="text-center">Tanggal Terima</th>
                                <th class="text-center">Tanggal Jatuh Tempo</th>
                                <th>Nama Supplier</th>
                                <th>No. SJ Supplier</th>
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

<div class="modal modal-lg fade" id="detailModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title fw-bolder" id="exampleModalLabel">Detail Barang - <span id="id-terima"></span>
                </h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="font-size-14 mb-2">
                    <strong>Nama Supplier :</strong> <span id="id-supplier"></span>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle table-nowrap table-bordered" id="detail-datatable">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Nama Barang</th>
                                <th>Detail Barang</th>
                                <th class="text-center">Qty</th>
                                <th class="text-center">Satuan</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@endsection
