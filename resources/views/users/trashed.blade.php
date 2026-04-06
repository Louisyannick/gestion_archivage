@extends('layouts.menu')

@section('title')
Gestion d'Archivage | Corbeille Utilisateurs
@endsection

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0 text-danger"><i class="fas fa-trash-alt"></i> Utilisateurs Désactivés</h1>
            </div>
            <div class="col-sm-6 text-right">
                <a href="{{ route('users.index') }}" class="btn btn-primary">
                    <i class="fas fa-arrow-left"></i> Retour à la liste active
                </a>
            </div>
        </div>
    </div>
</div>

<div class="card border-danger">
    <div class="card-header bg-danger text-white">
        <h3 class="card-title">Comptes en attente de suppression définitive ou restauration</h3>
    </div>

    <div class="card-body p-0">
        <table class="table table-hover table-sm">
            <thead>
                <tr>
                    <th style="width: 10px">#</th>
                    <th>Nom</th>
                    <th>Email</th>
                    <th style="width: 180px">Désactivé le</th>
                    <th>Role</th>
                    <th style="width: 250px">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                <tr>
                    <td>{{ $user->id }}</td>
                    <td>{{ $user->name }}</td>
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
                        <div class="btn-group">
                            {{-- Formulaire de restauration --}}
                            <form action="{{ route('users.restore', $user->id) }}" method="POST" style="margin-right: 5px;">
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
                        Aucun utilisateur dans la corbeille.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer clearfix">
        {{ $users->links() }}
    </div>
</div>
@endsection
