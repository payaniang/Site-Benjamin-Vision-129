@extends('layout')

@section('title', 'Inscription membre — Benjamin Vision 129')

@section('content')
    <section class="login-wrap register-wrap">
        <form class="login-card register-card" method="post" action="{{ route('join') }}">
            @csrf
            <img class="login-logo" src="{{ asset('assets/images/logo.png') }}" alt="Logo Benjamin Vision 129">
            <nav class="auth-switch" aria-label="Compte membre">
                <a href="{{ route('member.login') }}">Connexion</a>
                <a class="is-active" href="{{ route('member.register') }}" aria-current="page">Inscription</a>
            </nav>
            <span class="eyebrow">Nouvelle adhésion</span>
            <h1>Créer mon compte</h1>
            <p>Choisissez votre mot de passe. Votre compte membre sera activé après l’acceptation de votre demande.</p>
            <div class="form-row">
                <label>Prénom
                    <input name="first_name" required maxlength="100" autocomplete="given-name" value="{{ old('first_name') }}">
                </label>
                <label>Nom
                    <input name="last_name" required maxlength="100" autocomplete="family-name" value="{{ old('last_name') }}">
                </label>
            </div>
            <label>Numéro de téléphone
                <span class="phone-field">
                    <span class="phone-prefix">+221</span>
                    <input type="tel" name="phone" required maxlength="30" inputmode="tel" autocomplete="tel-national" placeholder="77 123 45 67" value="{{ old('phone') }}">
                </span>
            </label>
            <label>Adresse / ville
                <input name="city" required maxlength="255" autocomplete="street-address" value="{{ old('city') }}">
            </label>
            <label>Âge <span class="optional">(facultatif)</span>
                <input type="number" name="age" min="15" max="110" value="{{ old('age') }}">
            </label>
            <label>Mot de passe <span class="optional">(8 caractères minimum)</span>
                <input type="password" name="password" required minlength="8" autocomplete="new-password">
            </label>
            <label>Confirmer le mot de passe
                <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
            </label>
            <button class="button" type="submit">Envoyer ma demande <span>↗</span></button>
            <small>Votre mot de passe est protégé sous forme hachée et reste privé. Un administrateur ne peut pas le consulter.</small>
        </form>
    </section>
@endsection
