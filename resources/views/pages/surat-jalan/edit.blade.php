@extends('layouts.app')

@section('title')
Edit Surat Jalan
@endsection

@push('after-app-style')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container .select2-selection--single {
        padding: 0.25rem 0.25rem;
        height: 40px;
        border-radius: 10px;
        border: 3px solid #ddd;
        font-weight: 600;
        font-size: 14px;
    }

    .select2-container .select2-selection--single:focus,
    .select2-container--open .select2-selection--single {
        border-color: #fbbf24;
    }

    .select2-container--default .select2-results__option {
        font-weight: 600;
        font-size: 14px;
    }

    #datatable-barang tbody tr {
        cursor: pointer;
    }

    #datatable-barang tbody tr:hover {
        background-color: #FFE7C2;
    }

    .text-right {
        text-align: right;
    }

    .text-center {
        text-align: center;
    }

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
                            render: function(data, type, row) {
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
                            render: function(data, type, row) {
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
                            render: function(data, type, row) {
                                return `
                                <span class="value-batch" style="width: 10rem;">${data}</span>
                                <input type="text" class="form-control input-batch d-none" style="width: 10rem;" value="${data}">
                            `;
                            },
                            className: 'text-center'
                        },
                        {
                            data: null,
                            render: function(data, type, row) {
                                return `
                                <button class="btn btn-success waves-effect waves-light me-1 btn-custom edit-btn"><i class="bx bx-edit align-middle font-size-14"></i> Edit</button>
                                <button class="btn btn-danger waves-effect waves-light btn-custom delete-btn"><i class="bx bx-trash align-middle font-size-14"></i> Hapus</button>
                                <button class="btn btn-danger waves-effect waves-light me-1 btn-custom cancel-btn d-none"><i class="bx bx-x-circle align-middle font-size-14"></i> Batal</button>
                                <button class="btn btn-primary waves-effect waves-light btn-custom save-btn d-none"><i class="bx bx-save align-middle font-size-14"></i> Simpan</button>
                                <button class="btn btn-primary waves-effect waves-light btn-custom save-create d-none"><i class="bx bx-save align-middle font-size-14"></i> Simpan</button>
                            `;
                            }
                        }
                    ],
                    rowCallback: function(row, data) {
                        $(row).attr('data-id', data.id);
                        $(row).attr('data-spek-id', data.spek_id);
                        $(row).data('konversi1', data.konversi1);
                        $(row).data('satuan1', data.satuan1);
                        $(row).data('satuan2', data.satuan2);
                    }
                });
            }

            $('#add-item-btn').on('click', function() {
                $.ajax({
                    url: "{{ url('penjualan-sj/history/edit') }}/" + no_sj,
                    data: {
                        type: 'newItems'
                    },
                    success: function(response) {
                        const groupedItems = response.groupedItems || {};
                        const newRow = table.row.add({
                            id: '',
                            nm_brg: '',
                            spek: '',
                            qty_karton: '',
                            qty_total: '',
                            no_batch: '',
                            ket: ''
                        }).draw(false).node();

                        const $newRow = $(newRow);

                        const nmBrgOptions = "<option value=''>-- Pilih barang --</option>" +
                            Object.keys(groupedItems).map(brg_id =>
                                `<option value="${brg_id}" data-brg_id="${brg_id}">${groupedItems[brg_id][0].nm_brg}</option>`
                            ).join('');


                        $newRow.find('td:nth-child(2)').html(
                            `<select class="form-control nm_brg-dropdown" style="width: 10rem">${nmBrgOptions}</select>`
                        );

                        $newRow.find('td:nth-child(3)').html(
                            `<select class="form-control spek-dropdown" style="width: 10rem">
                    <option value="">-- Pilih Spek --</option>
                </select>`
                        );
                        $newRow.find('td:nth-child(6)').html(
                            `<input type="text" class="form-control text-center no_batch-input" style="width: 7rem">`
                        );

                        $newRow.find('.qty-value').addClass('d-none');
                        $newRow.find('.qty-input').removeClass('d-none');
                        $newRow.find('.qty-value-konversi').addClass('d-none');
                        $newRow.find('.qty-input-konversi').removeClass('d-none');

                        $newRow.find('.edit-btn').addClass('d-none');
                        $newRow.find('.delete-btn').addClass('d-none');
                        $newRow.find('.save-create, .cancel-btn').removeClass('d-none');

                        $newRow.find('.cancel-btn').on('click', function() {
                            table.row($newRow).remove().draw();
                        });

                        let konversi1 = 1;
                        let selisih = 0;

                        function updateQtyFields() {
                            let qtyKarton = parseFloat($newRow.find('.qty-input').val()) || 0;
                            let qtyTotal = qtyKarton * konversi1;
                            $newRow.find('.qty-input-konversi').val(qtyTotal);
                        }

                        function handleQtyInput() {
                            if ($(this).val() === '') {
                                $(this).val(0);
                            }
                            updateQtyFields();
                        }

                        $newRow.find('.qty-input, .qty-input-konversi')
                            .attr('maxlength', 15)
                            .on('keyup input', handleQtyInput);

                        function updateSpekOptions(itemsForBrg) {
                            const uniqueSpek = new Set();

                            itemsForBrg.forEach(item => {
                                uniqueSpek.add(item.spek);
                            });

                            const spekOptions = `<option value="">-- Pilih Spek --</option>` +
                                Array.from(uniqueSpek).map(spek => {
                                    const item = itemsForBrg.find(i => i.spek === spek);
                                    return `<option value="${item.spek}" data-satuan1="${item.satuan1}" data-satuan2="${item.satuan2}" data-konversi="${item.konversi1}" data-spek-id="${item.spek_id}" data-selisih="${item.selisih}">${item.spek}</option>`;
                                }).join('');

                            $newRow.find('.spek-dropdown').html(spekOptions);

                            const firstSpek = itemsForBrg[0];
                            $newRow.find('.satuan1-input').val(firstSpek.satuan1);
                            $newRow.find('.satuan2-input').val(firstSpek.satuan2);
                            konversi1 = firstSpek.konversi1;
                        }

                        function handleBrgChange() {
                            const selectedBrgId = $(this).val();
                            const itemsForBrg = groupedItems[selectedBrgId];

                            if (itemsForBrg) {
                                const spekDropdown = $newRow.find('.spek-dropdown');
                                spekDropdown.html('<option value="">-- Pilih Spek --</option>');
                                updateSpekOptions(itemsForBrg);
                                $newRow.find('.satuan1-input, .satuan2-input').val('');
                                konversi1 = 1;
                            } else {
                                $newRow.find('.spek-dropdown').html(
                                    '<option value="">Tidak ada spesifikasi</option>');
                                $newRow.find('.satuan1-input, .satuan2-input').val('');
                                konversi1 = 1;
                            }
                        }

                        function handleSpekChange() {
                            const selectedSpek = $(this).find('option:selected');
                            const satuan1 = selectedSpek.data('satuan1');
                            const satuan2 = selectedSpek.data('satuan2');
                            selisih = parseFloat(selectedSpek.data('selisih')) || 0;
                            konversi1 = parseFloat(selectedSpek.data('konversi')) || 1;

                            $newRow.data('satuan1', satuan1);
                            $newRow.data('satuan2', satuan2);

                            $newRow.find('.qty-input').val(selisih);

                            updateQtyFields();
                        }

                        $newRow.find('.nm_brg-dropdown').on('change', handleBrgChange);
                        $newRow.find('.spek-dropdown').on('change', handleSpekChange);

                        $newRow.find('.qty-input').on('keyup input', function() {
                            const qtyKarton = parseFloat($(this).val()) || 0;

                            if (qtyKarton > selisih) {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Qty tidak boleh melebihi qty sisa'
                                }).then(() => {
                                    $(this).val(selisih);
                                    $(this).focus();
                                });
                            }
                            updateQtyFields();
                        });

                        $newRow.find('.save-create').on('click', function() {
                            const {
                                spek,
                                spekID,
                                qtyKarton,
                                qtyTotal,
                                noBatch
                            } = {
                                spek: $newRow.find('.spek-dropdown').val(),
                                spekID: $newRow.find('.spek-dropdown').find(
                                    'option:selected').data('spek-id'),
                                qtyKarton: parseFloat($newRow.find('.qty-input').val()),
                                qtyTotal: parseFloat($newRow.find('.qty-input-konversi')
                                    .val()),
                                noBatch: $newRow.find('.no_batch-input').val()
                            };
                            const satuan1 = $newRow.data('satuan1');
                            const satuan2 = $newRow.data('satuan2');

                            Swal.fire({
                                title: 'Apakah data yang anda inputkan sudah benar?',
                                icon: 'question',
                                showCancelButton: true,
                                confirmButtonText: 'Sudah',
                                cancelButtonText: 'Cek Lagi',
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    $.ajax({
                                        url: "{{ route('penjualan.updateHistorySJ', ['no_sj' => $no_sj]) }}",
                                        method: 'POST',
                                        data: {
                                            _token: "{{ csrf_token() }}",
                                            no_sj: "{{ $no_sj }}",
                                            last: 'create',
                                            items: [{
                                                spek_id: spekID,
                                                qty_karton: qtyKarton,
                                                qty_total: qtyTotal,
                                                satuan1: satuan1,
                                                satuan2: satuan2,
                                                no_batch: noBatch,
                                                spek: spek
                                            }]
                                        },
                                        success: function(response) {
                                            Swal.fire({
                                                icon: response
                                                    .code ===
                                                    200 ?
                                                    'success' :
                                                    'error',
                                                title: response
                                                    .code ===
                                                    200 ?
                                                    'Sukses' :
                                                    'Error',
                                                text: response
                                                    .code ===
                                                    200 ?
                                                    response
                                                    .messageCreate :
                                                    response
                                                    .message
                                            }).then(() => {
                                                if (response
                                                    .code ===
                                                    200) {
                                                    location
                                                        .reload();
                                                }
                                            });
                                        }
                                    });
                                }
                            });
                        });
                    }
                });
            });

            $('.btn-close, .btn-selesai').on('click', function() {
                if (addedRow) {
                    table.row(addedRow).remove().draw();
                    addedRow = null;
                }
            });

            $('#showDataBarangButton').on('click', function() {
                $('#editDataBarangModal').modal('show');

                if (!dataTableInitialized) {
                    initializeDataTable();
                    dataTableInitialized = true;
                }
            });

            $('#editDataBarangModal').on('click', '.edit-btn', function() {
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

                $row.find('.qty-input').on('input', function() {
                    const qtyKarton = parseInt($row.find('.qty-input').val());

                    $row.find('.qty-input-konversi').val(qtyKarton * konversi);
                });

                $row.find('.qty-input-konversi').on('input', function() {
                    const qtyTotal = parseInt($row.find('.qty-input-konversi').val());

                    $row.find('.qty-input').val(Math.floor(qtyTotal / konversi));
                });
            });

            $('#editDataBarangModal').on('click', '.save-btn', function() {
                var $row = $(this).closest('tr');
                var qtyInput = $row.find('.qty-input');
                var qtyInputKonversi = $row.find('.qty-input-konversi');
                var InputBatch = $row.find('.input-batch');

                var qty_karton = parseInt(qtyInput.val());
                var qty_total = parseInt(qtyInputKonversi.val());
                var no_batch = InputBatch.val();
                var id = $row.data('id');
                var spek_id = $row.data('spek-id');
                var satuan1 = $row.data('satuan1');
                var satuan2 = $row.data('satuan2');

                Swal.fire({
                    title: 'Apakah data yang anda inputkan sudah benar?',
                    showCancelButton: true,
                    confirmButtonText: 'Sudah',
                    cancelButtonText: 'Cek Lagi',
                    icon: 'question',
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ route('penjualan.updateHistorySJ', ['no_sj' => $no_sj]) }}",
                            method: 'POST',
                            data: {
                                _token: "{{ csrf_token() }}",
                                no_sj: "{{ $no_sj }}",
                                last: 'edit',
                                items: [{
                                    id: id,
                                    spek_id: spek_id,
                                    qty_karton: qty_karton,
                                    qty_total: qty_total,
                                    no_batch: no_batch,
                                    satuan1: satuan1,
                                    satuan2: satuan2
                                }]
                            },
                            success: function(response) {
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
                });
            });


            $('#editDataBarangModal').on('click', '.cancel-btn', function() {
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

            $('#editDataBarangModal').on('click', '.delete-btn', function() {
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
                            success: function(response) {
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
                            error: function(xhr) {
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

                $('#updateForm input, #updateForm select').each(function() {
                    if ($(this).is(':visible') && $(this).data('original-value') !== $(this).val()) {
                        isChanged = true;
                    }
                });
            }

            $('#updateForm input, #updateForm select').each(function() {
                $(this).data('original-value', $(this).val());
            });

            $('#updateForm input, #updateForm select').on('input change', checkFormChanges);

            $('#no_pol').select2({
                width: 'resolve'
            });

            $('#showTambahDataBarangButton').on('click', function() {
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
                            render: (data, type, row, meta) => meta.row + 1
                        },
                        {
                            data: "nm_brg"
                        },
                        {
                            data: "spek"
                        },
                        {
                            data: "qty_po",
                            render: function(data) {
                                return new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);
                            },
                            className: 'text-right',
                        },
                        {
                            data: "selisih",
                            render: function(data) {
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
                    rowCallback: function(row, data) {
                        $(row).on('click', function() {
                            showSpecs(data.spek_id, data.spek, data.satuan1, data.konversi1,  data.selisih);
                        });
                    }
                });
                $('#dataSpek').modal('show');
            });

            window.showQtyModal = function(spek_id, spek, satuan1, konversi1, selisih) {
                const modal = document.getElementById('qtyModal');
                document.getElementById('modal-spek-id').value = spek_id;
                document.getElementById('modal-spek').value = spek;
                document.getElementById('modal-qty').value = '';
                document.getElementById('modal-satuan1').innerText = satuan1;
                document.getElementById('modal-konversi1').value = konversi1;
                document.getElementById('modal-satuan2').value = konversi1;

                updateHargaPack();
                removeBackdrop();
                $('#dataSpek').modal('hide');
                new bootstrap.Modal(modal).show();
            };
        });

        $('#submitButton').click(function(e) {
            e.preventDefault();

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
        });
</script>
@endpush

@section('content')
<!-- Page Title -->
<div class="row">
    <div class="col-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0 font-size-18">Edit Surat Jalan</h4>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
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
                            <input type="text" class="form-control" name="no_po" value="{{ $no_pos }}" readonly>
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
                        <div class="col-md-6 mt-3">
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
                        <a href="{{ route('penjualan.indexHistorySJ') }}"
                            class="btn btn-secondary waves-effect waves-light btn-custom">
                            <i class="bx bx-caret-left align-middle me-2 font-size-18"></i>Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="row">
            <div class="col-md-12 mb-3">
                <button type="button" class="btn btn-dark waves-effect waves-light btn-custom" id="showDataBarangButton"
                    data-toggle="modal" data-target="#editDataBarangModal">
                    <i class="bx bx-edit align-middle me-2 font-size-18"></i>Edit Data Barang
                </button>
            </div>
            <div class="col-md-12">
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
                    <div class="d-flex justify-content-center mt-3 mb-3">
                        <button type="button" class="btn btn-dark waves-effect waves-light btn-custom"
                            id="add-item-btn"><i class="bx bx-plus-circle align-middle me-2 font-size-18"></i>Tambah
                            Barang</button>
                    </div>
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
@endsection