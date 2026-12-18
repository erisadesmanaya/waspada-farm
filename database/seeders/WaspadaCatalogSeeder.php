<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WaspadaCatalogSeeder extends Seeder
{
    public const PACKAGES = [
        'Kambing Nakula' => [25, 28, 3000000],
        'Kambing Sadewa' => [29, 34, 3600000],
        'Kambing Krisna' => [35, 42, 4400000],
        'Kambing Yudhistira' => [41, 48, 5000000],
        'Domba Nakula' => [23, 26, 2800000],
        'Domba Sadewa' => [27, 33, 3400000],
        'Domba Krisna' => [33, 41, 4200000],
        'Domba Yudhistira' => [42, 48, 4950000],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement('select pg_advisory_xact_lock(49087011)');
            }

            foreach (self::PACKAGES as $name => [$min, $max, $price]) {
                if (DB::table('categories')->where('name', $name)->exists()) {
                    continue;
                }

                DB::table('categories')->insert([
                    'name' => $name, 'min_weight' => $min, 'max_weight' => $max, 'price' => $price,
                ]);
            }
        });
    }
}
