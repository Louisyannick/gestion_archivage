@extends('layouts.menu')

@section('content')
<div class="container-fluid py-4">
    
    <!-- En-tête de la page -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 text-gray-800">Paramètres système</h1>
            <p class="text-muted small mb-0">Gérez l'identité visuelle et les informations globales de votre application.</p>
        </div>
        <div>
            <span class="badge badge-secondary p-2">
                <i class="fas fa-code-branch mr-1"></i> Système : {{ $config->version_app ?? 'v1.0.0' }}
            </span>
        </div>
    </div>

    <!-- Notifications de succès -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="dismiss" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <div class="row">
        <!-- Colonne de gauche : Formulaire -->
        <div class="col-xl-8 col-lg-7">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3 border-bottom-0">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-sliders-h mr-2"></i> Informations générales
                    </h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('config.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <!-- Nom de l'application -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label font-weight-bold small text-muted">Nom de l'application <span class="text-danger">*</span></label>
                                <input type="text" name="app_name" class="form-control @error('app_name') is-invalid @enderror" 
                                       value="{{ old('app_name', $config->app_name) }}" required>
                                @error('app_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- URL Globale -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label font-weight-bold small text-muted">URL de l'application</label>
                                <input type="url" name="app_url" class="form-control @error('app_url') is-invalid @enderror" 
                                       value="{{ old('app_url', $config->app_url) }}" placeholder="https://votre-site.com">
                                @error('app_url')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Email de contact -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label font-weight-bold small text-muted">Email de support / contact</label>
                                <input type="email" name="contact_email" class="form-control @error('contact_email') is-invalid @enderror" 
                                       value="{{ old('contact_email', $config->contact_email) }}" placeholder="support@archivage.com">
                                @error('contact_email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Version -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label font-weight-bold small text-muted">Version cible de l'application</label>
                                <input type="text" name="version_app" class="form-control @error('version_app') is-invalid @enderror" 
                                       value="{{ old('version_app', $config->version_app) }}" placeholder="ex: v2.4.1">
                                @error('version_app')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Fichier Logo -->
                            <div class="col-12 mb-3">
                                <label class="form-label font-weight-bold small text-muted">Changer le logo de l'application</label>
                                <div class="custom-file">
                                    <input type="file" name="app_logo" class="custom-file-input @error('app_logo') is-invalid @enderror" id="logoUpload">
                                    <label class="custom-file-label" for="logoUpload">Choisir un fichier image (PNG, JPG, SVG max 2Mo)...</label>
                                </div>
                                @error('app_logo')
                                    <span class="text-danger small mt-1 d-block">{{ $message }}</span>
                                @enderror
                            </div>

                            <!-- Pied de page -->
                            <div class="col-12 mb-4">
                                <label class="form-label font-weight-bold small text-muted">Texte du pied de page (Footer)</label>
                                <textarea name="footer_text" rows="2" class="form-control @error('footer_text') is-invalid @enderror" 
                                          placeholder="© {{ date('Y') }} {{ $config->app_name }} - Tous droits réservés.">{{ old('footer_text', $config->footer_text) }}</textarea>
                                @error('footer_text')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary px-4 shadow-sm">
                                <i class="fas fa-save mr-2"></i> Sauvegarder la configuration
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Colonne de droite : Aperçu en direct du logo / widget informatif -->
        <div class="col-xl-4 col-lg-5">
            <div class="card shadow-sm border-0 mb-4 text-center">
                <div class="card-header bg-white py-3 border-bottom-0 text-left">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-eye mr-2"></i> Identité visuelle
                    </h6>
                </div>
                <div class="card-body py-5">
                    <div class="mb-4 bg-light rounded p-4 d-inline-flex align-items-center justify-content-center" style="min-width: 150px; min-height: 150px;">
                        @if($config->app_logo)
                            <img src="{{ asset('storage/' . $config->app_logo) }}" alt="Logo Applicatif" class="img-fluid" style="max-height: 100px; object-fit: contain;">
                        @else
                            <div class="text-muted">
                                <i class="fas fa-image fa-3x mb-2 d-block text-gray-300"></i>
                                <span class="small font-italic">Aucun logo configuré</span>
                            </div>
                        @endif
                    </div>
                    <h5 class="font-weight-bold text-dark mb-1">{{ $config->app_name }}</h5>
                    <p class="text-muted small mb-0">{{ $config->app_url ?? 'URL non définie' }}</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Script Bootstrap simple pour afficher le nom du fichier sélectionné dans le champ input file -->
<script>
    document.getElementById('logoUpload').addEventListener('change', function(e){
        var fileName = e.target.files[0].name;
        var nextSibling = e.target.nextElementSibling;
        nextSibling.innerText = fileName;
    });
</script>
@endsection