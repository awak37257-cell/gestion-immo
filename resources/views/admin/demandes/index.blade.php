@extends('layouts.admin')
@section('title', "Demandes d'accès")
@section('content')
@php
    $tabs = [
        'toutes' => 'Toutes',
        'pending' => 'En attente',
        'approved' => 'Approuvées',
        'rejected' => 'Refusées',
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
        <div class="crumbs">ImmoSuite <span>/</span> Administration <span>/</span> Demandes</div>
        <h1>Demandes d'accès</h1>
        <p>Traitez les demandes envoyées depuis la page publique et ouvrez les accès correspondants.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="/admin/comptes/creer">
            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            Créer un compte
        </a>
    </div>
</div>

<nav class="filter-tabs" aria-label="Filtrer les demandes">
    @foreach($tabs as $key => $label)
        <a class="filter-tab {{ $statut === $key ? 'active' : '' }}" href="/admin/demandes{{ $key === 'toutes' ? '' : '?statut=' . $key }}">
            {{ $label }}
            <span>{{ $counts[$key] }}</span>
        </a>
    @endforeach
</nav>

<section class="card admin-panel" data-search-scope>
    <div class="card-head">
        <div>
            <span>ENTRÉES PUBLIQUES</span>
            <h2>{{ $tabs[$statut] }} <b>{{ $accountRequests->count() }}</b></h2>
        </div>
        <div class="panel-tools">
            <label class="table-search">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="search" placeholder="Rechercher une demande" aria-label="Rechercher une demande" data-table-search>
            </label>
        </div>
    </div>

    @if($accountRequests->isEmpty())
        <div class="platform-empty">
            <div class="empty-icon">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
            </div>
            <strong>Aucune demande dans cette vue</strong>
            <p>Les demandes envoyées depuis la page publique apparaîtront ici.</p>
        </div>
    @else
        <div class="table-wrap" style="margin-top:14px;">
            <table class="data-table" data-filterable-table>
                <thead>
                    <tr>
                        <th>Contact</th>
                        <th>Organisation</th>
                        <th>Type</th>
                        <th>Téléphone</th>
                        <th>Message</th>
                        <th>Reçue le</th>
                        <th>État</th>
                        <th>Action</th>
                    </tr>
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
                            <td>{{ $accountRequest->telephone }}</td>
                            <td><span class="cell-sub" style="margin-top:0;max-width:220px;white-space:normal;">{{ $accountRequest->message ?: '—' }}</span></td>
                            <td>{{ $accountRequest->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                @if($accountRequest->status === 'pending')
                                    <span class="pill pill-amber">En attente</span>
                                @elseif($accountRequest->status === 'approved')
                                    <span class="pill pill-green">Approuvée</span>
                                    @if($accountRequest->processed_at)
                                        <span class="cell-sub">{{ $accountRequest->processed_at->format('d/m/Y') }}</span>
                                    @endif
                                @else
                                    <span class="pill pill-slate">Refusée</span>
                                    @if($accountRequest->processed_at)
                                        <span class="cell-sub">{{ $accountRequest->processed_at->format('d/m/Y') }}</span>
                                    @endif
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
                                    <span class="muted-action">Traitée{{ $accountRequest->processor ? ' par ' . $accountRequest->processor->name : '' }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
