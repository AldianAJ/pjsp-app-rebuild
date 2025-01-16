@extends('layouts.app')

@section('title')
Tambah Invoice
@endsection

@push('after-app-style')
<link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
<style>
    .check-sj {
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
        font-weight: 600;
        font-size: 14px;
    }

    .form-control:focus {
        border-color: #f1b44c;
        box-shadow: rgba(253, 174, 75, 0.5);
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
        font-size: 14px;
        font-weight: 600;
    }
</style>
@endpush

@push('after-app-script')
<script src="{{ asset('assets/libs/datatables.net/js/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('assets/libs/datatables.net-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    let mainTable, selectedSJ = [];
    const saveButton = document.querySelector('button[type="submit"]');
    saveButton.disabled = true;

    // Inisialisasi DataTable utama
    mainTable = $('#datatable-check').DataTable({
        ajax: {
            url: "{{ route('penjualan.createINV') }}",
            data: {
                type: 'list_sj'
            }
        },
        ordering: false,
        columns: [
            {
                data: null,
                render: (data, type, row, meta) => meta.row + 1
            },
            {
                data: "no_sj"
            },
            {
                data: "nama"
            },
            {
                data: null,
                render: (data, type, row) => {
                    // Tombol action dengan modal detail
                    return `<button class="btn btn-secondary waves-effect waves-light btn-detail" style="border-radius: 10px; font-size: 14px; font-weight: 600;" data-bs-toggle="modal" data-bs-target="#detailModal">
                                <i class="fa fa-eye font-size-16 align-middle me-1"></i> View
                            </button>`;
                },
                className: 'text-center'
            },
            {
                data: null,
                render: (data, type, row) => {
                    let checked = selectedSJ.includes(row.no_sj) ? 'checked' : '';
                    return `<input type="checkbox" class="form-check-input check-sj" value="${row.no_sj}" ${checked}>`;
                },
                className: 'text-center'
            }
        ],
    });

    // Toggle selected Surat Jalan (SJ)
    $('#datatable-check').on('click', '.check-sj', function() {
        const noSJ = $(this).val();
        if ($(this).prop('checked')) {
            selectedSJ.push(noSJ);
        } else {
            selectedSJ = selectedSJ.filter(item => item !== noSJ);
        }
        saveButton.disabled = selectedSJ.length === 0;
    });

    // View detail logic (tampilkan data detail dalam modal)
    $('#datatable-check').on('click', '.btn-detail', function(event) {
        event.stopPropagation(); // Menghentikan propagasi klik ke elemen lainnya
        event.preventDefault();  // Mencegah aksi default yang mungkin memicu form submit

        let selectedData = mainTable.row($(this).closest('tr')).data();
        $("#id-sj").text(selectedData.no_sj);

        // Hapus dan inisialisasi kembali datatable-detail
        if ($.fn.DataTable.isDataTable('#datatable-detail')) {
            $('#datatable-detail').DataTable().clear().destroy();
        }

        // Inisialisasi datatable-detail dengan data yang relevan
        $('#datatable-detail').DataTable({
            ajax: {
                type: "GET",
                url: "{{ route('penjualan.createINV') }}",
                data: {
                    type: 'list_sj_detail',
                    no_sj: selectedData.no_sj
                }
            },
            ordering: false,
            columns: [
                {
                    data: null,
                    render: (data, type, row, meta) => meta.row + 1
                },
                {
                    data: "spek"
                },
                {
                    data: "qty_karton",
                    render: data => new Intl.NumberFormat('id-ID', {
                        minimumFractionDigits: 0,
                        maximumFractionDigits: 2
                    }).format(data),
                    className: 'text-right'
                },
                {
                    data: "qty_total",
                    render: data => new Intl.NumberFormat('id-ID', {
                        minimumFractionDigits: 0,
                        maximumFractionDigits: 2
                    }).format(data),
                    className: 'text-right'
                },
                {
                    data: "no_batch",
                    className: 'text-center'
                }
            ]
        });

        // Tampilkan modal detail
        $('#dataSJDetail').modal('show');
    });

    // Form submission hanya terjadi saat klik tombol saveButton
    $('#saveButton').click(function(e) {
        e.preventDefault(); // Mencegah form submit default
        $('#items-container').empty(); // Kosongkan container sebelum menambahkan data

        // Tambahkan data no_sj yang terpilih ke dalam form
        selectedSJ.forEach(noSJ => $('#items-container').append(
            `<input type="hidden" name="no_sj[]" value="${noSJ}">`));

        // Cek apakah ada no_sj yang dipilih sebelum melanjutkan
        if (selectedSJ.length > 0) {
            Swal.fire({
                title: 'Apakah data yang anda checklist sudah benar?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sudah',
                cancelButtonText: 'Cek Lagi',
            }).then(result => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('penjualan.storeINV') }}",
                        method: 'POST',
                        data: {
                            no_sj: selectedSJ,
                            _token: '{{ csrf_token() }}',
                        },
                        cache: false,
                        success: response => {
                                Swal.fire({
                                    icon: response.code === 200 ? 'success' :
                                        'error',
                                    title: response.code === 200 ? 'Sukses' :
                                        'Error',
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
        }
    });
</script>
@endpush

@section('content')
<div class="row">
    <div class="col-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0 font-size-18">Tambah Invoice</h4>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-body">
                <form action="{{ route('penjualan.storeINV') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <h3 class="card-title fw-bolder mb-4">Data Surat Jalan</h3>
                    <div class="table-responsive">
                        <table class="table align-middle table-nowrap table-bordered" id="datatable-check">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center">No</th>
                                    <th class="text-center">Nomor Surat Jalan</th>
                                    <th class="text-center">Nama Cust</th>
                                    <th class="text-center">Detail Barang</th>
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
                            <i class="bx bx bxs-save align-middle me-2 font-size-18"></i>Simpan
                        </button>
                    </div>
                    <!-- Hidden Input Container -->
                    <div id="items-container"></div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail SJ -->
<div class="modal fade" id="dataSJDetail" tabindex="-1" role="dialog" aria-labelledby="dataModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title fw-bolder" id="dataModalLabel">Detail Barang - <span id="id-sj"></span>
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
                                <th class="text-center">Qty Karton</th>
                                <th class="text-center">Qty Pack</th>
                                <th class="text-center">No. Batch</th>
                            </tr>
                        </thead>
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
