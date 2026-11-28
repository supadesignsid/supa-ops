<header class="topbar" role="banner">
    <button type="button" id="mobileSidebarToggle" class="mobile-sidebar-toggle" aria-controls="appSidebar" aria-expanded="false" aria-label="Buka sidebar">
        <i data-lucide="menu" aria-hidden="true"></i>
    </button>
    <a class="topbar-company" href="{{ Route::has('lot-numbers.index') ? route('lot-numbers.index') : url('/') }}" aria-label="PT SUPA SURYA NIAGA - Beranda">
        <img class="topbar-logo" src="{{ Vite::asset('resources/images/logo.png') }}" alt="Logo SUPA">
        <span class="topbar-company-copy">
            <strong>PT SUPA SURYA NIAGA</strong>
            <small>Sales, Pricing &amp; Quotation System</small>
        </span>
    </a>
    <div class="topbar-trailing">
        <span class="topbar-name">{{ auth()->user()?->name ?? 'User' }}</span>
        <div class="avatar" title="Signed-in user">{{ strtoupper(mb_substr(auth()->user()?->name ?? 'U', 0, 1)) }}</div>
    </div>
</header>
