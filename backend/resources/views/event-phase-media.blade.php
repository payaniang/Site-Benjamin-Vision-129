@extends('layout')

@section('title', $phaseLabel.' — '.$event->title)

@section('content')
    <section class="page-hero event-phase-hero">
        <span class="eyebrow">Événement : {{ $event->title }}</span>
        <h1>Phase <em>{{ $phaseLabel }}</em></h1>
        <p>{{ $event->starts_at->format('d.m.Y') }} · {{ $event->location }}</p>
    </section>

    <section class="section phase-gallery-page">
        <div class="phase-gallery-heading">
            <div>
                <span class="eyebrow">Photos, vidéos et interviews</span>
                <h2>{{ $media->count() }} média{{ $media->count() > 1 ? 's' : '' }}</h2>
            </div>
            <a class="button button-secondary" href="{{ route('events') }}">Retour aux événements</a>
        </div>

        @include('partials.event-phase-notes', ['phaseRecord' => $phaseRecord])

        <div class="phase-media-grid">
            @forelse($media as $item)
                @include('partials.event-phase-media-item', ['item' => $item, 'event' => $event])
            @empty
                <div class="empty">Aucun média n’a encore été ajouté pour cette phase.</div>
            @endforelse
        </div>
    </section>
@endsection
