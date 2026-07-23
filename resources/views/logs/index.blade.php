@extends('layouts.menu')

@section('title', '| Journal d\'activités')

@section('content')
<div class="container-fluid px-2 px-sm-3">
    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title"><i class="fas fa-history mr-1"></i> Journal d'activités</h3>
            <div class="card-tools">
                <a href="{{ route('logs.signatures') }}" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-signature mr-1"></i> Voir les signatures
                </a>
            </div>
        </div>

        <!-- Section Filtres -->
        <div class="card shadow-none border-bottom rounded-0 mb-0 bg-light">
            <div class="card-body p-3">
                <form action="{{ route('logs.index') }}" method="GET">
                    <div class="row align-items-end">

                        <!-- Recherche textuelle -->
                        <div class="col-xl-4 col-md-6 col-12 mb-2 mb-xl-0">
                            <label for="search" class="small text-muted font-weight-bold">Recherche</label>
                            <div class="input-group">
                                <input type="text" name="search" id="search" class="form-control"
                                    placeholder="Description, utilisateur, événement..." value="{{ request('search') }}">
                            </div>
                        </div>

                        <!-- Date de Début -->
                        <div class="col-xl-3 col-md-3 col-6 mb-2 mb-xl-0">
                            <label for="date_from" class="small text-muted font-weight-bold">Du (Date de début)</label>
                            <input type="date" name="date_from" id="date_from" class="form-control" value="{{ request('date_from') }}">
                        </div>

                        <!-- Date de Fin -->
                        <div class="col-xl-3 col-md-3 col-6 mb-2 mb-xl-0">
                            <label for="date_to" class="small text-muted font-weight-bold">Au (Date de fin)</label>
                            <input type="date" name="date_to" id="date_to" class="form-control" value="{{ request('date_to') }}">
                        </div>

                        <!-- Boutons d'action -->
                        <div class="col-xl-2 col-12 mt-2 mt-xl-0">
                            <div class="d-flex gap-1 w-100">
                                <button type="submit" class="btn btn-primary flex-fill" title="Filtrer">
                                    <i class="fas fa-filter mr-1"></i> Filtrer
                                </button>

                                @if(request('search') || request('date_from') || request('date_to'))
                                <a href="{{ route('logs.index') }}" class="btn btn-default border" title="Réinitialiser les filtres">
                                    <i class="fas fa-times text-danger"></i>
                                </a>
                                @endif
                            </div>
                        </div>

                    </div>
                </form>
            </div>
        </div>

        <!-- Tableau Responsive -->
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-valign-middle text-nowrap">
                <thead>
                    <tr>
                        <th>Utilisateur</th>
                        <th>Action</th>
                        <th>Module / Canal</th>
                        <th>Description</th>
                        <th>Élément ciblé</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    <tr>
                        <td class="text-wrap" style="min-width: 150px;">
                            <strong>{{ $log->causer->name ?? 'Système' }}</strong>
                        </td>
                        <td>
                            @php
                            $actionName = $log->event ?? $log->description;
                            $logBadgeColor = match(strtolower($actionName)) {
                                'created' => 'success',
                                'updated' => 'info',
                                'deleted' => 'danger',
                                'failed'  => 'danger',
                                'login'   => 'primary',
                                'logout'  => 'warning',
                                default   => 'secondary'
                            };

                            $logBadgeIcon = match(strtolower($actionName)) {
                                'login'   => 'fas fa-sign-in-alt',
                                'logout'  => 'fas fa-sign-out-alt',
                                'failed'  => 'fas fa-exclamation-triangle',
                                default   => ''
                            };
                            @endphp
                            <span class="badge badge-{{ $logBadgeColor }} px-2 py-1">
                                @if($logBadgeIcon) <i class="{{ $logBadgeIcon }} mr-1"></i> @endif
                                {{ strtoupper($actionName) }}
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-light border">
                                {{ ucfirst($log->log_name ?? 'général') }}
                            </span>
                        </td>
                        <td class="text-wrap" style="max-width: 300px; min-width: 200px;">
                            {{ $log->description }}
                        </td>
                        <td class="text-wrap" style="min-width: 180px;">
                            @if($log->subject)
                                <span class="text-primary">
                                    <i class="fas fa-file-alt mr-1"></i>
                                    {{ $log->subject->title ?? $log->subject->name ?? $log->subject->reference ?? 'Objet #'.$log->subject_id }}
                                </span>
                            @else
                                <span class="text-muted font-italic">N/A (Système)</span>
                            @endif
                        </td>
                        <td>{{ $log->created_at->format('d/m/Y H:i') }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-2x mb-2 d-block text-gray-light"></i>
                            Aucun log d'activité trouvé.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
        <div class="card-footer bg-white">
            <div class="d-flex justify-content-center justify-content-sm-end">
                {{ $logs->links() }}
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
