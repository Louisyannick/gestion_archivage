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

class DocumentController extends Controller
{

public function index()
{
      $user = User::find(Auth::id() ?? 1); // Plus simple que User::find(Auth::id())
    $query = Document::with(['user', 'department', 'service', 'approvals']);

    // 1. Les "Super-Privilégiés" : Voient TOUT
    if ($user->hasAnyRole(['Administrateur système', 'Directeur général', 'Président / Ministre'])) {
        // Pas de filtre where
    }

    // 2. Les "Niveau Direction" (Directeurs, Secrétaires de direction, Sophie)
    // On vérifie s'ils ont un département mais pas de service, OU le rôle spécifique
    elseif ($user->hasRole('Directeur de direction') || ($user->department_id && !$user->service_id)) {
        $query->where('department_id', $user->department_id);
    }

    // 3. Les "Niveau Service" (Chefs de service, Agents)
    else {
        $query->where('service_id', $user->service_id);
    }

    $documents = $query->latest()->paginate(15);

    // Pour ton formulaire (Modal)
    $departments = Department::all();
    $services = Service::all();

    // On définit explicitement $isAdmin pour la vue Blade
    $isAdmin = $user->hasAnyRole(['Administrateur système', 'Directeur général']);

    return view('documents.index', compact('documents', 'departments', 'services', 'isAdmin', 'user'));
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

    public function preview(Document $document)
    {

        $fullPath = storage_path('app/private/' . ltrim($document->file_path, '/'));


        $fullPath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $fullPath);


        if (!file_exists($fullPath)) {

            abort(404, "Le fichier n'existe pas dans le dossier private/archives.");
        }


        $mimeType = mime_content_type($fullPath);


        return response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . $document->title . '"'
        ]);
    }
    /**
     * Update the specified resource in storage.
     */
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

    public function download(Document $document)
    {
        if (!Storage::disk('local')->exists($document->file_path)) {
            abort(404);
        }

        $this->logAction($document, 'downloaded', "Téléchargement du document : {$document->reference}");

        $path = storage_path('app/' . $document->file_path);
        $friendlyName = Str::slug($document->title) . '.' . $document->file_extension;

        return response()->download($path, $friendlyName);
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

        $document = Document::withTrashed()->findOrFail($id);

        try {
            return DB::transaction(function () use ($document) {

                foreach ($document->versions()->withTrashed()->get() as $version) {
                    if (Storage::disk('local')->exists($version->file_path)) {
                        Storage::disk('local')->delete($version->file_path);
                    }
                }


                $document->approvals()->forceDelete();
                $document->versions()->forceDelete();
                $document->forceDelete();

                return back()->with('success', 'Document et fichiers supprimés définitivement.');
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors de la suppression définitive.');
        }
    }

        public function restore($id)
    {
        $document = Document::withTrashed()->findOrFail($id);


        $document->restore();
        $document->versions()->restore();
        $document->approvals()->restore();

        return back()->with('success', 'Document restauré avec succès !');
    }

    public function trashed() {
        $documents = Document::onlyTrashed()->with(['user', 'department', 'service', 'approvals'])->paginate(10);
        return view('documents.trashed', compact('documents'));
    }
}
