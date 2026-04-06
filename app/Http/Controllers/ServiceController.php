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
    public function index()
{
    $user = User::find(Auth::id() ?? 1);

    // On charge les relations en cascade : Service -> Département -> Entreprise
    $query = Service::with('department.companies');

    // --- LOGIQUE DE SÉCURITÉ ---
    // Si l'utilisateur n'est pas un "Super-Admin" ou un "DG"
    if (!$user->hasAnyRole(['Administrateur système', 'Directeur général', 'Président / Ministre'])) {

        // On restreint les services à ceux du département de l'utilisateur connecté
        $query->where('department_id', $user->department_id);
    }

    $services = $query->latest()->paginate(10);

    // Pour le formulaire de création (Select), on filtre aussi les départements affichés
    $departments = Department::query();
    if (!$user->hasAnyRole(['Administrateur système', 'Directeur général'])) {
        $departments->where('id', $user->department_id);
    }
    $departments = $departments->get();

    return view('services.index', compact('services', 'departments'));
}

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string',
            'code' => 'required|string|unique:services',
            'department_id' => 'required|exists:departments,id',
        ]);
        Service::create($data);
        return back()->with('success', 'Service créer avec succès .');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Service $service)
    {
        $data = $request->validate([
            'name' => 'required|string',
            'code' => 'required|string|unique:services,code,'.$service->id,
            'department_id' => 'required|exists:departments,id',
        ]);
        $service->update($data);
        return back()->with('success', 'Service mis à jour.');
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
