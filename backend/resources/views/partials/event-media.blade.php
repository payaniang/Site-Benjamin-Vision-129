@php($thumbnailOnly = $thumbnailOnly ?? false)
@php($eventMediaUrl = app(\App\Support\VercelBlobStorage::class)->publicUrl($event->media_path))
@php($eventPosterUrl = app(\App\Support\VercelBlobStorage::class)->publicUrl($event->poster_path))

@if($event->media_path && $event->media_type === 'image')
    @if($event->media_url && !$thumbnailOnly)
        <a class="event-media-image-link" href="{{ $event->media_url }}" target="_blank" rel="noopener noreferrer">
            <img class="event-media-image" data-lazy-src="{{ $eventMediaUrl }}" alt="{{ $event->title }}" loading="lazy" decoding="async">
            <noscript><img class="event-media-image" src="{{ $eventMediaUrl }}" alt="{{ $event->title }}"></noscript>
        </a>
    @else
        <img class="event-media-image" data-lazy-src="{{ $eventMediaUrl }}" alt="{{ $event->title }}" loading="lazy" decoding="async">
        <noscript><img class="event-media-image" src="{{ $eventMediaUrl }}" alt="{{ $event->title }}"></noscript>
    @endif
@elseif($event->media_path && $event->media_type === 'video')
    @if($thumbnailOnly)
        <video class="event-media-video" muted aria-hidden="true" playsinline preload="none">
            <source src="{{ app(\App\Support\VercelBlobStorage::class)->publicUrl($event->media_path) }}">
        </video>
    @else
        <video class="event-media-video" controls playsinline preload="none">
            <source src="{{ app(\App\Support\VercelBlobStorage::class)->publicUrl($event->media_path) }}">
            Votre navigateur ne prend pas en charge la lecture de cette vidéo.
        </video>
    @endif
@elseif($event->media_path)
    @if($thumbnailOnly)
        <div class="event-file-preview">
            <span class="file-preview-icon" aria-hidden="true">DOC</span>
            <strong>{{ $event->media_name ?: 'Document de l’événement' }}</strong>
            <small>Document de l’événement</small>
        </div>
    @else
        <a class="event-file-preview" href="{{ app(\App\Support\VercelBlobStorage::class)->publicUrl($event->media_path) }}" target="_blank" rel="noopener noreferrer" download>
            <span class="file-preview-icon" aria-hidden="true">DOC</span>
            <strong>{{ $event->media_name ?: 'Document de l’événement' }}</strong>
            <small>Ouvrir ou télécharger le fichier ↗</small>
        </a>
    @endif
@elseif($event->poster_path)
    @if($event->media_url && !$thumbnailOnly)
        <a class="event-media-image-link" href="{{ $event->media_url }}" target="_blank" rel="noopener noreferrer">
            <img class="event-media-image" data-lazy-src="{{ $eventPosterUrl }}" alt="{{ $event->title }}" loading="lazy" decoding="async">
            <noscript><img class="event-media-image" src="{{ $eventPosterUrl }}" alt="{{ $event->title }}"></noscript>
        </a>
    @else
        <img class="event-media-image" data-lazy-src="{{ $eventPosterUrl }}" alt="{{ $event->title }}" loading="lazy" decoding="async">
        <noscript><img class="event-media-image" src="{{ $eventPosterUrl }}" alt="{{ $event->title }}"></noscript>
    @endif
@else
    <div class="date-tile">
        <b>{{ $event->starts_at->format('d') }}</b>
        {{ strtoupper($event->starts_at->translatedFormat('M Y')) }}
    </div>
@endif
