    <section class="card">
        <h2>Pembayaran</h2>
        <p>Harga kambing · Rp {{ number_format($order->subtotal,0,',','.') }}<br>
        Ongkir · Rp {{ number_format($order->shipping,0,',','.') }}<br>
        DP · Rp {{ number_format($order->deposit,0,',','.') }}<br>
        Dibayar · Rp {{ number_format($order->paid,0,',','.') }}</p>
        <strong>Sisa tagihan · Rp {{ number_format($balance,0,',','.') }}</strong>
        @if($payments->isNotEmpty())
            <details class="payment-history">
                <summary>Riwayat pembayaran</summary>
                <ul>
                    @foreach($payments as $payment)
                        <li>{{ $payment->created_at }} WIB · {{ $payment->method === 'Simulasi gateway' ? 'Pembayaran uji' : $payment->method }} · Rp {{ number_format($payment->amount,0,',','.') }}</li>
                    @endforeach
                </ul>
            </details>
        @endif
        @if($role === 'buyer' && $payable && $balance > 0)
            <p class="muted">Hubungi Waspada Farm untuk mengatur pembayaran dan cek statusnya di halaman ini.</p>
        @endif
        @if($role === 'owner' && $payable && $balance > 0)
            <form method="post" action="{{ url("/owner/serah/$id") }}">@csrf
                <input type="hidden" name="expected" value="{{ $order->paid }}">
                <label>Nominal yang sudah diterima (Rp)<input type="number" name="amount" min="1" max="{{ $balance }}" value="{{ old('amount') }}" required></label>
                <label>Metode pembayaran<select name="payment_method" required>
                    <option value="">Pilih metode</option>
                    <option value="Tunai" @selected(old('payment_method') === 'Tunai')>Tunai di kandang</option>
                    <option value="Transfer" @selected(old('payment_method') === 'Transfer')>Transfer yang sudah diperiksa</option>
                </select></label>
                <button name="action" value="pay">Catat pembayaran</button>
            </form>
        @endif
    </section>
</div>
<div style="margin-top:1rem">
@if($role === 'buyer' && $order->handed_at && !$order->confirmed_at)
    <form class="card" method="post" action="{{ url("/pesanan/$id/terima") }}">@csrf
        <h2>Konfirmasi penerimaan</h2><p>Pastikan kambing sudah diterima sesuai pesanan.</p>
        <button>Konfirmasi penerimaan</button>
    </form>
@endif
@if($role === 'owner' && $order->status === 'Menunggu Konfirmasi')
    <div class="grid two">
        <form class="card" method="post" action="{{ url("/owner/pengajuan/$id") }}">@csrf
            <h2>Alokasi kambing dan konfirmasi</h2>
            <p>Pilih {{ $order->qty }} penanda dari kategori pesanan.</p>
            @include('shared.tag-options', ['tagOptions' => $available])
            <label>Total harga kambing (Rp)<input type="number" min="1" name="subtotal" value="{{ old('subtotal', $category->price * $order->qty) }}" required></label>
            @if($order->method === 'dikirim')
                <label>Biaya kirim (Rp)<input type="number" min="0" max="999999999" name="shipping" value="{{ old('shipping', 0) }}" required></label>
            @else
                <input type="hidden" name="shipping" value="0">
            @endif
            <label>Nominal DP (Rp)<input type="number" min="0" name="deposit" value="{{ old('deposit',0) }}" required></label>
            <label>Batas waktu pembayaran (WIB)<input type="datetime-local" name="deadline" value="{{ old('deadline') }}" required></label>
            @if($order->method === 'dikirim')
                <label><input type="checkbox" name="cash_allowed" value="1" @checked(old('cash_allowed'))> Pelunasan tunai melalui driver disepakati</label>
            @endif
            <button name="decision" value="accept">Konfirmasi pesanan</button>
        </form>
        <form class="card" method="post" action="{{ url("/owner/pengajuan/$id") }}">@csrf
            <h2>Tolak pengajuan</h2>
            <label>Alasan penolakan<textarea name="reason" maxlength="500" required>{{ old('reason') }}</textarea></label>
            <button class="danger" name="decision" value="reject">Tolak pengajuan</button>
        </form>
    </div>
@endif
@if($role === 'owner' && $order->method === 'dikirim' && $order->status === 'Diproses')
    <form class="card" method="post" action="{{ url("/owner/pengiriman/$id") }}">@csrf
        <h2>{{ $order->driver_id ? 'Jadwalkan ulang pengiriman' : 'Tugaskan driver' }}</h2>
        <label>Driver<select name="driver_id" required><option value="">Pilih driver</option>
            @foreach($drivers as $driver)<option value="{{ $driver->id }}" @selected(old('driver_id', $order->driver_id) == $driver->id)>{{ $driver->name }}</option>@endforeach
        </select></label>
        <label>Tanggal & jam kirim (WIB)<input name="scheduled_at" type="datetime-local" value="{{ old('scheduled_at', $order->scheduled_at ? str_replace(' ', 'T', substr($order->scheduled_at, 0, 16)) : '') }}" required></label>
        <label>Catatan<textarea name="driver_note" maxlength="500">{{ old('driver_note', $order->driver_note) }}</textarea></label>
        <button>Tugaskan driver</button>
    </form>
@endif
@if($role === 'owner' && $order->method !== 'dikirim' && in_array($order->status, ['Diproses','Siap Diambil']))
    <form class="card" method="post" action="{{ url("/owner/serah/$id") }}">@csrf
        <h2>Pengambilan di kandang</h2>
        @if($order->status === 'Diproses')<button name="action" value="ready" class="soft">Tandai siap diambil</button>@endif
        <label>Nama penerima<input name="recipient" maxlength="100" value="{{ old('recipient', $order->name) }}"></label>
        <button name="action" value="hand">Catat penyerahan</button>
    </form>
@endif
@if($role === 'driver' && $order->delivery_status === 'Dijadwalkan')
    <form class="card" method="post" action="{{ url("/driver/tugas/$id") }}">@csrf
        <label><input type="checkbox" name="matched" value="1" required> Semua penanda fisik sesuai dengan pesanan</label>
        <button name="action" value="start">Cocokkan & mulai pengiriman</button>
    </form>
@endif
@if($role === 'driver' && $order->delivery_status === 'Dalam Pengiriman')
    <form class="card" method="post" action="{{ url("/driver/tugas/$id") }}" enctype="multipart/form-data">@csrf
        <h2>Serah terima dan pelunasan</h2>
        <p>Cocokkan kembali penanda {{ $goats->pluck('tag')->implode(', ') }} bersama penerima.</p>
        @if($order->cash_allowed && $balance > 0)
            <label>Nominal tunai diterima (Rp)<input type="number" name="amount" min="0" max="{{ $balance }}" value="{{ old('action') === 'hand' ? old('amount', 0) : 0 }}"></label>
        @endif
        <label><input type="checkbox" name="matched" value="1" @checked(old('matched')) required> Penanda fisik sudah dicocokkan dengan penerima</label>
        <label>Nama penerima<input name="recipient" maxlength="100" required value="{{ old('recipient') }}"></label>
        <label>Foto bukti penyerahan<input type="file" name="proof" accept="image/jpeg,image/png,image/webp" required><small>JPG, PNG, atau WebP, maksimal 5 MB.</small></label>
        <button name="action" value="hand">Selesaikan penyerahan</button>
    </form>
    <form class="card" method="post" action="{{ url("/driver/tugas/$id") }}">@csrf
        <h2>Laporkan pengiriman gagal</h2>
        <label>Alasan<textarea name="failure_reason" maxlength="500" required>{{ old('failure_reason') }}</textarea></label>
        <button class="danger" name="action" value="fail">Pengiriman gagal</button>
    </form>
@endif
</div>
@endsection
