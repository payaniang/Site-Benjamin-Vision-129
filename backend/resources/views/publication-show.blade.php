@extends('layout')

@section('title', $post->title.' — Publications')

@section('content')
    <section class="page-hero publication-detail-hero">
        <div>
            <a class="publication-back-link" href="{{ route('publications') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5m7 7-7-7 7-7"/>
                </svg>
                Retour à toutes les publications
            </a>
            <span class="eyebrow">{{ strtoupper($post->type) }} · {{ $post->published_at?->format('d.m.Y') }}</span>
            <h1>{{ $post->title }}</h1>
            @if($post->body)
                <p>{{ $post->body }}</p>
            @endif
        </div>
    </section>

    <section class="section publication-detail-section" aria-label="Médias de la publication">
        @if($mediaItems->isNotEmpty())
            <div class="publication-detail-gallery">
                @foreach($mediaItems as $media)
                    @php($mediaExtension = strtolower(pathinfo($media['file_path'], PATHINFO_EXTENSION)))
                    @php($mediaUrl = app(\App\Support\VercelBlobStorage::class)->publicUrl($media['file_path']))
                    <article class="publication-detail-media">
                        @if(in_array($mediaExtension, ['mp4', 'mov', 'webm'], true))
                            <video class="publication-detail-video" controls playsinline preload="none">
                                <source src="{{ $mediaUrl }}">
                                Votre navigateur ne prend pas en charge la lecture de cette vidéo.
                            </video>
                        @else
                            <img class="publication-detail-image" data-lazy-src="{{ $mediaUrl }}" alt="{{ $media['original_name'] }}" loading="lazy" decoding="async">
                            <noscript><img class="publication-detail-image" src="{{ $mediaUrl }}" alt="{{ $media['original_name'] }}"></noscript>
                        @endif
                        <div class="publication-detail-media-caption">
                            <span>{{ $media['original_name'] }}</span>
                            <a class="button button-secondary small-button"
                                href="{{ $media['id']
                                    ? route('publications.media.download', [$post, $media['id']])
                                    : route('publications.download', $post) }}">
                                Télécharger
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="empty">Cette publication ne contient pas encore de média.</div>
        @endif
    </section>
@endsection
