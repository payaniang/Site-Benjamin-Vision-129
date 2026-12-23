@extends('layout')

@section('title', 'Benjamin Vision 129 — Accueil')

@section('content')
    @unless(session('skip_splash'))
    <div class="splash-screen" data-splash-screen role="dialog" aria-modal="true" aria-labelledby="splash-title" tabindex="-1">
        <div class="splash-screen-content">
            <p class="splash-brand">BENJAMIN <strong>VISION 129</strong></p>
            <svg class="splash-logo" viewBox="0 0 540 240" role="img" aria-label="Logo Vision 129 en tracé animé">
                <defs>
                    <path id="splash-logo-tagline-arc" d="M 137 67 Q 270 9 403 67"/>
                    <linearGradient id="splash-logo-stroke" x1="0" x2="1">
                        <stop offset="0" stop-color="#a9d792"/>
                        <stop offset=".52" stop-color="#fff5d5"/>
                        <stop offset="1" stop-color="#78cf91"/>
                    </linearGradient>
                </defs>
                <text class="splash-logo-tagline">
                    <textPath href="#splash-logo-tagline-arc" startOffset="50%" text-anchor="middle">AU SERVICE DU MAHDI (PSL)</textPath>
                </text>
                <path class="splash-logo-line" d="M 38 119 C 100 164 180 198 270 204 C 360 198 440 164 502 119"/>
                <path class="splash-logo-line splash-logo-inner-line" d="M 76 139 C 137 171 207 190 270 191 C 333 190 403 171 464 139"/>
                <text class="splash-logo-word" x="270" y="142" text-anchor="middle">VISION 129</text>
                <path class="splash-logo-line splash-logo-tip" d="M 249 187 L 270 214 L 291 187"/>
            </svg>
            <h1 id="splash-title">Ensemble, au service de <em>Seydina Limamou Laye</em></h1>
            <ul class="splash-values" aria-label="Les valeurs de Benjamin Vision 129">
                <li><span class="splash-value-mark" aria-hidden="true">✦</span><span>Vivre notre foi</span></li>
                <li><span class="splash-value-mark" aria-hidden="true">✦</span><span>Servir ensemble</span></li>
                <li><span class="splash-value-mark" aria-hidden="true">✦</span><span>Transmettre nos valeurs</span></li>
                <li><span class="splash-value-mark" aria-hidden="true">✦</span><span>Rassembler la communauté</span></li>
            </ul>
            <button class="splash-enter" type="button" data-splash-enter>
                Entrer sur le site <span aria-hidden="true">↗</span>
            </button>
            <p class="splash-timer">
                Accès automatique dans <strong data-splash-countdown>30</strong> secondes
            </p>
            <div class="splash-progress" aria-hidden="true"><span></span></div>
            <p class="splash-hint">Touchez l’écran pour continuer</p>
        </div>
    </div>
    @endunless

    @php($isAdministrator = auth()->check() && auth()->user()->is_admin)
    @php($isMember = session()->has('member_id'))
    <section class="hero" aria-label="Mausolée de Seydina Limamou Laye en arrière-plan">
        <div class="hero-copy">
            <span class="eyebrow">Association layenne · Engagement · Transmission</span>
            <h1>
                <span class="hero-word">Ensemble,</span>
                <span class="hero-word">au</span>
                <span class="hero-word">service</span>
                <span class="hero-word">de</span>
                <em><span class="hero-word">Seydina</span> <span class="hero-word">Limamou</span> <span class="hero-word">Laye</span></em>
            </h1>
            <p>Benjamin Vision 129 accompagne les grands rendez-vous religieux layènes et fait vivre la solidarité, l’organisation et le service communautaire.</p>
            @if($isAdministrator || !$isMember)
                <div class="actions">
                    @if($isAdministrator)
                        <a class="button" href="{{ route('admin.dashboard') }}">Ouvrir l’administration <span>↗</span></a>
                    @else
                        <a class="button" href="{{ route('events') }}">Découvrir nos événements <span>↗</span></a>
                        <a class="text-link" href="#adhesion">Rejoindre l’association</a>
                    @endif
                </div>
            @endif
        </div>
        <div class="hero-art" aria-hidden="true">
            <div class="art-note">Au service du Mahdi <span>✦</span></div>
        </div>
    </section>

    <section class="ticker" aria-label="Nos valeurs">
        <div class="ticker-track">
            <div class="ticker-group">
                <span>VIVRE NOTRE FOI</span><i>✳</i><span>SERVIR ENSEMBLE</span><i>✳</i>
                <span>TRANSMETTRE NOS VALEURS</span><i>✳</i><span>RASSEMBLER LA COMMUNAUTÉ</span><i>✳</i>
            </div>
            <div class="ticker-group" aria-hidden="true">
                <span>VIVRE NOTRE FOI</span><i>✳</i><span>SERVIR ENSEMBLE</span><i>✳</i>
                <span>TRANSMETTRE NOS VALEURS</span><i>✳</i><span>RASSEMBLER LA COMMUNAUTÉ</span><i>✳</i>
            </div>
        </div>
    </section>

    @if($posts->isNotEmpty())
        <section class="section publication-section" aria-labelledby="publication-section-title">
            <header class="publication-section-heading">
                <h2 class="feed-title" id="publication-section-title">Actualité et infos</h2>
            </header>
            <div class="publication-stream publication-stream-preview">
                @foreach($posts as $post)
                    @include('partials.publication-card', ['post' => $post])
                @endforeach
            </div>
            <a class="publication-view-all" href="{{ route('publications') }}" aria-label="Voir toutes les actualités et publications">
                <span class="publication-view-all-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 19V5m-7 7 7-7 7 7"/>
                    </svg>
                </span>
                <span class="publication-view-all-copy">
                    <strong>Voir toutes les publications</strong>
                    <small>Retrouvez toutes les actualités de l’association</small>
                </span>
            </a>
        </section>
    @endif

    <section class="section home-events-section">
        <div class="section-head">
            <div>
                <span class="eyebrow">À vos agendas</span>
                <h2>Les événements</h2>
                <p>Quelques événements à venir et les moments partagés par l’association.</p>
            </div>
            <div class="section-actions">
                @if(auth()->check() && auth()->user()->is_admin)
                    <a class="button button-secondary" href="{{ route('admin.event.create') }}">+ Ajouter un événement</a>
                @endif
                <a class="text-link" href="{{ route('events') }}">Tous les événements ↗</a>
            </div>
        </div>
        <div class="home-events-grid">
            @forelse($homeEvents as $event)
                @include('partials.event-card', ['event' => $event])
            @empty
                <div class="empty">Aucun événement publié pour le moment.</div>
            @endforelse
        </div>
    </section>

    <section class="values-section" aria-labelledby="values-heading">
        <div class="values-header">
            <h2 id="values-heading">Nos Valeurs</h2>
            <p>Les piliers de Vision 129</p>
        </div>
        <div class="values-grid">
            <article class="value-card">
                <span class="value-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20.8 8.6c0 5.2-8.8 10-8.8 10S3.2 13.8 3.2 8.6A4.6 4.6 0 0 1 12 6.7a4.6 4.6 0 0 1 8.8 1.9Z"/>
                    </svg>
                </span>
                <h3>Service</h3>
                <p>Le service communautaire est au cœur de notre mission. Nous nous engageons à servir notre communauté avec dévouement et sincérité.</p>
            </article>
            <article class="value-card">
                <span class="value-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10 13a5 5 0 0 0 7.1 0l3-3a5 5 0 0 0-7.1-7.1l-1.7 1.7"/>
                        <path d="M14 11a5 5 0 0 0-7.1 0l-3 3A5 5 0 0 0 11 21.1l1.7-1.7"/>
                    </svg>
                </span>
                <h3>Unité</h3>
                <p>L’unité de notre communauté reflète notre force collective. Ensemble, nous partageons les enseignements et soutenons chaque membre.</p>
            </article>
            <article class="value-card">
                <span class="value-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m12 3 2.1 5.4L20 10.5l-5.9 2.1L12 18l-2.1-5.4L4 10.5l5.9-2.1L12 3Z"/>
                        <path d="m19 16 .8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8L19 16Z"/>
                    </svg>
                </span>
                <h3>Spiritualité</h3>
                <p>La spiritualité guide nos actions quotidiennes. Nous cultivons la foi, la paix intérieure et le respect des enseignements de Seydina Limamou Lahi.</p>
            </article>
        </div>
    </section>

    <section class="section about">
        <div class="about-badge">✳</div>
        <div>
            <span class="eyebrow">Notre mission</span>
            <h2>Présents au cœur<br>des grands moments</h2>
            <p>De l’Appel de Seydina Limamou Laye au Niane, du Gamou à la Korité, nous mobilisons les énergies et les talents de l’association pour accueillir, organiser et servir.</p>
            @if(auth()->check() && auth()->user()->is_admin)
                <a class="button outline" href="{{ route('admin.commissions.index') }}">Gérer les commissions <span>↗</span></a>
            @endif
        </div>
        <div class="mission-list">
            <div><span>01</span><b>Organiser</b><small>Des événements préparés avec soin</small></div>
            <div><span>02</span><b>Rassembler</b><small>Une communauté unie et active</small></div>
            <div><span>03</span><b>Servir</b><small>Dans la foi, le respect et le partage</small></div>
        </div>
    </section>

    @if($isAdministrator)
        <section class="join admin-home-panel">
            <div>
                <span class="eyebrow">Espace de pilotage</span>
                <h2>Que souhaitez-vous gérer&nbsp;?</h2>
                <p>Accédez directement aux outils de gestion de l’association.</p>
                <div class="join-actions">
                    <a class="button light" href="{{ route('admin.dashboard') }}">Tableau de bord <span>↗</span></a>
                </div>
            </div>
            <div class="join-steps">
                <a href="{{ route('admin.posts.index') }}"><span>01</span><b>Publications</b><small>Créer et mettre à jour les actualités.</small></a>
                <a href="{{ route('admin.events.index') }}"><span>02</span><b>Événements</b><small>Gérer l’agenda de l’association.</small></a>
                <a href="{{ route('admin.members.index') }}"><span>03</span><b>Membres</b><small>Consulter et gérer le registre.</small></a>
            </div>
        </section>
    @elseif(!$isMember)
        <section class="join" id="adhesion">
            <div>
                <span class="eyebrow">Faites partie de l’aventure</span>
                <h2>Votre énergie<br>compte pour nous.</h2>
                <p>Créez votre compte membre avec vos coordonnées et votre mot de passe. L’accès à votre espace sera activé après validation de votre inscription par l’association.</p>
                <div class="join-actions">
                    <a class="button light" href="{{ route('member.register') }}">S’inscrire <span>↗</span></a>
                    <a class="join-login-link" href="{{ route('member.login') }}">Déjà membre ? Se connecter</a>
                </div>
            </div>
            <div class="join-steps">
                <div><span>01</span><b>Créez votre compte</b><small>Renseignez votre nom, votre téléphone et votre mot de passe.</small></div>
                <div><span>02</span><b>Attendez la validation</b><small>Un administrateur examine votre demande d’adhésion.</small></div>
                <div><span>03</span><b>Accédez à votre espace</b><small>Connectez-vous une fois votre inscription acceptée.</small></div>
            </div>
        </section>
    @endif

    <section class="section contact-section" id="contact">
        <div class="contact-intro">
            <span class="eyebrow">Nous contacter</span>
            <h2>Restons en contact</h2>
            <p>Pour toute question ou pour rejoindre l’association, contactez-nous par e-mail ou par téléphone.</p>
        </div>
        <div class="contact-grid">
            <a class="contact-card" href="mailto:n.paya04@gmail.com">
                <span class="contact-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="5" width="18" height="14" rx="2"/>
                        <path d="m3 7 9 6 9-6"/>
                    </svg>
                </span>
                <span class="contact-label">E-mail</span>
                <strong>n.paya04@gmail.com</strong>
            </a>
            <a class="contact-card" href="tel:+221781916848">
                <span class="contact-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.79a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.29-1.27a2 2 0 0 1 2.11-.45c.89.34 1.83.58 2.79.7A2 2 0 0 1 22 16.92Z"/>
                    </svg>
                </span>
                <span class="contact-label">Président Benjamin Vision 129</span>
                <strong>78 191 68 48</strong>
            </a>
            <a class="contact-card" href="tel:+221789184034">
                <span class="contact-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.79a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.29-1.27a2 2 0 0 1 2.11-.45c.89.34 1.83.58 2.79.7A2 2 0 0 1 22 16.92Z"/>
                    </svg>
                </span>
                <span class="contact-label">Paya Niang</span>
                <strong>78 918 40 34</strong>
            </a>
        </div>
    </section>
@endsection
