@extends('layout')
@section('content')
<h1>{{ $direct ? 'Penjualan Langsung' : 'Ajukan Pesanan Online' }}</h1>
<div class="grid two">
    <form class="card" data-order-form method="post" action="{{ url($direct ? '/owner/penjualan' : '/ajukan') }}">@csrf
        <h2>{{ $direct ? 'Catat Penjualan di Kandang' : 'Detail Pesanan' }}</h2>
        <label>Kategori berat<select name="category_id" required>
            <option value="">Pilih kategori</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', request('kategori')) == $category->id)>{{ $category->name }} · {{ $category->min_weight }}–{{ $category->max_weight }} kg{{ $direct ? '' : ' · Stok tercatat '.$category->available_stock }}</option>
            @endforeach
        </select></label>
        <label>Jumlah hewan<input type="number" name="qty" min="1" max="100" value="{{ old('qty', 1) }}" required></label>
        @if($direct)
            @include('shared.tag-options', ['tagOptions' => $tags])
            <label>Total harga disepakati (Rp)<input type="number" name="subtotal" min="1" max="999999999" value="{{ old('subtotal') }}" required></label>
            <label data-delivery-field>Biaya kirim (Rp)<input type="number" name="shipping" min="0" max="999999999" value="{{ old('shipping', 0) }}"></label>
            <label>Nominal dibayar (Rp)<input type="number" name="amount" min="0" max="999999999" value="{{ old('amount', 0) }}" required></label>
            <label>Metode pembayaran<select name="payment_method">
                <option @selected(old('payment_method') === 'Tunai')>Tunai</option>
                <option @selected(old('payment_method') === 'Transfer')>Transfer</option>
            </select></label>
            <label data-delivery-field><input type="checkbox" name="cash_allowed" value="1" @checked(old('cash_allowed'))> Pelunasan tunai melalui driver disepakati</label>
        @endif
        <label>Cara penyerahan<select name="method">
            <option value="ambil" @selected(old('method') === 'ambil')>{{ $direct ? 'Dibawa langsung' : 'Ambil di kandang' }}</option>
            <option value="dikirim" @selected(old('method') === 'dikirim')>Dikirim ke alamat</option>
            @if($direct)<option value="dititipkan" @selected(old('method') === 'dititipkan')>Dititipkan</option>@endif
        </select></label>
        <label>Nama penerima / pemesan<input name="name" maxlength="100" required value="{{ old('name', $direct ? '' : auth()->user()->name) }}"></label>
        <label>No. telepon<input name="phone" type="tel" maxlength="30" required value="{{ old('phone', $direct ? '' : auth()->user()->phone) }}"></label>
        <label data-delivery-field>Alamat pengiriman<textarea name="address" maxlength="500">{{ old('address') }}</textarea></label>
        <label>Catatan (opsional)<textarea name="note" maxlength="500">{{ old('note') }}</textarea></label>
        @unless($direct)
            <label><input name="illustration_accepted" type="checkbox" value="1" @checked(old('illustration_accepted')) required> Saya menyetujui bahwa foto katalog hanya ilustrasi dan Waspada Farm memilih hewan sesuai kategori.</label>
        @endunless
        <button>{{ $direct ? 'Simpan Transaksi' : 'Ajukan Pesanan' }}</button>
    </form>
    <aside class="card">
        <h2>{{ $direct ? 'Ketersediaan' : 'Ringkasan' }}</h2>
        @if($direct)
            <p>Pilih penanda yang tersedia pada kategori yang sama. Jumlah penanda harus sesuai jumlah hewan.</p>
        @else
            @php($selected = $categories->firstWhere('id', old('category_id', request('kategori'))))
            @if($selected)<p>{{ $selected->name }} · Rp {{ number_format($selected->price, 0, ',', '.') }} per ekor</p>@endif
            <p>Owner memeriksa ketersediaan dan menetapkan total harga setelah pengajuan dikirim.</p>
        @endif
    </aside>
</div>
@if($direct)
    <section class="card data-card">
        <h2>Riwayat penjualan di kandang</h2>
        @include('shared.table-filter', ['filterLabel' => 'Filter riwayat penjualan'])
        <div class="table-scroll"><table>
            <thead><tr><th>Pesanan</th><th>Tanggal</th><th>Penerima</th><th>Status</th><th>Sisa tagihan</th></tr></thead>
            <tbody>
                @forelse($orders as $sale)
                    <tr>
                        <td><a href="{{ url('/pesanan/'.$sale->id) }}">{{ sprintf('WF-%04d', $sale->id) }}</a></td>
                        <td>{{ $sale->created_at }}</td><td>{{ $sale->name }}</td><td>{{ $sale->status }}</td>
                        <td>Rp {{ number_format(\App\Farm::balance($sale), 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Belum ada penjualan di kandang.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        @include('shared.table-pagination', ['items' => $orders])
    </section>
@endif
<script src="{{ asset('wf-forms.js') }}" defer></script>
@endsection
