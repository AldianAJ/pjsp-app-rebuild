@extends('layouts.app')

@section('title')
    Sales Order
@endsection

@push('after-app-style')
    <link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .card {
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.4);
        }

        .select2-container .select2-selection--single {
            padding: 0.2rem 0.2rem;
            height: 38.2px;
            border-radius: 10px;
            border: 2px solid #ddd;
            font-weight: 600;
            font-size: 12px;
        }

        .select2-container .select2-selection--single:focus,
        .select2-container--open .select2-selection--single {
            border-color: #DDB808;
        }

        .select2-container--default .select2-results__option {
            font-weight: 600;
            font-size: 12px;
        }

        .select2-container .select2-selection__rendered {
            text-align: center;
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

        #datatable-po tbody tr {
            cursor: pointer;
        }

        #datatable-po tbody tr:hover {
            background-color: #FFE7C2;
        }

        .form-check-input {
            border-color: #007bff;
            width: 20px;
            height: 20px;
        }

        .form-check-input:checked {
            background-color: #007bff;
            border-color: #007bff;
        }

        .disabled-row {
            color: #b0b0b0 !important;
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
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        let selectedItems = [],
            selectedPO = null;

        $(document).ready(function() {
            initSelect2();
            showCurrentWeek();
            bindEvents();
        });

        const initSelect2 = () => {
            $('#customer-filter').select2({
                width: 'resolve'
            });
        };

        const getWeekNumber = date =>
            Math.ceil(((date - new Date(date.getFullYear(), 0, 1)) / 86400000 + 1) / 7);

        const showCurrentWeek = () => {
            $('#week').val(getWeekNumber(new Date()));
        };

        const resetDataTable = selector => {
            if ($.fn.DataTable.isDataTable(selector)) {
                $(selector).DataTable().clear().destroy();
            }
        };

        const formatNumber = num => new Intl.NumberFormat('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 2
        }).format(num);

        const bindEvents = () => {
            $('#showItemPOButton').click(showPOModal);

            $('#dataItem .tutup-pilih-item').click(() => {
                $('#dataItem').modal('hide');
                $('#dataPO').modal('show');
            });

            $('#saveButton').click(saveSO);

            $('#selected-items-table').on('click', '.edit-btn', function() {
                const $row = $(this).closest('tr');
                toggleEditMode($row, true);
            });

            $('#selected-items-table').on('click', '.save-btn', function() {
                const $row = $(this).closest('tr');
                updateRowData($row);
                toggleEditMode($row, false);
            });

            $('#selected-items-table').on('keyup', '.qty-input', function() {
                updateRowData($(this).closest('tr'));
            });
        };

        const showPOModal = () => {
            resetDataTable('#datatable-po');

            $('#datatable-po').DataTable({
                ajax: {
                    url: "{{ route('penjualan.createSO') }}",
                    data: {
                        type: 'tr_po'
                    }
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
                        data: "no_po"
                    }
                ],
                rowCallback: (row, data) => $(row).click(() => showItems(data.no_po))
            });

            $('#dataPO').modal('show');
        };

        const showItems = no_po => {
            const currentYear = new Date().getFullYear();
            resetDataTable('#datatable-item-po');

            $('#datatable-item-po').DataTable({
                ajax: {
                    url: "{{ route('penjualan.createSO') }}",
                    data: {
                        type: 'tr_po_detail',
                        no_po
                    }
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
                        data: "nm_brg"
                    },
                    {
                        data: "spek"
                    },
                    {
                        data: null,
                        className: 'text-center',
                        render: function(data, type, row, meta) {
                            return row.thn_pc || new Date().getFullYear();
                        }
                    },
                    {
                        data: "qty_po",
                        render: formatNumber,
                        className: 'text-end'
                    },
                    {
                        data: "qty_pack",
                        render: formatNumber,
                        className: 'text-end'
                    },
                    {
                        data: "selisih",
                        render: formatNumber,
                        className: 'text-end'
                    },
                    {
                        data: "qty_pack_selisih",
                        render: formatNumber,
                        className: 'text-end'
                    },
                    {
                        data: null,
                        render: (data, type, row) => {
                            const isDisabled = row.selisih == 0 || row.qty_pack_selisih == 0;
                            return `<input type="checkbox" class="form-check-input select-item-checkbox"
                                data-id="${row.id}"
                                data-no_po="${row.no_po}"
                                data-nm_brg="${row.nm_brg}"
                                data-spek="${row.spek}"
                                data-spek_id="${row.spek_id}"
                                data-thn_pc="${row.thn_pc || currentYear}"
                                data-selisih="${row.selisih}"
                                data-qty_pack_selisih="${row.qty_pack_selisih}"
                                data-konversi1="${row.konversi1}"
                                ${isDisabled ? 'disabled' : ''}
                                style="cursor: ${isDisabled ? 'not-allowed' : 'pointer'}">`;
                        },
                        className: 'text-center'
                    }
                ],
                rowCallback: (row, data) => {
                    const isDisabled = data.selisih == 0 || data.qty_pack_selisih == 0;
                    $(row).css('cursor', isDisabled ? 'not-allowed' : 'pointer')
                        .toggleClass('disabled-row', isDisabled);
                }
            });

            $('#dataPO').modal('hide');
            $('#dataItem').modal('show');
        };

        window.addItem = () => {
            const selectedCheckBoxes = $('#datatable-item-po .select-item-checkbox:checked');

            if (!selectedCheckBoxes.length) {
                return Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan',
                    text: 'Silakan pilih minimal satu item!'
                });
            }

            selectedCheckBoxes.each((_, checkbox) => {
                const $cb = $(checkbox);
                const item = {
                    id: $cb.data('id'),
                    no_po: $cb.data('no_po'),
                    nm_brg: $cb.data('nm_brg'),
                    spek: $cb.data('spek'),
                    spek_id: $cb.data('spek_id'),
                    thn_pc: $cb.data('thn_pc') || new Date().getFullYear(),
                    selisih: $cb.data('selisih'),
                    qty_pack_selisih: $cb.data('qty_pack_selisih'),
                    konversi1: $cb.data('konversi1')
                };

                if (!selectedItems.some(existing => existing.id === item.id)) {
                    selectedItems.push(item);
                }
            });

            updateItems();
            $('#dataItem').modal('hide');
            $('#dataPO').modal('show');
        };

        window.removeItem = index => {
            const removed = selectedItems.splice(index, 1)[0];
            if (removed.no_po === selectedPO) selectedPO = null;
            updateItems();
        };

        const updateItems = () => {
            const itemsTable = $('#selected-items');
            itemsTable.html("");

            selectedItems.forEach((item, index) => {
                itemsTable.append(`
                    <tr>
                        <td class="text-center">${index + 1}</td>
                        <td class="text-center">${item.no_po}</td>
                        <td class="text-center">${item.nm_brg}</td>
                        <td class="text-center">${item.spek}</td>
                        <td class="text-center">${item.thn_pc}</td>
                        <td class="text-end">
                            <span class="qty-value" style="width: 5.5rem;">${formatNumber(item.selisih)}</span>
                            <span class="konversi1 d-none">${item.konversi1}</span>
                            <div class="d-flex justify-content-end align-item">
                                <input type="text" inputmode="numeric" class="form-control text-end qty-input d-none"
                                    style="width: 5.5rem;" maxlength="10" value="${item.selisih}">
                            </div>
                        </td>
                        <td class="text-end qty-pack">${formatNumber(item.qty_pack_selisih)}</td>
                        <td class="text-center">
                            <button class="btn btn-success btn-custom edit-btn"><i class="bx bx-edit font-size-14"></i></button>
                            <button class="btn btn-primary btn-custom save-btn d-none"><i class="bx bx-save font-size-14"></i></button>
                            <button class="btn btn-danger btn-custom" onclick="removeItem(${index})">
                                <i class="bx bxs-trash font-size-14"></i>
                            </button>
                        </td>
                    </tr>
                `);
            });

            $('#list-so').toggle(selectedItems.length > 0);

            const dt = $('#selected-items-table');
            if (!$.fn.DataTable.isDataTable(dt)) {
                dt.DataTable({
                    pageLength: 10,
                    lengthMenu: [10, 25, 50],
                    autoWidth: false,
                    responsive: false,
                    ordering: false
                });
            } else {
                dt.DataTable().clear().rows.add(itemsTable.find('tr')).draw();
            }
        };

        const toggleEditMode = ($row, isEdit) => {
            $row.find('.qty-value').toggleClass('d-none', isEdit);
            $row.find('.qty-input').toggleClass('d-none', !isEdit);
            $row.find('.edit-btn').toggleClass('d-none', isEdit);
            $row.find('.save-btn').toggleClass('d-none', !isEdit);
        };

        const updateRowData = $row => {
            const index = $row.index();
            const newQty = parseFloat($row.find('.qty-input').val()) || 0;
            const konversi1 = parseFloat($row.find('.konversi1').text()) || 0;
            const qtyPack = newQty * konversi1;

            $row.find('.qty-pack').text(formatNumber(qtyPack));
            selectedItems[index].selisih = newQty;
            selectedItems[index].qty_pack_selisih = qtyPack;
        };

        const validateItem = item => {
            const selisih = +item.selisih;
            const qty_po = +item.qty_po;
            const maxQty = +item.maxQty;
            const totalQty = +item.totalQty;

            if (isNaN(selisih)) return `Qty Karton pada ${item.spek} bukan angka.`;
            if (selisih <= 0) return `Qty Karton pada ${item.spek} harus lebih dari 0.`;
            if (selisih > qty_po) return `Qty Karton pada ${item.spek} tidak boleh melebihi ${qty_po}.`;
            if ((totalQty + selisih) > maxQty) return `Total pada ${item.spek} melebihi batas maksimal ${maxQty}.`;
            return null;
        };

        const saveSO = e => {
            e.preventDefault();

            const customer = $('#customer-filter').val();
            const week = $('#week').val();

            if (!selectedItems.length) {
                return Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan',
                    text: 'Silakan tambahkan setidaknya satu item.'
                });
            }

            Swal.fire({
                title: 'Apakah data yang anda inputkan pada list sudah benar?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sudah',
                cancelButtonText: 'Cek Lagi'
            }).then(({
                isConfirmed
            }) => {
                if (!isConfirmed) return;

                const itemsToSend = [];

                for (let item of selectedItems) {
                    const error = validateItem(item);
                    if (error) return Swal.fire({
                        icon: 'warning',
                        title: error
                    });

                    itemsToSend.push({
                        id: item.id,
                        no_po: item.no_po,
                        spek_id: item.spek_id,
                        thn_pc: item.thn_pc,
                        qty_karton: item.selisih,
                        qty_total: item.qty_pack_selisih
                    });
                }

                $.post("{{ route('penjualan.storeSO') }}", {
                    cust_id: customer,
                    week,
                    items: itemsToSend,
                    _token: '{{ csrf_token() }}'
                }).done(res => {
                    Swal.fire({
                            icon: res.code === 200 ? 'success' : 'error',
                            title: res.message
                        })
                        .then(() => location.reload());
                }).fail(() => {
                    Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Terjadi kesalahan, silakan coba lagi.'
                        })
                        .then(() => location.reload());
                });
            });
        };
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <h4 class="mb-sm-0 font-size-18 fw-bolder"> @yield('title')</h4>

                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item active">Sales Order</li>
                        <li class="breadcrumb-item active"> @yield('title')</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-6 col-md-3 me-2 mb-3">
            <label for="customer" class="form-label fw-bold">Pilih Customer</label>
            <select id="customer-filter" class="form-select" style="width: 100%">
                <option value="">-- Nama Customer --</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->cust_id }}">{{ $customer->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-3 col-sm-2 col-md-2 p-0">
            <label for="week" class="form-label fw-bold">Minggu</label>
            <input type="number" id="week" class="form-control" placeholder="Minggu">
        </div>
        <div class="col-6 col-md-3 mb-3" style="margin-top: 1.7rem">
            <button type="button" class="btn btn-dark waves-effect waves-light btn-custom" id="showItemPOButton">
                <i class="bx bx-plus-circle align-middle me-2 font-size-18"></i>Tambah Item PO
            </button>
        </div>
    </div>

    <div class="modal fade" id="dataPO" tabindex="-1" role="dialog" aria-labelledby="dataModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title fw-bolder" id="dataModalLabel">Data PO</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="col-xl-12">
                        <div class="table-responsive">
                            <table class="table align-middle table-nowrap table-bordered" id="datatable-po">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center">No</th>
                                        <th class="text-center">No. PO</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="button" class="btn btn-secondary btn-custom" data-bs-dismiss="modal">Selesai</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal for Input Quantity -->
    <div class="modal modal-xl fade" id="dataItem" tabindex="-1" role="dialog" aria-labelledby="dataSpekLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title fw-bolder" id="dataSpekLabel">Data Item PO</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="col-xl-12">
                        <div class="table-responsive">
                            <table class="table align-middle table-nowrap table-bordered" id="datatable-item-po">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center">No</th>
                                        <th class="text-center">Nama Barang</th>
                                        <th class="text-center">Detail Barang</th>
                                        <th class="text-center">Pita Cukai</th>
                                        <th class="text-center">Qty Karton</th>
                                        <th class="text-center">Qty Pack</th>
                                        <th class="text-center">Qty Sisa Karton</th>
                                        <th class="text-center">Qty Sisa Pack</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="button" class="btn btn-primary btn-custom me-2" onclick="addItem()">Tambah</button>
                        <button type="button" class="btn btn-secondary tutup-pilih-item btn-custom"
                            data-bs-dismiss="modal">Sebelumnya</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row" id="list-so" style="display: none;">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table align-middle table-nowrap table-bordered" id="selected-items-table">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center">No.</th>
                                    <th class="text-center">No. PO</th>
                                    <th class="text-center">Nama Barang</th>
                                    <th class="text-center">Detail Barang</th>
                                    <th class="text-center">Pita Cukai</th>
                                    <th class="text-center">Qty Karton</th>
                                    <th class="text-center">Qty Pack</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody id="selected-items"></tbody>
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
