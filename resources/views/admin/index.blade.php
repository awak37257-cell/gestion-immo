@extends('layouts.admin')
@section('title', 'Super administration')
@section('content')
@php
    $maxGrowth = max(1, $growthData->max('value'));
    $totalTypes = max($agencyCount + $ownerCount, 1);
    $agencyWidth = (int) round($agencyCount * 100 / $totalTypes);
@endphp

@if(session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-error">{{ session('error') }}</div>
@endif

<div class="page-head">
    <div>
        <div class="crumbs">ImmoSuite <span>/</span> Administration</div>
        <h1>Vue générale</h1>
        <p>Surveillez la plateforme, les abonnements et les espaces clients.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="/admin/comptes/creer">
            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            Créer un compte
        </a>
    </div>
</div>

<section class="kpi-grid">
    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon indigo">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 9h2M13 9h2M9 13h2M13 13h2M10 21v-4h4v4"/></svg>
            </span>
            <span class="trend up">+{{ $growth }}% / 30j</span>
        </div>
        <strong>{{ $agences->count() }}</strong>
        <small>Organisations</small>
    </article>
    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon emerald">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
            <span class="trend neutral">{{ $agencyCount }} agences</span>
        </div>
        <strong>{{ max($accountsCount - 1, 0) }}</strong>
        <small>Utilisateurs</small>
    </article>
    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon violet">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h2M14 7h2M8 11h2M14 11h2M8 15h2M14 15h2M10 21v-3h4v3"/></svg>
            </span>
            <span class="trend neutral">{{ $tenantCount }} locataires</span>
        </div>
        <strong>{{ $propertyCount }}</strong>
        <small>Biens gérés</small>
    </article>
    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon amber">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </span>
            <span class="trend {{ $expiredCount > 0 ? 'down' : 'neutral' }}">{{ $expiredCount > 0 ? 'À renouveler' : 'À jour' }}</span>
        </div>
        <strong>{{ $expiredCount }}</strong>
        <small>Comptes expirés · {{ $suspendedCount }} suspendu{{ $suspendedCount > 1 ? 's' : '' }}</small>
    </article>
</section>

<section class="card admin-panel overdue-panel" id="abonnements">
    <div class="card-head">
        <div>
            <span>ABONNEMENTS</span>
            <h2>Comptes expirés à relancer <b>{{ $lateCount }} à traiter</b></h2>
        </div>
        <div class="panel-tools">
            <a class="btn btn-light btn-sm" href="/admin/organisations?statut=expire">Voir les expirés</a>
            <a class="btn btn-light btn-sm" href="/admin/organisations">Toutes les organisations</a>
        </div>
    </div>

    @if($comptesEnRetard->isEmpty())
        <div class="overdue-empty">
            <strong>Aucun compte expiré ou suspendu</strong>
            <p>Tous les abonnements des organisations sont à jour.</p>
        </div>
    @else
        <div class="table-wrap" style="margin-top:14px;">
            <table class="data-table">
                <thead>
                    <tr><th>Organisation</th><th>Échéance</th><th>Statut</th><th>Action</th></tr>
                </thead>
                <tbody>
                    @foreach($comptesEnRetard as $agence)
                        @php $jours = $agence->joursRestants(); @endphp
                        <tr>
                            <td>
                                <div class="cell-main">
                                    <span class="cell-badge {{ $agence->etat() === 'suspendu' ? 'amber' : 'sky' }}">{{ strtoupper(substr($agence->nom, 0, 1)) }}</span>
                                    <div>
                                        <span class="cell-title">{{ $agence->nom }}</span>
                                        <span class="cell-sub">{{ $agence->users->first()?->email ?? $agence->telephone }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if($agence->abonne_jusqu_au)
                                    <strong>{{ $agence->abonne_jusqu_au->format('d/m/Y') }}</strong>
                                    <span class="cell-sub">
                                        @if($jours !== null && $jours < 0)
                                            Expiré depuis {{ abs($jours) }} jour{{ abs($jours) > 1 ? 's' : '' }}
                                        @else
                                            Échéance aujourd'hui
                                        @endif
                                    </span>
                                @else
                                    <span class="cell-sub">Aucune échéance définie</span>
                                @endif
                            </td>
                            <td><span class="pill {{ $agence->etatClass() }}">{{ $agence->etatLibelle() }}</span></td>
                            <td>
                                <div class="request-actions">
                                    <a class="btn btn-primary btn-sm" href="/admin/organisations/{{ $agence->id }}#renouveler">Renouveler</a>
                                    <a class="btn btn-light btn-sm" href="/admin/organisations/{{ $agence->id }}">Gérer</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="admin-grid">
    <article class="card">
        <div class="card-head">
            <div>
                <h2>Croissance des organisations</h2>
                <p>Nouvelles organisations sur 12 mois</p>
            </div>
            <span class="pill pill-indigo pill-plain">12 derniers mois</span>
        </div>
        <div class="growth-summary">
            <strong>{{ $agences->count() }}</strong>
            <span><b>+{{ $growth }}%</b> sur les 30 derniers jours</span>
        </div>
        <div class="growth-chart">
            <div class="chart" role="img" aria-label="Croissance des organisations">
                <div class="chart-y"><span>{{ $maxGrowth }}</span><span>{{ (int) ceil($maxGrowth / 2) }}</span><span>0</span></div>
                <div class="chart-area">
                    @foreach($growthData as $point)
                        @php $height = $point['value'] > 0 ? max(8, (int) round($point['value'] * 100 / $maxGrowth)) : 4; @endphp
                        <div class="bar-col">
                            <div class="bar-track"><i class="bar {{ $point['value'] === 0 ? 'zero' : '' }}" style="height: {{ $height }}%"></i></div>
                            <span class="bar-label">{{ $point['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </article>

    <article class="card">
        <div class="card-head">
            <div>
                <h2>Types d'espaces</h2>
                <p>Répartition des organisations</p>
            </div>
        </div>
        <div class="donut-wrap">
            <div class="donut" style="--agency: {{ $agencyWidth }}%">
                <div class="donut-center">
                    <strong>{{ $agencyCount + $ownerCount }}</strong>
                    <small>ESPACES</small>
                </div>
            </div>
            <div class="legend">
                <div class="legend-row">
                    <span><i></i> Agences immobilières</span>
                    <b>{{ $agencyCount }}</b>
                </div>
                <div class="legend-row">
                    <span><i class="alt"></i> Comptes propriétaires</span>
                    <b>{{ $ownerCount }}</b>
                </div>
            </div>
        </div>
    </article>
</section>

<section class="card admin-panel" id="demandes" data-search-scope>
    <div class="card-head">
        <div>
            <span>ENTRÉES PUBLIQUES</span>
            <h2>Demandes d'accès <b>{{ $pendingRequests }} en attente</b></h2>
        </div>
        <div class="panel-tools">
            <a class="btn btn-light btn-sm" href="/admin/demandes">Toutes les demandes</a>
        </div>
    </div>
    <div style="padding: 16px 22px 0;">
        <label class="table-search">
            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" placeholder="Rechercher une demande..." aria-label="Rechercher une demande" data-table-search>
        </label>
    </div>
    @if($accountRequests->isEmpty())
        <div class="platform-empty">
            <div class="empty-icon">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
            </div>
            <strong>Aucune demande reçue</strong>
            <p>Les demandes envoyées depuis la page publique apparaîtront ici.</p>
        </div>
    @else
        <div class="table-wrap" style="margin-top:14px;">
            <table class="data-table" data-filterable-table>
                <thead>
                    <tr><th>Contact</th><th>Organisation</th><th>Type</th><th>Reçue le</th><th>État</th><th>Action</th></tr>
                </thead>
                <tbody>
                    @foreach($accountRequests as $accountRequest)
                        <tr>
                            <td>
                                <div class="cell-main">
                                    <span class="cell-badge">{{ strtoupper(substr($accountRequest->name, 0, 1)) }}</span>
                                    <div>
                                        <span class="cell-title">{{ $accountRequest->name }}</span>
                                        <span class="cell-sub">{{ $accountRequest->email }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $accountRequest->nom_agence }}</td>
                            <td>
                                <span class="pill {{ $accountRequest->type === 'agence' ? 'pill-indigo' : 'pill-green' }}">
                                    {{ $accountRequest->type === 'agence' ? 'Agence' : 'Propriétaire' }}
                                </span>
                            </td>
                            <td>{{ $accountRequest->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                @if($accountRequest->status === 'pending')
                                    <span class="pill pill-amber">En attente</span>
                                @elseif($accountRequest->status === 'approved')
                                    <span class="pill pill-green">Approuvée</span>
                                @else
                                    <span class="pill pill-slate">Refusée</span>
                                @endif
                            </td>
                            <td>
                                @if($accountRequest->status === 'pending')
                                    <div class="request-actions">
                                        <a class="btn btn-primary btn-sm" href="/admin/comptes/creer?demande={{ $accountRequest->id }}">Créer les accès</a>
                                        <form method="POST" action="/admin/demandes/{{ $accountRequest->id }}/rejeter">
                                            @csrf
                                            <button class="btn btn-light btn-sm" type="submit">Refuser</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="muted-action">Traitée</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="card admin-panel" id="organisations" data-search-scope>
    <div class="card-head">
        <div>
            <span>ESPACES CLIENTS</span>
            <h2>Organisations récentes</h2>
        </div>
        <div class="panel-tools">
            <label class="table-search">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="search" placeholder="Rechercher une organisation" aria-label="Rechercher une organisation" data-table-search>
            </label>
            <a class="btn btn-light btn-sm" href="/admin/organisations">Tout voir</a>
            <a class="btn btn-light btn-sm" href="/admin/comptes/creer">Ajouter</a>
        </div>
    </div>
    @if($agences->isEmpty())
        <div class="platform-empty">
            <div class="empty-icon">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 9h2M13 9h2M9 13h2M13 13h2M10 21v-4h4v4"/></svg>
            </div>
            <strong>Aucune organisation pour le moment</strong>
            <p>Créez le premier accès agence ou propriétaire.</p>
            <a class="btn btn-primary btn-sm" href="/admin/comptes/creer">Créer un compte</a>
        </div>
    @else
        <div class="table-wrap" style="margin-top:14px;">
            <table class="data-table" data-filterable-table>
                <thead>
                    <tr><th>Organisation</th><th>Type</th><th>Utilisateurs</th><th>Propriétaires</th><th>Locataires</th><th>Abonnement</th><th>État</th><th>Action</th></tr>
                </thead>
                <tbody>
                    @foreach($agences as $agence)
                        <tr>
                            <td>
                                <div class="cell-main">
                                    <span class="cell-badge {{ $agence->type === 'agence' ? 'sky' : 'emerald' }}">{{ strtoupper(substr($agence->nom, 0, 1)) }}</span>
                                    <div>
                                        <span class="cell-title">{{ $agence->nom }}</span>
                                        <span class="cell-sub">{{ $agence->telephone }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="pill {{ $agence->type === 'agence' ? 'pill-indigo' : 'pill-green' }}">
                                    {{ $agence->type === 'agence' ? 'Agence' : 'Propriétaire' }}
                                </span>
                            </td>
                            <td>{{ $agence->users_count }}</td>
                            <td>{{ $agence->proprietaires_count }}</td>
                            <td>{{ $agence->locataires_count }}</td>
                            <td>{{ $agence->abonne_jusqu_au?->format('d/m/Y') ?? '—' }}</td>
                            <td><span class="pill {{ $agence->etatClass() }}">{{ $agence->etatLibelle() }}</span></td>
                            <td><a class="btn btn-light btn-sm" href="/admin/organisations/{{ $agence->id }}">Gérer</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
