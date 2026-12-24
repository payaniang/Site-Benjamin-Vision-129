@extends('layout')

@section('title', 'Gestion des événements')

@section('content')
    <section class="admin-page-heading">
        <div><span class="eyebrow">Agenda public</span><h1>Événements</h1><p>Les événements publiés sont visibles par tous les visiteurs.</p></div>
        <a class="button" href="{{ route('admin.event.create') }}">+ Ajouter un événement</a>
    </section>

    <section class="section admin-page-content">
        @forelse($events as $event)
            <article class="admin-event admin-event-page {{ $event->media_path || $event->poster_path ? 'has-event-media' : '' }}">
                <div class="admin-event-main">
                    <div class="admin-event-summary">
                        <div class="event-date"><b>{{ $event->starts_at->format('d') }}</b><span>{{ strtoupper($event->starts_at->translatedFormat('M Y')) }}</span></div>
                        <div>
                            <span class="event-status">{{ $event->statusLabel() }}</span>
                            <h2><a href="{{ route('events.show', $event) }}">{{ $event->title }}</a></h2>
                            <p>{{ $event->starts_at->format('d.m.Y') }} · {{ $event->location }}</p>
                            <small class="admin-content-author">Publié par : {{ $event->creator?->name ?? 'Non renseigné' }}</small>
                        </div>
                        <div class="event-admin-actions">
                            <a class="button button-secondary small-button" href="{{ route('events.show', $event) }}">Voir l’événement</a>
                            <a class="button button-secondary small-button" href="{{ route('admin.event.edit', $event) }}">Modifier</a>
                            <form method="post" action="{{ route('admin.event.delete', $event) }}" onsubmit="return confirm('Supprimer cet événement ?')">
                                @csrf
                                @method('delete')
                                <button class="danger" type="submit">Supprimer</button>
                            </form>
                        </div>
                    </div>
                    @if($event->description)<p class="admin-event-description">{{ $event->description }}</p>@endif
                </div>
                @if($event->media_path || $event->poster_path)
                    <div class="admin-event-media-preview">
                        @include('partials.event-media', ['event' => $event, 'thumbnailOnly' => true])
                    </div>
                @endif
                <div class="admin-event-followup-summary">
                    <div class="admin-event-followup-heading">
                        <span class="eyebrow">Suivi de l’événement</span>
                        <a href="{{ route('admin.event.edit', $event) }}">Gérer le suivi <span aria-hidden="true">→</span></a>
                    </div>
                    <div class="admin-event-phase-counts">
                        @foreach([
                            'avant' => 'Avant',
                            'pendant' => 'Pendant',
                            'apres' => 'Après',
                        ] as $key => $phaseLabel)
                            @php($phase = $event->phases->firstWhere('phase', $key))
                            @php($mediaCount = $phase?->media->count() ?? 0)
                            <span class="admin-event-phase-count" aria-label="{{ $phaseLabel }} : {{ $mediaCount }} média{{ $mediaCount > 1 ? 's' : '' }}">
                                <b>{{ $phaseLabel }}</b>
                                <strong>{{ $mediaCount }}</strong>
                                <small>média{{ $mediaCount > 1 ? 's' : '' }}</small>
                            </span>
                        @endforeach
                    </div>
                </div>
            </article>
        @empty
            <div class="empty">Aucun événement pour le moment.</div>
        @endforelse
    </section>
@endsection
