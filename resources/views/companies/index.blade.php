@extends('layouts.menu')

@section('title', 'Gestion des Entreprises')

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1><i class="fas fa-city"></i> Entreprises / Filiales</h1>
            </div>
            <div class="col-sm-6 text-right">
                @can('creer structures')
                <button class="btn btn-primary" data-toggle="modal" data-target="#addCompany">
                    <i class="fas fa-plus-circle"></i> Ajouter une entreprise
                </button>
                @endcan
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-striped table-valign-middle">
            <thead>
                <tr>
                    <th>Entreprise</th>
                    <th>ID / Registre</th>
                    <th>Contact</th>
                    <th>Départements</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($companies as $company)
                <tr>
                    <td>
                        <strong>{{ $company->name }}</strong><br>
                        <small class="text-muted"><i class="fas fa-map-marker-alt"></i> {{ $company->address ?? 'N/A' }}</small>
                    </td>
                    <td><span class="badge badge-secondary">{{ $company->registration_number }}</span></td>
                    <td>
                        @if($company->email) <a href="mailto:{{ $company->email }}"><i class="fas fa-envelope"></i></a> @endif
                        @if($company->phone) <span class="ml-2"><i class="fas fa-phone"></i> {{ $company->phone }}</span> @endif
                    </td>
                    <td>
                        <span class="badge badge-info">{{ $company->departments_count ?? 0 }}</span>
                    </td>
                    <td class="text-right">
                        <button class="btn btn-sm btn-success" data-toggle="modal" data-target="#edit{{ $company->id }}">
                            <i class="fas fa-edit"></i>
                        </button>
                        <form action="{{ route('companies.destroy', $company->id) }}" method="POST" style="display:inline">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-danger" onclick="return confirm('Supprimer cette entreprise et ses contacts ?')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>

                {{-- MODAL EDIT --}}
                <div class="modal fade" id="edit{{ $company->id }}">
                    <div class="modal-dialog modal-lg">
                        <form action="{{ route('companies.update', $company->id) }}" method="POST">
                            @csrf @method('PUT')
                            <div class="modal-content">
                                <div class="modal-header bg-success text-white">
                                    <h4 class="modal-title">Modifier {{ $company->name }}</h4>
                                </div>
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Nom de l'entreprise</label>
                                                <input type="text" name="name" value="{{ $company->name }}" class="form-control" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>N° Enregistrement (NIF/RCCM)</label>
                                                <input type="text" name="registration_number" value="{{ $company->registration_number }}" class="form-control" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Email de contact</label>
                                                <input type="email" name="email" value="{{ $company->email }}" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Téléphone</label>
                                                <input type="text" name="phone" value="{{ $company->phone }}" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="form-group">
                                                <label>Adresse physique</label>
                                                <textarea name="address" class="form-control" rows="2">{{ $company->address }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer justify-content-between">
                                    <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                                    <button type="submit" class="btn btn-success">Enregistrer les changements</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer clearfix">
        {{ $companies->links() }}
    </div>
</div>

{{-- MODAL ADD --}}
<div class="modal fade" id="addCompany">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('companies.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h4 class="modal-title">Nouvelle Entreprise</h4>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nom de l'entreprise <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" placeholder="ex: Africa Digital Corp" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>N° Enregistrement <span class="text-danger">*</span></label>
                                <input type="text" name="registration_number" class="form-control" placeholder="ex: RCCM-GA-2024-B-123" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" placeholder="contact@entreprise.com">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Téléphone</label>
                                <input type="text" name="phone" class="form-control" placeholder="+241 00 00 00 00">
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                <label>Adresse postale / physique</label>
                                <input type="text" name="address" class="form-control" placeholder="Libreville, Gabon">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Fermer</button>
                    <button type="submit" class="btn btn-primary">Créer l'entreprise</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
