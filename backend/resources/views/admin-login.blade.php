@extends('layout')

@section('title', 'Connexion administrateur — Benjamin Vision 129')

@section('content')
    <section class="login-wrap">
        <form class="login-card" method="post" action="{{ route('admin.login') }}">
            @csrf
            <img class="login-logo" src="{{ asset('assets/images/logo.png') }}" alt="Logo Benjamin Vision 129">
            <span class="eyebrow">Accès sécurisé</span>
            <h1>Espace administrateur</h1>
            <p>Cette connexion est réservée aux administrateurs de l’association.</p>
            <label>Adresse e-mail ou numéro de téléphone
                <input type="text" name="identifier" required autocomplete="username" value="{{ old('identifier') }}">
            </label>
            <label>Mot de passe
                <input type="password" name="password" required autocomplete="current-password">
            </label>
            <label class="remember-label">
                <input type="checkbox" name="remember" value="1"> Rester connecté
            </label>
            <button class="button" type="submit">Se connecter <span>↗</span></button>
            <small>Aucun compte public ne peut accéder à cet espace.</small>
        </form>
    </section>
@endsection
