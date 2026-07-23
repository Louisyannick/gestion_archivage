@extends('layouts.menu')

@section('content')
<div class="content-header px-2">
    <div class="container-fluid p-0">
        <!-- En-tête adaptatif : Titre et bouton empilés sur mobile, alignés sur PC -->
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-3 gap-2">
            <h1 class="m-0 text-truncate">Gestion des Départements</h1>
            @can('creer structures')
            <button class="btn btn-primary mt-2 mt-sm-0 w-100 w-sm-auto" data-toggle="modal" data-target="#addDept">
                <i class="fas fa-plus"></i> Nouveau Département
            </button>
            @endcan
        </div>
    </div>

    <!-- Zone de recherche responsive -->
    <div class="row mb-3">
        <div class="col-xl-4 col-md-6 col-12">
            <form action="{{ route('departments.index') }}" method="GET">
                <div class="input-group">
                    <input type="text"
                           name="search"
                           class="form-control"
                           placeholder="Rechercher un département (nom, code...)"
                           value="{{ request('search') }}">
                    <div class="input-group-append">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                        @if(request('search'))
                        <a href="{{ route('departments.index') }}" class="btn btn-default" title="Réinitialiser">
                            <i class="fas fa-times text-danger"></i>
                        </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="card mx-2">
    <!-- table-responsive protège la mise en page générale sur smartphone -->
    <div class="card-body p-0 table-responsive">
        <table class="table table-hover table-valign-middle text-nowrap">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Nom</th>
                    <th>Entreprise Parente</th>
                    <th class="text-right pr-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($departments as $dept)
                <tr>
                    <td><span class="badge badge-info">{{ $dept->code }}</span></td>
                    <td class="text-wrap" style="min-width: 180px;">{{ $dept->name }}</td>
                    <td class="text-wrap"><b>{{ $dept->companies->name ?? 'Aucune Entreprise' }} </b></td>
                    <td class="text-right pr-3">
                        <div class="d-inline-flex justify-content-end gap-1">
                            @can('modifier structures')
                            <button class="btn btn-sm btn-success mr-1" data-toggle="modal" data-target="#edit{{ $dept->id }}">
                                <i class="fas fa-edit"></i>
                            </button>
                            @endcan

                            @can('supprimer structures')
                            <form action="{{ route('departments.destroy', $dept->id) }}" method="POST" style="display:inline">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-danger" onclick="return confirm('Supprimer ?')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            @endcan
                        </div>
                    </td>
                </tr>

                {{-- MODAL EDIT --}}
                <div class="modal fade" id="edit{{ $dept->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered" role="document">
                        <form action="{{ route('departments.update', $dept->id) }}" method="POST" class="w-100">
                            @csrf @method('PUT')
                            <div class="modal-content">
                                <div class="modal-header bg-success text-white">
                                    <h4 class="modal-title text-truncate">Modifier {{ $dept->name }}</h4>
                                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <div class="modal-body">
                                    <div class="form-group">
                                        <label>Entreprise <span class="text-danger">*</span></label>
                                        <select name="company_id" class="form-control" required>
                                            @foreach($companies as $company)
                                                <option value="{{ $company->id }}" {{ $dept->company_id == $company->id ? 'selected' : '' }}>
                                                    {{ $company->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label>Code Trigramme</label>
                                        <input type="text" value="{{ $dept->code }}" class="form-control bg-light" readonly style="cursor: not-allowed;">
                                        <small class="form-text text-muted">Le code est géré automatiquement par le système lors de la création.</small>
                                    </div>

                                    <div class="form-group">
                                        <label>Nom du département <span class="text-danger">*</span></label>
                                        <input type="text" name="name" value="{{ $dept->name }}" class="form-control" required>
                                    </div>
                                </div>
                                <div class="modal-footer d-flex justify-content-between">
                                    <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                                    <button type="submit" class="btn btn-success">Mettre à jour</button>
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

{{-- MODAL ADD --}}
<div class="modal fade" id="addDept" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form action="{{ route('departments.store') }}" method="POST" class="w-100">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h4 class="modal-title">Ajouter un Département</h4>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Choisir l'Entreprise <span class="text-danger">*</span></label>
                        <select name="company_id" class="form-control" required>
                            <option value="">Sélectionner...</option>
                            @foreach($companies as $company)
                                <option value="{{ $company->id }}">{{ $company->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Nom du département <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="ex: Service Comptabilité" required>
                    </div>

                    <div class="alert alert-info mt-3 mb-0" style="border-left: 4px solid #117a8b;">
                        <i class="fas fa-info-circle mr-2"></i>
                        <strong>Génération automatique :</strong> Le code trigramme (ex: <code>RH</code>, <code>DSI</code>) sera automatiquement généré à partir du nom du département.
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Créer</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
