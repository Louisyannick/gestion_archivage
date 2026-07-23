<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ServiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
{
    // Récupération de l'utilisateur connecté de manière sécurisée
    $user = User::find(Auth::id() ?? 1);

    // Charge les relations en cascade : Service -> Département -> Entreprise
    $query = Service::with('department.companies');

    // --- 1. LOGIQUE DE SÉCURITÉ ---
    // Si l'utilisateur n'est pas un profil d'administration globale
    if (!$user->hasAnyRole(['Administrateur système', 'Directeur général', 'Président / Ministre'])) {
        // Restriction stricte au département de l'utilisateur connecté
        $query->where('department_id', $user->department_id);
    }

    // --- 2. BARRE DE RECHERCHE ---
    // On applique la recherche sur la requête déjà sécurisée par les rôles
    if ($request->filled('search')) {
        $search = $request->search;
        $query->where(function($q) use ($search) {
            $q->where('name', 'LIKE', "%{$search}%")
              ->orWhere('code', 'LIKE', "%{$search}%")
              // Recherche optionnelle par le nom du département parent
              ->orWhereHas('department', function($deptQuery) use ($search) {
                  $deptQuery->where('name', 'LIKE', "%{$search}%");
              });
        });
    }

    // Récupération des services paginés en préservant le paramètre 'search' lors du changement de page
    $services = $query->latest()->paginate(10)->withQueryString();

    // --- 3. FILTRE DU FORMULAIRE DE CRÉATION (MODAL) ---
    $departmentsQuery = Department::query();
    if (!$user->hasAnyRole(['Administrateur système', 'Directeur général'])) {
        $departmentsQuery->where('id', $user->department_id);
    }
    $departments = $departmentsQuery->get();

    return view('services.index', compact('services', 'departments'));
}

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try{
            $data = $request->validate([
            'name' => 'required|string',
            'department_id' => 'required|exists:departments,id',
        ]);
        Service::create($data);
        return back()->with('success', 'Service créer avec succès .');
        }catch(\Exception$e){
            return back()->withErrors("Erreur lors de la création : " . $e->getMessage());
        }

    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Service $service)
    {
        try{
        $data = $request->validate([
            'name' => 'required|string',
            'department_id' => 'required|exists:departments,id',
        ]);
        $service->update($data);
        return back()->with('success', 'Service mis à jour.');
        }catch(\Exception $e){
        return back()->withErrors("Erreur lors de la modification du service :" .$e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Service $service)
    {
        $service->delete();
        return back()->with('success', 'service supprimé .');
    }
}
