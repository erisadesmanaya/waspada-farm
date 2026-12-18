<header class="site-header">
    <div class="utility">
        <div class="wrap utility-inner">
            <span>Waspada Farm · Cibinong, Jawa Barat</span>
            <a href="{{ url('/#cara-pesan') }}">Panduan pemesanan</a>
        </div>
    </div>
    <nav class="wrap nav" aria-label="Navigasi utama">
        <a class="brand" href="{{ url('/') }}">
            @if(is_file(public_path('logo.webp')))<img src="{{ asset('logo.webp') }}" width="42" height="42" alt="">@else<span class="brand-mark" aria-hidden="true">WF</span>@endif
            <span>Waspada Farm</span>
        </a>
        <div class="nav-links">
            <a href="{{ url('/') }}" @if(request()->is('/')) aria-current="page" @endif>Beranda</a>
            <a href="{{ url('/katalog') }}#kategori" @if(request()->is('katalog')) aria-current="page" @endif>Katalog</a>
            @if($role === 'buyer')
                <a href="{{ url('/buyer/dashboard') }}" @if(request()->is('buyer/dashboard')) aria-current="page" @endif>Dashboard</a>
            @elseif(!$role)
                <a href="{{ url('/pesanan') }}" @if(request()->is('pesanan', 'pesanan/*')) aria-current="page" @endif>Pesanan Saya</a>
            @else
                <a href="{{ url('/panel') }}">Panel {{ $role === 'owner' ? 'Owner' : 'Driver' }}</a>
            @endif
        </div>
        <div class="account">
            @auth
                <form method="post" action="{{ url('/keluar') }}">@csrf<button class="btn outline">Keluar</button></form>
            @else
                <a href="{{ url('/masuk') }}" @if(request()->is('masuk', 'driver/masuk')) aria-current="page" @endif>Masuk</a>
                <a class="btn outline" href="{{ url('/daftar') }}" @if(request()->is('daftar')) aria-current="page" @endif>Daftar</a>
            @endauth
        </div>
    </nav>
</header>
