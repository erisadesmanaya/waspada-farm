<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Waspada Farm')</title>
    @if(is_file(public_path('logo.webp')))<link rel="icon" href="{{ asset('logo.webp') }}">@endif
    <link rel="stylesheet" href="{{ asset('wf-theme.css') }}">
    <link rel="stylesheet" href="{{ asset('farm.css') }}">
    @stack('styles')
</head>
<body class="workspace-page">
@php
$role = auth()->user()?->role;
$links = match ($role) {
    'owner' => ['dashboard'=>'Dashboard','stok'=>'Kategori & Stok','pengajuan'=>'Pengajuan Pesanan','penjualan'=>'Penjualan Langsung','pengiriman'=>'Penugasan Pengiriman','setoran'=>'Setoran Driver'],
    'driver' => ['dashboard'=>'Dashboard','tugas'=>'Tugas Pengiriman','setoran'=>'Setoran Tunai'],
    'buyer' => ['dashboard'=>'Dashboard','pesanan'=>'Pesanan Saya'],
    default => [],
};
@endphp
@if($links)
    <a class="skip-link" href="#panel-content">Langsung ke konten</a>
    <div class="panel-shell">
        <aside class="panel-sidebar">
            <a class="panel-brand" href="{{ url('/panel') }}">
                @if(is_file(public_path('logo.webp')))<img src="{{ asset('logo.webp') }}" width="40" height="40" alt="">@endif
                <span>Waspada Farm<small>{{ ['owner'=>'Panel Owner', 'buyer'=>'Panel Pembeli', 'driver'=>'Panel Driver'][$role] }}</small></span>
            </a>
            <details class="panel-menu" open>
                <summary>Menu panel</summary>
                <nav aria-label="Menu panel">
                    @foreach($links as $path => $label)
                        @php($menuUrl = $role === 'buyer' && $path === 'pesanan' ? 'pesanan' : "$role/$path")
                        <a @if(request()->is($menuUrl, "$menuUrl/*") || ($role === 'buyer' && $path === 'pesanan' && request()->is('ajukan'))) aria-current="page" @endif href="{{ url($menuUrl) }}">{{ $label }}</a>
                    @endforeach
                </nav>
            </details>
            <a class="panel-catalog" href="{{ url('/katalog') }}">Lihat katalog <span aria-hidden="true">↗</span></a>
        </aside>
        <div class="panel-main">
            <header class="panel-topbar">
                <span class="panel-user">{{ auth()->user()->name }}</span>
                <form method="post" action="{{ url('/keluar') }}">@csrf<button class="button soft">Keluar</button></form>
            </header>
            <main class="panel-workspace" id="panel-content">
@else
    @include('partials.navigation')
    <main class="wrap workspace">
@endif
    <section class="workspace-content">
        @if(session('message'))<div class="alert" role="status">{{ session('message') }}</div>@endif
        @if($errors->any())
            <div class="alert error" role="alert">
                @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif
        @yield('content')
    </section>
    </main>
@if($links)
        </div>
    </div>
@else
    <footer class="wrap footer"><span>Waspada Farm · Cibinong</span><a href="{{ url('/katalog') }}">Lihat katalog</a></footer>
@endif
</body>
</html>
