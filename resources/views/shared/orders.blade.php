@extends('layout')
@section('content')
@php
$title = match($mode) {
    'dashboard'=>'Dashboard', 'pengajuan'=>'Pengajuan Pesanan', 'pengiriman'=>'Penugasan Pengiriman',
    'driver'=>'Tugas Pengiriman', default=>'Pesanan Saya',
};
@endphp
<h1>{{ $title }}</h1>
@yield('overview')
<section class="card data-card">
<h2>{{ match ($mode) {'dashboard'=>'Daftar pesanan', 'pengiriman'=>'Daftar pengiriman', 'driver'=>'Daftar tugas', default=>'Daftar pesanan'} }}</h2>
@include('shared.table-filter', ['statusLabel' => in_array($mode, ['driver', 'pengiriman'], true) ? 'Status pengiriman' : 'Status pesanan'])
<div class="table-scroll">
<table>
    <thead><tr><th>Nomor pesanan</th><th>{{ in_array($mode, ['driver','pengiriman'], true) ? 'Jadwal kirim' : 'Tanggal' }}</th><th>Penerima</th><th>Jumlah</th><th>Status pesanan</th><th>Pembayaran</th><th>Pengiriman</th><th>Aksi</th></tr></thead>
    <tbody>
    @forelse($orders as $o)
        <tr>
            <td>{{ sprintf('WF-%04d',$o->id) }}</td><td class="order-date">{{ in_array($mode, ['driver','pengiriman'], true) ? ($o->scheduled_at ? substr($o->scheduled_at,0,16) : 'Belum dijadwalkan') : substr($o->created_at,0,10) }}</td><td>{{ $o->name }}@if($mode === 'driver' && $o->address)<small class="cell-note">{{ $o->address }}</small>@endif</td><td>{{ $o->qty }} ekor</td>
            <td><span class="badge">{{ $o->status }}</span></td>
            <td>{{ (int) $o->paid === 0 ? 'Belum dibayar' : (\App\Farm::balance($o) === 0 ? 'Lunas' : 'Dibayar sebagian') }}</td>
            <td>{{ $o->delivery_status }}@if($mode === 'driver')<small class="cell-note">Sisa Rp {{ number_format(\App\Farm::balance($o),0,',','.') }}</small>@endif</td>
            <td><a href="{{ url('/pesanan/'.$o->id) }}">{{ $mode === 'buyer' && $o->handed_at && !$o->confirmed_at ? 'Konfirmasi penerimaan' : ($o->status === 'Ditolak' ? 'Lihat alasan' : 'Lihat rincian') }}</a></td>
        </tr>
    @empty<tr><td colspan="8">Belum ada pesanan untuk filter ini.</td></tr>@endforelse
    </tbody>
</table>
</div>
@include('shared.table-pagination', ['items' => $orders])
</section>
@endsection
