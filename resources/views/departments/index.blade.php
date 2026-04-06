@extends('layouts.menu')

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6"><h1>Gestion des Départements</h1></div>
            <div class="col-sm-6 text-right">
                @can('creer structures')
                <button class="btn btn-primary" data-toggle="modal" data-target="#addDept">
                    <i class="fas fa-plus"></i> Nouveau Département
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
                    <th>Nom</th>
                    <th>Entreprise Parente</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($departments as $dept)
                <tr>
                    <td><span class="badge badge-info">{{ $dept->code }}</span></td>
                    <td>{{ $dept->name }}</td>
                    <td><b>{{ $dept->companies->name ?? 'Aucune Entreprise' }} </b></td>
                    <td>
                        @can('modifier structures')
                        <button class="btn btn-sm btn-success" data-toggle="modal" data-target="#edit{{ $dept->id }}">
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
                    </td>
                </tr>

                {{-- MODAL EDIT --}}
                <div class="modal fade" id="edit{{ $dept->id }}">
                    <div class="modal-dialog">
                        <form action="{{ route('departments.update', $dept->id) }}" method="POST">
                            @csrf @method('PUT')
                            <div class="modal-content">
                                <div class="modal-header bg-success"><h4 class="modal-title">Modifier {{ $dept->name }}</h4></div>
                                <div class="modal-body">
                                    <div class="form-group">
                                        <label>Entreprise</label>
                                        <select name="company_id" class="form-control" required>
                                            @foreach($companies as $company)
                                                <option value="{{ $company->id }}" {{ $dept->company_id == $company->id ? 'selected' : '' }}>
                                                    {{ $company->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Code</label>
                                        <input type="text" name="code" value="{{ $dept->code }}" class="form-control" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Nom</label>
                                        <input type="text" name="name" value="{{ $dept->name }}" class="form-control" required>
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
</div>

{{-- MODAL ADD --}}
<div class="modal fade" id="addDept">
    <div class="modal-dialog">
        <form action="{{ route('departments.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-primary"><h4 class="modal-title">Ajouter un Département</h4></div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Choisir l'Entreprise</label>
                        <select name="company_id" class="form-control" required>
                            <option value="">Sélectionner...</option>
                            @foreach($companies as $company)
                                <option value="{{ $company->id }}">{{ $company->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Code</label>
                        <input type="text" name="code" class="form-control" placeholder="ex: COMPTA" required>
                    </div>
                    <div class="form-group">
                        <label>Nom du département</label>
                        <input type="text" name="name" class="form-control" placeholder="ex: Service Comptabilité" required>
                    </div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-primary">Créer</button></div>
            </div>
        </form>
    </div>
</div>
@endsection
