@extends('layout')

@section('title', 'Gestion des événements')

@section('content')
    <section class="admin-page-heading">
        <div><span class="eyebrow">Agenda public</span><h1>Événements</h1><p>Les événements publiés sont visibles par tous les visiteurs.</p></div>
        <a class="button" href="{{ route('admin.event.create') }}">+ Ajouter un événement</a>
    </section>

    <section class="section admin-page-content">
        @forelse($events as $event)
            <article class="admin-event admin-event-page">
                <div class="admin-event-summary">
                    <div class="event-date"><b>{{ $event->starts_at->format('d') }}</b><span>{{ strtoupper($event->starts_at->translatedFormat('M Y')) }}</span></div>
                    <div>
                        <span class="event-status">{{ $event->statusLabel() }}</span>
                        <h2>{{ $event->title }}</h2>
                        <p>{{ $event->starts_at->format('d.m.Y') }} · {{ $event->location }}</p>
                        <small class="admin-content-author">Publié par : {{ $event->creator?->name ?? 'Non renseigné' }}</small>
                    </div>
                    <div class="event-admin-actions">
                        <a class="button button-secondary small-button" href="{{ route('admin.event.edit', $event) }}">Modifier</a>
                        <form method="post" action="{{ route('admin.event.delete', $event) }}" onsubmit="return confirm('Supprimer cet événement ?')">
                            @csrf
                            @method('delete')
                            <button class="danger" type="submit">Supprimer</button>
                        </form>
                    </div>
                </div>
                @if($event->description)<p class="admin-event-description">{{ $event->description }}</p>@endif
                @if($event->media_path || $event->poster_path)
                    <div class="admin-event-media-preview">
                        @include('partials.event-media', ['event' => $event])
                    </div>
                @endif
                <section class="phase-details">
                    <div class="phase-section-heading">
                        <div>
                            <span class="eyebrow">Suivi de l’événement</span>
                            <h3>Avant, pendant et après</h3>
                            <p>Notes et médias pour chaque étape.</p>
                        </div>
                    </div>
                    <div class="phase-grid">
                        @foreach([
                            'avant' => ['label' => 'Avant', 'description' => 'Préparation de l’événement'],
                            'pendant' => ['label' => 'Pendant', 'description' => 'Déroulement de l’événement'],
                            'apres' => ['label' => 'Après', 'description' => 'Bilan et activités après l’événement'],
                        ] as $key => $phaseInfo)
                            @php($phase = $event->phases->firstWhere('phase', $key))
                            <form class="phase-form" method="post" action="{{ route('admin.phase.save', $event) }}" enctype="multipart/form-data"
                                data-event-phase-media-upload
                                data-event-phase-media-upload-token-url="{{ route('admin.phase.media-upload-token', $event) }}"
                                data-allow-form-upload-fallback="{{ app()->environment('local') ? 'true' : 'false' }}">
                                @csrf
                                <input type="hidden" name="phase" value="{{ $key }}">
                                <input type="hidden" name="uploaded_media" value="{{ old('uploaded_media', '[]') }}">
                                <div class="phase-form-heading">
                                    <span class="phase-step-number">{{ $loop->iteration }}</span>
                                    <div>
                                        <h4>{{ $phaseInfo['label'] }}</h4>
                                        <p>{{ $phaseInfo['description'] }}</p>
                                    </div>
                                </div>
                                <label class="phase-input-label phase-notes-field">
                                    <span>Notes de suivi <small>(facultatif)</small></span>
                                    <textarea name="notes" rows="3" placeholder="Notes de cette étape">{{ $phase?->notes }}</textarea>
                                </label>
                                <div class="phase-upload-fields">
                                    <label class="phase-input-label">
                                        <span>Photos, vidéos ou interviews</span>
                                        <input type="file" name="media[]" accept="image/*,video/*,audio/*" multiple data-event-phase-media>
                                    </label>
                                    <small class="phase-upload-help">Plusieurs fichiers · 50 Mo maximum par fichier.</small>
                                    <small data-event-phase-media-upload-status role="status" aria-live="polite"></small>
                                </div>
                                <div class="phase-form-actions">
                                    <button class="button" type="submit">Enregistrer</button>
                                    <a class="button button-secondary phase-gallery-button" href="{{ route('events.phase', ['event' => $event, 'phase' => $key]) }}">
                                        Voir la galerie ({{ $phase?->media->count() ?? 0 }}) ↗
                                    </a>
                                </div>
                            </form>
                        @endforeach
                    </div>
                </section>
            </article>
        @empty
            <div class="empty">Aucun événement pour le moment.</div>
        @endforelse
    </section>
@endsection
