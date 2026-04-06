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
    public function index()
    {
        $user = User::find(Auth::id() ?? 1);
        // On commence la requête avec la relation
    $query = Department::with('companies');

    // --- LOGIQUE DE SÉCURITÉ ---
    if (!$user->hasAnyRole(['Administrateur système', 'Directeur général', 'Président / Ministre'])) {
        // Si c'est un Directeur ou un Chef de service, il ne voit que SON département
        $query->where('id', $user->department_id);
    }

    $departments = $query->paginate(10);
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
            'name' => 'required|string',
            'code' => 'required|unique:departments',
            'company_id' => 'required|exists:companies,id'
        ]);
        Department::create($data);
        return back()->with('success', 'Département créé.');
        } catch (Exception $e) {
            dd($e);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Department $department)
    {
        $data = $request->validate([
            'name' => 'required|string',
            'code' => 'required|unique:departments,code,'.$department->id,
            'company_id' => 'required|exists:companies,id'
        ]);
        $department->update($data);
        return back()->with('success', 'Département mis à jour.');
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
