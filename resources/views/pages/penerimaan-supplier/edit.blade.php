@extends('layouts.app')

@section('title')
Edit Penerimaan Supplier
@endsection

@push('after-app-style')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container .select2-selection--single {
        padding: 0.30rem 0.45rem;
        height: 38.2px;
        border-radius: 10px;
        border: 3px solid #ddd;
        font-weight: 600;
        font-size: 14px;
    }

    .select2-container .select2-selection--single:focus,
    .select2-container--open .select2-selection--single {
        border-color: #fbbf24;
        box-shadow: 0 0 0 2px rgba(255, 183, 0, 0.5);
    }

    .select2-container--default .select2-results__option {
        font-weight: 600;
        font-size: 14px;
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
        cursor: pointer;
        font-weight: 600;
        font-size: 14px;
    }

    .form-control:focus {
        border-color: #fbbf24;
        box-shadow: 0 0 0 2px rgba(255, 183, 0, 0.5);
    }
</style>
@endpush

@push('after-app-script')
<script src="{{ asset('assets/libs/datatables.net/js/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('assets/libs/datatables.net-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
<script src="{{ asset('assets/libs/datatables.net-responsive/js/dataTables.responsive.min.js') }}"></script>
<script src="{{ asset('assets/libs/datatables.net-responsive-bs4/js/responsive.bootstrap4.min.js') }}"></script>
<script src="{{ asset('assets/js/pages/datatables.init.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="{{ asset('assets/libs/sweetalert2/sweetalert2.min.js') }}"></script>

<script>
    $(document).ready(function() {
            var no_trm = "{{ $no_trm }}";
            var dataTableInitialized = false;

            function initializeDataTable() {
                $('#datatable-detail').DataTable({
                    ajax: {
                        url: "{{ url('penerimaan-supplier/history/edit') }}/" + no_trm,
                        data: {
                            type: 'details'
                        }
                    },
                    lengthMenu: [5],
                    columns: [{
                            data: null,
                            render: (data, type, row, meta) => meta.row + 1
                        },
                        {
                            data: "nama"
                        },
                        {
                            data: "qty_beli",
                            render: function(data, type, row) {
                                var formattedData = new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);

                                return `
                                    <span class="qty-value" style="width: 5.5rem;">${formattedData}</span>
                                    <input type="number" class="form-control qty-input text-end d-none" style="width: 5.5rem;" value="${formattedData}">
                                `;
                            },
                            className: 'text-right'
                        },
                        {
                            data: "satuan_beli",
                            className: 'text-center'
                        },
                        {
                            data: "qty_std",
                            render: function(data, type, row) {
                                var formattedData = new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2,
                                }).format(data);

                                return `
                                    <span class="qty-value-konversi" style="width: 5.5rem;">${formattedData}</span>
                                    <input type="text" inputmode="numeric" class="form-control qty-input-konversi text-end d-none" style="width: 5.5rem;" value="${formattedData}">
                                `;
                            },
                            className: 'text-right',
                        },
                        {
                            data: "satuan_std",
                            className: 'text-center'
                        },
                        {
                            data: null,
                            render: function(data, type, row) {
                                return `
                                    <button class="btn btn-success waves-effect waves-light edit-btn"><i class="bx bx-edit align-middle font-size-14"></i> Edit</button>
                                    <button class="btn btn-danger waves-effect waves-light delete-btn"><i class="bx bx-trash align-middle font-size-14"></i> Hapus</button>
                                    <button class="btn btn-primary waves-effect waves-light save-btn d-none"><i class="bx bx-save align-middle font-size-14"></i> Simpan</button>
                                    <button class="btn btn-danger waves-effect waves-light cancel-btn d-none"><i class="bx bx-x-circle align-middle font-size-14"></i> Batal</button>
                                `;
                            },
                            className: 'text-center'
                        }
                    ],
                    rowCallback: function(row, data) {
                        $(row).attr('data-id', data.id);
                        $(row).attr('data-brg-id', data.brg_id);
                        $(row).attr('data-spek-id', data.spek_id)
                        $(row).data('konversi1', data.konversi1);
                    }
                });
            }

            $('#add-item-btn').on('click', function() {
                $.ajax({
                    url: "{{ url('penerimaan-supplier/history/edit') }}/" + no_trm,
                    data: {
                        type: 'newItems'
                    },
                    success: function(response) {
                        const groupedItems = response.groupedItems || {};
                        const newRow = table.row.add({
                            id: '',
                            nm_brg: '',
                            spek: '',
                            qty_beli: '',
                            satuan_beli: '',
                            qty_std: '',
                            satuan_std: ''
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
                            `<select class="form-control spek-dropdown" style="width: 10rem"><option value="">-- Pilih Spek --</option></select>`
                        );
                        $newRow.find('td:nth-child(5)').html(
                            `<input type="text" class="form-control text-center satuan1-input" style="width: 7rem" readonly>`
                        );
                        $newRow.find('td:nth-child(7)').html(
                            `<input type="text" class="form-control text-center satuan2-input" readonly>`
                        );

                        $newRow.find('.qty-value').addClass('d-none');
                        $newRow.find('.qty-input').removeClass('d-none');
                        $newRow.find('.qty-value-konversi').addClass('d-none');
                        $newRow.find('.qty-input-konversi').removeClass('d-none');

                        $newRow.find('.edit-btn').addClass('d-none');
                        $newRow.find('.save-create, .cancel-btn').removeClass('d-none');

                        $newRow.find('.cancel-btn').on('click', function() {
                            table.row($newRow).remove().draw();
                        });

                        let konversi = 1;

                        function updateQtyFields() {
                            let qtyBeli = parseFloat($newRow.find('.qty-input').val()) || 0;
                            let qtyStd = parseFloat($newRow.find('.qty-input-konversi')
                                .val()) || 0;

                            if ($newRow.find('.qty-input').val()) {
                                qtyStd = qtyBeli * konversi;
                                $newRow.find('.qty-input-konversi').val(qtyStd);
                            }

                            if ($newRow.find('.qty-input-konversi').val()) {
                                qtyBeli = qtyStd / konversi;
                                $newRow.find('.qty-input').val(qtyBeli);
                            }
                        }

                        function handleQtyInput() {
                            if ($(this).val() === '') {
                                $(this).val(0);
                            }
                            updateQtyFields();
                        }

                        $newRow.find('.qty-input, .qty-input-konversi')
                            .attr('maxlength', 12)
                            .on('keyup input', handleQtyInput);

                        function updateSpekOptions(itemsForBrg) {
                            const spekOptions = itemsForBrg.map(item =>
                                `<option value="${item.spek}" data-satuan1="${item.satuan1}" data-satuan2="${item.satuan2}" data-konversi="${item.konversi1}" data-spek-id="${item.spek_id}">${item.spek}</option>`
                            ).join('');
                            $newRow.find('.spek-dropdown').html(spekOptions);

                            const firstSpek = itemsForBrg[0];
                            $newRow.find('.satuan1-input').val(firstSpek.satuan1);
                            $newRow.find('.satuan2-input').val(firstSpek.satuan2);
                            konversi = firstSpek.konversi1;
                        }

                        function handleBrgChange() {
                            const selectedBrgId = $(this).val();
                            const itemsForBrg = groupedItems[selectedBrgId];

                            if (itemsForBrg) {
                                updateSpekOptions(itemsForBrg);
                            } else {
                                $newRow.find('.spek-dropdown').html(
                                    '<option value="">Tidak ada spesifikasi</option>');
                                $newRow.find('.satuan1-input, .satuan2-input').val('');
                                konversi = 1;
                            }
                        }

                        function handleSpekChange() {
                            const selectedSpek = $(this).find('option:selected');
                            const satuan1 = selectedSpek.data('satuan1');
                            const satuan2 = selectedSpek.data('satuan2');
                            konversi = selectedSpek.data('konversi');

                            $newRow.find('.satuan1-input').val(satuan1);
                            $newRow.find('.satuan2-input').val(satuan2);
                        }

                        $newRow.find('.nm_brg-dropdown').on('change', handleBrgChange);
                        $newRow.find('.spek-dropdown').on('change', handleSpekChange);

                        $newRow.find('.save-create').on('click', function() {
                            const {
                                brgId,
                                spek,
                                spekID,
                                qtyBeli,
                                qtyStd,
                                satuanBeli,
                                satuanStd
                            } = {
                                brgId: $newRow.find('.nm_brg-dropdown').val(),
                                spek: $newRow.find('.spek-dropdown').val(),
                                spekID: $newRow.find('.spek-dropdown').find(
                                    'option:selected').data('spek-id'),
                                qtyBeli: parseFloat($newRow.find('.qty-input').val()),
                                qtyStd: parseFloat($newRow.find('.qty-input-konversi')
                                    .val()),
                                satuanBeli: $newRow.find('.satuan1-input').val(),
                                satuanStd: $newRow.find('.satuan2-input').val()
                            };

                            Swal.fire({
                                title: 'Apakah data yang anda inputkan sudah benar?',
                                icon: 'question',
                                showCancelButton: true,
                                confirmButtonText: 'Sudah',
                                cancelButtonText: 'Cek Lagi',
                                reverseButtons: true
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    $.ajax({
                                        url: "{{ route('penerimaan-supplier.updateHistory', ['no_trm' => $no_trm]) }}",
                                        method: 'POST',
                                        data: {
                                            _token: "{{ csrf_token() }}",
                                            no_trm: "{{ $no_trm }}",
                                            last: 'create',
                                            items: [{
                                                brg_id: brgId,
                                                spek_id: spekID,
                                                qty_beli: qtyBeli,
                                                qty_std: qtyStd,
                                                satuan_beli: satuanBeli,
                                                satuan_std: satuanStd,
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

            $('#showEditDataBarang').on('click', function() {
                $('#editDataBarangModal').modal('show');

                if (!dataTableInitialized) {
                    initializeDataTable();
                    dataTableInitialized = true;
                }
            });

            $('#editDataBarangModal').on('click', '.edit-btn', function() {
                var $row = $(this).closest('tr');
                var konversi = parseFloat($row.data('konversi1'));

                var originalQtyBeli = $row.find('.qty-value').text();
                var originalQtyStd = $row.find('.qty-value-konversi').text();

                $row.data('original-qty-beli', originalQtyBeli);
                $row.data('original-qty-std', originalQtyStd);

                $row.find('.qty-value').addClass('d-none');
                $row.find('.qty-value-konversi').addClass('d-none');
                $row.find('.qty-input').removeClass('d-none');
                $row.find('.qty-input-konversi').removeClass('d-none');
                $(this).addClass('d-none');
                $row.find('.save-btn').removeClass('d-none');
                $row.find('.cancel-btn').removeClass('d-none');
                $row.find('.delete-btn').addClass('d-none');

                $row.find('.qty-input').on('keyup', function() {
                    var qtyBeli = parseFloat($(this).val()) || 0;
                    var qtyStd = qtyBeli * konversi;
                    $row.find('.qty-input-konversi').val(qtyStd);
                });

                $row.find('.qty-input-konversi').on('keyup', function() {
                    var qtyStd = parseFloat($(this).val()) || 0;
                    var qtyBeli = qtyStd / konversi;
                    $row.find('.qty-input').val(qtyBeli);
                });
            });


            $('#editDataBarangModal').on('click', '.save-btn', function() {
                var $row = $(this).closest('tr');
                var qtyInput = $row.find('.qty-input');
                var qtyInputKonversi = $row.find('.qty-input-konversi');

                var qty_beli = parseFloat(qtyInput.val());
                var qty_std = parseFloat(qtyInputKonversi.val());
                var id = $row.data('id');
                var brg_id = $row.data('brg-id');
                var spek_id = $row.data('spek-id');

                Swal.fire({
                    title: 'Apakah data yang anda inputkan sudah benar?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonText: 'Cek Lagi!',
                    confirmButtonText: 'Sudah',
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ route('penerimaan-supplier.updateHistory', ['no_trm' => $no_trm]) }}",
                            method: 'POST',
                            data: {
                                _token: "{{ csrf_token() }}",
                                no_trms: "{{ $no_trm }}",
                                items: [{
                                    id: id,
                                    brg_id: brg_id,
                                    spek_id: spek_id,
                                    qty_beli: qty_beli,
                                    qty_std: qty_std,
                                }]
                            },
                            success: function(response) {
                                if (response.code === 200) {
                                    $row.find('.qty-value').text(qty_beli).removeClass(
                                        'd-none');
                                    $row.find('.qty-value-konversi').text(qty_std)
                                        .removeClass('d-none');
                                    qtyInput.addClass('d-none');
                                    qtyInputKonversi.addClass('d-none');
                                    $row.find('.save-btn').addClass('d-none');
                                    $row.find('.cancel-btn').addClass('d-none');
                                    $row.find('.edit-btn').removeClass('d-none');
                                    $row.find('.delete-btn').removeClass('d-none');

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
                                        title: response.message,
                                    }).then(() => {
                                        location.reload();
                                    });
                                }
                            },
                        });
                    }
                });
            });

            $('#editDataBarangModal').on('click', '.cancel-btn', function() {
                var $row = $(this).closest('tr');

                var originalQtyBeli = $row.data('original-qty-beli');
                var originalQtyStd = $row.data('original-qty-std');

                $row.find('.qty-value').text(originalQtyBeli).removeClass('d-none');
                $row.find('.qty-value-konversi').text(originalQtyStd).removeClass('d-none');
                $row.find('.qty-input').addClass('d-none');
                $row.find('.qty-input-konversi').addClass('d-none');

                $row.find('.qty-input').val(originalQtyBeli);
                $row.find('.qty-input-konversi').val(originalQtyStd);

                $(this).addClass('d-none');
                $row.find('.save-btn').addClass('d-none');
                $row.find('.edit-btn').removeClass('d-none');
                $row.find('.delete-btn').removeClass('d-none');
            });

            $('#editDataBarangModal').on('click', '.delete-btn', function() {
                var $row = $(this).closest('tr');
                var no_trm = "{{ $no_trm }}";
                var id = $row.data('id');
                var brg_id = $row.data('brg-id');
                var spek_id = $row.data('spek-id');

                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    text: "Data ini akan dihapus dan tidak dapat dikembalikan.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ route('penerimaan-supplier.destroyDetail', ['no_trm' => $no_trm]) }}",
                            method: 'POST',
                            data: {
                                _token: "{{ csrf_token() }}",
                                no_trm: no_trm,
                                id: id,
                                brg_id: brg_id,
                                spek_id: spek_id
                            },
                            success: function(response) {
                                if (response.code === 200) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Sukses',
                                        text: response.message,
                                    }).then(() => {
                                        $('#datatable-detail').DataTable().row(
                                            $row).remove().draw();
                                    });
                                } else {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Error',
                                        text: response.message,
                                    });
                                }
                            },
                            error: function(xhr) {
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
        });

        $('#supplier_id').select2({
            width: 'resolve'
        });

        $('form').on('submit', function(e) {
            e.preventDefault();

            $.ajax({
                url: $(this).attr('action'),
                method: 'POST',
                data: $(this).serialize(),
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
                            title: 'Error',
                            text: response.message,
                        }).then(() => {
                            location.reload();
                        });
                    }
                },
                error: function(xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Terjadi kesalahan, silakan coba lagi.',
                    }).then(() => {
                        location.reload();
                    });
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
            <h4 class="mb-sm-0 font-size-18">Edit Penerimaan Supplier</h4>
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
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h3 class="card-title fw-bolder">Data Transaksi</h3>
                <form id="updateForm" action="{{ route('penerimaan-supplier.updateHistory', ['no_trm' => $no_trm]) }}"
                    method="post" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group mt-3">
                        <label for="no_trm">No. Penerimaan :</label>
                        <input type="text" name="no_trm" id="no_trm" class="form-control" value="{{ $no_trms }}"
                            readonly>
                    </div>
                    <div class="mt-3">
                        <label for="supplier_id">Nama Supplier :</label>
                        <select name="supplier_id" id="supplier_id" class="form-control" style="width: 100%; " required>
                            <option value="">-- Pilih Supplier --</option>
                            @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->supplier_id }}" @if ($supplier->supplier_id == $data_supplier)
                                selected @endif>
                                {{ $supplier->nama }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mt-3">
                        <label for="no_sj">No. SJ Supplier :</label>
                        <input type="text" class="form-control" name="no_sj"
                            placeholder="Masukkan No. Surat Jalan dari Supplier" value="{{ $no_sj }}">
                    </div>
                    <div class="form-group row">
                        <div class="col-md-6 mt-3">
                            <label for="tgl_trm">Tanggal Terima :</label>
                            <input type="date" class="form-control" name="tgl_trm" value="{{ $tgl_trm }}" required>
                        </div>
                        <div class="col-md-6 mt-3">
                            <label for="tgl_jth_tmp">Tanggal Jatuh Tempo :</label>
                            <input type="date" class="form-control" name="tgl_jth_tmp" value="{{ $tgl_jth_tmp }}"
                                required>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end mt-3">
                        <a href="{{ route('penerimaan-supplier.indexHistory') }}"
                            class="btn btn-secondary waves-effect waves-light me-2">
                            <i class="bx bx-caret-left align-middle me-2 font-size-18"></i>Kembali
                        </a>
                        <button type="submit" id="submitButton" class="btn btn-primary waves-effect waves-light">
                            <i class="bx bx bxs-save align-middle me-2 font-size-18"></i>Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="mb-3">
            <button type="button" class="btn btn-dark waves-effect waves-light" id="showEditDataBarang"
                data-toggle="modal" data-target="#editDataBarangModal">
                <i class="bx bx-edit align-middle me-2 font-size-18"></i>Edit Data Barang
            </button>
        </div>
    </div>
</div>

<div class="modal fade" id="editDataBarangModal" tabindex="-1" role="dialog" aria-labelledby="editDataBarangModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title fw-bolder" id="editDataBarangModalLabel">Data Barang</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table align-middle table-nowrap table-bordered" id="datatable-detail">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Nama Barang</th>
                                <th class="text-center">Qty</th>
                                <th class="text-center">Satuan</th>
                                <th class="text-center">Qty Konversi</th>
                                <th class="text-center">Satuan Konversi</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                    <div class="d-flex justify-content-center mt-3 mb-3">
                        <button type="button" class="btn btn-dark waves-effect waves-light" id="add-item-btn"><i
                                class="bx bx-plus-circle align-middle me-2 font-size-18"></i>Tambah
                            Barang</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Selesai</button>
            </div>
        </div>
    </div>
</div>
@endsection
