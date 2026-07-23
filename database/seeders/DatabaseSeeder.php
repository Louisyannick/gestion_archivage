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

        // Récréer les dossiers vides pour les prochains uploads
        Storage::disk('public')->makeDirectory('signatures');
        Storage::disk('local')->makeDirectory('private/documents');

        // 2. Appel des seeders dans l'ordre hiérarchique strict
        $this->call([
            RoleSeeder::class,       // 1. Les rôles et permissions
            CompanieSeeder::class,   // 2. L'entreprise racine
            DepartmentSeeder::class, // 3. Les directions
            ServiceSeeder::class,    // 4. Les services
            UserSeeder::class,       // 5. Les utilisateurs (liés aux depts/services/rôles)
            DocumentSeeder::class,   // 6. Les documents (liés aux utilisateurs/depts)
        ]);
    }
}
