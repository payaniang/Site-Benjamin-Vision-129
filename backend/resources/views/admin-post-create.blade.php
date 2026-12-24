@extends('layout')

@section('title', 'Publier une actualité')

@section('content')
    <section class="admin-page-heading">
        <div><span class="eyebrow">Actualités du site</span><h1>Nouvelle publication</h1><p>Ajoutez un texte, une photo ou une vidéo. La publication apparaîtra ensuite sur l’accueil.</p></div>
    </section>

    <section class="section admin-page-content">
        <div class="admin-card post-edit-card">
            <form method="post" action="{{ route('admin.publish') }}" enctype="multipart/form-data"
                data-publication-upload data-upload-token-url="{{ route('admin.post.media-upload-token') }}"
                data-allow-form-upload-fallback="{{ app()->environment('local') ? 'true' : 'false' }}">
                @csrf
                <input type="hidden" name="uploaded_images" value="{{ old('uploaded_images', '[]') }}">
                <input type="hidden" name="uploaded_media_path" value="{{ old('uploaded_media_path') }}">
                <input type="hidden" name="uploaded_media_name" value="{{ old('uploaded_media_name') }}">
                <input type="hidden" name="uploaded_media_signature" value="{{ old('uploaded_media_signature') }}">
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
                        <input type="file" name="media" accept="image/*,video/mp4,video/webm,video/quicktime" data-publication-media>
                        <span class="optional">50 Mo maximum. La vidéo est envoyée directement vers le stockage en ligne.</span>
                    </label>
                </div>
                <label>Ajouter plusieurs médias <span class="optional">(facultatif)</span>
                    <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm" multiple data-publication-images>
                    <span class="optional">Sélectionnez plusieurs images ou vidéos (50 Mo maximum par fichier).</span>
                    <span class="optional" data-publication-upload-status aria-live="polite"></span>
                </label>
                <div class="event-editor-actions">
                    <a class="button button-secondary" href="{{ route('admin.posts.index') }}">Annuler</a>
                    <button class="button" type="submit" data-publication-submit>Publier <span>↗</span></button>
                </div>
            </form>
        </div>
    </section>
@endsection
