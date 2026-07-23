@extends('layouts.menu')

@section('title')
| Corbeille Utilisateurs
@endsection

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <!-- Rendu responsive de l'en-tête (empilé sur mobile, aligné sur PC) -->
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-3">
            <div class="mb-2 mb-sm-0">
                <h1 class="m-0 text-danger text-md-lg"><i class="fas fa-trash-alt"></i> Utilisateurs Désactivés</h1>
            </div>
            <div>
                <a href="{{ route('users.index') }}" class="btn btn-primary w-100 w-sm-auto">
                    <i class="fas fa-arrow-left"></i> Retour à la liste active
                </a>
            </div>
        </div>
    </div>
</div>

<div class="content">
    <div class="container-fluid">
        <div class="card border-danger">
            <div class="card-header bg-danger text-white">
                <h3 class="card-title text-sm-md">Comptes en attente de suppression définitive ou restauration</h3>
            </div>

            <div class="card-body p-0">
                <!-- La classe table-responsive garantit un scroll horizontal doux sur mobile uniquement -->
                <div class="table-responsive">
                    <table class="table table-hover table-striped table-sm text-nowrap mb-0">
                        <thead>
                            <tr>
                                <th style="width: 10px">#</th>
                                <th>Nom</th>
                                <th>Email</th>
                                <th>Désactivé le</th>
                                <th>Rôle</th>
                                <th style="min-width: 200px">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($users as $user)
                            <tr>
                                <td>{{ $user->id }}</td>
                                <td><strong>{{ $user->name }}</strong></td>
                                <td>{{ $user->email }}</td>
                                <td class="text-muted">{{ $user->deleted_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    {{-- Adaptation aux rôles Spatie --}}
                                    @if($user->hasRole('Administrateur'))
                                        <span class="badge badge-danger">Administrateur</span>
                                    @elseif($user->hasRole('Directeur General'))
                                        <span class="badge badge-warning">Directeur Général</span>
                                    @elseif($user->hasRole('Secretaire'))
                                        <span class="badge badge-success">Secrétaire</span>
                                    @else
                                        <span class="badge badge-info">Agent</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        {{-- Formulaire de restauration --}}
                                        <form action="{{ route('users.restore', $user->id) }}" method="POST" class="mr-2">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="fas fa-undo"></i> Réactiver
                                            </button>
                                        </form>

                                        {{-- Formulaire Suppression Définitive --}}
                                        <form action="{{ route('users.force-delete', $user->id) }}" method="POST"
                                            onsubmit="return confirm('⚠️ ATTENTION : Cette action effacera définitivement l\'utilisateur. Continuer ?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-dark">
                                                <i class="fas fa-fire-alt"></i> Détruire
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center p-4 text-muted">
                                    <i class="fas fa-folder-open fa-2x mb-2 d-block"></i>
                                    Aucun utilisateur dans la corbeille.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination alignée de manière fluide -->
            <div class="card-footer clearfix d-flex justify-content-center justify-content-sm-end">
                <div class="table-responsive m-0">
                    {{ $users->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
