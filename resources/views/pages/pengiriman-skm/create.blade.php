@extends('layouts.app')

@section('title')
Tambah Pengiriman ke Mesin
@endsection

@push('after-app-style')
<link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
<style>
    .select2-container .select2-selection--single {
        padding: 0.30rem 0.45rem;
        height: 38.2px;
    }

    .form-control {
        border-radius: 8px;
        border: 1px solid #ddd;
    }

    .form-control:focus {
        border-color: red;
        box-shadow: 0 0 5px rgba(153, 0, 0, 0.705);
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
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
            let selectedItems = [];
            let qtyStd1 = 0;
            let qtyStd2 = 0;
            loadOptions();

            $('input[name="tgl"]').on('change', function() {
                const msn_tujuan_tgl = document.getElementById('msn_tujuan');
                msn_tujuan_tgl.innerHTML = '<option value="">-- Memuat Mesin --</option>';
                loadOptions();
            });

            function checkButtonState() {
                const msn_tujuan = $('#msn_tujuan').val();
                $('#showDataBarangButton').prop('disabled', !msn_tujuan);
            }

            $('#msn_tujuan').on('change', function() {
                checkButtonState();
                getMsnTrgtId();
            });

            $('#showDataBarangButton').on('click', function() {
                if ($.fn.DataTable.isDataTable('#datatable-spek')) {
                    $('#datatable-spek').DataTable().clear().destroy();
                }

                const jenis_id = $('#msn_tujuan').find(':selected').data('jenis_id');

                $('#datatable-spek').DataTable({
                    ajax: {
                        url: "{{ route('pengiriman-skm.createKRMMSN') }}",
                        data: {
                            jenis_id: jenis_id
                        }
                    },
                    processing: true,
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
                            data: "satuan1"
                        },
                        {
                            data: null,
                            render: (data, type, row) => `
                            <button type="button" class="btn btn-primary"
                                    onclick="showQtyModal('${row.brg_id}', '${row.nm_brg}', '${row.satuan1}',
                                    '${row.satuan2}', '${row.satuan3}', '${row.konversi1}',
                                    '${row.konversi2}', '${row.spek_id}', '${row.spek}')">
                            Pilih</button>`
                        }
                    ]
                });

                $('#dataSpek').modal('show');
            });

            window.showQtyModal = function(brg_id, nm_brg, satuan1, satuan2, satuan3, konversi1, konversi2, spek_id,
                spek) {
                const modal = document.getElementById('qtyModal');
                const msn_trgt_id = document.getElementById('msn_trgt_id').value;

                document.getElementById('modal-brg-id').value = brg_id;
                document.getElementById('modal-nm-brg').value = nm_brg;
                document.getElementById('modal-qty-beli').value = '';
                document.getElementById('modal-satuan1').innerText = satuan1;
                document.getElementById('modal-qty-kecil').value = '';
                document.getElementById('modal-satuan3').innerText = satuan3;
                document.getElementById('modal-qty-std').value = '';
                document.getElementById('modal-konversi1').value = konversi1;
                document.getElementById('modal-konversi2').value = konversi2;
                document.getElementById('modal-satuan2').innerText = satuan2;
                document.getElementById('modal-ket').value = '';
                document.getElementById('modal-spek-id').value = spek_id;

                $('#dataSpek').modal('hide');
                new bootstrap.Modal(modal).show();

                qtyStd1 = 0;
                qtyStd2 = 0;
                AutoNumeric.set('#modal-qty-beli', 0);
                AutoNumeric.set('#modal-qty-kecil', 0);
                AutoNumeric.set('#modal-qty-std', 0);
            };

            $('#qtyModal .btn-primary').on('click', function() {
                addItem();
                $('#qtyModal').modal('hide');
                $('#dataSpek').modal('show');
            });

            $('#qtyModal .tutup-input-qty-btn').on('click', function() {
                $('#qtyModal').modal('hide');
                $('#dataSpek').modal('show');
            });

            new AutoNumeric('#modal-qty-beli', {
                decimalCharacter: ',',
                digitGroupSeparator: '.'
            });
            new AutoNumeric('#modal-qty-kecil', {
                decimalCharacter: ',',
                digitGroupSeparator: '.'
            });
            new AutoNumeric('#modal-qty-std', {
                decimalCharacter: ',',
                digitGroupSeparator: '.'
            });

            $('#modal-qty-beli').on('keyup', function() {
                const qtyBeli = parseFloat(AutoNumeric.getNumericString(this)) || 0;
                const konversi1 = parseFloat($('#modal-konversi1').val()) || 0;

                qtyStd1 = qtyBeli * konversi1;

                AutoNumeric.set('#modal-qty-std', qtyStd1 + qtyStd2);
            });

            $('#modal-qty-kecil').on('keyup', function() {
                const qtyKecil = parseFloat(AutoNumeric.getNumericString(this)) || 0;
                const konversi1 = parseFloat($('#modal-konversi1').val()) || 0;
                const konversi2 = parseFloat($('#modal-konversi2').val()) || 0;

                qtyStd2 = (qtyKecil / konversi2) * konversi1;

                AutoNumeric.set('#modal-qty-std', qtyStd1 + qtyStd2);
            });

            $('#msn_tujuan').select2({
                width: 'resolve'
            });

            function addItem() {
                const brg_id = document.getElementById('modal-brg-id').value;
                const nm_brg = document.getElementById('modal-nm-brg').value;
                const qty1 = parseFloat(AutoNumeric.getNumericString(document.getElementById('modal-qty-beli'))) ||
                    0;
                const satuan1 = document.getElementById('modal-satuan1').innerText;
                const konversi1 = parseFloat(document.getElementById('modal-konversi1').value) || 0;
                const qty2 = parseFloat(AutoNumeric.getNumericString(document.getElementById('modal-qty-kecil'))) ||
                    0;
                const satuan3 = document.getElementById('modal-satuan3').innerText;
                const konversi2 = parseFloat(document.getElementById('modal-konversi2').value) || 0;
                const qty_std = parseFloat(AutoNumeric.getNumericString(document.getElementById(
                    'modal-qty-std'))) || 0;
                const satuan_std = document.getElementById('modal-satuan2').innerText;
                const ket = document.getElementById('modal-ket').value;
                const spek_id = document.getElementById('modal-spek-id').value;

                if (qty1 <= -1 || qty_std <= -1) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Tidak Bisa',
                        text: 'Qty harus lebih dari 0',
                    });
                    return;
                }

                selectedItems.push({
                    brg_id,
                    nm_brg,
                    qty1,
                    satuan1,
                    qty2,
                    satuan3,
                    qty_std,
                    satuan_std,
                    ket,
                    spek_id,
                });
                updateItems();

                AutoNumeric.set('#modal-qty-beli', 0);
                AutoNumeric.set('#modal-qty-kecil', 0);
                AutoNumeric.set('#modal-qty-std', 0);
                qtyStd1 = 0;
                qtyStd2 = 0;
            }

            window.removeItem = function(index) {
                selectedItems.splice(index, 1);
                updateItems();
            }

            function updateItems() {
                const itemsTable = document.getElementById('selected-items');
                const itemsContainer = document.getElementById('items-container');
                const saveButton = document.getElementById('saveButton');

                itemsTable.innerHTML = selectedItems.map((item, index) => `
                <tr>
                    <td>${index + 1}</td>
                    <td>${item.nm_brg}</td>
                    <td>${item.ket}</td>
                    <td>${item.qty1}</td>
                    <td>${item.satuan1}</td>
                    <td>${item.qty2}</td>
                    <td>${item.satuan3}</td>
                    <td>
                        <button class="btn btn-danger waves-effect waves-light" onclick="removeItem(${index})">
                            <i class="bx bxs-trash align-middle font-size-14"></i>
                        </button>
                    </td>
                </tr>
            `).join('');

                itemsContainer.innerHTML = selectedItems.map((item, index) => `
                <input type="hidden" name="items[${index}][brg_id]" value="${item.brg_id}">
                <input type="hidden" name="items[${index}][qty1]" value="${item.qty1}">
                <input type="hidden" name="items[${index}][satuan1]" value="${item.satuan1}">
                <input type="hidden" name="items[${index}][qty2]" value="${item.qty2}">
                <input type="hidden" name="items[${index}][satuan2]" value="${item.satuan3}">
                <input type="hidden" name="items[${index}][qty_std]" value="${item.qty_std}">
                <input type="hidden" name="items[${index}][satuan_std]" value="${item.satuan_std}">
                <input type="hidden" name="items[${index}][msn_trgt_id]" value="${item.msn_trgt_id}">
                <input type="hidden" name="items[${index}][ket]" value="${item.ket}">
                <input type="hidden" name="items[${index}][spek_id]" value="${item.spek_id}">
            `).join('');

                saveButton.disabled = selectedItems.length === 0;
            }
        });

        async function loadOptions() {
            try {
                const tgl = $('input[name="tgl"]').val();
                const response = await fetch(`{{ route('pengiriman-skm.createKRMMSN') }}?tgl=${tgl}`);
                const optionsData = await response.json();

                const msn_tujuan_tgl = document.getElementById('msn_tujuan');
                msn_tujuan_tgl.innerHTML = '<option value="">-- Memuat Mesin --</option>';

                if (Array.isArray(optionsData.msn_tujuan)) {
                    optionsData.msn_tujuan.forEach(option => {
                        const newOption = document.createElement('option');
                        newOption.value = option.mesin_id;
                        newOption.text = `(Shift ${option.shift}) ${option.nama}`;
                        newOption.setAttribute('data-jenis_id', option.jenis_id);
                        newOption.setAttribute('data-msn_trgt_id', option.msn_trgt_id);
                        msn_tujuan_tgl.add(newOption);
                    });
                }
            } catch (error) {
                console.error('Error fetching data:', error);
            }
        }

        function getMsnTrgtId() {
            const selectedOption = document.getElementById('msn_tujuan');
            const msnTrgtId = selectedOption.options[selectedOption.selectedIndex].dataset.msn_trgt_id;
            document.getElementById('msn_trgt_id').value = msnTrgtId;
            console.log(msnTrgtId);
        }

        document.addEventListener('DOMContentLoaded', loadOptions);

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
            <h4 class="mb-sm-0 font-size-18">Pengiriman ke Mesin</h4>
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
                <h5 class="card-title">Data Transaksi</h5>
                <form action="{{ route('pengiriman-skm.storeKRMMSN') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group mt-3">
                        <label for="mutasi_id">No. Pengiriman :</label>
                        <input type="text" name="mutasi_id" id="mutasi_id" class="form-control" value="{{ $mutasi_id }}"
                            readonly>
                    </div>
                    <div class="form-group mt-3">
                        <label for="tgl">Tanggal</label>
                        <input type="date" class="form-control" name="tgl" id="tgl"
                            value="{{ old('tgl', \Carbon\Carbon::now()->format('Y-m-d')) }}" required>
                    </div>
                    <div class="form-group mt-3">
                        <label for="">Gudang asal :</label>
                        <input type="hidden" name="gdg_asal" value="{{ $gdg_asal->gudang_id }}" required>
                        <input type="text" class="form-control" value="{{ $gdg_asal->nama }}" readonly>
                    </div>
                    <div class="form-group mt-3">
                        <label for="msn_tujuan">Mesin Tujuan :</label>
                        <select name="msn_tujuan" id="msn_tujuan" style="width: 100%"
                            class="form-control @error('msn_tujuan') is-invalid @enderror" required>
                            <option value="">-- Pilih Mesin Tujuan --</option>
                            @foreach ($msn_tujuan as $mesin)
                            <option value="{{ $mesin->mesin_id }}" @if (old('msn_tujuan')==$mesin->mesin_id) selected
                                @endif>
                                {{ $mesin->nama }}
                            </option>
                            @endforeach
                        </select>
                        @error('msn_tujuan')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <input type="hidden" name="msn_trgt_id" id="msn_trgt_id" value="">
                    <div id="items-container"></div> <!-- Container for items input fields -->
                    <div class="d-flex justify-content-end mt-3">
                        <button type="submit" class="btn btn-primary waves-effect waves-light" id="saveButton" disabled>
                            <i class="bx bx bxs-save align-middle me-2 font-size-18"></i>Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <button type="button" class="btn btn-dark waves-effect waves-light" id="showDataBarangButton">
            <i class="bx bx-plus-circle align-middle me-2 font-size-18"></i>Tambah Data Barang
        </button>
    </div>
</div>

<!-- Modal for Input Quantity -->
<div class="modal modal-lg fade" id="dataSpek" tabindex="-1" role="dialog" aria-labelledby="dataSpekLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="dataSpekLabel">Data Barang</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <div class="table-responsive">
                            <table class="table align-middle table-nowrap table-bordered" id="datatable-spek">
                                <thead class="table-light">
                                    <tr>
                                        <th>No</th>
                                        <th>Barang</th>
                                        <th>Spesifikasi</th>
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

<div class="modal fade" id="qtyModal" tabindex="-1" role="dialog" aria-labelledby="qtyModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="qtyModalLabel">Input Qty</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="modal-brg-id">
                <div class="mb-3">
                    <label for="modal-nm-brg" class="form-label">Nama Barang</label>
                    <input type="text" class="form-control" id="modal-nm-brg" readonly>
                </div>
                <input type="hidden" id="modal-spek-id">
                <div class="form-group row">
                    <div class="col-md-6 mb-3">
                        <label for="modal-qty" class="form-label">Qty</label>
                        <div class="d-flex align-items-center">
                            <input type="text" inputmode="numeric" class="form-control me-2" id="modal-qty-beli" min="1"
                                required>
                            <label for="modal-satuan1" class="form-label fw-bolder" id="modal-satuan1"></label>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="modal-qty" class="form-label">Qty Kecil</label>
                        <div class="d-flex align-items-center">
                            <input type="text" inputmode="numeric" class="form-control me-2" id="modal-qty-kecil"
                                min="1" required>
                            <label for="modal-satuan3" class="form-label fw-bolder" id="modal-satuan3"></label>
                        </div>
                    </div>
                </div>
                <input type="hidden" id="modal-konversi1">
                <input type="hidden" id="modal-konversi2">
                <input type="hidden" id="modal-qty_std1">
                <input type="hidden" id="modal-qty_std2">
                <div class="mb-3">
                    <label for="modal-qty-std" class="form-label">Qty Konversi</label>
                    <div class="d-flex align-items-center">
                        <input type="text" inputmode="numeric" class="form-control me-2" id="modal-qty-std" min="1"
                            required readonly>
                        <label for="modal-satuan2" class="form-label fw-bolder" id="modal-satuan2"></label>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="modal-ket" class="form-label">Keterangan</label>
                    <textarea class="form-control" id="modal-ket"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary tutup-input-qty-btn"
                    data-bs-dismiss="modal">Sebelumnya</button>
                <button type="button" class="btn btn-primary" onclick="addItem()">Tambah</button>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-12 mt-2">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title fw-bolder mb-4">List Kirim Barang</h4>
                <div class="table-responsive">
                    <table class="table align-middle table-nowrap table-bordered" id="selected-items-table">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Nama</th>
                                <th>Ket</th>
                                <th>Qty</th>
                                <th>Satuan</th>
                                <th>Qty Kecil</th>
                                <th>Satuan</th>
                                <th>Action</th>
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
