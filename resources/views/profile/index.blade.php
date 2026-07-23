@extends('layouts.menu')

@section('title')
{{ $appConfig->app_name ?? "Gestion d'Archivage" }} | Mon Profil
@endsection

@section('content')
<div class="content-wrapper border-0 py-4" style="min-height: 100vh; background-color: #f4f6f9;">
    
    {{-- En-tête de la page épuré --}}
    <div class="container-fluid mb-4">
        <div class="row justify-content-center">
            <div class="col-12 col-xl-10 d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">Mon compte</h1>
                    <p class="text-muted small mb-0">Consultez vos informations professionnelles et gérez la sécurité de votre accès.</p>
                </div>
                <div>
                    <span class="badge badge-light p-2 shadow-sm border">
                        <i class="fas fa-calendar-alt text-muted mr-1"></i> {{ date('d/m/Y') }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Contenu principal --}}
    <section class="content">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-12 col-xl-10">

                    {{-- Card Principale Blanches (Sans contour agressif) --}}
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-body p-4">

                            {{-- Section d'en-tête du profil --}}
                            <div class="row align-items-center border-bottom pb-4 mb-4">
                                {{-- Photo et Nom --}}
                                <div class="col-md-4 text-center border-md-right mb-3 mb-md-0 py-2">
                                    <div class="position-relative d-inline-block">
                                        <img class="profile-user-img img-fluid img-circle shadow-sm"
                                             style="width: 130px; height: 130px; object-fit: cover; border: 4px solid #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1) !important;"
                                             src="{{ $user->photo ? asset('storage/' . $user->photo) : asset('dist/img/avatar5.png') }}"
                                             alt="Photo de profil">
                                    </div>
                                    <h4 class="profile-username text-center mt-3 font-weight-bold text-dark mb-1">{{ $user->name }}</h4>
                                    <p class="text-muted text-center mb-0">
                                        <span class="badge badge-primary px-3 py-1 font-weight-normal shadow-none" style="border-radius: 30px;">
                                            <i class="fas fa-user-tag mr-1 small"></i> {{ $user->roles->pluck('name')->implode(', ') }}
                                        </span>
                                    </p>
                                </div>

                                {{-- Détails rapides réorganisés --}}
                                <div class="col-md-8 pl-md-4">
                                    <h6 class="text-uppercase font-weight-bold tracking-wider text-muted small mb-3">
                                        <i class="fas fa-id-card mr-2 text-primary"></i> Informations Professionnelles
                                    </h6>
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <div class="mb-2 pb-2 border-bottom d-flex justify-content-between align-items-center">
                                                <span class="text-muted small">Direction :</span>
                                                <span class="font-weight-bold text-dark text-right ml-2">{{ $user->department->name ?? 'N/A' }}</span>
                                            </div>
                                            <div class="mb-2 pb-2 border-bottom d-flex justify-content-between align-items-center">
                                                <span class="text-muted small">Service :</span>
                                                <span class="font-weight-bold text-dark text-right ml-2">{{ $user->service->name ?? 'N/A' }}</span>
                                            </div>
                                            <div class="mb-2 pb-2 border-bottom d-flex justify-content-between align-items-center">
                                                <span class="text-muted small">Poste :</span>
                                                <span class="font-weight-bold text-dark text-right ml-2">{{ $user->job_title ?? 'N/A' }}</span>
                                            </div>
                                            <div class="mb-2 pb-2 border-bottom d-flex justify-content-between align-items-center">
                                                <span class="text-muted small">Email :</span>
                                                <span class="font-weight-bold text-dark text-right ml-2 text-break">{{ $user->email }}</span>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="mb-2 pb-2 border-bottom d-flex justify-content-between align-items-center">
                                                <span class="text-muted small">Téléphone :</span>
                                                <span class="font-weight-bold text-dark text-right ml-2">{{ $user->number ?? 'N/A' }}</span>
                                            </div>
                                            <div class="mb-2 pb-2 border-bottom d-flex justify-content-between align-items-center">
                                                <span class="text-muted small">Naissance :</span>
                                                <span class="font-weight-bold text-dark text-right ml-2">{{ $user->date_naiss ? $user->date_naiss->format('d/m/Y') : 'N/A' }}</span>
                                            </div>
                                            <div class="mb-2 pb-2 border-bottom d-flex justify-content-between align-items-center">
                                                <span class="text-muted small">Adresse :</span>
                                                <span class="font-weight-bold text-dark text-right ml-2">{{ $user->address ?? 'N/A' }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Système d'onglets épuré (Style Onglets plats de configuration) --}}
                            <div class="card shadow-none border-0 mb-0">
                                <div class="card-header p-0 bg-transparent border-bottom">
                                    <ul class="nav nav-tabs border-bottom-0" id="profileTabs" role="tablist">
                                        <li class="nav-item">
                                            <a class="nav-link active font-weight-bold text-muted px-4 py-3 border-top-0 border-left-0 border-right-0" 
                                               id="activity-tab" data-toggle="pill" href="#activity" role="tab" style="border-bottom: 2px solid transparent;">
                                                <i class="fas fa-history mr-2"></i> Activités Récentes
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link font-weight-bold text-muted px-4 py-3 border-top-0 border-left-0 border-right-0" 
                                               id="settings-tab" data-toggle="pill" href="#settings" role="tab" style="border-bottom: 2px solid transparent;">
                                                <i class="fas fa-user-edit mr-2"></i> Modifier mon profil
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link font-weight-bold text-muted px-4 py-3 border-top-0 border-left-0 border-right-0" 
                                               id="security-tab" data-toggle="pill" href="#security" role="tab" style="border-bottom: 2px solid transparent;">
                                                <i class="fas fa-shield-alt mr-2"></i> Sécurité du compte
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                                <div class="card-body px-0 pt-4">
                                    <div class="tab-content">

                                        {{-- Onglet Activités --}}
                                        <div class="tab-pane fade show active" id="activity" role="tabpanel">
                                            <div class="table-responsive">
                                                <table class="table table-hover border-0 align-middle">
                                                    <thead class="bg-light border-0">
                                                        <tr class="text-muted small border-0">
                                                            <th class="border-0 px-3">Référence</th>
                                                            <th class="border-0">Titre</th>
                                                            <th class="border-0">Date</th>
                                                            <th class="border-0 text-center">Statut</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse($user->documents()->latest()->take(5)->get() as $doc)
                                                        <tr class="border-bottom">
                                                            <td class="font-weight-bold text-primary px-3">{{ $doc->reference }}</td>
                                                            <td class="text-dark">{{ $doc->title }}</td>
                                                            <td class="text-muted">{{ $doc->created_at->format('d/m/Y') }}</td>
                                                            <td class="text-center">
                                                                <span class="badge badge-{{ $doc->status == 'approved' ? 'success' : ($doc->status == 'rejected' ? 'danger' : 'warning') }} px-3 py-1 font-weight-normal">
                                                                    {{ ucfirst($doc->status) }}
                                                                </span>
                                                            </td>
                                                        </tr>
                                                        @empty
                                                        <tr>
                                                            <td colspan="4" class="text-center py-5 text-muted">
                                                                <i class="fas fa-folder-open fa-2x d-block text-gray-300 mb-2"></i>
                                                                <span class="small font-italic">Aucun document récent trouvé.</span>
                                                            </td>
                                                        </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>

                                        {{-- Onglet Modifier les Infos --}}
                                        <div class="tab-pane fade" id="settings" role="tabpanel">
                                            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                                                @csrf
                                                <div class="row">
                                                    <div class="col-md-6 pr-md-4 border-md-right mb-3 mb-md-0">
                                                        <div class="form-group mb-3">
                                                            <label class="form-label font-weight-bold small text-muted">Nom complet</label>
                                                            <input type="text" name="name" class="form-control" value="{{ $user->name }}" required>
                                                        </div>
                                                        <div class="form-group mb-3">
                                                            <label class="form-label font-weight-bold small text-muted">Email professionnel</label>
                                                            <input type="email" name="email" class="form-control" value="{{ $user->email }}" required>
                                                        </div>
                                                        <div class="form-group mb-3">
                                                            <label class="form-label font-weight-bold small text-muted">Téléphone</label>
                                                            <input type="text" name="number" class="form-control" value="{{ $user->number }}">
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6 pl-md-4">
                                                        <div class="form-group mb-3">
                                                            <label class="form-label font-weight-bold small text-muted">Adresse actuelle</label>
                                                            <input type="text" name="address" class="form-control" value="{{ $user->address }}">
                                                        </div>
                                                        <div class="form-group mb-3">
                                                            <label class="form-label font-weight-bold small text-muted">Date de Naissance</label>
                                                            <input type="date" name="date_naiss" class="form-control" value="{{ $user->date_naiss ? $user->date_naiss->format('Y-m-d') : '' }}">
                                                        </div>
                                                        <div class="form-group mb-3">
                                                            <label class="form-label font-weight-bold small text-muted">Changer la photo de profil</label>
                                                            <div class="custom-file">
                                                                <input type="file" name="photo" class="custom-file-input" id="avatarFile">
                                                                <label class="custom-file-label shadow-none" for="avatarFile">Choisir une image...</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 text-right mt-4 border-top pt-3">
                                                        <button type="submit" class="btn btn-primary px-4 shadow-sm">
                                                            <i class="fas fa-save mr-2"></i> Enregistrer les modifications
                                                        </button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>

                                        {{-- Onglet Sécurité --}}
                                        <div class="tab-pane fade" id="security" role="tabpanel">
                                            <div class="row justify-content-center py-2">
                                                <div class="col-md-8 col-lg-6">
                                                    <div class="alert alert-info border-0 py-2 shadow-sm small mb-4">
                                                        <i class="fas fa-shield-alt mr-2 text-info"></i> Recommandation : Utilisez un mot de passe fort combinant lettres, chiffres et caractères spéciaux.
                                                    </div>
                                                    <form method="POST" action="{{ route('profile.password') }}">
                                                        @csrf
                                                        <div class="form-group mb-3">
                                                            <label class="form-label font-weight-bold small text-muted">Mot de passe actuel</label>
                                                            <input type="password" name="old_password" class="form-control" required>
                                                        </div>
                                                        <div class="form-group mb-3">
                                                            <label class="form-label font-weight-bold small text-muted">Nouveau mot de passe</label>
                                                            <input type="password" name="password" class="form-control" required>
                                                        </div>
                                                        <div class="form-group mb-4">
                                                            <label class="form-label font-weight-bold small text-muted">Confirmer le nouveau mot de passe</label>
                                                            <input type="password" name="password_confirmation" class="form-control" required>
                                                        </div>
                                                        <button type="submit" class="btn btn-danger btn-block py-2 shadow-sm font-weight-bold">
                                                            <i class="fas fa-lock mr-2"></i> Mettre à jour la sécurité
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>
</div>

{{-- Script pour animer l'input file & la bordure active des onglets comme sur la page config --}}
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var avatarInput = document.getElementById('avatarFile');
        if (avatarInput) {
            avatarInput.addEventListener('change', function(e){
                var fileName = e.target.files[0].name;
                var nextSibling = e.target.nextElementSibling;
                nextSibling.innerText = fileName;
            });
        }
    });
</script>

<style>
    /* Design CSS Custom pour calquer le style propre de la page configuration */
    #profileTabs .nav-link.active {
        color: #007bff !important;
        background-color: transparent !important;
        border-bottom: 2px solid #007bff !important;
    }
    #profileTabs .nav-link:hover {
        border-bottom: 2px solid #e9ecef;
    }
    #profileTabs .nav-link.active:hover {
        border-bottom: 2px solid #007bff;
    }
    .form-control:focus {
        border-color: #80bdff !important;
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.15) !important;
    }
</style>
@endsection