@extends('layout')

@section('title', 'Suivi complet — '.$event->title)

@section('content')
    <section class="page-hero event-phase-hero">
        <span class="eyebrow">Suivi complet de l’événement</span>
        <h1>{{ $event->title }}</h1>
        <p>{{ $event->starts_at->format('d.m.Y') }} · {{ $event->location }}</p>
        <p>{{ $mediaCount }} média{{ $mediaCount > 1 ? 's' : '' }} · Avant, pendant et après</p>
    </section>

    <section class="section phase-gallery-page event-followup-page">
        <div class="phase-gallery-heading">
            <div>
                <span class="eyebrow">Déroulement de l’événement</span>
                <h2>Galerie complète</h2>
            </div>
            <a class="button button-secondary" href="{{ route('events') }}">Retour aux événements</a>
        </div>

        @foreach($phases as $phaseKey => $phaseLabel)
            @php($phaseRecord = $event->phases->firstWhere('phase', $phaseKey))
            <section class="event-followup-phase">
                <div class="event-followup-phase-heading">
                    <span class="eyebrow">Étape {{ $loop->iteration }}</span>
                    <h2>{{ $phaseLabel }}</h2>
                    <p class="event-followup-event-name">Événement : {{ $event->title }}</p>
                    @if($phaseRecord?->media->isNotEmpty())
                        <span class="tag">{{ $phaseRecord->media->count() }} média{{ $phaseRecord->media->count() > 1 ? 's' : '' }}</span>
                    @endif
                </div>

                @include('partials.event-phase-notes', ['phaseRecord' => $phaseRecord])

                @if($phaseRecord?->media->isNotEmpty())
                    <div class="phase-media-grid">
                        @foreach($phaseRecord->media as $item)
                            @include('partials.event-phase-media-item', ['item' => $item])
                        @endforeach
                    </div>
                @else
                    <p class="event-followup-empty">Aucun média ajouté pour cette étape.</p>
                @endif
            </section>
        @endforeach
    </section>
@endsection
