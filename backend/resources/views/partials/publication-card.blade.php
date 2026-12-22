<article class="publication-item">
    <div class="publication-heading">
        <span class="tag">{{ strtoupper($post->type) }} · {{ $post->published_at?->format('d.m.Y') }}</span>
        <h2>{{ $post->title }}</h2>
    </div>
    @if($post->media_path)
        <div class="publication-media">
            @if(in_array(strtolower(pathinfo($post->media_path, PATHINFO_EXTENSION)), ['mp4', 'mov', 'webm']))
                <video class="publication-video" controls playsinline preload="metadata">
                    <source src="{{ app(\App\Support\VercelBlobStorage::class)->publicUrl($post->media_path) }}">
                    Votre navigateur ne prend pas en charge la lecture de cette vidéo.
                </video>
            @else
                <img class="publication-image" src="{{ app(\App\Support\VercelBlobStorage::class)->publicUrl($post->media_path) }}" alt="{{ $post->title }}">
            @endif
        </div>
    @else
        <div class="publication-art">VISION <b>129</b><span>✦</span></div>
    @endif
    @if($post->body)
        <div class="publication-body"><p>{{ $post->body }}</p></div>
    @endif
</article>
