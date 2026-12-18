@extends('layout')
@section('title', 'Dashboard Driver · Waspada Farm')
@section('content')
<h1>Dashboard Driver</h1>
@include('shared.dashboard-stats')
@include('shared.bar-chart', ['chartTitle'=>'Status tugas pengiriman', 'series'=>$stats])
<div class="actions">
    <a class="button" href="{{ url('/driver/tugas') }}">Lihat semua tugas</a>
    <a class="button soft" href="{{ url('/driver/setoran') }}">Setoran tunai</a>
</div>
@include('shared.dashboard-orders', ['heading' => 'Tugas aktif', 'empty' => 'Belum ada tugas aktif yang ditugaskan kepadamu.', 'driver' => true])
@endsection
