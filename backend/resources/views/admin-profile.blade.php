@extends('layout')

@section('title', 'Mon profil administrateur')

@section('content')
    <section class="page-hero event-form-hero">
        <div>
            <span class="eyebrow">Compte administrateur</span>
            <h1>Mon profil</h1>
            <p>Modifiez vos coordonnées ou changez votre mot de passe.</p>
        </div>
    </section>

    <section class="section event-form-section">
        <form class="event-editor" method="post" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data"
            data-profile-photo-upload data-profile-photo-upload-token-url="{{ route('admin.profile.photo-upload-token') }}">
            @csrf
            @method('put')
            <input type="hidden" name="uploaded_profile_photo_path" value="{{ old('uploaded_profile_photo_path') }}">
            <input type="hidden" name="uploaded_profile_photo_name" value="{{ old('uploaded_profile_photo_name') }}">
            <input type="hidden" name="uploaded_profile_photo_signature" value="{{ old('uploaded_profile_photo_signature') }}">
            <div class="event-editor-heading">
                <div><span class="eyebrow">Mes informations</span><h2>Coordonnées</h2></div>
            </div>
            <div class="profile-photo-field">
                @include('partials.profile-avatar', ['profileName' => $administrator->name, 'photoPath' => $administrator->profile_photo_path, 'sizeClass' => 'profile-avatar-preview'])
                <label>Photo de profil <span class="optional">(facultatif)</span>
                    <input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp" data-profile-photo>
                    <small>JPG, PNG ou WebP · 5 Mo maximum.</small>
                    <small data-profile-photo-upload-status role="status" aria-live="polite"></small>
                </label>
            </div>
            <div class="form-row">
                <label>Nom complet
                    <input name="name" required maxlength="255" autocomplete="name" value="{{ old('name', $administrator->name) }}">
                </label>
                <label>Adresse e-mail
                    <input type="email" name="email" required maxlength="255" autocomplete="email" value="{{ old('email', $administrator->email) }}">
                </label>
            </div>
            <label>Téléphone (identifiant de connexion)
                <input type="tel" name="phone" required maxlength="30" inputmode="tel" autocomplete="tel" value="{{ old('phone', $administrator->phone) }}">
            </label>
            <p class="member-credentials-note">Le mot de passe actuel n’est jamais affiché. Pour le changer, saisissez-le puis choisissez un nouveau mot de passe.</p>
            <div class="form-row">
                <label>Mot de passe actuel
                    <input type="password" name="current_password" autocomplete="current-password">
                </label>
                <label>Nouveau mot de passe <span class="optional">(facultatif)</span>
                    <input type="password" name="new_password" minlength="8" autocomplete="new-password">
                </label>
            </div>
            <label>Confirmer le nouveau mot de passe
                <input type="password" name="new_password_confirmation" minlength="8" autocomplete="new-password">
            </label>
            <div class="event-editor-actions">
                <a class="button button-secondary" href="{{ route('admin.dashboard') }}">Annuler</a>
                <button class="button" type="submit">Enregistrer mon profil <span>↗</span></button>
            </div>
        </form>
    </section>
@endsection
