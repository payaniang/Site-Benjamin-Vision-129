@extends('layout')

@section('title', 'Modifier mon profil — Benjamin Vision 129')

@section('content')
    <section class="page-hero event-form-hero">
        <div>
            <span class="eyebrow">Compte membre</span>
            <h1>Modifier mon profil</h1>
            <p>Vous pouvez mettre à jour vos coordonnées personnelles.</p>
        </div>
    </section>

    <section class="section event-form-section">
        <form class="event-editor" method="post" action="{{ route('member.profile.update') }}" enctype="multipart/form-data"
            data-profile-photo-upload data-profile-photo-upload-token-url="{{ route('member.profile.photo-upload-token') }}">
            @csrf
            @method('put')
            <input type="hidden" name="uploaded_profile_photo_path" value="{{ old('uploaded_profile_photo_path') }}">
            <input type="hidden" name="uploaded_profile_photo_name" value="{{ old('uploaded_profile_photo_name') }}">
            <input type="hidden" name="uploaded_profile_photo_signature" value="{{ old('uploaded_profile_photo_signature') }}">
            <div class="event-editor-heading">
                <div><span class="eyebrow">Mes informations</span><h2>Coordonnées</h2></div>
            </div>
            <div class="profile-photo-field">
                @include('partials.profile-avatar', ['profileName' => $member->first_name.' '.$member->last_name, 'photoPath' => $member->profile_photo_path, 'sizeClass' => 'profile-avatar-preview'])
                <label>Photo de profil <span class="optional">(facultatif)</span>
                    <input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp" data-profile-photo>
                    <small>JPG, PNG ou WebP · 5 Mo maximum.</small>
                    <small data-profile-photo-upload-status role="status" aria-live="polite"></small>
                </label>
            </div>
            <div class="form-row">
                <label>Prénom
                    <input name="first_name" required maxlength="100" autocomplete="given-name" value="{{ old('first_name', $member->first_name) }}">
                </label>
                <label>Nom
                    <input name="last_name" required maxlength="100" autocomplete="family-name" value="{{ old('last_name', $member->last_name) }}">
                </label>
            </div>
            <div class="form-row">
                <label>Téléphone
                    <span class="phone-field">
                        <span class="phone-prefix">+221</span>
                        <input name="phone" type="tel" required maxlength="30" inputmode="tel" autocomplete="tel-national" placeholder="77 123 45 67" value="{{ old('phone', $member->phone) }}">
                    </span>
                </label>
                <label>Âge <span class="optional">(facultatif)</span>
                    <input name="age" type="number" min="15" max="110" value="{{ old('age', $member->age) }}">
                </label>
            </div>
            <label>Adresse / ville
                <input name="city" required maxlength="255" autocomplete="street-address" value="{{ old('city', $member->city) }}">
            </label>
            <div class="event-editor-actions">
                <a class="button button-secondary" href="{{ route('home') }}">Annuler</a>
                <button class="button" type="submit">Enregistrer mon profil <span>↗</span></button>
            </div>
        </form>
    </section>
@endsection
