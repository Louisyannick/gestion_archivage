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

        // 1. Définir les noms des permissions
        $permissions = [
        'creer archives',
            'modifier archives',
            'consulter archives',
            'supprimer archives',
            'telecharger archives',
            'valider archives',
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

            // --- Module Configuration Entreprise ---
            'gerer entreprise',
            'voir logs activite',
        ];

        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // 2. Création des Rôles spécifiques
        $adminSysteme = Role::findOrCreate('Administrateur système', 'web');
        $dg           = Role::findOrCreate('Directeur général', 'web');
        $supervision  = Role::findOrCreate('Président / Ministre', 'web');
        $directeur    = Role::findOrCreate('Directeur de direction', 'web');
        $chefService  = Role::findOrCreate('Chef de service', 'web');
        $secretaire   = Role::findOrCreate('Secrétaire', 'web');
        $agent        = Role::findOrCreate('Agent administratif', 'web');

        // 3. Attribution des Permissions

       // 3. Attribution des Permissions

        // --- ADMIN SYSTEME ---
        // Accès total absolu
        $adminSysteme->syncPermissions(Permission::all());

        // --- DIRECTEUR GÉNÉRAL & MINISTRE ---
        // Ils voient tout le monde et toutes les structures, mais ne créent pas forcément les users techniques
        $dg->givePermissionTo([
            'consulter archives', 'telecharger archives', 'valider archives', 'rejeter archives',
            'voir utilisateurs', 'voir structures', 'voir logs activite'
        ]);

        $supervision->givePermissionTo([
            'consulter archives', 'telecharger archives',
            'voir utilisateurs', 'voir structures', 'voir logs activite'
        ]);

        // --- DIRECTEUR DE DIRECTION ---
        // Il gère son personnel et voit les structures de son niveau
        $directeur->givePermissionTo([
            'creer archives', 'modifier archives', 'consulter archives', 'telecharger archives', 'valider archives', 'rejeter archives',
            'voir utilisateurs', 'modifier utilisateurs', // Pour gérer ses subordonnés
            'voir structures'
        ]);

        // --- CHEF DE SERVICE ---
        $chefService->givePermissionTo([
            'creer archives', 'modifier archives', 'consulter archives', 'telecharger archives', 'valider archives', 'rejeter archives',
            'voir utilisateurs', 'voir structures'
        ]);

        // --- SECRÉTAIRE ---
        $secretaire->givePermissionTo([
            'creer archives', 'modifier archives', 'consulter archives', 'telecharger archives',
            'voir utilisateurs', 'voir structures'
        ]);

        // --- AGENT ADMINISTRATIF ---
        $agent->givePermissionTo([
            'creer archives', 'consulter archives', 'telecharger archives',
            'voir utilisateurs' // Pour pouvoir sélectionner un destinataire par exemple
        ]);
    }
}

