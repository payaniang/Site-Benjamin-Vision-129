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
        @elseif($item->media_type === 'file')
            <a class="event-file-preview" href="{{ route('events.phase-media.download', ['event' => $event, 'media' => $item]) }}">
                <span class="file-preview-icon" aria-hidden="true">DOC</span>
                <strong>{{ $item->original_name }}</strong>
                <small>Ouvrir ou télécharger le document ↗</small>
            </a>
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
