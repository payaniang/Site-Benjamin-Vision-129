@extends('layout')

@section('title', $event->exists ? 'Modifier un événement' : 'Ajouter un événement')

@section('content')
    <section class="page-hero event-form-hero">
        <div>
            <span class="eyebrow">Agenda de l’association</span>
            <h1>{{ $event->exists ? 'Modifier l’événement' : 'Ajouter un événement' }}</h1>
            <p>Les informations publiées seront visibles par tout le monde sur le site.</p>
        </div>
    </section>

    <section class="section event-form-section">
        <form class="event-editor" method="post"
            action="{{ $event->exists ? route('admin.event.update', $event) : route('admin.event.store') }}"
            enctype="multipart/form-data"
            data-event-media-upload
            data-event-media-upload-token-url="{{ route('admin.event.media-upload-token') }}"
            data-allow-form-upload-fallback="{{ app()->environment('local') ? 'true' : 'false' }}">
            @csrf
            @if($event->exists)
                @method('put')
            @endif
            <div class="event-editor-heading">
                @include('partials.brand-logo-svg', ['class' => 'event-editor-logo'])
                <div><span class="eyebrow">Fiche événement</span><h2>Les informations essentielles</h2></div>
            </div>
            <label>Nom de l’événement
                <input name="title" required maxlength="180" value="{{ old('title', $event->title) }}" placeholder="Ex. : Journée de solidarité">
            </label>
            <div class="form-row">
                <label>Date de début
                    <input type="date" name="starts_at" required
                        value="{{ old('starts_at', $event->exists ? $event->starts_at->format('Y-m-d') : '') }}">
                </label>
                <label>Lieu
                    <input name="location" required maxlength="180" value="{{ old('location', $event->location) }}" placeholder="Ville, adresse ou lieu de rendez-vous">
                </label>
            </div>
            <label>Description <span class="optional">(facultative)</span>
                <textarea name="description" rows="4" maxlength="10000" placeholder="Présentez brièvement cet événement">{{ old('description', $event->description) }}</textarea>
            </label>
            <div class="form-row">
                <label>Date de fin <span class="optional">(facultative)</span>
                    <input type="date" name="ends_at"
                        value="{{ old('ends_at', $event->ends_at?->format('Y-m-d')) }}">
                </label>
                <label>Image, vidéo ou document <span class="optional">(facultatif)</span>
                    <input type="file" name="media" accept="image/*,video/mp4,video/quicktime,video/webm,video/x-msvideo,.pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx">
                    <span class="optional">Image, vidéo ou document PDF/Office. Taille maximale : 35 Mo.</span>
                    <span class="optional" data-event-media-upload-status role="status" aria-live="polite">
                        @if(old('uploaded_media_path'))
                            Fichier envoyé, prêt à être enregistré.
                        @endif
                    </span>
                </label>
            </div>
            <input type="hidden" name="uploaded_media_path" value="{{ old('uploaded_media_path') }}">
            <input type="hidden" name="uploaded_media_name" value="{{ old('uploaded_media_name') }}">
            <input type="hidden" name="uploaded_media_signature" value="{{ old('uploaded_media_signature') }}">
            <label>Lien associé <span class="optional">(facultatif)</span>
                <input type="url" name="media_url" maxlength="2048" value="{{ old('media_url', $event->media_url) }}" placeholder="https://...">
                <span class="optional">L’image pourra être cliquée pour ouvrir ce lien.</span>
            </label>
            @if($event->media_path || $event->poster_path)
                <div class="current-event-media">
                    <span class="eyebrow">Média actuel</span>
                    @include('partials.event-media', ['event' => $event])
                    <label class="remove-media-label">
                        <input type="checkbox" name="remove_media" value="1">
                        Supprimer le média actuel
                    </label>
                </div>
            @endif
            <div class="event-editor-actions">
                <a class="button button-secondary" href="{{ $event->exists ? route('admin.events.index') : route('admin.dashboard') }}">Annuler</a>
                <button class="button" type="submit">{{ $event->exists ? 'Enregistrer les modifications' : 'Publier l’événement' }} <span>↗</span></button>
            </div>
        </form>

        @if($event->exists)
            <section class="phase-details event-editor-followup">
                <div class="phase-section-heading">
                    <div>
                        <span class="eyebrow">Suivi de l’événement</span>
                        <h3>Avant, pendant et après</h3>
                        <p>Ajoutez les notes, comptes rendus, constats et médias de chaque étape.</p>
                    </div>
                    <a class="button button-secondary small-button" href="{{ route('events.show', $event) }}">Voir la fiche publique</a>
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
                            <input type="hidden" name="uploaded_media"
                                value="{{ old('phase') === $key ? old('uploaded_media', '[]') : '[]' }}">
                            <div class="phase-form-heading">
                                <span class="phase-step-number">{{ $loop->iteration }}</span>
                                <div>
                                    <h4>{{ $phaseInfo['label'] }}</h4>
                                    <p>{{ $phaseInfo['description'] }}</p>
                                </div>
                            </div>
                            <label class="phase-input-label phase-notes-field">
                                <span>Notes de suivi <small>(facultatif)</small></span>
                                <textarea name="notes" rows="3" placeholder="Notes utiles pour cette étape">{{ old('phase') === $key ? old('notes', $phase?->notes) : $phase?->notes }}</textarea>
                            </label>
                            <label class="phase-input-label">
                                <span>Compte rendu <small>(facultatif)</small></span>
                                <textarea name="report" rows="3" placeholder="Résumé des actions ou de la réunion">{{ old('phase') === $key ? old('report', $phase?->report) : $phase?->report }}</textarea>
                            </label>
                            <label class="phase-input-label">
                                <span>Constats <small>(facultatif)</small></span>
                                <textarea name="observations" rows="3" placeholder="Observations et points à suivre">{{ old('phase') === $key ? old('observations', $phase?->observations) : $phase?->observations }}</textarea>
                            </label>
                            @if($phase?->media->isNotEmpty())
                                <div class="phase-existing-media">
                                    <span class="phase-existing-media-title">Médias déjà enregistrés</span>
                                    @foreach($phase->media as $item)
                                        <div class="phase-existing-media-item">
                                            @include('partials.event-phase-media-item', ['item' => $item, 'event' => $event])
                                            <label class="remove-media-label">
                                                <input type="checkbox" name="delete_media[]" value="{{ $item->id }}">
                                                Retirer ce média
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            <div class="phase-upload-fields">
                                <label class="phase-input-label">
                                    <span>Photos, vidéos, documents ou audios</span>
                                    <input type="file" name="media[]" accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx" multiple data-event-phase-media>
                                </label>
                                <small class="phase-upload-help">Plusieurs fichiers · 50 Mo maximum par fichier.</small>
                                <small data-event-phase-media-upload-status role="status" aria-live="polite"></small>
                            </div>
                            <div class="phase-form-actions">
                                <button class="button" type="submit">Enregistrer cette étape</button>
                                <a class="button button-secondary phase-gallery-button" href="{{ route('events.phase', ['event' => $event, 'phase' => $key]) }}">
                                    Voir la galerie ({{ $phase?->media->count() ?? 0 }}) ↗
                                </a>
                            </div>
                        </form>
                    @endforeach
                </div>
            </section>
        @endif
    </section>
@endsection
