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
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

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
    
    // 🌟 IMPORTANT : On ajoute explicitement withTrashed() pour inclure les comptes désactivés
    $query = User::withTrashed()->with(['roles', 'department', 'service']);

    // --- SÉCURITÉ ET HIÉRARCHIE ---
    if (!$user->hasAnyRole(['Administrateur système', 'Directeur général', 'Président / Ministre'])) {

        if ($user->hasRole('Directeur de direction')) {
            $query->where('department_id', $user->department_id);
        } else {
            $query->where(function($q) use ($user) {
                if ($user->service_id) {
                    $q->where('service_id', $user->service_id);
                } else {
                    $q->where('department_id', $user->department_id);
                }
            });
        }

        // Sécurité : masquer les super-admins
        $query->whereDoesntHave('roles', function($q) {
            $q->whereIn('name', ['Administrateur système', 'Directeur général']);
        });
    }

    // --- 1. CALCUL DES STATISTIQUES (Haute Performance) ---
    $statsQuery = clone $query;
    
    // On récupère toutes les données (actifs + corbeille) du périmètre de sécurité
    $allowedUsersData = $statsQuery->select('id', 'created_at', 'deleted_at')->get();
    
    // Étape A : Compter les utilisateurs désactivés (ceux qui ont un deleted_at)
    $trashedUsers = $allowedUsersData->filter(function($u) {
        return $u->deleted_at !== null; // ou $u->trashed()
    })->count();

    // Étape B : Compter les utilisateurs actifs (ceux qui ne sont pas dans la corbeille)
    $activeUsersData = $allowedUsersData->filter(function($u) {
        return $u->deleted_at === null;
    });
    $totalUsers = $activeUsersData->count(); // Total des comptes opérationnels
    
    // Étape C : Personnes EN LIGNE (Uniquement parmi les utilisateurs actifs)
    $activeUserIds = $activeUsersData->pluck('id')->toArray();
    $onlineUsers = DB::table('sessions')
        ->whereIn('user_id', $activeUserIds)
        ->where('last_activity', '>', now()->subMinutes(15)->getTimestamp())
        ->distinct('user_id')
        ->count();

    // Étape D : Nouveaux comptes opérationnels (7 derniers jours)
    $sevenDaysAgo = now()->subDays(7);
    $newUsers = $activeUsersData->filter(function($u) use ($sevenDaysAgo) {
        return $u->created_at >= $sevenDaysAgo;
    })->count();


    // --- FILTRES DE RECHERCHE ---
    // Pour ton tableau principal ci-dessous, on ne veut lister QUE les membres actifs (pas la corbeille)
    $query->whereNull('deleted_at'); 

    $query->when($request->search, function ($q) use ($request) {
        $q->where(function($sq) use ($request) {
            $sq->where('name', 'like', '%' . $request->search . '%')
            ->orWhere('email', 'like', '%' . $request->search . '%');
        });
    });

    // Pagination classique pour le tableau principal
    $users = $query->latest()->paginate(10)->withQueryString();

    $departments = Department::all();
    $services = Service::all();
    $roles = Role::all();

    return view('users.index', compact(
        'users', 'departments', 'roles', 'services', 
        'totalUsers', 'onlineUsers', 'trashedUsers', 'newUsers'
    ));
}

    public function store(Request $request) {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'address' => 'nullable|string|max:255',
            'number' => 'nullable|string|max:255',
            'date_naiss' => 'nullable|date|before:today',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'password' => 'required|min:6|confirmed',
            'role' => 'required',
            'job_title' => 'nullable|string|max:255',
            'department_id' => 'nullable|exists:departments,id',
            'service_id' => 'nullable|exists:services,id'
        ]);

        $photoPath = null;
        if($request->hasFile('photo')){
            $photoPath = $request->file('photo')->store('profiles', 'public');
        }



        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'address' => $request->address,
            'number' => $request->number,
            'date_naiss'=> $request->date_naiss,
            'photo' => $photoPath,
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
            'address' => 'nullable|string|max:255',
            'number' => 'nullable|string|max:255',
            'photo' => 'nullable|image|mimes:jepg,png,jpg,gif|max:2048',
            'date_naiss' => 'nullable|date|before:today',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'role' => 'required',
            'job_title' => 'nullable|string|max:255',
            'department_id' => 'nullable|exists:departments,id',
            'service_id' => 'nullable|exists:services,id'

        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'address' => $request->address,
            'number' => $request->number,
            'date_naiss' => $request->date_naiss,
            'job_title' => $request->job_title,
            'department_id' => $request->department_id,
            'service_id' => $request->service_id,
        ];

        if($request->hasFile('photo')){
            if($user->photo && Storage::disk('public')->exists($user->photo)){
                Storage::disk('public')->delete($user->photo);
            }
            $data['photo'] = $request->file('photo')->store('profiles', 'public');
        }
        $user->update($data);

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
        if($user->photo && Storage::disk('public')->exists($user->photo)){
                Storage::disk('public')->delete($user->photo);
            }
        $user->forceDelete();
        return back()->with('warning', 'Utilisateur supprimé définitivement.');
    }
}

