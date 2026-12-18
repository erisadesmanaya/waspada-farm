<section class="card data-card">
    <h2>{{ $heading }}</h2>
    @include('shared.table-filter')
    @if($orders->isEmpty())
        <p>{{ $empty }}</p>
    @else
        <div class="table-scroll"><table>
            <thead><tr><th>Pesanan</th><th>{{ $driver ? 'Penerima' : 'Tanggal' }}</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @foreach($orders as $order)
                    <tr>
                        <td>{{ sprintf('WF-%04d', $order->id) }}</td>
                        <td>{{ $driver ? $order->name : substr($order->created_at, 0, 10) }}</td>
                        <td><span class="badge">{{ $driver ? $order->delivery_status : $order->status }}</span></td>
                        <td><a href="{{ url('/pesanan/'.$order->id) }}">Lihat rincian</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    @endif
    @include('shared.table-pagination', ['items' => $orders])
</section>
