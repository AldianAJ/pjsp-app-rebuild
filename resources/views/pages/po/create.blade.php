@extends('layouts.app')

@section('title')
    Tambah PO
@endsection

@push('after-app-style')
    <link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
    <style>
        .card {
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.4);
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

        .input-group-text {
            border-top-left-radius: 10px;
            border-bottom-left-radius: 10px;
        }

        #datatable-spek tbody tr {
            cursor: pointer;
        }

        #datatable-spek tbody tr:hover {
            background-color: #FFE4A5;
        }

        .text-center {
            text-align: center !important;
        }

        .text-end {
            text-align: right !important;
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
    <!-- Responsive examples -->
    <script src="{{ asset('assets/libs/datatables.net-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net-responsive-bs4/js/responsive.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/js/pages/datatables.init.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/autonumeric/4.10.5/autoNumeric.min.js"></script>
    <script>
        let selectedItems = [];

        $(document).ready(function () {
            const options = {
                digitGroupSeparator: '.',
                decimalCharacter: ',',
                decimalPlaces: 0,
                allowNegative: false
            };

            const hargaPerUnitInput = new AutoNumeric('#modal-harga-per-unit', options);
            const qtyPoInput = new AutoNumeric('#modal-qty-po', options);
            const totalHargaInput = new AutoNumeric('#modal-total-harga', {
                ...options,
                readOnly: true
            });

            // Define modalHargaPack variable
            const modalHargaPack = document.getElementById('modal-harga-pack'); // <-- Fix this line

            $('#showDataBarangButton').on('click', function () {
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
                        render: (data, type, row, meta) => meta.row + 1,
                        className: 'text-center'
                    },
                    {
                        data: "nm_brg"
                    },
                    {
                        data: "spek"
                    },
                    ],
                    rowCallback: function (row, data) {
                        $(row).on('click', function () {
                            showQtyModal(data.spek_id, data.spek, data.satuan1, data
                                .konversi1);
                        });
                    }
                });
                $('#dataSpek').modal('show');
            });

            // Mendeklarasikan elemen global yang bisa diakses oleh semua fungsi
            const modalSpekId = document.getElementById('modal-spek-id');
            const modalSpek = document.getElementById('modal-spek');
            const modalQtyPo = document.getElementById('modal-qty-po');
            const modalSatuan1 = document.getElementById('modal-satuan1');
            const modalHargaPerUnit = document.getElementById('modal-harga-per-unit');
            const modalTotalHarga = document.getElementById('modal-total-harga');
            const modalIsiKarton = document.getElementById('modal-isi-karton');
            const tglKirim = document.querySelector('#tgl_krm'); // Mendefinisikan tglKirim

            const updateHargaPack = () => {
                const hargaPerUnit = parseInt(modalHargaPerUnit.value.replace(/\./g, '') || 0);
                const isiKarton = parseInt(modalIsiKarton.value) || 1;

                modalHargaPack.value = hargaPerUnit / isiKarton; // Update harga pack
                updateTotalHarga();
            };

            const updateTotalHarga = () => {
                const qtyPo = parseInt(modalQtyPo.value.replace(/\./g, '') || 0);
                const hargaPerUnit = parseInt(modalHargaPerUnit.value.replace(/\./g, '') || 0);

                modalTotalHarga.value = qtyPo * hargaPerUnit;
                totalHargaInput.set(modalTotalHarga.value);
            };

            // Fungsi untuk menampilkan modal dan mengatur elemen-elemen terkait
            window.showQtyModal = function (spek_id, spek, satuan1, konversi1) {
                // Mengatur nilai-nilai pada elemen modal
                modalSpekId.value = spek_id;
                modalSpek.value = spek;
                modalQtyPo.value = '';
                modalSatuan1.innerText = satuan1;
                modalHargaPerUnit.value = '';
                modalTotalHarga.value = '';
                modalIsiKarton.value = konversi1;

                updateHargaPack();
                removeBackdrop();
                $('#dataSpek').modal('hide');
                new bootstrap.Modal(document.getElementById('qtyModal')).show();
            };

            // Menambahkan event listener setelah fungsi didefinisikan
            $('#modal-harga-per-unit').on('input', updateHargaPack);
            $('#modal-qty-po').on('input', updateTotalHarga);


            $('#qtyModal .btn-primary').on('click', function () {
                addItem();
                $('#qtyModal').modal('hide');
                $('#dataSpek').modal('show');
            });

            $('#qtyModal .tutup-input-qty-btn').on('click', function () {
                $('#qtyModal').modal('hide');
                $('#dataSpek').modal('show');
            });

            $('#modal-qty-po, #modal-harga-per-unit').on('keypress', function (e) {
                if (e.which === 13) { // Check if Enter key is pressed
                    e.preventDefault(); // Prevent form submission (if inside a form)
                    addItem(); // Trigger the addItem function
                    $('#qtyModal').modal('hide'); // Hide the modal after adding item
                    $('#dataSpek').modal('show'); // Show the dataSpek modal again
                }
            });

            // Add new item to selectedItems
            function addItem() {
                const spek_id = modalSpekId.value;
                const spek = modalSpek.value;
                const qty_po = parseInt(modalQtyPo.value.replace(/\./g, '') || 0);
                const satuan1 = modalSatuan1.innerText;
                const hargaPerUnit = parseInt(modalHargaPerUnit.value.replace(/\./g, '') || 0);
                const totalHarga = parseInt(modalTotalHarga.value.replace(/\./g, '') || 0);
                const tglKirimValue = tglKirim.value;
                const konversi1 = parseInt(modalIsiKarton.value) || 1;

                if (isNaN(qty_po) || qty_po === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Pemberitahuan',
                        text: 'Qty tidak boleh kosong atau 0',
                    });
                    return;
                }

                if (isNaN(hargaPerUnit) || hargaPerUnit === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Pemberitahuan',
                        text: 'Harga tidak boleh kosong atau 0',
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
                    tgl_krm: tglKirimValue,
                    konversi1
                });

                updateItems();
                hargaPerUnitInput.set(0);
                qtyPoInput.set(0);
                totalHargaInput.set(0);

                modalSpekId.value = '';
                modalSpek.value = '';
                modalSatuan1.innerText = '';
                modalIsiKarton.value = '';
            }

            function updateItems() {
                const itemsContainer = document.getElementById('items-container');
                $('#list-po').toggle(selectedItems.length > 0);

                itemsContainer.innerHTML = selectedItems.map((item, index) =>
                    `<input type="hidden" name="items[${index}][spek_id]" value="${item.spek_id}">
                 <input type="hidden" name="items[${index}][tgl_krm]" value="${item.tgl_krm}">
                 <input type="hidden" name="items[${index}][qty_po]" value="${item.qty_po}">
                 <input type="hidden" name="items[${index}][konversi1]" value="${item.konversi1}">
                 <input type="hidden" name="items[${index}][harga_per_unit]" value="${item.harga_per_unit}">
                 <input type="hidden" name="items[${index}][total_harga]" value="${item.total_harga}">`
                ).join('');

                if ($.fn.dataTable.isDataTable('#selected-items-table')) {
                    $('#selected-items-table').DataTable().clear().destroy();
                }

                const table = $('#selected-items-table').DataTable({
                    pageLength: 5,
                    lengthMenu: [5, 10, 25, 50],
                    ordering: false,
                });

                table.clear();
                selectedItems.forEach((item, index) => {
                    table.row.add([
                        `<td class="text-center">${index + 1}</td>`, // # Column (Center)
                        `<td>${item.spek}</td>`, // Spek (Left aligned)
                        `<td class="text-center">${new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }).format(new Date(item.tgl_krm))}</td>`, // Tanggal Kirim (Center)
                        `<td class="text-end">${new Intl.NumberFormat('id-ID').format(item.qty_po)}</td>`, // Qty PO (Right aligned)
                        `<td class="text-center">${item.satuan1}</td>`, // Satuan (Center)
                        `<td class="text-end">${new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(item.harga_per_unit)}</td>`, // Harga per Unit (Right aligned)
                        `<td class="text-end">${new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(item.total_harga)}</td>`, // Total Harga (Right aligned)
                        `<td class="text-center">
                    <button class="btn btn-danger waves-effect waves-light btn-custom" onclick="removeItem(${index})">
                        <i class="bx bxs-trash align-middle font-size-14"></i>
                    </button>
                </td>` // Button
                    ]).draw(false);
                });

            }

            window.removeItem = function (index) {
                selectedItems.splice(index, 1);
                updateItems();
            }

            $('#saveButton').click(function (e) {
                e.preventDefault();

                const noPO = $('#no_po').val();
                const tglKirim = $('#tgl').val();

                const warnings = [{
                    condition: !noPO,
                    message: 'Data no. po, diisi terlebih dahulu!'
                },
                {
                    condition: selectedItems.length === 0,
                    message: 'Silahkan tambahkan setidaknya satu item.'
                }
                ];

                for (let warning of warnings) {
                    if (warning.condition) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Pemberitahuan',
                            text: warning.message,
                        });
                        return;
                    }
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
                            success: (response) => {
                                Swal.fire({
                                    icon: response.code === 200 ? 'success' :
                                        'error',
                                    title: response.code === 200 ? 'Sukses' :
                                        'Gagal',
                                    text: response.message,
                                }).then(() => location.reload());
                            },
                            error: () => {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Terjadi Kesalahan',
                                    text: 'Silakan coba lagi nanti',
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
        });
    </script>
@endpush

@section('content')
    <!-- Page Title -->
    <div class="row">
        <div class="col-xl-12">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <h4 class="mb-sm-0 font-size-18">Tambah PO</h4>
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('penjualan.indexHistoryPO') }}">History PO</a></li>
                        <li class="breadcrumb-item active">Tambah PO</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-6">
            <div class="card">
                <div class="card-body">
                    <h3 class="card-title fw-bolder">Data Transaksi</h3>
                    <form action="{{ route('penjualan.storePO') }}" method="post" enctype="multipart/form-data">
                        @csrf
                        <div class="row">
                            <div class="col-lg-6 mt-3">
                                <label for="no_po">No. PO :</label>
                                <input type="text" class="form-control" name="no_po" id="no_po" value="{{ old('no_po') }}"
                                    required>
                            </div>
                            <div class="col-lg-6 mt-3">
                                <label for="tgl">Tanggal :</label>
                                <input type="date" class="form-control" name="tgl" id="tgl"
                                    value="{{ old('tgl', \Carbon\Carbon::now()->format('Y-m-d')) }}" required>
                            </div>
                        </div>
                        <div id="items-container"></div> <!-- Container for items input fields -->
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary waves-effect waves-light btn-custom"
                                id="saveButton">
                                <i class="bx bx bxs-save align-middle me-2 font-size-18"></i>Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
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
                        <div class="col-xl-12">
                            <div class="table-responsive">
                                <table class="table align-middle table-nowrap table-bordered" id="datatable-spek">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center">No</th>
                                            <th class="text-center">Nama Barang</th>
                                            <th class="text-center">Detail Barang</th>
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
                            <input type="date" class="form-control" name="tgl_krm" id="tgl_krm"
                                value="{{ old('tgl', \Carbon\Carbon::now()->format('Y-m-d')) }}" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-lg-6 mb-3">
                            <label for="modal-qty-po" class="form-label">Qty :</label>
                            <div class="d-flex align-items-center">
                                <input type="text" inputmode="numeric" class="form-control text-end me-2" id="modal-qty-po"
                                    min="1" value="0" required>
                                <label for="modal-satuan1" class="form-label fw-bolder" id="modal-satuan1"></label>
                            </div>
                        </div>
                        <div class="col-lg-6 mb-3">
                            <label for="modal-harga-per-unit" class="form-label">Harga per unit :</label>
                            <div class="input-group">
                                <span class="input-group-text fw-bolder">Rp</span>
                                <input type="text" inputmode="numeric" class="form-control text-end"
                                    id="modal-harga-per-unit" min="1" value="0" required>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label for="modal-total-harga" class="form-label">Total Harga :</label>
                        <div class="input-group">
                            <span class="input-group-text fw-bolder">Rp</span>
                            <input type="text" inputmode="numeric" class="form-control text-end" id="modal-total-harga"
                                min="1" readonly>
                        </div>
                    </div>
                    <input type="hidden" id="modal-isi-karton">
                    <input type="hidden" id="modal-harga-pack">
                    <div class="mt-3">
                        <button type="button" class="btn btn-primary btn-custom me-2" onclick="addItem()">Tambah</button>
                        <button type="button" class="btn btn-secondary tutup-input-qty-btn btn-custom"
                            data-bs-dismiss="modal">Sebelumnya</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row" id="list-po" style="display: none;">
        <div class="col-lg-12 mt-2">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title fw-bolder mb-4">List PO</h4>
                    <div class="table-responsive">
                        <table class="table align-middle table-nowrap table-bordered" id="selected-items-table">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center">No</th>
                                    <th class="text-center">Nama</th>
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
