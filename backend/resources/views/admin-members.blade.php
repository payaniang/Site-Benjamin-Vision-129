@extends('layout')

@section('title', 'Gestion des membres')

@section('content')
    <section class="admin-page-heading">
        <div><span class="eyebrow">Registre privé</span><h1>Membres</h1><p>Coordonnées et comptes accessibles uniquement aux administrateurs. Cliquez sur un numéro pour ouvrir WhatsApp ; si le numéro n’y est pas inscrit, WhatsApp l’indiquera. Les mots de passe restent protégés et peuvent être réinitialisés depuis le profil.</p></div>
        <div class="admin-heading-actions">
            <a class="button button-secondary" href="{{ route('admin.users.create') }}">+ Créer un compte administrateur</a>
            <a class="button" href="{{ route('admin.member.create') }}">+ Ajouter un membre</a>
        </div>
    </section>

    <section class="section admin-page-content member-list-page">
        @if($members->isNotEmpty())
            <div class="member-search">
                <label for="member-search-input">Rechercher un membre par prénom ou nom</label>
                <input
                    id="member-search-input"
                    type="search"
                    data-member-search-input
                    autocomplete="off"
                    placeholder="Commencez à saisir un prénom ou un nom"
                >
                <p data-member-search-count role="status" aria-live="polite"></p>
            </div>
        @endif
        @forelse($members as $member)
            <article class="admin-member-card" data-member-search="{{ $member->first_name }} {{ $member->last_name }}">
                @include('partials.profile-avatar', ['profileName' => $member->first_name.' '.$member->last_name, 'photoPath' => $member->profile_photo_path, 'sizeClass' => 'member-avatar'])
                <div class="member-identity">
                    <h2>{{ $member->first_name }} {{ $member->last_name }}</h2>
                    <span>Identifiant : @include('partials.admin-whatsapp-link', ['phone' => $member->phone, 'displayPhone' => '+221 '.$member->phone, 'label' => $member->first_name.' '.$member->last_name]) · {{ $member->city ?: 'Ville non renseignée' }}</span>
                    <small>{{ $member->commission?->name ?? 'Membre simple' }} · {{ $member->age ? $member->age.' ans' : 'Âge non renseigné' }}</small>
                </div>
                <span class="member-access {{ $member->password ? 'access-enabled' : 'access-disabled' }}">
                    {{ $member->password ? ($member->must_change_password ? 'Mot de passe à changer' : 'Compte actif') : 'Inscription membre à faire' }}
                </span>
                <div class="member-card-actions">
                    <a class="button button-secondary small-button" href="{{ route('admin.member.edit', $member) }}">Modifier le profil</a>
                    <form method="post" action="{{ route('admin.member.delete', $member) }}" onsubmit="return confirm('Supprimer ce membre ?')">
                        @csrf
                        @method('delete')
                        <button class="danger" type="submit">Supprimer</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="empty">Aucun membre enregistré pour le moment.</div>
        @endforelse
        @if($members->isNotEmpty())
            <p class="empty" data-member-search-empty hidden>Aucun membre ne correspond à cette recherche.</p>
        @endif
    </section>
@endsection
