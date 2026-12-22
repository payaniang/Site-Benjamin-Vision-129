@extends('layout')

@section('title', 'Administration — Benjamin Vision 129')

@section('content')
    <section class="admin-head">
        <div>
            <span class="eyebrow">Espace administrateur</span>
            <h1>Bonjour, {{ auth()->user()->name }}</h1>
            <p>Choisissez une rubrique dans l’en-tête pour gérer le site.</p>
        </div>
        <form method="post" action="{{ route('admin.logout') }}">
            @csrf
            <button class="button button-secondary" type="submit">Déconnexion</button>
        </form>
    </section>

    <section class="section admin-overview">
        <div class="admin-overview-intro">
            <span class="eyebrow">Vue d’ensemble</span>
            <h2>Votre association en un coup d’œil</h2>
        </div>
        <div class="overview-grid">
            <a class="overview-card" href="{{ route('admin.events.index') }}">
                <span>Événements</span><strong>{{ $eventCount }}</strong><i>Gérer l’agenda ↗</i>
            </a>
            <a class="overview-card" href="{{ route('admin.members.index') }}">
                <span>Membres</span><strong>{{ $memberCount }}</strong><i>Gérer les membres ↗</i>
            </a>
            <a class="overview-card" href="{{ route('admin.applications.index') }}">
                <span>Demandes en attente</span><strong>{{ $applicationCount }}</strong><i>Traiter les demandes ↗</i>
            </a>
            <a class="overview-card" href="{{ route('admin.posts.index') }}">
                <span>Publications</span><strong>{{ $postCount }}</strong><i>Gérer les publications ↗</i>
            </a>
            <a class="overview-card" href="{{ route('admin.commissions.index') }}">
                <span>Commissions</span><strong>{{ $commissionCount }}</strong><i>Gérer les commissions ↗</i>
            </a>
            <a class="overview-card" href="{{ route('admin.followups.index') }}">
                <span>Comptes rendus et constats</span><strong>{{ $followUpCount }}</strong><i>Consulter les suivis ↗</i>
            </a>
        </div>
    </section>
@endsection
