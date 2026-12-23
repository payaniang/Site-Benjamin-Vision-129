@extends('layout')

@section('title', $member->exists ? 'Modifier un membre' : 'Ajouter un membre')

@section('content')
    <section class="page-hero event-form-hero">
        <div>
            <span class="eyebrow">Registre privé</span>
            <h1>{{ $member->exists ? 'Modifier un membre' : 'Ajouter un membre' }}</h1>
            <p>Les informations personnelles restent réservées aux administrateurs.</p>
        </div>
    </section>

    <section class="section event-form-section">
        <form class="event-editor" method="post" enctype="multipart/form-data"
            action="{{ $member->exists ? route('admin.member.update', $member) : route('admin.member.save') }}"
            data-profile-photo-upload data-profile-photo-upload-token-url="{{ route('admin.member.photo-upload-token') }}">
            @csrf
            <input type="hidden" name="uploaded_profile_photo_path" value="{{ old('uploaded_profile_photo_path') }}">
            <input type="hidden" name="uploaded_profile_photo_name" value="{{ old('uploaded_profile_photo_name') }}">
            <input type="hidden" name="uploaded_profile_photo_signature" value="{{ old('uploaded_profile_photo_signature') }}">
            @if($member->exists)
                @method('patch')
            @endif
            <div class="event-editor-heading">
                <div><span class="eyebrow">Fiche membre</span><h2>Coordonnées</h2></div>
            </div>
            <div class="profile-photo-field">
                @include('partials.profile-avatar', ['profileName' => trim($member->first_name.' '.$member->last_name), 'photoPath' => $member->profile_photo_path, 'sizeClass' => 'profile-avatar-preview'])
                <label>Photo de profil <span class="optional">(facultatif)</span>
                    <input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp" data-profile-photo>
                    <small>JPG, PNG ou WebP · 5 Mo maximum.</small>
                    <small data-profile-photo-upload-status role="status" aria-live="polite"></small>
                </label>
            </div>
            <div class="form-row">
                <label>Prénom
                    <input name="first_name" required maxlength="100" value="{{ old('first_name', $member->first_name) }}">
                </label>
                <label>Nom
                    <input name="last_name" required maxlength="100" value="{{ old('last_name', $member->last_name) }}">
                </label>
            </div>
            <div class="form-row">
                <label>Téléphone
                    <span class="phone-field">
                        <span class="phone-prefix">+221</span>
                        <input name="phone" type="tel" required maxlength="30" inputmode="tel" placeholder="77 123 45 67" value="{{ old('phone', $member->phone) }}">
                    </span>
                </label>
                <label>Âge
                    <input name="age" type="number" min="15" max="110" value="{{ old('age', $member->age) }}">
                </label>
            </div>
            <div class="form-row">
                <label>Ville
                    <input name="city" maxlength="150" value="{{ old('city', $member->city) }}">
                </label>
                <label>Commission
                    <select name="commission_id">
                        <option value="">Aucune</option>
                        @foreach($commissions as $commission)
                            <option value="{{ $commission->id }}" @selected(old('commission_id', $member->commission_id) == $commission->id)>{{ $commission->name }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            @if($member->exists)
                <div class="member-password-reset">
                    <p class="member-credentials-note">Le mot de passe actuel n’est jamais consultable. Vous pouvez définir un mot de passe provisoire ; le membre devra le changer à sa prochaine connexion.</p>
                    <label>Nouveau mot de passe provisoire <span class="optional">(laisser vide pour ne pas le modifier)</span>
                        <input type="password" name="temporary_password" minlength="8" autocomplete="new-password">
                    </label>
                    <label>Confirmer le nouveau mot de passe
                        <input type="password" name="temporary_password_confirmation" minlength="8" autocomplete="new-password">
                    </label>
                </div>
            @else
                <p class="member-credentials-note">Le membre choisira lui-même son mot de passe lors de son inscription. Aucun mot de passe ne sera visible par l’administrateur.</p>
            @endif
            <div class="event-editor-actions">
                <a class="button button-secondary" href="{{ route('admin.members.index') }}">Annuler</a>
                <button class="button" type="submit">{{ $member->exists ? 'Enregistrer les modifications' : 'Ajouter le membre' }} <span>↗</span></button>
            </div>
        </form>
    </section>
@endsection
