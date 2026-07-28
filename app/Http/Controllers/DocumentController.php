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


    $query = Document::with(['user', 'department', 'service', 'approvals', 'shares']);


    if (!$user->hasAnyRole(['Administrateur système', 'Directeur général', 'Président / Ministre'])) {

        $query->where(function ($mainQuery) use ($user) {


            $mainQuery->where('user_id', $user->id)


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

        $query->where(function ($q) use ($user) {
            $q->where('status', '!=', 'draft')
                ->orWhere('user_id', $user->id);
        });
    }

    if ($request->filled('status')) {
        $statusFilter = $request->status == 'approved' ? 'validated' : $request->status;
        $query->where('status', $statusFilter);
    }


    if ($request->filled('origin')) {
        if ($request->origin == 'internal') {
            $query->where('is_internal', true);
        } elseif ($request->origin == 'external') {
            $query->where('is_internal', false);
        }
    }


    if ($request->filled('department_id') && $user->hasAnyRole(['Administrateur système', 'Directeur général'])) {
        $query->where('department_id', $request->department_id);
    }


    if ($request->filled('service_id')) {
        $query->where('service_id', $request->request->get('service_id'));
    }


    if ($request->filled('search')) {
        $searchTerm = $request->search;
        $query->where(function ($q) use ($searchTerm) {
            $q->where('reference', 'like', "%{$searchTerm}%")
                ->orWhere('title', 'like', "%{$searchTerm}%");
        });
    }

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


        $request->validate([
            'title' => 'required|string|max:255',
            'file' => 'required|file|mimes:pdf,docx,xlsx,jpg,png|max:10240',
            'department_id' => $user->hasRole('Administrateur système') ? 'required|exists:departments,id' : 'nullable',
            'service_id' => 'nullable|exists:services,id',
            'category' => 'nullable|string',
        ]);

        try {
            return DB::transaction(function () use ($request, $user) {
                $file = $request->file('file');


                $departmentId = $user->hasRole('Administrateur système')
                    ? $request->department_id
                    : $user->department_id;

                $dept = Department::findOrFail($departmentId);


                $path = 'archives/' . strtoupper($dept->code) . '/' . date('Y');
                $fullPath = $file->store($path, 'local');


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
                    'service_id' => $request->service_id,
                    'current_version' => '1.0'
                ]);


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

            if (isset($fullPath)) {
                Storage::disk('local')->delete($fullPath);
            }
            return back()->withErrors('Erreur lors de l\'archivage : ' . $e->getMessage());
        }
    }

    public function storeInternal(Request $request)
    {
        $user = User::find(Auth::id() ?? 1);

        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'department_id' => $user->hasRole('Administrateur système') ? 'required|exists:departments,id' : 'nullable',
            'service_id' => 'nullable|exists:services,id',
            'category' => 'nullable|string',
        ]);

        try {
            return DB::transaction(function () use ($request, $user) {


                $departmentId = $user->hasRole('Administrateur système')
                    ? $request->department_id
                    : $user->department_id;

                $serviceId = $user->hasRole('Administrateur système')
                    ? $request->service_id
                    : $user->service_id;

                $document = Document::create([
                    'title' => $request->title,
                    'description' => $request->description ?? 'Document rédigé en interne',
                    'content' => $request->content,
                    'is_internal' => true,
                    'file_path' => null,
                    'file_extension' => 'pdf',
                    'file_size' => 0,
                    'category' => $request->category ?? 'Note Interne',
                    'status' => 'draft',
                    'user_id' => $user->id,
                    'department_id' => $departmentId,
                    'service_id' => $serviceId,
                    'current_version' => '1.0'
                ]);


                DocumentVersion::create([
                    'document_id' => $document->id,
                    'file_path' => null,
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

        $document = Document::with([
            'user',
            'department',
            'service',
            'signer'
        ])->findOrFail($document->id);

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

        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required',
            'comment' => 'required|string',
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

                DocumentVersion::create([
                    'document_id' => $document->id,
                    'file_path' => $document->file_path,
                    'version_number' => $newVersionNumber,
                    'user_id' => Auth::id(),
                    'notes' => $request->modification_note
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


            $path = 'archives/' . strtoupper($document->department->code) . '/' . date('Y');
            $fullPath = $file->store($path, 'local');


            $document->update([
                'file_path' => $fullPath,
                'current_version' => number_format($newVersion, 1),
                'status' => 'pending'
            ]);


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


        DB::transaction(function () use ($document, $image, $signaturePath, $request) {


            Storage::disk('public')->put($signaturePath, $image);


            $document->update([
                'is_signed' => true,
                'signed_at' => now(),
                'signed_by' => Auth::id(),
                'signature_path' => $signaturePath,
                'status' => 'validated'
            ]);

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

        $document = Document::withTrashed()->findOrFail($id);

        try {
            return DB::transaction(function () use ($document) {


                foreach ($document->versions()->get() as $version) {
                    if ($version->file_path && Storage::disk('local')->exists($version->file_path)) {
                        Storage::disk('local')->delete($version->file_path);
                    }
                }


                if ($document->signature_path && Storage::disk('public')->exists($document->signature_path)) {
                    Storage::disk('public')->delete($document->signature_path);
                }


                $document->approvals()->forceDelete();
                $document->versions()->forceDelete();

                $document->forceDelete();

                return back()->with('success', 'Document et fichiers associés supprimés définitivement.');
            });
        } catch (\Exception $e) {

            Log::error("Échec de la suppression définitive du document ID {$id} : " . $e->getMessage(), [
                'exception' => $e
            ]);

            return back()->withErrors('Erreur lors de la suppression définitive : ' . $e->getMessage());
        }
    }

    public function restore($id)
    {

        $document = Document::withTrashed()->findOrFail($id);


        $document->restore();

        $document->versions()->withTrashed()->restore();

        if (method_exists($document->approvals()->getRelated(), 'bootSoftDeletes')) {
            $document->approvals()->withTrashed()->restore();
        }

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

        $user = Auth::user();


        $query = Document::with(['user', 'department', 'service', 'shares'])
            ->whereHas('shares', function ($shareQuery) use ($user) {
                $shareQuery->where(function ($q) use ($user) {
                    $q->where('shared_with_user_id', $user->id)
                        ->orWhere('shared_with_department_id', $user->department_id)
                        ->orWhere('shared_with_service_id', $user->service_id);
                });
            });

        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('reference', 'like', "%{$searchTerm}%")
                    ->orWhere('title', 'like', "%{$searchTerm}%");
            });
        }


        $documents = $query->latest()->paginate(15)->withQueryString();


        $departments = \App\Models\Department::all();
        $users = \App\Models\User::where('id', '!=', $user->id)->get();

        return view('documents.shared', compact('documents', 'user', 'departments', 'users'));
    }
}
