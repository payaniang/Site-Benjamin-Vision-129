@extends('layout')

@section('title', 'Trop de tentatives — Benjamin Vision 129')

@section('content')
    <section class="login-wrap">
        <div class="login-card" role="alert">
            <span class="eyebrow">Accès temporairement limité</span>
            <h1>Trop de tentatives</h1>
            <p>Pour protéger votre compte, veuillez attendre une minute avant de réessayer.</p>
            <a class="button" href="{{ route('admin.login') }}">Retour à la connexion administrateur</a>
            <p class="admin-access-link">
                Vous êtes membre ?
                <a href="{{ route('member.login') }}">Connexion à l’espace membre</a>
            </p>
        </div>
    </section>
@endsection
