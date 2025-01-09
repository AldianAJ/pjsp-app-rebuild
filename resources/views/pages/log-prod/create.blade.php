@extends('layouts.app')

@section('title')
Tambah Log Produksi
@endsection

@push('after-app-style')
<link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
<style>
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
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script src="{{ asset('assets/libs/datatables.net/js/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('assets/libs/datatables.net-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
<!-- Responsive examples -->
<script src="{{ asset('assets/libs/datatables.net-responsive/js/dataTables.responsive.min.js') }}"></script>
<script src="{{ asset('assets/libs/datatables.net-responsive-bs4/js/responsive.bootstrap4.min.js') }}"></script>
<script src="{{ asset('assets/js/pages/datatables.init.js') }}"></script>
<script src="{{ asset('assets/libs/sweetalert2/sweetalert2.min.js') }}"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/autonumeric/4.10.5/autoNumeric.min.js"></script>
<script>
    $('#minggu').select2({
            selectOnClose: true,
            width: 'resolve'
        });

        $('input[name="tgl"]').on('input blur', function() {
            const selectedDate = $(this).val();

            if ($.fn.DataTable.isDataTable('#datatable-machines')) {
                $('#datatable-machines').DataTable().clear().destroy();
            }

            $('#datatable-machines').DataTable({
                ajax: {
                    url: "{{ route('log-produksi.create') }}",
                    data: {
                        type: 'machines',
                        date: selectedDate
                    }
                },
                columns: [{
                        data: null,
                        render: (data, type, row, meta) => meta.row + 1
                    },
                    {
                        data: "nm_brg"
                    },
                    {
                        data: "shift"
                    },
                    {
                        data: "nama"
                    },
                    {
                        data: null,
                        render: (data, type, row) => `
                <button type="button" class="btn btn-primary font-size-14 waves-effect waves-light" onclick="pilihMesin('${row.msn_trgt_id}','${row.shift}','${row.nm_brg}')">
                    Pilih
                </button>`
                    }
                ]
            });

            $('#dataMesin').modal('show');
        });

        let selectedItems = [];

        function addItem() {
            const msn_trgt_id = document.getElementById('msn_trgt_id').value;
            const shift = document.getElementById('shift').value;
            const produksi = document.getElementById('produksi').value;
            const trouble = document.getElementById('trouble').value;
            const penanganan = document.getElementById('penanganan').value;
            const waktu_mulai = document.getElementById('waktu_mulai').value;
            const waktu_selesai = document.getElementById('waktu_selesai').value;
            const lost_time = document.getElementById('lost_time').value;
            const lost_time_text = document.getElementById('lost_time_text').value;
            const ket = document.getElementById('ket').value;
            const pic = document.getElementById('pic').value;

            selectedItems.push({
                msn_trgt_id,
                shift,
                produksi,
                trouble,
                penanganan,
                waktu_mulai,
                waktu_selesai,
                lost_time,
                lost_time_text,
                ket,
                pic,
            });
            updateItems();

            document.getElementById('trouble').value = '';
            document.getElementById('penanganan').value = '';
            document.getElementById('waktu_mulai').value = '';
            document.getElementById('waktu_selesai').value = '';
            document.getElementById('lost_time').value = '';
            document.getElementById('lost_time_text').value = '';
            document.getElementById('ket').value = '';
        }

        $('#troubleModal .tutup-trouble').on('click', function() {
                $('#troubleModal').modal('hide');
                $('#dataMesin').modal('show');
        });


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
                <td>${item.produksi}</td>
                <td>${item.shift}</td>
                <td>${item.trouble}</td>
                <td>${item.penanganan}</td>
                <td>${item.waktu_mulai}</td>
                <td>${item.waktu_selesai}</td>
                <td>${item.lost_time_text}</td>
                <td>${item.ket}</td>
                <td>
                    <button class="btn btn-danger waves-effect waves-light" onclick="removeItem(${index})">
                        <i class="bx bxs-trash align-middle font-size-14"></i>
                    </button>
                </td>
            </tr>
        `).join('');

            itemsContainer.innerHTML = selectedItems.map((item, index) => `
            <input type="hidden" name="items[${index}][msn_trgt_id]" value="${item.msn_trgt_id}">
            <input type="hidden" name="items[${index}][trouble]" value="${item.trouble}">
            <input type="hidden" name="items[${index}][penanganan]" value="${item.penanganan}">
            <input type="hidden" name="items[${index}][waktu_mulai]" value="${item.waktu_mulai}">
            <input type="hidden" name="items[${index}][waktu_selesai]" value="${item.waktu_selesai}">
            <input type="hidden" name="items[${index}][lost_time]" value="${item.lost_time}">
            <input type="hidden" name="items[${index}][lost_time_text]" value="${item.lost_time_text}">
            <input type="hidden" name="items[${index}][ket]" value="${item.ket}">
            <input type="hidden" name="items[${index}][pic]" value="${item.pic}">
        `).join('');

            saveButton.disabled = selectedItems.length === 0;
        }

        function pilihMesin(msn_trgt_id, shift, nm_brg) {
            document.getElementById('msn_trgt_id').value = msn_trgt_id;
            document.getElementById('shift').value = shift;
            document.getElementById('produksi').value = nm_brg;
            $('#troubleModalLabel').html(`Log Produksi (${nm_brg}, Shift ${shift})`);
            $('#dataMesin').modal('hide');
            $('#troubleModal').modal('show');
        }

        document.getElementById('waktu_mulai').addEventListener('input', calculateTimeDifference);
        document.getElementById('waktu_selesai').addEventListener('input', calculateTimeDifference);

        function calculateTimeDifference() {
            const startTime = document.getElementById('waktu_mulai').value;
            const endTime = document.getElementById('waktu_selesai').value;

            if (!endTime) {
                document.getElementById('lost_time').value = 0;
                document.getElementById('lost_time_text').value = '0 menit';
                return;
            }

            let start = new Date('1970-01-01T' + startTime + 'Z');
            let end = new Date('1970-01-01T' + endTime + 'Z');

            if (end < start) end.setDate(end.getDate() + 1);

            const totalMinutes = Math.floor((end - start) / 60000);
            const hours = Math.floor(totalMinutes / 60);
            const minutes = totalMinutes % 60;

            document.getElementById('lost_time').value = totalMinutes;
            document.getElementById('lost_time_text').value = `${hours > 0 ? hours + ' jam ' : ''}${minutes} menit`;
        }

        function pilihTgl() {
            const selectedDate = document.getElementById('tgl').value;

            if ($.fn.DataTable.isDataTable('#datatable-machines')) {
                $('#datatable-machines').DataTable().clear().destroy();
            }

            $('#datatable-machines').DataTable({
                ajax: {
                    url: "{{ route('log-produksi.create') }}",
                    data: {
                        type: 'machines',
                        date: selectedDate
                    }
                },
                columns: [{
                        data: null,
                        render: (data, type, row, meta) => meta.row + 1
                    },
                    {
                        data: "nm_brg"
                    },
                    {
                        data: "shift"
                    },
                    {
                        data: "nama"
                    },
                    {
                        data: null,
                        render: (data, type, row) => `
                <button type="button" class="btn btn-primary font-size-14 waves-effect waves-light" onclick="pilihMesin('${row.msn_trgt_id}','${row.shift}','${row.nm_brg}')">
                    Pilih
                </button>`
                    }
                ]
            });

            $('#dataMesin').modal('show');
        }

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
            <h4 class="mb-sm-0 font-size-18">Tambah Log Produksi</h4>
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
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Data Transaksi</h5>
                <form action="{{ route('log-produksi.store') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="form-group mt-3">
                            <label for="tgl">Tanggal</label>
                            <div class="input-group">
                                <div class="col-sm-8 me-2">
                                    <input type="date" class="form-control" name="tgl" id="tgl"
                                        value="{{ old('tgl', \Carbon\Carbon::now()->format('Y-m-d')) }}" required>
                                </div>
                                <button type="button" class="btn btn-primary btn-sm me-2 font-size-14 fw-bold"
                                    onclick="pilihTgl()">Pilih</button>
                            </div>
                        </div>
                        <input type="hidden" name="msn_trgt_id" id="msn_trgt_id" value="">
                        <input type="hidden" name="shift" id="shift" value="">
                        <input type="hidden" name="produksi" id="produksi" value="">
                    </div>
                    <div id="items-container"></div>
                    <div class="mt-4">
                        <button type="submit" id="saveButton" class="btn btn-primary waves-effect waves-light" disabled>
                            <i class="bx bx bxs-save align-middle me-2 font-size-18"></i>Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="dataMesin" tabindex="-1" role="dialog" aria-labelledby="machineModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title fw-bolder" id="machineModalLabel">Pilih Mesin</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-sm-12">
                        <div class="table-responsive">
                            <table class="table align-middle table-nowrap table-bordered" id="datatable-machines">
                                <thead class="table-light">
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Produk</th>
                                        <th class="text-center">Shift</th>
                                        <th class="text-center">Nama Mesin</th>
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
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Selesai</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="troubleModal" tabindex="-1" role="dialog" aria-labelledby="troubleModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title fw-bolder" id="troubleModalLabel">Log Produksi</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="modal-brg-id">
                <div class="mb-3">
                    <label for="trouble" class="form-label">Trouble :</label>
                    <textarea class="form-control" name="trouble" id="trouble" rows="2"
                        placeholder="Masukkan rincian trouble ..."></textarea>
                </div>
                <input type="hidden" id="msn_trgt_id">
                <input type="hidden" id="shift">
                <input type="hidden" id="produksi">
                <div class="mb-3">
                    <label for="penanganan" class="form-label">Penanganan :</label>
                    <textarea class="form-control" name="penanganan" id="penanganan" rows="2"
                        placeholder="Masukkan rincian penanganan ..."></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="waktu_mulai" class="form-label">Waktu Mulai :</label>
                        <input type="time" class="form-control" name="waktu_mulai" id="waktu_mulai"
                            onblur="calculateTimeDifference()">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="waktu_selesai" class="form-label">Waktu Selesai :</label>
                        <input type="time" class="form-control" name="waktu_selesai" id="waktu_selesai"
                            onblur="calculateTimeDifference()">
                    </div>
                </div>
                <div class="form-group row">
                    <div class="col-md-6 mb-3">
                        <label for="lost_time_text" class="form-label">Lost Time :</label>
                        <input type="text" class="form-control" name="lost_time_text" id="lost_time_text" readonly>
                        <input type="hidden" class="form-control" name="lost_time" id="lost_time">
                    </div>
                    <div class="col-md-6 m-3">
                        <label for="pic" class="form-label">PIC :</label>
                        <input type="text" class="form-control" name="pic" id="pic" value="{{ $user->nama }}" readonly>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="ket" class="form-label">Keterangan :</label>
                    <textarea class="form-control" name="ket" id="ket" rows="2"
                        placeholder="Masukkan nama mekanik dan tambahan lainnya .."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary tutup-trouble"
                    data-bs-dismiss="modal">Sebelumnya</button>
                <button type="button" class="btn btn-primary" onclick="addItem()"
                    data-bs-dismiss="modal">Tambah</button>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12 mt-2">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title fw-bolder mb-4">List Log Produksi</h4>
                <div class="table-responsive">
                    <table class="table align-middle table-nowrap table-bordered" id="selected-items-table">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Produksi</th>
                                <th>Shift</th>
                                <th>Trouble</th>
                                <th>Penanganan</th>
                                <th>Waktu Mulai</th>
                                <th>waktu Selesai</th>
                                <th>Lost Time</th>
                                <th>Ket</th>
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
