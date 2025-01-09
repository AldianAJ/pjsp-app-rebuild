@extends('layouts.app')

@section('title')
Edit Pengiriman Batangan
@endsection

@push('after-app-style')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container .select2-selection--single {
        padding: 0.30rem 0.45rem;
        height: 38.2px;
    }

    .text-right {
        text-align: right;
    }

    .text-center {
        text-align: center;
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
<script src="{{ asset('assets/libs/sweetalert2/sweetalert2.min.js') }}"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/autonumeric/4.10.5/autoNumeric.min.js"></script>

<script>
    $(document).ready(function() {
            var mutasi_id = "{{ $mutasi_id }}";
            var dataTableInitialized = false;

            function initializeDataTable() {
                $('#datatable-detail').DataTable({
                    ajax: {
                        url: "{{ url('pengiriman-skm/history/edit') }}/" + mutasi_id,
                    },
                    ordering: false,
                    lengthMenu: [5],
                    columns: [{
                            data: null,
                            render: (data, type, row, meta) => meta.row + 1
                        },
                        {
                            data: "nm_brg",
                        },
                        {
                            data: "qty1",
                            render: function(data, type, row) {
                                var formattedData = new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);

                                return `
                                <span class="qty-value" style="width: 5.5rem;">${formattedData}</span>
                                <input type="text" inputmode="numeric" class="form-control text-right qty-input d-none" style="width: 5.5rem;" value="${data}">
                            `;
                            },
                            className: 'text-right',
                        },
                        {
                            data: "satuan1",
                            className: 'text-center',
                        },
                        {
                            data: "qty2",
                            render: function(data, type, row) {
                                var formattedData = new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);

                                return `
                                <span class="qty-kcl-value" style="width: 5.5rem;">${formattedData}</span>
                                <input type="text" inputmode="numeric" class="form-control text-right qty-kcl-input d-none" style="width: 5.5rem;" value="${data}">
                            `;
                            },
                            className: 'text-right',
                        },
                        {
                            data: "satuan2",
                            className: 'text-center'
                        },
                        {
                            data: "qty_std",
                            render: function(data, type, row) {
                                var formattedData = new Intl.NumberFormat('id-ID', {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 2
                                }).format(data);

                                return `
                                <span class="qty-konversi-value" style="width: 5.5rem;">${formattedData}</span>
                                <input type="text" inputmode="numeric" class="form-control text-right qty-konversi-input d-none" style="width: 5.5rem;" value="${data}">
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
                                <button class="btn btn-danger waves-effect waves-light cancel-btn d-none"><i class="bx bx-x-circle align-middle font-size-14"></i> Batal</button>
                                <button class="btn btn-primary waves-effect waves-light save-btn d-none"><i class="bx bx-save align-middle font-size-14"></i> Simpan</button>
                            `;
                            },
                            className: 'text-center'
                        }
                    ],
                    rowCallback: function(row, data) {
                        $(row).attr('data-id', data.id);
                        $(row).attr('data-spek-id', data.spek_id);
                        $(row).data('konversi1', data.konversi1);
                        $(row).data('konversi2', data.konversi2);
                    }
                });
            }

            $('#showDataBarangButton').on('click', function() {
                $('#editDataBarangModal').modal('show');

                if (!dataTableInitialized) {
                    initializeDataTable();
                    dataTableInitialized = true;
                }
            });

            $('#editDataBarangModal').on('click', '.edit-btn', function() {
                var $row = $(this).closest('tr');
                var konversi1 = parseFloat($row.data('konversi1'));
                var konversi2 = parseFloat($row.data('konversi2'));

                $row.find('.qty-value').addClass('d-none');
                $row.find('.qty-kcl-value').addClass('d-none');
                $row.find('.qty-konversi-value').addClass('d-none');
                $row.find('.qty-input').removeClass('d-none');
                $row.find('.qty-kcl-input').removeClass('d-none');
                $row.find('.qty-konversi-input').removeClass('d-none');
                $(this).addClass('d-none');
                $row.find('.save-btn').removeClass('d-none');
                $row.find('.cancel-btn').removeClass('d-none');

                var qtyTotal1 = 0;
                var qtyTotal2 = 0;

                $row.find('.qty-input').on('keyup', function() {
                    var qtyInput = parseFloat($(this).val()) || 0;
                    qtyTotal1 = qtyInput * konversi1;

                    var totalAkhir = qtyTotal1 + qtyTotal2;
                    $row.find('.qty-konversi-input').val(
                    totalAkhir);
                });

                $row.find('.qty-kcl-input').on('keyup', function() {
                    var qtyKclInput = parseFloat($(this).val()) || 0;
                    qtyTotal2 = (qtyKclInput / konversi2) * konversi1;

                    var totalAkhir = qtyTotal1 + qtyTotal2;
                    $row.find('.qty-konversi-input').val(
                    totalAkhir);
                });
            });

            $('#editDataBarangModal').on('click', '.save-btn', function() {
                var $row = $(this).closest('tr');
                var qtyInput = $row.find('.qty-input');
                var qtyKclInput = $row.find('.qty-kcl-input');
                var qtyKonversiInput = $row.find('.qty-konversi-input');

                var qty = parseFloat(qtyInput.val());
                var qty_kcl = parseFloat(qtyKclInput.val());
                var qty_std = parseFloat(qtyKonversiInput.val());
                var id = $row.data('id');
                var spek_id = $row.data('spek-id');

                $.ajax({
                    url: "{{ route('pengiriman-skm.updateKRMMSN', ['mutasi_id' => $mutasi_id]) }}",
                    method: 'POST',
                    data: {
                        _token: "{{ csrf_token() }}",
                        mutasi_id: "{{ $mutasi_id }}",
                        items: [{
                            spek_id: spek_id,
                            qty: qty,
                            qty_kcl: qty_kcl,
                            qty2: qty2,
                            qty_std: qty_std,
                        }]
                    },
                    success: function(response) {
                        $row.find('.qty-value').text(qty).removeClass('d-none');
                        $row.find('.qty-kcl-value').text(qty_kcl).removeClass('d-none');
                        $row.find('.qty-konversi-value').text(qty_std).removeClass('d-none');
                        qtyInput.addClass('d-none');
                        qtyKclInput.addClass('d-none');
                        qtyKonversiInput.addClass('d-none');
                        $row.find('.save-btn').addClass('d-none');
                        $row.find('.edit-btn').removeClass('d-none');
                        $row.find('.cancel-btn').addClass('d-none');

                        Swal.fire({
                            icon: 'success',
                            title: response.message,
                        });
                    },
                });
            });

            $('#editDataBarangModal').on('click', '.cancel-btn', function() {
                var $row = $(this).closest('tr');

                $row.find('.qty-input').val($row.find('.qty-value').text());;
                $row.find('.qty-kcl-input').val($row.find('.qty-kcl-value').text());
                $row.find('.qty-konversi-input').val($row.find('.qty-konversi-value').text());

                $row.find('.qty-value').removeClass('d-none');
                $row.find('.qty-kcl-value').removeClass('d-none');
                $row.find('.qty-konversi-value').removeClass('d-none');
                $row.find('.qty-input').addClass('d-none');
                $row.find('.qty-kcl-input').addClass('d-none');
                $row.find('.qty-konversi-input').addClass('d-none');
                $row.find('.save-btn').addClass('d-none');
                $row.find('.edit-btn').removeClass('d-none');
                $row.find('.cancel-btn').addClass('d-none');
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

        document.getElementById('updateForm').addEventListener('submit', function(e) {
            e.preventDefault();

            var form = this;
            var formData = new FormData(form);

            fetch(form.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: data.message,
                            timer: 2000,
                            showConfirmButton: false,
                            toast: true,
                            position: 'top-right'
                        }).then(() => {
                            window.location.href = "{{ route('pengiriman-skm.indexKRMMSN') }}";
                        });
                    }
                });
        });
        // Fungsi untuk memuat opsi dari server
        async function loadOptions() {
            try {
                // Mengambil data dari server menggunakan fetch API
                const tgl = document.getElementById('tgl').value;
                const response = await fetch('{{ route('pengiriman-skm.createKRMMSN') }}?tgl=' + tgl);
                const optionsData = await response.json();

                // Mendapatkan elemen select
                const select = document.getElementById('gdg_asal');

                // Mengosongkan opsi sebelumnya (jika ada)
                select.innerHTML = '<option value="">-- Pilih Mesin Tujuan --</option>';

                // Looping data dari server dan menambahkan opsi ke select
                optionsData.forEach(option => {
                    const newOption = document.createElement('option');
                    // document.getElementById('msn_trgt_id').value = option.msn_trgt_id;
                    newOption.value = option.mesin_id; // Nilai untuk setiap option (misalnya, ID)
                    newOption.text = '(Shift ' + option.shift + ') ' + option
                        .nama; // Teks yang akan ditampilkan
                    newOption.setAttribute('data-msn_trgt_id', option.msn_trgt_id);

                    // Jika opsi ini adalah yang terpilih, tambahkan atribut 'selected'
                    if (option.mesin_id == '{{ $gdg_asal }}') {
                        newOption.selected = true;
                        document.getElementById('msn_trgt_id').value = option.msn_trgt_id;
                    }

                    select.add(newOption);
                });
            } catch (error) {
                console.error('Error fetching data:', error);
            }
        }

        function getMsnTrgtId() {
            const selectedOption = document.getElementById('gdg_asal');
            const msnTrgtId = selectedOption.options[selectedOption.selectedIndex].dataset.msn_trgt_id;
            document.getElementById('msn_trgt_id').value = msnTrgtId;
        }

        document.addEventListener('DOMContentLoaded', loadOptions);
</script>
@endpush

@section('content')
<!-- Page Title -->
<div class="row">
    <div class="col-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0 font-size-18">Edit Pengiriman SKM ke Mesin</h4>
        </div>
    </div>
</div>

<!-- Main Form -->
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
                <h3 class="card-title fw-bolder">Data Transaksi</h3>
                <form id="updateForm" action="{{ route('pengiriman-skm.updateKRMMSN', ['mutasi_id' => $mutasi_id]) }}"
                    method="post" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group row">
                        <div class="col-md-6 mt-3">
                            <label for="mutasi_id">No. Pengiriman :</label>
                            <input type="text" name="mutasi_id" id="mutasi_id" class="form-control"
                                value="{{ $no_mutasi }}" readonly>
                        </div>
                        <div class="col-md-6 mt-3">
                            <label for="tgl">Tanggal :</label>
                            <input type="date" class="form-control" id="tgl" name="tgl" value="{{ $tgl }}" required>
                        </div>
                    </div>
                    <input type="hidden" name="msn_trgt_id" id="msn_trgt_id" value="">
                    <div class="form-group row">
                        <div class="col-md-6 mt-3">
                            <label for="gdg_asal">Gudang Asal :</label>
                            <input type="text" name="gdg_asal" id="gdg_asal" class="form-control"
                                value="{{ $gdg_asal }}" readonly>
                        </div>
                        <div class="col-md-6 mt-3">
                            <label for="msn_tujuan">Mesin Tujuan :</label>
                            <select name="msn_tujuan" id="msn_tujuan" style="width: 100%"
                                class="form-control @error('msn_tujuan') is-invalid @enderror" style="width: 100%;"
                                required onchange="getMsnTrgtId()">
                                <option value="">-- Memuat Mesin --</option>
                            </select>
                            @error('msn_tujuan')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="d-flex justify-content-end mt-3">
                        <a href="{{ route('pengiriman-skm.indexKRMMSN') }}"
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
    <div class="col-md-6">
        <button type="button" class="btn btn-dark waves-effect waves-light" id="showDataBarangButton"
            data-toggle="modal" data-target="#editDataBarangModal">
            <i class="bx bx-edit align-middle me-2 font-size-18"></i>Edit Data Barang
        </button>
    </div>
</div>

<div class="modal modal-xl fade" id="editDataBarangModal" tabindex="-1" role="dialog"
    aria-labelledby="editDataBarangModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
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
                                <th class="text-center">Qty Kecil</th>
                                <th class="text-center">Satuan Kecil</th>
                                <th class="text-center">Qty Konversi</th>
                                <th class="text-center">Satuan Konversi</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Selesai</button>
            </div>
        </div>
    </div>
</div>
@endsection