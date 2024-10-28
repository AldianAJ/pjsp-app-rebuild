@extends('layouts.app')

@section('title')
Tracking PO
@endsection

@push('after-app-style')
<link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" />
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
<script src="{{ asset('assets/libs/datatables.net-responsive/js/dataTables.responsive.min.js') }}"></script>
<script src="{{ asset('assets/libs/datatables.net-responsive-bs4/js/responsive.bootstrap4.min.js') }}"></script>
<script src="{{ asset('assets/js/pages/datatables.init.js') }}"></script>
<script>
    $(document).ready(function() {
        $('#customer-filter, #date-start, #date-end').on('change', function() {
            const customerSelected = $('#customer-filter').val();
            const dateStart = $('#date-start').val();
            const dateEnd = $('#date-end').val();

            $('#filter-btn').prop('disabled', !(customerSelected && dateStart && dateEnd));
        });

        $('#filter-btn').on('click', function() {
            const customerId = $('#customer-filter').val();
            const dateStart = $('#date-start').val();
            const dateEnd = $('#date-end').val();

            $.ajax({
                url: "{{ route('penjualan.trackingPO') }}",
                method: "GET",
                data: { customer: customerId, date_start: dateStart, date_end: dateEnd },
                success: function(data) {
                    $('#datatable tbody').empty();
                    data.forEach(function(item) {
                        $('#datatable tbody').append(`
                            <tr data-no_po="${item.no_po}">
                                <td>${item.no_po}</td>
                                <td>${item.tgl}</td>
                            </tr>
                        `);
                    });
                    $('#poModal').modal('show');
                }
            });
        });

        $('#datatable').on('click', 'tbody tr', function() {
            const no_po = $(this).data('no_po');

            $.ajax({
                url: "{{ route('penjualan.trackingPO') }}",
                method: "GET",
                data: { no_po: no_po },
                success: function(data) {
                    $('#datatable-detail tbody').empty();
                    data.forEach(function(item) {
                        $('#datatable-detail tbody').append(`
                            <tr>
                                <td>${item.qty_po}</td>
                                <td>${item.qty_krm}</td>
                                <td>${item.selisih_krm}</td>
                                <td>${item.satuan}</td>
                            </tr>
                        `);
                    });
                    $('#detailModal').modal('show');
                }
            });
        });
    });
</script>
@endpush

@section('content')
<div class="row">
    <div class="col-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0 font-size-18">Surat Jalan</h4>
        </div>
    </div>
</div>

<div class="d-flex align-items-center mb-3">
    <div class="me-2">
        <select id="customer-filter" class="form-select">
            <option value="">-- Pilih Customer --</option>
            @foreach($customers as $customer)
            <option value="{{ $customer->cust_id }}">{{ $customer->nama }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <button id="filter-btn" class="btn btn-primary waves-effect waves-light fw-bolder" disabled>
            <i class="bx bx-search align-middle me-2 font-size-18"></i>Tampilkan
        </button>
    </div>
</div>

<div class="mb-3 d-flex align-items-center">
    <div class="col-sm-2">
        <input type="date" id="date-start" class="form-control" value="{{ now()->startOfMonth()->format('Y-m-d') }}">
    </div>
    <span class="mx-2 fw-bolder">s/d</span>
    <div class="col-sm-2">
        <input type="date" id="date-end" class="form-control" value="{{ now()->format('Y-m-d') }}">
    </div>
</div>

<!-- Modal for PO List -->
<div class="modal fade" id="poModal" tabindex="-1" aria-labelledby="poModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="poModalLabel">List PO</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table id="datatable" class="table align-middle table-nowrap">
                        <thead class="table-light">
                            <tr>
                                <th>No. PO</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal for Detail -->
<div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailModalLabel">Detail PO</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table id="datatable-detail" class="table align-middle table-nowrap">
                        <thead class="table-light">
                            <tr>
                                <th>Qty PO</th>
                                <th>Qty Kirim</th>
                                <th>Selisih Kirim</th>
                                <th>Satuan</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection