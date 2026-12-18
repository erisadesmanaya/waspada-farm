<?php

namespace App\Http\Controllers;

use App\Farm;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FarmController
{
    private function allow(Request $request, string $role): int
    {
        abort_unless($request->user()?->role === $role, 403);

        return $request->user()->id;
    }

    private function categories()
    {
        return DB::table('categories')->orderBy('min_weight')->get();
    }

    private function publicCategories()
    {
        Farm::expire();
        $available = DB::table('goats')->where('status', 'Tersedia')
            ->selectRaw('category_id, count(*) as total')->groupBy('category_id');
        $categories = DB::table('categories')
            ->leftJoinSub($available, 'available', 'available.category_id', '=', 'categories.id')
            ->select('categories.*')
            ->selectRaw('coalesce(available.total, 0) as available_stock')
            ->orderBy('min_weight')->get();

        $packages = $categories->reject(fn ($item) =>
            preg_match('/^Kategori [1-5]$/', $item->name)
            && (int) $item->price === 1000000 + ((int) substr($item->name, -1) * 250000)
            && abs((float) $item->min_weight - (10 + (int) substr($item->name, -1) * 5)) < 0.001
        );

        return $packages->isEmpty() ? $categories : $packages;
    }

    public function catalog()
    {
        return view('public.catalog', ['categories' => $this->publicCategories()]);
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if ($request->boolean('driver_login')) {
            $data['role'] = 'driver';
        }
        if (!Auth::attempt($data, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])->onlyInput('email');
        }
        $request->session()->regenerate();

        if ($request->user()->role === 'buyer') {
            $intended = parse_url((string) $request->session()->get('url.intended'), PHP_URL_PATH) ?? '';
            if (preg_match('~/(?:ajukan|pesanan(?:/\d+)?)$~', $intended)) {
                return redirect()->intended('/panel');
            }
        }

        $request->session()->forget('url.intended');

        return redirect('/panel');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100', 'email' => 'required|email|max:255|unique:users',
            'phone' => 'required|string|max:30', 'password' => 'required|string|min:8|max:72',
        ]);
        Auth::login(User::create($data + ['role' => 'buyer']));
        $request->session()->regenerate();
        $intended = $request->session()->pull('url.intended');
        if (is_string($intended) && str_starts_with($intended, url('/ajukan').'?')) {
            return redirect($intended);
        }

        return redirect('/buyer/dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function panel(Request $request)
    {
        return redirect(match ($request->user()->role) {
            'owner' => '/owner/dashboard',
            'driver' => '/driver/dashboard',
            'buyer' => '/buyer/dashboard',
            default => abort(403),
        });
    }

    private function filterText(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? mb_substr(trim($value), 0, 100) : '';
    }

    private function orderSearch(Builder $query, string $search, string $id, string $name): void
    {
        if ($search === '') {
            return;
        }

        if (preg_match('/^(?:WF-)?0*(\d{1,12})$/i', $search, $match)) {
            $query->where($id, (int) $match[1]);
            return;
        }

        $query->whereRaw("lower($name) like ?", ['%'.mb_strtolower($search).'%']);
    }

    private function orderList(Request $request, Builder $query, string $column = 'status'): array
    {
        $statuses = (clone $query)->reorder()->distinct()->orderBy($column)->pluck($column);
        $search = $this->filterText($request, 'q');
        $status = $this->filterText($request, 'status');
        $this->orderSearch($query, $search, 'id', 'name');
        if ($status !== '') {
            $query->where($column, $status);
        }

        return [
            'orders' => $query->orderByDesc('id')->paginate(10)->withQueryString(),
            'tableSearch' => $search,
            'tableStatus' => $status,
            'tableOptions' => $statuses->mapWithKeys(fn ($value) => [$value => $value]),
        ];
    }

    public function buyerDashboard(Request $request)
    {
        $buyer = $this->allow($request, 'buyer');
        Farm::expire();
        $orders = DB::table('orders')->where('buyer_id', $buyer);

        return view('buyer.dashboard', [
            'stats' => [
                'Menunggu konfirmasi' => (clone $orders)->where('status', 'Menunggu Konfirmasi')->count(),
                'Menunggu pembayaran' => (clone $orders)->where('status', 'Menunggu Pembayaran')->count(),
                'Perlu konfirmasi penerimaan' => (clone $orders)->whereNotNull('handed_at')->whereNull('confirmed_at')->count(),
                'Selesai' => (clone $orders)->where('status', 'Selesai')->count(),
            ],
            ] + $this->orderList($request, $orders->latest()));
    }

    public function driverDashboard(Request $request)
    {
        $driver = $this->allow($request, 'driver');
        $orders = DB::table('orders')->where('driver_id', $driver);

        return view('driver.dashboard', [
            'stats' => [
                'Terjadwal' => (clone $orders)->where('delivery_status', 'Dijadwalkan')->count(),
                'Dalam pengiriman' => (clone $orders)->where('delivery_status', 'Dalam Pengiriman')->count(),
                'Diserahkan' => (clone $orders)->where('delivery_status', 'Diserahkan')->count(),
            ],
        ] + $this->orderList($request,
            $orders->whereIn('delivery_status', ['Dijadwalkan', 'Dalam Pengiriman'])->orderBy('scheduled_at'),
            'delivery_status'));

    }

    private function orderInput(Request $request, bool $direct): array
    {
        return $request->validate([
            'category_id' => 'required|exists:categories,id', 'qty' => 'required|integer|min:1|max:100',
            'method' => $direct ? 'required|in:ambil,dikirim,dititipkan' : 'required|in:ambil,dikirim',
            'name' => 'required|string|max:100', 'phone' => 'required|string|max:30',
            'address' => 'nullable|required_if:method,dikirim|string|max:500', 'note' => 'nullable|string|max:500',
        ]);
    }

    public function application(Request $request)
    {
        $this->allow($request, 'buyer');

        return view('shared.application', ['categories' => $this->publicCategories(), 'direct' => false]);
    }

    public function submit(Request $request)
    {
        $buyer = $this->allow($request, 'buyer');
        $data = $this->orderInput($request, false);
        $request->validate(['illustration_accepted' => 'accepted']);
        Farm::require($this->publicCategories()->contains('id', $data['category_id']), 'Kategori ini tidak dapat dipesan secara online.');
        $id = DB::table('orders')->insertGetId($data + [
            'buyer_id' => $buyer, 'illustration_accepted' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return redirect("/pesanan/$id")->with('message', 'Pengajuan dikirim.');
    }

    public function buyerOrders(Request $request)
    {
        $id = $this->allow($request, 'buyer');
        Farm::expire();

        return view('shared.orders', ['mode' => 'buyer'] + $this->orderList($request, DB::table('orders')->where('buyer_id', $id)->latest()));
    }

    public function detail(Request $request, int $id)
    {
        $role = $request->user()->role;
        $order = Farm::order($id);
        abort_unless(match ($role) {
            'owner' => true, 'driver' => (int) $order->driver_id === $request->user()->id,
            default => (int) $order->buyer_id === $request->user()->id,
        }, 403);
        Farm::expire();
        $order = Farm::order($id);

        return view('shared.detail', [
            'order' => $order, 'category' => DB::table('categories')->find($order->category_id),
            'goats' => DB::table('goats')->where('order_id', $id)->get(),
            'payments' => DB::table('payments')->where('order_id', $id)->orderBy('id')->get(),
            'available' => $role === 'owner' ? DB::table('goats')->where('category_id', $order->category_id)->where('status', 'Tersedia')->orderBy('tag')->get(['tag']) : [],
            'drivers' => $role === 'owner' ? User::where('role', 'driver')->orderBy('name')->get() : [],
            'role' => $role,
        ]);
    }

    public function confirmReceipt(Request $request, int $id)
    {
        $buyer = $this->allow($request, 'buyer');
        DB::transaction(function () use ($id, $buyer) {
            $order = Farm::order($id, true);
            abort_unless((int) $order->buyer_id === $buyer, 403);
            Farm::require($order->handed_at !== null && $order->confirmed_at === null, 'Pesanan belum diserahkan atau sudah dikonfirmasi.');
            Farm::update($id, ['confirmed_at' => now()]);
            Farm::settle($id);
        });

        return back()->with('message', 'Penerimaan dikonfirmasi.');
    }

    public function payDemo(Request $request, int $id)
    {
        abort_unless(app()->environment('local', 'testing') && config('waspada.demo_payment'), 404);
        $buyer = $this->allow($request, 'buyer');
        $data = $request->validate(['option' => 'required|in:dp,lunas', 'expected' => 'required|integer|min:0']);
        Farm::expire();
        DB::transaction(function () use ($id, $buyer, $data) {
            $order = Farm::order($id, true);
            abort_unless((int) $order->buyer_id === $buyer, 403);
            Farm::require(in_array($order->status, ['Menunggu Pembayaran', 'Diproses', 'Dalam Pengiriman', 'Siap Diambil', 'Diserahkan'])
                && (int) $order->paid === (int) $data['expected']
                && ($order->status !== 'Menunggu Pembayaran' || now()->lt($order->deadline)), 'Pembayaran sudah berubah atau pesanan tidak dapat dibayar.');
            $amount = Farm::balance($order);
            if ($data['option'] === 'dp') {
                Farm::require($order->status === 'Menunggu Pembayaran' && $order->deposit > 0, 'DP tidak tersedia.');
                $amount = (int) $order->deposit;
            }
            Farm::receive($order, $amount, 'Simulasi gateway');
        });

        return back()->with('message', 'Pembayaran simulasi tercatat.');
    }

    public function owner(Request $request, string $page)
    {
        $this->allow($request, 'owner');
        Farm::expire();
        $orders = DB::table('orders')->latest();
        if ($page === 'pengajuan') {
            $orders->where('source', 'online');
        }
        if ($page === 'pengiriman') {
            $orders->where('method', 'dikirim')->whereIn('status', ['Diproses', 'Dalam Pengiriman', 'Diserahkan', 'Selesai']);
        }
        if ($page === 'penjualan') {
            return view('shared.application', [
                'categories' => $this->categories(),
                'direct' => true,
                'tags' => DB::table('goats')->where('status', 'Tersedia')->orderBy('tag')->get(['tag', 'category_id']),
                ] + $this->orderList($request, $orders->where('source', 'direct')));
        }
        if ($page === 'stok') {
            $categorySearch = $this->filterText($request, 'category_q');
            $categoryList = DB::table('categories')->orderBy('min_weight')->orderBy('id');
            if ($categorySearch !== '') {
                $categoryList->whereRaw('lower(name) like ?', ['%'.mb_strtolower($categorySearch).'%']);
            }
            $categoryRows = $categoryList->paginate(10, ['*'], 'categories_page')->withQueryString();
            $stockCounts = DB::table('goats')->whereIn('category_id', $categoryRows->pluck('id'))
                ->selectRaw('category_id, status, count(*) as total')->groupBy('category_id', 'status')
                ->get()->groupBy('category_id');
            $logSearch = $this->filterText($request, 'log_q');
            $logAction = $this->filterText($request, 'log_action');
            $logs = DB::table('stock_logs')->latest()->orderByDesc('id');
            if ($logSearch !== '') {
                $logs->whereRaw('(lower(tag) like ? or lower(reason) like ?)', array_fill(0, 2, '%'.mb_strtolower($logSearch).'%'));
            }
            if ($logAction !== '') {
                $logs->where('action', $logAction);
            }

            return view('owner.stock', [
                'categories' => $this->categories(), 'categoryRows' => $categoryRows,
                'stockCounts' => $stockCounts, 'categorySearch' => $categorySearch,
                'logs' => $logs->paginate(10, ['*'], 'logs_page')->withQueryString(),
                'logSearch' => $logSearch, 'logAction' => $logAction,
            ]);
        }
        if ($page === 'setoran') {
            return $this->cashView($request);
        }

        $data = ['mode' => $page];
        if ($page === 'dashboard') {
            $stock = DB::table('goats')->selectRaw('status, count(*) as total')
                ->groupBy('status')->pluck('total', 'status');
            $data['stockStats'] = [
                'Tersedia' => $stock['Tersedia'] ?? 0,
                'Dicadangkan' => $stock['Dicadangkan'] ?? 0,
                'Terjual belum serah' => $stock['Terjual belum serah'] ?? 0,
            ];
            $orderCounts = (clone $orders)->reorder()->selectRaw('status, count(*) as total')
                ->groupBy('status')->pluck('total', 'status');
            $data['orderStats'] = [
                'Menunggu konfirmasi' => $orderCounts['Menunggu Konfirmasi'] ?? 0,
                'Menunggu pembayaran' => $orderCounts['Menunggu Pembayaran'] ?? 0,
                'Diproses' => ($orderCounts['Diproses'] ?? 0) + ($orderCounts['Siap Diambil'] ?? 0),
                'Dalam pengiriman' => $orderCounts['Dalam Pengiriman'] ?? 0,
                'Selesai' => $orderCounts['Selesai'] ?? 0,
            ];
            $data['summary'] = $data['stockStats'] + [
                'Pengajuan baru' => $data['orderStats']['Menunggu konfirmasi'],
                'Dalam pengiriman' => $data['orderStats']['Dalam pengiriman'],
            ];
            $data['outstanding'] = (clone $orders)->reorder()
                ->whereNotIn('status', ['Selesai', 'Kedaluwarsa', 'Ditolak'])
                ->sum(DB::raw('subtotal + shipping - paid'));
        }

        return view($page === 'dashboard' ? 'owner.dashboard' : 'shared.orders',
            $data + $this->orderList($request, $orders, $page === 'pengiriman' ? 'delivery_status' : 'status'));
    }

    public function decide(Request $request, int $id)
    {
        $this->allow($request, 'owner');
        $data = $request->validate(['decision' => 'required|in:accept,reject', 'reason' => 'required_if:decision,reject|nullable|string|max:500']);
        DB::transaction(function () use ($id, $request, $data) {
            $order = Farm::order($id, true);
            Farm::require($order->status === 'Menunggu Konfirmasi', 'Pengajuan sudah diperiksa.');
            if ($data['decision'] === 'reject') {
                Farm::update($id, ['status' => 'Ditolak', 'reason' => $data['reason']]);
                return;
            }
            $payment = $request->validate([
                'subtotal' => 'required|integer|min:1|max:999999999', 'shipping' => 'required|integer|min:0|max:999999999',
                'deposit' => 'required|integer|min:0|max:999999999', 'deadline' => 'required|date_format:Y-m-d\TH:i|after:now',
                'tags' => 'required|array', 'tags.*' => 'required|string|max:64|distinct',
            ]);
            $payment['shipping'] = $order->method === 'dikirim' ? $payment['shipping'] : 0;
            Farm::require($payment['deposit'] <= $payment['subtotal'] + $payment['shipping'], 'DP melebihi total pesanan.');
            Farm::allocate($id, $order->category_id, $order->qty, $payment['tags'], 'Dicadangkan');
            unset($payment['tags']);
            $payment['deadline'] = str_replace('T', ' ', $payment['deadline']).':00';
            Farm::update($id, $payment + ['status' => 'Menunggu Pembayaran', 'cash_allowed' => $order->method === 'dikirim' && $request->boolean('cash_allowed')]);
        });

        return back()->with('message', 'Keputusan tersimpan.');
    }

    public function direct(Request $request)
    {
        $this->allow($request, 'owner');
        $data = $this->orderInput($request, true);
        $input = $request->validate([
            'subtotal' => 'required|integer|min:1|max:999999999', 'amount' => 'required|integer|min:0|max:999999999',
            'shipping' => 'nullable|integer|min:0|max:999999999',
            'payment_method' => 'required|in:Tunai,Transfer', 'tags' => 'required|array',
            'tags.*' => 'required|string|max:64|distinct',
        ]);
        $id = DB::transaction(function () use ($data, $input, $request) {
            $handed = $data['method'] === 'ambil';
            $id = DB::table('orders')->insertGetId($data + [
                'subtotal' => $input['subtotal'],
                'shipping' => $data['method'] === 'dikirim' ? ($input['shipping'] ?? 0) : 0, 'source' => 'direct', 'status' => $handed ? 'Diserahkan' : 'Diproses',
                'handed_at' => $handed ? now() : null, 'recipient' => $handed ? $data['name'] : null,
                'cash_allowed' => $data['method'] === 'dikirim' && $request->boolean('cash_allowed'),
                'delivery_status' => $handed ? 'Diserahkan' : 'Belum Dijadwalkan',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            Farm::allocate($id, $data['category_id'], $data['qty'], $input['tags'], $handed ? 'Diserahkan' : 'Terjual belum serah');
            if ($input['amount'] > 0) {
                Farm::receive(Farm::order($id), $input['amount'], $input['payment_method']);
            }

            return $id;
        });

        return redirect("/pesanan/$id")->with('message', 'Penjualan kandang dicatat.');
    }

    public function schedule(Request $request, int $id)
    {
        $this->allow($request, 'owner');
        $data = $request->validate([
            'driver_id' => 'required|integer', 'scheduled_at' => 'required|date_format:Y-m-d\TH:i|after:now',
            'driver_note' => 'nullable|string|max:500',
        ]);
        $data['scheduled_at'] = str_replace('T', ' ', $data['scheduled_at']).':00';
        Farm::require(User::whereKey($data['driver_id'])->where('role', 'driver')->exists(), 'Driver tidak valid.');
        DB::transaction(function () use ($id, $data) {
            $order = Farm::order($id, true);
            Farm::require($order->method === 'dikirim' && !$order->handed_at && $order->status === 'Diproses'
                && $order->delivery_status !== 'Dalam Pengiriman', 'Pesanan belum dapat dijadwalkan.');
            Farm::update($id, $data + ['delivery_status' => 'Dijadwalkan']);
        });

        return back()->with('message', 'Tugas dikirim ke driver.');
    }

    public function ownerHandover(Request $request, int $id)
    {
        $this->allow($request, 'owner');
        $data = $request->validate([
            'action' => 'required|in:ready,hand,pay',
            'amount' => 'required_if:action,pay|nullable|integer|min:1|max:1999999998',
            'expected' => 'required_if:action,pay|nullable|integer|min:0',
            'payment_method' => 'nullable|required_if:action,pay|in:Tunai,Transfer',
            'recipient' => 'nullable|string|max:100',
        ]);
        if ($data['action'] === 'pay') {
            Farm::expire();
        }
        DB::transaction(function () use ($id, $data) {
            $order = Farm::order($id, true);
            $inProcess = in_array($order->status, ['Diproses', 'Siap Diambil', 'Diserahkan', 'Dalam Pengiriman']);
            if ($data['action'] === 'pay') {
                $firstPayment = $order->status === 'Menunggu Pembayaran' && now()->lt($order->deadline);
                Farm::require($inProcess || $firstPayment, 'Pesanan belum dapat dibayar atau batas bayar sudah lewat.');
                Farm::require((int) $order->paid === (int) $data['expected'], 'Pembayaran sudah berubah. Periksa sisa tagihan sebelum mencatat pembayaran.');
                $amount = (int) $data['amount'];
                if ($firstPayment && $amount !== Farm::balance($order)) {
                    Farm::require($order->deposit > 0 && $amount === (int) $order->deposit, 'Pembayaran awal harus sesuai nominal DP atau total tagihan.');
                }
                Farm::receive($order, $amount, $data['payment_method'] === 'Tunai' ? 'Tunai di kandang' : 'Transfer terverifikasi owner');
                return;
            }
            Farm::require($inProcess, 'Pesanan belum dapat diproses.');
            Farm::require($order->method !== 'dikirim' && !$order->handed_at, 'Serah terima ini bukan pengambilan di kandang.');
            if ($data['action'] === 'ready') {
                Farm::update($id, ['status' => 'Siap Diambil']);
                return;
            }
            Farm::update($id, ['status' => 'Diserahkan', 'delivery_status' => 'Diserahkan', 'handed_at' => now(), 'recipient' => $data['recipient'] ?? $order->name]);
            DB::table('goats')->where('order_id', $id)->update(['status' => 'Diserahkan']);
            Farm::settle($id);
        });

        return back()->with('message', 'Pesanan diperbarui.');
    }

    public function driver(Request $request)
    {
        $id = $this->allow($request, 'driver');

        return view('shared.orders', ['mode' => 'driver'] + $this->orderList($request, DB::table('orders')->where('driver_id', $id)->orderBy('scheduled_at'), 'delivery_status'));
    }

    public function delivery(Request $request, int $id)
    {
        $driver = $this->allow($request, 'driver');
        $data = $request->validate(['action' => 'required|in:start,fail,hand']);
        $proof = null;
        try {
            DB::transaction(function () use ($request, $id, $driver, $data, &$proof) {
                $order = Farm::order($id, true);
                abort_unless((int) $order->driver_id === $driver, 403);
                if ($data['action'] === 'start') {
                    $request->validate(['matched' => 'accepted']);
                    Farm::require($order->delivery_status === 'Dijadwalkan', 'Tugas belum dijadwalkan.');
                    Farm::update($id, ['delivery_status' => 'Dalam Pengiriman', 'status' => 'Dalam Pengiriman']);
                    return;
                }
                Farm::require($order->delivery_status === 'Dalam Pengiriman' && !$order->handed_at, 'Tugas tidak dapat diperbarui.');
                if ($data['action'] === 'fail') {
                    $failure = $request->validate(['failure_reason' => 'required|string|max:500']);
                    Farm::update($id, [
                        'delivery_status' => 'Gagal Kirim', 'status' => 'Diproses',
                        'failure_reason' => $failure['failure_reason'],
                    ]);
                    return;
                }
                $input = $request->validate([
                    'matched' => 'accepted', 'recipient' => 'required|string|max:100', 'proof' => 'required|image|mimes:jpeg,png,webp|max:5120',
                    'amount' => 'nullable|integer|min:0|max:1999999998',
                ]);
                $amount = (int) ($input['amount'] ?? 0);
                if ($amount > 0) {
                    Farm::require((bool) $order->cash_allowed, 'Pelunasan tunai tidak disepakati untuk pesanan ini.');
                    Farm::receive($order, $amount, 'Tunai driver', $driver);
                }
                $proof = $request->file('proof')->store('proofs', 'local');
                Farm::require(is_string($proof), 'Bukti serah terima gagal disimpan.');
                Farm::update($id, [
                    'delivery_status' => 'Diserahkan', 'status' => 'Diserahkan', 'handed_at' => now(),
                    'recipient' => $input['recipient'], 'proof' => $proof,
                ]);
                DB::table('goats')->where('order_id', $id)->update(['status' => 'Diserahkan']);
                Farm::settle($id);
            });
        } catch (\Throwable $error) {
            if (is_string($proof)) {
                Storage::disk('local')->delete($proof);
            }
            throw $error;
        }

        return back()->with('message', 'Status pengiriman diperbarui.');
    }

    public function proof(Request $request, int $id)
    {
        $order = Farm::order($id);
        $user = $request->user();
        abort_unless($user->role === 'owner' || ($user->role === 'buyer' && (int) $order->buyer_id === $user->id)
            || ($user->role === 'driver' && (int) $order->driver_id === $user->id), 403);
        abort_unless($order->proof && Storage::disk('local')->exists($order->proof), 404);

        return Storage::disk('local')->response($order->proof);
    }

    public function category(Request $request, ?int $id = null)
    {
        $this->allow($request, 'owner');
        $data = $request->validate([
            'name' => 'required|string|max:100', 'min_weight' => 'required|numeric|min:0|max:9999',
            'max_weight' => 'required|numeric|gte:min_weight|max:9999', 'price' => 'required|integer|min:1|max:999999999',
            'photo' => 'nullable|url:http,https|max:255',
        ]);
        if ($id) {
            abort_unless(DB::table('categories')->where('id', $id)->exists(), 404);
            DB::table('categories')->where('id', $id)->update($data);
        } else {
            DB::table('categories')->insert($data);
        }

        return back()->with('message', 'Kategori tersimpan.');
    }

    public function stock(Request $request)
    {
        $this->allow($request, 'owner');
        $data = $request->validate([
            'action' => 'required|in:tambah,pindah,koreksi', 'tag' => 'required|string|max:64',
            'category_id' => 'required_unless:action,koreksi|nullable|exists:categories,id', 'reason' => 'required|string|max:500',
        ]);
        DB::transaction(function () use ($data) {
            $goat = DB::table('goats')->where('tag', $data['tag'])->lockForUpdate()->first();
            if ($data['action'] === 'tambah') {
                Farm::require(!$goat, 'Penanda sudah terdaftar.');
                $created = DB::table('goats')->insertOrIgnore(['tag' => $data['tag'], 'category_id' => $data['category_id']]);
                Farm::require($created === 1, 'Penanda sudah terdaftar.');
            } else {
                Farm::require($goat && $goat->status === 'Tersedia', 'Penyesuaian hanya untuk kambing berstatus Tersedia.');
                $row = DB::table('goats')->where('id', $goat->id);
                if ($data['action'] === 'pindah') {
                    $row->update(['category_id' => $data['category_id']]);
                } else {
                    $row->update(['status' => 'Dikeluarkan']);
                }
            }
            DB::table('stock_logs')->insert([
                'tag' => $data['tag'], 'action' => $data['action'], 'reason' => $data['reason'], 'created_at' => now(),
            ]);
        });

        return back()->with('message', 'Penyesuaian dicatat.');
    }

    private function cashView(Request $request, ?int $driver = null)
    {
        $query = DB::table('payments as p')->join('users as u', 'u.id', '=', 'p.driver_id')
            ->leftJoin('cash_deposits as d', 'd.payment_id', '=', 'p.id')
            ->select('p.*', 'u.name as driver', 'd.id as deposit_id', 'd.confirmed_at')->latest('p.created_at');
        if ($driver !== null) {
            $query->where('p.driver_id', $driver);
        }

        $summary = (clone $query)->reorder();
        $received = (clone $summary)->sum('p.amount');
        $confirmed = $summary->whereNotNull('d.confirmed_at')->sum('p.amount');
        $search = $this->filterText($request, 'q');
        $status = $this->filterText($request, 'status');
        $this->orderSearch($query, $search, 'p.order_id', 'u.name');
        match ($status) {
            'unsent' => $query->whereNull('d.id'),
            'pending' => $query->whereNotNull('d.id')->whereNull('d.confirmed_at'),
            'confirmed' => $query->whereNotNull('d.confirmed_at'),
            default => null,
        };

        return view('shared.cash', [
            'records' => $query->orderByDesc('p.id')->paginate(10)->withQueryString(),
            'isDriver' => $driver !== null, 'received' => $received, 'confirmed' => $confirmed,
            'tableSearch' => $search, 'tableStatus' => $status,
            'tableOptions' => ['unsent' => 'Belum disetor', 'pending' => 'Menunggu konfirmasi', 'confirmed' => 'Terkonfirmasi'],
        ]);
    }

    public function driverCash(Request $request)
    {
        return $this->cashView($request, $this->allow($request, 'driver'));
    }

    public function deposit(Request $request, int $id)
    {
        $driver = $this->allow($request, 'driver');
        abort_unless(DB::table('payments')->where('id', $id)->where('driver_id', $driver)->exists(), 404);
        DB::table('cash_deposits')->insertOrIgnore(['payment_id' => $id, 'created_at' => now()]);

        return back()->with('message', 'Setoran menunggu konfirmasi owner.');
    }

    public function confirmDeposit(Request $request, int $id)
    {
        $owner = $this->allow($request, 'owner');
        DB::table('cash_deposits')->where('id', $id)->whereNull('confirmed_at')
            ->update(['confirmed_by' => $owner, 'confirmed_at' => now()]);

        return back()->with('message', 'Setoran dikonfirmasi.');
    }
}
