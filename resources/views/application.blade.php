@extends('layout')
@section('content')
<h1>{{ $direct ? 'Penjualan Langsung' : 'Ajukan Pesanan Online' }}</h1>
<div class="grid two">
    <form class="card" method="post" action="{{ url($direct ? '/owner/penjualan' : '/ajukan') }}">@csrf
        <h2>{{ $direct ? 'Catat Penjualan di Kandang' : 'Detail Pesanan' }}</h2>
        <label>Kategori berat<select name="category_id" required>
            <option value="">Pilih kategori</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', request('kategori')) == $category->id)>{{ $category->name }} · {{ $category->min_weight }}–{{ $category->max_weight }} kg</option>
            @endforeach
        </select></label>
        <label>Jumlah kambing<input type="number" name="qty" min="1" max="100" value="{{ old('qty', 1) }}" required></label>
        @if($direct)
            <label>Penanda fisik<select name="tags[]" multiple required>
                @foreach($tags as $tag)<option>{{ $tag }}</option>@endforeach
            </select></label>
            <label>Total harga disepakati (Rp)<input type="number" name="subtotal" min="1" required></label>
            <label>Nominal dibayar (Rp)<input type="number" name="amount" min="0" value="0" required></label>
            <label>Metode pembayaran<select name="payment_method"><option>Tunai</option><option>Transfer</option></select></label>
            <label><input type="checkbox" name="cash_allowed" value="1"> Pelunasan tunai melalui driver disepakati</label>
        @endif
        <label>Cara penyerahan<select name="method">
            <option value="ambil" @selected(old('method') === 'ambil')>{{ $direct ? 'Dibawa langsung' : 'Ambil di kandang' }}</option>
            <option value="dikirim" @selected(old('method') === 'dikirim')>Dikirim ke alamat</option>
            @if($direct)<option value="dititipkan" @selected(old('method') === 'dititipkan')>Dititipkan</option>@endif
        </select></label>
        <label>Nama penerima / pemesan<input name="name" required value="{{ old('name', $direct ? '' : auth()->user()->name) }}"></label>
        <label>No. telepon<input name="phone" type="tel" required value="{{ old('phone', $direct ? '' : auth()->user()->phone) }}"></label>
        <label>Alamat (jika dikirim)<textarea name="address">{{ old('address') }}</textarea></label>
        <label>Catatan (opsional)<textarea name="note">{{ old('note') }}</textarea></label>
        @unless($direct)
            <label><input name="illustration_accepted" type="checkbox" value="1" required> Saya menyetujui bahwa foto katalog hanya ilustrasi dan Waspada Farm memilih kambing sesuai kategori.</label>
        @endunless
        <button>{{ $direct ? 'Simpan Transaksi' : 'Ajukan Pesanan' }}</button>
    </form>
    <aside class="card">
        <h2>{{ $direct ? 'Ketersediaan' : 'Ringkasan' }}</h2>
        @if($direct)
            <p>Pilih penanda yang tersedia pada kategori yang sama. Jumlah penanda harus sesuai jumlah kambing.</p>
        @else
            @php($selected = $categories->firstWhere('id', old('category_id', request('kategori'))))
            @if($selected)<p>{{ $selected->name }} · Rp {{ number_format($selected->price, 0, ',', '.') }} per ekor</p>@endif
            <p>Owner memeriksa ketersediaan dan menetapkan total harga setelah pengajuan dikirim.</p>
        @endif
    </aside>
</div>
@endsection
