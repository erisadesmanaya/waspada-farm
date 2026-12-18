<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class WaspadaDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new RuntimeException('Jalankan seeder demo hanya di lingkungan lokal atau pengujian.');
        }

        $this->call(WaspadaCatalogSeeder::class);

        $proof = 'proofs/waspada-demo.jpg';
        $image = file_get_contents(database_path('demo/bukti-demo.jpg'));
        if ($image === false || !Storage::disk('local')->put($proof, $image)) {
            throw new RuntimeException('Gagal menyiapkan bukti serah terima demo.');
        }

        DB::transaction(function () use ($proof) {
            DB::statement("select pg_advisory_xact_lock(49087011)");
            $users = [];
            foreach (['owner' => 'Owner Demo', 'buyer' => 'Pembeli Demo', 'driver' => 'Driver Demo'] as $role => $name) {
                $users[$role] = User::updateOrCreate(['email' => "$role@waspada.test"], [
                    'name' => $name, 'phone' => '080000000001',
                    'password' => 'password', 'role' => $role,
                ])->id;
            }

            $categoryNames = array_keys(WaspadaCatalogSeeder::PACKAGES);
            $categories = DB::table('categories')->whereIn('name', $categoryNames)->pluck('id', 'name');
            $nakula = DB::table('categories')->find($categories['Kambing Nakula']);

            foreach ($categoryNames as $i => $name) {

                foreach (range(1, 5) as $j) {
                    $tag = "QURBAN-DEMO-STOK-$i-$j";
                    $added = DB::table('goats')->insertOrIgnore(['tag' => $tag, 'category_id' => $categories[$name]]);
                    if ($added) {
                        DB::table('stock_logs')->insert([
                            'tag' => $tag, 'action' => 'tambah', 'reason' => 'Stok contoh Waspada Farm',
                            'created_at' => now(),
                        ]);
                    }
                }
            }

            $cases = [
                'pengajuan' => ['Menunggu Konfirmasi', null, 0, null],
                'tagihan' => ['Menunggu Pembayaran', 'Dicadangkan', 0, null],
                'ditolak' => ['Ditolak', null, 0, null],
                'siap-kirim' => ['Diproses', 'Terjual belum serah', 400000, null],
                'terjadwal' => ['Diproses', 'Terjual belum serah', 400000, 'Dijadwalkan'],
                'dalam-pengiriman' => ['Dalam Pengiriman', 'Terjual belum serah', 400000, 'Dalam Pengiriman'],
                'menunggu-penerimaan' => ['Diserahkan', 'Diserahkan', 1350000, 'Diserahkan'],
                'selesai' => ['Selesai', 'Diserahkan', 1350000, 'Diserahkan'],
                'setoran-terkonfirmasi' => ['Selesai', 'Diserahkan', 1350000, 'Diserahkan'],
                'kandang' => ['Selesai', 'Diserahkan', 1250000, null],
            ];

            foreach ($cases as $case => [$status, $goatStatus, $paid, $delivery]) {
                $note = "[WF DEMO] $case";
                $direct = $case === 'kandang';
                $buyer = $direct ? null : $users['buyer'];
                if ($paid === 1350000) {
                    $paid = (int) $nakula->price + 100000;
                } elseif ($direct) {
                    $paid = (int) $nakula->price;
                }
                if (DB::table('orders')->where('note', $note)->where('buyer_id', $buyer)->exists()) {
                    continue;
                }

                $handed = $goatStatus === 'Diserahkan';
                $totalSet = $goatStatus !== null;
                $id = DB::table('orders')->insertGetId([
                    'buyer_id' => $buyer, 'category_id' => $nakula->id, 'qty' => 1,
                    'driver_id' => $delivery ? $users['driver'] : null,
                    'source' => $direct ? 'direct' : 'online', 'method' => $direct ? 'ambil' : 'dikirim',
                    'name' => $direct ? 'Pembeli Kandang Demo' : 'Pembeli Demo', 'phone' => '080000000001',
                    'address' => $direct ? null : 'Alamat simulasi, Cibinong',
                    'note' => $note, 'status' => $status,
                    'delivery_status' => $delivery ?? ($direct ? 'Diserahkan' : 'Belum Dijadwalkan'),
                    'reason' => $case === 'ditolak' ? 'Contoh penolakan karena stok saat pengajuan habis.' : null,
                    'illustration_accepted' => !$direct,
                    'subtotal' => $totalSet ? $nakula->price : 0, 'shipping' => $totalSet && !$direct ? 100000 : 0,
                    'deposit' => $totalSet && !$direct ? 400000 : 0, 'paid' => $paid, 'cash_allowed' => !$direct,
                    'deadline' => $case === 'tagihan' ? now()->addDays(7) : null,
                    'scheduled_at' => $delivery ? ($handed ? now()->subDay() : now()->addHours(2)) : null,
                    'recipient' => $handed ? ($direct ? 'Pembeli Kandang Demo' : 'Pembeli Demo') : null,
                    'handed_at' => $handed ? now()->subDay() : null,
                    'confirmed_at' => !$direct && $status === 'Selesai' ? now() : null,
                    'proof' => $delivery === 'Diserahkan' ? $proof : null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                if ($goatStatus) {
                    DB::table('goats')->insert([
                        'category_id' => $nakula->id, 'tag' => "DEMO-PESAN-$id",
                        'status' => $goatStatus, 'order_id' => $id,
                    ]);
                }
                if (!$paid) {
                    continue;
                }

                DB::table('payments')->insert([
                    'order_id' => $id, 'amount' => $direct ? $paid : 400000,
                    'method' => $direct ? 'Tunai' : 'Simulasi gateway', 'created_at' => now(),
                ]);
                if (!$direct && $handed) {
                    $payment = DB::table('payments')->insertGetId([
                        'order_id' => $id, 'driver_id' => $users['driver'], 'amount' => $paid - 400000,
                        'method' => 'Tunai driver', 'created_at' => now(),
                    ]);
                    if ($case !== 'menunggu-penerimaan') {
                        $confirmed = $case === 'setoran-terkonfirmasi';
                        DB::table('cash_deposits')->insert([
                            'payment_id' => $payment, 'created_at' => now(),
                            'confirmed_by' => $confirmed ? $users['owner'] : null,
                            'confirmed_at' => $confirmed ? now() : null,
                        ]);
                    }
                }
            }
        });

        $this->command?->info('Data dan akun demo Waspada Farm siap.');
    }
}
