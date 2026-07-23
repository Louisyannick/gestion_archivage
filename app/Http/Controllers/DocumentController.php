<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\User;
use App\Models\Department;
use App\Models\DocumentVersion;
use App\Models\ActivityLog;
use App\Models\Service;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;

class DocumentController extends Controller
{
    public function index(Request $request)
{
    $user = User::find(Auth::id() ?? 1);

    // 1. Chargement des relations
    $query = Document::with(['user', 'department', 'service', 'approvals', 'shares']);

    // --- 1. SÉCURITÉ ET DROITS D'ACCÈS COLLABORATIFS ---
    if (!$user->hasAnyRole(['Administrateur système', 'Directeur général', 'Président / Ministre'])) {

        $query->where(function ($mainQuery) use ($user) {

            // Soit l'utilisateur est l'AUTEUR direct du document (Priorité absolue)
            $mainQuery->where('user_id', $user->id)

                // Option A : OU ALORS l'utilisateur a accès via sa hiérarchie de base
                ->orWhere(function ($subQuery) use ($user) {
                    if ($user->hasRole('Directeur de direction') || ($user->department_id && !$user->service_id)) {
                        $subQuery->where('department_id', $user->department_id);
                    } else {
                        $subQuery->where(function ($q) use ($user) {
                            $q->where('service_id', $user->service_id ?? 0)
                                ->orWhere(function ($q2) use ($user) {
                                    $q2->where('department_id', $user->department_id)
                                        ->whereNull('service_id');
                                });
                        });
                    }
                })

                // Option B : OU ALORS le document lui a été partagé
                ->orWhereHas('shares', function ($shareQuery) use ($user) {
                    $shareQuery->where(function ($q) use ($user) {
                        $q->where('shared_with_user_id', $user->id);

                        if ($user->department_id) {
                            $q->orWhere('shared_with_department_id', $user->department_id);
                        }
                        if ($user->service_id) {
                            $q->orWhere('shared_with_service_id', $user->service_id);
                        }
                    });
                });
        });

        // SÉCURITÉ DES BROUILLONS : Si un document est un brouillon (draft), SEUL l'auteur peut le voir
        $query->where(function ($q) use ($user) {
            $q->where('status', '!=', 'draft')
                ->orWhere('user_id', $user->id);
        });
    }

    // --- 2. SYSTÈME DE FILTRES DYNAMIQUES ---

    // A. Filtre par Statut
    if ($request->filled('status')) {
        $statusFilter = $request->status == 'approved' ? 'validated' : $request->status;
        $query->where('status', $statusFilter);
    }

    // B. Filtre Interne / Externe
    if ($request->filled('origin')) {
        if ($request->origin == 'internal') {
            $query->where('is_internal', true);
        } elseif ($request->origin == 'external') {
            $query->where('is_internal', false);
        }
    }

    // C. Filtre par Département (SÉCURISÉ : Uniquement pour Admin/DG)
    if ($request->filled('department_id') && $user->hasAnyRole(['Administrateur système', 'Directeur général'])) {
        $query->where('department_id', $request->department_id);
    }

    // 🌟 NOUVEAU : C-bis. Filtre par Service (SÉCURISÉ)
    if ($request->filled('service_id')) {
        $query->where('service_id', $request->request->get('service_id'));
    }

    // D. Recherche par mot-clé
    if ($request->filled('search')) {
        $searchTerm = $request->search;
        $query->where(function ($q) use ($searchTerm) {
            $q->where('reference', 'like', "%{$searchTerm}%")
                ->orWhere('title', 'like', "%{$searchTerm}%");
        });
    }

    // --- 3. EXÉCUTION & PAGINATION ---
    $documents = $query->latest()->paginate(15)->withQueryString();

    $departments = Department::all();
    $services = Service::all();
    $users = User::where('id', '!=', $user->id)->get();
    $isAdmin = $user->hasAnyRole(['Administrateur système', 'Directeur général']);

    return view('documents.index', compact('documents', 'departments', 'services', 'isAdmin', 'user', 'users'));
}

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $user = User::find(Auth::id() ?? 1);

        // 1. Validation dynamique
        $request->validate([
            'title' => 'required|string|max:255',
            'file' => 'required|file|mimes:pdf,docx,xlsx,jpg,png|max:10240',
            // Si admin, le département est obligatoire. Si Sophie, on s'en fiche (on va le forcer).
            'department_id' => $user->hasRole('Administrateur système') ? 'required|exists:departments,id' : 'nullable',
            'service_id' => 'nullable|exists:services,id',
            'category' => 'nullable|string',
        ]);

        try {
            return DB::transaction(function () use ($request, $user) {
                $file = $request->file('file');

                // 2. Sécurisation des IDs (Force le département de Sophie)
                $departmentId = $user->hasRole('Administrateur système')
                    ? $request->department_id
                    : $user->department_id;

                $dept = Department::findOrFail($departmentId);

                // 3. Stockage physique organisé
                $path = 'archives/' . strtoupper($dept->code) . '/' . date('Y');
                $fullPath = $file->store($path, 'local');

                // 4. Création du Document Principal
                $document = Document::create([
                    'title' => $request->title,
                    'description' => $request->description ?? 'Aucune description',
                    'file_path' => $fullPath,
                    'file_extension' => $file->getClientOriginalExtension(),
                    'file_size' => $file->getSize(),
                    'category' => $request->category ?? 'Général',
                    'status' => 'pending',
                    'user_id' => $user->id,
                    'department_id' => $departmentId,
                    'service_id' => $request->service_id, // Sera null si Sophie n'en choisit pas
                    'current_version' => '1.0'
                ]);

                // 5. Création de la Version 1.0
                DocumentVersion::create([
                    'document_id' => $document->id,
                    'file_path' => $fullPath,
                    'version_number' => '1.0',
                    'user_id' => $user->id,
                    'notes' => 'Version initiale'
                ]);

                return redirect()->route('documents.index')->with('success', 'Document archivé et V1.0 créée.');
            });
        } catch (\Exception $e) {
            // En cas d'erreur, on supprime le fichier s'il a été uploader pour ne pas encombrer le serveur
            if (isset($fullPath)) {
                Storage::disk('local')->delete($fullPath);
            }
            return back()->withErrors('Erreur lors de l\'archivage : ' . $e->getMessage());
        }
    }

    public function storeInternal(Request $request)
    {
        $user = User::find(Auth::id() ?? 1);

        // 1. Validation : 'file' disparaît au profit de 'content'
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string', // Le contenu HTML de CKEditor
            'department_id' => $user->hasRole('Administrateur système') ? 'required|exists:departments,id' : 'nullable',
            'service_id' => 'nullable|exists:services,id',
            'category' => 'nullable|string',
        ]);

        try {
            return DB::transaction(function () use ($request, $user) {

                // 2. Sécurisation des IDs (identique à ta fonction store)
                $departmentId = $user->hasRole('Administrateur système')
                    ? $request->department_id
                    : $user->department_id;

                $serviceId = $user->hasRole('Administrateur système')
                    ? $request->service_id
                    : $user->service_id;

                // 3. Création du Document Interne
                // Note : file_path est null car le PDF sera généré à la validation
                $document = Document::create([
                    'title' => $request->title,
                    'description' => $request->description ?? 'Document rédigé en interne',
                    'content' => $request->content, // Stockage du texte
                    'is_internal' => true,
                    'file_path' => null,
                    'file_extension' => 'pdf', // On anticipe le format final
                    'file_size' => 0,
                    'category' => $request->category ?? 'Note Interne',
                    'status' => 'draft', // On commence en brouillon pour la rédaction
                    'user_id' => $user->id,
                    'department_id' => $departmentId,
                    'service_id' => $serviceId,
                    'current_version' => '1.0'
                ]);

                // 4. Logique de versionnement (Optionnel pour un brouillon)
                // On peut créer la version initiale même sans fichier pour l'historique
                DocumentVersion::create([
                    'document_id' => $document->id,
                    'file_path' => null, // Pas encore de fichier physique
                    'version_number' => '1.0',
                    'user_id' => $user->id,
                    'notes' => 'Création initiale du contenu interne (Brouillon)'
                ]);

                return redirect()->route('documents.index')
                    ->with('success', 'Le brouillon a été créé. Vous pouvez continuer à le modifier avant validation.');
            });
        } catch (\Exception $e) {
            return back()->withErrors('Erreur lors de la création interne : ' . $e->getMessage());
        }
    }
    public function createInternal()
    {
        $user = User::find(Auth::id() ?? 1);
        $departments = Department::all();
        $services = Service::all();
        return view('documents.create_internal', compact('departments', 'user', 'services'));
    }

    public function preview(Document $document)
    {
        // 🔥 toujours recharger proprement
        $document = Document::with([
            'user',
            'department',
            'service',
            'signer'
        ])->findOrFail($document->id);

        // 1. CAS INTERNE
        if ($document->is_internal && empty($document->file_path)) {

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
                'documents.document_template',
                ['document' => $document]
            )->setOptions([
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
            ]);

            return $pdf->stream($document->title . '.pdf');
        }

        // 2. CAS FICHIER
        $fullPath = storage_path('app/private/' . ltrim($document->file_path, '/'));
        $fullPath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $fullPath);

        if (!file_exists($fullPath)) {
            abort(404, "Fichier introuvable");
        }

        return response()->file($fullPath, [
            'Content-Type' => mime_content_type($fullPath),
            'Content-Disposition' => 'inline; filename="' . $document->title . '"'
        ]);
    }


    /**
     * Update the specified resource in storage.
     */

    public function editInternal(Document $document)
    {
        // Sécurité : on ne modifie que si c'est un document interne
        if (!$document->is_internal) {
            return back()->withErrors("Ce document ne peut pas être modifié car il provient d'un import externe.");
        }

        $departments = \App\Models\Department::all();
        return view('documents.edit_internal', compact('document', 'departments'));
    }

    public function updateInternal(Request $request, Document $document)
    {
        // 1. Validation : On ajoute la règle pour le motif de modification
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required',
            'comment' => 'required|string', // 🌟 Le champ obligatoire ajouté
        ]);

        try {
            DB::transaction(function () use ($request, $document) {

                $document->update([
                    'title' => $request->title,
                    'content' => $request->content,
                    'category' => $request->category ?? $document->category,
                    'status' => 'draft',
                ]);

                $newVersionNumber = number_format(
                    (float)$document->current_version + 0.1,
                    1,
                    '.',
                    ''
                );

                // 2. Historisation : On remplace la chaîne fixe par le contenu du formulaire
                DocumentVersion::create([
                    'document_id' => $document->id,
                    'file_path' => $document->file_path,
                    'version_number' => $newVersionNumber,
                    'user_id' => Auth::id(),
                    'notes' => $request->modification_note // 🌟 Note dynamique enregistrée ici
                ]);

                $document->updateQuietly([
                    'current_version' => $newVersionNumber
                ]);
            });

            // 🔥 CRUCIAL
            $document->refresh();

            return redirect()
                ->route('documents.index', $document->id)
                ->with('success', 'Document mis à jour avec succès.');
        } catch (\Exception $e) {
            return back()->withErrors('Erreur lors de la modification : ' . $e->getMessage());
        }
    }


    public function update(Request $request, Document $document)
    {
        $request->validate([
            'file' => 'required|file|mimes:pdf,docx,xlsx|max:10240',
            'comment' => 'required|string'
        ]);

        return DB::transaction(function () use ($request, $document) {
            $file = $request->file('file');
            $newVersion = (float)$document->current_version + 1.0;

            // Stockage du nouveau fichier
            $path = 'archives/' . strtoupper($document->department->code) . '/' . date('Y');
            $fullPath = $file->store($path, 'local');

            // Mise à jour du document maître
            $document->update([
                'file_path' => $fullPath,
                'current_version' => number_format($newVersion, 1),
                'status' => 'pending' // Repasse en validation
            ]);

            // Création de la nouvelle ligne de version
            DocumentVersion::create([
                'document_id' => $document->id,
                'file_path' => $fullPath,
                'version_number' => number_format($newVersion, 1),
                'user_id' => Auth::id(),
            ]);

            return back()->with('success', "Version $newVersion soumise pour validation.");
        });
    }


    public function sign(Request $request, Document $document)
    {
        $request->validate([
            'signature_data' => 'required'
        ]);

        $signatureData = $request->signature_data;

        if (preg_match('/^data:image\/png;base64,/', $signatureData)) {
            $signatureData = substr($signatureData, strpos($signatureData, ',') + 1);
        }

        $image = base64_decode($signatureData, true);

        if ($image === false) {
            return back()->withErrors("Signature invalide");
        }

        $imageName = 'signature_' . time() . '_' . $document->id . '.png';
        $signaturePath = 'signatures/' . $imageName;

        // On passe les variables nécessaires à la transaction avec "use"
        DB::transaction(function () use ($document, $image, $signaturePath, $request) {

            // 1. Sauvegarde de l'image sur le disque public
            Storage::disk('public')->put($signaturePath, $image);

            // 2. Mise à jour du document principal
            $document->update([
                'is_signed' => true,
                'signed_at' => now(),
                'signed_by' => Auth::id(),
                'signature_path' => $signaturePath,
                'status' => 'validated'
            ]);

            // 3. 🌟 SÉCURITÉ : Écriture du Log à l'intérieur de la transaction
            \App\Models\DocumentSignatureLog::create([
                'document_id'   => $document->id,
                'user_id'       => Auth::id(),
                'department_id' => Auth::user()->department_id,
                'action_type'   => 'signature',
                'signed_at'     => now(), // Utilise le helper now() plus court et identique
                'ip_address'    => $request->ip(),
                'user_agent'    => $request->userAgent(),
            ]);

            $document->refresh();
        });

        // 4. Génération du PDF physique après validation complète de la transaction
        if ($document->is_internal) {
            $document->refresh();
            $document->generatePhysicalPdf();
        }

        return back()->with('success', 'Document signé avec succès');
    }


    public function download($id)
    {
        $document = Document::withTrashed()->findOrFail($id);

        if (!Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'Fichier introuvable');
        }

        $this->logAction(
            $document,
            'downloaded',
            "Téléchargement du document : {$document->reference}"
        );

        $friendlyName = Str::slug($document->title)
            . '.'
            . ($document->file_extension ?: 'pdf');

        return response()->download(
            Storage::disk('local')->path($document->file_path)
        );
    }
    /**
     * Méthode privée pour centraliser les logs dans le contrôleur
     */
    private function logAction($document, $action, $description)
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'loggable_type' => get_class($document),
            'loggable_id' => $document->id,
            'description' => $description,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
    /**
     * Remove the specified resource from storage.
     */

    public function destroy(Document $document)
    {
        try {

            return DB::transaction(function () use ($document) {


                $document->versions()->delete();
                $document->approvals()->delete();


                $document->delete();

                return back()->with('success', 'Le document a été placé dans la corbeille.');
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Erreur : ' . $e->getMessage());
        }
    }

    public function forceDelete($id)
    {
        // On cherche le document, même s'il est dans la corbeille (withTrashed)
        $document = Document::withTrashed()->findOrFail($id);

        try {
            return DB::transaction(function () use ($document) {

                // 1. Suppression physique des fichiers associés à toutes les versions
                foreach ($document->versions()->get() as $version) {
                    if ($version->file_path && Storage::disk('local')->exists($version->file_path)) {
                        Storage::disk('local')->delete($version->file_path);
                    }
                }

                // 2. Suppression physique du fichier principal et de la signature si applicables
                if ($document->signature_path && Storage::disk('public')->exists($document->signature_path)) {
                    Storage::disk('public')->delete($document->signature_path);
                }

                // 3. Force delete des relations dépendantes pour éviter les violations de clés étrangères
                $document->approvals()->forceDelete();
                $document->versions()->forceDelete();

                // 4. Suppression définitive du document parent
                $document->forceDelete();

                return back()->with('success', 'Document et fichiers associés supprimés définitivement.');
            });
        } catch (\Exception $e) {
            // On écrit l'erreur complète dans les logs pour toi (le dev)
            Log::error("Échec de la suppression définitive du document ID {$id} : " . $e->getMessage(), [
                'exception' => $e
            ]);

            // On renvoie l'erreur explicite à l'interface avec ->withErrors()
            return back()->withErrors('Erreur lors de la suppression définitive : ' . $e->getMessage());
        }
    }

    public function restore($id)
    {
        // 1. Récupérer le document, même s'il est supprimé (Soft Deleted)
        $document = Document::withTrashed()->findOrFail($id);

        // 2. Restaurer le document principal
        $document->restore();

        // 3. CORRECTION : Restaurer les versions liées qui étaient supprimées
        $document->versions()->withTrashed()->restore();

        // 4. CORRECTION : Restaurer les approbations liées qui étaient supprimées
        // (Ajoute-le uniquement si ta table approvals utilise aussi le Trait SoftDeletes !)
        if (method_exists($document->approvals()->getRelated(), 'bootSoftDeletes')) {
            $document->approvals()->withTrashed()->restore();
        }

        // 5. Log de l'action (optionnel, selon ta logique)
        if (method_exists($this, 'logAction')) {
            $this->logAction($document, 'restored', "Restauration du document : {$document->reference}");
        }

        return back()->with('success', 'Document et ses dépendances restaurés avec succès !');
    }

    public function trashed()
    {
        $documents = Document::onlyTrashed()->with(['user', 'department', 'service', 'approvals'])->paginate(10);
        return view('documents.trashed', compact('documents'));
    }

    public function sharedWithMe(Request $request)
    {
        // 1. Récupérer l'utilisateur connecté
        $user = Auth::user();

        // 2. Extraire uniquement les documents partagés avec lui ou ses entités
        $query = Document::with(['user', 'department', 'service', 'shares'])
            ->whereHas('shares', function ($shareQuery) use ($user) {
                $shareQuery->where(function ($q) use ($user) {
                    $q->where('shared_with_user_id', $user->id)
                        ->orWhere('shared_with_department_id', $user->department_id)
                        ->orWhere('shared_with_service_id', $user->service_id);
                });
            });

        // 3. Appliquer le filtre de recherche par mot-clé si demandé
        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('reference', 'like', "%{$searchTerm}%")
                    ->orWhere('title', 'like', "%{$searchTerm}%");
            });
        }

        // 4. Récupérer les résultats paginés
        $documents = $query->latest()->paginate(15)->withQueryString();

        // 🌟 5. CHARGER LES DONNÉES POUR LES MODALES DE PARTAGE
        $departments = \App\Models\Department::all();
        $users = \App\Models\User::where('id', '!=', $user->id)->get(); // Tous les agents sauf l'utilisateur connecté

        // 6. Renvoyer vers la vue avec TOUTES les variables nécessaires
        return view('documents.shared', compact('documents', 'user', 'departments', 'users'));
    }
}
