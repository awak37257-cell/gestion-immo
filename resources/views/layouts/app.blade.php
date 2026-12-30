<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Tableau de bord') — ImmoSuite</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-body">
    @php
        $user = auth()->user();
        $agence = $user->agence;
        $isAgence = $agence?->type === 'agence';
        $initials = strtoupper(substr($user->name, 0, 1) . (str_contains($user->name, ' ') ? substr(strrchr($user->name, ' '), 1, 1) : ''));
        $navItems = [
            ['url' => '/accueil', 'label' => 'Tableau de bord', 'icon' => 'dashboard'],
        ];
        if ($isAgence) {
            $navItems[] = ['url' => '/proprietaires', 'label' => 'Propriétaires', 'icon' => 'owners'];
        }
        $navItems = array_merge($navItems, [
            ['url' => '/locataires', 'label' => 'Locataires', 'icon' => 'tenants'],
            ['url' => '/biens', 'label' => 'Biens immobiliers', 'icon' => 'building'],
            ['url' => '/contrats', 'label' => 'Contrats', 'icon' => 'contract'],
            ['url' => '/paiements', 'label' => 'Paiements', 'icon' => 'payments'],
            ['url' => '/impayes', 'label' => 'Impayés', 'icon' => 'alert'],
            ['url' => '/reversements', 'label' => 'Reversements', 'icon' => 'payout'],
        ]);
    @endphp

    <aside class="app-sidebar" id="app-sidebar">
        <a class="brand sidebar-brand" href="/accueil">
            <span class="brand-mark">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9.5 21v-6h5v6"/></svg>
            </span>
            <span>ImmoSuite</span>
        </a>

        <nav class="sidebar-nav" aria-label="Navigation principale">
            <span class="nav-label">Espace de travail</span>
            @foreach($navItems as $item)
                <a class="nav-item {{ request()->is(ltrim($item['url'], '/')) ? 'active' : '' }}" href="{{ $item['url'] }}">
                    @if($item['icon'] === 'dashboard')
                        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                    @elseif($item['icon'] === 'owners')
                        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M15 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><path d="m17 11 2 2 4-4"/></svg>
                    @elseif($item['icon'] === 'tenants')
                        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    @elseif($item['icon'] === 'building')
                        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h2M14 7h2M8 11h2M14 11h2M8 15h2M14 15h2M10 21v-3h4v3"/></svg>
                    @elseif($item['icon'] === 'contract')
                        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/><path d="M10 13h6M10 17h4"/></svg>
                    @elseif($item['icon'] === 'alert')
                        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
                    @elseif($item['icon'] === 'payout')
                        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    @else
                        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18"/><path d="M7 15h4"/></svg>
                    @endif
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach

            <span class="nav-label">Compte</span>
            @if($user->role === 'gerant')
                <a class="nav-item {{ request()->is('equipe*') ? 'active' : '' }}" href="{{ route('equipe.index') }}">
                    <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <span>Équipe</span>
                </a>
                <a class="nav-item {{ request()->is('abonnement*') ? 'active' : '' }}" href="{{ route('abonnement.index') }}">
                    <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                    <span>Abonnement</span>
                </a>
                <a class="nav-item {{ request()->is('journal*') ? 'active' : '' }}" href="{{ route('journal.index') }}">
                    <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8v4l3 3"/><circle cx="12" cy="12" r="9"/></svg>
                    <span>Journal d’activité</span>
                </a>
            @endif
            <a class="nav-item {{ request()->is('parametres') ? 'active' : '' }}" href="/parametres">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/></svg>
                <span>Paramètres</span>
            </a>
        </nav>

        <div class="sidebar-foot">
            <div class="sidebar-user">
                <span class="avatar">{{ $initials }}</span>
                <div>
                    <strong>{{ $user->name }}</strong>
                    <small>{{ $agence->nom ?? 'Mon espace' }}</small>
                </div>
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
            <label class="topbar-search">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="search" placeholder="Rechercher dans la page..." aria-label="Rechercher" data-table-search>
                <kbd>/</kbd>
            </label>
            <div class="topbar-actions">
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
                        <small>{{ $agence->nom ?? 'Mon espace' }}</small>
                    </div>
                </div>
            </div>
        </header>

        <main class="app-content">
            @if($agence && $agence->estExpiree())
                <div class="alert alert-error">
                    L'abonnement de {{ $agence->nom }} a expiré{{ $agence->abonne_jusqu_au ? ' le ' . $agence->abonne_jusqu_au->format('d/m/Y') : '' }}. Contactez le super administrateur pour renouveler votre accès.
                </div>
            @endif
            @if(session()->has('impersonateur_id'))
                <div class="alert alert-info">
                    <strong>Mode assistance : {{ $agence->nom }}</strong>
                    <form method="POST" action="{{ route('impersonation.stop') }}">
                        @csrf
                        <button class="btn btn-light btn-sm" type="submit">Revenir à la console</button>
                    </form>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</body>
</html>
