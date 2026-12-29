@extends('layouts.admin')
@section('title', 'Organisations')
@section('content')
@php
    $tabs = [
        'tous' => 'Toutes',
        'actif' => 'Actives',
        'expire' => 'Expirées',
        'suspendu' => 'Suspendues',
    ];
@endphp

@if(session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-error">{{ session('error') }}</div>
@endif

<div class="page-head">
    <div>
        <div class="crumbs">ImmoSuite <span>/</span> Administration <span>/</span> Organisations</div>
        <h1>Organisations</h1>
        <p>Suivez les abonnements, relancez les comptes expirés et gérez chaque espace client.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-light" href="{{ route('admin.organisations.export') }}">Exporter CSV</a>
        <a class="btn btn-primary" href="/admin/comptes/creer">
            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            Créer un compte
        </a>
    </div>
</div>

<nav class="filter-tabs" aria-label="Filtrer les organisations">
    @foreach($tabs as $key => $label)
        <a class="filter-tab {{ $statut === $key ? 'active' : '' }}" href="/admin/organisations{{ $key === 'tous' ? '' : '?statut=' . $key }}">
            {{ $label }}
            <span>{{ $counts[$key] }}</span>
        </a>
    @endforeach
</nav>

<section class="card admin-panel" data-search-scope>
    <div class="card-head">
        <div>
            <span>ESPACES CLIENTS</span>
            <h2>{{ $tabs[$statut] }} <b>{{ $agences->count() }}</b></h2>
        </div>
        <div class="panel-tools">
            <label class="table-search">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="search" placeholder="Rechercher une organisation" aria-label="Rechercher une organisation" data-table-search>
            </label>
        </div>
    </div>

    @if($agences->isEmpty())
        <div class="platform-empty">
            <div class="empty-icon">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 9h2M13 9h2M9 13h2M13 13h2M10 21v-4h4v4"/></svg>
            </div>
            <strong>Aucune organisation dans cette vue</strong>
            <p>Changez de filtre ou créez un nouvel espace client.</p>
            <a class="btn btn-primary btn-sm" href="/admin/comptes/creer">Créer un compte</a>
        </div>
    @else
        <div class="table-wrap" style="margin-top:14px;">
            <table class="data-table" data-filterable-table>
                <thead>
                    <tr>
                        <th>Organisation</th>
                        <th>Type</th>
                        <th>Activité</th>
                        <th>Abonnement</th>
                        <th>Paiements</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($agences as $agence)
                        @php $jours = $agence->joursRestants(); @endphp
                        <tr>
                            <td>
                                <div class="cell-main">
                                    <span class="cell-badge {{ $agence->type === 'agence' ? 'sky' : 'emerald' }}">{{ strtoupper(substr($agence->nom, 0, 1)) }}</span>
                                    <div>
                                        <a class="cell-title" href="/admin/organisations/{{ $agence->id }}">{{ $agence->nom }}</a>
                                        <span class="cell-sub">{{ $agence->users->first()?->email ?? $agence->telephone }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="pill {{ $agence->type === 'agence' ? 'pill-indigo' : 'pill-green' }}">
                                    {{ $agence->type === 'agence' ? 'Agence' : 'Propriétaire' }}
                                </span>
                            </td>
                            <td>
                                <span class="cell-sub" style="margin-top:0;">{{ $agence->proprietaires_count }} prop. · {{ $agence->locataires_count }} loc. · {{ $agence->users_count }} util.</span>
                            </td>
                            <td>
                                @if($agence->abonne_jusqu_au)
                                    <strong>{{ $agence->abonne_jusqu_au->format('d/m/Y') }}</strong>
                                    <span class="cell-sub">
                                        @if($jours !== null && $jours < 0)
                                            Expiré depuis {{ abs($jours) }} j
                                        @elseif($jours === 0)
                                            Dernier jour
                                        @else
                                            Dans {{ $jours }} j
                                        @endif
                                    </span>
                                @else
                                    <span class="cell-sub" style="margin-top:0;">Non défini</span>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $agence->paiements_count }}</strong>
                                <span class="cell-sub">{{ number_format((int) ($agence->total_paye ?? 0), 0, ',', ' ') }} FCFA</span>
                            </td>
                            <td><span class="pill {{ $agence->etatClass() }}">{{ $agence->etatLibelle() }}</span></td>
                            <td>
                                <div class="request-actions">
                                    <a class="btn btn-primary btn-sm" href="/admin/organisations/{{ $agence->id }}">Gérer</a>
                                    @if(! $agence->estSuspendue())
                                        <form method="POST" action="/admin/organisations/{{ $agence->id }}/suspendre">
                                            @csrf
                                            <button class="btn btn-light btn-sm" type="submit">Suspendre</button>
                                        </form>
                                    @endif
                                    @if($agence->estExpiree() || $agence->estSuspendue())
                                        <form method="POST" action="/admin/organisations/{{ $agence->id }}/supprimer" onsubmit="return confirm('Supprimer définitivement cette organisation et toutes ses données ?');">
                                            @csrf
                                            <button class="btn btn-danger btn-sm" type="submit">Supprimer</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
