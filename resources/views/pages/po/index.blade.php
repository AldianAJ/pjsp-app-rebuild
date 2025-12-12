@extends('layouts.app')

@section('title')
    History PO
@endsection

@push('after-app-style')
    <link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" />
    <style>
        .card {
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.4);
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
            font-size: 12px;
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
<script src="{{ asset('assets/libs/sweetalert2/sweetalert2.min.js') }}"></script>

<script>
    let mainTable;

    const formatDate = (date) =>
        new Date(date).toLocaleDateString('id-ID', {
            day: 'numeric', month: 'long', year: 'numeric'
        });

    const formatCurrency = (value) =>
        new Intl.NumberFormat('id-ID', {
            style: 'currency', currency: 'IDR', minimumFractionDigits: 0
        }).format(value || 0);

    const formatNumber = (value, maxDigits = 2) => {
        const safeMax = (typeof maxDigits === 'number' && maxDigits >= 0 && maxDigits <= 20) ? maxDigits : 2;
        return new Intl.NumberFormat('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: safeMax
        }).format(value || 0);
    };

    const initMainTable = (filters = {}) => {
        return $('#datatable').DataTable({
            ajax: {
                url: "{{ route('penjualan.indexHistoryPO') }}",
                data: filters
            },
            ordering: false,
            columns: [
                { data: "no_po", className: 'text-center' },
                {
                    data: "tgl",
                    render: formatDate,
                    className: 'text-center'
                },
                { data: "action" }
            ]
        });
    };

    const initDetailTable = (noPo) => {
        return $('#detail-datatable').DataTable({
            ajax: {
                type: "GET",
                url: "{{ route('penjualan.detailHistoryPO') }}",
                data: { no_po: noPo }
            },
            ordering: false,
            autoWidth: false,
            responsive: false,
            columns: [
                {
                    data: null,
                    render: (data, type, row, meta) => meta.row + 1,
                    className: 'text-center'
                },
                { data: 'nm_brg' },
                { data: 'spek' },
                {
                    data: 'qty_po',
                    render: (data) => formatNumber(data),
                    className: 'text-right'
                },
                { data: 'satuan_po', className: 'text-center' },
                {
                    data: 'harga_po',
                    render: (data) => 'Rp. ' + formatNumber(data),
                    className: 'text-right'
                },
                {
                    data: 'total',
                    render: (data) => formatCurrency(data),
                    className: 'text-right'
                },
                {
                    data: 'tgl_krm',
                    render: formatDate,
                    className: 'text-center'
                }
            ],
            footerCallback: function (row, data) {
                const totalQty = data.reduce((sum, item) => sum + parseFloat(item.qty_po || 0), 0);
                const totalHarga = data.reduce((sum, item) => sum + parseFloat(item.total || 0), 0);
                $('#total-qty').html(formatNumber(totalQty));
                $('#total-harga').html(formatCurrency(totalHarga));
            }
        });
    };

    const showDetailModal = (noPo) => {
        $("#id-po").text(noPo);

        if ($.fn.DataTable.isDataTable('#detail-datatable')) {
            $('#detail-datatable').DataTable().destroy();
        }

        initDetailTable(noPo);
        $('#detailModal').modal('show');
    };

    const deletePO = (noPo) => {
        Swal.fire({
            title: 'Apakah anda yakin?',
            text: `Menghapus Dokumen ${noPo}`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yakin, Hapus!',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33'
        }).then(result => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/penjualan-po/history/destroy/${noPo}`,
                    type: 'GET',
                    data: { _token: '{{ csrf_token() }}' },
                    success: response => {
                        Swal.fire('Berhasil', response.message, 'success').then(() => location.reload());
                    },
                    error: () => {
                        Swal.fire('Gagal', 'Terjadi kesalahan, coba lagi nanti.', 'error');
                    }
                });
            }
        });
    };

    $(document).ready(function () {
        $('#filter-btn').on('click', function () {
            const filters = {
                date_start: $('#date-start').val(),
                date_end: $('#date-end').val()
            };

            if (!filters.date_start || !filters.date_end) {
                Swal.fire('Validasi Gagal', 'Silakan pilih kedua tanggal!', 'warning');
                return;
            }

            if ($.fn.DataTable.isDataTable('#datatable')) {
                $('#datatable').DataTable().destroy();
            }

            mainTable = initMainTable(filters);
            $('#rowShow').show();
        });

        $('#datatable').on('click', '.btn-detail', function () {
            const data = mainTable.row($(this).closest('tr')).data();
            showDetailModal(data.no_po);
        });

        $('#datatable').on('click', '.btn-delete', function () {
            const data = mainTable.row($(this).closest('tr')).data();
            deletePO(data.no_po);
        });
    });
</script>
@endpush


@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <h4 class="mb-sm-0 font-size-18">@yield('title')</h4>
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('penjualan.indexHistoryPO') }}">History PO</a></li>
                        <li class="breadcrumb-item active">@yield('title')</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 col-sm-6 col-md-4 col-xl-2 mb-3 mb-md-0">
            <label for="date-start" class="form-label fw-bold">Pilih Tanggal Awal</label>
            <input type="date" id="date-start" class="form-control"
                value="{{ now()->startOfMonth()->format('Y-m-d') }}">
        </div>
        <div class="col-12 col-sm-6 col-md-4 col-xl-2">
            <label for="date-end" class="form-label fw-bold">Pilih Tanggal Akhir</label>
            <input type="date" id="date-end" class="form-control" value="{{ now()->format('Y-m-d') }}">
        </div>
        <div class="col-12 col-sm-auto" style="margin-top: 1.7rem;">
            <button id="filter-btn" class="btn btn-primary waves-effect waves-light btn-custom">
                <i class="bx bx-search align-middle me-1 font-size-16"></i>Tampilkan
            </button>
        </div>
    </div>

    <div class="row mt-3" id="rowShow" style="display:none;">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table align-middle table-nowrap table-bordered" id="datatable">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center">No. Dokumen</th>
                                    <th class="text-center">Tanggal PO</th>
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

    <div class="modal modal-xl fade" id="detailModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title fw-bolder" id="exampleModalLabel">Detail Barang - <span id="id-po"></span>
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
                                    <th class="text-center">Harga/Unit</th>
                                    <th class="text-center">Total Harga</th>
                                    <th class="text-center">Tgl Kirim</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <th colspan="3" class="text-center">Total :</th>
                                    <th id="total-qty" class="text-right"></th>
                                    <th></th>
                                    <th></th>
                                    <th id="total-harga" class="text-right"></th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div class="mt-3">
                        <button type="button" class="btn btn-secondary btn-custom" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
