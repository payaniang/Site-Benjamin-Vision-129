@php($showAdminActions = $showAdminActions ?? false)
@php($showFollowupLink = $showFollowupLink ?? false)

<article class="event-list-card">
    <a class="home-event-card" href="{{ route('events.show', $event) }}" aria-label="Voir les détails de {{ $event->title }}">
        <div class="home-event-cover">
            @include('partials.event-media', ['event' => $event, 'thumbnailOnly' => true])
            <span class="home-event-badge event-status">{{ $event->status() === 'past' ? 'ÉVÉNEMENT PASSÉ' : $event->statusLabel() }}</span>
        </div>
        <div class="home-event-content">
            <span class="home-event-date">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="16" rx="2"/>
                    <path d="M16 3v4M8 3v4M3 11h18"/>
                </svg>
                @if($event->ends_at && $event->ends_at->toDateString() !== $event->starts_at->toDateString())
                    Du {{ $event->starts_at->format('d/m/Y') }} au {{ $event->ends_at->format('d/m/Y') }}
                @else
                    {{ $event->starts_at->format('d/m/Y') }}
                @endif
            </span>
            <h3>{{ $event->title }}</h3>
            <span class="home-event-divider" aria-hidden="true"></span>
            @if($event->location)
                <p class="home-event-location">⌖ {{ $event->location }}</p>
            @endif
            @if($event->description)
                <p>{{ $event->description }}</p>
            @endif
            @if($event->status() === 'upcoming')
                <div class="home-event-countdown countdown" data-date="{{ $event->starts_at->toIso8601String() }}"></div>
            @endif
            <span class="home-event-more">Voir les détails <span aria-hidden="true">↗</span></span>
        </div>
    </a>
    @if(($showMediaDownload ?? false) && ($event->media_path || $event->poster_path))
        <a class="button button-secondary small-button event-card-download"
            href="{{ route('events.media.download', $event) }}">Télécharger le média</a>
    @endif
    @if($showFollowupLink)
        @php($eventMediaCount = $event->phases->sum(fn ($phase) => $phase->media->count()))
        @if($eventMediaCount > 0)
            <a class="button button-secondary event-followup-link" href="{{ route('events.followup', $event) }}">
                Voir tout le suivi · {{ $eventMediaCount }} média{{ $eventMediaCount > 1 ? 's' : '' }} ↗
            </a>
        @endif
    @endif
    @if($showAdminActions && auth()->check() && auth()->user()->is_admin)
        <div class="event-admin-actions">
            <a class="button button-secondary small-button" href="{{ route('admin.event.edit', $event) }}">Modifier</a>
            <form method="post" action="{{ route('admin.event.delete', $event) }}"
                onsubmit="return confirm('Supprimer cet événement ?')">
                @csrf
                @method('delete')
                <button class="danger" type="submit">Supprimer</button>
            </form>
        </div>
    @endif
</article>
