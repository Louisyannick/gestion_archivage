@extends('layouts.menu')
@section('header')
@endsection

@section('content')
<div class="container-fluid py-4">

    <!-- En-tête de la page -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-share-alt text-info"></i> Documents partagés avec moi</h1>
            <p class="text-muted small mb-0">Consultez ou modifiez les documents partagés par les autres directions et collaborateurs.</p>
        </div>
    </div>

    <!-- Barre de recherche -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form action="{{ route('documents.shared') }}" method="GET" class="row g-2">
                <div class="col-md-10">
                    <input type="text" name="search" class="form-control" placeholder="Rechercher par référence ou titre..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-info text-white"><i class="fas fa-search"></i> Filtrer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tableau des documents partagés -->
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Référence</th>
                            <th>Titre</th>
                            <th>Propriétaire / Direction Émettrice</th>
                            <th>Statut</th>
                            <th>Droits accordés</th>
                            <th>Date de partage</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($documents as $document)
                            @php
                                $currentShare = $document->shares->filter(function($share) use ($user) {
                                    return $share->shared_with_user_id === $user->id
                                        || $share->shared_with_department_id === $user->department_id
                                        || $share->shared_with_service_id === $user->service_id;
                                })->first();
                            @endphp
                            <tr>
                                <td><span class="badge bg-light text-dark border">{{ $document->reference }}</span></td>
                                <td>
                                    <strong>{{ $document->title }}</strong>
                                </td>
                                <td>
                                    <span class="small text-muted d-block"><i class="fas fa-user-circle"></i> {{ $document->user->name ?? 'Inconnu' }}</span>
                                    <span class="badge bg-secondary btn-sm">{{ $document->department->name ?? 'N/A' }}</span>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $document->status == 'Validé' ? 'success' : ($document->status == 'En cours' ? 'warning' : 'primary') }}">
                                        {{ $document->status }}
                                    </span>
                                </td>
                                <td>
                                    @if($currentShare && $currentShare->permission === 'edit')
                                        <span class="badge bg-warning text-dark"><i class="fas fa-edit"></i> Modification</span>
                                    @else
                                        <span class="badge bg-info text-white"><i class="fas fa-eye"></i> Lecture seule</span>
                                    @endif
                                </td>
                                <td><span class="small">{{ $currentShare ? $currentShare->created_at->format('d/m/Y H:i') : $document->created_at->format('d/m/Y') }}</span></td>
                                <td class="text-end">
                                    <div class="btn-group">
                                        <!-- Bouton Consulter Dynamique -->
                                        <button type="button"
                                                class="btn btn-sm btn-info text-white btn-show-doc"
                                                data-id="{{ $document->id }}"
                                                data-title="{{ $document->title }}"
                                                data-reference="{{ $document->reference }}"
                                                data-extension="{{ str($document->file_extension)->lower() }}"
                                                data-preview-url="{{ route('documents.preview', $document->id) }}"
                                                data-download-url="{{ route('documents.download', $document->id) }}"
                                                title="Voir le document">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <!-- Bouton Modifier -> Redirige vers ta PAGE ENTIÈRE dédiée -->
                                        @can('modifier archives')
                                            @if($currentShare && $currentShare->permission === 'edit')

                                                @if($document->is_internal)
                                                    <!-- CAS A : Document Interne -> Redirection vers la PAGE entière CKEditor -->
                                                    <a href="{{ route('documents.edit_internal', $document->id) }}"
                                                        class="btn btn-sm btn-warning"
                                                        title="Modifier le contenu (CKEditor)">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                @else
                                                    <!-- CAS B : Document Téléversé -> Déclenche une MODALE d'édition standard -->
                                                    <button type="button"
                                                            class="btn btn-sm btn-outline-warning btn-edit-uploaded"
                                                            data-id="{{ $document->id }}"
                                                            data-title="{{ $document->title }}"
                                                            title="Modifier les informations de l'archive">
                                                        <i class="fas fa-pencil-alt"></i>
                                                    </button>
                                                @endif

                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    <i class="fas fa-folder-open fa-2x d-block mb-2"></i>
                                    Aucun document n'a été partagé avec vous pour le moment.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination -->
        @if($documents->hasPages())
            <div class="card-footer bg-white">
                {{ $documents->links() }}
            </div>
        @endif
    </div>
</div>

<!-- ========================================== -->
<!-- UNIQUE MODALE DE VISUALISATION XL          -->
<!-- ========================================== -->
<div class="modal fade" id="showDocumentModal" tabindex="-1" aria-labelledby="showDocumentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" style="max-width: 95%;">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="showDocumentModalLabel">
                    <i class="fas fa-file-alt me-2"></i>
                    <span id="modal-doc-reference"></span> : <span id="modal-doc-title"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="preview-container" id="modal-preview-zone" style="height: 80vh; background: #525659;">
                    <!-- Le contenu (iframe, image ou message d'erreur) est injecté ici via JavaScript -->
                </div>
            </div>
            <div class="modal-footer bg-light d-flex justify-content-end">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>


<!-- ========================================================= -->
<!-- MODALE DE MODIFICATION POUR LES DOCUMENTS TÉLÉVERSÉS      -->
<!-- ========================================================= -->
<div class="modal fade" id="editUploadedModal" tabindex="-1" aria-labelledby="editUploadedModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form id="editUploadedForm" method="POST" action="" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title" id="editUploadedModalLabel"><i class="fas fa-pencil-alt me-2"></i> Modifier l'archive externe</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Champ Titre -->
                    <div class="mb-3">
                        <label for="edit-title-input" class="form-label fw-bold">Titre du Document</label>
                        <input type="text" class="form-control" id="edit-title-input" name="title" required>
                    </div>

                    <!-- Champ Remplacement de fichier -->
                    <div class="mb-3">
                        <label for="edit-file-input" class="form-label fw-bold">Remplacer le fichier joint <span class="text-muted small">(Optionnel)</span></label>
                        <input type="file" class="form-control" id="edit-file-input" name="document_file">
                        <div class="form-text text-muted small">Laissez vide si vous souhaitez conserver le fichier actuel.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-warning fw-bold"><i class="fas fa-save"></i> Enregistrer</button>
                </div>
            </div>
        </form>
    </div>
</div>
<!-- ========================================== -->
<!-- SCRIPT JAVASCRIPT POUR LA MODALE           -->
<!-- ========================================== -->
<script>
    document.addEventListener('DOMContentLoaded', function () {

        // --- GESTION DE LA VUE (IFRAME PDF XL) ---
        const viewButtons = document.querySelectorAll('.btn-show-doc');
        const viewModalElement = document.getElementById('showDocumentModal');

        if (viewButtons.length > 0 && viewModalElement) {
            viewButtons.forEach(button => {
                button.addEventListener('click', function () {
                    const title = this.getAttribute('data-title');
                    const reference = this.getAttribute('data-reference');
                    const extension = this.getAttribute('data-extension');
                    const previewUrl = this.getAttribute('data-preview-url');
                    const downloadUrl = this.getAttribute('data-download-url');

                    document.getElementById('modal-doc-title').textContent = title;
                    document.getElementById('modal-doc-reference').textContent = reference;

                    const previewZone = document.getElementById('modal-preview-zone');
                    const timestamp = new Date().getTime();

                    if (extension === 'pdf') {
                        previewZone.innerHTML = `<iframe src="${previewUrl}?v=${timestamp}#toolbar=1&view=FitH" width="100%" height="100%" style="border: none;"></iframe>`;
                    } else if (['jpg', 'jpeg', 'png', 'gif'].includes(extension)) {
                        previewZone.innerHTML = `
                            <div style="display: flex; align-items: center; justify-content: center; height: 100%; overflow: auto;">
                                <img src="${previewUrl}" style="max-width: 100%; height: auto;">
                            </div>`;
                    } else {
                        previewZone.innerHTML = `
                            <div class="text-center text-white pt-5">
                                <i class="fas fa-file-word fa-4x mb-3"></i>
                                <p>Aperçu indisponible pour les fichiers .${extension}</p>
                                <a href="${downloadUrl}" class="btn btn-light"><i class="fas fa-download"></i> Télécharger pour lire</a>
                            </div>`;
                    }

                    const bootstrapViewModal = window.bootstrap ? new bootstrap.Modal(viewModalElement) : new Bootstrap.Modal(viewModalElement);
                    bootstrapViewModal.show();
                });
            });
        }

        // --- GESTION DE LA MODIFICATION STANDARD (ARCHIVES TÉLÉVERSÉES) ---
        const editButtons = document.querySelectorAll('.btn-edit-uploaded');
        const editModalElement = document.getElementById('editUploadedModal');

        if (editButtons.length > 0 && editModalElement) {
            editButtons.forEach(button => {
                button.addEventListener('click', function () {
                    const id = this.getAttribute('data-id');
                    const title = this.getAttribute('data-title');

                    // Remplir le formulaire de la modale avec les infos de la ligne
                    document.getElementById('edit-title-input').value = title;

                    // Modifier dynamiquement la route du formulaire (ex: /documents/5)
                    const form = document.getElementById('editUploadedForm');
                    form.action = `/documents/${id}`;

                    // Ouvrir proprement la modale de modification
                    const bootstrapEditModal = window.bootstrap ? new bootstrap.Modal(editModalElement) : new Bootstrap.Modal(editModalElement);
                    bootstrapEditModal.show();
                });
            });
        }
    });
</script>

@endsection
