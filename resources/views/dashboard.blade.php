@extends('layouts.menu')
@section('title')
| Dashboard
@endsection

@section('header')

@endsection

@section('content')
<!-- Content Header (Page header) -->
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Dashboard</h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{route('dashboard')}}">Accueil</a></li>
                    <li class="breadcrumb-item active">Dashboard</li>
                </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
        @if($pendingCount > 0)
        <div class="alert alert-warning alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h5><i class="icon fas fa-user-shield"></i> Action requise</h5>
            Il y a <strong>{{ $pendingCount }}</strong> document(s) en attente de votre approbation.
            <a href="{{ route('documents.index', ['status' => 'pending']) }}" class="btn btn-xs btn-outline-dark ml-2">Valider maintenant</a>
        </div>
        @endif

        {{-- Alerte 2 : Documents Rejetés (Pour ceux qui doivent corriger) --}}
        @if($rejectedCount > 0)
        <div class="alert alert-danger alert-dismissible shadow-sm">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h5><i class="icon fas fa-ban"></i> Correction requise !</h5>
            Attention, <strong>{{ $rejectedCount }}</strong> de vos documents ont été rejetés.
            <a href="{{ route('documents.index', ['status' => 'rejected']) }}" class="btn btn-xs btn-light ml-2 text-danger">Corriger les erreurs</a>
        </div>
        @endif
    </div><!-- /.container-fluid -->
</div>
<!-- /.content-header -->
<section class="content">
    <div class="container-fluid">
        <!-- Small boxes (Stat box) -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <!-- small box -->
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3>{{ $usersCount }}</h3>

                        <p>Utilisateurs</p>
                    </div>
                    <div class="icon">
                        <i class="ion ion-person-add"></i>
                    </div>
                    <a href="{{route('users.index')}}" class="small-box-footer">Voir les Utilisateurs <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <!-- ./col -->
            <div class="col-lg-3 col-6">
                <!-- small box -->
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3>
                            @if ($archivedCount > 0 )
                            {{$archivedCount ?? 0 }}
                            @else
                            0
                            @endif
                        </h3>
                        <p>Documents Archivés</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <a href="{{route('documents.index', ['status' => 'validated']) }}" class="small-box-footer">Voir les archives <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <!-- ./col -->
            <div class="col-lg-3 col-6">
                <!-- small box -->
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3>{{$pendingCount ?? 0}}</h3>

                        <p>Document(s) en attente(s)</p>
                    </div>
                    <div class="icon">
                        <i class=" fas fa-clock"></i>
                    </div>
                    <a href="{{route('documents.index', ['status' => 'pending']) }}" class="small-box-footer">En savoir plus <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <!-- ./col -->
            <div class="col-lg-3 col-6">
                <!-- small box -->
                <div class="small-box bg-danger">
                    <div class="inner">
                        <h3>
                            @if ($rejectedCount > 0 )
                            {{$rejectedCount ?? 0 }}
                            @else
                            0
                            @endif
                        </h3>

                        <p>Document(s) Rejetés</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <a href="{{route('documents.index', ['status' => 'rejected']) }}" class="small-box-footer">En savoir plus <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <!-- ./col -->
        </div>
        <!-- /.row -->
    </div><!-- /.container-fluid -->
</section>
<section class="content">
    <div class="container-fluid">
        <div class="row mb-3 align-items-center">
            <div class="col-md-6">
                <h4 class="m-0 fw-bold">Statistiques des Documents</h4>
            </div>
            <div class="col-md-6 text-md-right text-end">
                <form method="GET" action="{{ route('dashboard') }}" id="periodForm" class="d-inline-block">
                    <select name="period" class="form-control form-control-sm font-weight-bold" onchange="document.getElementById('periodForm').submit();">
                        <option value="week" {{ $period == 'week' ? 'selected' : '' }}>Cette semaine (par jour)</option>
                        <option value="month" {{ $period == 'month' ? 'selected' : '' }}>Cette année (par mois)</option>
                        <option value="year" {{ $period == 'year' ? 'selected' : '' }}>Historique global (par année)</option>
                    </select>
                </form>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="card card-info">
                    <!-- Filtre Période -->
                    <div class="card-header">
                        <h3 class="card-title">Line Chart</h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                            <button type="button" class="btn btn-tool" data-card-widget="remove">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="chart">
                            <canvas id="lineChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card card-success">
                    <div class="card-header">
                        <h3 class="card-title">Bar Chart</h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                            <button type="button" class="btn btn-tool" data-card-widget="remove">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="chart">
                            <canvas id="barChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="card card-outline card-success">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-archive mr-1"></i>
            Historique des Documents Validés
        </h3>
        <div class="card-tools">
            <span class="badge badge-success">{{ $documentsValides->count() }} validés</span>
            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                <i class="fas fa-minus"></i>
            </button>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped m-0">
                <thead>
                    <tr>
                        <th>ID / Réf</th>
                        <th>Nom du Document</th>
                        <th>Type / Catégorie</th>
                        <th>Date de Validation</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($documentsValides as $doc)
                    <tr>
                        <td>
                            {{-- Le clic sur la référence ouvre aussi la modale --}}
                            <a href="#" data-toggle="modal" data-target="#modal-show-{{ $doc->id }}">#{{ $doc->reference }}</a>
                        </td>
                        <td>
                            <strong>{{ $doc->title }}</strong>
                        </td>
                        <td>
                            <span class="badge badge-secondary">{{ $doc->category }}</span>
                        </td>
                        <td>
                            {{ $doc->validated_at ? \Carbon\Carbon::parse($doc->validated_at)->format('d/m/Y à H:i') : $doc->updated_at->format('d/m/Y à H:i') }}
                        </td>
                        <td class="text-center">
                            <div class="btn-group">
                                {{-- 🌟 NOUVEAU : Bouton déclencheur de la Modale d'aperçu --}}
                                <button type="button" class="btn btn-sm btn-default" title="voir" data-toggle="modal" data-target="#modal-show-{{ $doc->id }}">
                                    <i class="fas fa-eye text-primary"></i>
                                </button>

                                <a href="{{ route('documents.download', $doc->id) }}" class="btn btn-sm btn-default" title="Télécharger">
                                    <i class="fas fa-download text-success"></i>
                                </a>
                            </div>

                            {{-- 🌟 NOUVEAU : Structure de la Modale intégrée par document --}}
                            <div class="modal fade" id="modal-show-{{ $doc->id }}" isset-id="{{ $doc->id }}">
                                <div class="modal-dialog modal-xl text-left" style="max-width: 95%;">
                                    <div class="modal-content">
                                        <div class="modal-header bg-info">
                                            <h4 class="modal-title"><i class="fas fa-file-alt mr-2"></i> {{ $doc->reference }} : {{ $doc->title }}</h4>
                                            <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                                        </div>
                                        <div class="modal-body p-0">
                                            <div class="row no-gutters">
                                                <div class="col-md-12">
                                                    <div class="preview-container" style="height: 80vh; background: #525659;">
                                                        @if(str($doc->file_extension)->lower() == 'pdf')
                                                            <iframe src="{{ route('documents.preview', $doc->id) }}?v={{ time() }}#toolbar=1&view=FitH" width="100%" height="100%" style="border: none;"></iframe>
                                                        @elseif(in_array(str($doc->file_extension)->lower(), ['jpg', 'jpeg', 'png', 'gif']))
                                                            <div style="display: flex; align-items: center; justify-content: center; height: 100%; overflow: auto;">
                                                                <img src="{{ route('documents.preview', $doc->id) }}" style="max-width: 100%; height: auto;">
                                                            </div>
                                                        @else
                                                            <div class="text-center text-white pt-5">
                                                                <i class="fas fa-file-word fa-4x mb-3"></i>
                                                                <p>Aperçu indisponible pour .{{ $doc->file_extension }}</p>
                                                                <a href="{{ route('documents.download', $doc->id) }}" class="btn btn-light">Télécharger pour lire</a>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light d-flex justify-content-between">
                                            <div>
                                                <span class="mr-3"><strong>Catégorie:</strong> {{ $doc->category }}</span>
                                                <span><strong>Département:</strong> {{ $doc->department->name ?? 'N/A' }}</span>
                                            </div>
                                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            {{-- Fin de la modale --}}

                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">
                            <i class="fas fa-info-circle mr-1"></i> Aucun document validé pour le moment.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer clearfix">
        {{-- 🌟 AJUSTEMENT : Filtrage par 'validated' pour matcher ta base de données --}}
        <a href="{{ route('documents.index', ['status' => 'validated']) }}" class="btn btn-sm btn-secondary float-right">
            Voir tout l'historique
        </a>
    </div>
</div>
</section>
@endsection

@section('footer')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    document.addEventListener("DOMContentLoaded", function() {

        const lineLabels = @json($lineChartLabels);
        const lineData   = @json($lineChartData);
        const barLabels  = @json($barChartLabels);
        const barData    = @json($barChartData);

        // 1. Line Chart (Adaptatif selon la période)
        new Chart(document.getElementById('lineChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: lineLabels,
                datasets: [{
                    label: 'Nombre de documents',
                    backgroundColor: 'rgba(23, 162, 184, 0.15)',
                    borderColor: 'rgba(23, 162, 184, 1)',
                    borderWidth: 2,
                    pointRadius: 4,
                    data: lineData,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                maintainAspectRatio: false,
                responsive: true,
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });

        // 2. Bar Chart
        new Chart(document.getElementById('barChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: barLabels,
                datasets: [{
                    label: 'Volume par Direction',
                    backgroundColor: 'rgba(40, 167, 69, 0.8)',
                    borderColor: 'rgba(40, 167, 69, 1)',
                    borderWidth: 1,
                    data: barData
                }]
            },
            options: {
                maintainAspectRatio: false,
                responsive: true,
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    });
</script>
@endsection
