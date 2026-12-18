@extends('shared.orders')
@section('title', 'Dashboard Owner · Waspada Farm')
@section('overview')
<div class="grid stats owner-stats">
    @foreach($summary as $label => $value)
        <div class="card"><small>{{ $label }}</small><h2>{{ number_format($value, 0, ',', '.') }}</h2></div>
    @endforeach
    <div class="card"><small>Sisa tagihan aktif</small><h2 class="metric-money">Rp&nbsp;{{ number_format($outstanding, 0, ',', '.') }}</h2></div>
</div>
<div class="dashboard-charts">
    @include('shared.bar-chart', ['chartTitle'=>'Distribusi stok aktif (ekor)', 'series'=>$stockStats])
    @include('shared.bar-chart', ['chartTitle'=>'Status pesanan', 'series'=>$orderStats])
</div>
@endsection
