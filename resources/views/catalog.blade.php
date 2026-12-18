<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Waspada Farm | Katalog Hewan Qurban</title>
    @if(is_file(public_path('logo.webp')))<link rel="icon" href="{{ asset('logo.webp') }}">@endif
    <link rel="stylesheet" href="{{ asset('wf-theme.css') }}">
    <link rel="stylesheet" href="{{ asset('wf-beranda.css') }}">
</head>
<body>
@php
    $role = auth()->user()?->role;
    // Legacy demo categories remain available to the owner for viewing old orders.
    $categories = $categories->reject(fn ($item) =>
        preg_match('/^Kategori [1-5]$/', $item->name)
        && (int) $item->price === 1000000 + ((int) substr($item->name, -1) * 250000)
        && abs((float) $item->min_weight - (10 + (int) substr($item->name, -1) * 5)) < 0.001
    );
    $packagePhoto = static function ($item) {
        if ($item->photo) {
            return $item->photo;
        }

        return asset(str_starts_with(mb_strtolower($item->name), 'domba')
            ? 'wf-domba-foto.webp'
            : 'wf-kambing-foto.webp');
    };
    $q = request('q');
    $q = is_string($q) ? mb_substr(trim($q), 0, 100) : '';
    $selected = request('kategori');
    $selected = is_string($selected) && ctype_digit($selected) ? (int) $selected : null;
    $results = $categories->filter(function ($item) use ($q, $selected) {
        return (!$selected || (int) $item->id === $selected)
            && ($q === '' || mb_stripos($item->name, $q) !== false);
    });
@endphp
@include('partials.navigation')
<main>
    <section class="hero" aria-labelledby="hero-title">
        <img class="hero-photo" src="{{ asset('wf-kambing-foto.webp') }}" alt="" fetchpriority="high">
        <div class="wrap hero-content">
            <h1 id="hero-title">Temukan hewan qurban pilihanmu</h1>
            <p>Cari berdasarkan kategori berat, lalu pesan online atau datang ke kandang.</p>
            <form class="search" action="{{ url('/katalog') }}#katalog" method="get" role="search">
                <label class="sr-only" for="pilih-kategori">Kategori berat</label>
                <select id="pilih-kategori" name="kategori">
                    <option value="">Semua kategori</option>
                    @foreach($categories as $item)
                        <option value="{{ $item->id }}" @selected($selected === (int) $item->id)>{{ $item->name }}</option>
                    @endforeach
                </select>
                <label class="sr-only" for="cari-kategori">Nama kategori</label>
                <input id="cari-kategori" type="search" name="q" value="{{ $q }}" maxlength="100" placeholder="Cari nama kategori…">
                <button class="btn solid">Cari <span aria-hidden="true">↗</span></button>
            </form>
        </div>
        <span class="hero-credit">Foto ilustrasi · Enes Beydilli</span>
    </section>
    <section class="category-section" id="kategori">
        <div class="wrap">
            <h2>Paket Qurban 1447 H / 2026</h2>
            <div class="category-grid">
                @forelse($categories as $item)
                    <a class="weight-card" href="{{ url('/katalog').'?kategori='.$item->id.'#katalog' }}"
                        @if($selected === (int) $item->id) aria-current="true" @endif>
                        <img class="weight-photo" src="{{ $packagePhoto($item) }}" alt="" loading="lazy">
                        <span class="weight">{{ $item->min_weight }}–{{ $item->max_weight }} <small>kg</small></span>
                        <strong>{{ $item->name }}</strong>
                        <span class="category-link">Lihat kategori <span aria-hidden="true">→</span></span>
                    </a>
                @empty
                    <div class="empty">Kategori belum tersedia.
                        @if($role === 'owner') <a href="{{ url('/owner/stok') }}">Tambah kategori</a> @endif
                    </div>
                @endforelse
            </div>
            <div class="arjuna">
                <div><strong>Paket Arjuna</strong><p>Kambing dan domba tersedia melalui konsultasi. Hubungi Waspada Farm untuk berat, harga, dan ketersediaan.</p></div>
                <a class="btn outline" href="https://wa.me/6282218182119">Tanya paket Arjuna</a>
            </div>
        </div>
    </section>
    @if($categories->isNotEmpty())
        <section class="wrap catalog" id="katalog">
            <div class="section-head">
                <div><h2>{{ $q !== '' || $selected ? 'Hasil pencarian' : 'Katalog hewan qurban' }}</h2>
                <p>Pilihan kambing dan domba mengacu pada daftar harga Qurban 1447 H / 2026 dari Waspada Farm. Foto paket bersifat ilustrasi. Konfirmasi harga dan ketersediaan saat memesan.</p></div>
                @if($q !== '' || $selected)<a class="btn outline" href="{{ url('/katalog') }}#katalog">Lihat semua</a>@endif
            </div>
            <div class="catalog-grid">
                @forelse($results as $item)
                    <article class="listing">
                        <img src="{{ $packagePhoto($item) }}" alt="Foto ilustrasi {{ $item->name }}" loading="lazy">
                        <div class="listing-body">
                            <h3>{{ $item->name }}</h3>
                            <p>{{ $item->min_weight }}–{{ $item->max_weight }} kg</p>
                            <strong>Rp {{ number_format($item->price, 0, ',', '.') }} <small>/ ekor</small></strong>
                            @if(!$role || $role === 'buyer')
                                <a class="btn outline" href="{{ url('/ajukan').'?kategori='.$item->id }}">Pesan kategori</a>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="empty">Tidak ada kategori yang cocok. Coba kata kunci lain atau pilih Semua kategori.</div>
                @endforelse
            </div>
        </section>
    @else
        <div id="katalog"></div>
    @endif
    <section class="guide" id="cara-pesan">
        <div class="wrap">
            <h2>Cara pesan</h2>
            <ol>
                <li>Masuk, pilih kategori dan jumlah, lalu ajukan pesanan.</li>
                <li>Tunggu owner mengonfirmasi stok, harga, dan batas bayar.</li>
                <li>Bayar sesuai rincian dan konfirmasi saat hewan diterima.</li>
            </ol>
            <p>Ingin memilih hewan sendiri? Datang langsung ke kandang.</p>
        </div>
    </section>
</main>
<footer class="wrap footer">
    <span>Waspada Farm · Cibinong</span>
    <span class="photo-credits">
        <a href="https://www.pexels.com/photo/goats-grazing-in-a-lush-green-pasture-30278754/">Foto kambing · Enes Beydilli</a>
        <a href="https://www.pexels.com/photo/white-and-brown-sheep-3384229/">Foto domba · Bob Ward</a>
    </span>
</footer>
</body>
</html>
