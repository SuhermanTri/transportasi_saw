<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            KendaraanSeeder::class,
            KriteriaSeeder::class,
            PerbandinganKriteriaSeeder::class,
            PermintaanSeeder::class,
        ]);

        // Bobot awal dari matriks bawaan (3; 5; 3), disimpan hanya bila CR ≤ 0,10
        $ahp = app(\App\Services\AhpService::class);
        $ahp->simpanBobot($ahp->hitung());
        app(\App\Services\SawService::class)->hitungUlang();
    }
}
