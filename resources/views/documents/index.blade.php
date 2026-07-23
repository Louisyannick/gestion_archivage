@php
$user = auth()->user();
$isAdmin = $user && $user->hasRole('Administrateur système');
@endphp

@extends('layouts.menu')
@section('header')

@endsection

@section('title', '| Gestion des Documents')

@section('content')
<div class="content-header px-2 px-md-3">
    <div class="container-fluid">
        @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show rounded-lg" role="alert">
            <ul class="mb-0 pl-3">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        @endif

        <!-- Responsive Title & Action Buttons Row -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 pb-2 border-bottom">
            <div class="mb-3 mb-md-0">
                <h1 class="m-0 text-dark d-flex align-items-center flex-wrap" style="font-size: calc(1.3rem + 0.6vw); font-weight: 600;">
                    <i class="fas fa-archive text-primary mr-2 mb-1"></i>
                    <span>Archivage Numérique</span>
                </h1>
            </div>

            <!-- Quick Actions Buttons Container -->
            <div class="d-flex flex-wrap align-items-center w-100 w-md-auto" style="gap: 8px;">
                @can('creer archives')
                <button class="btn btn-primary flex-fill flex-md-grow-0 d-flex align-items-center justify-content-center rounded-lg shadow-sm" data-toggle="modal" data-target="#modal-add">
                    <i class="fas fa-plus-circle mr-2"></i>
                    <span>Nouvel Archivage</span>
                </button>
                @endcan

                @can('supprimer archives')
                <a href="{{ route('documents.trashed') }}?status=trashed" class="btn btn-outline-secondary flex-fill flex-md-grow-0 d-flex align-items-center justify-content-center rounded-lg shadow-sm">
                    <i class="fas fa-trash-restore mr-2"></i>
                    <span>Corbeille</span>
                </a>
                @endcan

                <a href="{{ route('documents.create_internal') }}" class="btn btn-primary flex-fill flex-md-grow-0 d-flex align-items-center justify-content-center rounded-lg shadow-sm">
                    <i class="fas fa-edit mr-2"></i>
                    <span>Créer Document</span>
                </a>
            </div>
        </div>
    </div>
</div>

<div class="card card-outline card-primary shadow-sm rounded-lg mx-2 mx-md-3">
    <div class="card-body p-3 p-md-4">
        <!-- All inputs placed inside form to guarantee correct submission on select change -->
        <form action="{{ route('documents.index') }}" method="GET">
            <div class="row align-items-end">

                <!-- Search Input Group -->
                <div class="col-12 col-md-5 col-lg-4 mb-3">
                    <label class="form-label text-muted small font-weight-bold" for="search-input">Rechercher</label>
                    <div class="input-group">
                        <input type="text" id="search-input" name="search" class="form-control rounded-left" placeholder="Référence ou titre..." value="{{ request('search') }}">
                        <div class="input-group-append">
                            <button class="btn btn-primary rounded-right" type="submit" aria-label="Rechercher">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Horizontal-scrollable Status Filters for Mobile -->
                <div class="col-12 col-md-7 col-lg-8 mb-3">
                    <label class="form-label text-muted small font-weight-bold d-block">Statut du document</label>
                    <div class="overflow-auto pb-1" style="scrollbar-width: thin; -webkit-overflow-scrolling: touch;">
                        <div class="btn-group btn-group-toggle d-inline-flex whitespace-nowrap" style="min-width: 100%;">
                            <a href="{{ route('documents.index', ['status' => '']) }}" class="btn btn-outline-secondary flex-fill {{ request('status') == '' ? 'active' : '' }}">Tous</a>
                            <a href="{{ route('documents.index', ['status' => 'draft']) }}" class="btn btn-outline-primary flex-fill {{ request('status') == 'draft' ? 'active' : '' }}">Brouillons</a>
                            <a href="{{ route('documents.index', ['status' => 'pending']) }}" class="btn btn-outline-warning flex-fill {{ request('status') == 'pending' ? 'active' : '' }}">En attente</a>
                            <a href="{{ route('documents.index', ['status' => 'validated']) }}" class="btn btn-outline-success flex-fill {{ request('status') == 'validated' || request('status') == 'approved' ? 'active' : '' }}">Archivés</a>
                            <a href="{{ route('documents.index', ['status' => 'rejected']) }}" class="btn btn-outline-danger flex-fill {{ request('status') == 'rejected' ? 'active' : '' }}">Rejetés</a>
                        </div>
                    </div>
                </div>

            </div>

            @hasanyrole('Administrateur système|Directeur général')
            <div class="row border-top pt-3 mt-2">
                <!-- Department Selection -->
                <div class="col-12 col-sm-6 col-md-4 col-lg-3 mb-3">
                    <label class="form-label text-muted small font-weight-bold" for="department_id">Département</label>
                    <select name="department_id" id="department_id" class="form-control rounded-lg" onchange="this.form.submit()">
                        <option value="">Tous les départements</option>
                        @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <!-- Service Selection -->
                <div class="col-12 col-sm-6 col-md-4 col-lg-3 mb-3">
                    <label class="form-label text-muted small font-weight-bold" for="filter_service">Service</label>
                    <select name="service_id" id="filter_service" class="form-control rounded-lg" onchange="this.form.submit()">
                        <option value="">Tous les services</option>
                        @foreach($services as $srv)
                        <option value="{{ $srv->id }}" data-department="{{ $srv->department_id }}" {{ request('service_id') == $srv->id ? 'selected' : '' }}>
                            {{ $srv->name }}
                        </option>
                        @endforeach
                    </select>
                </div>
            </div>
            @endhasanyrole
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped projects mb-0">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Nom du Document</th>
                        <th>Département</th>
                        <th>Statut</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($documents as $doc)
                    <tr>
                        <td class="align-middle"><code>{{ $doc->reference }}</code></td>
                        <td class="align-middle">
                            <strong>{{ $doc->title }}</strong><br />
                            <small class="text-muted">
                                <i class="fas fa-user-edit"></i> Par : {{ $doc->user->name ?? 'Inconnu' }} |
                                <i class="fas fa-building"></i> Service : {{ $doc->service->name ?? 'N/A' }} |
                            </small>
                            <small class="text-muted text-uppercase">Catégorie : {{ $doc->category }}</small>
                        </td>
                        <td class="align-middle">{{ $doc->department->name ?? 'N/A' }}</td>
                        <td class="align-middle">
                            @php
                            $color = ['draft'=>'secondary','pending'=>'warning','validated'=>'success','rejected'=>'danger'][$doc->status] ?? 'dark';
                            @endphp
                            <span class="badge badge-{{ $color }}">{{ ucfirst($doc->status) }}</span>
                        </td>
                        <td class="text-right align-middle text-nowrap">
                            <div class="btn-group">
                                {{-- BOUTON DÉTAILS (Affiche Versions & Approbations sur la page) --}}
                                <button class="btn btn-default btn-sm" type="button" data-toggle="collapse" data-target="#details-{{ $doc->id }}">
                                    <i class="fas fa-plus text-primary"></i> Détails
                                </button>
                                <button class="btn btn-info btn-sm" title="voir" data-toggle="modal" data-target="#modal-show-{{ $doc->id }}">
                                    <i class="fas fa-eye"></i>
                                </button>
                                @can('modifier archives')
                                @if($doc->is_internal)
                                <!-- Si c'est interne, on va vers la PAGE d'édition CKEditor -->
                                <a href="{{ route('documents.edit_internal', $doc->id) }}" title="modifier" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i>
                                </a>
                                @else
                                <button class="btn btn-warning btn-sm" title="modifier" data-toggle="modal" data-target="#modal-edit-{{ $doc->id }}">
                                    <i class="fas fa-pencil-alt text-white"></i>
                                </button>
                                @endif
                                @endcan

                                @can('valider archives')
                                @if(in_array($doc->status, ['draft', 'pending']))
                                <button class="btn btn-success btn-sm" title="statut du document" data-toggle="modal" data-target="#modal-approve-{{ $doc->id }}">
                                    <i class="fas fa-check-double"></i>
                                </button>
                                @endif
                                @endcan


                                @can('signer archives')
                                    {{-- On affiche le bouton uniquement si le document est validé (ou pending selon tes besoins) --}}
                                    @if($doc->status == 'validated' && $doc->is_internal)
                                        <button type="button" title="Signer le document" class="btn btn-sm btn-dark" data-toggle="modal" data-target="#modal-sign-{{ $doc->id }}">
                                            <i class="fas fa-file-signature"></i>
                                        </button>
                                    @endif
                                @endcan

                                <button type="button"
                                    class="btn btn-sm btn-outline-primary"
                                    data-toggle="modal"
                                    data-target="#shareModal{{ $doc->id }}"

                                    title="Partager le document">
                                    <i class="fas fa-share-alt"></i>
                                </button>

                                @can('supprimer archives')
                                @if(!$doc->trashed())
                                <form action="{{ route('documents.destroy', $doc->id) }}" method="POST" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="supprimer"
                                        onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce document ?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                                @endif
                                @endcan

                                @can('telecharger archives')
                                <a href="{{ route('documents.download', $doc->id) }}" class="btn btn-primary btn-sm" title="télécharger"><i class="fas fa-download"></i></a>
                                @endcan
                            </div>
                        </td>
                    </tr>

                    {{-- DÉTAILS VISIBLES SUR LA PAGE --}}
                    <tr id="details-{{ $doc->id }}" class="collapse bg-light">
                        <td colspan="5" class="p-3">
                            <div class="row">
                                <div class="col-md-6 border-right">
                                    <h6 class="font-weight-bold"><i class="fas fa-history mr-1"></i> Historique des Versions</h6>
                                    <table class="table table-sm table-bordered bg-white">
                                        <thead>
                                            <tr>
                                                <th>v.</th>
                                                <th>Date</th>
                                                <th>Auteur</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($doc->versions as $v)
                                            <tr>
                                                <td><span class="badge badge-light border">v{{ $v->version_number }}</span></td>
                                                <td>{{ $v->created_at->format('d/m/Y') }}</td>
                                                <td>{{ $v->user->name ?? 'Système' }}</td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="font-weight-bold"><i class="fas fa-check-circle mr-1"></i> Suivi des Approbations</h6>
                                    @forelse($doc->approvals as $approval)
                                    <div class="small border-bottom mb-1 pb-1">
                                        <i class="fas fa-{{ $approval->status == 'approved' ? 'check text-success' : 'times text-danger' }}"></i>
                                        <strong>{{ $approval->user->name }}</strong>
                                        <span class="text-muted">({{ $approval->created_at->format('d/m/Y') }})</span>
                                        @if($approval->comment) <div class="text-muted ml-3"><em>"{{ $approval->comment }}"</em></div> @endif
                                    </div>
                                    @empty
                                    <p class="text-muted small">Aucune approbation enregistrée pour le moment.</p>
                                    @endforelse
                                </div>
                            </div>
                        </td>
                    </tr>

                    {{-- MODAL SHOW --}}
                    <div class="modal fade" id="modal-show-{{ $doc->id }}">
                        <div class="modal-dialog modal-xl" style="max-width: 95%;"> {{-- On utilise 95% de l'écran pour la largeur --}}
                            <div class="modal-content">
                                <div class="modal-header bg-info">
                                    <h4 class="modal-title"><i class="fas fa-file-alt mr-2"></i> {{ $doc->reference }} : {{ $doc->title }}</h4>
                                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                                </div>
                                <div class="modal-body p-0">
                                    <div class="row no-gutters">

                                        <div class="col-md-12">
                                            <div class="preview-container" style="height: 80vh; background: #525659;"> {{-- 80vh = 80% de la hauteur de l'écran --}}
                                                @if(str($doc->file_extension)->lower() == 'pdf')

                                                <iframe src="{{ route('documents.preview', $doc->id) }}?v={{ time() }}#toolbar=1&view=FitH" width="100%" height="100%" style="border: none;"></iframe>
                                                @elseif(in_array(str($doc->file_extension)->lower(), ['jpg', 'jpeg', 'png', 'gif']))
                                                <div style="display: flex; align-items: center; justify-content: center; height: 100%; overflow: auto;">
                                                    <img src="{{ route('documents.preview', $doc->id) }}" style="max-width: 100%; height: auto;">
                                                </div>
                                                @else
                                                <div class="text-center text-white pt-5">
                                                    <i class="fas fa-file-word fa-4x mb-3"></i>
                                                    <p>Aperçu indisponible pour .{{ $doc->file_extension }}</p>
                                                    <a href="{{ route('documents.download', $doc->id) }}" class="btn btn-light">Télécharger pour lire</a>
                                                </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer bg-light d-flex justify-content-between">
                                    <div>
                                        <span class="mr-3"><strong>Catégorie:</strong> {{ $doc->category }}</span>
                                        <span><strong>Département:</strong> {{ $doc->department->name ?? 'N/A' }}</span>
                                    </div>
                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- MODAL EDIT --}}
                    <div class="modal fade" id="modal-edit-{{ $doc->id }}">
                        <div class="modal-dialog">
                            <form action="{{ route('documents.update', $doc->id) }}" method="POST" enctype="multipart/form-data">
                                @csrf @method('PUT')
                                <div class="modal-content">
                                    <div class="modal-header bg-warning text-white">
                                        <h4 class="modal-title">Nouvelle version (v{{ $doc->current_version + 1 }})</h4>
                                    </div>
                                    <div class="modal-body">
                                        <div class="form-group">
                                            <label>Fichier</label>
                                            <input type="file" name="file" class="form-control" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Notes de changement</label>
                                            <textarea name="comment" class="form-control" required placeholder="Pourquoi changez-vous ce document ?"></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer"><button type="submit" class="btn btn-warning text-white">Mettre à jour</button></div>
                                </div>
                            </form>
                        </div>
                    </div>
                    {{-- MODAL DE SIGNATURE --}}
                    <div class="modal fade" id="modal-sign-{{ $doc->id }}">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h4 class="modal-title">Signature électronique : {{ $doc->title }}</h4>
                                </div>
                                <form action="{{ route('documents.sign', $doc->id) }}" method="POST" id="form-signature-{{ $doc->id }}">
                                    @csrf
                                    <div class="modal-body text-center">
                                        <p>Utilisez votre souris ou stylet pour signer ci-dessous :</p>
                                        <canvas id="signature-pad-{{ $doc->id }}" style="border: 1px solid #ddd; background: #f9f9f9; width: 100%; height: 200px;"></canvas>

                                        <!-- Champ caché qui stockera l'image de la signature -->
                                        <input type="hidden" name="signature_data" id="signature-data-{{ $doc->id }}">
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-default" onclick="clearSignature('{{ $doc->id }}')">Effacer</button>
                                        <button type="submit" class="btn btn-primary" onclick="saveSignature('{{ $doc->id }}', event)">Valider et Signer</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    {{-- MODAL APPROBATION --}}
                    <div class="modal fade" id="modal-approve-{{ $doc->id }}">
                        <div class="modal-dialog">
                            <form action="{{ route('approvals.store', $doc->id) }}" method="POST">
                                @csrf
                                <div class="modal-content">
                                    <div class="modal-header bg-success text-white">
                                        <h4 class="modal-title">Approbation : {{ $doc->reference }}</h4>
                                    </div>
                                    <div class="modal-body">
                                        <div class="form-group">
                                            <label>Décision</label>
                                            <select name="status" class="form-control" required>
                                                <option value="approved">✅ Approuver</option>
                                                <option value="rejected">❌ Rejeter</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label>Commentaire</label>
                                            <textarea name="comment" class="form-control" rows="3"></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer justify-content-between">
                                        <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                                        <button type="submit" class="btn btn-success">Enregistrer la décision</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    {{-- MODAL DE PARTAGE--}}
                    <div class="modal fade" id="shareModal{{ $doc->id }}" tabindex="-1" aria-labelledby="shareModalLabel{{ $doc->id }}" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="shareModalLabel{{ $doc->id }}">
                                        Partager le document : <span class="text-primary">{{ $doc->reference }}</span>
                                    </h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>

                                <form action="{{ route('documents.share.store', $doc->id) }}" method="POST">
                                    @csrf
                                    <div class="modal-body text-start">

                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Type de partage</label>
                                            <select name="share_type" class="form-select" data-doc-id="{{ $doc->id }}" onchange="toggleShareFields(this)" required>
                                                <option value="department">Partager avec une Direction entière</option>
                                                <option value="user">Partager avec un Agent spécifique (Nominatif)</option>
                                            </select>
                                        </div>

                                        <div class="mb-3" id="department_field_{{ $doc->id }}">
                                            <label class="form-label fw-bold">Sélectionner la Direction cible</label>

                                            <div class="input-group mb-2">
                                                <span class="input-group-text bg-light"><i class="fas fa-search text-muted small"></i></span>
                                                <input type="text" class="form-control form-control-sm" placeholder="Rechercher une direction..." onkeyup="filterSelectOptions(this, 'department_select_{{ $doc->id }}')">
                                            </div>

                                            <select name="department_id" id="department_select_{{ $doc->id }}" class="form-select" required>
                                                <option value="">-- Choisir une direction --</option>
                                                @foreach($departments as $dept)
                                                @if($dept->id !== $doc->department_id)
                                                <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                                @endif
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="mb-3 d-none" id="user_field_{{ $doc->id }}">
                                            <label class="form-label fw-bold">Sélectionner l'Agent</label>

                                            <div class="input-group mb-2">
                                                <span class="input-group-text bg-light"><i class="fas fa-search text-muted small"></i></span>
                                                <input type="text" class="form-control form-control-sm" placeholder="Rechercher un agent..." onkeyup="filterSelectOptions(this, 'user_select_{{ $doc->id }}')">
                                            </div>

                                            <select name="user_id" id="user_select_{{ $doc->id }}" class="form-select">
                                                <option value="">-- Choisir un agent --</option>
                                                @foreach($users as $u)
                                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->role ?? 'Agent' }})</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Droits accordés</label>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="permission" value="read" id="perm_read_{{ $doc->id }}" checked>
                                                <label class="form-check-label" for="perm_read_{{ $doc->id }}">
                                                    <i class="fas fa-eye text-secondary"></i> Lecture seule (Consulter et télécharger)
                                                </label>
                                            </div>
                                            <div class="form-check mt-2">
                                                <input class="form-check-input" type="radio" name="permission" value="edit" id="perm_edit_{{ $doc->id }}">
                                                <label class="form-check-label" for="perm_edit_{{ $doc->id }}">
                                                    <i class="fas fa-edit text-warning"></i> Co-auteur (Peut modifier le contenu)
                                                </label>
                                            </div>
                                        </div>

                                        @if($doc->shares->count() > 0)
                                        <hr>
                                        <label class="form-label fw-bold text-muted small">Partages actifs pour ce document :</label>
                                        <ul class="list-group list-group-flush border rounded">
                                            @foreach($doc->shares as $share)
                                            <li class="list-group-item d-flex justify-content-between align-items-center py-2 bg-light">
                                                <span class="small">
                                                    @if($share->shared_with_department_id)
                                                    <i class="fas fa-building text-primary"></i> <strong>{{ $share->department->name ?? 'Direction' }}</strong>
                                                    @else
                                                    <i class="fas fa-user text-info"></i> <strong>{{ $share->sharedWithUser->name ?? 'Agent' }}</strong>
                                                    @endif
                                                    <span class="badge bg-secondary ms-1">{{ $share->permission === 'edit' ? 'Modif' : 'Lecture' }}</span>
                                                </span>

                                                <button type="submit"
                                                    form="deleteShareForm{{ $share->id }}"
                                                    class="btn btn-link text-danger p-0 m-0 btn-sm"
                                                    title="Supprimer le partage"
                                                    onclick="return confirm('Révoquer cet accès ?')">
                                                    <i class="fas fa-times-circle"></i>
                                                </button>
                                            </li>
                                            @endforeach
                                        </ul>
                                        @endif

                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                        <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Confirmer le partage</button>
                                    </div>
                                </form>

                                @foreach($doc->shares as $share)
                                <form id="deleteShareForm{{ $share->id }}" action="{{ route('documents.share.destroy', $share->id) }}" method="POST" class="d-none">
                                    @csrf
                                    @method('DELETE')
                                </form>
                                @endforeach

                            </div>
                        </div>
                    </div>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer clearfix">
        {{ $documents->links() }}
    </div>
</div>

{{-- MODAL ADD --}}
<div class="modal fade" id="modal-add">
    <div class="modal-dialog">
        <form action="{{ route('documents.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-primary">
                    <h4 class="modal-title">Nouvel Archivage</h4>
                </div>
                <div class="modal-body">
                    {{-- BLOC D'ERREURS À AJOUTER --}}
                    @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul>
                            @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif
                    <div class="form-group">
                        <label>Titre</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Département</label>
                        @if($isAdmin)
                        {{-- L'admin et le DG voient tout le monde --}}
                        <select name="department_id" id="department_select" class="form-control" required>
                            <option value="">-- Sélectionner un département --</option>
                            @foreach($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                            @endforeach
                        </select>
                        @else
                        {{-- Sophie voit son département, ou "Direction Générale" par défaut si null --}}
                        <input type="text" class="form-control"
                            value="{{ $user->department?->name ?? 'Direction Générale' }}" readonly>

                        <input type="hidden" name="department_id"
                            value="{{ $user->department_id }}">
                        @endif
                    </div>

                    <div class="form-group">
                        <label>Service</label>
                        <select name="service_id" id="service_select" class="form-control">
                            <option value="">-- Aucun (Direction Générale) --</option>

                            @if($isAdmin)
                            {{-- L'admin verra tous les services --}}
                            @foreach($services as $serv)
                            <option value="{{ $serv->id }}" data-dept="{{ $serv->department_id }}">
                                {{ $serv->name }}
                            </option>
                            @endforeach
                            @else
                            {{-- Sophie voit uniquement les services de son département --}}
                            {{-- On utilise ?-> pour éviter le crash si department est null --}}
                            @foreach($user->department?->services ?? [] as $serv)
                            <option value="{{ $serv->id }}">{{ $serv->name }}</option>
                            @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Catégorie</label>
                        <select name="category" class="form-control" required>
                            <option value="Facture">Facture</option>
                            <option value="Contrat">Contrat</option>
                            <option value="Courrier">Courrier</option>
                            <option value="Autre">Autre</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Fichier</label>
                        <input type="file" name="file" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-primary">Enregistrer</button></div>
            </div>
        </form>
    </div>
</div>


@endsection

@section(
'footer'
)
<script>
    document.getElementById('department_select')?.addEventListener('change', function() {
        let deptId = this.value;
        let services = document.querySelectorAll('#service_select option');

        services.forEach(option => {
            // On cache les services qui n'appartiennent pas au département choisi
            if (option.value === "" || option.getAttribute('data-dept') === deptId) {
                option.style.display = 'block';
            } else {
                option.style.display = 'none';
            }
        });

        // Reset la sélection du service
        document.getElementById('service_select').value = "";
    });
</script>

<script>
    document.querySelectorAll('.open-doc').forEach(btn => {
        btn.addEventListener('click', function() {

            let id = this.getAttribute('data-id');

            fetch(`/documents/${id}/ajax`)
                .then(res => res.json())
                .then(doc => {

                    document.getElementById('doc-title').innerText = doc.title;
                    document.getElementById('doc-ref').innerText = doc.reference;

                    document.getElementById('doc-meta').innerHTML =
                        `Catégorie: ${doc.category ?? ''} <br>
                        Département: ${doc.department ?? ''} <br>
                        Signé par: ${doc.signer ?? ''} (${doc.signed_at ?? ''})`;

                    document.getElementById('doc-preview').src = doc.file_url;

                    $('#modal-show-global').modal('show');
                });
        });
    });
</script>

<script>
    // 🌟 AJOUT : Filtrage automatique du sélecteur de service au chargement
    document.addEventListener('DOMContentLoaded', function () {
        const deptSelect = document.getElementById('filter_department');
        const serviceSelect = document.getElementById('filter_service');

        if (deptSelect && serviceSelect) {
            const selectedDeptId = deptSelect.value;
            const options = serviceSelect.options;

            for (let i = 0; i < options.length; i++) {
                if (options[i].value === "") continue;

                const optDeptId = options[i].getAttribute('data-department');

                // Si un département est choisi, on ne garde que ses services
                if (selectedDeptId && optDeptId !== selectedDeptId) {
                    options[i].style.display = "none";
                } else {
                    options[i].style.display = "";
                }
            }
        }
    });

    // Fonction existante pour commuter l'affichage Direction / Agent
    function toggleShareFields(selectElement) {
        const docId = selectElement.getAttribute('data-doc-id');
        const shareType = selectElement.value;

        const deptField = document.getElementById('department_field_' + docId);
        const userField = document.getElementById('user_field_' + docId);

        const deptSelect = document.getElementById('department_select_' + docId);
        const userSelect = document.getElementById('user_select_' + docId);

        if (!deptField || !userField) {
            console.error("Champs introuvables pour le document ID : " + docId);
            return;
        }

        if (shareType === 'user') {
            userField.classList.remove('d-none');
            deptField.classList.add('d-none');

            userSelect.setAttribute('required', 'required');
            deptSelect.removeAttribute('required');
            deptSelect.value = "";
        } else {
            deptField.classList.remove('d-none');
            userField.classList.add('d-none');

            deptSelect.setAttribute('required', 'required');
            userSelect.removeAttribute('required');
            userSelect.value = "";
        }
    }

    // Fonction existante : Filtrage dynamique des options du sélecteur
    function filterSelectOptions(inputElement, selectId) {
        const filter = inputElement.value.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");
        const select = document.getElementById(selectId);
        const options = select.options;

        for (let i = 0; i < options.length; i++) {
            if (options[i].value === "") continue;

            const text = options[i].text.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");

            if (text.includes(filter)) {
                options[i].style.display = "";
            } else {
                options[i].style.display = "none";
            }
        }
    }
</script>
@endsection
