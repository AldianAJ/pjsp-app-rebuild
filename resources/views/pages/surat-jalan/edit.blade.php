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
            font-size: 14px;
        }

        .select2-container .select2-selection--single:focus,
        .select2-container--open .select2-selection--single {
            border-color: #DDB808;
        }

        .select2-container--default .select2-results__option {
            font-weight: 600;
            font-size: 14px;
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
            font-size: 14px;
        }

        .form-control:focus {
            border-color: #DDB808;
        }

        .btn-custom {
            border-radius: 10px;
            font-size: 14px;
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

        $(document).ready(function () {
            var no_sj = "{{ $no_sj }}";
            var dataTableInitialized = false;

            function initializeDataTable() {
                table = $('#datatable-detail').DataTable({
                    ajax: {
                        url: "{{ url('penjualan-sj/history/edit') }}/" + no_sj,
                        data: {
                            type: 'details'
                        },
                    },
                    ordering: false,
                    columns: [{
                        data: null,
                        render: (data, type, row, meta) => meta.row + 1
                    },
                    {
                        data: "nm_brg",
                    },
                    {
                        data: "spek",
                    },
                    {
                        data: "qty_karton",
                        render: function (data, type, row) {
                            var formattedData = new Intl.NumberFormat('id-ID', {
                                minimumFractionDigits: 0,
                                maximumFractionDigits: 2
                            }).format(data);

                            return `
                                        <span class="qty-value" style="width: 5.5rem;">${formattedData}</span>
                                        <input type="text" inputmode="numeric" class="form-control text-end qty-input d-none" style="width: 5.5rem;" value="${formattedData}">
                                    `;
                        },
                        className: 'text-right'
                    },
                    {
                        data: "qty_total",
                        render: function (data, type, row) {
                            var formattedData = new Intl.NumberFormat('id-ID', {
                                minimumFractionDigits: 0,
                                maximumFractionDigits: 2
                            }).format(data);

                            return `
                                        <span class="qty-value-konversi" style="width: 5.5rem;">${formattedData}</span>
                                        <input type="text" inputmode="numeric" class="form-control text-end qty-input-konversi d-none" style="width: 5.5rem;" value="${formattedData}">
                                    `;
                        },
                        className: 'text-right'
                    },
                    {
                        data: "no_batch",
                        render: function (data, type, row) {
                            return `
                                        <span class="value-batch" style="width: 10rem;">${data}</span>
                                        <input type="text" class="form-control input-batch d-none" style="width: 10rem;" value="${data}">
                                    `;
                        },
                        className: 'text-center'
                    },
                    {
                        data: null,
                        render: function (data, type, row) {
                            return `
                                        <button class="btn btn-success waves-effect waves-light me-1 btn-custom edit-btn"><i class="bx bx-edit align-middle font-size-14"></i> Edit</button>
                                        <button class="btn btn-danger waves-effect waves-light btn-custom delete-btn"><i class="bx bx-trash align-middle font-size-14"></i> Hapus</button>
                                        <button class="btn btn-danger waves-effect waves-light me-1 btn-custom cancel-btn d-none"><i class="bx bx-x-circle align-middle font-size-14"></i> Batal</button>
                                        <button class="btn btn-primary waves-effect waves-light btn-custom save-btn d-none"><i class="bx bx-save align-middle font-size-14"></i> Simpan</button>
                                    `;
                        }
                    }
                    ],
                    rowCallback: function (row, data) {
                        $(row).attr('data-id', data.id);
                        $(row).attr('data-spek-id', data.spek_id);
                        $(row).data('konversi1', data.konversi1);
                        $(row).data('satuan1', data.satuan1);
                        $(row).data('satuan2', data.satuan2);
                        $(row).data('qty_po', data.qty_po);
                        $(row).data('selisih', data.selisih);
                    }
                });
            }

            $('#showDataBarangButton').on('click', function () {
                $('#editDataBarangModal').modal('show');

                if (!dataTableInitialized) {
                    initializeDataTable();
                    dataTableInitialized = true;
                }
            });

            $('#editDataBarangModal').on('click', '.edit-btn', function () {
                var $row = $(this).closest('tr');
                var konversi = parseInt($row.data('konversi1'))
                var qtyPO = parseInt($row.data('qty_po'))

                $row.find('.qty-value').addClass('d-none');
                $row.find('.qty-value-konversi').addClass('d-none');
                $row.find('.value-batch').addClass('d-none');
                $row.find('.qty-input').removeClass('d-none');
                $row.find('.qty-input-konversi').removeClass('d-none');
                $row.find('.input-batch').removeClass('d-none');
                $(this).addClass('d-none');
                $row.find('.save-btn').removeClass('d-none');
                $row.find('.cancel-btn').removeClass('d-none');
                $row.find('.delete-btn').addClass('d-none');

                $row.find('.qty-input').on('input', function () {
                    const qtyKarton = parseInt($row.find('.qty-input').val());

                    $row.find('.qty-input-konversi').val(qtyKarton * konversi);
                });

                $row.find('.qty-input-konversi').on('input', function () {
                    const qtyTotal = parseInt($row.find('.qty-input-konversi').val());

                    $row.find('.qty-input').val(Math.floor(qtyTotal / konversi));
                });
            });

            $('#editDataBarangModal').on('click', '.save-btn', function () {
                var $row = $(this).closest('tr');
                var qtyInput = $row.find('.qty-input');
                var qtyInputKonversi = $row.find('.qty-input-konversi');
                var InputBatch = $row.find('.input-batch');

                var qty_karton = parseInt(qtyInput.val());
                var qty_total = parseInt(qtyInputKonversi.val());
                var no_batch = InputBatch.val();
                var id = $row.data('id');
                var spek_id = $row.data('spek-id');
                var max_karton = $row.data('qty_po');
                var selisih = Number($row.data('selisih'));
                var satuan1 = $row.data('satuan1');
                var satuan2 = $row.data('satuan2');

                Swal.fire({
                    title: 'Apakah data yang anda inputkan sudah benar?',
                    showCancelButton: true,
                    confirmButtonText: 'Sudah',
                    cancelButtonText: 'Cek Lagi',
                    icon: 'question',
                }).then((result) => {
                    console.log(qty_karton, selisih, max_karton);
                    if ((qty_karton + selisih) > max_karton) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Pemberitahuan',
                            text: 'Qty yang diinput melebihi sisa PO, Harap melakukan pengecekan ulang qty',
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        if (result.isConfirmed) {
                            $.ajax({
                                url: "{{ route('penjualan.updateHistorySJ', ['no_sj' => $no_sj]) }}",
                                method: 'POST',
                                data: {
                                    last: 'edit',
                                    no_sj: "{{ $no_sj }}",
                                    items: [{
                                        id: id,
                                        spek_id: spek_id,
                                        qty_karton: qty_karton,
                                        qty_total: qty_total,
                                        no_batch: no_batch,
                                        satuan1: satuan1,
                                        satuan2: satuan2
                                    }],
                                    _token: "{{ csrf_token() }}",
                                },
                                success: function (response) {
                                    if (response.code === 200) {
                                        $row.find('.qty-value').text(qty_karton)
                                            .removeClass('d-none');
                                        $row.find('.qty-value-konversi').text(qty_total)
                                            .removeClass('d-none');
                                        $row.find('.value-batch').text(no_batch)
                                            .removeClass('d-none');
                                        qtyInput.addClass('d-none');
                                        qtyInputKonversi.addClass('d-none');
                                        InputBatch.addClass('d-none');
                                        $row.find('.save-btn, .cancel-btn').addClass(
                                            'd-none');
                                        $row.find('.edit-btn, .delete-btn').removeClass(
                                            'd-none');
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Sukses',
                                            text: response.messageEdit,
                                        }).then(() => location.reload());
                                    } else {
                                        Swal.fire({
                                            icon: 'error',
                                            title: response.message,
                                        }).then(() => location.reload());
                                    }
                                },
                            });
                        }
                    }

                });
            });

            $('#editDataBarangModal').on('click', '.cancel-btn', function () {
                var $row = $(this).closest('tr');
                var QtyKarton = $row.find('.qty-value').text();
                var QtyTotal = $row.find('.qty-value-konversi').text();
                var Batch = $row.find('.value-batch').text();
                $row.find('.qty-value').text(QtyKarton).removeClass('d-none');
                $row.find('.qty-value-konversi').text(QtyTotal).removeClass('d-none');
                $row.find('.value-batch').text(Batch).removeClass('d-none');
                $row.find('.qty-input').addClass('d-none');
                $row.find('.qty-input-konversi').addClass('d-none');
                $row.find('.input-batch').addClass('d-none');
                $(this).addClass('d-none');
                $row.find('.save-btn').addClass('d-none');
                $row.find('.edit-btn').removeClass('d-none');
                $row.find('.delete-btn').removeClass('d-none');
            });

            $('#editDataBarangModal').on('click', '.delete-btn', function () {
                var $row = $(this).closest('tr');
                var no_sj = "{{ $no_sj }}";
                var id = $row.data('id');
                var spek_id = $row.data('spek-id');

                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    text: "Data ini akan dihapus dan tidak dapat dikembalikan.",
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ route('penjualan.SJdestroyDetail', ['no_sj' => $no_sj]) }}",
                            method: 'GET',
                            data: {
                                no_sj: no_sj,
                                id: id,
                                spek_id: spek_id,
                                _token: "{{ csrf_token() }}"
                            },
                            success: function (response) {
                                Swal.fire({
                                    icon: response.code === 200 ? 'success' :
                                        'error',
                                    title: response.code === 200 ? 'Sukses' :
                                        'Error',
                                    text: response.code === 200 ? response
                                        .message : (response.message ||
                                            'Terjadi kesalahan, silakan coba lagi.'
                                    )
                                }).then(() => {
                                    if (response.code === 200) {
                                        $('#datatable-detail').DataTable().row(
                                            $row).remove().draw();
                                        location.reload();
                                    }
                                });
                            },
                            error: function (xhr) {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: 'Terjadi kesalahan, silakan coba lagi.'
                                });
                            }
                        });
                    }
                });
            });

            function checkFormChanges() {
                let isChanged = false;

                $('#updateForm input, #updateForm select').each(function () {
                    if ($(this).is(':visible') && $(this).data('original-value') !== $(this).val()) {
                        isChanged = true;
                    }
                });
            }

            $('#updateForm input, #updateForm select').each(function () {
                $(this).data('original-value', $(this).val());
            });

            $('#updateForm input, #updateForm select').on('input change', checkFormChanges);

            $('#no_pol').select2({
                width: 'resolve'
            });

            $('#showTambahDataBarangButton').on('click', function () {
                if ($.fn.DataTable.isDataTable('#datatable-barang')) {
                    $('#datatable-barang').DataTable().clear().destroy();
                }

                $('#datatable-barang').DataTable({
                    ajax: {
                        url: "{{ url('penjualan-sj/history/edit') }}/" + no_sj,
                        data: {
                            type: 'newItems',
                        }
                    },
                    ordering: false,
                    columns: [{
                        data: null,
                        render: (data, type, row, meta) => meta.row + 1,
                        className: 'text-center',
                    },
                    {
                        data: "nm_brg"
                    },
                    {
                        data: "spek"
                    },
                    {
                        data: "qty_po",
                        render: function (data) {
                            return new Intl.NumberFormat('id-ID', {
                                minimumFractionDigits: 0,
                                maximumFractionDigits: 2
                            }).format(data);
                        },
                        className: 'text-right',
                    },
                    {
                        data: "selisih",
                        render: function (data) {
                            return new Intl.NumberFormat('id-ID', {
                                minimumFractionDigits: 0,
                                maximumFractionDigits: 2
                            }).format(data);
                        },
                        className: 'text-right',
                    },
                    {
                        data: "satuan1",
                        className: 'text-center',
                    },
                    ],
                    createdRow: function (row, data, dataIndex) {
                        let selisihValue = parseFloat(data.selisih);

                        (selisihValue === 0) ?
                            $(row).addClass('disabled-row').css('cursor', 'not-allowed').off(
                                'click') : $(row).on('click', () => showQtyModal(data.spek_id,
                                    data.spek, data.satuan1, data.konversi1, data.selisih, data
                                    .satuan2));
                    }
                });
                $('#dataSpek').modal('show');
            });

            window.showQtyModal = function (spek_id, spek, satuan1, konversi1, selisih, satuan2) {
                const modal = document.getElementById('qtyModal');
                const modalQty = document.getElementById('modal-qty');
                const keteranganField = document.getElementById('keterangan');
                const modalSpekId = document.getElementById('modal-spek-id');
                const modalSpek = document.getElementById('modal-spek');
                const modalSelisih = document.getElementById('modal-selisih');
                const modalSatuan1 = document.getElementById('modal-satuan1');
                const modalKonversi1 = document.getElementById('modal-konversi1');
                const modalSatuan2 = document.getElementById('modal-satuan2');

                modalSpekId.value = spek_id;
                modalSpek.value = spek;
                modalQty.value = modalSelisih.value = selisih;
                modalSatuan1.innerText = modalSatuan1.value = satuan1;
                modalKonversi1.value = parseInt(konversi1, 10);
                modalSatuan2.value = satuan2;

                keteranganField.value = `${selisih} ${satuan1} @${parseInt(konversi1, 10)} ${satuan2}`;

                $('#dataSpek').modal('hide');
                new bootstrap.Modal(modal).show();
            };


            $('#modal-qty').on('input', function () {
                const qty = parseFloat($(this).val()) || 0;
                const konversi1 = parseInt($('#modal-konversi1').val(), 10) || 1;
                const satuan1 = $('#modal-satuan1').val();
                const satuan2 = $('#modal-satuan2').val();
                $('#keterangan').val(`${qty} ${satuan1} @${konversi1} ${satuan2}`);
            });

            $('#qtyModal .tutup-input-qty-btn').on('click', function () {
                $('#qtyModal').modal('hide');
                $('#dataSpek').modal('show');
            });

            let qtyPack;

            $('#addItem').on('click', function () {
                const spek_id = $('#modal-spek-id').val();
                const qty = parseInt($('#modal-qty').val());
                const maxQty = parseInt($('#modal-selisih').val());
                const konversi1 = parseInt($('#modal-konversi1').val(), 10) || 1;
                const no_batch = $('#no_batch').val();
                const keterangan = $('#keterangan').val();
                const satuan1 = $('#modal-satuan1').val();
                const satuan2 = $('#modal-satuan2').val();

                if (isNaN(qty) || qty === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Pemberitahuan',
                        text: 'Qty tidak boleh kosong atau 0!'
                    });
                    $('#modal-qty, #modal-selisih').val(maxQty);
                    $('#keterangan').val(
                        `${maxQty} ${satuan1} @${konversi1} ${satuan2}`
                    );
                    return;
                }

                if (qty > maxQty) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Pemberitahuan',
                        text: `Qty tidak boleh melebihi: ${maxQty} ${satuan1}`
                    });
                    $('#modal-qty, #modal-selisih').val(maxQty);
                    $('#keterangan').val(
                        `${maxQty} ${satuan1} @${konversi1} ${satuan2}`
                    );
                    return;
                }

                let totalQty = 0;
                $('#selected-items tbody tr').each(function () {
                    if ($(this).data('spek-id') === spek_id) {
                        totalQty += parseInt($(this).find('td').eq(3).text().split(' ')[0]);
                    }
                });

                if (totalQty + qty > maxQty) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Pemberitahuan',
                        text: 'Qty yang diinput melebihi sisa PO, Harap melakukan pengecekan ulang qty'
                    });
                    return;
                }

                let qtyPack = qty * konversi1;
                $('#qtyPack').val(qtyPack);

                const spek = $('#modal-spek').val();
                const table = $('#selected-items tbody');
                table.append(
                    `<tr data-spek-id="${spek_id}">
                    <td class="text-center">${table.find('tr').length + 1}</td>
                    <td class="text-center">${spek}</td>
                    <td class="text-center">${no_batch}</td>
                    <td class="text-center">${keterangan}</td>
                    <td class="text-center">
                        <button class="btn btn-danger waves-effect waves-light btn-custom" onclick="removeItem(this)">
                            <i class="bx bxs-trash align-middle font-size-14"></i>
                        </button>
                    </td>
                </tr>`
                );

                $('#list-pengiriman').show();
                $('#submitButton').hide();
                $('#backIndex').hide();

                $('#qtyModal').modal('hide');
                $('#dataSpek').modal('show');
            });

            window.removeItem = function (button) {
                const row = $(button).closest('tr');
                row.remove();

                if ($('#selected-items tbody tr').length === 0) {
                    $('#list-pengiriman').hide();
                    $('#submitButton').show();
                    $('#backIndex').show();
                }
            };


            $('#submitCreateItemButton').click(function (e) {
                e.preventDefault();

                Swal.fire({
                    title: 'Apakah data yang anda inputkan sudah benar?',
                    showCancelButton: true,
                    confirmButtonText: 'Sudah',
                    cancelButtonText: 'Cek Lagi',
                    icon: 'question',
                }).then((result) => {
                    if (result.isConfirmed) {
                        let itemsData = [];

                        $('#selected-items tbody tr').each(function () {
                            const spek_id = $(this).data('spek-id');
                            const no_batch = $(this).find('td').eq(2).text();

                            itemsData.push({
                                spek_id: spek_id,
                                no_batch: no_batch,
                                qty_karton: $('#modal-qty').val(),
                                qty_total: $('#qtyPack').val(),
                                satuan1: $('#modal-satuan1').val(),
                                satuan2: $('#modal-satuan2').val(),
                                konversi1: $('#modal-konversi1').val(),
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
                                _token: "{{ csrf_token() }}",
                            },
                            cache: false,
                            success: response => {
                                Swal.fire({
                                    icon: response.code === 200 ? 'success' : 'error',
                                    title: response.code === 200 ? 'Sukses' : 'Error',
                                    text: response.code === 200 ? response.messageCreate : response.message,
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

        $('#submitButton').click(function (e) {
            e.preventDefault();

            // Show confirmation dialog
            Swal.fire({
                title: 'Apakah data yang anda inputkan sudah benar?',
                showCancelButton: true,
                confirmButtonText: 'Sudah',
                cancelButtonText: 'Cek Lagi',
                icon: 'question',
            }).then((result) => {
                // If the user confirms, proceed with the AJAX request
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
                                icon: response.code === 200 ? 'success' : 'error',
                                title: response.code === 200 ? 'Sukses' : 'Error',
                                text: response.code === 200 ? response.messageHeader : response.message,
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
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <h4 class="mb-sm-0 font-size-18">History Surat Jalan</h4>

                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item">
                            <a href="{{ route('penjualan.indexHistorySJ') }}">History Surat Jalan</a>
                        </li>
                        <li class="breadcrumb-item active">Edit Surat Jalan</li>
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
                    <form id="updateForm" action="{{ route('penjualan.updateHistorySJ', ['no_sj' => $no_sj]) }}"
                        method="post" enctype="multipart/form-data">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 mt-3">
                                <label for="no_sj">No. Surat Jalan :</label>
                                <input type="text" id="no_sj" class="form-control" name="no_sj" value="{{ $no_suja }}"
                                    readonly>
                            </div>
                            <div class="col-md-6 mt-3">
                                <label for="tgl">Tanggal :</label>
                                <input type="date" class="form-control" name="tgl" value="{{ $tgl }}" readonly>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mt-3">
                                <label for="no_po">No. PO :</label>
                                <input type="text" class="form-control" name="no_po" id="no_po" value="{{ $no_pos }}"
                                    readonly>
                            </div>
                            <div class="col-md-6 mt-3">
                                <label for="no_segel">No. Segel :</label>
                                <input type="text" class="form-control" name="no_segel" id="no_segel" value="{{ $segels }}"
                                    placeholder="Masukkan Nomor Segel" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mt-3">
                                <label for="no_pol">No. Pol :</label>
                                <select class="form-control" name="no_pol" id="no_pol" style="width: 100%;" required>
                                    <option value="">-- Pilih No. Pol --</option>
                                    @foreach ($pols as $pol)
                                        <option value="{{ $pol->no_pol }}" @if ($pol->no_pol == $data_pol) selected @endif>
                                            {{ $pol->no_pol }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-12 mt-3">
                                <label for="driver">Pengantar :</label>
                                <input type="text" class="form-control" name="driver" id="driver" value="{{ $drivers }}"
                                    placeholder="Masukkan Driver / Helper" required>
                            </div>
                        </div>
                        <div class="mt-3">
                            <button type="submit" id="submitButton"
                                class="btn btn-primary waves-effect waves-light btn-custom me-2">
                                <i class="bx bx bxs-save align-middle me-2 font-size-18"></i>Simpan
                            </button>
                            <a href="{{ route('penjualan.indexHistorySJ') }}" id="backIndex"
                                class="btn btn-secondary waves-effect waves-light btn-custom">
                                <i class="bx bx-caret-left align-middle me-2 font-size-18"></i>Kembali
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="row">
                <div class="col-md-12 mb-3">
                    <button type="button" class="btn btn-dark waves-effect waves-light btn-custom" id="showDataBarangButton"
                        data-toggle="modal" data-target="#editDataBarangModal">
                        <i class="bx bx-edit align-middle me-2 font-size-18"></i>Edit Data Barang
                    </button>
                </div>
                <div class="col-xl-12">
                    <button type="button" class="btn btn-dark waves-effect waves-light btn-custom"
                        id="showTambahDataBarangButton">
                        <i class="bx bx-plus-circle align-middle me-2 font-size-18"></i>Tambah Data Barang
                    </button>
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
                        <div class="col-md-12">
                            <div class="table-responsive">
                                <table class="table align-middle table-nowrap table-bordered" id="datatable-barang">
                                    <thead class="table-light">
                                        <tr>
                                            <th>No</th>
                                            <th>Nama Barang</th>
                                            <th>Detail Barang</th>
                                            <th>Qty PO</th>
                                            <th>Qty Sisa PO</th>
                                            <th>Satuan</th>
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
                    <h3 class="modal-title fw-bolder">Input Qty</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="spek" class="form-label">Nama Barang :</label>
                        <input type="text" id="modal-spek" class="form-control" readonly>
                        <input type="hidden" id="modal-spek-id">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="modal-qty" class="form-label">Qty PO :</label>
                            <div class="d-flex align-items-center">
                                <input type="text" inputmode="numeric" id="modal-qty" maxlength="10"
                                    class="form-control text-end me-2" required>
                                <label for="satuan" class="form-label fw-bolder" id="modal-satuan1"></label>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="no_batch" class="form-label">No. Batch :</label>
                            <input type="text" id="no_batch" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="keterangan" class="form-label">Keterangan :</label>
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

    <div class="row" id="list-pengiriman" style="display: none;">
        <div class="col-xl-8 mt-2">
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
                            <i class="bx bx bxs-save align-middle me-2 font-size-18"></i>Simpan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
