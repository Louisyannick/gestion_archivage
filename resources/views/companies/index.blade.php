@extends('layouts.menu')

@section('title', ' | Gestion des Entreprises')

@section('content')
<div class="content-header px-2">
    <div class="container-fluid p-0">
        <!-- En-tête adaptatif : Colonne sur mobile, ligne alignée sur tablette/PC -->
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-3 gap-2">
            <h1 class="m-0 text-truncate"><i class="fas fa-city"></i> Entreprises / Filiales</h1>
            @can('creer structures')
            <button class="btn btn-primary mt-2 mt-sm-0 w-100 w-sm-auto" data-toggle="modal" data-target="#addCompany">
                <i class="fas fa-plus-circle"></i> Ajouter une entreprise
            </button>
            @endcan
        </div>
    </div>

    <!-- Zone de recherche responsive -->
    <div class="row mb-3">
        <div class="col-xl-4 col-md-6 col-12">
            <form action="{{ route('companies.index') }}" method="GET">
                <div class="input-group">
                    <input type="text"
                        name="search"
                        class="form-control"
                        placeholder="Rechercher une entreprise (Nom, RCCM, Email)..."
                        value="{{ request('search') }}">
                    <div class="input-group-append">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                        @if(request('search'))
                        <a href="{{ route('companies.index') }}" class="btn btn-default" title="Réinitialiser">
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
    <!-- table-responsive permet d'éviter que le tableau ne déforme la page sur mobile -->
    <div class="card-body p-0 table-responsive">
        <table class="table table-striped table-valign-middle text-nowrap">
            <thead>
                <tr>
                    <th>Entreprise</th>
                    <th>ID / Registre</th>
                    <th>Contact</th>
                    <th>Départements</th>
                    <th class="text-right pr-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($companies as $company)
                <tr>
                    <td class="text-wrap" style="min-width: 200px;">
                        <strong>{{ $company->name }}</strong><br>
                        <small class="text-muted"><i class="fas fa-map-marker-alt"></i> {{ $company->address ?? 'N/A' }}</small>
                    </td>
                    <td><span class="badge badge-secondary">{{ $company->registration_number }}</span></td>
                    <td>
                        @if($company->email)
                            <a href="mailto:{{ $company->email }}" class="btn btn-xs btn-outline-secondary p-1"><i class="fas fa-envelope"></i></a>
                        @endif
                        @if($company->phone)
                            <span class="ml-2"><i class="fas fa-phone"></i> {{ $company->phone }}</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge badge-info">{{ $company->departments_count ?? 0 }}</span>
                    </td>
                    <td class="text-right pr-3">
                        <div class="d-inline-flex justify-content-end gap-1">
                            <button class="btn btn-sm btn-success mr-1" data-toggle="modal" data-target="#edit{{ $company->id }}">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form action="{{ route('companies.destroy', $company->id) }}" method="POST" style="display:inline">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-danger" onclick="return confirm('Supprimer cette entreprise et ses contacts ?')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>

                {{-- MODAL EDIT --}}
                <div class="modal fade" id="edit{{ $company->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                        <form action="{{ route('companies.update', $company->id) }}" method="POST" class="w-100">
                            @csrf @method('PUT')
                            <div class="modal-content">
                                <div class="modal-header bg-success text-white">
                                    <h4 class="modal-title text-truncate">Modifier {{ $company->name }}</h4>
                                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <div class="modal-body">
                                    <div class="container-fluid p-0">
                                        <div class="row">
                                            <div class="col-md-6 col-12">
                                                <div class="form-group">
                                                    <label>Nom de l'entreprise</label>
                                                    <input type="text" name="name" value="{{ $company->name }}" class="form-control" required>
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-12">
                                                <div class="form-group">
                                                    <label>N° Enregistrement (NIF/RCCM)</label>
                                                    <input type="text"
                                                        name="registration_number"
                                                        value="{{ $company->registration_number }}"
                                                        class="form-control bg-light"
                                                        readonly
                                                        required>
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-12">
                                                <div class="form-group">
                                                    <label>Email de contact</label>
                                                    <input type="email" name="email" value="{{ $company->email }}" class="form-control">
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-12">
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
                                </div>
                                <div class="modal-footer d-flex justify-content-between flex-wrap">
                                    <button type="button" class="btn btn-default mb-2 mb-sm-0" data-dismiss="modal">Annuler</button>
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
        <div class="d-flex justify-content-center justify-content-sm-end">
            {{ $companies->links() }}
        </div>
    </div>
</div>

{{-- MODAL ADD --}}
<div class="modal fade" id="addCompany" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <form action="{{ route('companies.store') }}" method="POST" class="w-100">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h4 class="modal-title">Nouvelle Entreprise</h4>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="container-fluid p-0">
                        <div class="row">
                            <div class="col-md-6 col-12">
                                <div class="form-group">
                                    <label>Nom de l'entreprise <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" placeholder="ex: Africa Digital Corp" required>
                                </div>
                            </div>
                            <div class="col-md-6 col-12">
                                <div class="form-group">
                                    <label>N° Enregistrement (NIF/RCCM)</label>
                                    <input type="text"
                                        class="form-control bg-light border-dashed"
                                        placeholder="[ Généré automatiquement à la validation ]"
                                        readonly>
                                    <small class="form-text text-muted">Exemple : RG-LBV-2026-B-0001</small>
                                </div>
                            </div>
                            <div class="col-md-6 col-12">
                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" name="email" class="form-control" placeholder="contact@entreprise.com">
                                </div>
                            </div>
                            <div class="col-md-6 col-12">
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
                </div>
                <div class="modal-footer d-flex justify-content-between flex-wrap">
                    <button type="button" class="btn btn-default mb-2 mb-sm-0" data-dismiss="modal">Fermer</button>
                    <button type="submit" class="btn btn-primary">Créer l'entreprise</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
