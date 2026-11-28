<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Operations') · SUPA</title>
    {{-- Simpan kedua gambar dengan nama logo.png dan favicon.png di resources/images/ --}}
    <link rel="icon" type="image/png" href="{{ Vite::asset('resources/images/favicon.png') }}">
    @vite(['resources/css/supa.css', 'resources/js/supa.js', 'resources/images/logo.png', 'resources/images/favicon.png'])
    @stack('styles')
</head>
<body>
<div class="shell" id="appShell">
    @include('partials.supa-navbar')
    @include('partials.supa-sidebar')
    <div class="mobile-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>
    <div class="page-area">
        <main class="page-main" id="mainContent" style="padding: 16px 16px 0 16px;">
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
