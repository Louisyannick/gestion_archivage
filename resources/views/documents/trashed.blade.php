@extends('layouts.menu')

@section('title', 'Corbeille des Archives')

@section('content')
<div class="container-fluid">
    @if ($errors->any())
            <div class="alert alert-danger">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    <div class="row">
        <div class="col-12">
            <div class="card card-danger card-outline">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-trash-restore mr-2"></i> Documents supprimés (Corbeille)</h3>
                    <div class="card-tools">
                        <a href="{{ route('documents.index') }}" class="btn btn-default btn-sm">
                            <i class="fas fa-arrow-left"></i> Retour à la liste
                        </a>
                    </div>
                </div>

                <div class="card-body table-responsive p-0">
                    <table class="table table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th>Référence</th>
                                <th>Titre / Auteur</th>
                                <th>Département</th>
                                <th>Supprimé le</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($documents as $doc)
                            <tr>
                                <td class="align-middle"><code>{{ $doc->reference }}</code></td>
                                <td class="align-middle">
                                    <strong>{{ $doc->title }}</strong><br>
                                    <small class="text-muted">Par : {{ $doc->user->name }}</small>
                                </td>
                                <td class="align-middle">{{ $doc->department->name ?? 'N/A' }}</td>
                                <td class="align-middle text-danger">
                                    {{ $doc->deleted_at->format('d/m/Y H:i') }}
                                </td>
                                <td class="text-right align-middle">
                                    {{-- BOUTON RESTAURER --}}
                                    <form action="{{ route('documents.restore', $doc->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-success btn-sm" title="Restaurer le document">
                                            <i class="fas fa-undo"></i> Restaurer
                                        </button>
                                    </form>

                                    {{-- BOUTON SUPPRIMER DÉFINITIVEMENT --}}
                                    <form action="{{ route('documents.force-delete', $doc->id) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Attention ! Le fichier sera supprimé du serveur. Cette action est irréversible.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm" title="Supprimer définitivement">
                                            <i class="fas fa-fire"></i> Supprimer
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-4">
                                    <span class="text-muted">La corbeille est vide.</span>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($documents instanceof \Illuminate\Pagination\LengthAwarePaginator)
                <div class="card-footer clearfix">
                    {{ $documents->links() }}
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
