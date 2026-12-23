@extends('layout')

@section('title', 'Événements — Benjamin Vision 129')

@section('content')
    <section class="page-hero events-page-hero">
        <div>
            <span class="eyebrow">Nos rendez-vous</span>
            <h1>Les événements<br><em>qui nous rassemblent.</em></h1>
            <p>Retrouvez les prochains temps forts et les moments partagés par l’association.</p>
        </div>
        @if(auth()->check() && auth()->user()->is_admin)
            <a class="button" href="{{ route('admin.event.create') }}">+ Ajouter un événement</a>
        @endif
    </section>

    <section class="section event-list">
        @forelse($events as $event)
            @include('partials.event-card', [
                'event' => $event,
                'showAdminActions' => true,
                'showFollowupLink' => true,
                'showMediaDownload' => true,
            ])
        @empty
            <div class="empty">Aucun événement publié pour le moment.</div>
        @endforelse
    </section>
@endsection
