@extends('layouts.app')

@section('title')
    Edit Surat Jalan
@endsection

@push('after-app-style')
    <link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .card {
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.4);
        }

        .select2-container .select2-selection--single {
            padding: 0.25rem 0.25rem;
            height: 40px;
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

        #datatable-barang tbody tr {
            cursor: pointer;
        }

        #datatable-barang tbody tr:hover {
            background-color: #FFE4A5;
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

        .disabled-row td {
            color: #b0b0b0;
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

    <script>
        let table;

        $(document).ready(function() {
            var no_sj = "{{ $no_sj }}";
            var dataTableInitialized = false;

            // Helper functions
            function formatNumber(value) {
                return new Intl.NumberFormat('id-ID', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 2
                }).format(value);
            }

            function toggleEditMode($row, editMode) {
                const viewElements = ['.qty-value', '.qty-value-konversi', '.value-batch'];
                const inputElements = ['.qty-input', '.qty-input-konversi', '.input-batch'];
                const actionButtons = ['.edit-btn', '.delete-btn', '.save-btn', '.cancel-btn'];

                viewElements.forEach(cls => $row.find(cls).toggleClass('d-none', editMode));
                inputElements.forEach(cls => $row.find(cls).toggleClass('d-none', !editMode));

                $row.find('.edit-btn').toggleClass('d-none', editMode);
                $row.find('.delete-btn').toggleClass('d-none', editMode);
                $row.find('.save-btn').toggleClass('d-none', !editMode);
                $row.find('.cancel-btn').toggleClass('d-none', !editMode);
            }

            function formatKeterangan(qty, satuan1, konversi1, satuan2) {
                return `${qty} ${satuan1} @${konversi1} ${satuan2}`;
            }

            function resetModalQtyFields(qty, satuan1, konversi1, satuan2) {
                $('#modal-qty, #modal-selisih').val(qty);
                $('#keterangan').val(formatKeterangan(qty, satuan1, konversi1, satuan2));
            }

            function extractModalData() {
                return {
                    spek_id: $('#modal-spek-id').val(),
                    spek: $('#modal-spek').val(),
                    qty: parseInt($('#modal-qty').val()),
                    maxQty: parseInt($('#modal-selisih').val()),
                    konversi1: parseInt($('#modal-konversi1').val(), 10) || 1,
                    satuan1: $('#modal-satuan1').val(),
                    satuan2: $('#modal-satuan2').val(),
                    no_batch: $('#no_batch').val(),
                    keterangan: $('#keterangan').val()
                };
            }

            function showWarning(title, text) {
                Swal.fire({
                    icon: 'warning',
                    title,
                    text
                });
            }

            function updateSelectedItemsTable(spek_id, spek, no_batch, keterangan) {
                const table = $('#selected-items tbody');
                const newRow = `
                <tr data-spek-id="${spek_id}">
                    <td>${table.find('tr').length + 1}</td>
                    <td>${spek}</td>
                    <td>${no_batch}</td>
                    <td>${keterangan}</td>
                    <td class="text-center">
                        <button class="btn btn-danger waves-effect waves-light btn-custom" onclick="removeItem(this)">
                            <i class="bx bxs-trash align-middle font-size-14"></i>
                        </button>
                    </td>
                </tr>
            `;

                table.append(newRow);

                if (!$.fn.DataTable.isDataTable('#selected-items')) {
                    $('#selected-items').DataTable({
                        pageLength: 5,
                        lengthMenu: [5, 10, 25, 50],
                        ordering: false
                    });
                } else {
                    $('#selected-items').DataTable().row.add($(newRow)).draw();
                }
            }

            function initializeDataTable() {
                table = $('#datatable-detail').DataTable({
                    ajax: {
                        url: "{{ url('penjualan-sj/history/edit') }}/" + no_sj,
                        data: {
                            type: 'details'
                        },
                    },
                    autoWidth: false,
                    responsive: false,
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
                        {
                            data: "qty_karton",
                            render: (data) => `
                            <span class="qty-value" style="width: 5.5rem;">${formatNumber(data)}</span>
                            <input type="text" inputmode="numeric" class="form-control text-end qty-input d-none" style="width: 5.5rem;" value="${formatNumber(data)}">
                        `,
                            className: 'text-right'
                        },
                        {
                            data: "qty_total",
                            render: (data) => `
                            <span class="qty-value-konversi" style="width: 5.5rem;">${formatNumber(data)}</span>
                            <input type="text" inputmode="numeric" class="form-control text-end qty-input-konversi d-none" style="width: 5.5rem;" value="${formatNumber(data)}">
                        `,
                            className: 'text-right'
                        },
                        {
                            data: "no_batch",
                            render: (data) => `
                            <span class="value-batch" style="width: 10rem;">${data}</span>
                            <input type="text" class="form-control input-batch d-none" style="width: 10rem;" value="${data}">
                        `,
                            className: 'text-center'
                        },
                        {
                            data: null,
                            render: () => `
                            <button class="btn btn-success waves-effect waves-light me-1 btn-custom edit-btn">
                                <i class="bx bx-edit align-middle font-size-14 me-1"></i>Edit
                            </button>
                            <button class="btn btn-danger waves-effect waves-light btn-custom delete-btn">
                                <i class="bx bx-trash align-middle font-size-14 me-1"></i>Hapus
                            </button>
                            <button class="btn btn-danger waves-effect waves-light me-1 btn-custom cancel-btn d-none">
                                <i class="bx bx-x-circle align-middle font-size-14 me-1"></i>Batal
                            </button>
                            <button class="btn btn-primary waves-effect waves-light btn-custom save-btn d-none">
                                <i class="bx bx-save align-middle font-size-14 me-1"></i>Simpan
                            </button>
                        `
                        }
                    ],
                    rowCallback: (row, data) => {
                        $(row).attr('data-id', data.id)
                            .attr('data-spek-id', data.spek_id)
                            .data({
                                qty_karton: data.qty_karton,
                                konversi1: data.konversi1,
                                satuan1: data.satuan1,
                                satuan2: data.satuan2,
                                qty_po: data.qty_po,
                                selisih: data.selisih,
                                qty_krm: data.qty_krm
                            });
                    }
                });
            }

            // Event Handlers
            $('#editDataBarang').on('click', function() {
                $('#editDataBarangModal').modal('show');
                if (!dataTableInitialized) {
                    initializeDataTable();
                    dataTableInitialized = true;
                }
            });

            $('#editDataBarangModal').on('click', '.edit-btn', function() {
                var $row = $(this).closest('tr');
                var konversi = parseInt($row.data('konversi1'));

                toggleEditMode($row, true);

                $row.find('.qty-input').on('input', function() {
                    var val = parseInt($(this).val()) || 0;
                    $row.find('.qty-input-konversi').val(val * konversi);
                });

                $row.find('.qty-input-konversi').on('input', function() {
                    var val = parseInt($(this).val()) || 0;
                    $row.find('.qty-input').val(Math.floor(val / konversi));
                });
            });

            $('#editDataBarangModal').on('click', '.cancel-btn', function() {
                var $row = $(this).closest('tr');
                toggleEditMode($row, false);
            });

            $('#editDataBarangModal').on('click', '.save-btn', function() {
                var $row = $(this).closest('tr');
                var qty_karton_baru = parseInt($row.find('.qty-input').val()) || 0;
                var qty_total = parseInt($row.find('.qty-input-konversi').val()) || 0;
                var no_batch = $row.find('.input-batch').val();
                var {
                    id,
                    spek_id,
                    qty_karton,
                    qty_krm,
                    konversi1: konversi,
                    qty_po: max_karton,
                    selisih,
                    satuan1,
                    satuan2
                } = $row.data();

                qty_kirim = parseInt(qty_krm) || 0;

                let sisa_karton = max_karton - qty_kirim;

                Swal.fire({
                    title: 'Apakah data yang diinputkan sudah benar?',
                    showCancelButton: true,
                    confirmButtonText: 'Sudah',
                    cancelButtonText: 'Cek Lagi',
                    icon: 'question',
                }).then((result) => {
                    if (qty_karton_baru > sisa_karton) {
                        Swal.fire('Pemberitahuan', 'Qty melebihi sisa PO', 'warning').then(() =>
                            location.reload());
                    } else if (result.isConfirmed) {
                        $.post("{{ route('penjualan.updateHistorySJ', ['no_sj' => $no_sj]) }}", {
                            last: 'edit',
                            no_sj: no_sj,
                            items: [{
                                id,
                                qty_karton_baru,
                                qty_total,
                                no_batch,
                            }],
                            _token: "{{ csrf_token() }}"
                        }).done(function(response) {
                            if (response.code === 200) {
                                $row.find('.qty-value').text(qty_karton);
                                $row.find('.qty-value-konversi').text(qty_total);
                                $row.find('.value-batch').text(no_batch);
                                toggleEditMode($row, false);
                                Swal.fire('Sukses', response.messageEdit, 'success').then(
                                    () => location.reload());
                            } else {
                                Swal.fire('Error', response.message, 'error').then(() =>
                                    location.reload());
                            }
                        });
                    }
                });
            });

            $('#editDataBarangModal').on('click', '.delete-btn', function() {
                var $row = $(this).closest('tr');
                var {
                    id,
                    spek_id
                } = $row.data();

                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    text: "Data ini akan dihapus.",
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.get("{{ route('penjualan.SJdestroyDetail', ['no_sj' => $no_sj]) }}", {
                            id,
                            _token: "{{ csrf_token() }}"
                        }).done(function(response) {
                            Swal.fire(
                                response.code === 200 ? 'Sukses' : 'Error',
                                response.message,
                                response.code === 200 ? 'success' : 'error'
                            ).then(() => {
                                if (response.code === 200) {
                                    $('#datatable-detail').DataTable().row($row)
                                        .remove().draw();
                                    location.reload();
                                }
                            });
                        });
                    }
                });
            });

            function checkFormChanges() {
                let isChanged = false;
                $('#updateForm input, #updateForm select').each(function() {
                    if ($(this).is(':visible') && $(this).data('original-value') !== $(this).val()) {
                        isChanged = true;
                    }
                });
            }

            $('#updateForm input, #updateForm select').each(function() {
                $(this).data('original-value', $(this).val());
            }).on('input change', checkFormChanges);

            $('#no_pol').select2({
                width: 'resolve'
            });

            $('#tambahDataBarang').on('click', function() {
                if ($.fn.DataTable.isDataTable('#datatable-barang')) {
                    $('#datatable-barang').DataTable().clear().destroy();
                }

                $('#datatable-barang').DataTable({
                    ajax: {
                        url: "{{ url('penjualan-sj/history/edit') }}/" + no_sj,
                        data: {
                            type: 'newItems'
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
                            data: "qty_po",
                            render: data => new Intl.NumberFormat('id-ID', {
                                maximumFractionDigits: 2
                            }).format(data),
                            className: 'text-right'
                        },
                        {
                            data: "selisih",
                            render: data => new Intl.NumberFormat('id-ID', {
                                maximumFractionDigits: 2
                            }).format(data),
                            className: 'text-right'
                        },
                        {
                            data: "satuan1",
                            className: 'text-center'
                        },
                    ],
                    createdRow: function(row, data) {
                        const selisihValue = parseFloat(data.selisih);
                        if (selisihValue === 0) {
                            $(row).addClass('disabled-row').css('cursor', 'not-allowed').off(
                                'click');
                        } else {
                            $(row).on('click', () => showQtyModal(data));
                        }
                    }
                });

                $('#dataSpek').modal('show');
            });

            window.showQtyModal = function({
                spek_id,
                spek,
                satuan1,
                konversi1,
                selisih,
                satuan2
            }) {
                $('#modal-spek-id').val(spek_id);
                $('#modal-spek').val(spek);
                $('#modal-qty').val(selisih);
                $('#modal-selisih').val(selisih);
                $('#modal-satuan1').val(satuan1).text(satuan1);
                $('#modal-konversi1').val(parseInt(konversi1, 10));
                $('#modal-satuan2').val(satuan2);
                $('#keterangan').val(formatKeterangan(selisih, satuan1, konversi1, satuan2));

                $('#dataSpek').modal('hide');
                new bootstrap.Modal(document.getElementById('qtyModal')).show();
            };

            $('#modal-qty').on('input', function() {
                const {
                    qty,
                    konversi1,
                    satuan1,
                    satuan2
                } = extractModalData();
                $('#keterangan').val(formatKeterangan(qty, satuan1, konversi1, satuan2));
            });

            $('#qtyModal .tutup-input-qty-btn').on('click', function() {
                $('#qtyModal').modal('hide');
                $('#dataSpek').modal('show');
            });

            window.removeItem = function(button) {
                $(button).closest('tr').remove();
                if ($('#selected-items tbody tr').length === 0) {
                    $('#list-pengiriman').hide();
                    $('#submitButton').show();
                    $('#backIndex').show();
                }
            };

            $('#addItem').on('click', function() {
                const {
                    spek_id,
                    spek,
                    qty,
                    maxQty,
                    konversi1,
                    satuan1,
                    satuan2,
                    no_batch
                } = extractModalData();

                if (isNaN(qty) || qty <= 0 || !no_batch || isNaN(no_batch) || no_batch === "0") {
                    showWarning('Pemberitahuan', 'Qty atau No. Batch tidak boleh kosong atau 0!');
                    resetModalQtyFields(maxQty, satuan1, konversi1, satuan2);
                    return;
                }

                if (qty > maxQty) {
                    showWarning('Pemberitahuan', `Qty tidak boleh melebihi: ${maxQty} ${satuan1}`);
                    resetModalQtyFields(maxQty, satuan1, konversi1, satuan2);
                    return;
                }

                let totalQty = 0;
                $('#selected-items tbody tr').each(function() {
                    if ($(this).data('spek-id') === spek_id) {
                        totalQty += parseFloat($(this).data('qty-karton'));
                    }
                });

                if (totalQty + qty > maxQty) {
                    showWarning('Pemberitahuan',
                        'Qty yang diinput melebihi sisa PO, Harap melakukan pengecekan ulang qty');
                    return;
                }

                const qtyTotal = qty * konversi1;

                const rowCount = $('#selected-items tbody tr').length + 1;
                $('#selected-items tbody').append(`
        <tr
            data-spek-id="${spek_id}"
            data-no-batch="${no_batch}"
            data-qty-karton="${qty}"
            data-qty-total="${qtyTotal}"
            data-konversi1="${parseInt(konversi1)}"
            data-satuan1="${satuan1}"
            data-satuan2="${satuan2}"
        >
            <td>${rowCount}</td>
            <td>${spek}</td>
            <td>${no_batch}</td>
            <td>${formatKeterangan(qty, satuan1, konversi1, satuan2)}</td>
            <td class="text-center">
                <button class="btn btn-danger waves-effect waves-light btn-custom" onclick="removeItem(this)">
                    <i class="bx bxs-trash align-middle font-size-14"></i>
                </button>
            </td>
        </tr>
    `);

                if (!$.fn.DataTable.isDataTable('#selected-items')) {
                    $('#selected-items').DataTable({
                        pageLength: 5,
                        lengthMenu: [
                            5, 10, 25, 50
                        ],
                        ordering: false,
                    });
                }

                $('#list-pengiriman').show();
                $('#submitButton').hide();
                $('#backIndex').hide();

                $('#qtyModal').modal('hide');
                $('#dataSpek').modal('show');
            });

            $('#submitCreateItemButton').click(function(e) {
                e.preventDefault();

                Swal.fire({
                    title: 'Apakah data item baru yang anda input pada list sudah benar?',
                    showCancelButton: true,
                    confirmButtonText: 'Sudah',
                    cancelButtonText: 'Cek Lagi',
                    icon: 'question',
                }).then((result) => {
                    if (result.isConfirmed) {
                        const itemsData = [];

                        $('#selected-items tbody tr').each(function() {
                            const $tr = $(this);
                            itemsData.push({
                                spek_id: $tr.data('spek-id'),
                                no_batch: $tr.data('no-batch'),
                                qty_karton: parseFloat($tr.data('qty-karton')),
                                qty_total: parseFloat($tr.data('qty-total')),
                                konversi1: parseInt($tr.data('konversi1')),
                                satuan1: $tr.data('satuan1'),
                                satuan2: $tr.data('satuan2'),
                                no_po: $('#no_po').val()
                            });
                        });

                        $.ajax({
                            url: "{{ route('penjualan.updateHistorySJ', ['no_sj' => $no_sj]) }}",
                            method: 'POST',
                            data: {
                                last: 'create',
                                no_sj: "{{ $no_sj }}",
                                items: itemsData,
                                _token: "{{ csrf_token() }}"
                            },
                            success: response => {
                                Swal.fire({
                                    icon: response.code === 200 ? 'success' :
                                        'error',
                                    title: response.code === 200 ? 'Sukses' :
                                        'Error',
                                    text: response.code === 200 ? response
                                        .messageCreate : response.message,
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

            $('#submitButton').click(function(e) {
                e.preventDefault();

                Swal.fire({
                    title: 'Apakah data transaksi yang anda inputkan sudah benar?',
                    showCancelButton: true,
                    confirmButtonText: 'Sudah',
                    cancelButtonText: 'Cek Lagi',
                    icon: 'question',
                }).then((result) => {
                    if (result.isConfirmed) {
                        const no_segel = $('#no_segel').val();
                        const no_pol = $('#no_pol').val();
                        const driver = $('#driver').val();

                        $.ajax({
                            url: "{{ route('penjualan.updateHistorySJ', ['no_sj' => $no_sj]) }}",
                            method: 'POST',
                            data: {
                                no_segel: no_segel,
                                no_pol: no_pol,
                                driver: driver,
                                _token: '{{ csrf_token() }}',
                            },
                            cache: false,
                            success: response => {
                                Swal.fire({
                                    icon: response.code === 200 ? 'success' :
                                        'error',
                                    title: response.code === 200 ? 'Sukses' :
                                        'Error',
                                    text: response.code === 200 ? response
                                        .messageHeader : response.message,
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
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <h4 class="mb-sm-0 font-size-18 fw-bolder"> @yield('title')</h4>

                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('penjualan.indexHistorySJ') }}">Data History
                                Surat Jalan</a></li>
                        <li class="breadcrumb-item active"> @yield('title')</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-md-6 mb-3">
            <button type="button" class="btn btn-dark waves-effect waves-light btn-custom me-2" id="editDataBarang"
                data-toggle="modal" data-target="#editDataBarangModal">
                <i class="bx bx-edit align-middle me-2 font-size-16"></i>Edit Data Barang
            </button>
            <button type="button" class="btn btn-dark waves-effect waves-light btn-custom" id="tambahDataBarang">
                <i class="bx bx-plus-circle align-middle me-2 font-size-16"></i>Tambah Data Barang
            </button>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-6">
            <div class="card">
                <div class="card-body">
                    <h3 class="card-title fw-bolder">Data Transaksi</h3>
                    <form id="updateForm" action="{{ route('penjualan.updateHistorySJ', ['no_sj' => $no_sj]) }}"
                        method="post" enctype="multipart/form-data">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 mt-3">
                                <label for="no_sj">No. Surat Jalan :</label>
                                <input type="text" id="no_sj" class="form-control" name="no_sj"
                                    value="{{ $no_suja }}" disabled>
                            </div>
                            <div class="col-md-6 mt-3">
                                <label for="tgl">Tanggal :</label>
                                <input type="date" class="form-control" name="tgl" value="{{ $tgls }}"
                                    disabled>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mt-3">
                                <label for="no_po">No. PO :</label>
                                <input type="text" class="form-control" name="no_po" id="no_po"
                                    value="{{ $no_pos }}" readonly>
                            </div>
                            <div class="col-md-6 mt-3">
                                <label for="no_segel">No. Segel :</label>
                                <input type="text" class="form-control" name="no_segel" id="no_segel"
                                    value="{{ $segels }}" placeholder="Masukkan Nomor Segel" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mt-3">
                                <label for="no_pol">No. Pol :</label>
                                <select class="form-control" name="no_pol" id="no_pol" style="width: 100%;" required>
                                    <option value="">-- Pilih No. Pol --</option>
                                    @foreach ($pols as $pol)
                                        <option value="{{ $pol->no_pol }}"
                                            @if ($pol->no_pol == $data_pol) selected @endif>
                                            {{ $pol->no_pol }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mt-3">
                                <label for="driver">Pengantar :</label>
                                <input type="text" class="form-control" name="driver" id="driver"
                                    value="{{ $drivers }}" placeholder="Masukkan Driver / Helper" required>
                            </div>
                        </div>
                        <div class="mt-3">
                            <button type="submit" id="submitButton"
                                class="btn btn-primary waves-effect waves-light btn-custom me-2">
                                <i class="bx bx bxs-save align-middle me-2 font-size-16"></i>Simpan
                            </button>
                            <a href="{{ route('penjualan.indexHistorySJ') }}" id="backIndex"
                                class="btn btn-secondary waves-effect waves-light btn-custom">
                                <i class="bx bx-caret-left align-middle me-2 font-size-16"></i>Kembali
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-6" id="list-pengiriman" style="display: none;">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title fw-bolder mb-4">List item baru</h4>
                    <div class="table-responsive">
                        <table class="table align-middle table-nowrap table-bordered" id="selected-items">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center">No</th>
                                    <th class="text-center">Nama Barang</th>
                                    <th class="text-center">No. Batch</th>
                                    <th class="text-center">Ket</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">
                        <button type="submit" id="submitCreateItemButton"
                            class="btn btn-primary waves-effect waves-light btn-custom me-2">
                            <i class="bx bx bxs-save align-middle me-2 font-size-16"></i>Simpan
                        </button>
                    </div>
                </div>
            </div>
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
                                    <th class="text-center">Qty Karton</th>
                                    <th class="text-center">Qty Pack</th>
                                    <th class="text-center">No. Batch</th>
                                    <th class="text-center">Action</th>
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

    <div class="modal modal-lg fade" id="dataSpek" tabindex="-1" role="dialog" aria-labelledby="dataSpekLabel"
        aria-hidden="true">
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
                                <table class="table align-middle table-nowrap table-bordered" id="datatable-barang">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center">No</th>
                                            <th class="text-center">Nama Barang</th>
                                            <th class="text-center">Detail Barang</th>
                                            <th class="text-center">Qty PO</th>
                                            <th class="text-center">Qty Sisa PO</th>
                                            <th class="text-center">Satuan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    </tbody>
                                </table>
                            </div>
                        </div>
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
                    <h3 class="modal-title fw-bolder">Input Qty</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="spek" class="form-label">Nama Barang</label>
                        <input type="text" id="modal-spek" class="form-control" readonly>
                        <input type="hidden" id="modal-spek-id">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="modal-qty" class="form-label">Qty PO</label>
                            <div class="d-flex align-items-center">
                                <input type="text" inputmode="numeric" id="modal-qty" maxlength="10"
                                    class="form-control text-end me-2" required>
                                <label for="satuan" class="form-label fw-bolder" id="modal-satuan1"></label>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="no_batch" class="form-label">No. Batch</label>
                            <input type="text" id="no_batch" value="0" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="keterangan" class="form-label">Keterangan</label>
                        <input type="text" translate="no" id="keterangan" class="form-control" readonly>
                    </div>
                    <input type="hidden" id="modal-selisih">
                    <input type="hidden" id="modal-konversi1">
                    <input type="hidden" id="modal-satuan2">
                    <input type="hidden" id="modal-no-po">
                    <input type="hidden" id="qtyPack">
                    <button type="button" class="btn btn-primary btn-custom addItem me-2" id="addItem">Tambah</button>
                    <button type="button" class="btn btn-secondary tutup-input-qty-btn btn-custom"
                        data-bs-dismiss="modal">Sebelumnya</button>
                </div>
            </div>
        </div>
    </div>
@endsection
