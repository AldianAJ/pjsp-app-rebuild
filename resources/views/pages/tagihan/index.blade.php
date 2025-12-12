@extends('layouts.app')

@section('title')
    History Tagihan
@endsection

@push('after-app-style')
    <!-- Sweet Alert-->
    <link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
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

        .form-control:focus {
            border-color: #DDB808;
        }

        .check-tagih,
        .row-check {
            width: 16px;
            height: 16px;
            accent-color: #007bff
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
    <!-- Responsive examples -->
    <script src="{{ asset('assets/libs/datatables.net-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net-responsive-bs4/js/responsive.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/js/pages/datatables.init.js') }}"></script>
    <script src="{{ asset('assets/libs/sweetalert2/sweetalert2.min.js') }}"></script>
    <script>
        let mainTable;

        function getFilters() {
            return {
                date_start: $('#date-start').val(),
                date_end: $('#date-end').val(),
            };
        }

        function formatDate(date) {
            return new Date(date).toLocaleDateString('id-ID', {
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });
        }

        function confirmDialog({
            title,
            text,
            icon = 'question',
            confirmText = 'Ya',
            cancelText = 'Batal'
        }) {
            return Swal.fire({
                title,
                text,
                icon,
                showCancelButton: true,
                confirmButtonText: confirmText,
                cancelButtonText: cancelText
            });
        }

        function initializeDataTable(filters = {}) {
            mainTable = $('#datatable').DataTable({
                ajax: {
                    url: "{{ route('penjualan.indexHistoryTAGIH') }}",
                    data: filters,
                },
                ordering: false,
                columns: [{
                        data: 'rn_id',
                        render: function(data, type, row) {
                            if (row.lunas == 0) {
                                return `<input class="row-check check-tagih" type="checkbox" value="${row.rn}">`;
                            }
                            return '';
                        },
                        className: 'text-center',
                    }, {
                        data: 'no_inv',
                        className: 'text-center'
                    },
                    {
                        data: 'tgl_krm',
                        render: formatDate,
                        className: 'text-center'
                    },
                    {
                        data: 'tgl_byr',
                        render: data => data ? formatDate(data) : '-',
                        className: 'text-center'
                    },
                    {
                        data: 'tgl_jt',
                        render: function(data) {
                            const date = new Date(data);
                            const getWeekNumber = (date) => {
                                const startDate = new Date(date.getFullYear(), 0, 1);
                                const days = Math.floor((date - startDate) / (24 * 60 * 60 * 1000));
                                return Math.ceil((days + 1) / 7);
                            };
                            return `${getWeekNumber(date)}`;
                        },
                        className: 'text-center'
                    },
                    {
                        data: 'nominal',
                        render: data => 'Rp. ' + new Intl.NumberFormat('id-ID').format(data || 0),
                        className: 'text-right'
                    },
                    {
                        data: 'status_pembayaran',
                        className: 'text-center'
                    },
                    @if ($user->role == 'gdb')
                        {
                            data: 'action'
                        }
                    @endif
                ],
            });
        }

        $(document).ready(function() {
            $('#filter-btn').click(function() {
                const filters = getFilters();

                if ($.fn.DataTable.isDataTable('#datatable')) {
                    $('#datatable').DataTable().destroy();
                }

                initializeDataTable(filters);
                $('#rowShow').show();
            });

            $('#export-excel-btn').click(function() {
                const filters = getFilters();
                const exportUrl =
                    `{{ route('penjualan.TagihanExcel') }}?date_start=${filters.date_start}&date_end=${filters.date_end}`;
                window.location.href = exportUrl;
            });

            $('#checkAll').on('change', function() {
                $('.row-check').prop('checked', $(this).prop('checked'));
            });

            $('#lunas-btn').click(() => {
                const selected = $('.row-check:checked').map(function() {
                    return this.value;
                }).get();

                if (!selected.length) {
                    return Swal.fire('Peringatan', 'Silakan pilih setidaknya satu invoice.', 'warning');
                }

                confirmDialog({
                    title: 'Yakin ingin menandai sebagai lunas?',
                    text: `Anda akan mengubah status ${selected.length} invoice yang sudah ditagih menjadi lunas.`,
                }).then(({
                    isConfirmed
                }) => {
                    if (!isConfirmed) return;

                    $.ajax({
                        url: "{{ route('penjualan.TagihLunas') }}",
                        method: 'GET',
                        data: {
                            _token: '{{ csrf_token() }}',
                            rns: selected
                        },
                        success: response => Swal.fire('Berhasil', response.message,
                            'success').then(() => location.reload()),
                        error: () => Swal.fire('Gagal',
                            'Terjadi kesalahan saat menyimpan data.', 'error').then(
                            () => location.reload())
                    });
                });
            });

            $("#datatable").on("click", ".btn-delete", function() {
                let indexRow = mainTable.rows().nodes().to$().index($(this).closest('tr'));
                let selectedData = mainTable.row(indexRow).data();
                let no_inv = selectedData.no_inv;

                Swal.fire({
                    title: 'Apakah anda yakin?',
                    text: "Menghapus Dokumen Transaksi " + no_inv,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yakin, Hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: '/penjualan-invoice/history/destroy/' + no_inv,
                            type: 'GET',
                            data: {
                                _token: '{{ csrf_token() }}',
                            },
                            success: response => Swal.fire('Berhasil', response.message,
                                'success').then(result => result.isConfirmed && location
                                .reload()),
                            error: () => Swal.fire('Gagal',
                                'Terjadi kesalahan, coba lagi nanti.', 'error')
                        });
                    }
                });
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
        <div class="col-12 col-sm-auto" style="margin-top: 1.8rem;">
            <button id="filter-btn" class="btn btn-primary waves-effect waves-light btn-custom">
                <i class="bx bx-search align-middle me-1 font-size-16"></i>Tampilkan
            </button>
        </div>
    </div>

    <div class="row mt-3" id="rowShow" style="display:none;">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-body">
                    <!-- Tombol Export ke Excel -->
                    <div class="d-flex justify-content-between mb-3">
                        <button id="export-excel-btn" class="btn btn-success waves-effect waves-light btn-custom">
                            <i class="bx bx-file align-middle me-1 font-size-16"></i> Export Excel
                        </button>

                        <button id="lunas-btn" class="btn btn-warning waves-effect waves-light btn-custom">
                            <i class="bx bx-check-double align-middle me-1 font-size-16"></i> Lunas
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table align-middle table-nowrap table-bordered" id="datatable">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center">
                                        <input type="checkbox" id="checkAll" class="check-tagih">
                                    </th>
                                    <th class="text-center">No. Dokumen</th>
                                    <th class="text-center">Tanggal Kirim Tagihan</th>
                                    <th class="text-center">Tanggal Dibayar</th>
                                    <th class="text-center">Week</th>
                                    <th class="text-center">Nominal</th>
                                    <th class="text-center">Status Pembayaran</th>
                                    @if ($user->role == 'gdb')
                                        <th>Action</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Data akan dimuat melalui DataTable -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
