@extends('layouts.app')

@section('title')
    Tambah Tagihan
@endsection

@push('after-app-style')
    <link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
    <style>
        .card {
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.4);
        }

        .check-inv {
            width: 20px;
            height: 20px;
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
            font-size: 12px;
            font-weight: 600;
        }

        .form-control:focus {
            border-color: #DDB808;
        }

        .form-check-input {
            border-color: #007bff;
        }

        .form-check-input:checked {
            background-color: #007bff;
            border-color: #007bff;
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        let mainTable, selectedINV = [],
            selectedTotalINV = {},
            selectedTotal = 0;


        const formatNumber = (value) =>
            new Intl.NumberFormat('id-ID', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 2
            }).format(value);

        const formatDate = (dateStr) =>
            new Date(dateStr).toLocaleDateString('id-ID', {
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });

        function updateSelectedTotal() {
            $('#selectedTotal').text(formatNumber(selectedTotal));
            mainTable.column(5).footer().text(formatNumber(selectedTotal));
        }

        function handleCheckboxChange(checkbox, rowData) {
            const noINV = $(checkbox).val();
            const totalHarga = parseFloat(rowData.total_harga);

            if (!isNaN(totalHarga)) {
                if ($(checkbox).prop('checked')) {
                    if (!selectedINV.includes(noINV)) selectedINV.push(noINV);
                    selectedTotalINV[noINV] = totalHarga;
                    selectedTotal += totalHarga;
                } else {
                    selectedINV = selectedINV.filter(inv => inv !== noINV);
                    selectedTotal -= totalHarga;
                    delete selectedTotalINV[noINV];
                }
                updateSelectedTotal();
            }
        }

        mainTable = $('#datatable-check').DataTable({
            ajax: {
                url: "{{ route('penjualan.createTAGIH') }}",
                data: {
                    type: 'list_inv'
                }
            },
            ordering: false,
            columns: [{
                    data: null,
                    render: (_, __, ___, meta) => meta.row + 1,
                    className: 'text-center'
                },
                {
                    data: "no_inv"
                },
                {
                    data: "tgl_inv",
                    render: formatDate,
                    className: 'text-center'
                },
                {
                    data: "tgl_jt",
                    render: formatDate,
                    className: 'text-center'
                },
                {
                    data: null,
                    render: () => `
                <button class="btn btn-secondary waves-effect waves-light btn-detail"
                        style="border-radius: 10px; font-weight: 600;"
                        data-bs-toggle="modal" data-bs-target="#detailModal">
                    <i class="fa fa-eye font-size-16 align-middle me-1"></i> View
                </button>`,
                    className: 'text-center'
                },
                {
                    data: null,
                    render: (data, _, row) => {
                        const checked = selectedINV.includes(row.no_inv) ? 'checked' : '';
                        return `<input type="checkbox" class="form-check-input check-inv" value="${row.no_inv}" ${checked} />`;
                    },
                    className: 'text-center'
                }
            ],
        });

        $('#datatable-check').on('click', '.check-inv', function() {
            const rowData = mainTable.row($(this).closest('tr')).data();
            handleCheckboxChange(this, rowData);
        });

        $('#datatable-check').on('click', '.btn-detail', function(e) {
            e.preventDefault();
            let selectedData = mainTable.row($(this).closest('tr')).data();
            $("#id-inv").text(selectedData.no_inv);

            if ($.fn.DataTable.isDataTable('#datatable-detail')) {
                $('#datatable-detail').DataTable().clear().destroy();
            }

            $('#datatable-detail').DataTable({
                ajax: {
                    type: "GET",
                    url: "{{ route('penjualan.createTAGIH') }}",
                    data: {
                        type: 'list_inv_detail',
                        no_inv: selectedData.no_inv
                    }
                },
                ordering: false,
                columns: [{
                        data: null,
                        render: (_, __, ___, meta) => meta.row + 1,
                        className: 'text-center'
                    },
                    {
                        data: "nm_brg"
                    },
                    {
                        data: "spek"
                    },
                    {
                        data: "qty",
                        render: formatNumber,
                        className: 'text-right'
                    },
                    {
                        data: "harga",
                        render: formatNumber,
                        className: 'text-right'
                    },
                    {
                        data: "total",
                        render: formatNumber,
                        className: 'text-right'
                    }
                ],
                footerCallback: function(row, data) {
                    let totalQty = 0;
                    let totalHarga = 0;

                    data.forEach(item => {
                        totalQty += parseFloat(item.qty) || 0;
                        totalHarga += parseFloat(item.total) || 0;
                    });

                    $('#totalQty').text(formatNumber(totalQty));
                    $('#totalHarga').text(formatNumber(totalHarga));
                }
            });

            $('#dataINVDetail').modal('show');
        });

        $('#saveButton').click(function(e) {
            e.preventDefault();

            if (!selectedINV.length) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Pemberitahuan',
                    text: 'Silakan pilih setidaknya satu Invoice untuk melanjutkan proses tagihan.',
                });
                return;
            }

            $('#items-container').empty();
            selectedINV.forEach(noINV => {
                $('#items-container').append(`<input type="hidden" name="no_inv[]" value="${noINV}" />`);
            });
            $('#items-container').append(`<input type="hidden" name="total_tagihan" value="${selectedTotal}" />`);

            Swal.fire({
                title: 'Apakah data yang anda checklist sudah benar?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sudah',
                cancelButtonText: 'Cek Lagi',
            }).then(result => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('penjualan.storeTAGIH') }}",
                        method: 'POST',
                        data: {
                            no_inv: selectedINV,
                            total: selectedTotalINV,
                            _token: '{{ csrf_token() }}',
                        },
                        cache: false,
                        success: response => {
                            Swal.fire({
                                icon: response.code === 200 ? 'success' : 'error',
                                title: response.code === 200 ? 'Sukses' : 'Error',
                                text: response.message,
                            }).then(() => location.reload());
                        },
                        error: () => {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Terjadi kesalahan, silakan coba lagi.',
                            }).then(() => location.reload());
                        }
                    });
                }
            });
        });

        function removeBackdrop() {
            $('.modal-backdrop').remove();
            $('body').removeClass('modal-open');
        }
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <h4 class="mb-sm-0 font-size-18 fw-bolder"> @yield('title')</h4>

                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item active">Tagihan</li>
                        <li class="breadcrumb-item active"> @yield('title')</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('penjualan.storeTAGIH') }}" method="post" enctype="multipart/form-data">
                        @csrf
                        <h3 class="card-title fw-bolder mb-4">Data Tagihan</h3>
                        <div class="table-responsive">
                            <table class="table align-middle table-nowrap table-bordered" id="datatable-check">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center">No</th>
                                        <th class="text-center">Nomor Invoice</th>
                                        <th class="text-center">Tanggal Invoice</th>
                                        <th class="text-center">Tanggal Jatuh Tempo</th>
                                        <th class="text-center">Cek Detail Barang</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary waves-effect waves-light btn-custom"
                                id="saveButton">
                                <i class="bx bx bxs-save align-middle me-2 font-size-16"></i>Simpan
                            </button>
                        </div>
                        <div id="items-container"></div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detail INV -->
    <div class="modal modal-lg fade" id="dataINVDetail" tabindex="-1" role="dialog" aria-labelledby="dataModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title fw-bolder" id="dataModalLabel">Detail Barang - <span id="id-inv"></span>
                    </h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table align-middle table-nowrap table-bordered" id="datatable-detail">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center">No</th>
                                    <th class="text-center">Nama Barang</th>
                                    <th class="text-center">Detail Barang</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-center">Harga</th>
                                    <th class="text-center">Total</th>
                                </tr>
                            </thead>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <th colspan="3" class="text-center">Total :</th>
                                    <th class="text-right" id="totalQty"></th>
                                    <th></th>
                                    <th class="text-right" id="totalHarga"></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div class="mt-3">
                        <button type="button" class="btn btn-secondary tutup-input-qty-btn btn-custom"
                            data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
