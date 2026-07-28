<?php

namespace Database\Seeders;

use App\Models\Document;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage; // Crucial pour la gestion des fichiers

class DocumentSeeder extends Seeder
{
    public function run(): void
    {

        if (!Storage::disk('private')->exists('documents')) {
            Storage::disk('private')->makeDirectory('documents');
        }

        Storage::disk('private')->put('documents/budget_2026.pdf', 'Contenu fictif : Rapport Budgétaire Annuel 2026');
        Storage::disk('private')->put('documents/factures_mars.pdf', 'Contenu fictif : Listing des factures fournisseurs');
        Storage::disk('private')->put('documents/contrat_paul.pdf', 'Contenu fictif : Contrat de travail confidentiel');
        Storage::disk('private')->put('documents/note_service.pdf', 'Contenu fictif : Note de service interne');


        $dirFinances = User::where('email', 'dir.finances@archivage.com')->first();
        $chefCompta  = User::where('email', 'chef.compta@archivage.com')->first();
        $agentRH     = User::where('email', 'agent.rh@archivage.com')->first();
        $sophie      = User::where('email', 'sophie@archivage.com')->first();

        Document::create([
            'title'         => 'Rapport Budgétaire 2026',
            'reference'     => 'FIN-2026-001',
            'description'   => 'Document stratégique de la direction des finances.',
            'file_path'     => 'documents/budget_2026.pdf',
            'status'        => 'validated',
            'user_id'       => $dirFinances->id,
            'department_id' => $dirFinances->department_id,
            'service_id'    => null,
        ]);


        Document::create([
            'reference'     => 'ARC-DIR-2026-0002',
            'title'         => 'Note de Service Interne',
            'description'   => 'Brouillon de la note de service.',
            'file_path'     => 'documents/note_service.pdf',
            'file_extension'=> 'pdf',
            'file_size'     => 512,
            'status'        => 'draft',
            'category'      => 'Administratif',
            'user_id'       => $sophie->id,
            'department_id' => $sophie->department_id,
            'service_id'    => null,
        ]);

        Document::create([
            'title'         => 'Contrat Travail - Paul RH',
            'reference'     => 'RH-2026-012',
            'description'   => 'Dossier de recrutement de l\'agent Paul.',
            'file_path'     => 'documents/contrat_paul.pdf',
            'status'        => 'rejected',
            'user_id'       => $agentRH->id,
            'department_id' => $agentRH->department_id,
            'service_id'    => $agentRH->service_id,
        ]);

        Document::create([
            'title'         => 'Note de Service - Direction',
            'reference'     => 'NOTE-2026-003',
            'description'   => 'Circulaire interne rédigée par le secrétariat.',
            'file_path'     => 'documents/note_service.pdf',
            'status'        => 'pending',
            'user_id'       => $sophie->id,
            'department_id' => $sophie->department_id,
            'service_id'    => null,
        ]);
    }
}
