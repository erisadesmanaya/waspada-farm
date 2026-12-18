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
    $localPhoto = static function ($file) {
        return is_file(public_path($file)) ? asset($file) : null;
    };
    $packagePhoto = static function ($item) use ($localPhoto) {
        return $item->photo ?: $localPhoto(str_starts_with(mb_strtolower($item->name), 'domba')
            ? 'wf-domba-foto.webp'
            : 'wf-kambing-foto.webp');
    };
    $heroPhoto = $localPhoto('wf-kambing-foto.webp');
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
        <div class="wrap hero-inner">
            <div class="hero-content">
                <p class="eyebrow">Qurban 1447 H / 2026</p>
                <h1 id="hero-title">Pilih hewan<br>qurban Anda.</h1>
                <p>Temukan kambing dan domba berdasarkan kategori berat. Pesan online atau pilih langsung di kandang Waspada Farm, Cibinong.</p>
                <div class="hero-actions">
                    <a class="btn solid" href="#katalog">Lihat katalog <span aria-hidden="true">↓</span></a>
                    <a class="hero-link" href="#cara-pesan">Cara pesan</a>
                </div>
            </div>
            @if($heroPhoto)
                <figure class="hero-media">
                    <img src="{{ $heroPhoto }}" alt="Kambing di padang rumput" fetchpriority="high">
                    <figcaption>Foto ilustrasi</figcaption>
                </figure>
            @endif
        </div>
    </section>
    <section class="wrap catalog" id="katalog" aria-labelledby="judul-katalog">
        <div class="section-head" id="kategori">
            <div>
                <h2 id="judul-katalog">{{ $q !== '' || $selected ? 'Hasil pencarian' : 'Katalog hewan qurban' }}</h2>
                <p>Harga dan ketersediaan dikonfirmasi oleh Waspada Farm setelah pengajuan.</p>
            </div>
            @if($q !== '' || $selected)
                <a class="btn outline" href="{{ url('/katalog') }}#katalog">Atur ulang filter</a>
            @endif
        </div>
        @if($categories->isNotEmpty())
            <form class="search" action="{{ url('/katalog') }}#katalog" method="get" role="search">
                <label for="cari-kategori">Nama paket
                    <input id="cari-kategori" type="search" name="q" value="{{ $q }}" maxlength="100" placeholder="Contoh: Kambing Nakula">
                </label>
                <label for="pilih-kategori">Kategori berat
                    <select id="pilih-kategori" name="kategori">
                        <option value="">Semua kategori</option>
                        @foreach($categories as $item)
                            <option value="{{ $item->id }}" @selected($selected === (int) $item->id)>{{ $item->name }} · {{ $item->min_weight }}–{{ $item->max_weight }} kg</option>
                        @endforeach
                    </select>
                </label>
                <button class="btn solid">Cari paket</button>
            </form>
            <div class="catalog-grid">
                @forelse($results as $item)
                    <article class="listing">
                        @if($photo = $packagePhoto($item))<img src="{{ $photo }}" alt="Foto ilustrasi {{ $item->name }}" loading="lazy">@endif
                        <div class="listing-body">
                            <h3>{{ $item->name }}</h3>
                            <div class="listing-meta">
                                <span>{{ $item->min_weight }}–{{ $item->max_weight }} kg</span>
                                <span class="stock @if(!$item->available_stock) stock-empty @endif">Stok {{ $item->available_stock }} ekor</span>
                            </div>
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
        @else
            <div class="empty">Kategori belum tersedia.
                @if($role === 'owner') <a href="{{ url('/owner/stok') }}">Tambah kategori</a> @endif
            </div>
        @endif
        <div class="arjuna">
            <div><h3>Paket Arjuna</h3><p>Konsultasikan berat, harga, dan ketersediaan kambing atau domba.</p></div>
            <a class="btn outline" href="https://wa.me/6282218182119">Tanya via WhatsApp</a>
        </div>
    </section>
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
