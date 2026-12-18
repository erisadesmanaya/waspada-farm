@extends('layout')
@section('content')
<h1>{{ $isDriver ? 'Setoran Tunai' : 'Setoran Driver' }}</h1>
<div class="grid stats">
    <div class="card"><small>Tunai diterima driver</small><h2 class="metric-money">Rp&nbsp;{{ number_format($received,0,',','.') }}</h2></div>
    <div class="card"><small>Setoran dikonfirmasi</small><h2 class="metric-money">Rp&nbsp;{{ number_format($confirmed,0,',','.') }}</h2></div>
    <div class="card"><small>Tunai belum dikonfirmasi</small><h2 class="metric-money">Rp&nbsp;{{ number_format($received - $confirmed,0,',','.') }}</h2></div>
</div>
@include('shared.bar-chart', ['chartTitle'=>'Ringkasan setoran', 'currency'=>'Rp ', 'series'=>['Terkonfirmasi'=>$confirmed,'Belum terkonfirmasi'=>$received - $confirmed]])
<section class="card data-card"><h2>Riwayat penerimaan tunai</h2>
@include('shared.table-filter', ['placeholder' => $isDriver ? 'Nomor pesanan' : 'Nomor pesanan atau nama driver'])
<div class="table-scroll"><table>
<thead><tr><th>Tanggal</th><th>Driver</th><th>Pesanan</th><th>Nominal</th><th>Status setoran</th><th>Aksi</th></tr></thead>
<tbody>
@forelse($records as $row)
<tr>
    <td>{{ $row->created_at }}</td><td>{{ $row->driver }}</td><td>{{ sprintf('WF-%04d',$row->order_id) }}</td>
    <td>Rp {{ number_format($row->amount,0,',','.') }}</td>
    <td>{{ $row->confirmed_at ? 'Terkonfirmasi' : ($row->deposit_id ? 'Menunggu Konfirmasi' : 'Belum disetor') }}</td>
    <td>
    @if($isDriver && !$row->deposit_id)
        <form method="post" action="{{ url('/driver/setoran/'.$row->id) }}">@csrf<button>Catat setoran</button></form>
    @elseif(!$isDriver && $row->deposit_id && !$row->confirmed_at)
        <form method="post" action="{{ url('/owner/setoran/'.$row->deposit_id) }}">@csrf<button>Konfirmasi</button></form>
    @else —
    @endif
    </td>
</tr>
@empty<tr><td colspan="6">Belum ada penerimaan tunai.</td></tr>
@endforelse
</tbody>
</table></div>
@include('shared.table-pagination', ['items' => $records])
</section>
@endsection
