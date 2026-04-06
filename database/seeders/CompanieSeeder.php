<?php

namespace Database\Seeders;

use App\Models\Companie;
use Illuminate\Database\Seeder;

class CompanieSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Companie::create([
        'name' => 'Archive Pro Gabon',
        'address' => 'Libreville, Gabon',
        'email' => 'contact@archivepro.ga',
        'registration_number' => 'RG-LBV-2026-B-1234',
    ]);
    }
}
