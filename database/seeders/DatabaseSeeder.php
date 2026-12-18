<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new \RuntimeException('Data contoh hanya untuk lingkungan lokal.');
        }

        foreach (['owner' => 'Owner', 'driver' => 'Driver', 'buyer' => 'Pembeli'] as $role => $name) {
            User::firstOrCreate(['email' => "$role@waspada.test"], [
                'name' => $name, 'password' => 'WaspadaDemo123!', 'role' => $role,
            ]);
        }

        if (DB::table('categories')->exists()) {
            return;
        }

        DB::transaction(function () {
            for ($i = 1; $i <= 5; $i++) {
                $min = 15 + ($i - 1) * 5;
                $id = DB::table('categories')->insertGetId([
                    'name' => "Kategori $i", 'min_weight' => $min, 'max_weight' => $min + 4.99,
                    'price' => 1000000 + $i * 250000,
                ]);
                for ($j = 1; $j <= 5; $j++) {
                    DB::table('goats')->insert(['category_id' => $id, 'tag' => "WF-K$i-00$j"]);
                }
            }
        });
    }
}
