@extends('layouts.menu')
@section('title', '| gestion des services')
@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2 align-items-center">
            <div class="col-sm-6 col-12 mb-2 mb-sm-0">
                <h1><i class="fas fa-concierge-bell"></i> Gestion des Services</h1>
            </div>
            <div class="col-sm-6 col-12 text-sm-right text-left mb-3 mb-sm-0">
                @can('creer structures')
                <button class="btn btn-primary btn-block d-sm-inline-block w-auto" data-toggle="modal" data-target="#addService">
                    <i class="fas fa-plus"></i> Nouveau Service
                </button>
                @endcan
            </div>
            <div class="col-xl-4 col-md-6 col-12 mt-2">
                <form action="{{ route('services.index') }}" method="GET">
                    <div class="input-group">
                        <input type="text" name="search" class="form-control" placeholder="Rechercher un service (nom, code...)" value="{{ request('search') }}">
                        <div class="input-group-append">
                            <button class="btn btn-primary" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                            @if(request('search'))
                            <a href="{{ route('services.index') }}" class="btn btn-default border" title="Réinitialiser">
                                <i class="fas fa-times text-danger"></i>
                            </a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm m-2">
    <!-- table-responsive ajoutée ici pour protéger l'affichage sur mobile -->
    <div class="card-body p-0 table-responsive">
        <table class="table table-hover table-valign-middle text-nowrap">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Nom du Service</th>
                    <th>Département</th>
                    <th>Entreprise</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($services as $service)
                <tr>
                    <td><span class="badge badge-secondary px-2 py-1">{{ $service->code }}</span></td>
                    <td class="text-wrap"><strong>{{ $service->name }}</strong></td>
                    <td class="text-wrap">{{ $service->department->name ?? 'Aucun' }}</td>
                    <td>
                        <span class="badge badge-dark px-2 py-1">
                            {{ $service->department->companies->name ?? ($service->department->company->name ?? 'N/A') }}
                        </span>
                    </td>
                    <td>
                        @can('modifier structures')
                        <button class="btn btn-sm btn-success" data-toggle="modal" data-target="#edit{{ $service->id }}" title="Modifier">
                            <i class="fas fa-edit"></i>
                        </button>
                        @endcan
                        @can('supprimer structures')
                        <form action="{{ route('services.destroy', $service->id) }}" method="POST" style="display:inline">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-danger" onclick="return confirm('Supprimer ce service ?')" title="Supprimer">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                        @endcan
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($services->hasPages())
    <div class="card-footer bg-white">
        <div class="d-flex justify-content-center justify-content-sm-end">
            {{ $services->links() }}
        </div>
    </div>
    @endif
</div>

<!-- SECTION MODALS (Placées en toute sécurité à l'extérieur des conteneurs de listes) -->
@foreach($services as $service)
<div class="modal fade" id="edit{{ $service->id }}" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('services.update', $service->id) }}" method="POST">
            @csrf @method('PUT')
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h4 class="modal-title">Modifier {{ $service->name }}</h4>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold">Département Parent</label>
                        <select name="department_id" class="form-control" required>
                            @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ $service->department_id == $dept->id ? 'selected' : '' }}>
                                {{ $dept->name }} ({{ $dept->company->name ?? ($dept->companies->name ?? 'N/A') }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold">Code Service (Non modifiable)</label>
                        <input type="text" value="{{ $service->code }}" class="form-control" readonly style="background-color: #e9ecef; cursor: not-allowed;">
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold">Nom du Service</label>
                        <input type="text" name="name" value="{{ $service->name }}" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default border" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-success">Mettre à jour</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endforeach

<!-- Modal Ajouter un Service -->
<div class="modal fade" id="addService" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('services.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h4 class="modal-title">Ajouter un Service</h4>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold">Département</label>
                        <select name="department_id" class="form-control" required>
                            <option value="">Sélectionner le département...</option>
                            @foreach($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }} ({{ $dept->companies->name ?? ($dept->company->name ?? 'N/A') }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="alert alert-info py-2">
                        <i class="fas fa-info-circle mr-2"></i>
                        <strong>Génération automatique :</strong> Le code du service sera généré à partir de son nom.
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Nom du Service</label>
                        <input type="text" name="name" class="form-control" placeholder="ex: Service de la Paie" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default border" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Créer</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
