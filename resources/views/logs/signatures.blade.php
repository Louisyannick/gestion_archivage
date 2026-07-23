@extends('layouts.menu')
@section('title', '| Journal des signatures')

@section('content')
<div class="container-fluid py-4">
    <div class="card shadow-sm border-0">
        <!-- En-tête -->
        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-3">
            <h5 class="mb-0 fs-6">
                <i class="fas fa-file-signature me-2 text-primary"></i>Journal National des Signatures (Logs)
            </h5>
            <span class="badge bg-primary px-3 py-2">
                {{ number_format($logs->total(), 0, ',', ' ') }} {{ Str::plural('signature', $logs->total()) }}
            </span>
        </div>

        <div class="card-body">
            <!-- Formulaire de filtre -->
            <div class="card bg-light border-0 mb-4">
                <div class="card-body">
                    <form action="{{ route('logs.signatures') }}" method="GET">
                        <div class="row g-3 align-items-end">

                            <!-- Recherche -->
                            <div class="col-lg-4 col-md-6">
                                <label for="search" class="form-label small fw-bold text-muted">Recherche</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                                    <input type="text" name="search" id="search" class="form-control"
                                        placeholder="Réf document, agent, IP..." value="{{ request('search') }}">
                                </div>
                            </div>

                            <!-- Date de Début -->
                            <div class="col-lg-3 col-md-3 col-6">
                                <label for="date_from" class="form-label small fw-bold text-muted">Du</label>
                                <input type="date" name="date_from" id="date_from" class="form-control" value="{{ request('date_from') }}">
                            </div>

                            <!-- Date de Fin -->
                            <div class="col-lg-3 col-md-3 col-6">
                                <label for="date_to" class="form-label small fw-bold text-muted">Au</label>
                                <input type="date" name="date_to" id="date_to" class="form-control" value="{{ request('date_to') }}">
                            </div>

                            <!-- Boutons d'action -->
                            <div class="col-lg-2 col-md-12">
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary w-100" title="Appliquer les filtres">
                                        <i class="fas fa-filter me-1"></i> Filtrer
                                    </button>
                                    @if(request()->anyFilled(['search', 'date_from', 'date_to']))
                                    <a href="{{ route('logs.signatures') }}" class="btn btn-outline-secondary" title="Réinitialiser">
                                        <i class="fas fa-undo"></i>
                                    </a>
                                    @endif
                                </div>
                            </div>

                        </div>
                    </form>
                </div>
            </div>

            <!-- Tableau de logs -->
            <div class="table-responsive">
                <table class="table table-hover align-middle border">

                    <thead class="table-light">
                        <tr class="small text-uppercase text-muted">
                            <th style="width: 18%;">Date & Heure</th>
                            <th style="width: 25%;">Agent</th>
                            <th style="width: 20%;">Direction / Service</th>
                            <th style="width: 22%;">Document (Réf)</th>
                            <th style="width: 15%;">Action</th>
                            <th style="width: 10%;">Adresse IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                        <tr>
                            <!-- Date & Heure -->
                            <td class="small fw-semibold text-secondary">
                                <i class="far fa-clock text-primary me-1"></i>
                                {{ $log->created_at->format('d/m/Y à H:i:s') }}
                            </td>

                            <!-- Agent (Auteur de l'action) -->
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold me-2"
                                        style="width: 36px; height: 36px; min-width: 36px;">
                                        {{ strtoupper(substr($log->causer->name ?? 'A', 0, 2)) }}
                                    </div>
                                    <div class="text-truncate" style="max-width: 180px;">
                                        <div class="fw-bold small text-dark mb-0">
                                            {{ $log->causer->name ?? 'Utilisateur inconnu' }}
                                        </div>
                                        <div class="text-muted small text-truncate" style="font-size: 0.75rem;">
                                            {{ $log->causer->email ?? 'N/A' }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Direction / Service -->
                            <td>
                                <span class="badge bg-light text-dark border fw-normal px-2 py-1">
                                    <i class="fas fa-building text-secondary me-1"></i>
                                    {{ $log->causer->department->name ?? 'Non assigné' }}
                                </span>
                            </td>

                            <!-- Document (Objet ciblé) -->
                            <td>
                                <div class="text-truncate" style="max-width: 220px;">
                                    <span class="text-primary fw-semibold small">
                                        {{ $log->subject->document->reference ?? $log->getExtraProperty('reference') ?? 'Sans référence' }}
                                    </span>
                                    <br>
                                    <small class="text-muted text-truncate d-block" title="{{ $log->subject->title ?? '' }}">
                                        {{ $log->subject->title ?? $log->description ?? 'Document introuvable' }}
                                    </small>
                                </div>
                            </td>

                            <!-- Type d'action -->
                            <td>
                                <span class="badge bg-success bg-opacity-10 text-success border border-success px-2 py-1">
                                    <i class="fas fa-signature me-1"></i>
                                    {{ ucfirst($log->event ?? 'Signé') }}
                                </span>
                            </td>

                            <!-- IP Security -->
                            <td>
                                <code class="small text-muted">{{ $log->subject->ip_address ?? $log->getExtraProperty('ip') ?? '0.0.0.0' }}</code>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="fas fa-folder-open fa-3x text-secondary mb-3 d-block opacity-50"></i>
                                <h6>Aucune signature enregistrée</h6>
                                <p class="small mb-0">Aucun historique de signature ne correspond à vos critères de recherche.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($logs->hasPages())
            <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                <div class="small text-muted">
                    Affichage de {{ $logs->firstItem() }} à {{ $logs->lastItem() }} sur {{ $logs->total() }} résultats
                </div>
                <div>
                    {{ $logs->links() }}
                </div>
            </div>
            @endif

        </div>
    </div>
</div>
@endsection
