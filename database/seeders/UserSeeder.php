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

        $deptFinances = Department::where('name', 'like', '%Finances%')->first();
        $deptRH = Department::where('name', 'like', '%Ressources Humaines%')->first();

        $serviceCompta = Service::where('name', 'like', '%Comptabilité%')->first();
        $serviceRecrutement = Service::where('name', 'like', '%Recrutement%')->first();

        $admin = User::create([
            'name' => 'Yannick Admin',
            'email' => 'admin@archivage.com',
            'password' => Hash::make('password'),
            'department_id' => null, // L'admin peut être hors structure
            'service_id' => null,
        ]);
        $admin->assignRole('Administrateur système');

        $dg = User::create([
            'name' => 'Jean DG',
            'email' => 'dg@archivage.com',
            'password' => Hash::make('password'),
            'department_id' => null,
            'service_id' => null,
        ]);
        $dg->assignRole('Directeur général');


        $dirFinances = User::create([
            'name' => 'Marc Directeur Finances',
            'email' => 'dir.finances@archivage.com',
            'password' => Hash::make('password'),
            'department_id' => $deptFinances->id ?? null,
            'service_id' => null,
        ]);
        $dirFinances->assignRole('Directeur de direction');


        $chefCompta = User::create([
            'name' => 'Alice Chef Compta',
            'email' => 'chef.compta@archivage.com',
            'password' => Hash::make('password'),
            'department_id' => $deptFinances->id ?? null,
            'service_id' => $serviceCompta->id ?? null,
        ]);
        $chefCompta->assignRole('Chef de service');

        $agentRH = User::create([
            'name' => 'Paul Agent RH',
            'email' => 'agent.rh@archivage.com',
            'password' => Hash::make('password'),
            'department_id' => $deptRH->id ?? null,
            'service_id' => $serviceRecrutement->id ?? null,
        ]);
        $agentRH->assignRole('Agent administratif');

        $agentDirect = User::create([
            'name' => 'Sophie Secrétaire Direction',
            'email' => 'sophie@archivage.com',
            'password' => Hash::make('password'),
            'department_id' => $deptFinances->id ?? null,
            'service_id' => null,
        ]);
        $agentDirect->assignRole('Secrétaire');
    }
}



