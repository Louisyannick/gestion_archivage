<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Department;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // On récupère quelques structures pour les liaisons
        $deptFinances = Department::where('name', 'like', '%Finances%')->first();
        $deptRH = Department::where('name', 'like', '%Ressources Humaines%')->first();

        $serviceCompta = Service::where('name', 'like', '%Comptabilité%')->first();
        $serviceRecrutement = Service::where('name', 'like', '%Recrutement%')->first();

        // --- 1. L'ADMINISTRATEUR SYSTÈME ---
        $admin = User::create([
            'name' => 'Yannick Admin',
            'email' => 'admin@archivage.com',
            'password' => Hash::make('password'),
            'department_id' => null, // L'admin peut être hors structure
            'service_id' => null,
        ]);
        $admin->assignRole('Administrateur système');

        // --- 2. LE DIRECTEUR GÉNÉRAL (DG) ---
        $dg = User::create([
            'name' => 'Jean DG',
            'email' => 'dg@archivage.com',
            'password' => Hash::make('password'),
            'department_id' => null, // Le DG supervise tout
            'service_id' => null,
        ]);
        $dg->assignRole('Directeur général');

        // --- 3. LE DIRECTEUR DE DIRECTION (Ex: Finances) ---
        $dirFinances = User::create([
            'name' => 'Marc Directeur Finances',
            'email' => 'dir.finances@archivage.com',
            'password' => Hash::make('password'),
            'department_id' => $deptFinances->id ?? null,
            'service_id' => null, // Un directeur est souvent rattaché au Dept, pas un service précis
        ]);
        $dirFinances->assignRole('Directeur de direction');

        // --- 4. LE CHEF DE SERVICE (Ex: Comptabilité) ---
        $chefCompta = User::create([
            'name' => 'Alice Chef Compta',
            'email' => 'chef.compta@archivage.com',
            'password' => Hash::make('password'),
            'department_id' => $deptFinances->id ?? null,
            'service_id' => $serviceCompta->id ?? null,
        ]);
        $chefCompta->assignRole('Chef de service');

        // --- 5. L'AGENT (Avec Service) ---
        $agentRH = User::create([
            'name' => 'Paul Agent RH',
            'email' => 'agent.rh@archivage.com',
            'password' => Hash::make('password'),
            'department_id' => $deptRH->id ?? null,
            'service_id' => $serviceRecrutement->id ?? null,
        ]);
        $agentRH->assignRole('Agent administratif');

        // --- 6. L'AGENT (Sans Service - Rattaché au Département) ---
        $agentDirect = User::create([
            'name' => 'Sophie Secrétaire Direction',
            'email' => 'sophie@archivage.com',
            'password' => Hash::make('password'),
            'department_id' => $deptFinances->id ?? null,
            'service_id' => null, // Cas du "fallback" qu'on a géré
        ]);
        $agentDirect->assignRole('Secrétaire');
    }
}



