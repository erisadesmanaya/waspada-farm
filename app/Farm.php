<?php

namespace App;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Farm
{
    public static function require(bool $condition, string $message): void
    {
        if (!$condition) {
            throw ValidationException::withMessages(['alur' => $message]);
        }
    }

    public static function order(int $id, bool $lock = false): object
    {
        $query = DB::table('orders')->where('id', $id);
        $order = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($order, 404);

        return $order;
    }

    public static function update(int $id, array $fields): void
    {
        DB::table('orders')->where('id', $id)->update($fields + ['updated_at' => now()]);
    }

    public static function balance(object $order): int
    {
        return (int) ($order->subtotal + $order->shipping - $order->paid);
    }

    public static function settle(int $id): void
    {
        $order = self::order($id);
        if ($order->handed_at && self::balance($order) === 0 && ($order->source === 'direct' || $order->confirmed_at)) {
            self::update($id, ['status' => 'Selesai']);
        }
    }

    public static function allocate(int $id, int $category, int $qty, array $tags, string $status): void
    {
        $goats = DB::table('goats')->where('category_id', $category)
            ->where('status', 'Tersedia')->whereIn('tag', $tags)->orderBy('id')->lockForUpdate()->pluck('id');
        self::require(count($tags) === $qty && $goats->count() === $qty, 'Pilih penanda unik yang tersedia sesuai jumlah dan kategori pesanan.');
        DB::table('goats')->whereIn('id', $goats)->update(['order_id' => $id, 'status' => $status]);
    }

    public static function receive(object $order, int $amount, string $method, ?int $driver = null): void
    {
        self::require($amount > 0 && $amount <= self::balance($order), 'Nominal pembayaran tidak sesuai sisa tagihan.');
        DB::table('payments')->insert([
            'order_id' => $order->id, 'driver_id' => $driver, 'amount' => $amount,
            'method' => $method, 'created_at' => now(),
        ]);
        $fields = ['paid' => $order->paid + $amount];
        if ($order->status === 'Menunggu Pembayaran') {
            $fields['status'] = 'Diproses';
            DB::table('goats')->where('order_id', $order->id)->update(['status' => 'Terjual belum serah']);
        }
        self::update($order->id, $fields);
        self::settle($order->id);
    }

    public static function expire(): int
    {
        return DB::transaction(function () {
            $ids = DB::table('orders')->where('status', 'Menunggu Pembayaran')
                ->where('deadline', '<=', now())->orderBy('id')->lockForUpdate()->pluck('id');
            if ($ids->isEmpty()) {
                return 0;
            }

            DB::table('orders')->whereIn('id', $ids)->update(['status' => 'Kedaluwarsa', 'updated_at' => now()]);
            DB::table('goats')->whereIn('order_id', $ids)->update(['order_id' => null, 'status' => 'Tersedia']);

            return $ids->count();
        });
    }
}
