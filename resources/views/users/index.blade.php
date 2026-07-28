@extends('layouts.menu')

@section('title')
| Utilisateurs
@endsection

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <!-- Rendu responsive de l'en-tête (empilé sur mobile, aligné sur PC) -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-3">
            <div>
            <h1 class="h3 mb-0 text-gray-800">Gestion Utilisateurs</h1>
            <p class="text-muted small mb-0">Gérez les comptes de n'importe quel utilisateurs dans cette page.</p>
        </div>
            <div class="d-flex flex-wrap gap-2">
                @can('creer utilisateurs')
                <button class="btn btn-primary mr-2 mb-2 mb-sm-0" data-toggle="modal" data-target="#modal-add-user">
                    <i class="fas fa-user-plus"></i> Ajouter un membre
                </button>
                @endcan
                @can('supprimer utilisateurs')
                <a href="{{ route('users.trashed') }}?status=trashed" class="btn btn-secondary mb-2 mb-sm-0">
                    <i class="fas fa-trash-restore"></i> Corbeille
                </a>
                @endcan
            </div>
        </div>
    </div>
</div>

<!-- LE CONTENU PRINCIPAL DE LA VUE -->
<div class="content">
    <div class="container-fluid">

        <!-- 🌟 1. LIGNE DES STATISTIQUES DYNAMIQUES -->
        <div class="row mb-4">
            <!-- Card : Tous les utilisateurs -->
            <div class="col-xl-3 col-md-6 col-sm-6 col-12 mb-3">
                <div class="small-box bg-info shadow-sm h-100 mb-0">
                    <div class="inner">
                        <h3>{{ $totalUsers }}</h3>
                        <p>Total Collaborateurs</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>

            <!-- Card : En ligne -->
            <div class="col-xl-3 col-md-6 col-sm-6 col-12 mb-3">
                <div class="small-box bg-success shadow-sm h-100 mb-0">
                    <div class="inner">
                        <h3>{{ $onlineUsers }}</h3>
                        <p>En ligne</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-signal"></i>
                    </div>
                </div>
            </div>

            <!-- Card : Comptes désactivés -->
            <div class="col-xl-3 col-md-6 col-sm-6 col-12 mb-3">
                <div class="small-box bg-danger shadow-sm h-100 mb-0">
                    <div class="inner">
                        <h3>{{ $trashedUsers }}</h3>
                        <p>Compte Désactivés</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-power-off"></i>
                    </div>
                </div>
            </div>

            <!-- Card : Nouveaux -->
            <div class="col-xl-3 col-md-6 col-sm-6 col-12 mb-3">
                <div class="small-box bg-warning shadow-sm h-100 mb-0">
                    <div class="inner">
                        <h3>{{ $newUsers }}</h3>
                        <p>Nouveaux (7j)</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🌟 2. BARRE DE RECHERCHE DÉDIÉE -->
        <div class="row mb-3">
            <div class="col-xl-4 col-md-6 col-12 ml-auto">
                <form action="{{ route('users.index') }}" method="GET">
                    <div class="input-group">
                        <input type="text" name="search" class="form-control" placeholder="Rechercher par nom, email..." value="{{ request('search') }}">
                        <div class="input-group-append">
                            <button class="btn btn-primary" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                            @if(request('search'))
                            <a href="{{ route('users.index') }}" class="btn btn-default" title="Réinitialiser">
                                <i class="fas fa-times text-danger"></i>
                            </a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- 🌟 3. TABLEAU DES UTILISATEURS -->
        <div class="card">
            <div class="card-body p-0">
                <!-- La classe table-responsive ajoute le scroll horizontal sur mobile uniquement -->
                <div class="table-responsive">
                    <table class="table table-striped table-sm text-nowrap">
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
                                <th style="min-width: 120px">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($users as $user)
                            <tr>
                                <td>{{ $user->id }}</td>
                                <td>
                                    <strong>{{ $user->name }}</strong>
                                    <br><small class="text-muted">{{ $user->job_title }}</small>
                                </td>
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
                                    @if($user->hasRole('Administrateur système'))
                                        <span class="badge badge-danger">Administrateur</span>
                                    @elseif($user->hasRole('Directeur général'))
                                        <span class="badge badge-warning">Directeur Général</span>
                                    @elseif($user->hasRole('Secrétaire'))
                                        <span class="badge badge-success">Secrétaire</span>
                                    @else
                                        <span class="badge badge-info">Agent</span>
                                    @endif
                                </td>
                                <td>{{ $user->created_at->format('d/m/Y') }}</td>
                                <td>
                                    <div class="btn-group" role="group">
                                        @can('voir utilisateurs')
                                        <button class="btn btn-xs btn-info mr-1" title="voir" data-toggle="modal" data-target="#view{{ $user->id }}">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        @endcan

                                        @can('modifier utilisateurs')
                                        <button class="btn btn-success btn-xs mr-1" title="modifier" data-toggle="modal" data-target="#edit{{ $user->id }}">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        @endcan

                                        @can('supprimer utilisateurs')
                                        @if(!$user->trashed())
                                        <form action="{{ route('users.destroy', $user->id) }}" method="POST" style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-xs btn-outline-danger" title="Désactiver"
                                                onclick="return confirm('Mettre cet utilisateur à la corbeille ?')">
                                                <i class="fas fa-user-slash"></i>
                                            </button>
                                        </form>
                                        @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>

                            {{-- 🌟 MODAL DE DETAIL (Optimisé Grid Mobile) --}}
                            <div class="modal fade" id="view{{ $user->id }}">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content border-info">
                                        <div class="modal-header bg-info">
                                            <h4 class="modal-title text-md"><i class="fas fa-user-circle mr-2"></i> Profil de {{ $user->name }}</h4>
                                            <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="text-center mb-4">
                                                <img class="profile-user-img img-fluid img-circle shadow"
                                                    src="{{ $user->photo ? asset('storage/' . $user->photo) : asset('dist/img/avatar5.png') }}"
                                                    alt="User profile picture"
                                                    style="width: 100px; height: 100px; object-fit: cover; border: 3px solid #dee2e6;">
                                                <h3 class="mt-2 mb-0 text-lg">{{ $user->name }}</h3>
                                                <p class="text-primary font-weight-bold mb-2">{{ $user->roles->pluck('name')->first() ?? 'Aucun rôle' }}</p>
                                            </div>

                                            <div class="row">
                                                <div class="col-sm-6 col-12 mb-3">
                                                    <strong><i class="fas fa-id-card mr-1 text-info"></i> Fonction</strong>
                                                    <p class="text-muted mb-0">{{ $user->job_title ?? 'Non renseigné' }}</p>
                                                </div>
                                                <div class="col-sm-6 col-12 mb-3">
                                                    <strong><i class="fas fa-phone mr-1 text-info"></i> Téléphone</strong>
                                                    <p class="text-muted mb-0">{{ $user->number ?? 'N/A' }}</p>
                                                </div>
                                                <div class="col-12"><hr class="mt-0"></div>
                                                <div class="col-sm-6 col-12 mb-3">
                                                    <strong><i class="fas fa-building mr-1 text-info"></i> Direction</strong>
                                                    <p class="text-muted mb-0">{{ $user->department->name ?? 'Aucune' }}</p>
                                                </div>
                                                <div class="col-sm-6 col-12 mb-3">
                                                    <strong><i class="fas fa-layer-group mr-1 text-info"></i> Service</strong>
                                                    <p class="text-muted mb-0">{{ $user->service->name ?? 'Aucun' }}</p>
                                                </div>
                                                <div class="col-12"><hr class="mt-0"></div>
                                                <div class="col-sm-6 col-12 mb-3">
                                                    <strong><i class="fas fa-calendar-alt mr-1 text-info"></i> Naissance</strong>
                                                    <p class="text-muted mb-0">{{ $user->date_naiss ? $user->date_naiss->format('d/m/Y') : 'Non renseignée' }}</p>
                                                </div>
                                                <div class="col-sm-6 col-12 mb-3">
                                                    <strong><i class="fas fa-envelope mr-1 text-info"></i> Email</strong>
                                                    <p class="text-muted text-break mb-0">{{ $user->email }}</p>
                                                </div>
                                                <div class="col-12"><hr class="mt-0"></div>
                                                <div class="col-12">
                                                    <strong><i class="fas fa-map-marker-alt mr-1 text-info"></i> Adresse</strong>
                                                    <p class="text-muted mb-0">{{ $user->address ?? 'Non renseignée' }}</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary w-100" data-dismiss="modal">Fermer</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- 🌟 MODAL DE MODIFICATION (Optimisé Grid Mobile) --}}
                            <div class="modal fade" id="edit{{ $user->id }}">
                                <div class="modal-dialog modal-lg modal-dialog-centered">
                                    <div class="modal-content">
                                        <form action="{{ route('users.update', $user->id) }}" method="POST" enctype="multipart/form-data">
                                            @csrf
                                            @method('PUT')

                                            <div class="modal-header bg-success text-white">
                                                <h4 class="modal-title"><i class="fas fa-user-edit mr-2"></i> Modifier : {{ $user->name }}</h4>
                                                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                                            </div>

                                            <div class="modal-body">
                                                <div class="row">
                                                    <div class="col-md-6 col-12">
                                                        <div class="form-group">
                                                            <label>Nom complet</label>
                                                            <input type="text" name="name" value="{{ $user->name }}" class="form-control" required>
                                                        </div>
                                                        <div class="form-group">
                                                            <label>Email</label>
                                                            <input type="email" name="email" value="{{ $user->email }}" class="form-control" required>
                                                        </div>
                                                        <div class="form-group">
                                                            <label>Téléphone</label>
                                                            <input type="text" name="number" value="{{ $user->number }}" class="form-control" placeholder="Ex: +241...">
                                                        </div>
                                                        <div class="form-group">
                                                            <label>Date de naissance</label>
                                                            <input type="date" name="date_naiss" value="{{ $user->date_naiss ? $user->date_naiss->format('Y-m-d') : '' }}" class="form-control">
                                                        </div>
                                                    </div>

                                                    <div class="col-md-6 col-12">
                                                        <div class="form-group">
                                                            <label>Département / Direction</label>
                                                            <select name="department_id" class="form-control w-100">
                                                                <option value="">Sélectionner...</option>
                                                                @foreach($departments as $dept)
                                                                <option value="{{ $dept->id }}" {{ $user->department_id == $dept->id ? 'selected' : '' }}>
                                                                    {{ $dept->name }}
                                                                </option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="form-group">
                                                            <label>Service</label>
                                                            <select name="service_id" class="form-control w-100">
                                                                <option value="">Sélectionner...</option>
                                                                @foreach($services as $service)
                                                                <option value="{{ $service->id }}" {{ $user->service_id == $service->id ? 'selected' : '' }}>
                                                                    {{ $service->name }}
                                                                </option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="form-group">
                                                            <label>Fonction / Poste</label>
                                                            <input type="text" name="job_title" value="{{ $user->job_title }}" class="form-control">
                                                        </div>
                                                        <div class="form-group">
                                                            <label>Changer la photo de profil</label>
                                                            <div class="custom-file">
                                                                <input type="file" name="photo" class="custom-file-input" id="customFile{{ $user->id }}">
                                                                <label class="custom-file-label text-truncate" for="customFile{{ $user->id }}">Choisir un fichier</label>
                                                            </div>
                                                            <small class="text-muted">Laissez vide pour conserver la photo actuelle.</small>
                                                        </div>
                                                    </div>

                                                    <div class="col-12">
                                                        <div class="form-group">
                                                            <label>Rôle Système</label>
                                                            <select name="role" class="form-control" required>
                                                                @foreach($roles as $role)
                                                                <option value="{{ $role->name }}" {{ $user->hasRole($role->name) ? 'selected' : '' }}>
                                                                    {{ $role->name }}
                                                                </option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="form-group">
                                                            <label>Adresse</label>
                                                            <textarea name="address" class="form-control" rows="2" placeholder="Adresse complète...">{{ $user->address }}</textarea>
                                                        </div>
                                                        <div class="alert alert-info py-2 mt-2 mb-0">
                                                            <small><i class="fas fa-info-circle"></i> Le mot de passe ne peut être modifié que par l'utilisateur sur son propre profil.</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="modal-footer flex-column flex-sm-row justify-content-between gap-2">
                                                <button type="button" class="btn btn-default w-100 w-sm-auto mb-2 mb-sm-0" data-dismiss="modal">Annuler</button>
                                                <button type="submit" class="btn btn-success w-100 w-sm-auto"><i class="fas fa-save mr-1"></i> Enregistrer</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <!-- Pagination Responsive -->
            <div class="card-footer clearfix d-flex justify-content-center justify-content-md-end">
                <div class="table-responsive m-0">
                    {{ $users->links() }}
                </div>
            </div>
        </div>

    </div>
</div>

{{-- 🌟 MODAL D'AJOUT DE MEMBRE (Entièrement Responsive et aligné) --}}
@can('creer utilisateurs')
<div class="modal fade" id="modal-add-user">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('users.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h4 class="modal-title"><i class="fas fa-user-plus mr-2"></i> Ajouter un Nouveau Membre</h4>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <!-- Colonne Gauche -->
                        <div class="col-md-6 col-12">
                            <div class="form-group">
                                <label>Nom complet <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" placeholder="Ex: Jean Dupont" required>
                            </div>
                            <div class="form-group">
                                <label>Email professionnel <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" placeholder="jean.dupont@entreprise.com" required>
                            </div>
                            <div class="form-group">
                                <label>Numéro de téléphone</label>
                                <input type="text" name="number" class="form-control" placeholder="Ex: +241 07 00 00 00">
                            </div>
                            <div class="form-group">
                                <label>Date de naissance</label>
                                <input type="date" name="date_naiss" class="form-control">
                            </div>
                            <div class="form-group">
                                <label>Mot de passe <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control" placeholder="Minimum 8 caractères" required>
                            </div>
                        </div>

                        <!-- Colonne Droite -->
                        <div class="col-md-6 col-12">
                            <div class="form-group">
                                <label>Département / Direction <span class="text-danger">*</span></label>
                                <select name="department_id" class="form-control w-100" required>
                                    <option value="">Sélectionner un département...</option>
                                    @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Service assigné</label>
                                <select name="service_id" class="form-control w-100">
                                    <option value="">Sélectionner un service...</option>
                                    @foreach($services as $service)
                                    <option value="{{ $service->id }}">{{ $service->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Intitulé du poste / Fonction</label>
                                <input type="text" name="job_title" class="form-control" placeholder="Ex: Archiviste en chef">
                            </div>
                            <div class="form-group">
                                <label>Rôle système assigné <span class="text-danger">*</span></label>
                                <select name="role" class="form-control" required>
                                    <option value="">Sélectionner un rôle...</option>
                                    @foreach($roles as $role)
                                    <option value="{{ $role->name }}">{{ $role->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Photo de profil</label>
                                <div class="custom-file">
                                    <input type="file" name="photo" class="custom-file-input" id="customFileAdd">
                                    <label class="custom-file-label text-truncate" for="customFileAdd">Choisir une image</label>
                                </div>
                            </div>
                        </div>

                        <!-- Pleine Largeur -->
                        <div class="col-12">
                            <div class="form-group">
                                <label>Adresse géographique</label>
                                <textarea name="address" class="form-control" rows="2" placeholder="Adresse complète du domicile..."></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer flex-column flex-sm-row justify-content-between gap-2">
                    <button type="button" class="btn btn-default w-100 w-sm-auto mb-2 mb-sm-0" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary w-100 w-sm-auto"><i class="fas fa-check mr-1"></i> Créer le compte</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@endsection
@section('footer')
        <script>
            $(document).ready(function() {
                bsCustomFileInput.init();
            });
        </script>
@endsection
