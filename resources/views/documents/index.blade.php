@php
$user = auth()->user();
$isAdmin = $user && $user->hasRole('Administrateur système');
@endphp

@extends('layouts.menu')

@section('title', 'Gestion des Documents')

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Archivage Numérique</h1>
            </div>
            <div class="col-sm-6 text-right">
                @can('creer archives')
                <button class="btn btn-primary" data-toggle="modal" data-target="#modal-add">
                    <i class="fas fa-user-plus"></i> Nouvel Archivage
                </button>
                @endcan
                @can('supprimer archives')
                <a href="{{ route('documents.trashed') }}?status=trashed" class="btn btn-secondary">
                    <i class="fas fa-trash-restore"></i> Corbeille
                </a>
                @endcan
            </div>
        </div>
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
                                <button class="btn btn-warning btn-sm" title="modifier" data-toggle="modal" data-target="#modal-edit-{{ $doc->id }}">
                                    <i class="fas fa-pencil-alt text-white"></i>
                                </button>
                                @endcan

                                @can('valider archives')
                                @if($doc->status == 'pending')
                                <button class="btn btn-success btn-sm" title="statut du document" data-toggle="modal" data-target="#modal-approve-{{ $doc->id }}">
                                    <i class="fas fa-check-double"></i>
                                </button>
                                @endif
                                @endcan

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
                                <a href="{{ route('documents.download', $doc) }}" class="btn btn-primary btn-sm" title="télécharger"><i class="fas fa-download"></i></a>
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

                                                <iframe src="{{ route('documents.preview', $doc->id) }}#toolbar=1&view=FitH" width="100%" height="100%" style="border: none;"></iframe>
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
@endsection
