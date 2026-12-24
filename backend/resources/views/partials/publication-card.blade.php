@php($mediaItems = $post->mediaItems())
@php($mainMedia = $mediaItems->first())
@php($mediaCount = $mediaItems->count())

<article class="publication-item">
    <a class="publication-card-link" href="{{ route('publications.show', $post) }}" aria-label="Ouvrir la publication : {{ $post->title }}">
        <div class="publication-heading">
            <span class="tag">{{ strtoupper($post->type) }} · {{ $post->published_at?->format('d.m.Y') }}</span>
            <h2>{{ $post->title }}</h2>
        </div>
        <div class="publication-media">
            @if($mainMedia)
                @php($mediaExtension = strtolower(pathinfo($mainMedia['file_path'], PATHINFO_EXTENSION)))
                @php($mediaUrl = app(\App\Support\VercelBlobStorage::class)->publicUrl($mainMedia['file_path']))
                @if(in_array($mediaExtension, ['mp4', 'mov', 'webm'], true))
                    <video class="publication-video" muted aria-hidden="true" playsinline preload="none">
                        <source src="{{ $mediaUrl }}">
                    </video>
                @else
                    <img class="publication-image" data-lazy-src="{{ $mediaUrl }}" alt="{{ $post->title }}" loading="lazy" decoding="async">
                    <noscript><img class="publication-image" src="{{ $mediaUrl }}" alt="{{ $post->title }}"></noscript>
                @endif
            @else
                <div class="publication-art">VISION <b>129</b><span>✦</span></div>
            @endif
            <span class="publication-view-all-badge">
                {{ $mediaCount > 1 ? 'Voir tout · '.$mediaCount.' médias' : 'Voir la publication' }}
            </span>
        </div>
        @if($post->body)
            <div class="publication-body"><p>{{ $post->body }}</p></div>
        @endif
    </a>
    @if(($showDownload ?? false) && $mainMedia)
        <div class="publication-actions">
            <a class="button button-secondary small-button"
                href="{{ $mainMedia['id']
                    ? route('publications.media.download', [$post, $mainMedia['id']])
                    : route('publications.download', $post) }}">
                Télécharger le média principal
            </a>
        </div>
    @endif
</article>
