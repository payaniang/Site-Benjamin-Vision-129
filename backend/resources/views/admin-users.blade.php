@extends('layout')

@section('title', 'Comptes administrateurs')

@section('content')
    <section class="admin-page-heading">
        <div>
            <span class="eyebrow">Accès sécurisé</span>
            <h1>Administrateurs</h1>
            <p>Seuls les administrateurs connectés peuvent consulter et créer ces comptes. Les mots de passe ne sont jamais affichés.</p>
        </div>
        <a class="button" href="{{ route('admin.users.create') }}">+ Créer un compte administrateur</a>
    </section>

    <section class="section admin-page-content">
        @forelse($administrators as $administrator)
            <article class="admin-member-card">
                @include('partials.profile-avatar', ['profileName' => $administrator->name, 'photoPath' => $administrator->profile_photo_path, 'sizeClass' => 'member-avatar'])
                <div class="member-identity">
                    <h2>{{ $administrator->name }}</h2>
                    <span>E-mail : {{ $administrator->email }}</span>
                    <small>Identifiant téléphone : {{ $administrator->phone }}</small>
                </div>
                <span class="member-access access-enabled">Compte administrateur actif</span>
            </article>
        @empty
            <div class="empty">Aucun compte administrateur enregistré.</div>
        @endforelse
    </section>
@endsection
