@extends('layouts.app')

@section('title')
    Dashboard
@endsection

@push('after-app-style')
    <!-- Sweet Alert-->
    <link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .card {
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.4);
        }

        .select2-container .select2-selection--single {
            padding: 0.2rem 0.2rem;
            height: 38.2px;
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
            display: flex;
            align-items: center;
        }

        .color-circle {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            margin-right: 10px;
        }
    </style>
@endpush

@push('after-app-script')
    <!-- ApexCharts -->
    <script src="{{ asset('assets/libs/apexcharts/apexcharts.min.js') }}"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        window.onload = function() {
            const userRole = "{{ auth()->user()->role }}";

            const isAuthorizedForPenjualan = ['gdb', 'AccAll', 'gbj1'].includes(userRole);
            const isAuthorizedForPendapatan = ['gdb', 'AccAll', 'Acc1'].includes(userRole);

            if (isAuthorizedForPenjualan) {
                const ctxPenjualan = document.getElementById('myChartPenjualan').getContext('2d');
                let previousPenjualan = {{ $totalPenjualan }};
                $('#total-penjualan').text(new Intl.NumberFormat('id-ID').format({{ $totalPenjualan }}) + ' Karton');

                const dataPenjualan = {
                    labels: @json($months),
                    datasets: @json($chartDataPenjualan)
                };

                const configPenjualan = {
                    type: 'line',
                    data: dataPenjualan,
                    options: {
                        responsive: true,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function(tooltipItem) {
                                        const spekPenjualan = tooltipItem.dataset.labelPenjualan;
                                        const qty = tooltipItem.raw;
                                        return spekPenjualan + ' = ' + new Intl.NumberFormat('id-ID').format(qty) + ' Karton';
                                    }
                                }
                            }
                        }
                    }
                };

                const myChartPenjualan = new Chart(ctxPenjualan, configPenjualan);

                $('#yearPenjualan, #spekPenjualan').change(function() {
                    updateChartPenjualan($('#yearPenjualan').val(), $('#spekPenjualan').val());
                });

                function updateChartPenjualan(yearPenjualan, spekPenjualan) {
                    $.ajax({
                        url: "{{ route('dashboard') }}",
                        type: "GET",
                        data: { yearPenjualan: yearPenjualan, spekPenjualan: spekPenjualan },
                        success: function(response) {
                            myChartPenjualan.data.datasets = response.chartDataPenjualan;
                            myChartPenjualan.update();

                            $('#total-penjualan').text(new Intl.NumberFormat('id-ID').format(response.totalPenjualan) + ' Karton');
                        }
                    });
                }
            }

            if (isAuthorizedForPendapatan) {
                const ctxPendapatan = document.getElementById('myChartPendapatan').getContext('2d');
                let previousPendapatan = {{ $totalPendapatan }};
                $('#total-revenue').text('Rp ' + new Intl.NumberFormat('id-ID').format({{ $totalPendapatan }}));

                const dataPendapatan = {
                    labels: @json($months),
                    datasets: @json($chartDataPendapatan)
                };

                const configPendapatan = {
                    type: 'bar',
                    data: dataPendapatan,
                    options: {
                        responsive: true,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function(tooltipItem) {
                                        const spekPendapatan = tooltipItem.dataset.labelPendapatan;
                                        const revenue = tooltipItem.raw;
                                        return spekPendapatan + ' = Rp ' + new Intl.NumberFormat('id-ID').format(revenue);
                                    }
                                }
                            }
                        }
                    }
                };

                const myChartPendapatan = new Chart(ctxPendapatan, configPendapatan);

                $('#yearPendapatan, #spekPendapatan').change(function() {
                    updateChartPendapatan($('#yearPendapatan').val(), $('#spekPendapatan').val());
                });

                function updateChartPendapatan(yearPendapatan, spekPendapatan) {
                    $.ajax({
                        url: "{{ route('dashboard') }}",
                        type: "GET",
                        data: { yearPendapatan: yearPendapatan, spekPendapatan: spekPendapatan },
                        success: function(response) {
                            console.log(response);
                            myChartPendapatan.data.datasets = response.chartDataPendapatan;
                            myChartPendapatan.update();

                            $('#total-revenue').text('Rp ' + new Intl.NumberFormat('id-ID').format(response.totalPendapatan));

                            updateTrend('trend-revenue', response.totalPendapatan, previousPendapatan);
                            previousPendapatan = response.totalPendapatan;
                        }
                    });
                }
            }

            // Initialize Select2 dropdowns
            $('#yearPenjualan, #spekPenjualan, #yearPendapatan, #spekPendapatan').select2({ width: 'resolve' });
        };
    </script>
@endpush

@section('content')
    <div class="row">
        @if (auth()->user()->role == 'gdb' ||
                auth()->user()->role == 'AccAll' ||
                auth()->user()->role == 'Acc1' ||
                auth()->user()->role == 'gbj1')
            <div class="col-lg-12">
                <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                    <h4 class="mb-sm-0 font-size-18">Dashboard</h4>
                    <div class="page-title-right">
                        <ol class="breadcrumb m-0">
                            <li class="breadcrumb-item"><a href="javascript: void(0);">Dashboards</a></li>
                            <li class="breadcrumb-item active">Dashboard</li>
                        </ol>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-xl">
                    <div class="row">
                        @if (auth()->user()->role == 'gdb' || auth()->user()->role == 'AccAll' || auth()->user()->role == 'gbj1')
                            <div class="col-lg-4">
                                <div class="card mini-stats-wid">
                                    <div class="card-body">
                                        <div class="d-flex">
                                            <div class="flex-grow-1">
                                                <h5 class="text-muted mb-2">Total Penjualan / Tahun</h5>
                                                <h4 id="total-penjualan" class="fw-bolder mb-0">
                                                    {{ number_format($totalPenjualan, 0, ',', '.') }}
                                                </h4>
                                                <span id="trend-penjualan" class="sparkline"></span>
                                            </div>
                                            <div class="flex-shrink-0 align-self-center">
                                                <div class="avatar-sm rounded-circle bg-primary mini-stat-icon">
                                                    <span class="avatar-title rounded-circle bg-primary">
                                                        <i class="bx bxs-component font-size-24"></i>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if (auth()->user()->role == 'gdb' || auth()->user()->role == 'AccAll' || auth()->user()->role == 'Acc1')
                            <div class="col-lg-4">
                                <div class="card mini-stats-wid">
                                    <div class="card-body">
                                        <div class="d-flex">
                                            <div class="flex-grow-1">
                                                <h5 class="text-muted mb-2">Total Pendapatan / Tahun</h5>
                                                <h4 id="total-revenue" class="fw-bolder mb-0">
                                                    {{ number_format($totalPendapatan, 0, ',', '.') }}
                                                </h4>
                                                <span id="trend-revenue" class="sparkline"></span>
                                            </div>
                                            <div class="flex-shrink-0 align-self-center">
                                                <div class="avatar-sm rounded-circle bg-success mini-stat-icon">
                                                    <span class="avatar-title rounded-circle bg-success">
                                                        <i class="bx bx-dollar font-size-24"></i>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="row">
                        @if (auth()->user()->role == 'gdb' || auth()->user()->role == 'AccAll' || auth()->user()->role == 'gbj1')
                            <div class="col-lg-12">
                                <div class="card">
                                    <div class="card-body">
                                        <h2 class="card-title text-center font-size-22 fw-bolder">Grafik Penjualan</h2>
                                        <form method="GET" action="{{ route('dashboard') }}" class="d-inline-block">
                                            <label for="yearPenjualan" class="fw-bolder me-2">Pilih Tahun : </label>
                                            <select name="yearPenjualan" id="yearPenjualan" class="form-select"
                                                style="width: auto">
                                                @foreach ($yearsPenjualan as $y)
                                                    <option value="{{ $y }}"
                                                        {{ $y == $yearPenjualan ? 'selected' : '' }}>{{ $y }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </form>

                                        <div class="mt-2 mb-3">
                                            <form method="GET" action="{{ route('dashboard') }}" class="d-inline-block">
                                                <label for="spekPenjualan" class="fw-bolder me-2">Pilih Barang : </label>
                                                <select name="spekPenjualan" id="spekPenjualan" class="form-select"
                                                    style="width: auto">
                                                    <option value="all-qty"
                                                        {{ $pilihSpekPenjualan == 'all-qty' ? 'selected' : '' }}>- Pilih
                                                        Barang -</option>
                                                    @foreach ($spekListPenjualan as $index => $spek)
                                                        <option value="{{ $spek }}"
                                                            style="background-color: {{ $colorsPenjualan[$index] }};"
                                                            {{ old('spek', $pilihSpekPenjualan) == $spek ? 'selected' : '' }}>
                                                            {{ $spek }}</option>
                                                    @endforeach
                                                </select>
                                            </form>
                                        </div>

                                        <canvas id="myChartPenjualan" width="500" height="250"></canvas>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if (auth()->user()->role == 'gdb' || auth()->user()->role == 'AccAll' || auth()->user()->role == 'Acc1')
                            <div class="col-lg-12">
                                <div class="card">
                                    <div class="card-body">
                                        <h2 class="card-title text-center font-size-22 fw-bolder">Grafik Pendapatan</h2>
                                        <form method="GET" action="{{ route('dashboard') }}" class="d-inline-block">
                                            <label for="yearPendapatan" class="fw-bolder me-2">Pilih Tahun: </label>
                                            <select name="yearPendapatan" id="yearPendapatan" class="form-select"
                                                style="width: auto">
                                                @foreach ($yearsPendapatan as $y)
                                                    <option value="{{ $y }}"
                                                        {{ $y == $yearPendapatan ? 'selected' : '' }}>{{ $y }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </form>

                                        <div class="mt-2 mb-3">
                                            <form method="GET" action="{{ route('dashboard') }}" class="d-inline-block">
                                                <label for="spekPendapatan" class="fw-bolder me-2">Pilih Barang : </label>
                                                <select name="spekPendapatan" id="spekPendapatan" class="form-select"
                                                    style="width: auto">
                                                    <option value="all-revenue"
                                                        {{ $pilihSpekPendapatan == 'all-revenue' ? 'selected' : '' }}>-
                                                        Pilih Barang -</option>
                                                    @foreach ($spekListPendapatan as $index => $spek)
                                                        <option value="{{ $spek }}"
                                                            style="background-color: {{ $colorsPendapatan[$index] }};"
                                                            {{ old('spek', $pilihSpekPendapatan) == $spek ? 'selected' : '' }}>
                                                            {{ $spek }}</option>
                                                    @endforeach
                                                </select>
                                            </form>
                                        </div>

                                        <canvas id="myChartPendapatan" width="500" height="250"></canvas>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @else
            <div class="row">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <h4 class="mb-sm-0 font-size-18">Selamat Datang</h4>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
