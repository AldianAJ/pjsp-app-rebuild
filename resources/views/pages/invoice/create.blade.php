@extends('layouts.app')

@section('title')
Tambah Invoice
@endsection

@push('after-app-style')
<link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
<style>
    .card {
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.4);
    }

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
    let mainTable, selectedSJ = []; // Variabel untuk menyimpan instance DataTable dan array no_sj yang dipilih
        const saveButton = document.querySelector('#saveButton'); // Mengambil elemen tombol simpan

        // Inisialisasi DataTable untuk tabel utama (datatable-check)
        mainTable = $('#datatable-check').DataTable({
            ajax: {
                url: "{{ route('penjualan.createINV') }}", // URL untuk mengambil data dari server
                data: {
                    type: 'list_sj' // Menambahkan parameter untuk filter data 'list_sj'
                }
            },
            ordering: false, // Menonaktifkan pengurutan di DataTable
            columns: [{
                    data: null,
                    render: (data, type, row, meta) => meta.row + 1 // Menampilkan nomor urut pada kolom pertama
                },
                {
                    data: "no_sj" // Menampilkan kolom "no_sj"
                },
                {
                    data: "nama" // Menampilkan kolom "nama"
                },
                {
                    data: null,
                    render: (data, type, row) => {
                        // Menambahkan tombol "View" untuk melihat detail surat jalan
                        return `<button class="btn btn-secondary waves-effect waves-light btn-detail" style="border-radius: 10px; font-size: 14px; font-weight: 600;" data-bs-toggle="modal" data-bs-target="#detailModal">
                                <i class="fa fa-eye font-size-16 align-middle me-1"></i> View
                            </button>`;
                    },
                    className: 'text-center' // Menambahkan kelas 'text-center' agar tombol berada di tengah
                },
                {
                    data: null,
                    render: (data, type, row) => {
                        // Menambahkan checkbox untuk memilih Surat Jalan (SJ)
                        let checked = selectedSJ.includes(row.no_sj) ? 'checked' :
                        ''; // Menentukan apakah checkbox tercentang atau tidak
                        return `<input type="checkbox" class="form-check-input check-sj" value="${row.no_sj}" ${checked}>`;
                    },
                    className: 'text-center' // Menambahkan kelas 'text-center' agar checkbox berada di tengah
                }
            ],
        });

        // Event listener untuk mengubah status checkbox saat diklik
        $('#datatable-check').on('click', '.check-sj', function() {
            const noSJ = $(this).val(); // Mengambil nilai no_sj dari checkbox
            if ($(this).prop('checked')) {
                selectedSJ.push(noSJ); // Menambahkan no_sj ke array selectedSJ jika checkbox dicentang
            } else {
                selectedSJ = selectedSJ.filter(item => item !==
                noSJ); // Menghapus no_sj dari array jika checkbox tidak dicentang
            }
        });

        // Event listener untuk tombol "View" yang akan membuka modal dengan detail SJ
        $('#datatable-check').on('click', '.btn-detail', function(event) {
            event.stopPropagation(); // Mencegah propagasi klik ke elemen lainnya
            event.preventDefault(); // Mencegah aksi default yang mungkin memicu form submit

            let selectedData = mainTable.row($(this).closest('tr')).data(); // Mendapatkan data baris yang dipilih
            $("#id-sj").text(selectedData.no_sj); // Menampilkan no_sj di modal detail

            // Hapus dan inisialisasi ulang DataTable untuk tabel detail
            if ($.fn.DataTable.isDataTable('#datatable-detail')) {
                $('#datatable-detail').DataTable().clear().destroy(); // Menghancurkan DataTable yang ada
            }

            // Inisialisasi DataTable baru dengan data detail sesuai no_sj yang dipilih
            $('#datatable-detail').DataTable({
                ajax: {
                    type: "GET",
                    url: "{{ route('penjualan.createINV') }}",
                    data: {
                        type: 'list_sj_detail', // Mengambil data detail berdasarkan no_sj
                        no_sj: selectedData.no_sj
                    }
                },
                ordering: false, // Menonaktifkan pengurutan pada DataTable
                columns: [{
                        data: null,
                        render: (data, type, row, meta) => meta.row + 1,
                        className: 'text-center' // Menampilkan angka di tengah
                    },
                    {
                        data: "spek" // Menampilkan kolom "spek"
                    },
                    {
                        data: "qty_karton", // Menampilkan kolom "qty_karton"
                        render: data => new Intl.NumberFormat('id-ID', {
                            minimumFractionDigits: 0,
                            maximumFractionDigits: 2
                        }).format(data), // Format angka dengan format Indonesia
                        className: 'text-right' // Menampilkan angka di sebelah kanan
                    },
                    {
                        data: "qty_total", // Menampilkan kolom "qty_total"
                        render: data => new Intl.NumberFormat('id-ID', {
                            minimumFractionDigits: 0,
                            maximumFractionDigits: 2
                        }).format(data), // Format angka dengan format Indonesia
                        className: 'text-right' // Menampilkan angka di sebelah kanan
                    },
                    {
                        data: "no_batch", // Menampilkan kolom "no_batch"
                        className: 'text-center' // Menampilkan angka di tengah
                    }
                ]
            });

            // Menampilkan modal detail
            $('#dataSJDetail').modal('show');
        });

        // Event listener untuk tombol saveButton
        $('#saveButton').click(function(e) {
            e.preventDefault(); // Mencegah form submit default

            // Mengecek apakah ada Surat Jalan yang dipilih
            if (selectedSJ.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Pemberitahuan',
                    text: 'Silakan pilih setidaknya satu Surat Jalan untuk melanjutkan proses.',
                });
                return; // Menghentikan proses jika tidak ada yang dipilih
            }

            $('#items-container').empty(); // Kosongkan container form sebelum menambahkan data baru

            // Menambahkan input tersembunyi untuk setiap no_sj yang dipilih
            selectedSJ.forEach(noSJ => $('#items-container').append(
                `<input type="hidden" name="no_sj[]" value="${noSJ}">`));

            // Menampilkan konfirmasi kepada pengguna sebelum melanjutkan pengiriman data
            Swal.fire({
                title: 'Apakah data yang anda checklist sudah benar?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sudah',
                cancelButtonText: 'Cek Lagi',
            }).then(result => {
                if (result.isConfirmed) {
                    // Mengirim data ke server jika pengguna menekan 'Sudah'
                    $.ajax({
                        url: "{{ route('penjualan.storeINV') }}",
                        method: 'POST',
                        data: {
                            no_sj: selectedSJ, // Data no_sj yang dipilih
                            _token: '{{ csrf_token() }}', // Token CSRF untuk keamanan
                        },
                        cache: false,
                        success: response => {
                            // Menampilkan notifikasi berdasarkan respons dari server
                            Swal.fire({
                                icon: response.code === 200 ? 'success' : 'error',
                                title: response.code === 200 ? 'Sukses' : 'Error',
                                text: response.message,
                            }).then(() => location
                        .reload()); // Refresh halaman setelah aksi selesai
                        },
                        error: () => {
                            // Menampilkan notifikasi jika terjadi error
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Terjadi kesalahan, silakan coba lagi.',
                            }).then(() => location.reload()); // Refresh halaman setelah error
                        }
                    });
                }
            });
        });
</script>
@endpush

@section('content')
<div class="row">
    <div class="col-xl-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0 font-size-18">Tambah Invoice</h4>

            <div class="page-title-right">
                <ol class="breadcrumb m-0">
                    <li class="breadcrumb-item"><a href="{{ route('penjualan.indexHistoryINV') }}">History Invoice</a></li>
                    <oice class="breadcrumb-item active">Tambah Invoice</oice>
                </ol>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-xl-12">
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
