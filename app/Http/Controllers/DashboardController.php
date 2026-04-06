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
   // Initialisation des requêtes
    $pendingQuery = Document::where('status', 'pending');
    $rejectedQuery = Document::where('status', 'rejected');

    // Filtrage par Rôle
    if ($user->hasAnyRole(['Administrateur système', 'Directeur général', 'Président / Ministre'])) {
        // Le DG voit tous les rejets et toutes les attentes du pays
    } elseif ($user->hasRole('Directeur de direction')) {
        $pendingQuery->where('department_id', $user->department_id);
        $rejectedQuery->where('department_id', $user->department_id);
    } else {
        // Sophie voit uniquement SES documents rejetés ou ceux de son service
        $pendingQuery->where('service_id', $user->service_id);
        $rejectedQuery->where('service_id', $user->service_id);
    }

    $pendingCount = $pendingQuery->count();
    $rejectedCount = $rejectedQuery->count();
    $users = User::all()->count();

    return view('dashboard', compact('pendingCount', 'users', 'rejectedCount'));
}
}
