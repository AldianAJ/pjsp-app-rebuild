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
            font-size: 12px;
        }

        .form-control:focus {
            border-color: #DDB808;
        }

        .form-control[readonly] {
            background-color: #f0f0f0;
            cursor: not-allowed;
        }

        .required-label::after {
            content: '*';
            color: red;
            font-size: 12px;
            margin-left: 5px;
        }


        .btn-custom {
            border-radius: 10px;
            font-weight: 600;
        }

        .input-group-text {
            border-top-left-radius: 10px;
            border-bottom-left-radius: 10px;
        }

        #datatable-spek tbody tr {
            cursor: pointer;
        }

        #datatable-spek tbody tr:hover {
            background-color: #FFE7C2;
        }

        .text-center {
            text-align: center !important;
        }

        .text-end {
            text-align: right !important;
        }
    </style>
@endpush

@push('after-app-script')
    <script src="{{ asset('assets/libs/datatables.net/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net-responsive-bs4/js/responsive.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/js/pages/datatables.init.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/autonumeric/4.10.5/autoNumeric.min.js"></script>
    <script>
        $(function() {
            // ========== UTILITY FUNCTIONS ==========
            const Formatter = {
                number: new Intl.NumberFormat('id-ID'),
                currency: new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR'
                }),
                date: (dateStr) => new Intl.DateTimeFormat('id-ID', {
                    day: '2-digit',
                    month: 'long',
                    year: 'numeric'
                }).format(new Date(dateStr))
            };

            const Parser = {
                parseAutoNumeric: (value) => parseInt((value || '0').replace(/\./g, '')) || 0
            };

            const DOMHelper = {
                createHiddenInput: (name, value) => `<input type="hidden" name="${name}" value="${value}">`,
                initAutoNumeric: (element) => {
                    if (!element) return null;

                    const instance = new AutoNumeric(element, {
                        digitGroupSeparator: '.',
                        decimalCharacter: ',',
                        decimalPlaces: 0,
                        allowNegative: false
                    });

                    return {
                        instance,
                        element
                    };
                }
            };

            // ========== ITEM MANAGEMENT ==========
            class PurchaseOrderManager {
                constructor() {
                    this.items = [];
                    this.currentEditIndex = -1;
                    this.autoNumericInstances = [];
                }

                addItem(spek_id, spek, satuan1, konversi1) {
                    this.items.push({
                        spek_id,
                        spek,
                        qty_po: 1,
                        satuan1,
                        harga_per_unit: 0,
                        total_harga: 0,
                        tgl_krm: '', // No default date
                        konversi1: parseInt(konversi1) || 1
                    });
                    this.currentEditIndex = this.items.length - 1;
                }

                removeItem(index) {
                    this.items.splice(index, 1);
                    if (this.currentEditIndex === index) {
                        this.currentEditIndex = -1;
                    }
                }

                updateItem(index, updates) {
                    const newQty = updates.qty_po !== undefined ? updates.qty_po : this.items[index].qty_po;
                    const newHarga = updates.harga_per_unit !== undefined ? updates.harga_per_unit : this.items[
                        index].harga_per_unit;

                    this.items[index] = {
                        ...this.items[index],
                        ...updates,
                        total_harga: newQty * newHarga
                    };
                }

                calculateItemTotal(index) {
                    const item = this.items[index];
                    return item.qty_po * item.harga_per_unit;
                }

                calculateTotals() {
                    return this.items.reduce((acc, item) => {
                        acc.totalQty += item.qty_po;
                        acc.totalPrice += item.total_harga;
                        return acc;
                    }, {
                        totalQty: 0,
                        totalPrice: 0
                    });
                }

                clearAutoNumericInstances() {
                    this.autoNumericInstances.forEach(item => {
                        if (item && item.instance && typeof item.instance.destroy === 'function') {
                            item.instance.destroy();
                        }
                    });
                    this.autoNumericInstances = [];
                }
            }

            // ========== VALIDATION ==========
            class Validator {
                static validatePO(poNumber, items) {
                    const errors = [];

                    if (!poNumber) errors.push('Nomor PO harus diisi');
                    if (items.length === 0) errors.push('Tambahkan setidaknya satu item');
                    if (items.some(item => !item.tgl_krm)) {
                        errors.push('Setiap item harus memiliki tanggal pengiriman');
                    }
                    if (items.some(item => item.qty_po <= 0 || item.harga_per_unit <= 0)) {
                        errors.push('Ada item dengan Qty atau Harga 0 atau kurang');
                    }
                    return errors;
                }
            }

            // ========== UI RENDERER ==========
            class UIRenderer {
                static renderItemRow(item, index, isEditing) {
                    if (isEditing) {
                        return this.renderEditItemRow(item, index);
                    }
                    return this.renderViewItemRow(item, index);
                }

                static renderEditItemRow(item, index) {
                    // PERUBAHAN: Menghapus inline style pada input tgl_krm untuk mengembalikan ke lebar penuh
                    return `
                    <tr>
                        <td class="text-center">${index + 1}</td>
                        <td>${item.spek}</td>
                        <td class="text-end">
                            <div class="input-group">
                                <input type="text" class="form-control text-end edit-qty-po" style="width: 6rem;"
                                value="${Formatter.number.format(item.qty_po)}" data-index="${index}"></div>
                        </td>
                        <td class="text-center">${item.satuan1}</td>
                        <td class="text-end">
                            <div class="input-group">
                                <input type="text" class="form-control text-end edit-harga-unit" style="width: 8rem;"
                                    value="${Formatter.number.format(item.harga_per_unit)}" data-index="${index}">
                            </div>
                        </td>
                        <td class="text-end">
                            <div class="input-group">
                                <input type="text" class="form-control text-end edit-total-harga" style="width: 10rem;"
                                value="${Formatter.currency.format(item.total_harga)}" data-index="${index}" readonly>
                            </div>
                        </td>
                        <td class="text-center">
                            <input type="date" class="form-control edit-tgl-krm"
                                value="${item.tgl_krm || ''}" data-index="${index}" required>
                        </td>
                        <td class="text-center">
                            <button class="btn btn-primary waves-effect waves-light btn-custom save-item me-1"
                                data-index="${index}" type="button">
                                <i class="bx bx-save align-middle font-size-16"></i>
                            </button>
                            <button class="btn btn-secondary waves-effect waves-light btn-custom cancel-edit"
                                data-index="${index}" type="button">
                                <i class="bx bx-x align-middle font-size-16"></i>
                            </button>
                        </td>
                    </tr>
                    `;
                }

                static renderViewItemRow(item, index) {
                    const formattedDate = item.tgl_krm ? Formatter.date(item.tgl_krm) :
                        '<span class="text-danger">Belum diisi</span>';

                    return `
                    <tr>
                        <td class="text-center">${index + 1}</td>
                        <td>${item.spek}</td>
                        <td class="text-end">${Formatter.number.format(item.qty_po)}</td>
                        <td class="text-center">${item.satuan1}</td>
                        <td class="text-end">${Formatter.currency.format(item.harga_per_unit)}</td>
                        <td class="text-end">${Formatter.currency.format(item.total_harga)}</td>
                        <td class="text-center">${formattedDate}</td>
                        <td class="text-center">
                            <button class="btn btn-success waves-effect waves-light btn-custom me-1 edit-item"
                                data-index="${index}" type="button">
                                <i class="bx bx-edit align-middle font-size-16"></i>
                            </button>
                            <button class="btn btn-danger waves-effect waves-light btn-custom remove-item"
                                data-index="${index}" type="button">
                                <i class="bx bxs-trash align-middle font-size-16"></i>
                            </button>
                        </td>
                    </tr>
                    `;
                }
            }

            // ========== MAIN APPLICATION ==========
            class PurchaseOrderApp {
                constructor() {
                    this.poManager = new PurchaseOrderManager();
                    this.initEventListeners();
                }

                initEventListeners() {
                    const itemTableBody = $('#selected-items');

                    itemTableBody.on('click', '.edit-item', (e) => {
                        this.poManager.currentEditIndex = parseInt($(e.currentTarget).data('index'));
                        this.updateUI();
                    });

                    itemTableBody.on('click', '.cancel-edit', () => {
                        this.poManager.currentEditIndex = -1;
                        this.updateUI();
                    });

                    itemTableBody.on('click', '.save-item', (e) => {
                        const index = parseInt($(e.currentTarget).data('index'));
                        const tglKrm = $(`.edit-tgl-krm[data-index="${index}"]`).val();

                        if (!tglKrm) {
                            this.showWarning('Tanggal pengiriman harus diisi');
                            return;
                        }

                        const qtyPo = Parser.parseAutoNumeric($(`.edit-qty-po[data-index="${index}"]`)
                            .val());
                        const hargaPerUnit = Parser.parseAutoNumeric($(
                            `.edit-harga-unit[data-index="${index}"]`).val());

                        if (qtyPo <= 0 || hargaPerUnit <= 0) {
                            this.showWarning('Qty dan Harga harus lebih dari 0');
                            return;
                        }

                        const updates = {
                            tgl_krm: tglKrm,
                            qty_po: qtyPo,
                            harga_per_unit: hargaPerUnit,
                        };

                        this.poManager.updateItem(index, updates);
                        this.poManager.currentEditIndex = -1;
                        this.updateUI();
                    });

                    itemTableBody.on('click', '.remove-item', (e) => {
                        this.confirmRemoveItem(parseInt($(e.currentTarget).data('index')));
                    });

                    itemTableBody.on('input', '.edit-qty-po, .edit-harga-unit', (e) => {
                        const index = parseInt($(e.currentTarget).data('index'));
                        const updates = {
                            qty_po: Parser.parseAutoNumeric($(`.edit-qty-po[data-index="${index}"]`)
                                .val()),
                            harga_per_unit: Parser.parseAutoNumeric($(
                                `.edit-harga-unit[data-index="${index}"]`).val())
                        };

                        this.poManager.updateItem(index, updates);

                        $(`.edit-total-harga[data-index="${index}"]`).val(
                            Formatter.currency.format(this.poManager.calculateItemTotal(index))
                        );
                    });

                    $('#showDataBarangButton').on('click', () => this.initItemsModal());
                    $('#saveButton').click((e) => this.savePurchaseOrder(e));
                }

                addItemFromSpek(spek_id, spek, satuan1, konversi1) {
                    this.poManager.addItem(spek_id, spek, satuan1, konversi1);
                    this.updateUI();
                    $('#dataSpek').modal('hide');
                }

                updateUI() {
                    this.poManager.clearAutoNumericInstances();
                    const itemsTable = $('#selected-items');
                    itemsTable.empty();

                    this.poManager.items.forEach((item, index) => {
                        const isEditing = index === this.poManager.currentEditIndex;
                        itemsTable.append(UIRenderer.renderItemRow(item, index, isEditing));

                        if (isEditing) {
                            const qtyInstance = DOMHelper.initAutoNumeric($(
                                `.edit-qty-po[data-index="${index}"]`)[0]);
                            const hargaInstance = DOMHelper.initAutoNumeric($(
                                `.edit-harga-unit[data-index="${index}"]`)[0]);

                            if (qtyInstance) this.poManager.autoNumericInstances.push(qtyInstance);
                            if (hargaInstance) this.poManager.autoNumericInstances.push(hargaInstance);
                        }
                    });

                    const totals = this.poManager.calculateTotals();
                    $('#total-qty-po').text(Formatter.number.format(totals.totalQty));
                    $('#total-harga').text(Formatter.currency.format(totals.totalPrice));

                    this.updateHiddenInputs();
                    $('#list-po').toggle(this.poManager.items.length > 0);
                }

                updateHiddenInputs() {
                    const itemsContainer = $('#items-container');
                    itemsContainer.empty();
                    const itemsData = this.poManager.items.map((item, index) => {
                        return [
                            DOMHelper.createHiddenInput(`items[${index}][spek_id]`, item.spek_id),
                            DOMHelper.createHiddenInput(`items[${index}][tgl_krm]`, item.tgl_krm),
                            DOMHelper.createHiddenInput(`items[${index}][qty_po]`, item.qty_po),
                            DOMHelper.createHiddenInput(`items[${index}][konversi1]`, item
                                .konversi1),
                            DOMHelper.createHiddenInput(`items[${index}][harga_per_unit]`, item
                                .harga_per_unit),
                            DOMHelper.createHiddenInput(`items[${index}][total_harga]`, item
                                .total_harga)
                        ].join('');
                    }).join('');
                    itemsContainer.append(itemsData);
                }

                initItemsModal() {
                    if ($.fn.DataTable.isDataTable('#datatable-spek')) {
                        $('#datatable-spek').DataTable().clear().destroy();
                    }

                    const appInstance = this;

                    // Inisialisasi DataTable
                    const table = $('#datatable-spek').DataTable({
                        ajax: {
                            url: "{{ route('penjualan.createPO') }}"
                        },
                        autoWidth: false,
                        responsive: false,
                        ordering: false,
                        columns: [{
                                data: null,
                                render: (data, type, row, meta) => meta.row + 1,
                                className: 'text-center'
                            },
                            {
                                data: "spek"
                            }
                        ],
                        createdRow: function(row, data, dataIndex) {
                            // Simpan data spek ke baris
                            $(row).data('spek', data);
                        }
                    });

                    // Hindari duplikasi event handler
                    $('#datatable-spek tbody').off('click').on('click', 'tr', function() {
                        const data = $(this).data('spek');
                        if (data) {
                            const alreadyExists = appInstance.poManager.items.some(item => item
                                .spek_id === data.spek_id);
                            if (alreadyExists) {
                                appInstance.showWarning('Item sudah ada dalam daftar PO');
                                return;
                            }

                            appInstance.addItemFromSpek(data.spek_id, data.spek, data.satuan1, data
                                .konversi1);
                        }
                    });

                    $('#dataSpek').modal('show');
                }


                confirmRemoveItem(index) {
                    Swal.fire({
                        title: 'Hapus item ini?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, hapus',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            this.poManager.removeItem(index);
                            this.updateUI();
                        }
                    });
                }

                showWarning(message) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Peringatan',
                        text: message
                    });
                }

                savePurchaseOrder(e) {
                    e.preventDefault();
                    const noPO = $('#no_po').val();
                    const errors = Validator.validatePO(noPO, this.poManager.items);

                    if (errors.length > 0) {
                        this.showWarning(errors.join('\n'));
                        return;
                    }

                    Swal.fire({
                        title: 'Apakah data yang anda inputkan sudah benar?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Simpan',
                        cancelButtonText: 'Periksa Lagi'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            $.ajax({
                                url: "{{ route('penjualan.storePO') }}",
                                type: "POST",
                                data: {
                                    no_po: noPO,
                                    tgl: $('#tgl').val(),
                                    items: this.poManager.items,
                                    _token: '{{ csrf_token() }}',
                                },
                                success: (response) => {
                                    Swal.fire({
                                        icon: response.code === 200 ? 'success' :
                                            'error',
                                        title: response.code === 200 ? 'Sukses' :
                                            'Gagal',
                                        text: response.message,
                                    }).then(() => {
                                        if (response.code === 200) {
                                            location.reload();
                                        }
                                    });
                                },
                                error: (xhr) => {
                                    let errorMessage = 'Terjadi kesalahan pada server.';
                                    if (xhr.responseJSON && xhr.responseJSON.message) {
                                        errorMessage = xhr.responseJSON.message;
                                    }
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Gagal',
                                        text: errorMessage
                                    });
                                }
                            });
                        }
                    });
                }
            }

            // Initialize the application
            new PurchaseOrderApp();
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <p class="mb-sm-0 font-size-22 fw-bolder"> @yield('title')</p>

                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item active">PO</li>
                        <li class="breadcrumb-item active"> @yield('title')</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-6 col-md-3 me-2 mb-3">
            <label for="no_po" class="required-label fw-bold" data-bs-toggle="tooltip" data-bs-placement="top"
                title="Wajib diisi">No. PO</label>
            <input type="text" class="form-control" name="no_po" id="no_po" value="{{ old('no_po') }}" required>
        </div>
        <div class="col-4 col-sm-2 col-md-2 p-0">
            <label for="tgl" class="required-label fw-bold" data-bs-toggle="tooltip" data-bs-placement="top"
                title="Wajib diisi">Tanggal</label>
            <input type="date" class="form-control" name="tgl" id="tgl" value="{{ now()->format('Y-m-d') }}"
                required>
        </div>
        <div class="col-8 col-md-3 mb-3 mt-4">
            <button type="button" class="btn btn-dark waves-effect waves-light btn-custom" id="showDataBarangButton">
                <i class="bx bx-plus-circle align-middle me-2 font-size-16"></i>Tambah Data Barang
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
                    <div class="table-responsive">
                        <table class="table align-middle table-nowrap table-bordered" id="datatable-spek">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Nama Barang</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">
                        <button type="button" class="btn btn-secondary btn-custom" data-bs-dismiss="modal">Selesai</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row" id="list-po" style="display: none;">
        <div class="col-xl-12 mt-2">
            <div class="card">
                <div class="card-body">
                    <p class="card-title fw-bolder font-size-20 mb-4">List PO</p>
                    <div class="table-responsive">
                        <table class="table align-middle table-nowrap table-bordered" id="selected-items-table">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center">No</th>
                                    <th class="text-center">Nama</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-center">Satuan</th>
                                    <th class="text-center">Harga / Unit</th>
                                    <th class="text-center">Total Harga</th>
                                    <th class="text-center">Tanggal Kirim</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody id="selected-items">
                            </tbody>
                            <tfoot class="table-light fw-bold" id="selected-items-footer">
                                <tr>
                                    <td colspan="2" class="text-center">Total :</td>
                                    <td class="text-end" id="total-qty-po"></td>
                                    <td></td>
                                    <td></td>
                                    <td class="text-end" id="total-harga"></td>
                                    <td colspan="2"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div id="items-container"></div>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary waves-effect waves-light btn-custom" id="saveButton">
                            <i class="bx bxs-save align-middle me-2 font-size-16"></i>Simpan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
