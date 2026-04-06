@extends('layouts.menu')

@section('title')
Gestion d'Archivage | Utilisateurs
@endsection

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Gestion des Utilisateurs</h1>
            </div>
            <div class="col-sm-6 text-right">
                @can('creer utilisateurs')
                <button class="btn btn-primary" data-toggle="modal" data-target="#modal-add-user">
                    <i class="fas fa-user-plus"></i> Ajouter un membre
                </button>
                @endcan
                @can('supprimer utilisateurs')
                <a href="{{ route('users.trashed') }}?status=trashed" class="btn btn-secondary">
                    <i class="fas fa-trash-restore"></i> Corbeille
                </a>
                @endcan
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-striped table-sm">
            <thead>
                <tr>
                    <th style="width: 10px">#</th>
                    <th>Nom complet</th>
                    <th>Email</th>
                    <th>Direction / Dept</th>
                    <th>Service lié</th>
                    <th>Session</th>
                    <th>Rôle</th>
                    <th>Date d'ajout</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $user)
                <tr>
                    <td>{{ $user->id }}</td>
                    <td>{{ $user->name }} <br><small class="text-muted">{{ $user->job_title }}</small></td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->department->name ?? 'Non assigné' }}</td>
                    <td>{{ $user->service->name ?? 'Non assigné' }}</td>
                    <td>
                        @if($user->isOnline())
                            <span class="badge badge-success"><i class="fas fa-circle fa-xs"></i> En ligne</span>
                        @else
                            <span class="badge badge-secondary">Hors ligne</span>
                        @endif
                    </td>
                    <td>

                        {{-- Adaptation aux rôles Spatie --}}
                        @if($user->hasRole('Administrateur système'))
                            <span class="badge badge-danger">Administrateur</span>
                        @elseif($user->hasRole('Directeur General'))
                            <span class="badge badge-warning">Directeur Général</span>
                        @elseif($user->hasRole('Secretaire'))
                            <span class="badge badge-success">Secrétaire</span>
                        @else
                            <span class="badge badge-info">Agent</span>
                        @endif
                    </td>
                    <td>{{ $user->created_at->format('d/m/Y') }}</td>
                    <td>
                        @can('voir utilisateurs')
                        <button class="btn btn-sm btn-info" title="voir" data-toggle="modal" data-target="#view{{ $user->id }}">
                            <i class="fas fa-eye"></i>
                        </button>
                        @endcan

                        @can('modifier utilisateurs')
                        <button class="btn btn-success btn-sm" title="modifier" data-toggle="modal" data-target="#edit{{ $user->id }}">
                            <i class="fas fa-edit"></i>
                        </button>
                        @endcan

                        @can('supprimer utilisateurs')
                        @if(!$user->trashed())
                        <form action="{{ route('users.destroy', $user->id) }}" method="POST" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Désactiver"
                                onclick="return confirm('Mettre cet utilisateur à la corbeille ?')">
                                <i class="fas fa-user-slash"></i>
                            </button>
                        </form>
                        @endif
                        @endcan
                    </td>
                </tr>

                {{-- MODAL DE DETAIL --}}
                <div class="modal fade" id="view{{ $user->id }}">
                    <div class="modal-dialog">
                        <div class="modal-content border-info">
                            <div class="modal-header bg-info">
                                <h4 class="modal-title">Détails : {{ $user->name }}</h4>
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                            </div>
                            <div class="modal-body">
                                <strong><i class="fas fa-id-card mr-1"></i> Fonction</strong>
                                <p class="text-muted">{{ $user->job_title ?? 'Non renseigné' }}</p>
                                <hr>
                                <strong><i class="fas fa-building mr-1"></i> Département</strong>
                                <p class="text-muted">{{ $user->department->name ?? 'Aucun' }}</p>
                                <hr>
                                <strong><i class="fas fa-building mr-1"></i> Service</strong>
                                <p class="text-muted">{{ $user->service->name ?? 'Aucun' }}</p>
                                <hr>
                                <strong><i class="fas fa-user mr-1"></i> role </strong>
                                <p class="text-muted">{{ $user->roles->pluck('name')->first() ?? 'Aucun' }}</p>
                                <hr>
                                <strong><i class="fas fa-envelope mr-1"></i> Email</strong>
                                <p class="text-muted">{{ $user->email }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- MODAL DE MODIFICATION --}}
                <div class="modal fade" id="edit{{ $user->id }}">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form action="{{ route('users.update', $user->id) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <div class="modal-header bg-success text-white">
                                    <h4 class="modal-title">Modifier : {{ $user->name }}</h4>
                                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                                </div>
                                <div class="modal-body">
                                    <div class="form-group">
                                        <label>Nom complet</label>
                                        <input type="text" name="name" value="{{$user->name}}" class="form-control" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Email</label>
                                        <input type="email" name="email" value="{{$user->email}}" class="form-control" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Département</label>
                                        <select name="department_id" class="form-control">
                                            @foreach($departments as $dept)
                                                <option value="{{ $dept->id }}" {{ $user->department_id == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Service</label>
                                        <select name="service_id" class="form-control">
                                            @foreach($services as $service)
                                                <option value="{{ $service->id }}" {{ $user->service_id == $service->id ? 'selected' : '' }}>{{ $service->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Rôle Système</label>
                                        <select name="role" class="form-control">
                                            @foreach($roles as $role)
                                                <option value="{{ $role->name }}" {{ $user->hasRole($role->name) ? 'selected' : '' }}>{{ $role->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="modal-footer justify-content-between">
                                    <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                                    <button type="submit" class="btn btn-success">Enregistrer les modifications</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer clearfix">
        {{ $users->links() }}
    </div>
</div>

{{-- MODAL D'AJOUT --}}
<div class="modal fade" id="modal-add-user">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('users.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h4 class="modal-title">Nouvel Employé</h4>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nom complet</label>
                        <input type="text" name="name" class="form-control" placeholder="Ex: Jean Dupont" required>
                    </div>
                    <div class="form-group">
                        <label>Email professionnel</label>
                        <input type="email" name="email" class="form-control" placeholder="email@entreprise.com" required>
                    </div>

                    <div class="form-group">
                        <label>fonction</label>
                        <input type="text" name="job_title" class="form-control" placeholder=" Ex: sécretaire" required>
                    </div>

                    <div class="form-group">
                        <label>Direction / Département</label>
                        <select name="department_id" id="user_dept_select" class="form-control" required>
                            <option value="" selected disabled>-- Choisir un département --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Service (Optionnel)</label>
                        <select name="service_id" id="user_service_select" class="form-control">
                            <option value="">-- Choisir un service --</option>
                            @foreach($services as $service)
                                {{-- On cache les services par défaut avec data-dept --}}
                                <option value="{{ $service->id }}"  >
                                    {{ $service->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Rôle</label>
                        <select name="role" class="form-control" required>
                            @foreach($roles as $role)
                                <option value="{{ $role->name }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Mot de passe provisoire</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Confirmer le mot de passe</label>
                        <input type="password" name="password_confirmation" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Fermer</button>
                    <button type="submit" class="btn btn-primary">Créer le compte</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
