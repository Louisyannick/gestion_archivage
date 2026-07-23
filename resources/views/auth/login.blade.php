<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>{{ $appConfig->app_name ?? 'Gestion d\'Archivage' }} | Page de connexion</title>
    <link rel="icon" type="image/x-icon" href="{{Storage::url($appConfig->app_logo)}}">
    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{asset('admin/plugins/fontawesome-free/css/all.min.css')}}">
    <!-- icheck bootstrap -->
    <link rel="stylesheet" href="{{asset('admin/plugins/icheck-bootstrap/icheck-bootstrap.min.css')}}">
    <!-- Theme style -->
    <link rel="stylesheet" href="{{asset('admin/dist/css/adminlte.min.css')}}">

</head>

<body class="hold-transition login-page">
    <div class="login-box">
        <div class="login-logo d-flex flex-column align-items-center mb-3">
            <a href="{{ route('dashboard') }}" class="d-block mb-2">
                @if($appConfig && $appConfig->app_logo)
                    <!-- Logo personnalisé rond -->
                    <img src="{{ asset('storage/' . $appConfig->app_logo) }}"
                            alt="Logo {{ $appConfig->app_name }}"
                            class="img-circle elevation-2 shadow-sm"
                            style="width: 70px; height: 70px; object-fit: cover;">
                @else
                    <!-- Logo par défaut si aucun n'est configuré -->
                    <img src="{{ asset('admin/dist/img/AdminLTELogo.png') }}"
                            alt="Logo-icon"
                            class="img-circle elevation-2"
                            style="width: 70px; height: 70px;">
                @endif
            </a>
            <a href=""><b>{{ $appConfig->app_name ?? 'LOGIN' }}</b></a>
            </div>
        <!-- /.login-logo -->
        <div class="card">
            <div class="card-body login-card-body">
                <p class="login-box-msg">Connectez-vous pour démarrer votre session</p>
                @if(request()->query('reason') === 'timeout')
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <h5><i class="icon fas fa-clock"></i> Session expirée !</h5>
                        Votre session a expiré après {{ config('session.lifetime') }} minutes d'inactivité par mesure de sécurité.
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif
                <form action="{{route('login')}}" method="POST">
                    @csrf

                    @if ($errors->any())
                    <div class="alert alert-danger mb-3">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    <div class="input-group mb-3">
                        <input type="email" name="email" value="{{ old('email') }}"
                            class="form-control @error('email') is-invalid @enderror"
                            placeholder="Email" required autofocus autocomplete="username">
                        <div class="input-group-append">
                            <div class="input-group-text">
                                <span class="fas fa-envelope"></span>
                            </div>
                        </div>
                        @error('email')
                        <span class="invalid-feedback" role="alert">
                            <strong>{{ $message }}</strong>
                        </span>
                        @enderror
                    </div>

                    <div class="input-group mb-3">
                        <input type="password" name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="Password" required autocomplete="current-password">
                        <div class="input-group-append">
                            <div class="input-group-text">
                                <span class="fas fa-lock"></span>
                            </div>
                        </div>
                        @error('password')
                        <span class="invalid-feedback" role="alert">
                            <strong>{{ $message }}</strong>
                        </span>
                        @enderror
                    </div>

                    <div class="row">
                        <div class="col-8">
                            <div class="icheck-primary">
                                <input type="checkbox" id="remember" name="remember">
                                <label for="remember">
                                    {{ __('Remember me') }}
                                </label>
                            </div>
                        </div>
                        <div class="col-4">
                            <button type="submit" class="btn btn-primary btn-block">connexion</button>
                        </div>
                    </div>
                </form>
                <p class="mb-1">
                    <a href="{{route('password.request')}}">Mot de passe oublier</a>
                </p>
            </div>
            <!-- /.login-card-body -->
        </div>
        <p class="mb-0 text-center mt-3 small">
            <span class="text-muted">Besoin d'aide ? Contactez le support :</span><br>
            <a href="mailto:{{ $appConfig->contact_email }}" class="text-primary font-weight-bold">
                <i class="fas fa-envelope mr-1"></i> {{ $appConfig->contact_email }}
            </a>
        </p>
    </div>
    <!-- /.login-box -->

    <!-- jQuery -->
    <script src="{{asset('admin/plugins/jquery/jquery.min.js')}}"></script>
    <!-- Bootstrap 4 -->
    <script src="{{asset('admin/plugins/bootstrap/js/bootstrap.bundle.min.js')}}"></script>
    <!-- AdminLTE App -->
    <script src="{{asset('admin/dist/js/adminlte.min.js')}}"></script>
    <script>
        $(document).ready(function() {
            setTimeout(function() {
                $(".alert").fadeOut('slow');
            }, 10000); // 10 secondes
        });
    </script>


</body>

</html>
