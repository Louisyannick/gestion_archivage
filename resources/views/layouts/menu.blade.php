@php
    $user = auth()->user();

    // 1. Initialisation
    $totalPending = 0;
    $totalRejected = 0;

    // 2. Logique pour les Attentes (Uniquement pour ceux qui VALIDENT)
    if ($user->hasAnyRole(['Administrateur système', 'Directeur général', 'Directeur de direction', 'Chef de service'])) {
        $queryPending = \App\Models\Document::where('status', 'pending');

        if (!$user->hasAnyRole(['Administrateur système', 'Directeur général'])) {
            if ($user->hasRole('Directeur de direction')) {
                $queryPending->where('department_id', $user->department_id);
            } else {
                $queryPending->where('service_id', $user->service_id);
            }
        }
        $totalPending = $queryPending->count();
    }

    // 3. Logique pour les Rejets (Sophie voit uniquement les siens pour les corriger)
    $queryRejected = \App\Models\Document::where('status', 'rejected');

    if (!$user->hasAnyRole(['Administrateur système', 'Directeur général'])) {
        // Pour Sophie et les autres, on ne montre que les documents qu'ils ont eux-mêmes créés
        // ou ceux de leur service si tu préfères. Ici, on cible ses propres erreurs :
        $queryRejected->where('user_id', $user->id);
    }

    $totalRejected = $queryRejected->count();
@endphp


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $appConfig->app_name ?? 'Gestion d\'Archivage' }} @yield('title')</title>
    <!-- Logo -->
    <link rel="icon" type="image/x-icon" href="{{Storage::url($appConfig->app_logo)}}">
    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{asset('admin/plugins/fontawesome-free/css/all.min.css')}}">
    <!-- Ionicons -->
    <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
    <!-- Tempusdominus Bootstrap 4 -->
    <link rel="stylesheet" href="{{asset('admin/plugins/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css')}}">
    <!-- iCheck -->
    <link rel="stylesheet" href="{{asset('admin/plugins/icheck-bootstrap/icheck-bootstrap.min.css')}}">
    <!-- JQVMap -->
    <link rel="stylesheet" href="{{asset('admin/plugins/jqvmap/jqvmap.min.css')}}">
    <!-- Theme style -->
    <link rel="stylesheet" href="{{asset('admin/dist/css/adminlte.min.css')}}">
    <!-- overlayScrollbars -->
    <link rel="stylesheet" href="{{asset('admin/plugins/overlayScrollbars/css/OverlayScrollbars.min.css')}}">
    <!-- Daterange picker -->
    <link rel="stylesheet" href="{{asset('admin/plugins/daterangepicker/daterangepicker.css')}}">
    <!-- summernote -->
    <link rel="stylesheet" href="{{asset('admin/plugins/summernote/summernote-bs4.min.css')}}">
    <style>
    canvas {
        width: 100% !important;
        height: 200px !important;
        cursor: crosshair;
        touch-action: none; /* Important pour mobile */
        border: 1px solid #ccc;
        border-radius: 4px;
    }
    </style>
    @yield('header')
</head>

<body class="hold-transition sidebar-mini layout-fixed">
    <div class="wrapper">



        <!-- Navbar -->
        <nav class="main-header navbar navbar-expand navbar-white navbar-light">
            <!-- Left navbar links -->
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
                </li>
                <li class="nav-item d-none d-sm-inline-block">
                    <a href="{{route('dashboard')}}" class="nav-link">Accueil</a>
                </li>
                <li class="nav-item d-none d-sm-inline-block">
                    <a href="#" class="nav-link">Contact</a>
                </li>
            </ul>

            <!-- Right navbar links -->
            <ul class="navbar-nav ml-auto">
                <li class="nav-item">
                    <a class="nav-link" data-widget="fullscreen" href="#" role="button">
                        <i class="fas fa-expand-arrows-alt"></i>
                    </a>
                </li>
            </ul>
        </nav>
        <!-- /.navbar -->

        <!-- Main Sidebar Container -->
        <aside class="main-sidebar sidebar-dark-primary elevation-4">
            <!-- Brand Logo -->
            <a href="{{ route('dashboard') }}" class="brand-link">
                @if($appConfig && $appConfig->app_logo)
                    <!-- Logo personnalisé RONDS grâce à img-circle et au style CSS -->
                    <img src="{{ asset('storage/' . $appConfig->app_logo) }}"
                        alt="Logo {{ $appConfig->app_name }}"
                        class="brand-image img-circle elevation-3"
                        style="opacity: .8; width: 33px; height: 33px; object-fit: cover;">
                @else
                    <!-- Logo par défaut (AdminLTE) -->
                    <img src="{{ asset('admin/dist/img/AdminLTELogo.png') }}"
                        alt="Logo-icon"
                        class="brand-image img-circle elevation-3"
                        style="opacity: .8">
                @endif

                <!-- Nom de l'application -->
                <span class="brand-text font-weight-light">{{ $appConfig->app_name }}</span>
            </a>
            <!-- Sidebar -->
            <div class="sidebar">
                <!-- Sidebar user panel (optional) -->
                <div class="user-panel mt-3 pb-3 mb-3 d-flex">
                    <div class="image">
                        @if(auth()->check() && auth()->user()->photo)
                            <!-- Affiche la photo uploadée de l'utilisateur depuis le dossier "storage/profiles/..." -->
                            <img src="{{ asset('storage/' . auth()->user()->photo) }}" class="brand-image img-circle elevation-3" alt="{{ auth()->user()->name }}" style="opacity: .8; width: 33px; height: 33px; object-fit: cover;">
                        @else
                            <!-- Image par défaut (fallback) si l'utilisateur n'a pas encore téléversé de photo -->
                            <img src="{{ asset('admin/dist/img/user2-160x160.jpg') }}" class="brand-image img-circle elevation-3" alt="Image par défaut" style="width: 100%; height: 100%; object-fit: cover; aspect-ratio: 1/1; border-radius: 50%; display: block;">
                        @endif
                    </div>
                    <div class="info">
                        <a href="{{route('dashboard')}}" class="d-block" style="white-space: normal; line-height: 1.2;">{{ auth()->user()->name }}</a>
                    </div>
                </div>

                <!-- SidebarSearch Form -->
                <div class="form-inline">
                    <div class="input-group" data-widget="sidebar-search">
                        <input class="form-control form-control-sidebar" type="search" placeholder="Search" aria-label="Search">
                        <div class="input-group-append">
                            <button class="btn btn-sidebar">
                                <i class="fas fa-search fa-fw"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Sidebar Menu -->
                <nav class="mt-2">
                    <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                        <!-- Add icons to the links using the .nav-icon class
                        with font-awesome or any other icon font library -->
                        <li class="nav-item">
                            <a href="{{route('profile.index')}}" class="nav-link">
                                <i class="nav-icon fas fa-user"></i>
                                <p>
                                    Profil
                                    <span class="right badge badge-danger"></span>
                                </p>
                            </a>
                        </li>
                        @can('voir utilisateurs')
                        <li class="nav-item">
                            <a href="{{route('users.index')}}" class="nav-link">
                                <i class="nav-icon fas fa-user-plus"></i>
                                <p>
                                    Utilisateurs
                                    <span class="right badge badge-danger"></span>
                                </p>
                            </a>
                        </li>
                        @endcan
                        @can('voir structures')
                        <li class="nav-item">
                            <a href="{{route('departments.index')}}" class="nav-link">
                                <i class="nav-icon fas fa-sitemap"></i>
                                <p>
                                    Départements
                                    <span class="right badge badge-danger"></span>
                                </p>
                            </a>
                        </li>
                        @endcan
                        @can('voir structures')
                        <li class="nav-item">
                            <a href="{{route('services.index')}}" class="nav-link">
                                <i class="nav-icon fas fa-tag"></i>
                                <p>
                                    Services
                                    <span class="right badge badge-danger"></span>
                                </p>
                            </a>
                        </li>
                        @endcan

                        @can('gerer entreprise')
                        <li class="nav-item">
                            <a href="{{route('companies.index')}}" class="nav-link">
                                <i class="nav-icon fas fa-building "></i>
                                <p>
                                    Entreprises
                                    <span class="right badge badge-danger"></span>
                                </p>
                            </a>
                        </li>
                        @endcan

                        <li class="nav-item">
                            <a href="{{ route('documents.index') }}" class="nav-link {{ Request::is('documents*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-archive"></i>
                                <p>
                                    Archives
                                    {{-- On utilise &nbsp; pour forcer un espace et ml-2 pour la marge --}}
                                    @if($totalPending > 0)
                                        <span class="badge badge-warning ml-2" style="display: inline-block;">
                                            {{ $totalPending }}
                                        </span>
                                    @endif

                                    @if($totalRejected > 0)
                                        <span class="badge badge-danger animate__animated animate__pulse animate__infinite ml-2"
                                            style="display: inline-block;">
                                            {{ $totalRejected }}
                                        </span>
                                    @endif
                                </p>
                            </a>
                        </li>
                        @can('voir logs activite')
                        <li class="nav-item">
                            <a href="{{route('logs.index')}}" class="nav-link">
                                <i class=" nav-icon fas fa-history"></i>
                                <p>
                                    Logs
                                    <span class="right badge badge-danger"></span>
                                </p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{route('logs.signatures')}}" class="nav-link">
                                <i class=" nav-icon fas fa-history"></i>
                                <p>
                                    Logs Signatures
                                    <span class="right badge badge-danger"></span>
                                </p>
                            </a>
                        </li>
                        @endcan
                        <li class="nav-item">
                            <a href="{{route('config.index')}}" class="nav-link">
                                <i class="nav-icon fas fa-cog"></i>
                                <p>
                                    Configurations
                                    <span class="right badge badge-danger"></span>
                                </p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{route('documents.shared')}}" class="nav-link">
                                <i class="nav-icon fas fa-home"></i>
                                <p>
                                    Documents Partager
                                    <span class="right badge badge-danger"></span>
                                </p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <a href="{{ route('logout') }}" class="nav-link" onclick="event.preventDefault();this.closest('form').submit();">
                                    <i class="nav-icon fas fa-power-off "></i>
                                    <p>Déconexion</p>
                                </a>
                            </form>
                        </li>
                    </ul>
                </nav>
                <!-- /.sidebar-menu -->
            </div>
            <!-- /.sidebar -->
        </aside>

        <!-- Content Wrapper. Contains page content -->
        <div class="content-wrapper">
            <!-- Main content -->
            @yield('content')
            <!-- /.content -->
        </div>
        <!-- /.content-wrapper -->
        @yield('footer')
        <footer class="main-footer">
            <strong>
                Copyright &copy; {{ date('Y') }}
                @if($appConfig && $appConfig->app_url)
                    <a href="{{ $appConfig->app_url }}" target="_blank">{{ $appConfig->app_name }}</a>.
                @else
                    <span>{{ $appConfig->app_name }}</span>.
                @endif
            </strong>
            <span>{{ $appConfig->footer_text ?? 'Tous droits réservés.' }}</span>

            @if($appConfig && $appConfig->contact_email)
                <span class="ml-3 d-none d-md-inline text-muted">
                    | <i class="fas fa-envelope ml-1"></i> Support :
                    <a href="mailto:{{ $appConfig->contact_email }}">{{ $appConfig->contact_email }}</a>
                </span>
            @endif

            <div class="float-right d-none d-sm-inline-block">
                <b>Version</b> {{ $appConfig->version_app ?? '1.0.0' }}
            </div>
        </footer>

        <!-- Control Sidebar -->
        <aside class="control-sidebar control-sidebar-dark">
            <!-- Control sidebar content goes here -->
        </aside>
        <!-- /.control-sidebar -->
    </div>
    <!-- ./wrapper -->

    <!-- jQuery -->
        <!-- ==========================================
        SCRIPTS VITAUX (À conserver partout)
        ========================================== -->
    <!-- jQuery (Obligatoire pour Bootstrap 4 et AdminLTE) -->
    <script src="{{ asset('admin/plugins/jquery/jquery.min.js') }}"></script>

    <!-- Bootstrap 4 Bundle (Inclut Popper.js indispensable pour les playloads/dropdowns) -->
    <script src="{{ asset('admin/plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>

    <!-- Moteur principal AdminLTE (Gère l'ouverture/fermeture du menu, etc.) -->
    <script src="{{ asset('admin/dist/js/adminlte.js') }}"></script>


    <!-- ==========================================
        SCRIPTS OPTIONNELS (À charger uniquement si nécessaire)
        ========================================== -->
    {{--
        Décommente ces lignes UNIQUEMENT sur les pages qui en ont besoin
        (par exemple via une section @yield('scripts'))

    <!-- Pour les champs de date / Datepicker -->
    <script src="{{ asset('admin/plugins/moment/moment.min.js') }}"></script>
    <script src="{{ asset('admin/plugins/daterangepicker/daterangepicker.js') }}"></script>
    <script src="{{ asset('admin/plugins/tempusdominus-bootstrap-4/js/tempusdominus-bootstrap-4.min.js') }}"></script>

    <!-- Pour l'éditeur de texte enrichi -->
    <script src="{{ asset('admin/plugins/summernote/summernote-bs4.min.js') }}"></script>

    <!-- Barre de défilement personnalisée si activée dans le menu -->
    <script src="{{ asset('admin/plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js') }}"></script>
    --}}


    <!-- ==========================================
        SCRIPTS APPLICATIFS
        ========================================== -->
    <script>
        // Sécurité : Gestion du timeout de la session
        // config('session.lifetime') est en minutes (ex: 30)
        const lifetimeMinutes = parseInt("{{ config('session.lifetime') }}");
        const sessionLifetime = lifetimeMinutes * 60 * 1000;

        if (!isNaN(sessionLifetime) && sessionLifetime > 0) {
            setTimeout(function() {
                // Redirection vers le login avec le paramètre de raison
                window.location.href = "{{ route('login') }}?reason=timeout";
            }, sessionLifetime);
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
<script>
    let pads = {};

    $('.modal').on('shown.bs.modal', function (e) {
        // On récupère l'ID du document depuis l'ID de la modal
        let modalId = $(this).attr('id');
        let docId = modalId.split('-').pop();
        let canvas = document.getElementById('signature-pad-' + docId);

        if (canvas) {
            // 1. Initialisation du Pad
            if (!pads[docId]) {
                pads[docId] = new SignaturePad(canvas, {
                    backgroundColor: 'rgb(255, 255, 255)',
                    penColor: 'rgb(0, 0, 0)'
                });
            }

            // 2. CORRECTION DU DÉCALAGE
            // On ajuste la résolution interne du canvas à sa taille réelle affichée
            resizeCanvas(canvas, pads[docId]);
        }
    });

    // Fonction vitale pour synchroniser le curseur et le tracé
    function resizeCanvas(canvas, pad) {
        // Cette ligne permet de gérer les écrans haute résolution (Retina/4K)
        const ratio =  Math.max(window.devicePixelRatio || 1, 1);

        // On ajuste les dimensions internes du canvas
        canvas.width = canvas.offsetWidth * ratio;
        canvas.height = canvas.offsetHeight * ratio;

        // On met à l'échelle le contexte de dessin
        canvas.getContext("2d").scale(ratio, ratio);

        // On vide le pad car le redimensionnement efface le contenu
        pad.clear();
    }

    function clearSignature(docId) {
        if (pads[docId]) {
            pads[docId].clear();
        }
    }

    function saveSignature(docId, event) {
        event.preventDefault();

        if (!pads[docId] || pads[docId].isEmpty()) {
            alert("Veuillez fournir une signature.");
            return;
        }

        // Récupération du Base64
        let data = pads[docId].toDataURL();
        let inputHidden = document.getElementById('signature-data-' + docId);
        let form = document.getElementById('form-signature-' + docId);

        if (inputHidden && form) {
            inputHidden.value = data;
            form.submit();
        }
    }
</script>

    @stack('scripts')
</body>

</html>
