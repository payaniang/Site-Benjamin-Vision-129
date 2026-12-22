@extends('layout')

@section('title', 'Changer mon mot de passe')

@section('content')
    <section class="login-wrap">
        <form class="login-card" method="post" action="{{ route('member.password.update') }}">
            @csrf
            @method('put')
            <img class="login-logo" src="{{ asset('assets/images/logo.png') }}" alt="Logo Benjamin Vision 129">
            <span class="eyebrow">Première connexion</span>
            <h1>Choisir un nouveau mot de passe</h1>
            <p>Pour protéger votre espace, remplacez le mot de passe provisoire par un mot de passe personnel d’au moins 8 caractères.</p>
            <label>Nouveau mot de passe
                <input type="password" name="password" minlength="8" required autocomplete="new-password">
            </label>
            <label>Confirmer le mot de passe
                <input type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
            </label>
            <button class="button" type="submit">Enregistrer <span>↗</span></button>
        </form>
    </section>
@endsection
