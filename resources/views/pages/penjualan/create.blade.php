@extends('layouts.app')

@section('title')
    Tambah Surat Jalan
@endsection

@push('after-app-style')
    <link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container .select2-selection--single {
            padding: 0.30rem 0.45rem;
            height: 38.2px;
        }
    </style>
@endpush

@push('after-app-script')
    <script src="{{ asset('assets/libs/datatables.net/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            $('#no_po').change(function() {
                var no_po = $(this).val();
                if (no_po) {
                    $.ajax({
                        url: '{{ route('penjualan.create') }}',
                        method: 'GET',
                        data: {
                            no_po: no_po
                        },
                        success: function(data) {
                            $('#datatable-spek tbody').empty();
                            $.each(data.data, function(index, spek) {
                                $('#datatable-spek tbody').append(
                                    `<tr>
                                        <td>${index + 1}</td>
                                        <td>${spek.spek}</td>
                                        <td>${Math.floor(spek.qty_po)}</td>
                                        <td>${Math.floor(spek.selisih_krm)}</td>
                                        <td>${spek.satuan1}</td>
                                        <td>
                                            <button class="btn btn-primary select-spek"
                                                    onclick="selectSpek('${spek.spek}','${spek.satuan1}', ${spek.konversi1}, '${spek.satuan2}', '${spek.spek_id}', ${Math.floor(spek.selisih_krm)})">Pilih</button>
                                        </td>
                                    </tr>`
                                );
                            });
                            $('#spekModal').modal('show');
                        }
                    });
                }
            });

            window.selectSpek = function(spek, satuan1, konversi, satuan2, spekId, selisih_krm) {
                $('#spek').val(spek);
                $('#selisih_krm').val(Math.floor(selisih_krm));
                $('#konversi1').val(konversi);
                $('#satuan').text(satuan1);
                $('#selisih_krm').data('satuan1', satuan1);
                $('#selisih_krm').data('konversi', konversi);
                $('#selisih_krm').data('satuan2', satuan2);
                $('#selisih_krm').data('max-qty', selisih_krm);
                $('#keterangan').val(
                    `${Math.floor(selisih_krm)} ${satuan1} @${selisih_krm * konversi} ${satuan2}`);
                $('#spek').data('spek-id', spekId);
                $('#qtyModal').modal('show');
            };

            $('#selisih_krm').on('input', function() {
                var qty = Math.floor($(this).val());
                var satuan1 = $('#selisih_krm').data('satuan1');
                var konversi = parseFloat($('#selisih_krm').data('konversi')) || 0;
                var satuan2 = $('#selisih_krm').data('satuan2');

                var qtySatuan2 = qty * konversi;

                if (!isNaN(qtySatuan2)) {
                    $('#keterangan').val(`${qty} ${satuan1} @${qtySatuan2} ${satuan2}`);
                } else {
                    $('#keterangan').val(`${qty} ${satuan1} @0 ${satuan2}`);
                }
            });

            let itemCount = 0;

            $('#addItem').click(function() {
                itemCount++;
                var spek = $('#spek').val();
                var selisih_krm = parseFloat($('#selisih_krm').val());
                var no_batch = $('#no_batch').val();
                var keterangan = $('#keterangan').val();
                var spekId = $('#spek').data('spek-id');
                var satuan1 = $('#selisih_krm').data('satuan1');
                var konversi = parseFloat($('#selisih_krm').data('konversi')) || 0;
                var maxQty = parseFloat($('#selisih_krm').data('max-qty'));

                console.log(`selisih_krm: ${selisih_krm}, maxQty: ${maxQty}`); // Ambil maxQty dari data

                if (selisih_krm > maxQty) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Warning',
                        text: `Qty tidak boleh melebihi : ${maxQty} ${satuan1}`,
                    });
                    $('#selisih_krm').val(maxQty);
                    return;
                }

                var qtySatuan2 = selisih_krm * konversi;

                $('#selected-items tbody').append(
                    `<tr data-spek-id="${spekId}">
            <td>${itemCount}</td>
            <td>${spek}</td>
            <td>${no_batch}</td>
            <td>${keterangan}</td>
            <td><button class="btn btn-danger remove-item"><i class="bx bxs-trash align-middle font-size-14"></i></button></td>
        </tr>`
                );

                $('#selected-items tbody tr:last-child').data('qty-pack', qtySatuan2);

                $('#selisih_krm').val('');
                $('#no_batch').val('');
                $('#keterangan').val('');
                $('#qtyModal').modal('hide');
            });

            $(document).on('click', '.remove-item', function() {
                $(this).closest('tr').remove();
                itemCount--;
                $('#selected-items tbody tr').each(function(index) {
                    $(this).find('td:first').text(index + 1);
                });
            });

            $('form').submit(function(e) {
                e.preventDefault();

                let items = [];
                $('#selected-items tbody tr').each(function() {
                    const row = $(this);
                    const spek_id = row.data('spek-id');
                    const no_batch = row.find('td').eq(2).text();
                    const selisih_krm = parseFloat(row.find('td').eq(3).text().split(' ')[0]);
                    const qty_total = row.data('qty-pack');

                    items.push({
                        spek_id: spek_id,
                        no_batch: no_batch,
                        selisih_krm: selisih_krm,
                        qty_total: qty_total,
                        ket: row.find('td').eq(3).text()
                    });
                });

                if (items.length === 0) {
                    alert('Silakan tambahkan setidaknya satu item.');
                    return;
                }

                $('<input>').attr({
                    type: 'hidden',
                    name: 'items',
                    value: JSON.stringify(items),
                }).appendTo('form');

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

            $('#no_po, #no_pol').select2({
                width: 'resolve'
            });

        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <h4 class="mb-sm-0 font-size-18">Tambah Surat Jalan</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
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
                    <h5 class="card-title">Data Transaksi</h5>
                    <form action="{{ route('penjualan.store') }}" method="post" enctype="multipart/form-data">
                        @csrf
                        <div class="form-group mt-3">
                            <label for="no_sj">No. Surat Jalan :</label>
                            <input type="text" name="no_sj" id="no_sj" class="form-control"
                                value="{{ $no_sj }}" readonly>
                        </div>
                        <div class="form-group mt-3">
                            <label for="tgl">Tanggal :</label>
                            <input type="date" class="form-control" name="tgl"
                                value="{{ old('tgl', \Carbon\Carbon::now()->format('Y-m-d')) }}" required>
                        </div>
                        <div class="form-group mt-3">
                            <label for="no_po">No. PO :</label>
                            <select name="no_po" id="no_po" style="width: 100%"
                                class="form-control @error('no_po') is-invalid @enderror" required>
                                <option value="">-- Pilih No. PO --</option>
                                @foreach ($hms_poo as $hms_po)
                                    <option value="{{ $hms_po->no_po }}">{{ $hms_po->no_po }}</option>
                                @endforeach
                            </select>
                            @error('no_po')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-group mt-3">
                            <label for="no_segel">No. Segel:</label>
                            <input type="text" class="form-control @error('no_segel') is-invalid @enderror"
                                name="no_segel" value="{{ old('no_segel') }}" placeholder="Masukkan Nomor Segel" required>
                            @error('no_segel')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-group mt-3">
                            <label for="no_pol">Armada :</label>
                            <select name="no_pol" id="no_pol" style="width: 100%"
                                class="form-control @error('no_pol') is-invalid @enderror" required>
                                <option value="">-- Pilih Armada --</option>
                                @foreach ($armadas as $armada)
                                    <option value="{{ $armada->no_pol }}">{{ $armada->no_pol }}</option>
                                @endforeach
                            </select>
                            @error('no_pol')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-group mt-3">
                            <label for="driver">Pengantar :</label>
                            <input type="text" class="form-control @error('driver') is-invalid @enderror" name="driver"
                                value="{{ old('driver') }}" placeholder="Masukkan Driver / Helper" required>
                            @error('driver')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <input type="hidden" name="cust_id" id="cust_id" value="{{ old('cust_id', $cust_id ?? '') }}">
                        <div class="d-flex justify-content-end mt-3">
                            <button type="submit" class="btn btn-primary waves-effect waves-light" id="saveButton">
                                <i class="bx bx bxs-save align-middle me-2 font-size-18"></i>Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="spekModal" tabindex="-1" role="dialog" aria-labelledby="dataModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title fw-bolder">Pilih Barang</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-sm-12">
                            <div class="table-responsive">
                                <table id="datatable-spek" class="table align-middle table-nowrap">
                                    <thead class="table-light">
                                        <tr>
                                            <th>No</th>
                                            <th>Spek</th>
                                            <th>Qty PO</th>
                                            <th>Qty Sisa PO</th>
                                            <th>Satuan</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Selesai</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal untuk input qty -->
    <div class="modal fade" id="qtyModal" tabindex="-1" role="dialog">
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
                    <div class="mb-3">
                        <label for="selisih_krm" class="form-label">Qty PO :</label>
                        <div class="d-flex align-items-center">
                            <input type="text" inputmode="numeric" id="selisih_krm" class="form-control me-2"
                                required>
                            <label for="satuan" class="form-label fw-bolder" id="satuan"></label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="no_batch" class="form-label">No. Batch :</label>
                        <input type="text" id="no_batch" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="keterangan" class="form-label">Keterangan :</label>
                        <input type="text" id="keterangan" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-primary" id="addItem">Tambah</button>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12 mt-2">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title fw-bolder mb-4">Detail Pengiriman</h4>
                    <div class="table-responsive">
                        <table class="table table-striped" id="selected-items">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Spek</th>
                                    <th>No. Batch</th>
                                    <th>Ket</th>
                                    <th>Action</th>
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
@endsection
