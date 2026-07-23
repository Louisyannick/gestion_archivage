@extends('layouts.menu')

@section('content')
@if ($errors->any())
<div class="alert alert-danger">
    <ul>
        @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card card-outline card-primary">
                <form action="{{ route('documents.store_internal') }}" method="POST">
                    @csrf

                    <div class="card-header">
                        <h3 class="card-title text-bold">Rédaction d'un nouveau document</h3>
                        <div class="card-tools">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save"></i> Enregistrer le Brouillon
                            </button>
                            <a href="{{ route('documents.index') }}" class="btn btn-secondary">Annuler</a>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="row">
                            <!-- Infos de base -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Titre du document <span class="text-danger">*</span></label>
                                    <input type="text" name="title" class="form-control" placeholder="Titre explicite..." required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Catégorie</label>
                                    <select name="category" class="form-control">
                                        <option value="Note de service">Note de service</option>
                                        <option value="Rapport">Rapport</option>
                                        <option value="Projets">Projets</option>
                                        <option value="Courrier">Courrier</option>
                                        <option value="Décision">Décision</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group md-3"> <label>Département <span class="text-danger">*</span></label>

                                @hasanyrole('Administrateur système|Directeur général')
                                <select name="department_id" class="form-control" required>
                                    <option value="">-- Sélectionner un département --</option>
                                    @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                    @endforeach
                                </select>
                                @else
                                <select class="form-control" disabled required>
                                    @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ $user->department_id == $dept->id ? 'selected' : '' }}>
                                        {{ $dept->name }}
                                    </option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="department_id" value="{{ $user->department_id }}">
                                @endhasanyrole
                            </div>

                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Service</label>

                                    @hasanyrole('Administrateur système|Directeur général')
                                    <select name="service_id" class="form-control">
                                        <option value="">-- Sélectionner un service (Optionnel) --</option>
                                        @foreach($services as $srv)
                                        <option value="{{ $srv->id }}">{{ $srv->name }}</option>
                                        @endforeach
                                    </select>
                                    @else
                                    <select class="form-control" disabled>
                                        <option value="">{{ $user->service_id ? '' : '-- Aucun Service --' }}</option>
                                        @foreach($services as $srv)
                                        <option value="{{ $srv->id }}" {{ $user->service_id == $srv->id ? 'selected' : '' }}>
                                            {{ $srv->name }}
                                        </option>
                                        @endforeach
                                    </select>
                                    @if($user->service_id)
                                    <input type="hidden" name="service_id" value="{{ $user->service_id }}">
                                    @endif
                                    @endhasanyrole
                                </div>
                            </div>
                            <!-- L'ÉDITEUR CKEDITOR -->
                            <div class="col-12 mt-3">
                                <label>Contenu du document</label>
                                <div class="editor-container">
                                    <textarea id="editor" name="content"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
    /* Simulation d'une feuille A4 pour l'éditeur */
    .ck-editor__editable {
        min-height: 500px !important;
        background-color: white !important;
        box-shadow: inset 0 0 10px rgba(0, 0, 0, 0.05);
    }
</style>
@stop

@section('footer')
<script src="https://cdn.ckeditor.com/ckeditor5/34.0.0/classic/ckeditor.js"></script>
<script>
    ClassicEditor
        .create(document.querySelector('#editor'), {
            toolbar: [
                'heading', '|',
                'bold', 'italic', 'underline', 'strikethrough', '|',
                'bulletedList', 'numberedList', '|',
                'outdent', 'indent', '|',
                'undo', 'redo', '|',
                'insertTable', 'blockQuote'
            ],
            placeholder: 'Commencez à rédiger votre document ici...'
        })
        .catch(error => {
            console.error(error);
        });
</script>
@stop
