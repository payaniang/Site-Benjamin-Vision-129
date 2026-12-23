<article class="phase-gallery-card">
    <div class="phase-gallery-media">
        @if($item->media_type === 'image')
            @php($imageUrl = app(\App\Support\VercelBlobStorage::class)->publicUrl($item->file_path))
            <a href="{{ app(\App\Support\VercelBlobStorage::class)->publicUrl($item->file_path) }}" target="_blank" rel="noopener noreferrer">
                <img data-lazy-src="{{ $imageUrl }}" alt="{{ $item->original_name }}" loading="lazy" decoding="async">
                <noscript><img src="{{ $imageUrl }}" alt="{{ $item->original_name }}"></noscript>
            </a>
        @elseif($item->media_type === 'audio')
            <audio controls preload="none">
                <source src="{{ app(\App\Support\VercelBlobStorage::class)->publicUrl($item->file_path) }}">
                Votre navigateur ne prend pas en charge la lecture audio.
            </audio>
        @else
            <video controls playsinline preload="none">
                <source src="{{ app(\App\Support\VercelBlobStorage::class)->publicUrl($item->file_path) }}">
                Votre navigateur ne prend pas en charge la lecture vidéo.
            </video>
        @endif
    </div>
    <p>{{ $item->original_name }}</p>
    <a class="button button-secondary small-button phase-gallery-download"
        href="{{ route('events.phase-media.download', ['event' => $event, 'media' => $item]) }}">
        Télécharger
    </a>
</article>
