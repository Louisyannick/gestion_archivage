<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Service;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
   public function run(): void
    {

        $deptFinances = Department::where('code', 'FIN')->first();
        $deptRH = Department::where('code', 'RH')->first();

        if ($deptFinances) {
            Service::create([
                'name' => 'Comptabilité',
                'code' => 'COMPTA',
                'department_id' => $deptFinances->id
            ]);

            Service::create([
                'name' => 'Trésorerie',
                'code' => 'TRESOR',
                'department_id' => $deptFinances->id
            ]);
        }

        if ($deptRH) {
            Service::create([
                'name' => 'Recrutement',
                'code' => 'RECRUT',
                'department_id' => $deptRH->id
            ]);

            Service::create([
                'name' => 'Paie et Formation',
                'code' => 'PAIE',
                'department_id' => $deptRH->id
            ]);
        }
    }
}
