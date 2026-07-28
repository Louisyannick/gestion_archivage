<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();


        $permissions = [
            // --- Module Archives ---
            'creer archives',
            'modifier archives',
            'consulter archives',
            'supprimer archives',
            'telecharger archives',
            'valider archives',
            'signer archives',
            'rejeter archives',

            // --- Module Utilisateurs ---
            'voir utilisateurs',
            'creer utilisateurs',
            'modifier utilisateurs',
            'supprimer utilisateurs',

            // --- Module Structures (Départements & Services) ---
            'voir structures',
            'creer structures',
            'modifier structures',
            'supprimer structures',

            // --- Module Configuration Entreprise & Audit ---
            'gerer entreprise',
            'voir logs activite',
        ];

        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $adminSysteme = Role::findOrCreate('Administrateur système', 'web');
        $dg           = Role::findOrCreate('Directeur général', 'web');
        $supervision  = Role::findOrCreate('Président / Ministre', 'web');
        $directeur    = Role::findOrCreate('Directeur de direction', 'web');
        $chefService  = Role::findOrCreate('Chef de service', 'web');
        $secretaire   = Role::findOrCreate('Secrétaire', 'web');
        $agent        = Role::findOrCreate('Agent administratif', 'web');


        $adminSysteme->syncPermissions(Permission::all());


        $dg->givePermissionTo([
            'consulter archives', 'telecharger archives', 'valider archives', 'rejeter archives', 'signer archives',
            'voir utilisateurs', 'voir structures', 'voir logs activite'
        ]);

        $supervision->givePermissionTo([
            'consulter archives', 'telecharger archives',
            'voir utilisateurs', 'voir structures', 'voir logs activite'
        ]);

        $directeur->givePermissionTo([
            'creer archives', 'modifier archives', 'consulter archives', 'telecharger archives', 'valider archives', 'rejeter archives', 'signer archives',
            'voir utilisateurs', 'modifier utilisateurs', // Pour manager ses subordonnés
            'voir structures'
        ]);

        $chefService->givePermissionTo([
            'creer archives', 'modifier archives', 'consulter archives', 'telecharger archives', 'valider archives', 'rejeter archives',
            'voir utilisateurs', 'voir structures'
        ]);

        $secretaire->givePermissionTo([
            'creer archives', 'modifier archives', 'consulter archives', 'telecharger archives',
            'voir utilisateurs', 'voir structures'
        ]);

        $agent->givePermissionTo([
            'creer archives', 'consulter archives', 'telecharger archives',
            'voir utilisateurs'
        ]);
    }
}
