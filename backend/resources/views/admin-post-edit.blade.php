@extends('layout')

@section('title', 'Modifier une publication')

@section('content')
    <section class="admin-page-heading">
        <div><span class="eyebrow">Actualités du site</span><h1>Modifier la publication</h1><p>Mettez à jour le contenu qui apparaît sur l’accueil.</p></div>
    </section>

    <section class="section admin-page-content">
        <div class="admin-card post-edit-card">
            <form method="post" action="{{ route('admin.post.update', $post) }}" enctype="multipart/form-data"
                data-publication-upload data-upload-token-url="{{ route('admin.post.media-upload-token') }}"
                data-allow-form-upload-fallback="{{ app()->environment('local') ? 'true' : 'false' }}">
                @csrf
                @method('put')
                <input type="hidden" name="uploaded_images" value="{{ old('uploaded_images', '[]') }}">
                <input type="hidden" name="uploaded_media_path" value="{{ old('uploaded_media_path') }}">
                <input type="hidden" name="uploaded_media_name" value="{{ old('uploaded_media_name') }}">
                <input type="hidden" name="uploaded_media_signature" value="{{ old('uploaded_media_signature') }}">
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
                    <label>Remplacer le média principal
                        <input type="file" name="media" accept="image/*,video/mp4,video/webm,video/quicktime" data-publication-media>
                        <span class="optional">50 Mo maximum. La vidéo est envoyée directement vers le stockage en ligne.</span>
                    </label>
                </div>
                <label>Ajouter plusieurs médias <span class="optional">(facultatif)</span>
                    <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm" multiple data-publication-images>
                    <span class="optional">Sélectionnez plusieurs images ou vidéos (50 Mo maximum par fichier).</span>
                    <span class="optional" data-publication-upload-status aria-live="polite"></span>
                </label>
                @if($post->mediaItems()->isNotEmpty())
                    <section class="post-current-media">
                        <h2>Médias actuellement associés</h2>
                        <div class="post-current-media-grid">
                            @foreach($post->mediaItems() as $mediaItem)
                                @php($mediaExtension = strtolower(pathinfo($mediaItem['file_path'], PATHINFO_EXTENSION)))
                                @php($mediaUrl = app(\App\Support\VercelBlobStorage::class)->publicUrl($mediaItem['file_path']))
                                <div class="post-current-media-item">
                                    <div class="post-current-media-preview">
                                        @if(in_array($mediaExtension, ['mp4', 'mov', 'webm'], true))
                                            <video controls playsinline preload="none">
                                                <source src="{{ $mediaUrl }}">
                                                Votre navigateur ne prend pas en charge la lecture de cette vidéo.
                                            </video>
                                        @else
                                            <img data-lazy-src="{{ $mediaUrl }}" alt="{{ $mediaItem['original_name'] }}" loading="lazy" decoding="async">
                                            <noscript><img src="{{ $mediaUrl }}" alt="{{ $mediaItem['original_name'] }}"></noscript>
                                        @endif
                                    </div>
                                    <span>{{ $mediaItem['original_name'] }}</span>
                                    <label class="checkbox-label">
                                        @if($mediaItem['id'])
                                            <input type="checkbox" name="delete_media[]" value="{{ $mediaItem['id'] }}">
                                        @else
                                            <input type="checkbox" name="remove_media" value="1">
                                        @endif
                                        Supprimer ce média
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif
                <div class="event-editor-actions">
                    <a class="button button-secondary" href="{{ route('admin.posts.index') }}">Annuler</a>
                    <button class="button" type="submit" data-publication-submit>Enregistrer les modifications <span>↗</span></button>
                </div>
            </form>
        </div>
    </section>
@endsection
