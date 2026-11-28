{{-- Sidebar mulai tertutup (hanya ikon). Tombol mengambang terletak di tepi kanan. --}}
<aside class="side" id="appSidebar" aria-label="Navigasi utama">
    <div class="side-inner">
        <nav class="sidebar-nav" aria-label="Menu aplikasi">
            <a href="{{ Route::has('lot-numbers.index') ? route('lot-numbers.index') : url('/') }}"
               class="nav-item {{ request()->routeIs('lot-numbers.*') ? 'active' : '' }}"
               title="Lot Number Generator" aria-label="Lot Number Generator"
               @if(request()->routeIs('lot-numbers.*')) aria-current="page" @endif>
                <i data-lucide="layout-dashboard" aria-hidden="true"></i>
                <span class="nav-label">Lot Number Generator</span>
            </a>
            @if(Route::has('ops.job-orders.index'))
                <a href="{{ route('ops.job-orders.index') }}" class="nav-item {{ request()->routeIs('ops.job-orders.*') ? 'active' : '' }}" title="Job Orders" aria-label="Job Orders">
                    <i data-lucide="clipboard-list" aria-hidden="true"></i><span class="nav-label">Job Orders</span>
                </a>
            @endif
            @if(Route::has('ops.suppliers.index'))
                <a href="{{ route('ops.suppliers.index') }}" class="nav-item {{ request()->routeIs('ops.suppliers.*') ? 'active' : '' }}" title="Suppliers" aria-label="Suppliers">
                    <i data-lucide="truck" aria-hidden="true"></i><span class="nav-label">Suppliers</span>
                </a>
            @endif
        </nav>
    </div>
    <button type="button" id="sidebarToggle" class="sidebar-float-toggle" aria-controls="appSidebar" aria-expanded="false" aria-label="Buka sidebar" title="Buka/tutup sidebar">
        <i data-lucide="chevron-right" aria-hidden="true"></i>
    </button>
</aside>
