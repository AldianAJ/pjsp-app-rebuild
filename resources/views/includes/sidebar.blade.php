<div class="vertical-menu">
    <div data-simplebar class="h-100">
        <!--- Sidemenu -->
        <div id="sidebar-menu">
            <!-- Left Menu Start -->
            <ul class="metismenu list-unstyled" id="side-menu">

                <!-- Check if the user is authenticated -->
                @if (auth()->check())
                    @php
                        $user = auth()->user();
                    @endphp

                    @if ($user->role == 'super')
                        <li>
                            <a href="{{ route('dashboard') }}">
                                <i class="bx bx-home-circle"></i>
                                <span key="t-dashboards">Welcome</span>
                            </a>
                        </li>
                        <li class="menu-title" key="t-apps">Data Master</li>
                        <li>
                            <a href="{{ route('super-admin') }}" class="waves-effect">
                                <i class="bx bxs-user-detail"></i>
                                <span key="t-user">User</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('barang') }}" class="waves-effect">
                                <i class="bx bxs-package"></i>
                                <span key="t-barang">Barang</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('gudang') }}" class="waves-effect">
                                <i class="bx bxs-business"></i>
                                <span key="t-gudang">Gudang</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('supplier') }}" class="waves-effect">
                                <i class="bx bxs-store"></i>
                                <span key="t-supplier">User</span>
                            </a>
                        </li>
                    @endif

                    @if ($user->role == 'gdb')
                        <li class="menu-title" key="t-menu">Menu</li>
                        <li>
                            <a href="{{ route('dashboard') }}">
                                <i class="bx bx-home-circle"></i>
                                <span key="t-dashboards">Welcome</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('penjualan.createPO') }}" class="waves-effect">
                                <i class="bx bxs-file-plus"></i>
                                <span key="t-penjualan">PO</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('penjualan.createSJ') }}" class="waves-effect">
                                <i class="bx bxs-file-plus"></i>
                                <span key="t-penjualan">Surat Jalan</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('penjualan.createSO') }}" class="waves-effect">
                                <i class="bx bxs-file-plus"></i>
                                <span key="t-penjualan">Sales Order</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('penjualan.createINV') }}" class="waves-effect">
                                <i class="bx bxs-file-plus"></i>
                                <span key="t-penjualan">Invoice</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('penjualan.createTAGIH') }}" class="waves-effect">
                                <i class="bx bxs-file-plus"></i>
                                <span key="t-penjualan">Tagihan</span>
                            </a>
                        </li>

                        <li class="menu-title" key="t-riwayat">Riwayat</li>
                        <li>
                            <a href="{{ route('penjualan.indexHistoryPO') }}" class="waves-effect">
                                <i class="bx bx-task"></i>
                                <span key="t-penjualan">PO</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('penjualan.indexHistorySJ') }}" class="waves-effect">
                                <i class="bx bx-task"></i>
                                <span key="t-penjualan">Surat Jalan</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('penjualan.indexHistorySO') }}" class="waves-effect">
                                <i class="bx bx-task"></i>
                                <span key="t-penjualan">Sales Order</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('penjualan.indexHistoryINV') }}" class="waves-effect">
                                <i class="bx bx-task"></i>
                                <span key="t-penjualan">Invoice</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('penjualan.indexHistoryTAGIH') }}" class="waves-effect">
                                <i class="bx bx-task"></i>
                                <span key="t-penjualan">Tagihan</span>
                            </a>
                        </li>
                    @endif

                    @if ($user->role == 'Acc1')
                        <li>
                            <a href="{{ route('dashboard') }}">
                                <i class="bx bx-line-chart"></i>
                                <span key="t-dashboards">Dashboard</span>
                            </a>
                        </li>
                        <li class="menu-title" key="t-apps">Laporan</li>
                        <li>
                            <a href="{{ route('laporan') }}" class="waves-effect">
                                <i class="bx bxs-component"></i>
                                <span key="t-laporan">laporan</span>
                            </a>
                        </li>
                        <li class="menu-title" key="t-form">Form</li>
                        <li>
                            <a href="{{ route('penjualan.createPO') }}" class="waves-effect">
                                <i class="bx bxs-file-plus"></i>
                                <span key="t-penjualan">PO</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('penjualan.createINV') }}" class="waves-effect">
                                <i class="bx bxs-file-plus"></i>
                                <span key="t-penjualan">Invoice</span>
                            </a>
                        </li>
                        {{-- <li>
                    <a href="{{ route('permintaan-skm.create') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-minta">Permintaan</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('penerimaan-barang.indexTerima') }}" class="waves-effect">
                        <i class="bx bx-check-square"></i>
                        <span key="t-terima">Terima Barang</span>
                    </a>
                </li> --}}
                        <li class="menu-title" key="t-history">Riwayat</li>
                        <li>
                            <a href="{{ route('penjualan.indexHistoryPO') }}" class="waves-effect">
                                <i class="bx bx-task"></i>
                                <span key="t-penjualan">PO</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('penjualan.indexHistoryINV') }}" class="waves-effect">
                                <i class="bx bx-task"></i>
                                <span key="t-penjualan">Invoice</span>
                            </a>
                        </li>
                        {{-- <li>
                    <a href="{{ route('permintaan-skm.indexHistory') }}" class="waves-effect">
                        <i class="bx bx-task"></i>
                        <span key="t-history-minta">Permintaan</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('penerimaan-barang.indexTerimaHistory') }}" class=" waves-effect">
                        <i class="bx bx-task"></i>
                        <span key="t-terima">Penerimaan</span>
                    </a>
                </li> --}}
                    @endif

                    @if ($user->role == 'AccAll')
                        <li>
                            <a href="{{ route('dashboard') }}">
                                <i class="bx bx-line-chart"></i>
                                <span key="t-dashboards">Dashboard</span>
                            </a>
                        </li>
                        <li class="menu-title" key="t-apps">Laporan</li>
                        <li>
                            <a href="{{ route('laporan') }}" class="waves-effect">
                                <i class="bx bxs-component"></i>
                                <span key="t-laporan">laporan</span>
                            </a>
                        </li>
                        <li class="menu-title" key="t-apps">Form</li>
                        <li>
                            <a href="{{ route('penjualan.createINV') }}" class="waves-effect">
                                <i class="bx bxs-file-plus"></i>
                                <span key="t-penjualan">Invoice</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('penjualan.createTAGIH') }}" class="waves-effect">
                                <i class="bx bxs-file-plus"></i>
                                <span key="t-penjualan">Tagihan</span>
                            </a>
                        </li>
                        <li class="menu-title" key="t-history">Riwayat</li>
                        <li>
                            <a href="{{ route('penjualan.indexHistoryPO') }}" class="waves-effect">
                                <i class="bx bx-task"></i>
                                <span key="t-penjualan">PO</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('penjualan.indexHistorySJ') }}" class="waves-effect">
                                <i class="bx bx-task"></i>
                                <span key="t-penjualan">Surat Jalan</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('penjualan.indexHistoryINV') }}" class="waves-effect">
                                <i class="bx bx-task"></i>
                                <span key="t-penjualan">Invoice</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('penjualan.indexHistoryTAGIH') }}" class="waves-effect">
                                <i class="bx bx-task"></i>
                                <span key="t-penjualan">Tagihan</span>
                            </a>
                        </li @endif @if ($user->role == 'ppic1')
                        <li>
                            <a href="{{ route('dashboard') }}">
                                <i class="bx bx-line-chart"></i>
                                <span key="t-dashboards">Dashboard</span>
                            </a>
                        </li>
                        <li class="menu-title" key="t-form">Form</li>
                        <li>
                            <a href="{{ route('penjualan.createPO') }}" class="waves-effect">
                                <i class="bx bxs-file-plus"></i>
                                <span key="t-penjualan">PO</span>
                            </a>
                        </li>

                        <li>
                            <a href="{{ route('penjualan.createSO') }}" class="waves-effect">
                                <i class="bx bxs-file-plus"></i>
                                <span key="t-penjualan">Sales Order</span>
                            </a>
                        </li>
                        <li class="menu-title" key="t-history">Riwayat</li>
                        <li>
                            <a href="{{ route('penjualan.indexHistoryPO') }}" class="waves-effect">
                                <i class="bx bx-task"></i>
                                <span key="t-penjualan">PO</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('penjualan.indexHistorySO') }}" class="waves-effect">
                                <i class="bx bx-task"></i>
                                <span key="t-penjualan">SO</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('penjualan.indexHistorySJ') }}" class="waves-effect">
                                <i class="bx bx-task"></i>
                                <span key="t-penjualan">Surat Jalan</span>
                            </a>
                        </li>
                    @endif
                @endif
            </ul>
        </div>
        <!-- Sidebar -->
    </div>
</div>
