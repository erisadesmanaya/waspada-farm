@extends('layout')
@section('title', 'Dashboard Pembeli · Waspada Farm')
@section('content')
<h1>Dashboard Pembeli</h1>
@include('shared.dashboard-stats')
@include('shared.bar-chart', ['chartTitle'=>'Status pesanan saya', 'series'=>$stats])
<div class="actions">
    <a class="button" href="{{ url('/katalog') }}">Lihat katalog</a>
    <a class="button soft" href="{{ url('/pesanan') }}">Semua pesanan</a>
</div>
@include('shared.dashboard-orders', ['heading' => 'Pesanan terbaru', 'empty' => 'Belum ada pesanan. Pilih paket dari katalog untuk mulai memesan.', 'driver' => false])
@endsection
