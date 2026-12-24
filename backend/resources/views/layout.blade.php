<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Benjamin Vision 129')</title>
    <link rel="stylesheet" href="{{ asset('assets/css/site.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/modern.css') }}">
</head>
<body>
    @php
        $isAdmin = auth()->check() && auth()->user()->is_admin;
        $newApplicationCount = $isAdmin
            ? \App\Models\MembershipApplication::where('status', 'nouvelle')->count()
            : 0;
        $isMember = session()->has('member_id');
        $currentMember = $isMember ? \App\Models\Member::find(session('member_id')) : null;
        $currentProfileName = $isAdmin
            ? auth()->user()->name
            : trim(($currentMember?->first_name ?? '').' '.($currentMember?->last_name ?? ''));
        $currentProfilePhoto = $isAdmin
            ? auth()->user()->profile_photo_path
            : $currentMember?->profile_photo_path;
        $isAdminLoginPage = request()->routeIs('admin.login', 'admin.login.submit') || request()->is('admin/connexion');
    @endphp
    <header class="top">
        <a class="brand" href="{{ route('home') }}">
            @include('partials.brand-logo-svg')
            <span>BENJAMIN <b>VISION 129</b><small>Au service du Mahdi (PSL)</small></span>
        </a>
        <button class="menu-toggle" aria-label="Ouvrir le menu" aria-expanded="false"
            onclick="document.querySelector('.nav').classList.toggle('open'); this.setAttribute('aria-expanded', document.querySelector('.nav').classList.contains('open'))">☰</button>
        <nav class="nav {{ $isAdmin ? 'admin-header-nav' : '' }}" aria-label="Navigation principale">
            @if($isAdmin)
                <a href="{{ route('home') }}">Accueil</a>
                <a @class(['is-active' => request()->routeIs('admin.events.*', 'admin.event.*')]) href="{{ route('admin.events.index') }}">Événements</a>
                <a @class(['is-active' => request()->routeIs('admin.members.*', 'admin.member.*')]) href="{{ route('admin.members.index') }}">Membres</a>
                <a @class(['is-active' => request()->routeIs('admin.applications.*', 'admin.application.*')]) href="{{ route('admin.applications.index') }}">
                    Demandes
                    @if($newApplicationCount > 0)
                        <span class="admin-nav-count" aria-label="{{ $newApplicationCount }} demandes en attente">({{ $newApplicationCount }})</span>
                    @endif
                </a>
                <a @class(['is-active' => request()->routeIs('admin.posts.*', 'admin.post.*')]) href="{{ route('admin.posts.index') }}">Publications</a>
                <a @class(['is-active' => request()->routeIs('admin.commissions.*', 'admin.commission.*')]) href="{{ route('admin.commissions.index') }}">Commissions</a>
                <a @class(['is-active' => request()->routeIs('admin.followups.*')]) href="{{ route('admin.followups.index') }}">Suivis</a>
                <a @class(['is-active' => request()->routeIs('admin.users.*')]) href="{{ route('admin.users.index') }}">Administrateurs</a>
                <div class="nav-profile-group">
                    @include('partials.profile-avatar', ['profileName' => $currentProfileName, 'photoPath' => $currentProfilePhoto, 'sizeClass' => 'profile-avatar-header'])
                    <a @class(['nav-profile-link', 'is-active' => request()->routeIs('admin.profile.*')]) href="{{ route('admin.profile.edit') }}">Mon profil</a>
                </div>
                <form class="nav-logout" method="post" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit">Déconnexion</button>
                </form>
            @elseif($isAdminLoginPage)
                <a href="{{ route('home') }}">Accueil</a>
            @else
                <a href="{{ route('home') }}">Accueil</a>
                <a href="{{ route('events') }}">Événements</a>
                @if($isMember)
                    <div class="nav-profile-group">
                        @include('partials.profile-avatar', ['profileName' => $currentProfileName, 'photoPath' => $currentProfilePhoto, 'sizeClass' => 'profile-avatar-header'])
                        <a @class(['nav-profile-link', 'is-active' => request()->routeIs('member.profile.*')]) href="{{ route('member.profile.edit') }}">Mon profil</a>
                    </div>
                    <form class="nav-logout" method="post" action="{{ route('member.logout') }}">
                        @csrf
                        <button type="submit">Déconnexion</button>
                    </form>
                @else
                    <a href="{{ route('member.login') }}">Se connecter</a>
                    <a class="join-link" href="{{ route('home') }}#adhesion">Devenir membre</a>
                @endif
            @endif
        </nav>
    </header>

    <main>
        @if($isAdmin && session('admin_success'))
            <div class="notice" role="status">{{ session('admin_success') }}</div>
        @elseif(session('membership_notice'))
            <div class="notice approval-status" data-auto-dismiss-notice role="status" aria-live="polite">
                {{ session('membership_notice') }}
            </div>
        @elseif(session('success') && !request()->routeIs('member.registration.confirmation'))
            <div class="notice" role="status">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="notice error" role="alert">{{ $errors->first() }}</div>
        @endif

        @if(!request()->routeIs('home', 'member.registration.confirmation'))
            @php
                $backUrl = match (true) {
                    request()->routeIs('admin.login', 'admin.login.submit') || request()->is('admin/connexion') => route('member.login'),
                    request()->routeIs('admin.member.create', 'admin.member.edit') => route('admin.members.index'),
                    request()->routeIs('admin.commission.create', 'admin.commission.edit', 'admin.commission.confirm-delete') => route('admin.commissions.index'),
                    request()->routeIs('admin.followups.edit') => route('admin.followups.index'),
                    request()->routeIs('admin.event.create', 'admin.event.edit') => route('admin.events.index'),
                    request()->routeIs('admin.member.*', 'admin.members.*', 'admin.event.*', 'admin.events.*', 'admin.application.*', 'admin.applications.*', 'admin.post.*', 'admin.posts.*', 'admin.commission.*', 'admin.commissions.*') => route('admin.dashboard'),
                    request()->routeIs('admin.dashboard') => route('home'),
                    request()->routeIs('admin.*') => route('admin.dashboard'),
                    request()->routeIs('member.password.*') => route('home'),
                    request()->routeIs('member.dashboard', 'member.login', 'member.profile.*') => route('home'),
                    request()->routeIs('member.*') => route('home'),
                    default => route('home'),
                };
            @endphp
            <div class="page-back"><a href="{{ $backUrl }}"><span aria-hidden="true">←</span> Retour</a></div>
        @endif

        @yield('content')
    </main>

    @if(!request()->routeIs('member.registration.confirmation'))
    <footer class="site-footer">
        <div class="footer-brand">
            <a class="footer-brand-link" href="{{ route('home') }}">
                @include('partials.brand-logo-svg')
                <span><strong>BENJAMIN VISION 129</strong><small>Au service du Mahdi (PSL)</small></span>
            </a>
        </div>
        @if($isAdmin)
            <nav class="footer-links" aria-label="Liens d’administration">
                <h2>Administration</h2>
                <a href="{{ route('home') }}">Accueil</a>
                <a href="{{ route('home') }}#contact">Contact</a>
                <a href="{{ route('admin.dashboard') }}">Tableau de bord</a>
                <a href="{{ route('admin.events.index') }}">Événements</a>
                <a href="{{ route('admin.members.index') }}">Membres</a>
                <a href="{{ route('admin.applications.index') }}">Demandes</a>
                <a href="{{ route('admin.posts.index') }}">Publications</a>
                <a href="{{ route('admin.commissions.index') }}">Commissions</a>
                <a href="{{ route('admin.followups.index') }}">Suivis</a>
                <a href="{{ route('admin.users.index') }}">Administrateurs</a>
                <a href="{{ route('admin.profile.edit') }}">Mon profil</a>
            </nav>
        @elseif($isMember)
            <nav class="footer-links" aria-label="Liens membre">
                <h2>Navigation</h2>
                <a href="{{ route('home') }}">Accueil</a>
                <a href="{{ route('events') }}">Événements</a>
                <a href="{{ route('home') }}#contact">Contact</a>
                <a href="{{ route('member.profile.edit') }}">Mon profil</a>
            </nav>
        @else
            <nav class="footer-links" aria-label="Liens visiteurs">
                <h2>Navigation</h2>
                <a href="{{ route('home') }}">Accueil</a>
                <a href="{{ route('events') }}">Événements</a>
                <a href="{{ route('home') }}#contact">Contact</a>
                <a href="{{ route('member.login') }}">Connexion membre</a>
                <a href="{{ route('member.register') }}">Devenir membre</a>
                <a href="{{ route('admin.login') }}">Espace administration</a>
            </nav>
        @endif
        <div class="footer-contact">
            <h2>Contact</h2>
            <a href="mailto:n.paya04@gmail.com">n.paya04@gmail.com</a>
            <a href="tel:+221781916848"><span>Président Benjamin Vision 129</span>78 191 68 48</a>
            <a href="tel:+221789184034"><span>Paya Niang</span>78 918 40 34</a>
        </div>
        <div class="footer-bottom">
            <small>© {{ date('Y') }} Benjamin Vision 129</small>
        </div>
    </footer>
    @endif
    <dialog class="profile-photo-dialog" id="profile-photo-dialog" aria-label="Photo de profil agrandie">
        <button class="profile-photo-dialog-close" type="button" aria-label="Fermer">×</button>
        <img alt="">
    </dialog>
    <script src="{{ asset('assets/js/site.js') }}?v={{ filemtime(public_path('assets/js/site.js')) }}" defer></script>
</body>
</html>
