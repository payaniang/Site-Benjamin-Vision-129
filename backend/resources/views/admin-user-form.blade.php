@extends('layout')

@section('title', 'Créer un administrateur')

@section('content')
    <section class="page-hero event-form-hero">
        <div>
            <span class="eyebrow">Accès sécurisé</span>
            <h1>Créer un compte administrateur</h1>
            <p>Cette action est réservée aux administrateurs déjà connectés.</p>
        </div>
    </section>

    <section class="section event-form-section">
        <form class="event-editor" method="post" action="{{ route('admin.users.store') }}">
            @csrf
            <div class="event-editor-heading">
                @include('partials.brand-logo-svg', ['class' => 'event-editor-logo'])
                <div><span class="eyebrow">Nouveau compte</span><h2>Identifiants de connexion</h2></div>
            </div>
            <label>Nom complet
                <input name="name" required maxlength="255" autocomplete="name" value="{{ old('name') }}">
            </label>
            <div class="form-row">
                <label>Adresse e-mail
                    <input type="email" name="email" required maxlength="255" autocomplete="email" value="{{ old('email') }}">
                </label>
                <label>Téléphone (identifiant de connexion)
                    <input type="tel" name="phone" required maxlength="30" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}">
                </label>
            </div>
            <div class="form-row">
                <label>Mot de passe <span class="optional">(8 caractères minimum)</span>
                    <input type="password" name="password" required minlength="8" autocomplete="new-password">
                </label>
                <label>Confirmer le mot de passe
                    <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
                </label>
            </div>
            <p class="member-credentials-note">Le mot de passe sera haché et ne pourra pas être consulté après sa création. Communiquez-le directement au nouvel administrateur.</p>
            <div class="event-editor-actions">
                <a class="button button-secondary" href="{{ route('admin.users.index') }}">Annuler</a>
                <button class="button" type="submit">Créer le compte <span>↗</span></button>
            </div>
        </form>
    </section>
@endsection
