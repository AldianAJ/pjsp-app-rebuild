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
                    <a href="{{ route('mesin') }}" class="waves-effect">
                        <i class="bx bxs-wrench"></i>
                        <span key="t-mesin">Mesin</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('supplier') }}" class="waves-effect">
                        <i class="bx bxs-store"></i>
                        <span key="t-supplier">User</span>
                    </a>
                </li>
                @endif

                @if ($user->role == 'gdb' || $user->role == 'devi1')
                <li class="menu-title" key="t-menu">Menu</li>
                <li>
                    <a href="{{ route('dashboard') }}">
                        <i class="bx bx-home-circle"></i>
                        <span key="t-dashboards">Welcome</span>
                    </a>
                </li>
                {{-- <li>
                    <a href="{{ route('mutasi-stok') }}" class="waves-effect">
                        <i class="bx bxs-component"></i>
                        <span key="t-mutasi-stok">Mutasi Stok</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('stok') }}" class="waves-effect">
                        <i class="bx bxs-component"></i>
                        <span key="t-stok">Stok</span>
                    </a>
                </li> --}}
                <li>
                    <a href="{{ route('laporan') }}" class="waves-effect">
                        <i class="bx bxs-component"></i>
                        <span key="t-laporan">laporan</span>
                    </a>
                </li>
                <li class="menu-title" key="t-transactions">Form</li>
                <li>
                    <a href="{{ route('pengiriman-gudang-utama.indexKRMSKM') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-gudang">Proses Permintaan</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('penerimaan-supplier.create') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-pemesanan">Penerimaan Supplier</span>
                    </a>
                </li>
                {{-- <li>
                    <a href="{{ route('return-barang') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-return-barang">Return Barang</span>
                    </a>
                </li> --}}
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
                    <a href="{{ route('penjualan.createINV') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-penjualan">Invoice</span>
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
                    <a href="{{ route('penjualan.indexHistoryINV') }}" class="waves-effect">
                        <i class="bx bx-task"></i>
                        <span key="t-penjualan">Invoice</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('penerimaan-supplier.indexHistory') }}" class="waves-effect">
                        <i class="bx bx-task"></i>
                        <span key="t-penerimaan-supplier">Penerimaan Supplier</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('pengiriman-gudang-utama.indexHistory') }}" class="waves-effect">
                        <i class="bx bx-task"></i>
                        <span key="t-kirim">Proses Permintaan</span>
                    </a>
                </li>
                @endif

                @if ($user->role == 'skm' || $user->role == 'devi2')
                <li class="menu-title" key="t-menu">Menu</li>
                <li>
                    <a href="{{ route('dashboard') }}">
                        <i class="bx bx-home-circle"></i>
                        <span key="t-dashboards">Welcome</span>
                    </a>
                </li>

                {{-- <li class="menu-title" key="t-apps">Laporan</li>
                <li>
                    <a href="{{ route('stok') }}" class="waves-effect">
                        <i class="bx bxs-component"></i>
                        <span key="t-stok-skm">Stok</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('stok') }}" class="waves-effect">
                        <i class="bx bxs-component"></i>
                        <span key="t-mutasi">Mutasi</span>
                    </a>
                </li> --}}
                <li>
                    <a href="{{ route('laporan') }}" class="waves-effect">
                        <i class="bx bxs-component"></i>
                        <span key="t-laporan">laporan</span>
                    </a>
                </li>
                <li class="menu-title" key="t-transactions">Form</li>
                <li>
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
                </li>
                <li>
                    <a href="{{ route('pemakaian-sparepart.create') }}" class="waves-effect">
                        <i class="bx bx-cog"></i>
                        <span key="t-user">Pemakaian Sparepart</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('pengiriman-batangan.create') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-kirim-btg">Kirim Batangan</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('pengiriman-bjsk.create') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-kirim-bjsk">Kirim BJSK</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('pengiriman-skm.createKRMMSN') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-kirim-msn">Kirim ke Mesin</span>
                    </a>
                </li>
                {{-- <li>
                    <a href="{{ route('return-barang') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-return">Return Barang</span>
                    </a>
                </li> --}}

                <li>
                    <a href="{{ route('kinerja-hari') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-kinerja">Rencana Produksi</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('log-produksi.create') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-kinerja">LogBook Produksi</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('closing-mesin') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-kinerja">Closing Mesin</span>
                    </a>
                </li>

                <li class="menu-title" key="t-history">Riwayat</li>
                <li>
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
                </li>
                <li>
                    <a href="{{ route('pemakaian-sparepart.indexHistory') }}" class="waves-effect">
                        <i class="bx bx-task"></i>
                        <span key="t-history-sparepart">Pemakaian Sparepart</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('pengiriman-skm.indexKRMMSN') }}" class=" waves-effect">
                        <i class="bx bx-task"></i>
                        <span key="t-kirim-msn">Kirim ke Mesin</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('pengiriman-batangan.indexBTG') }}" class=" waves-effect">
                        <i class="bx bx-task"></i>
                        <span key="t-terima">Kirim Batangan</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('pengiriman-bjsk.indexBJSK') }}" class=" waves-effect">
                        <i class="bx bx-task"></i>
                        <span key="t-terima">Kirim BJSK</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('log-produksi.indexHistory') }}" class=" waves-effect">
                        <i class="bx bx-task"></i>
                        <span key="t-terima">LogBook Produksi</span>
                    </a>
                </li>
                @endif

                @if ($user->role == 'mkr1' || $user->role == 'mkr2')
                <li class="menu-title" key="t-menu">Menu</li>
                <li>
                    <a href="{{ route('dashboard') }}">
                        <i class="bx bx-home-circle"></i>
                        <span key="t-dashboards">Welcome</span>
                    </a>
                </li>
                <li class="menu-title" key="t-apps">Laporan</li>
                <li>
                    <a href="{{ route('mutasi-stok') }}" class="waves-effect">
                        <i class="bx bxs-component"></i>
                        <span key="t-mutasi-stok">Mutasi Stok</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('stok') }}" class="waves-effect">
                        <i class="bx bxs-component"></i>
                        <span key="t-stok">Stok</span>
                    </a>
                </li>

                <li class="menu-title" key="t-transactions">Form</li>
                <li>
                    <a href="{{ route('pengiriman-batangan.create') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-kirim-btg">Kirim Batangan</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('pengiriman-bjsk.create') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-kirim-bjsk">Kirim BJSK</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('closing-mesin') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-kinerja">Closing Mesin</span>
                    </a>
                </li>

                <li class="menu-title" key="t-riwayat">Riwayat</li>
                <li>
                    <a href="{{ route('pengiriman-batangan.indexBTG') }}" class=" waves-effect">
                        <i class="bx bx-task"></i>
                        <span key="t-terima">Kirim Batangan</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('pengiriman-bjsk.indexBJSK') }}" class=" waves-effect">
                        <i class="bx bx-task"></i>
                        <span key="t-terima">Kirim BJSK</span>
                    </a>
                </li>
                @endif


                @if ($user->role == 'hlp1' || $user->role == 'hlp2' || $user->role == 'hlp3' || $user->role == 'hlp4')
                <li class="menu-title" key="t-menu">Menu</li>
                <li>
                    <a href="{{ route('dashboard') }}">
                        <i class="bx bx-home-circle"></i>
                        <span key="t-dashboards">Welcome</span>
                    </a>
                </li>
                <li class="menu-title" key="t-transactions">Form</li>
                <li>
                    <a href="{{ route('pengiriman-batangan.create') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-kirim-btg">Kirim Batangan</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('pengiriman-bjsk.create') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-kirim-bjsk">Kirim BJSK</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('closing-mesin') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-kinerja">Closing Mesin</span>
                    </a>
                </li>

                <li class="menu-title" key="t-riwayat">Riwayat</li>
                <li>
                    <a href="{{ route('pengiriman-batangan.indexBTG') }}" class=" waves-effect">
                        <i class="bx bx-task"></i>
                        <span key="t-terima">Kirim Batangan</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('pengiriman-bjsk.indexBJSK') }}" class=" waves-effect">
                        <i class="bx bx-task"></i>
                        <span key="t-terima">Kirim BJSK</span>
                    </a>
                </li>
                @endif

                @if ($user->role == 'pgws1' || $user->role == 'pgws2' || $user->role == 'pgws3')
                <li>
                    <a href="{{ route('dashboard') }}">
                        <i class="bx bx-home-circle"></i>
                        <span key="t-dashboards">Welcome</span>
                    </a>
                </li>

                <li class="menu-title" key="t-form">Form</li>
                <li>
                    <a href="{{ route('log-produksi.create') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-kinerja">LogBook Produksi</span>
                    </a>
                </li>
                <li class="menu-title" key="t-history">Riwayat</li>
                <li>
                    <a href="{{ route('log-produksi.indexHistory') }}" class=" waves-effect">
                        <i class="bx bx-task"></i>
                        <span key="t-terima">LogBook Produksi</span>
                    </a>
                </li>
                @endif

                @if ($user->role == 'gdb1')
                <li>
                    <a href="{{ route('dashboard') }}">
                        <i class="bx bx-home-circle"></i>
                        <span key="t-dashboards">Welcome</span>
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
                    <a href="{{ route('penerimaan-supplier.create') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-pemesanan">Penerimaan Supplier</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('pengiriman-gudang-utama.indexKRMSKM') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-gudang">Proses Permintaan</span>
                    </a>
                </li>
                <li class="menu-title" key="t-history">Riwayat</li>
                <li>
                    <a href="{{ route('penerimaan-supplier.indexHistory') }}" class="waves-effect">
                        <i class="bx bx-task"></i>
                        <span key="t-penerimaan-supplier">Penerimaan Supplier</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('pengiriman-gudang-utama.indexHistory') }}" class="waves-effect">
                        <i class="bx bx-task"></i>
                        <span key="t-kirim">Proses Permintaan</span>
                    </a>
                </li>
                @endif

                @if ($user->role == 'gbj1')
                <li>
                    <a href="{{ route('dashboard') }}">
                        <i class="bx bx-home-circle"></i>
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
                    <a href="{{ route('penjualan.createSJ') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-penjualan">Surat Jalan</span>
                    </a>
                </li>
                <li class="menu-title" key="t-history">Riwayat</li>
                <li>
                    <a href="{{ route('penjualan.indexHistorySJ') }}" class="waves-effect">
                        <i class="bx bx-task"></i>
                        <span key="t-penjualan">Surat Jalan</span>
                    </a>
                </li>
                @endif

                @if ($user->role == 'skm1')
                <li>
                    <a href="{{ route('dashboard') }}">
                        <i class="bx bx-home-circle"></i>
                        <span key="t-dashboards">Welcome</span>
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
                    <a href="{{ route('pengiriman-skm.createKRMMSN') }}" class="waves-effect">
                        <i class="bx bxs-file-plus"></i>
                        <span key="t-kirim-msn">Kirim ke Mesin</span>
                    </a>
                </li>
                <li class="menu-title" key="t-history">Riwayat</li>
                <li>
                    <a href="{{ route('pengiriman-skm.indexKRMMSN') }}" class=" waves-effect">
                        <i class="bx bx-task"></i>
                        <span key="t-kirim-msn">Kirim ke Mesin</span>
                    </a>
                </li>
                @endif

                @if ($user->role == 'Acc1')
                <li>
                    <a href="{{ route('dashboard') }}">
                        <i class="bx bx-home-circle"></i>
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
                        <i class="bx bx-home-circle"></i>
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
                @endif

                @if ($user->role == 'spr1')
                <li>
                    <a href="{{ route('dashboard') }}">
                        <i class="bx bx-home-circle"></i>
                        <span key="t-dashboards">Welcome</span>
                    </a>
                </li>
                <li class="menu-title" key="t-apps">Form</li>
                <li>
                    <a href="{{ route('pemakaian-sparepart.create') }}" class="waves-effect">
                        <i class="bx bx-cog"></i>
                        <span key="t-user">Pemakaian Sparepart</span>
                    </a>
                </li>
                <li class="menu-title" key="t-history">Riwayat</li>
                <li>
                    <a href="{{ route('pemakaian-sparepart.indexHistory') }}" class="waves-effect">
                        <i class="bx bx-task"></i>
                        <span key="t-history-sparepart">Pemakaian Sparepart</span>
                    </a>
                </li>
                @endif
                @endif
            </ul>
        </div>
        <!-- Sidebar -->
    </div>
</div>
