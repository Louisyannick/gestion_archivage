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
        // Oublier le cache des permissions Spatie pour repartir sur une base propre
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Définir les noms des permissions
        $permissions = [
            // --- Module Archives ---
            'creer archives',
            'modifier archives',
            'consulter archives',
            'supprimer archives',
            'telecharger archives',
            'valider archives',
            'signer archives', // 🌟 Correction de la coquille 'arichives'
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

        // 2. Création des Rôles spécifiques conformes à la hiérarchie
        $adminSysteme = Role::findOrCreate('Administrateur système', 'web');
        $dg           = Role::findOrCreate('Directeur général', 'web');
        $supervision  = Role::findOrCreate('Président / Ministre', 'web');
        $directeur    = Role::findOrCreate('Directeur de direction', 'web');
        $chefService  = Role::findOrCreate('Chef de service', 'web');
        $secretaire   = Role::findOrCreate('Secrétaire', 'web');
        $agent        = Role::findOrCreate('Agent administratif', 'web');

        // 3. Attribution des Permissions selon le niveau hiérarchique

        // --- ADMINISTRATEUR SYSTÈME ---
        // Accès total absolu (Configuration, Users, Structures et Logs)
        $adminSysteme->syncPermissions(Permission::all());

        // --- DIRECTEUR GÉNÉRAL ---
        // Pouvoir décisionnel suprême : Validation, Rejet et Signature
        $dg->givePermissionTo([
            'consulter archives', 'telecharger archives', 'valider archives', 'rejeter archives', 'signer archives',
            'voir utilisateurs', 'voir structures', 'voir logs activite'
        ]);

        // --- PRÉSIDENT D’ENTREPRISE / MINISTRE ---
        // Accès de supervision pure : Voit et contrôle tout sans interférer dans la production directe
        $supervision->givePermissionTo([
            'consulter archives', 'telecharger archives',
            'voir utilisateurs', 'voir structures', 'voir logs activite'
        ]);

        // --- DIRECTEUR DE DIRECTION ---
        // Gestion de sa direction : Production, Validation et Signature à son niveau d'ordonnancement
        $directeur->givePermissionTo([
            'creer archives', 'modifier archives', 'consulter archives', 'telecharger archives', 'valider archives', 'rejeter archives', 'signer archives',
            'voir utilisateurs', 'modifier utilisateurs', // Pour manager ses subordonnés
            'voir structures'
        ]);

        // --- CHEF DE SERVICE ---
        // Validation intermédiaire et gestion opérationnelle (Pas de droit de signature finale)
        $chefService->givePermissionTo([
            'creer archives', 'modifier archives', 'consulter archives', 'telecharger archives', 'valider archives', 'rejeter archives',
            'voir utilisateurs', 'voir structures'
        ]);

        // --- SECRÉTAIRE ---
        // Préparation, numérisation et routage des documents
        $secretaire->givePermissionTo([
            'creer archives', 'modifier archives', 'consulter archives', 'telecharger archives',
            'voir utilisateurs', 'voir structures'
        ]);

        // --- AGENT ADMINISTRATIF ---
        // Consultation et versement de documents de base
        $agent->givePermissionTo([
            'creer archives', 'consulter archives', 'telecharger archives',
            'voir utilisateurs'
        ]);
    }
}
