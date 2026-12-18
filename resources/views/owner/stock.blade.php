@extends('layout')
@section('content')
<h1>Kategori dan Stok</h1>
<section class="card data-card">
<h2>Stok per kategori</h2>
@include('shared.table-filter', ['searchKey' => 'category_q', 'searchValue' => $categorySearch, 'pageKey' => 'categories_page', 'placeholder' => 'Nama kategori', 'filterLabel' => 'Filter kategori'])
<div class="table-scroll">
<table>
<thead><tr><th>Kategori</th><th>Rentang berat</th><th>Harga</th><th>Tersedia</th><th>Cadangan</th><th>Terjual belum serah</th><th>Total aktif</th></tr></thead>
<tbody>
@forelse($categoryRows as $category)
    @php($group = ($stockCounts[$category->id] ?? collect())->pluck('total', 'status'))
    <tr><td>{{ $category->name }}</td><td>{{ $category->min_weight }}–{{ $category->max_weight }} kg</td><td>Rp {{ number_format($category->price,0,',','.') }}</td>
        <td>{{ $group['Tersedia'] ?? 0 }}</td><td>{{ $group['Dicadangkan'] ?? 0 }}</td><td>{{ $group['Terjual belum serah'] ?? 0 }}</td>
        <td>{{ ($group['Tersedia'] ?? 0) + ($group['Dicadangkan'] ?? 0) + ($group['Terjual belum serah'] ?? 0) }}</td></tr>
@empty<tr><td colspan="7">Tidak ada kategori yang cocok.</td></tr>
@endforelse
</tbody>
</table></div>
@include('shared.table-pagination', ['items' => $categoryRows, 'paginationLabel' => 'Halaman kategori'])
</section>
<div class="grid two">
<section class="card">
    <h2>Kelola kategori</h2>
    @foreach($categories->concat([null]) as $category)
    @php($editing = old('form') === 'category-'.($category?->id ?? 'new'))
    <details class="card" @if($editing) open @endif><summary>{{ $category ? 'Ubah '.$category->name : 'Tambah kategori' }}</summary>
    <form method="post" action="{{ url('/owner/kategori'.($category ? '/'.$category->id : '')) }}">@csrf
        <input type="hidden" name="form" value="category-{{ $category?->id ?? 'new' }}">
        <label>Nama kategori<input name="name" maxlength="100" required value="{{ $editing ? old('name') : $category?->name }}"></label>
        <label>Berat minimum (kg)<input type="number" step="0.01" min="0" name="min_weight" required value="{{ $editing ? old('min_weight') : $category?->min_weight }}"></label>
        <label>Berat maksimum (kg)<input type="number" step="0.01" min="0" name="max_weight" required value="{{ $editing ? old('max_weight') : $category?->max_weight }}"></label>
        <label>Harga per ekor (Rp)<input type="number" min="1" name="price" required value="{{ $editing ? old('price') : $category?->price }}"></label>
        <label>URL foto ilustrasi<input type="url" name="photo" maxlength="255" value="{{ $editing ? old('photo') : $category?->photo }}"></label>
        <button>Simpan kategori</button>
    </form></details>
    @endforeach
</section>
<section>
    <form class="card" method="post" action="{{ url('/owner/stok') }}">@csrf
        <h2>Penyesuaian stok</h2>
        <input type="hidden" name="form" value="stock">
        <label>Jenis<select name="action"><option value="tambah" @selected(old('form') === 'stock' && old('action') === 'tambah')>Penambahan</option><option value="pindah" @selected(old('form') === 'stock' && old('action') === 'pindah')>Pindah kategori</option><option value="koreksi" @selected(old('form') === 'stock' && old('action') === 'koreksi')>Keluarkan dari stok</option></select></label>
        <label>Penanda fisik<input name="tag" required maxlength="64" value="{{ old('form') === 'stock' ? old('tag') : '' }}"></label>
        <label>Kategori tujuan<select name="category_id"><option value="">Pilih kategori</option>
            @foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('form') === 'stock' && old('category_id') == $category->id)>{{ $category->name }}</option>@endforeach
        </select></label>
        <label>Alasan<textarea name="reason" maxlength="500" required>{{ old('form') === 'stock' ? old('reason') : '' }}</textarea></label>
        <button>Simpan penyesuaian</button>
    </form>
</section>
</div>
<section class="card data-card">
    <h2>Riwayat penyesuaian</h2>
    @include('shared.table-filter', [
        'searchKey' => 'log_q', 'searchValue' => $logSearch, 'statusKey' => 'log_action',
        'statusValue' => $logAction, 'pageKey' => 'logs_page', 'statusLabel' => 'Jenis',
        'statusOptions' => ['tambah'=>'Penambahan', 'pindah'=>'Pindah kategori', 'koreksi'=>'Koreksi'],
        'placeholder' => 'Penanda atau alasan', 'filterLabel' => 'Filter riwayat stok',
    ])
    <div class="table-scroll"><table>
        <thead><tr><th>Waktu</th><th>Penanda</th><th>Jenis</th><th>Alasan</th></tr></thead>
        <tbody>
        @forelse($logs as $log)
            <tr><td>{{ $log->created_at }}</td><td>{{ $log->tag }}</td><td>{{ ucfirst($log->action) }}</td><td>{{ $log->reason }}</td></tr>
        @empty<tr><td colspan="4">Tidak ada penyesuaian yang cocok.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    @include('shared.table-pagination', ['items' => $logs, 'paginationLabel' => 'Halaman riwayat stok'])
</section>
@endsection
