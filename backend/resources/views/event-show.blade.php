@extends('layout')

@section('title', $event->title.' — Événement')

@section('content')
    <section class="event-show-hero">
        <div class="event-show-media">
            @include('partials.event-media', ['event' => $event])
        </div>
        <div class="event-show-content">
            <span class="event-status">{{ $event->status() === 'past' ? 'ÉVÉNEMENT PASSÉ' : $event->statusLabel() }}</span>
            <h1>{{ $event->title }}</h1>
            <p class="event-show-date">
                {{ $event->starts_at->format('d/m/Y') }}
                @if($event->ends_at)
                    · Fin prévue le {{ $event->ends_at->format('d/m/Y') }}
                @endif
            </p>
            <p class="event-show-location">⌖ {{ $event->location ?: 'Lieu à confirmer' }}</p>
            @if($event->description)
                <p class="event-show-description">{{ $event->description }}</p>
            @endif
            @if($event->status() === 'upcoming')
                <div class="countdown" data-date="{{ $event->starts_at->toIso8601String() }}"></div>
            @endif
            @if($event->media_url)
                <a class="event-link" href="{{ $event->media_url }}" target="_blank" rel="noopener noreferrer">Lien associé ↗</a>
            @endif
            @if($event->media_path || $event->poster_path)
                <a class="button button-secondary small-button event-media-download"
                    href="{{ route('events.media.download', $event) }}">Télécharger le média</a>
            @endif
            @if(auth()->check() && auth()->user()->is_admin)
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
            <a class="event-show-back" href="{{ route('events') }}">← Retour à tous les événements</a>
        </div>
    </section>

    <section class="section event-show-phases">
        <div class="section-head">
            <div>
                <span class="eyebrow">Suivi complet · {{ $mediaCount }} média{{ $mediaCount > 1 ? 's' : '' }}</span>
                <h2>Avant, pendant et après</h2>
            </div>
        </div>

        @foreach($phaseLabels as $phaseKey => $phaseLabel)
            @php($phaseRecord = $event->phases->firstWhere('phase', $phaseKey))
            <section class="event-show-phase">
                <header class="event-show-phase-heading">
                    <h3>{{ $phaseLabel }}</h3>
                    @if($phaseRecord?->media->isNotEmpty())
                        <span class="tag">{{ $phaseRecord->media->count() }} média{{ $phaseRecord->media->count() > 1 ? 's' : '' }}</span>
                    @endif
                </header>
                @if($phaseRecord?->notes)
                    <p class="event-show-phase-notes">{{ $phaseRecord->notes }}</p>
                @endif
                @if($phaseRecord?->media->isNotEmpty())
                    <div class="phase-media-grid">
                        @foreach($phaseRecord->media as $item)
                            @include('partials.event-phase-media-item', ['item' => $item, 'event' => $event])
                        @endforeach
                    </div>
                @else
                    <p class="event-followup-empty">Aucun média ajouté pour cette étape.</p>
                @endif
            </section>
        @endforeach
    </section>
@endsection
