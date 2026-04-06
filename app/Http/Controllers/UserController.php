<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Department;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Illuminate\Routing\Controllers\Middleware;

class UserController extends Controller
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:voir utilisateurs', only: ['index']),
            new Middleware('can:creer utilisateurs', only: ['create', 'store']),
            new Middleware('can:modifier utilisateurs', only: ['edit', 'update']),
            new Middleware('can:supprimer utilisateurs', only: ['destroy']),
        ];
    }
    public function index(Request $request)
    {
        $user = User::find(Auth::id() ?? 1);
        $query = User::with(['roles', 'department', 'service']);

        // --- SÉCURITÉ ET HIÉRARCHIE ---
        if (!$user->hasAnyRole(['Administrateur système', 'Directeur général', 'Président / Ministre'])) {

            if ($user->hasRole('Directeur de direction')) {
                // Un directeur voit tout son département
                $query->where('department_id', $user->department_id);
            } else {
                // Cas de l'Agent ou autre rôle
                $query->where(function($q) use ($user) {
                    if ($user->service_id) {
                        // S'il a un service, il voit ses collègues de service
                        $q->where('service_id', $user->service_id);
                    } else {
                        // S'il n'a PAS de service, il voit tout le département (fallback)
                        $q->where('department_id', $user->department_id);
                    }
                });
            }

            // Sécurité : masquer les super-admins
            $query->whereDoesntHave('roles', function($q) {
                $q->whereIn('name', ['Administrateur système', 'Directeur général']);
            });
        }

        // --- FILTRES DE RECHERCHE ---
        $query->when($request->search, function ($q) use ($request) {
            $q->where(function($sq) use ($request) {
                $sq->where('name', 'like', '%' . $request->search . '%')
                ->orWhere('email', 'like', '%' . $request->search . '%');
            });
        });

        // Pagination
        $users = $query->latest()->paginate(10)->withQueryString();

        $departments = Department::all();
        $services = Service::all();
        $roles = Role::all();

        return view('users.index', compact('users', 'departments', 'roles', 'services'));
    }

    public function store(Request $request) {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6|confirmed',
            'role' => 'required',
            'job_title' => 'nullable|string|max:255',
            'department_id' => 'nullable|exists:departments,id',
            'service_id' => 'nullable|exists:services,id'
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'job_title' => $request->job_title,
            'department_id' => $request->department_id,
            'service_id' => $request->service_id,
        ]);

        $user->assignRole($request->role);

        return redirect()->route('users.index')->with('success', 'Utilisateur créé.');
    }

    public function update(Request $request, User $user) {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'role' => 'required',
            'job_title' => 'nullable|string|max:255',
            'department_id' => 'nullable|exists:departments,id',
            'service_id' => 'nullable|exists:services,id'

        ]);

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
            'job_title' => $request->job_title,
            'department_id' => $request->department_id,
            'service_id' => $request->service_id,
        ]);

        if ($request->filled('password')) {
            $user->update(['password' => Hash::make($request->password)]);
        }
        $user->syncRoles($request->role);

        return redirect()->route('users.index')->with('success', 'Profil mis à jour.');
    }

    public function trashed()
    {
        $users = User::onlyTrashed()->with('roles')->paginate(10);
        return view('users.trashed', compact('users'));
    }

    public function destroy(User $user) {
        $user->delete();
        return back()->with('success', 'Utilisateur désactivé.');
    }

    public function restore($id) {
        $user = User::withTrashed()->findOrFail($id);
        $user->restore();
        return back()->with('success', 'Utilisateur réactivé.');
    }


    public function forceDelete($id) {
        $user = User::withTrashed()->findOrFail($id);
        $user->forceDelete();
        return back()->with('warning', 'Utilisateur supprimé définitivement.');
    }
}

