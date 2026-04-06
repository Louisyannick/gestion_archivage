@extends('layouts.menu')

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6"><h1><i class="fas fa-concierge-bell"></i> Gestion des Services</h1></div>
            <div class="col-sm-6 text-right">
                @can('creer structures')
                <button class="btn btn-primary" data-toggle="modal" data-target="#addService">
                    <i class="fas fa-plus"></i> Nouveau Service
                </button>
                @endcan
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover">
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
                    <td><span class="badge badge-secondary">{{ $service->code }}</span></td>
                    <td>{{ $service->name }}</td>
                    <td>{{ $service->department->name ?? 'Aucun' }}</td>
                    <td><span class="badge badge-dark">{{ $service->department->companies->name ?? 'N/A' }}</span></td>
                    <td>
                        @can('modifier structures')
                        <button class="btn btn-sm btn-success" data-toggle="modal" data-target="#edit{{ $service->id }}">
                            <i class="fas fa-edit"></i>
                        </button>
                        @endcan
                        @can('supprimer structures')
                        <form action="{{ route('services.destroy', $service->id) }}" method="POST" style="display:inline">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-danger" onclick="return confirm('Supprimer ce service ?')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                        @endcan
                    </td>
                </tr>

                <div class="modal fade" id="edit{{ $service->id }}">
                    <div class="modal-dialog">
                        <form action="{{ route('services.update', $service->id) }}" method="POST">
                            @csrf @method('PUT')
                            <div class="modal-content">
                                <div class="modal-header bg-success text-white"><h4 class="modal-title">Modifier {{ $service->name }}</h4></div>
                                <div class="modal-body">
                                    <div class="form-group">
                                        <label>Département Parent</label>
                                        <select name="department_id" class="form-control" required>
                                            @foreach($departments as $dept)
                                                <option value="{{ $dept->id }}" {{ $service->department_id == $dept->id ? 'selected' : '' }}>
                                                    {{ $dept->name }} ({{ $dept->company->name ?? 'N/A' }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Code</label>
                                        <input type="text" name="code" value="{{ $service->code }}" class="form-control" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Nom du Service</label>
                                        <input type="text" name="name" value="{{ $service->name }}" class="form-control" required>
                                    </div>
                                </div>
                                <div class="modal-footer"><button type="submit" class="btn btn-success">Mettre à jour</button></div>
                            </div>
                        </form>
                    </div>
                </div>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $services->links() }}</div>
</div>

<div class="modal fade" id="addService">
    <div class="modal-dialog">
        <form action="{{ route('services.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-primary text-white"><h4 class="modal-title">Ajouter un Service</h4></div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Département</label>
                        <select name="department_id" class="form-control" required>
                            <option value="">Sélectionner le département...</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->name }} ({{ $dept->companies->name ?? 'N/A' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Code Service</label>
                        <input type="text" name="code" class="form-control" placeholder="ex: PAYRO-01" required>
                    </div>
                    <div class="form-group">
                        <label>Nom du Service</label>
                        <input type="text" name="name" class="form-control" placeholder="ex: Service de la Paie" required>
                    </div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-primary">Créer</button></div>
            </div>
        </form>
    </div>
</div>
@endsection
