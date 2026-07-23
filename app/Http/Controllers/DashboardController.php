<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = User::find(Auth::id() ?? 1);

        // Initialisation de la requête de base selon les permissions
        $query = Document::query();

        if ($user->hasAnyRole(['Administrateur système', 'Directeur général', 'Président / Ministre'])) {
            // Accès total, pas de filtre
        } elseif ($user->hasRole('Directeur de direction')) {
            $query->where('department_id', $user->department_id); // Note: Assure-toi que department_id correspond bien à ta direction
        } elseif ($user->hasRole('Chef de service')) {
            $query->where('service_id', $user->service_id);
        } else {
            // Pour les agents/secrétaires (ex: Sophie), on filtre par leur propre ID
            $query->where('user_id', $user->id);
        }

        // 1. Documents Archivés / Validés
        // 💡 Uniformisation : on utilise
        $archivedCount = (clone $query)->where('status', 'validated')->count();

        // 2. Documents Rejetés
        $rejectedCount = (clone $query)->where('status', 'rejected')->count();

        // 3. Documents en Attente
        if ($user->hasAnyRole(['Administrateur système', 'Directeur général', 'Directeur de direction', 'Chef de service'])) {
            $pendingCount = (clone $query)->where('status', 'pending')->count();
        } else {
            $pendingCount = 0;
        }

        // 4. RÉSOLUTION BUG : On applique le filtre de rôle ($query) aux documents validés du Directeur
        $documentsValides = (clone $query)->where('status', 'validated')
            ->orderBy('updated_at', 'desc') // Ou 'validated_at' si ta colonne existe dans document_signatures_logs
            ->take(10)
            ->get();

        $usersCount = User::count();

        return view('dashboard', compact(
            'pendingCount',
            'rejectedCount',
            'archivedCount',
            'usersCount',
            'documentsValides'
        ));
    }
}
