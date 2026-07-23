<?php

namespace App\Http\Controllers;

use App\Models\Companie;
use Illuminate\Http\Request;

class CompanieController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // On initialise la requête en incluant le décompte des départements
        $query = Companie::withCount('departments');

        // --- BARRE DE RECHERCHE ---
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('registration_number', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Récupération des entreprises paginées (par 10) en conservant la recherche dans les liens de page
        $companies = $query->latest()->paginate(10)->withQueryString();

        return view('companies.index', compact('companies'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|string|unique:companies,email',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string'
        ]);
        Companie::create($data);
        return back()->with('success', 'Entreprise ajouter avec succès. ');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Companie $companie)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|string|unique:companies,email',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string'
        ]);
        $companie->update($data);
        return back()->with('success', 'Entreprise mise à jour.');
    }

    public function destroy(Companie $companie)
    {
        if ($companie->departments()->count() > 0) {
            return back()->with('error', 'Suppression impossible : cette entreprise possède des départements.');
        }
        $companie->delete();
        return back()->with('success', 'Entrepise supprimée .');
    }
}
