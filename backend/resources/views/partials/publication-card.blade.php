<article class="publication-item">
    <div class="publication-heading">
        <span class="tag">{{ strtoupper($post->type) }} · {{ $post->published_at?->format('d.m.Y') }}</span>
        <h2>{{ $post->title }}</h2>
    </div>
    @if(!$post->media_path && $post->media->isEmpty())
        <div class="publication-art">VISION <b>129</b><span>✦</span></div>
    @endif
    @if($post->media_path)
        <div class="publication-media">
            @php($mediaExtension = strtolower(pathinfo($post->media_path, PATHINFO_EXTENSION)))
            @if(in_array($mediaExtension, ['mp4', 'mov', 'webm']))
                <video class="publication-video" controls playsinline preload="none">
                    <source src="{{ app(\App\Support\VercelBlobStorage::class)->publicUrl($post->media_path) }}">
                    Votre navigateur ne prend pas en charge la lecture de cette vidéo.
                </video>
            @else
                @php($imageUrl = app(\App\Support\VercelBlobStorage::class)->publicUrl($post->media_path))
                <img class="publication-image" data-lazy-src="{{ $imageUrl }}" alt="{{ $post->title }}" loading="lazy" decoding="async">
                <noscript><img class="publication-image" src="{{ $imageUrl }}" alt="{{ $post->title }}"></noscript>
            @endif
        </div>
    @endif
    @if($post->media->isNotEmpty())
        <div class="publication-gallery">
            @foreach($post->media as $image)
                <div class="publication-gallery-item">
                    <div class="publication-media">
                        @php($imageUrl = app(\App\Support\VercelBlobStorage::class)->publicUrl($image->file_path))
                        <img class="publication-image" data-lazy-src="{{ $imageUrl }}" alt="{{ $post->title }}" loading="lazy" decoding="async">
                        <noscript><img class="publication-image" src="{{ $imageUrl }}" alt="{{ $post->title }}"></noscript>
                    </div>
                    @if($showDownload ?? false)
                        <div class="publication-actions">
                            <a class="button button-secondary small-button" href="{{ route('publications.media.download', [$post, $image]) }}">
                                Télécharger l’image
                            </a>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
    @if($post->body)
        <div class="publication-body"><p>{{ $post->body }}</p></div>
    @endif
    @if(($showDownload ?? false) && $post->media_path && in_array($mediaExtension ?? '', ['avif', 'gif', 'jpeg', 'jpg', 'png', 'webp']))
        <div class="publication-actions">
            <a class="button button-secondary small-button" href="{{ route('publications.download', $post) }}">
                Télécharger l’image
            </a>
        </div>
    @endif
</article>
