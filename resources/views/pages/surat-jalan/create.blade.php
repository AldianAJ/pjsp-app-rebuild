@extends('layouts.app')

@section('title')
    Tambah Surat Jalan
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

        #datatable-barang tbody tr {
            cursor: pointer;
        }

        #datatable-barang tbody tr:hover {
            background-color: #FFE4A5;
        }
    </style>
@endpush

@push('after-app-script')
    <script src="{{ asset('assets/libs/datatables.net/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(() => {
            let index = 0;
            let selectedItemsTable;

            const showAlert = (icon, title, text) => Swal.fire({
                icon,
                title,
                text
            });

            const createRow = (data, index) => `
            <tr data-spek-id="${data.spek_id}" data-selisih="${data.selisih}"
                ${data.selisih === 0
                    ? 'class="disabled" style="cursor: not-allowed; color: #b0b0b0;"'
                    : `onclick="selectSpek('${data.spek}', '${data.satuan1}', ${data.konversi1}, '${data.satuan2}', '${data.spek_id}', ${data.selisih})"`}>
                <td class="text-center">${index + 1}</td>
                <td>${data.nm_brg}</td>
                <td>${data.spek}</td>
                <td class="text-end">${data.qty_po}</td>
                <td class="text-end">${data.selisih}</td>
                <td>${data.satuan1}</td>
            </tr>
        `;

            const updateKeterangan = (selisih, satuan1, konversi1, satuan2) => {
                $('#keterangan').val(`${selisih} ${satuan1} @${konversi1} ${satuan2}`);
            };

            const resetQtyModal = () => {
                $('#selisih, #no_batch, #keterangan').val('');
            };

            const handleSelectSpek = (spek, satuan1, konversi1, satuan2, spekId, selisih) => {
                $('#spek').val(spek).data('spek-id', spekId);
                $('#selisih').val(selisih).data({
                    satuan1,
                    konversi1,
                    satuan2,
                    'max-qty': selisih
                });
                $('#satuan').text(satuan1);
                updateKeterangan(selisih, satuan1, konversi1, satuan2);
                $('#spekModal').modal('hide');
                $('#qtyModal').modal('show');
            };
            window.selectSpek = handleSelectSpek;

            $('#no_po').change(() => {
                const no_po = $('#no_po').val();
                if (!no_po) return;

                $.ajax({
                    url: '{{ route('penjualan.createSJ') }}',
                    method: 'GET',
                    data: {
                        no_po
                    },
                    success: data => {
                        const table = $('#datatable-barang').DataTable();
                        table.clear().destroy();
                        $('#datatable-barang tbody').empty();

                        data.data.forEach((item, i) => {
                            $('#datatable-barang tbody').append(createRow(item, i));
                        });

                        $('#datatable-barang').DataTable({
                            pageLength: 10,
                            ordering: false,
                            destroy: true
                        });

                        $('#spekModal').modal('show');
                    }
                });
            });

            $('#selisih').on('input', function() {
                updateKeterangan($(this).val(), $(this).data('satuan1'), $(this).data('konversi1'), $(this)
                    .data('satuan2'));
            });

            $('#qtyModal .tutup-input-qty-btn').click(() => {
                $('#qtyModal').modal('hide');
                $('#spekModal').modal('show');
            });

            const isInvalidQtyOrBatch = (selisih, no_batch) => {
                return isNaN(selisih) || selisih <= 0 || !no_batch || isNaN(no_batch) || no_batch === "0";
            };

            const getTotalQtyForSpek = spekId => {
                let total = 0;
                if (!selectedItemsTable) return total;

                selectedItemsTable.rows().every(function() {
                    const row = $(this.node());
                    if (row.data('spek-id') === spekId) {
                        total += parseInt(row.find('td').eq(3).text().split(' ')[0]);
                    }
                });

                return total;
            };

            const createItemRow = ({
                spekId,
                spek,
                no_batch,
                keterangan,
                selisih,
                qtyPack
            }) => `
            <tr data-spek-id="${spekId}" data-selisih="${selisih}" data-qty-pack="${qtyPack}">
                <td class="text-center">${++index}</td>
                <td>${spek}</td>
                <td>${no_batch}</td>
                <td translate="no">${keterangan}</td>
                <td class="text-center">
                    <button class="btn btn-danger btn-custom" onclick="removeItem(this)">
                        <i class="bx bxs-trash align-middle font-size-14"></i>
                    </button>
                </td>
            </tr>
        `;

            $('#qtyModal .addItem').click(() => {
                const spek = $('#spek').val();
                const selisih = parseInt($('#selisih').val());
                const no_batch = $('#no_batch').val();
                const keterangan = $('#keterangan').val();
                const spekId = $('#spek').data('spek-id');
                const satuan1 = $('#selisih').data('satuan1');
                const konversi1 = parseInt($('#selisih').data('konversi1')) || 0;
                const maxQty = parseInt($('#selisih').data('max-qty'));

                if (isInvalidQtyOrBatch(selisih, no_batch)) {
                    return showAlert('warning', 'Pemberitahuan',
                        'Qty atau No. Batch tidak boleh kosong atau 0!');
                }

                if (selisih > maxQty) {
                    $('#selisih').val(maxQty);
                    updateKeterangan(maxQty, satuan1, konversi1, satuan1);
                    return showAlert('warning', 'Pemberitahuan',
                        `Qty tidak boleh melebihi: ${maxQty} ${satuan1}`);
                }

                const totalQty = getTotalQtyForSpek(spekId);
                if (totalQty + selisih > maxQty) {
                    return showAlert('warning', 'Pemberitahuan', 'Qty yang diinput melebihi sisa PO');
                }

                const qtyPack = selisih * konversi1;
                const newRow = $(createItemRow({
                    spekId,
                    spek,
                    no_batch,
                    keterangan,
                    selisih,
                    qtyPack
                }));

                if (!selectedItemsTable) {
                    selectedItemsTable = $('#selected-items').DataTable({
                        pageLength: 5,
                        lengthMenu: [5, 10, 25, 50],
                        ordering: false
                    });
                }

                selectedItemsTable.row.add(newRow).draw();
                resetQtyModal();
                $('#qtyModal').modal('hide');
                $('#spekModal').modal('show');
                $('#list-pengiriman').show();
            });

            window.removeItem = button => {
                const row = $(button).closest('tr');
                if (selectedItemsTable) {
                    selectedItemsTable.row(row).remove().draw();
                } else {
                    row.remove();
                }
                if ($('#selected-items tbody tr').length === 0) $('#list-pengiriman').hide();
            };

            $('#saveButton').click(e => {
                e.preventDefault();

                const date = $('#tgl').val();
                const noPO = $('#no_po').val();
                const noSegel = $('#no_segel').val();
                const noPol = $('#no_pol').val();
                const driver = $('#driver').val();

                const requiredFields = [{
                        value: date,
                        message: 'Data tanggal, diisi terlebih dahulu!'
                    },
                    {
                        value: noPO,
                        message: 'Data no. po, diisi terlebih dahulu!'
                    },
                    {
                        value: noSegel,
                        message: 'Data no. segel kosong, diisi terlebih dahulu!'
                    },
                    {
                        value: noPol,
                        message: 'Data armada kosong, diisi terlebih dahulu!'
                    },
                    {
                        value: driver,
                        message: 'Data driver / helper kosong, diisi terlebih dahulu!'
                    }
                ];

                for (const field of requiredFields) {
                    if (!field.value) return showAlert('warning', 'Pemberitahuan', field.message);
                }

                Swal.fire({
                    title: 'Apakah data yang anda inputkan pada list sudah benar?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sudah',
                    cancelButtonText: 'Cek Lagi',
                }).then(result => {
                    if (!result.isConfirmed) return;

                    const items = [];
                    if (selectedItemsTable) {
                        selectedItemsTable.rows().every(function() {
                            const row = $(this.node());
                            items.push({
                                spek_id: row.data('spek-id'),
                                no_batch: row.find('td').eq(2).text(),
                                selisih: parseInt(row.find('td').eq(3).text().split(
                                    ' ')[0]),
                                qty_total: row.data('qty-pack'),
                                ket: row.find('td').eq(3).text()
                            });
                        });
                    }

                    if (!items.length) return showAlert('warning', 'Pemberitahuan',
                        'Silakan tambahkan setidaknya satu item.');

                    $.ajax({
                        url: "{{ route('penjualan.storeSJ') }}",
                        method: 'POST',
                        data: {
                            tgl: date,
                            no_po: noPO,
                            no_segel: noSegel,
                            no_pol: noPol,
                            driver,
                            items: JSON.stringify(items),
                            _token: '{{ csrf_token() }}'
                        },
                        success: response => {
                            showAlert(response.code === 200 ? 'success' : 'error',
                                response.code === 200 ? 'Sukses' : 'Error',
                                response.message).then(() => location.reload());
                        },
                        error: () => showAlert('error', 'Error',
                            'Terjadi kesalahan, silakan coba lagi.').then(() => location
                            .reload())
                    });
                });
            });

            $('#no_po, #no_pol').select2({
                width: 'resolve'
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
                        <li class="breadcrumb-item active">Surat Jalan</li>
                        <li class="breadcrumb-item active"> @yield('title')</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-6">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Data Transaksi</h5>
                    <form action="{{ route('penjualan.storeSJ') }}" method="post" enctype="multipart/form-data">
                        @csrf
                        <div class="form-group row">
                            <div class="col-md-6 mt-3">
                                <label for="tgl">Tanggal</label>
                                <input type="date" class="form-control" name="tgl" id="tgl"
                                    value="{{ old('tgl', \Carbon\Carbon::now()->format('Y-m-d')) }}" required>
                            </div>
                            <div class="col-md-6 mt-3">
                                <label for="no_po" class="required-label" data-bs-toggle="tooltip"
                                    data-bs-placement="top" title="Wajib diisi">No. PO</label>
                                <select name="no_po" id="no_po" style="width: 100%" class="form-control" required>
                                    <option value="">-- Pilih No. PO --</option>
                                    @foreach ($poo as $po)
                                        <option value="{{ $po->no_po }}">{{ $po->no_po }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-group row">
                            <div class="col-md-6 mt-3">
                                <label for="no_segel" class="required-label" data-bs-toggle="tooltip"
                                    data-bs-placement="top" title="Wajib diisi">No. Segel</label>
                                <input type="text" class="form-control" id="no_segel" name="no_segel"
                                    value="{{ old('no_segel') }}" placeholder="Masukkan Nomor Segel" required>
                            </div>
                            <div class="col-md-6 mt-3">
                                <label for="no_pol" class="required-label" data-bs-toggle="tooltip"
                                    data-bs-placement="top" title="Wajib diisi">Armada</label>
                                <select name="no_pol" id="no_pol" style="width: 100%" class="form-control" required>
                                    <option value="">-- Pilih Armada --</option>
                                    @foreach ($armadas as $armada)
                                        <option value="{{ $armada->no_pol }}">{{ $armada->no_pol }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-group row">
                            <div class="col-md-12 mt-3" data-bs-toggle="tooltip" data-bs-placement="top"
                                title="Wajib diisi">
                                <label for="driver" class="required-label">Pengantar</label>
                                <input type="text" class="form-control" id="driver" name="driver"
                                    value="{{ old('driver') }}" placeholder="Driver / Helper" required>
                            </div>
                        </div>
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary waves-effect waves-light btn-custom"
                                id="saveButton">
                                <i class="mdi mdi-content-save align-middle me-2 font-size-14"></i>Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-6" id="list-pengiriman" style="display: none;">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title fw-bolder mb-4">List Pengiriman</h4>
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
                </div>
            </div>
        </div>
    </div>

    <div class="modal modal-lg fade" id="spekModal" tabindex="-1" role="dialog" aria-labelledby="dataModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title fw-bolder">Pilih Barang</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12">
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
                        <label for="spek" class="form-label">Nama Barang :</label>
                        <input type="text" id="spek" class="form-control" readonly>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="selisih" class="form-label">Qty PO :</label>
                            <div class="d-flex align-items-center">
                                <input type="text" inputmode="numeric" id="selisih"
                                    class="form-control text-end me-2" required>
                                <label for="satuan" class="form-label fw-bolder" id="satuan"></label>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="no_batch" class="form-label">No. Batch :</label>
                            <input type="text" id="no_batch" class="form-control" value="0" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="keterangan" class="form-label">Keterangan :</label>
                        <input type="text" translate="no" id="keterangan" class="form-control" readonly>
                    </div>
                    <button type="button" class="btn btn-primary btn-custom addItem me-2" id="addItem">Tambah</button>
                    <button type="button" class="btn btn-secondary tutup-input-qty-btn btn-custom"
                        data-bs-dismiss="modal">Sebelumnya</button>
                </div>
            </div>
        </div>
    </div>
@endsection
