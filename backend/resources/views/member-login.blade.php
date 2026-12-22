@extends('layout')

@section('title', 'Connexion membre — Benjamin Vision 129')

@section('content')
    <section class="login-wrap">
        <form class="login-card" method="post" action="{{ route('member.login') }}">
            @csrf
            <img class="login-logo" src="{{ asset('assets/images/logo.png') }}" alt="Logo Benjamin Vision 129">
            <nav class="auth-switch" aria-label="Compte membre">
                <a class="is-active" href="{{ route('member.login') }}" aria-current="page">Connexion</a>
                <a href="{{ route('member.register') }}">Inscription</a>
            </nav>
            <span class="eyebrow">Espace membre</span>
            <h1>Connexion membre</h1>
            <p>Connectez-vous avec le numéro de téléphone et le mot de passe choisis lors de votre inscription.</p>
            <label>Numéro de téléphone
                <span class="phone-field">
                    <span class="phone-prefix">+221</span>
                    <input type="tel" name="phone" required maxlength="30" inputmode="tel" autocomplete="tel-national" placeholder="77 123 45 67" value="{{ old('phone') }}">
                </span>
            </label>
            <label>Mot de passe
                <input type="password" name="password" required autocomplete="current-password">
            </label>
            <button class="button" type="submit">Se connecter <span>↗</span></button>
            <small>Vous n’avez pas encore de compte ? Choisissez « Inscription » ci-dessus. Votre demande doit être acceptée par un administrateur.</small>
            <p class="admin-access-link">Vous êtes administrateur ?
                <a href="{{ route('admin.login') }}">Connexion à l’espace administrateur</a>
            </p>
        </form>
    </section>
@endsection
