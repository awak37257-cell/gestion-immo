@extends('layouts.admin')
@section('title', 'Paiements des abonnements')
@section('content')
<div class="page-head">
    <div>
        <div class="crumbs">ImmoSuite <span>/</span> Administration <span>/</span> Paiements</div>
        <h1>Paiements des abonnements</h1>
        <p>Historique global des encaissements et renouvellements d'organisations.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-light" href="/admin/organisations">Voir les organisations</a>
    </div>
</div>

<section class="kpi-grid kpi-grid-3">
    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon indigo">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18"/><path d="M7 15h4"/></svg>
            </span>
            <span class="trend neutral">Total</span>
        </div>
        <strong>{{ number_format($totalPaye, 0, ',', ' ') }}</strong>
        <small>FCFA encaissés</small>
    </article>
    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon emerald">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l6-6 4 4 8-8"/><path d="M14 7h7v7"/></svg>
            </span>
            <span class="trend up">Ce mois</span>
        </div>
        <strong>{{ number_format($totalMois, 0, ',', ' ') }}</strong>
        <small>FCFA sur {{ now()->locale('fr')->translatedFormat('F Y') }}</small>
    </article>
    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon violet">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3h10v18l-5-3-5 3z"/></svg>
            </span>
            <span class="trend neutral">Historique</span>
        </div>
        <strong>{{ $paiements->count() }}</strong>
        <small>Paiements enregistrés</small>
    </article>
</section>

<section class="card admin-panel" data-search-scope>
    <div class="card-head">
        <div>
            <span>ENCAISSEMENTS</span>
            <h2>Historique des paiements <b>{{ $paiements->count() }}</b></h2>
        </div>
        <div class="panel-tools">
            <label class="table-search">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="search" placeholder="Rechercher un paiement" aria-label="Rechercher un paiement" data-table-search>
            </label>
        </div>
    </div>

    @if($paiements->isEmpty())
        <div class="platform-empty">
            <div class="empty-icon">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18"/><path d="M7 15h4"/></svg>
            </div>
            <strong>Aucun paiement enregistré</strong>
            <p>Les renouvellements effectués depuis la fiche d'une organisation apparaîtront ici.</p>
            <a class="btn btn-primary btn-sm" href="/admin/organisations">Gérer les organisations</a>
        </div>
    @else
        <div class="table-wrap" style="margin-top:14px;">
            <table class="data-table" data-filterable-table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Organisation</th>
                        <th>Période couverte</th>
                        <th>Durée</th>
                        <th>Montant</th>
                        <th>Mode</th>
                        <th>Enregistré par</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($paiements as $paiement)
                        <tr>
                            <td><strong>{{ $paiement->paye_le->format('d/m/Y') }}</strong></td>
                            <td>
                                <div class="cell-main">
                                    <span class="cell-badge">{{ strtoupper(substr($paiement->agence?->nom ?? '?', 0, 1)) }}</span>
                                    <div>
                                        <a class="cell-title" href="/admin/organisations/{{ $paiement->agence_id }}">{{ $paiement->agence?->nom ?? 'Organisation supprimée' }}</a>
                                        <span class="cell-sub">{{ $paiement->note ?: 'Renouvellement d\'abonnement' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $paiement->periode_debut->format('d/m/Y') }} → {{ $paiement->periode_fin->format('d/m/Y') }}</td>
                            <td>{{ $paiement->duree_mois }} mois</td>
                            <td><strong>{{ number_format($paiement->montant, 0, ',', ' ') }} FCFA</strong></td>
                            <td><span class="pill pill-slate pill-plain">{{ $paiement->modeLibelle() }}</span></td>
                            <td>{{ $paiement->auteur?->name ?? 'Administrateur' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
