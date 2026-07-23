<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Http\Requests\StoreActivityLogRequest;
use App\Http\Requests\UpdateActivityLogRequest;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
{
    // 🌟 OPTIMISÉ : Chargement des relations + EXCLUSION des logs de signature
    $query = Activity::with(['causer', 'subject'])
        // Exclut le canal 'signature' ou 'signatures' (si log_name est utilisé)
        ->whereNotIn('log_name', ['signature', 'signatures'])
        // Exclut aussi par type de modèle au cas où (ex: App\Models\Signature)
        ->where('subject_type', '!=', \App\Models\DocumentSignatureLog::class);

    // --- 1. BARRE DE RECHERCHE ---
    if ($request->filled('search')) {
        $search = $request->search;
        $query->where(function($q) use ($search) {
            $q->where('description', 'like', "%{$search}%")
              ->orWhere('log_name', 'like', "%{$search}%") // Canal/Module (ex: documents, users)
              ->orWhere('event', 'like', "%{$search}%")    // Action (created, updated, deleted)
              ->orWhere('subject_type', 'like', "%{$search}%")
              // Recherche dans le nom ou l'email de l'utilisateur qui a fait l'action
              ->orWhereHasMorph('causer', [\App\Models\User::class], function($userQuery) use ($search) {
                  $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
              });
        });
    }

    // --- 2. FILTRE PAR CANAL / MODULE (Optionnel) ---
    if ($request->filled('log_name')) {
        $query->where('log_name', $request->log_name);
    }

    // --- 3. FILTRE PAR PLAGE DE DATES ---
    if ($request->filled('date_from')) {
        $query->whereDate('created_at', '>=', $request->date_from);
    }

    // --- 4. EXCLUSION DES LOGS DE SIGNATURE ---
    if ($request->filled('date_to')) {
        $query->whereDate('created_at', '<=', $request->date_to);
    }

    // Récupération des logs paginés et triés du plus récent au plus ancien
    $logs = $query->latest()->paginate(20)->withQueryString();

    // Récupération de la liste des modules (en excluant 'signature' du filtre déroulant aussi)
    $logNames = Activity::whereNotIn('log_name', ['signature', 'signatures'])
        ->select('log_name')
        ->distinct()
        ->pluck('log_name');

    return view('logs.index', compact('logs', 'logNames'));
}

    public function signatures(Request $request)
    {
        // On cible uniquement le canal 'signatures'
        $query = Activity::with(['causer', 'subject'])
            ->where('log_name', 'signatures');

        $this->applyFilters($query, $request);

        $logs = $query->latest()->paginate(20)->withQueryString();

        return view('logs.signatures', compact('logs'));
    }

    /**
     * Méthode réutilisable pour appliquer la recherche et les filtres de dates
     */
    private function applyFilters($query, Request $request)
    {
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('event', 'like', "%{$search}%")
                  ->orWhereHasMorph('causer', [\App\Models\User::class], function($userQuery) use ($search) {
                      $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                  })
                  ->orWhereHasMorph('subject', [\App\Models\Document::class], function($docQuery) use ($search) {
                      $docQuery->where('title', 'like', "%{$search}%")
                               ->orWhere('reference', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }
    }
    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreActivityLogRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(ActivityLog $activityLog)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ActivityLog $activityLog)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateActivityLogRequest $request, ActivityLog $activityLog)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ActivityLog $activityLog)
    {
        //
    }
}
