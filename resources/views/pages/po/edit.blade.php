@extends('layouts.app')

@section('title')
    Edit PO
@endsection

@push('after-app-style')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/datatables.net-colresize-unofficial@latest/jquery.dataTables.colResize.css"
        rel="stylesheet">

    <style>
        .card {
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.4);
        }

        .select2-container .select2-selection--single {
            padding: 0.30rem 0.45rem;
            height: 38.2px;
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

        .required-label::after {
            content: '*';
            color: red;
            font-size: 12px;
            margin-left: 5px;
        }

        .text-right {
            text-align: right;
        }

        #datatable-spek tbody tr {
            cursor: pointer;
        }

        #datatable-spek tbody tr:hover {
            background-color: #ffE4A5;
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
    <script src="{{ asset('assets/js/pages/datatables.init.js') }}"></script>
    <script src="{{ asset('assets/libs/sweetalert2/sweetalert2.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/autonumeric/4.10.5/autoNumeric.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/datatables.net-colresize-unofficial@latest/jquery.dataTables.colResize.js">
    </script>

    <script>
        let table;
        let addedRow = null;
        let selectedItems = [];

        $(document).ready(function() {
            var no_po = "{{ $no_po }}";
            var dataTableInitialized = false;

            const formatTanggal = (date) => {
                const d = new Date(date);
                return isNaN(d) ? 'Invalid date' : d.toLocaleDateString('id-ID');
            };

            const formatTanggalToDB = (date) => {
                const d = new Date(date);
                return isNaN(d) ? 'Invalid date' : d.toISOString().split('T')[0];
            };

            const formatCurrency = (value) => {
                return new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 2
                }).format(value);
            };

            const formatNumber = (value) => {
                return new Intl.NumberFormat('id-ID', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 2
                }).format(value);
            };

            const initAutoNumeric = ($row) => {
                new AutoNumeric($row.find('.qty-po-input')[0], {
                    digitGroupSeparator: '.',
                    decimalCharacter: ',',
                    decimalPlaces: 0,
                    unformatOnSubmit: true,
                });

                new AutoNumeric($row.find('.harga-po-input')[0], {
                    digitGroupSeparator: '.',
                    decimalCharacter: ',',
                    decimalPlaces: 0,
                    currencySymbol: 'Rp ',
                    currencySymbolPlacement: 'p',
                    unformatOnSubmit: true,
                });
            };

            const updateRowTotal = ($row) => {
                const qty = AutoNumeric.getNumber($row.find('.qty-po-input')[0]);
                const harga = AutoNumeric.getNumber($row.find('.harga-po-input')[0]);
                const total = qty * harga;
                $row.find('.total').text(total.toLocaleString('id-ID'));
                return {
                    qty,
                    harga,
                    total
                };
            };

            const toggleEditMode = ($row, enable) => {
                $row.find('.qty-po, .harga-po, .tgl-krm').toggleClass('d-none', enable);
                $row.find('.qty-po-input, .harga-po-input, .tgl-krm-input').toggleClass('d-none', !enable);
                $row.find('.edit-btn, .delete-btn').toggleClass('d-none', enable);
                $row.find('.save-btn, .cancel-btn').toggleClass('d-none', !enable);
                if (enable) initAutoNumeric($row);
            };

            function initializeDataTable() {
                table = $('#datatable-detail').DataTable({
                    ajax: {
                        url: "{{ url('penjualan-po/history/edit') }}/" + no_po,
                        data: {
                            type: 'details'
                        },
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
                        {
                            data: "qty_po",
                            render: (data) =>
                                `
                    <span class="qty-po">${formatNumber(data)}</span>
                    <input type="text" inputmode="numeric" class="form-control text-right qty-po-input d-none" style="width: 6rem;" value="${data}">`,
                            className: 'text-right'
                        },
                        {
                            data: "satuan_po",
                            className: 'text-center'
                        },
                        {
                            data: "harga_po",
                            render: (data) =>
                                `
                    <span class="harga-po">${formatCurrency(data)}</span>
                    <input type="text" inputmode="numeric" class="form-control text-right harga-po-input d-none" style="width: 8rem;" value="${data}">`,
                            className: 'text-right'
                        },
                        {
                            data: "total",
                            render: (data) => `<span class="total">${formatCurrency(data)}</span>`,
                            className: 'text-right'
                        },
                        {
                            data: "tgl_krm",
                            render: (data) =>
                                `
                    <span class="tgl-krm">${formatTanggal(data)}</span>
                    <input type="date" class="form-control tgl-krm-input d-none" value="${formatTanggalToDB(data)}">`,
                            className: 'text-center'
                        },
                        {
                            data: null,
                            render: () =>
                                `
                    <button class="btn btn-success btn-custom edit-btn me-1"><i class="bx bx-edit"></i> Edit</button>
                    <button class="btn btn-danger btn-custom delete-btn"><i class="bx bx-trash"></i> Hapus</button>
                    <button class="btn btn-danger btn-custom cancel-btn me-1 d-none"><i class="bx bx-x-circle"></i> Batal</button>
                    <button class="btn btn-primary btn-custom save-btn d-none"><i class="bx bx-save"></i> Simpan</button>`
                        }
                    ],
                    rowCallback: function(row, data) {
                        $(row).attr('data-id', data.id);
                        $(row).attr('data-spek-id', data.spek_id);
                    }
                });
            }

            $('#editDataBarang').on('click', function() {
                $('#editDataBarangModal').modal('show');
                if (!dataTableInitialized) {
                    initializeDataTable();
                    dataTableInitialized = true;
                }
            });

            $('#editDataBarangModal').on('click', '.edit-btn', function() {
                const $row = $(this).closest('tr');
                toggleEditMode($row, true);
            });

            $('#editDataBarangModal').on('click', '.save-btn', function() {
                const $row = $(this).closest('tr');
                const {
                    qty,
                    harga,
                    total
                } = updateRowTotal($row);
                const id = $row.data('id');
                const tglKrm = formatTanggalToDB($row.find('.tgl-krm-input').val());

                Swal.fire({
                    title: 'Apakah data yang akan anda ubah sudah benar?',
                    showCancelButton: true,
                    confirmButtonText: 'Sudah',
                    cancelButtonText: 'Cek Lagi',
                    icon: 'question',
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ route('penjualan.updateHistoryPO', ['no_po' => $no_po]) }}",
                            method: 'POST',
                            data: {
                                no_po: "{{ $no_po }}",
                                last: 'edit',
                                items: [{
                                    id: id,
                                    qty_po: qty,
                                    harga_per_unit: harga,
                                    total_harga: total,
                                    tgl_krm: tglKrm
                                }],
                                _token: "{{ csrf_token() }}",
                            },
                            success: function(response) {
                                if (response.code === 200) {
                                    $row.find('.qty-po').text(qty);
                                    $row.find('.harga-po').text(harga);
                                    $row.find('.total').text(formatCurrency(total));
                                    $row.find('.tgl-krm').text(formatTanggal(tglKrm));
                                    toggleEditMode($row, false);
                                    Swal.fire({
                                            icon: 'success',
                                            title: 'Sukses',
                                            text: response.messageEdit
                                        })
                                        .then(() => location.reload());
                                } else {
                                    Swal.fire({
                                            icon: 'error',
                                            title: response.message
                                        })
                                        .then(() => location.reload());
                                }
                            },
                        });
                    }
                });
            });

            $('#editDataBarangModal').on('click', '.cancel-btn', function() {
                const $row = $(this).closest('tr');
                toggleEditMode($row, false);
            });

            $('#editDataBarangModal').on('input', '.qty-po-input, .harga-po-input', function() {
                const $row = $(this).closest('tr');
                updateRowTotal($row);
            });

            // 🗑 DELETE
            $('#editDataBarangModal').on('click', '.delete-btn', function() {
                const $row = $(this).closest('tr');
                const id = $row.data('id');
                const spek_id = $row.data('spek-id');

                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    text: "Data ini akan dihapus.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ route('penjualan.POdestroyDetail', ['no_po' => $no_po]) }}",
                            method: 'GET',
                            data: {
                                id: id,
                                _token: "{{ csrf_token() }}",
                            },
                            success: (response) => {
                                const {
                                    code,
                                    message
                                } = response;
                                const icon = code === 200 ? 'success' : 'error';
                                const title = code === 200 ? 'Sukses' : 'Error';
                                Swal.fire({
                                    icon,
                                    title,
                                    text: message
                                }).then(() => {
                                    if (code === 200) {
                                        $('#datatable-detail').DataTable().row(
                                            $row).remove().draw();
                                    }
                                    location.reload();
                                });
                            },
                            error: (xhr) => {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: 'Terjadi kesalahan, silakan coba lagi.',
                                });
                            }
                        });
                    }
                });
            });

            const formatDate = (dateStr) => new Intl.DateTimeFormat('id-ID', {
                day: '2-digit',
                month: 'long',
                year: 'numeric'
            }).format(new Date(dateStr));

            function parseAutoNumeric(value) {
                return parseInt((value || '0').replace(/\./g, '')) || 0;
            }

            function resetAutoNumeric(...inputs) {
                inputs.forEach(input => input.set(0));
            }

            function hiddenInput(name, value) {
                return `<input type="hidden" name="${name}" value="${value}">`;
            }

            function removeBackdrop() {
                $('.modal-backdrop').remove();
                $('body').removeClass('modal-open');
            }

            function validateHeader(items) {
                const warnings = [{
                    condition: items.length === 0,
                    message: 'Silahkan tambahkan setidaknya satu item.'
                }];

                for (let warning of warnings) {
                    if (warning.condition) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Pemberitahuan',
                            text: warning.message
                        });
                        return false;
                    }
                }
                return true;
            }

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

            const modalSpekId = $('#modal-spek-id');
            const modalSpek = $('#modal-spek');
            const modalQtyPo = $('#modal-qty-po');
            const modalSatuan1 = $('#modal-satuan1');
            const modalHargaPerUnit = $('#modal-harga-per-unit');
            const modalTotalHarga = $('#modal-total-harga');
            const modalIsiKarton = $('#modal-isi-karton');
            const tglKirim = $('#tgl_krm');

            let selectedItems = [];

            $('#tambahDataBarang').on('click', function() {
                if ($.fn.DataTable.isDataTable('#datatable-spek')) {
                    $('#datatable-spek').DataTable().clear().destroy();
                }

                $('#datatable-spek').DataTable({
                    ajax: {
                        url: "{{ route('penjualan.createPO') }}"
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
                    rowCallback: function(row, data) {
                        $(row).on('click', function() {
                            showQtyModal(data.spek_id, data.spek, data.satuan1, data
                                .konversi1);
                        });
                    }
                });
                $('#dataSpek').modal('show');
            });

            window.showQtyModal = (spek_id, spek, satuan1, konversi1) => {
                modalSpekId.val(spek_id);
                modalSpek.val(spek);
                modalQtyPo.val('');
                modalSatuan1.text(satuan1);
                modalHargaPerUnit.val('');
                modalTotalHarga.val('');
                modalIsiKarton.val(konversi1);

                removeBackdrop();
                updateHargaPack();
                $('#dataSpek').modal('hide');
                new bootstrap.Modal($('#qtyModal')[0]).show();
            };

            $('#modal-harga-per-unit, #modal-qty-po').on('input', updateHargaPack);

            function updateHargaPack() {
                const hargaPerUnit = parseAutoNumeric(modalHargaPerUnit.val());
                const isiKarton = parseInt(modalIsiKarton.val()) || 1;
                $('#modal-harga-pack').val(hargaPerUnit / isiKarton);
                updateTotalHarga();
            }

            function updateTotalHarga() {
                const qtyPo = parseAutoNumeric(modalQtyPo.val());
                const hargaPerUnit = parseAutoNumeric(modalHargaPerUnit.val());
                const totalHarga = qtyPo * hargaPerUnit;
                modalTotalHarga.val(totalHarga);
                totalHargaInput.set(totalHarga);
            }

            $('#qtyModal .add-item').on('click', function() {
                addItem();
                $('#qtyModal').modal('hide');
                $('#dataSpek').modal('show');
            });

            $('#qtyModal .tutup-input-qty-btn').on('click', function() {
                $('#qtyModal').modal('hide');
                $('#dataSpek').modal('show');
            });

            function addItem() {
                const qtyPo = parseAutoNumeric(modalQtyPo.val());
                if (qtyPo <= 0) {
                    return Swal.fire({
                        icon: 'warning',
                        title: 'Pemberitahuan',
                        text: 'Qty tidak boleh kosong atau 0'
                    });
                }

                const item = {
                    spek_id: modalSpekId.val(),
                    spek: modalSpek.val(),
                    qty_po: qtyPo,
                    satuan1: modalSatuan1.text(),
                    harga_per_unit: parseAutoNumeric(modalHargaPerUnit.val()),
                    total_harga: parseAutoNumeric(modalTotalHarga.val()),
                    tgl_krm: tglKirim.val(),
                    konversi1: parseInt(modalIsiKarton.val()) || 1
                };

                selectedItems.push(item);
                updateItems();
                resetAutoNumeric(hargaPerUnitInput, qtyPoInput, totalHargaInput);
                modalSpekId.val('');
                modalSpek.val('');
                modalSatuan1.text('');
                modalIsiKarton.val('');
            }

            const updateItems = () => {
                const itemsTable = $('#selected-items');
                const itemsContainer = $('#items-container');
                itemsTable.html("");

                let totalQtyPo = 0;
                let totalHarga = 0;

                selectedItems.forEach((item, index) => {
                    totalQtyPo += item.qty_po;
                    totalHarga += item.total_harga;

                    itemsTable.append(`
                    <tr>
                        <td class="text-center">${index + 1}</td>
                        <td>${item.spek}</td>
                        <td class="text-center">${formatDate(item.tgl_krm)}</td>
                        <td class="text-end">${formatNumber(item.qty_po)}</td>
                        <td class="text-center">${item.satuan1}</td>
                        <td class="text-end">${formatCurrency(item.harga_per_unit)}</td>
                        <td class="text-end">${formatCurrency(item.total_harga)}</td>
                        <td class="text-center">
                            <button class="btn btn-danger waves-effect waves-light btn-custom" onclick="removeItem(${index})">
                                <i class="bx bxs-trash align-middle font-size-14"></i>
                            </button>
                        </td>
                    </tr>
                `);
                });

                $('#total-qty-po').text(formatNumber(totalQtyPo));
                $('#total-harga').text(formatCurrency(totalHarga));

                itemsContainer.html(selectedItems.map((item, index) => `
                ${hiddenInput(`items[${index}][spek_id]`, item.spek_id)}
                ${hiddenInput(`items[${index}][tgl_krm]`, item.tgl_krm)}
                ${hiddenInput(`items[${index}][qty_po]`, item.qty_po)}
                ${hiddenInput(`items[${index}][satuan1]`, item.satuan1)}
                ${hiddenInput(`items[${index}][konversi1]`, item.konversi1)}
                ${hiddenInput(`items[${index}][harga_per_unit]`, item.harga_per_unit)}
                ${hiddenInput(`items[${index}][total_harga]`, item.total_harga)}
            `).join(''));

                $('#list-po').toggle(selectedItems.length > 0);

                if (!$.fn.DataTable.isDataTable('#selected-items-table')) {
                    $('#selected-items-table').DataTable({
                        pageLength: 10,
                        lengthMenu: [10, 25, 50],
                        ordering: false
                    });
                } else {
                    $('#selected-items-table').DataTable().clear().rows.add($(itemsTable).find('tr')).draw();
                }
            };

            window.removeItem = function(index) {
                selectedItems.splice(index, 1);
                updateItems();
            };

            $('#saveButton').click(function(e) {
                e.preventDefault();

                if (!validateHeader(selectedItems)) return;

                Swal.fire({
                    title: 'Apakah data item baru yang anda inputkan pada list sudah benar?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sudah',
                    cancelButtonText: 'Cek Lagi',
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ route('penjualan.updateHistoryPO', ['no_po' => $no_po]) }}",
                            type: "POST",
                            data: {
                                no_po: "{{ $no_po }}",
                                last: 'create',
                                items: selectedItems,
                                _token: '{{ csrf_token() }}',
                            },
                            success: (response) => {
                                Swal.fire({
                                    icon: response.code === 200 ? 'success' :
                                        'error',
                                    title: response.code === 200 ? 'Sukses' :
                                        'Gagal',
                                    text: response.messageCreate,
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
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <h4 class="mb-sm-0 font-size-18"> @yield('title')</h4>
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('penjualan.indexHistoryPO') }}">History PO</a></li>
                        <li class="breadcrumb-item active"> @yield('title')</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 col-sm-6 col-md-4 col-xl-2 mb-3 mb-md-0">
            <label for="no_req" class="form-label fw-bold">No. PO</label>
            <input type="text" name="no_po" id="no_po" class="form-control" value="{{ $no_pos }}" readonly>
        </div>
        <div class="col-12 col-sm-6 col-md-4 col-xl-2">
            <label for="tgl" class="form-label fw-bold">Tanggal PO</label>
            <input type="date" class="form-control" name="tgl" value="{{ $tgl }}" readonly>
        </div>
        <div class="col-12 col-sm-auto" style="margin-top: 1.7rem;">
            <button type="button" class="btn btn-dark waves-effect waves-light btn-custom" id="editDataBarang"
                data-toggle="modal" data-target="#editDataBarangModal">
                <i class="bx bx-edit align-middle me-2 font-size-16"></i>Edit Data Barang
            </button>
        </div>
        <div class="col-12 col-sm-auto" style="margin-top: 1.7rem;">
            <button type="button" class="btn btn-dark waves-effect waves-light btn-custom" id="tambahDataBarang"
                data-toggle="modal" data-target="#tambahDataBarangModal">
                <i class="bx bx-plus-circle align-middle me-2 font-size-16"></i>Tambah Data Barang
            </button>
        </div>
    </div>

    <div class="modal modal-xl fade" id="editDataBarangModal" tabindex="-1" role="dialog"
        aria-labelledby="editDataBarangModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title fw-bolder" id="editDataBarangModalLabel">Data Barang</h4>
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
                                    <th class="text-center">Satuan</th>
                                    <th class="text-center">Harga / Unit</th>
                                    <th class="text-center">Total Harga</th>
                                    <th class="text-center">Tgl Kirim</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer justify-content-start">
                    <button type="button" class="btn btn-secondary btn-selesai btn-custom"
                        data-bs-dismiss="modal">Selesai</button>
                </div>
            </div>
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
                    <div class="mt-3">
                        <button type="button" class="btn btn-secondary btn-custom"
                            data-bs-dismiss="modal">Selesai</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="qtyModal" tabindex="-1" role="dialog" aria-labelledby="qtyModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title fw-bolder" id="qtyModalLabel">Input Qty</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="modal-spek-id">
                    <div class="row">
                        <div class="col-xl-6 mb-3">
                            <label for="modal-spek" class="form-label">Nama Barang</label>
                            <input type="text" class="form-control" id="modal-spek" readonly>
                        </div>
                        <div class="col-xl-6 mb-3">
                            <label for="tgl" class="required-label fw-bold" data-bs-toggle="tooltip"
                                data-bs-placement="top" title="Wajib diisi">Tanggal Kirim</label>
                            <input type="date" class="form-control" name="tgl_krm" id="tgl_krm"
                                value="{{ now()->format('Y-m-d') }}" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-xl-6 mb-3">
                            <label for="modal-qty-po" class="required-label fw-bold" data-bs-toggle="tooltip"
                                data-bs-placement="top" title="Wajib diisi">Qty</label>
                            <div class="d-flex align-items-center">
                                <input type="text" inputmode="numeric" class="form-control text-end me-2"
                                    id="modal-qty-po" min="1" value="0" required>
                                <label for="modal-satuan1" class="form-label fw-bolder" id="modal-satuan1"></label>
                            </div>
                        </div>
                        <div class="col-xl-6 mb-3">
                            <label for="modal-harga-per-unit" class="required-label fw-bold" data-bs-toggle="tooltip"
                                data-bs-placement="top" title="Wajib diisi">Harga / unit</label>
                            <div class="input-group">
                                <span class="input-group-text fw-bolder">Rp</span>
                                <input type="text" inputmode="numeric" class="form-control text-end"
                                    id="modal-harga-per-unit" min="1" value="0" required>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="modal-total-harga" class="form-label fw-bold">Total Harga</label>
                        <div class="input-group">
                            <span class="input-group-text fw-bolder">Rp</span>
                            <input type="text" inputmode="numeric" class="form-control text-end"
                                id="modal-total-harga" readonly>
                        </div>
                    </div>
                    <input type="hidden" id="modal-isi-karton">
                    <input type="hidden" id="modal-harga-pack">
                    <div class="mt-3">
                        <button type="button" class="btn btn-primary add-item btn-custom me-2"
                            onclick="addItem()">Tambah</button>
                        <button type="button" class="btn btn-secondary tutup-input-qty-btn btn-custom"
                            data-bs-dismiss="modal">Sebelumnya</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row" id="list-po" style="display: none;">
        <div class="col-xl-12 mt-3">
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
                            <tfoot class="table-light fw-bold" id="selected-items-footer">
                                <tr>
                                    <td colspan="3" class="text-center">Total :</td>
                                    <td class="text-end" id="total-qty-po"></td>
                                    <td colspan="2"></td>
                                    <td class="text-end" id="total-harga"></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary waves-effect waves-light btn-custom"
                            id="saveButton">
                            <i class="bx bx bxs-save align-middle me-2 font-size-16"></i>Simpan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
