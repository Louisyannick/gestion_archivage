<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (Storage::disk('public')->exists('signatures')) {
        Storage::disk('public')->deleteDirectory('signatures');
        }
        if (Storage::disk('local')->exists('private/documents')) {
            Storage::disk('local')->deleteDirectory('private/documents');
        }

        Storage::disk('public')->makeDirectory('signatures');
        Storage::disk('local')->makeDirectory('private/documents');


        $this->call([
            RoleSeeder::class,
            CompanieSeeder::class,
            DepartmentSeeder::class,
            ServiceSeeder::class,
            UserSeeder::class,
            DocumentSeeder::class,
        ]);
    }
}
