@extends('layouts.menu')

@section('title', 'Journal d\'activités')

@section('content')
<div class="container-fluid">
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">Journal d'activités</h3>
        </div>
        <div class="card-body p-0">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Utilisateur</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th>Document / Source</th>
                        <th>Date</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td>
                                <strong>{{ $log->user->name ?? 'Système' }}</strong>
                            </td>
                            <td>
                                @php
                                    $color = match(strtolower($log->action)) {
                                        'created' => 'success',
                                        'updated' => 'info',
                                        'deleted' => 'danger',
                                        'failed'  => 'danger',
                                        'login'   => 'primary', // Bleu pour la connexion
                                        'logout'  => 'warning', // Orange/Jaune pour la déconnexion
                                        default   => 'secondary'
                                    };

                                    $icon = match(strtolower($log->action)) {
                                        'login'   => 'fas fa-sign-in-alt',
                                        'logout'  => 'fas fa-sign-out-alt',
                                        'failed'  => 'fas fa-exclamation-triangle',
                                        default   => ''
                                    };
                                @endphp
                                <span class="badge badge-{{ $color }}">
                                    @if($icon) <i class="{{ $icon }} mr-1"></i> @endif
                                    {{ strtoupper($log->action) }}
                                </span>
                            </td>
                            <td>{{ $log->description }}</td>
                            <td>
                                {{-- Si c'est un log lié à un document, on affiche le titre, sinon N/A --}}
                                @if($log->loggable)
                                    <span class="text-primary"><i class="fas fa-file-alt"></i> {{ $log->loggable->title }}</span>
                                @else
                                    <span class="text-muted italic">N/A (Système)</span>
                                @endif
                            </td>
                            <td>{{ $log->created_at->format('d/m/Y H:i') }}</td>
                            <td><code>{{ $log->ip_address ?? '127.0.0.1' }}</code></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4">Aucun log d'activité trouvé.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="card-footer">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
