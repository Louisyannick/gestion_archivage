@extends('layouts.menu')

@section('content')
<div class="container-fluid">
    {{-- Bloc d'affichage des erreurs --}}
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('documents.update_internal', $document->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="row">
            <div class="col-md-9">
                <div class="card card-outline card-warning">
                    <div class="card-header">
                        <h3 class="card-title">Modifier : {{ $document->title }}</h3>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label>Titre du document</label>
                            <input type="text" name="title" class="form-control" value="{{ $document->title }}" required>
                        </div>
                        <div class="form-group">
                            <textarea id="editor" name="content">{!! $document->content !!}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Paramètres</h3>
                    </div>
                    <div class="card-body">
                        <div class="form-group" style="margin-bottom: 20px !important;">
                            <label>Catégorie</label>
                            <select name="category" class="form-control">
                                <option value="Note de service" {{ $document->category == 'Note de service' ? 'selected' : '' }}>Note de service</option>
                                <option value="Rapport" {{ $document->category == 'Rapport' ? 'selected' : '' }}>Rapport</option>
                                <option value="Courrier" {{ $document->category == 'Courrier' ? 'selected' : '' }}>Courrier</option>
                                <option value="Décision" {{ $document->category == 'Décision' ? 'selected' : '' }}>Décision</option>
                            </select>
                        </div>

                        <div class="form-group" style="margin-bottom: 20px !important;">
                            <label>Motif de la modification <span class="text-danger">*</span></label>
                            <textarea name="comment" class="form-control" rows="3" placeholder="Ex: Correction des fautes, mise à jour des chiffres..." required></textarea>
                        </div>

                        <hr>
                        <p><strong>Version actuelle :</strong> <span class="badge badge-info">{{ $document->current_version }}</span></p>

                        <button type="submit" class="btn btn-warning btn-block text-bold">
                            <i class="fas fa-sync"></i> Mettre à jour
                        </button>
                        <a href="{{ route('documents.index') }}" class="btn btn-default btn-block">Annuler</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@stop

@section('footer')
<script src="https://cdn.ckeditor.com/ckeditor5/34.0.0/classic/ckeditor.js"></script>
<script>
    ClassicEditor.create(document.querySelector('#editor')).then(editor => {
        editor.editing.view.change(writer => {
            writer.setStyle('min-height', '500px', editor.editing.view.document.getRoot());
        });
    }).catch(error => {
        console.error(error);
    });
</script>
@stop
