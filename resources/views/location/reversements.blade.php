@extends('layouts.app')
@section('title', 'Reversements propriétaires')
@section('content')
<div class="page-head">
    <div>
        <div class="crumbs">ImmoSuite <span>/</span> Reversements</div>
        <h1>Reversements propriétaires</h1>
        <p>Calcul des montants nets à reverser : loyers encaissés moins la commission de gestion.</p>
    </div>
    <form method="GET" action="{{ route('reversements.index') }}" class="page-actions" style="display:flex;gap:8px;align-items:center;">
        <input type="month" name="mois" value="{{ $mois === 'tous' ? '' : $mois }}" aria-label="Mois" style="height:40px;padding:0 12px;border:1px solid var(--line);border-radius:10px;background:var(--surface);">
        <button class="btn btn-light" type="submit">Filtrer le mois</button>
        <a class="btn btn-light" href="{{ route('reversements.index', ['mois' => 'tous']) }}">Tout l'historique</a>
    </form>
</div>

<div class="kpi-grid">
    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon indigo">CFA</span>
            <span class="trend neutral">{{ $mois === 'tous' ? 'Cumul global' : \Illuminate\Support\Carbon::parse($mois.'-01')->translatedFormat('F Y') }}</span>
        </div>
        <strong>{{ number_format($totalBrut, 0, ',', ' ') }} FCFA</strong>
        <small>Loyers encaissés (brut)</small>
    </article>

    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon amber">%</span>
            <span class="trend neutral">Commission agence</span>
        </div>
        <strong>{{ number_format($totalCommission, 0, ',', ' ') }} FCFA</strong>
        <small>Total commissions retenues</small>
    </article>

    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon emerald">NET</span>
            <span class="trend up">À reverser</span>
        </div>
        <strong>{{ number_format($totalNet, 0, ',', ' ') }} FCFA</strong>
        <small>Net propriétaires</small>
    </article>
</div>

<section class="card data-card">
    <div class="table-tools">
        <label class="table-search">
            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" placeholder="Rechercher un propriétaire..." data-table-search>
        </label>
        <span class="table-count" data-table-count>{{ $lignes->count() }} {{ $lignes->count() > 1 ? 'propriétaires' : 'propriétaire' }}</span>
    </div>

    @if($lignes->isEmpty())
        <div class="empty-state">
            <h3>Aucun encaissement sur cette période</h3>
            <p>Enregistrez un paiement de loyer pour calculer les reversements.</p>
            <a class="btn btn-primary" href="/paiements/creer">Encaisser un loyer</a>
        </div>
    @else
        <div class="table-wrap">
            <table class="data-table" data-filterable-table>
                <thead>
                    <tr>
                        <th>Propriétaire</th>
                        <th>Encaissements</th>
                        <th>Taux actuel</th>
                        <th>Loyers encaissés</th>
                        <th>Commission</th>
                        <th>Net à reverser</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($lignes as $ligne)
                        @php $prop = $ligne['proprietaire']; @endphp
                        <tr>
                            <td>
                                <div class="cell-main">
                                    <span class="cell-badge emerald">{{ strtoupper(substr($prop->nom ?? 'P', 0, 1)) }}</span>
                                    <div>
                                        <span class="cell-title">{{ $prop->nom ?? '—' }}</span>
                                        <span class="cell-sub">{{ $prop->telephone ?? '—' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $ligne['nombre'] }}</td>
                            <td>{{ rtrim(rtrim(number_format($prop->taux_commission ?? 0, 2, ',', ' '), '0'), ',') }} %</td>
                            <td>{{ number_format($ligne['brut'], 0, ',', ' ') }} FCFA</td>
                            <td>{{ number_format($ligne['commission'], 0, ',', ' ') }} FCFA</td>
                            <td><strong style="color:#047857;">{{ number_format($ligne['net'], 0, ',', ' ') }} FCFA</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
