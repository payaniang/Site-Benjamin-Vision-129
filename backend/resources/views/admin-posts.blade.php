@extends('layout')

@section('title', 'Gestion des publications')

@section('content')
    <section class="admin-page-heading">
        <div><span class="eyebrow">Actualités du site</span><h1>Publications</h1><p>Consultez les actualités et médias publiés sur l’accueil.</p></div>
        <a class="button" href="{{ route('admin.post.create') }}">+ Publier une publication</a>
    </section>

    <section class="section admin-page-content publication-admin-list">
        @forelse($posts as $post)
            <article class="admin-post-card">
                <header class="admin-post-card-heading">
                    <div>
                        <span class="tag">{{ strtoupper($post->type) }} · {{ $post->published_at?->format('d.m.Y') }}</span>
                        <h2>{{ $post->title }}</h2>
                        <small class="admin-content-author">Publié par : {{ $post->creator?->name ?? 'Non renseigné' }}</small>
                    </div>
                </header>
                @if($post->media_path)
                    <div class="admin-post-media">
                        @if(in_array(strtolower(pathinfo($post->media_path, PATHINFO_EXTENSION)), ['mp4', 'mov', 'webm']))
                            <video controls playsinline preload="none">
                                <source src="{{ app(\App\Support\VercelBlobStorage::class)->publicUrl($post->media_path) }}">
                                Votre navigateur ne prend pas en charge la lecture de cette vidéo.
                            </video>
                        @else
                            @php($imageUrl = app(\App\Support\VercelBlobStorage::class)->publicUrl($post->media_path))
                            <img data-lazy-src="{{ $imageUrl }}" alt="{{ $post->title }}" loading="lazy" decoding="async">
                            <noscript><img src="{{ $imageUrl }}" alt="{{ $post->title }}"></noscript>
                        @endif
                    </div>
                @endif
                @if($post->media->isNotEmpty())
                    <div class="admin-post-media">
                        @foreach($post->media as $image)
                            @php($imageUrl = app(\App\Support\VercelBlobStorage::class)->publicUrl($image->file_path))
                            <img data-lazy-src="{{ $imageUrl }}" alt="{{ $post->title }}" loading="lazy" decoding="async">
                            <noscript><img src="{{ $imageUrl }}" alt="{{ $post->title }}"></noscript>
                        @endforeach
                    </div>
                @endif
                @if($post->body)
                    <p class="admin-post-card-body">{{ $post->body }}</p>
                @endif
                <div class="admin-post-actions">
                    <a class="button button-secondary small-button" href="{{ route('admin.post.edit', $post) }}">Modifier</a>
                    <form method="post" action="{{ route('admin.post.delete', $post) }}" onsubmit="return confirm('Supprimer cette publication ?')">
                        @csrf
                        @method('delete')
                        <button class="danger" type="submit">Supprimer</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="empty">Aucune publication pour le moment. Vous pouvez en créer une avec le bouton « Publier une publication ».</div>
        @endforelse
    </section>
@endsection
