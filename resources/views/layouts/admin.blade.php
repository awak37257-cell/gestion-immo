<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Super administration') — ImmoSuite</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-body">
    @php
        $user = auth()->user();
        $initials = strtoupper(substr($user->name, 0, 1) . (str_contains($user->name, ' ') ? substr(strrchr($user->name, ' '), 1, 1) : ''));
        $onDashboard = request()->is('admin');
        $onOrganisations = request()->is('admin/organisations*');
        $onRequests = request()->is('admin/demandes*');
        $onPayments = request()->is('admin/paiements*');
        $onCreate = request()->is('admin/comptes/*');
        $pending = $pendingRequests;
    @endphp

    <aside class="app-sidebar" id="app-sidebar">
        <a class="brand sidebar-brand" href="/admin">
            <span class="brand-mark">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9.5 21v-6h5v6"/></svg>
            </span>
            <span>ImmoSuite</span>
        </a>

        <nav class="sidebar-nav" aria-label="Administration">
            <span class="nav-label">Administration</span>
            <a class="nav-item {{ $onDashboard ? 'active' : '' }}" href="/admin">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                <span>Vue générale</span>
            </a>
            <a class="nav-item {{ $onOrganisations ? 'active' : '' }}" href="/admin/organisations">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 9h2M13 9h2M9 13h2M13 13h2M10 21v-4h4v4"/></svg>
                <span>Organisations</span>
                @if($lateNav > 0)
                    <em class="warn">{{ $lateNav }}</em>
                @endif
            </a>
            <a class="nav-item {{ $onRequests ? 'active' : '' }}" href="/admin/demandes">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                <span>Demandes</span>
                @if($pending > 0)
                    <em>{{ $pending }}</em>
                @endif
            </a>
            <a class="nav-item {{ $onPayments ? 'active' : '' }}" href="/admin/paiements">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18"/><path d="M7 15h4"/></svg>
                <span>Paiements</span>
            </a>
            <a class="nav-item {{ $onCreate ? 'active' : '' }}" href="/admin/comptes/creer">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                <span>Créer un compte</span>
            </a>
        </nav>

        <div class="sidebar-foot">
            <div class="admin-env">
                <span>ENVIRONNEMENT</span>
                <strong><i></i> Production</strong>
            </div>
            <form method="POST" action="/deconnexion">
                @csrf
                <button class="nav-item logout" type="submit">
                    <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                    <span>Déconnexion</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="sidebar-backdrop" data-sidebar-backdrop></div>

    <div class="app-main-wrap">
        <header class="app-topbar">
            <button class="menu-toggle" type="button" aria-label="Ouvrir le menu" data-sidebar-toggle>
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div>
                <div class="crumbs" style="margin-bottom:0;">ImmoSuite <span>/</span> Administration</div>
                <strong style="font-size:13px;">Console SaaS</strong>
            </div>
            <div class="topbar-actions">
                <label class="topbar-search">
                    <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                    <input type="search" placeholder="Rechercher..." aria-label="Rechercher" data-table-search>
                </label>
                <button class="icon-btn" type="button" aria-label="Notifications">
                    <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
                    <i></i>
                </button>
                <form method="POST" action="/deconnexion" class="topbar-logout">
                    @csrf
                    <button type="submit" aria-label="Déconnexion">
                        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                        <span>Déconnexion</span>
                    </button>
                </form>
                <div class="topbar-user">
                    <span class="avatar">{{ $initials }}</span>
                    <div class="topbar-user-text">
                        <strong>{{ $user->name }}</strong>
                        <small>Super administrateur</small>
                    </div>
                </div>
            </div>
        </header>

        <main class="app-content">
            @yield('content')
        </main>
    </div>
</body>
</html>
