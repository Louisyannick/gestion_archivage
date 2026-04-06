<?php

namespace Database\Seeders;

use App\Models\Companie;
use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $company = Companie::first();

        // On définit les départements avec leurs codes respectifs
        $depts = [
            ['name' => 'Direction des Finances', 'code' => 'FIN'],
            ['name' => 'Ressources Humaines', 'code' => 'RH'],
            ['name' => 'Services Techniques', 'code' => 'TECH'],
        ];

        foreach ($depts as $dept) {
            Department::create([
                'name' => $dept['name'],
                'code' => $dept['code'], // <-- Ajout du code obligatoire
                'company_id' => $company->id,
            ]);
        }
    }
}
