<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Companie;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DepartmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
{
    // Récupération sécurisée de l'utilisateur connecté
    $user = User::find(Auth::id() ?? 1);
    
    // Initialisation de la requête avec la relation vers les entreprises
    $query = Department::with('companies');

    // --- 1. LOGIQUE DE SÉCURITÉ (RÔLES) ---
    if (!$user->hasAnyRole(['Administrateur système', 'Directeur général', 'Président / Ministre'])) {
        // Si c'est un Directeur ou un Chef de service, il ne voit QUE son département
        $query->where('id', $user->department_id);
    }

    // --- 2. BARRE DE RECHERCHE ---
    // La recherche s'applique au sein du périmètre déjà sécurisé plus haut
    if ($request->filled('search')) {
        $search = $request->search;
        $query->where(function($q) use ($search) {
            $q->where('name', 'LIKE', "%{$search}%")
              ->orWhere('code', 'LIKE', "%{$search}%");
        });
    }

    // Récupération des départements paginés en conservant la recherche au fil des pages
    $departments = $query->latest()->paginate(10)->withQueryString();
    
    // Chargement de toutes les entreprises pour le modal de création
    $companies = Companie::all();

    return view('departments.index', compact('departments', 'companies'));
}

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'name' => 'required|string|max:255',
                'company_id' => 'required|exists:companies,id'
            ]);

            Department::create($data);

            return back()->with('success', 'Département créé avec succès.');
        } catch (\Exception $e) {
            return back()->withErrors("Erreur lors de la création : " . $e->getMessage());
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Department $department)
    {
        try {
            $data = $request->validate([
                'name' => 'required|string|max:255',
                'company_id' => 'required|exists:companies,id'
            ]);

            // Mise à jour uniquement du nom et de l'entreprise
            $department->update($data);

            return back()->with('success', 'Département mis à jour avec succès.');
        } catch (\Exception $e) {
            return back()->withErrors("Erreur lors de la modification : " . $e->getMessage());
        }
    }
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Department $department)
    {
        $department->delete();
        return back()->with('success', 'Département supprimé.');
    }
}
