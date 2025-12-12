@extends('layouts.app')

@section('title')
    Dashboard
@endsection

@push('after-app-style')
    <link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .card {
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.4);
        }

        .select2-container .select2-selection--single {
            font-size: 12px;
        }

        .select2-container .select2-selection--single:focus,
        .select2-container--open .select2-selection--single {
            border-color: #DDB808;
        }

        .select2-container--default .select2-results__option {
            font-weight: 600;
            font-size: 12px;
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            const userRole = "{{ auth()->user()->role }}";

            // Populates week dropdowns for a given year.
            function populateWeeks(year, startSelector, endSelector) {
                const startDropdown = $(startSelector);
                const endDropdown = $(endSelector);

                // Reset and disable dropdowns first
                startDropdown.empty().append('<option value="">-- Pilih minggu awal --</option>').prop('disabled',
                    true);
                endDropdown.empty().append('<option value="">-- Pilih minggu akhir --</option>').prop('disabled',
                    true);

                if (!year) {
                    startDropdown.trigger('change.select2');
                    endDropdown.trigger('change.select2');
                    return;
                }

                $.ajax({
                    url: "{{ route('dashboard.getWeeks') }}",
                    type: 'GET',
                    data: {
                        year: year
                    },
                    success: function(weeks) {
                        if (weeks && weeks.length > 0) {
                            startDropdown.prop('disabled', false);
                            endDropdown.prop('disabled', false);
                            weeks.forEach(function(week) {
                                startDropdown.append(new Option(week.label, week.week_num));
                                endDropdown.append(new Option(week.label, week.week_num));
                            });
                        }
                    },
                    complete: function() {
                        // Refresh the Select2 components to show the new options
                        startDropdown.trigger('change.select2');
                        endDropdown.trigger('change.select2');
                    }
                });
            }

            const isAuthorizedForPenjualan = ['gdb', 'AccAll', 'gbj1', 'ppic1', 'Acc1'].includes(userRole);
            const isAuthorizedForPendapatan = ['gdb', 'AccAll', 'ppic1', 'Acc1'].includes(userRole);

            // --- Penjualan Chart Logic ---
            if (isAuthorizedForPenjualan) {
                const ctxPenjualan = document.getElementById('myChartPenjualan').getContext('2d');
                $('#total-penjualan').text(new Intl.NumberFormat('id-ID').format({{ $totalPenjualan }}) +
                    ' Karton');

                const myChartPenjualan = new Chart(ctxPenjualan, {
                    type: 'bar',
                    data: {
                        labels: @json($months),
                        datasets: @json($chartDataPenjualan)
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(tooltipItem) {
                                        const spekPenjualan = tooltipItem.dataset.labelPenjualan;
                                        const qty = tooltipItem.raw;
                                        return spekPenjualan + ' = ' + new Intl.NumberFormat('id-ID')
                                            .format(qty) + ' Karton';
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                grid: {
                                    display: false
                                }
                            },
                            y: {
                                grid: {
                                    display: true,
                                    drawBorder: false
                                }
                            }
                        }
                    }
                });

                function updateChartPenjualan(year, spek, weekStart, weekEnd) {
                    $.ajax({
                        url: "{{ route('dashboard') }}",
                        type: "GET",
                        data: {
                            yearPenjualan: year,
                            spekPenjualan: spek,
                            weekStartPenjualan: weekStart,
                            weekEndPenjualan: weekEnd
                        },
                        success: function(response) {
                            myChartPenjualan.data.labels = response.labelsPenjualan;
                            myChartPenjualan.data.datasets = response.chartDataPenjualan;
                            myChartPenjualan.update();
                            $('#total-penjualan').text(new Intl.NumberFormat('id-ID').format(response
                                .totalPenjualan) + ' Karton');
                        }
                    });
                }

                // Initial population of week dropdown
                populateWeeks($('#yearPenjualan').val(), '#weekStartPenjualan', '#weekEndPenjualan');

                // Efficient change handler for Year
                $('#yearPenjualan').change(function() {
                    const year = $(this).val();
                    populateWeeks(year, '#weekStartPenjualan', '#weekEndPenjualan');
                    // Update chart to show monthly data for the new year
                    updateChartPenjualan(year, $('#spekPenjualan').val(), null, null);
                });

                // Change handler for other filters
                $('#spekPenjualan, #weekStartPenjualan, #weekEndPenjualan').change(function() {
                    updateChartPenjualan($('#yearPenjualan').val(), $('#spekPenjualan').val(), $(
                        '#weekStartPenjualan').val(), $('#weekEndPenjualan').val());
                });
            }

            // --- Pendapatan Chart Logic ---
            if (isAuthorizedForPendapatan) {
                const ctxPendapatan = document.getElementById('myChartPendapatan').getContext('2d');
                $('#total-revenue').text('Rp ' + new Intl.NumberFormat('id-ID').format({{ $totalPendapatan }}));

                const myChartPendapatan = new Chart(ctxPendapatan, {
                    type: 'bar',
                    data: {
                        labels: @json($months),
                        datasets: @json($chartDataPendapatan)
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(tooltipItem) {
                                        const spekPendapatan = tooltipItem.dataset.labelPendapatan;
                                        const revenue = tooltipItem.raw;
                                        return spekPendapatan + ' = Rp ' + new Intl.NumberFormat(
                                            'id-ID').format(revenue);
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                grid: {
                                    display: false
                                }
                            },
                            y: {
                                grid: {
                                    display: true,
                                    drawBorder: false
                                }
                            }
                        }
                    }
                });

                function updateChartPendapatan(year, spek, weekStart, weekEnd) {
                    $.ajax({
                        url: "{{ route('dashboard') }}",
                        type: "GET",
                        data: {
                            yearPendapatan: year,
                            spekPendapatan: spek,
                            weekStartPendapatan: weekStart,
                            weekEndPendapatan: weekEnd
                        },
                        success: function(response) {
                            myChartPendapatan.data.labels = response.labelsPendapatan;
                            myChartPendapatan.data.datasets = response.chartDataPendapatan;
                            myChartPendapatan.update();
                            $('#total-revenue').text('Rp ' + new Intl.NumberFormat('id-ID').format(
                                response.totalPendapatan));
                        }
                    });
                }

                // Initial population of week dropdown
                populateWeeks($('#yearPendapatan').val(), '#weekStartPendapatan', '#weekEndPendapatan');

                // Efficient change handler for Year
                $('#yearPendapatan').change(function() {
                    const year = $(this).val();
                    populateWeeks(year, '#weekStartPendapatan', '#weekEndPendapatan');
                    // Update chart to show monthly data for the new year
                    updateChartPendapatan(year, $('#spekPendapatan').val(), null, null);
                });

                // Change handler for other filters
                $('#spekPendapatan, #weekStartPendapatan, #weekEndPendapatan').change(function() {
                    updateChartPendapatan($('#yearPendapatan').val(), $('#spekPendapatan').val(), $(
                        '#weekStartPendapatan').val(), $('#weekEndPendapatan').val());
                });
            }

            // Initialize all Select2 components
            $('#yearPenjualan, #spekPenjualan, #weekStartPenjualan, #weekEndPenjualan, #yearPendapatan, #spekPendapatan, #weekStartPendapatan, #weekEndPendapatan, #yearSelect, #monthSelect')
                .select2({
                    width: 'resolve'
                });
        });
    </script>
@endpush

@section('content')
    <div class="row">
        @if (auth()->user()->role == 'gdb' ||
                auth()->user()->role == 'AccAll' ||
                auth()->user()->role == 'Acc1' ||
                auth()->user()->role == 'ppic1' ||
                auth()->user()->role == 'gbj1')
            <div class="col-xl-12">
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
                        @if (auth()->user()->role == 'gdb' ||
                                auth()->user()->role == 'AccAll' ||
                                auth()->user()->role == 'Acc1' ||
                                auth()->user()->role == 'ppic1' ||
                                auth()->user()->role == 'gbj1')
                            <div class="col-xl-4">
                                <div class="card mini-stats-wid">
                                    <div class="card-body">
                                        <div class="d-flex">
                                            <div class="flex-grow-1">
                                                <h5 class="text-muted mb-2">Total penjualan / Tahun</h5>
                                                <h4 id="total-penjualan" class="fw-bolder mb-0">
                                                    {{ number_format($totalPenjualan, 0, ',', '.') }}
                                                </h4>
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

                        @if (auth()->user()->role == 'gdb' ||
                                auth()->user()->role == 'AccAll' ||
                                auth()->user()->role == 'Acc1' ||
                                auth()->user()->role == 'ppic1')
                            <div class="col-xl-4">
                                <div class="card mini-stats-wid">
                                    <div class="card-body">
                                        <div class="d-flex">
                                            <div class="flex-grow-1">
                                                <h5 class="text-muted mb-2">Total pendapatan / Tahun</h5>
                                                <h4 id="total-revenue" class="fw-bolder mb-0">
                                                    {{ number_format($totalPendapatan, 0, ',', '.') }}
                                                </h4>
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
                        @if (auth()->user()->role == 'gdb' ||
                                auth()->user()->role == 'AccAll' ||
                                auth()->user()->role == 'Acc1' ||
                                auth()->user()->role == 'ppic1' ||
                                auth()->user()->role == 'gbj1')
                            <div class="col-xl-8">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start flex-wrap mb-3">
                                            <div>
                                                <h4 class="card-title font-size-22 fw-bolder mb-0">Grafik penjualan</h4>
                                            </div>
                                            <div class="container">
                                                <div class="row justify-content-end">
                                                    <div class="col-auto">
                                                        <div class="mb-2">
                                                            <select name="yearPenjualan" id="yearPenjualan"
                                                                class="form-select" style="width: 15rem;">
                                                                @foreach ($yearsPenjualan as $y)
                                                                    <option value="{{ $y }}"
                                                                        {{ $y == $yearPenjualan ? 'selected' : '' }}>
                                                                        Tahun {{ $y }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="mb-2">
                                                            <select name="weekStartPenjualan" id="weekStartPenjualan"
                                                                class="form-select" style="width: 15rem;">
                                                                <option value="">-- Pilih minggu awal --</option>
                                                            </select>
                                                        </div>
                                                        <div class="mb-2">
                                                            <select name="weekEndPenjualan" id="weekEndPenjualan"
                                                                class="form-select" style="width: 15rem;">
                                                                <option value="">-- Pilih minggu akhir --</option>
                                                            </select>
                                                        </div>
                                                        <div>
                                                            <select name="spekPenjualan" id="spekPenjualan"
                                                                class="form-select" style="width: 15rem;">
                                                                <option value="all-qty"
                                                                    {{ $pilihSpekPenjualan == 'all-qty' ? 'selected' : '' }}>
                                                                    - Pilih Barang -
                                                                </option>
                                                                @foreach ($spekListPenjualan as $index => $spek)
                                                                    <option value="{{ $spek }}"
                                                                        style="background-color: {{ $colorsPenjualan[$index] ?? '' }};"
                                                                        {{ old('spek', $pilihSpekPenjualan) == $spek ? 'selected' : '' }}>
                                                                        {{ $spek }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                        </div>

                                        <canvas id="myChartPenjualan" width="500" height="250"></canvas>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if (auth()->user()->role == 'gdb' ||
                                auth()->user()->role == 'AccAll' ||
                                auth()->user()->role == 'Acc1' ||
                                auth()->user()->role == 'ppic1')
                            <div class="col-xl-8">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start flex-wrap mb-3">
                                            <div>
                                                <h4 class="card-title font-size-22 fw-bolder mb-0">Grafik pendapatan</h4>
                                            </div>
                                            <div class="container">
                                                <div class="row justify-content-end">
                                                    <div class="col-auto">
                                                        <div class="mb-2">
                                                            <select name="yearPendapatan" id="yearPendapatan"
                                                                class="form-select" style="width: 15rem;">
                                                                @foreach ($yearsPendapatan as $y)
                                                                    <option value="{{ $y }}"
                                                                        {{ $y == $yearPendapatan ? 'selected' : '' }}>
                                                                        Tahun {{ $y }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="mb-2">
                                                            <select name="weekStartPendapatan" id="weekStartPendapatan"
                                                                class="form-select" style="width: 15rem;">
                                                                <option value="">-- Pilih minggu awal --</option>
                                                            </select>
                                                        </div>
                                                        <div class="mb-2">
                                                            <select name="weekEndPendapatan" id="weekEndPendapatan"
                                                                class="form-select" style="width: 15rem;">
                                                                <option value="">-- Pilih minggu akhir --</option>
                                                            </select>
                                                        </div>
                                                        <div>
                                                            <select name="spekPendapatan" id="spekPendapatan"
                                                                class="form-select" style="width: 15rem;">
                                                                <option value="all-revenue"
                                                                    {{ $pilihSpekPendapatan == 'all-reveneu' ? 'selected' : '' }}>
                                                                    - Pilih Barang -
                                                                </option>
                                                                @foreach ($spekListPendapatan as $index => $spek)
                                                                    <option value="{{ $spek }}"
                                                                        style="background-color: {{ $colorsPendapatan[$index] ?? '' }};"
                                                                        {{ old('spek', $pilihSpekPendapatan) == $spek ? 'selected' : '' }}>
                                                                        {{ $spek }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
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
