@extends('layout')

@section('title', 'Publier une actualité')

@section('content')
    <section class="admin-page-heading">
        <div><span class="eyebrow">Actualités du site</span><h1>Nouvelle publication</h1><p>Ajoutez un texte, une photo ou une vidéo. La publication apparaîtra ensuite sur l’accueil.</p></div>
    </section>

    <section class="section admin-page-content">
        <div class="admin-card post-edit-card">
            <form method="post" action="{{ route('admin.publish') }}" enctype="multipart/form-data">
                @csrf
                <label>Titre
                    <input name="title" required maxlength="180" value="{{ old('title') }}">
                </label>
                <label>Texte
                    <textarea name="body" rows="5">{{ old('body') }}</textarea>
                </label>
                <div class="form-row">
                    <label>Type
                        <select name="type">
                            @foreach(['article' => 'Article', 'image' => 'Image', 'video' => 'Vidéo', 'interview' => 'Interview'] as $type => $label)
                                <option value="{{ $type }}" @selected(old('type', 'article') === $type)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Photo ou vidéo
                        <input type="file" name="media" accept="image/*,video/mp4,video/webm,video/quicktime">
                    </label>
                </div>
                <div class="event-editor-actions">
                    <a class="button button-secondary" href="{{ route('admin.posts.index') }}">Annuler</a>
                    <button class="button" type="submit">Publier <span>↗</span></button>
                </div>
            </form>
        </div>
    </section>
@endsection
