@extends('layouts.app')

@section('title')
Tambah PO
@endsection

@push('after-app-style')
<link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
<style>
    .form-control {
        border-radius: 10px;
        border: 3px solid #ddd;
        font-weight: 600;
        font-size: 14px;
    }

    .form-control:focus {
        border-color: #f1b44c;
        box-shadow: rgba(253, 174, 75, 0.5);
    }

    .btn-custom {
        border-radius: 10px;
        font-size: 14px;
        font-weight: 600;
    }

    #datatable-spek tbody tr {
        cursor: pointer;
    }

    #datatable-spek tbody tr:hover {
        background-color: #ffdf90;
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
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/autonumeric/4.10.5/autoNumeric.min.js"></script>
<script>
    let selectedItems = [];

        $(document).ready(function() {
            const hargaPerUnitInput = new AutoNumeric('#modal-harga-per-unit', {
                digitGroupSeparator: '.',
                decimalCharacter: ',',
                decimalPlaces: 0,
                allowNegative: false
            });

            const qtyPoInput = new AutoNumeric('#modal-qty-po', {
                digitGroupSeparator: '.',
                decimalCharacter: ',',
                decimalPlaces: 0,
                allowNegative: false
            });

            const totalHargaInput = new AutoNumeric('#modal-total-harga', {
                digitGroupSeparator: '.',
                decimalCharacter: ',',
                decimalPlaces: 0,
                allowNegative: false,
                readOnly: true
            });

            $('#showDataBarangButton').on('click', function() {
                if ($.fn.DataTable.isDataTable('#datatable-spek')) {
                    $('#datatable-spek').DataTable().clear().destroy();
                }

                $('#datatable-spek').DataTable({
                    ajax: {
                        url: "{{ route('penjualan.createPO') }}",
                    },
                    ordering: false,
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
                    ],
                    rowCallback: function(row, data) {
                        $(row).data('satuan1', data.satuan1);
                        $(row).data('konversi1', data.konversi1);
                        $(row).on('click', function() {
                            let konversi1 = $(row).data('konversi1');
                            showQtyModal(data.spek_id, data.spek, data.satuan1,
                                konversi1);
                        });
                    }
                });
                $('#dataSpek').modal('show');
            });

            window.showQtyModal = function(spek_id, spek, satuan1, konversi1) {
                const modal = document.getElementById('qtyModal');
                document.getElementById('modal-spek-id').value = spek_id;
                document.getElementById('modal-spek').value = spek;
                document.getElementById('modal-qty-po').value = '';
                document.getElementById('modal-satuan1').innerText = satuan1;
                document.getElementById('modal-harga-per-unit').value = '';
                document.getElementById('modal-total-harga').value = '';
                document.getElementById('modal-isi-karton').value = konversi1;

                updateHargaPack();
                removeBackdrop();
                $('#dataSpek').modal('hide');
                new bootstrap.Modal(modal).show();
            };

            $('#modal-harga-per-unit').on('input', function() {
                updateHargaPack();
            });

            $('#modal-qty-po').on('input', function() {
                updateTotalHarga();
            });

            function updateHargaPack() {
                const hargaPerUnit = parseInt(document.getElementById('modal-harga-per-unit').value.replace(/\./g,
                    '') || 0);
                const isiKarton = parseInt(document.getElementById('modal-isi-karton').value) || 1;

                const hargaPack = hargaPerUnit / isiKarton;
                document.getElementById('modal-harga-pack').value = hargaPack;

                updateTotalHarga();
            }

            function updateTotalHarga() {
                const qtyPo = parseInt(document.getElementById('modal-qty-po').value.replace(/\./g, '') || 0);
                const hargaPerUnit = parseInt(document.getElementById('modal-harga-per-unit').value.replace(/\./g,
                    '') || 0);

                const totalHarga = qtyPo * hargaPerUnit;
                document.getElementById('modal-total-harga').value = totalHarga;

                totalHargaInput.set(totalHarga);
            }

            $('#qtyModal .btn-primary').on('click', function() {
                addItem();
                $('#qtyModal').modal('hide');
                $('#dataSpek').modal('show');
            });

            $('#qtyModal .tutup-input-qty-btn').on('click', function() {
                $('#qtyModal').modal('hide');
                $('#dataSpek').modal('show');
            });

            function addItem() {
                const spek_id = document.getElementById('modal-spek-id').value;
                const spek = document.getElementById('modal-spek').value;
                const qty_po = parseInt(document.getElementById('modal-qty-po').value.replace(/\./g, '') || 0);
                const satuan1 = document.getElementById('modal-satuan1').innerText;
                const hargaPerUnit = parseInt(document.getElementById('modal-harga-per-unit').value.replace(/\./g,
                    '') || 0);
                const totalHarga = parseInt(document.getElementById('modal-total-harga').value.replace(/\./g, '') ||
                    0);
                const tglKirim = document.querySelector('[name="tgl_krm"]').value;
                const konversi1 = document.getElementById('modal-isi-karton').value;

                if (qty_po <= 0) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Tidak Bisa',
                        text: 'Qty harus lebih dari 0',
                    });
                    return;
                }

                selectedItems.push({
                    spek_id,
                    spek,
                    qty_po,
                    satuan1,
                    harga_per_unit: hargaPerUnit,
                    total_harga: totalHarga,
                    tgl_krm: tglKirim,
                    konversi1
                });
                updateItems();

                hargaPerUnitInput.set(0);
                qtyPoInput.set(0);
                totalHargaInput.set(0);

                document.getElementById('modal-spek-id').value = '';
                document.getElementById('modal-spek').value = '';
                document.getElementById('modal-satuan1').innerText = '';
                document.getElementById('modal-isi-karton').value = '';
            }

            function updateItems() {
                const itemsTable = document.getElementById('selected-items');
                const itemsContainer = document.getElementById('items-container');
                const saveButton = document.getElementById('saveButton');

                itemsTable.innerHTML = selectedItems.map((item, index) => `
            <tr>
                <td>${index + 1}</td>
                <td>${item.spek}</td>
                <td class="text-center">${item.tgl_krm}</td>
                <td class="text-end">${new Intl.NumberFormat('id-ID').format(item.qty_po)}</td>
                <td class="text-center">${item.satuan1}</td>
                <td class="text-end">${new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(item.harga_per_unit)}</td>
                <td class="text-end">${new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(item.total_harga)}</td>
                <td class="text-center">
                    <button class="btn btn-danger waves-effect waves-light" onclick="removeItem(${index})">
                        <i class="bx bxs-trash align-middle font-size-14"></i>
                    </button>
                </td>
            </tr>
        `).join('');

                itemsContainer.innerHTML = selectedItems.map((item, index) => `
            <input type="hidden" name="items[${index}][spek_id]" value="${item.spek_id}">
            <input type="hidden" name="items[${index}][tgl_krm]" value="${item.tgl_krm}">
            <input type="hidden" name="items[${index}][qty_po]" value="${item.qty_po}">
            <input type="hidden" name="items[${index}][satuan1]" value="${item.satuan1}">
            <input type="hidden" name="items[${index}][konversi1]" value="${item.konversi1}">
            <input type="hidden" name="items[${index}][harga_per_unit]" value="${item.harga_per_unit}">
            <input type="hidden" name="items[${index}][total_harga]" value="${item.total_harga}">
        `).join('');

                saveButton.disabled = selectedItems.length === 0;
            }

            window.removeItem = function(index) {
                selectedItems.splice(index, 1);
                updateItems();
            }

            $('#saveButton').click(function(e) {
                e.preventDefault();

                const noPO = $('input[name="no_po"]').val();
                const tglKirim = $('input[name="tgl_krm"]').val();

                if (!noPO || !tglKirim || selectedItems.length === 0) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Semua data harus diisi',
                    });
                    return;
                }

                Swal.fire({
                    title: 'Apakah data yang anda inputkan pada list sudah benar?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sudah',
                    cancelButtonText: 'Cek Lagi',
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ route('penjualan.storePO') }}",
                            type: "POST",
                            data: {
                                no_po: noPO,
                                tgl: tglKirim,
                                items: selectedItems,
                                _token: '{{ csrf_token() }}',
                            },
                            cache: false,
                            success: function(response) {
                                if (response.code === 200) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Sukses',
                                        text: response.message,
                                    }).then(() => {
                                        location.reload();
                                    });
                                } else {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Gagal',
                                        text: response.message,
                                    }).then(() => {
                                        location.reload();
                                    });
                                }
                            },
                            error: function() {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Terjadi Kesalahan',
                                    text: 'Silakan coba lagi nanti',
                                }).then(() => {
                                    location.reload();
                                });
                            }
                        });
                    }
                });
            });

            function removeBackdrop() {
                $('.modal-backdrop').remove();
                $('body').removeClass('modal-open');
            }
        });
</script>
@endpush

@section('content')
<!-- Page Title -->
<div class="row">
    <div class="col-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0 font-size-18">Tambah PO</h4>
        </div>
    </div>
</div>

<!-- Main Form -->
<div class="row">
    <div class="col-md-12">
        <!-- Display validation errors -->
        @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <h3 class="card-title fw-bolder">Data Transaksi</h3>
                <form action="{{ route('penjualan.storePO') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group mt-3">
                        <label for="no_po">No. PO :</label>
                        <input type="text" class="form-control" name="no_po" value="{{ old('no_po') }}" required>
                    </div>
                    <div class="form-group mt-3">
                        <label for="tgl">Tanggal :</label>
                        <input type="date" class="form-control" name="tgl"
                            value="{{ old('tgl', \Carbon\Carbon::now()->format('Y-m-d')) }}" required>
                    </div>
                    <div id="items-container"></div> <!-- Container for items input fields -->
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary waves-effect waves-light btn-custom"
                            id="saveButton" disabled>
                            <i class="bx bx bxs-save align-middle me-2 font-size-18"></i>Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <button type="button" class="btn btn-dark waves-effect waves-light btn-custom" id="showDataBarangButton">
            <i class="bx bx-plus-circle align-middle me-2 font-size-18"></i>Tambah Data Barang
        </button>
    </div>
</div>

<div class="modal fade" id="dataSpek" tabindex="-1" role="dialog" aria-labelledby="dataSpekLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title fw-bolder" id="dataSpekLabel">Data Barang</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <div class="table-responsive">
                            <table class="table align-middle table-nowrap table-bordered" id="datatable-spek">
                                <thead class="table-light">
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Barang</th>
                                        <th>Detail Barang</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="mt-3">
                    <button type="button" class="btn btn-secondary btn-custom" data-bs-dismiss="modal">Selesai</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="qtyModal" tabindex="-1" role="dialog" aria-labelledby="qtyModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title fw-bolder" id="qtyModalLabel">Input Qty</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="modal-spek-id">
                <div class="mb-3 d-flex">
                    <div class="me-2 w-50">
                        <label for="modal-spek" class="form-label">Nama Barang :</label>
                        <input type="text" class="form-control" id="modal-spek" readonly>
                    </div>
                    <div class="w-50">
                        <label for="tgl">Tanggal Kirim :</label>
                        <input type="date" class="form-control" name="tgl_krm"
                            value="{{ old('tgl', \Carbon\Carbon::now()->format('Y-m-d')) }}" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="modal-qty-po" class="form-label">Qty :</label>
                        <div class="d-flex align-items-center">
                            <input type="text" inputmode="numeric" class="form-control text-end me-2" id="modal-qty-po"
                                min="1" required>
                            <label for="modal-satuan1" class="form-label fw-bolder" id="modal-satuan1"></label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="modal-harga-per-unit" class="form-label">Harga per unit :</label>
                        <input type="text" inputmode="numeric" class="form-control text-end" id="modal-harga-per-unit"
                            min="1" required>
                    </div>
                </div>
                <div>
                    <label for="modal-total-harga" class="form-label">Total Harga :</label>
                    <input type="text" inputmode="numeric" class="form-control text-end" id="modal-total-harga" min="1"
                        readonly>
                </div>
                <input type="hidden" id="modal-isi-karton">
                <input type="hidden" id="modal-harga-pack">
                <input type="hidden" id="modal-isi-karton">
                <div class="mt-3">
                    <button type="button" class="btn btn-primary btn-custom me-2" onclick="addItem()">Tambah</button>
                    <button type="button" class="btn btn-secondary tutup-input-qty-btn btn-custom"
                        data-bs-dismiss="modal">Sebelumnya</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-12 mt-2">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title fw-bolder mb-4">List PO</h4>
                <div class="table-responsive">
                    <table class="table align-middle table-nowrap table-bordered" id="selected-items-table">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Nama</th>
                                <th class="text-center">Tgl Kirim</th>
                                <th class="text-center">Qty</th>
                                <th class="text-center">Satuan</th>
                                <th class="text-center">Harga / Unit</th>
                                <th class="text-center">Total Harga</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="selected-items">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
