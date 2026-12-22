@extends('layout')

@section('title', 'Modifier une publication')

@section('content')
    <section class="admin-page-heading">
        <div><span class="eyebrow">Actualités du site</span><h1>Modifier la publication</h1><p>Mettez à jour le contenu qui apparaît sur l’accueil.</p></div>
    </section>

    <section class="section admin-page-content">
        <div class="admin-card post-edit-card">
            <form method="post" action="{{ route('admin.post.update', $post) }}" enctype="multipart/form-data">
                @csrf
                @method('put')
                <label>Titre<input name="title" required maxlength="180" value="{{ old('title', $post->title) }}"></label>
                <label>Texte<textarea name="body" rows="5">{{ old('body', $post->body) }}</textarea></label>
                <div class="form-row">
                    <label>Type
                        <select name="type">
                            @foreach(['article' => 'Article', 'image' => 'Image', 'video' => 'Vidéo', 'interview' => 'Interview'] as $type => $label)
                                <option value="{{ $type }}" @selected(old('type', $post->type) === $type)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Remplacer le média
                        <input type="file" name="media" accept="image/*,video/mp4,video/webm,video/quicktime">
                    </label>
                </div>
                @if($post->media_path)
                    <p class="muted">Un média est actuellement associé à cette publication.</p>
                    <label class="checkbox-label"><input type="checkbox" name="remove_media" value="1"> Supprimer le média actuel</label>
                @endif
                <div class="event-editor-actions">
                    <a class="button button-secondary" href="{{ route('admin.posts.index') }}">Annuler</a>
                    <button class="button" type="submit">Enregistrer les modifications <span>↗</span></button>
                </div>
            </form>
        </div>
    </section>
@endsection
