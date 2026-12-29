@extends('layouts.app')
@section('title', 'Suivi des impayés')
@section('content')
<div class="page-head">
    <div>
        <div class="crumbs">ImmoSuite <span>/</span> Suivi des impayés</div>
        <h1>Suivi des impayés</h1>
        <p>Identifiez les loyers exigibles, en retard ou impayés selon l'échéance de chaque bail.</p>
    </div>
    <form method="GET" action="{{ route('impayes.index') }}" class="page-actions" style="display:flex;gap:8px;align-items:center;">
        <input type="month" name="mois" value="{{ $mois }}" aria-label="Mois de référence" style="height:40px;padding:0 12px;border:1px solid var(--line);border-radius:10px;background:var(--surface);">
        <button class="btn btn-light" type="submit">Filtrer</button>
        <a class="btn btn-primary" href="/paiements/creer">Encaisser un loyer</a>
    </form>
</div>

@if(session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
@endif

@if($errors->any())
    <div class="alert alert-error">
        @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
    </div>
@endif

<div class="kpi-grid">
    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon amber">!</span>
            <span class="trend neutral">Baux en retard</span>
        </div>
        <strong>{{ $enRetard }}</strong>
        <small>Contrats avec arriérés</small>
    </article>

    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon indigo">CFA</span>
            <span class="trend neutral">Arriérés cumulés</span>
        </div>
        <strong>{{ number_format($totalRetard, 0, ',', ' ') }} FCFA</strong>
        <small>Total en retard</small>
    </article>

    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon violet">M</span>
            <span class="trend neutral">{{ \Illuminate\Support\Carbon::parse($mois.'-01')->translatedFormat('F Y') }}</span>
        </div>
        <strong>{{ number_format($totalMois, 0, ',', ' ') }} FCFA</strong>
        <small>Reste à encaisser ce mois</small>
    </article>
</div>

@if($reprises->isNotEmpty())
    <div class="alert alert-info" style="margin-bottom:16px;">
        <strong>{{ $reprises->count() }} bail(s) sans mois de reprise défini.</strong>
        <span>Modifiez ces contrats pour définir le « Premier mois suivi » afin d'activer le suivi des arriérés.</span>
    </div>
@endif

<section class="card data-card">
    <div class="table-tools">
        <label class="table-search">
            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" placeholder="Rechercher un locataire ou un bien..." data-table-search>
        </label>
        <span class="table-count" data-table-count>{{ $lignes->count() }} {{ $lignes->count() > 1 ? 'baux' : 'bail' }}</span>
    </div>

    @if($lignes->isEmpty())
        <div class="empty-state">
            <h3>Aucun bail suivi pour cette période</h3>
            <p>Créez un contrat de bail ou définissez son premier mois de suivi.</p>
            <a class="btn btn-primary" href="/contrats">Voir les contrats</a>
        </div>
    @else
        <div class="table-wrap">
            <table class="data-table" data-filterable-table>
                <thead>
                    <tr>
                        <th>Locataire / Bien</th>
                        <th>Dû ce mois</th>
                        <th>Payé ce mois</th>
                        <th>Reste ce mois</th>
                        <th>Arriérés totaux</th>
                        <th>Impayé depuis</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($lignes as $ligne)
                        @php
                            $bail = $ligne['bail'];
                            $courant = $ligne['courant'];
                            $ancien = $ligne['ancien'];
                            $etat = $courant['etat'] ?? ($ligne['arrieres'] > 0 ? 'En retard' : 'Soldé');
                            $pill = match ($etat) {
                                'Soldé' => 'pill-green',
                                'En retard' => 'pill-rose',
                                'Exigible aujourd’hui' => 'pill-amber',
                                default => 'pill-indigo',
                            };
                            $moisEncaissement = $ancien['mois'] ?? ($courant['mois'] ?? $mois);
                            $montantSuggere = $ancien['solde'] ?? ($courant['solde'] ?? $bail->loyer);
                        @endphp
                        <tr>
                            <td>
                                <div class="cell-main">
                                    <span class="cell-badge amber">{{ strtoupper(substr($bail->locataire->nom ?? 'L', 0, 1)) }}</span>
                                    <div>
                                        <span class="cell-title">{{ $bail->locataire->nom ?? '—' }}</span>
                                        <span class="cell-sub">{{ $bail->bien->libelle ?? '—' }} · Échéance le {{ $bail->jour_echeance }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $courant ? number_format($courant['du'], 0, ',', ' ') . ' FCFA' : '—' }}</td>
                            <td>{{ $courant ? number_format($courant['paye'], 0, ',', ' ') . ' FCFA' : '—' }}</td>
                            <td><strong>{{ $courant ? number_format($courant['solde'], 0, ',', ' ') . ' FCFA' : '—' }}</strong></td>
                            <td>
                                @if($ligne['arrieres'] > 0)
                                    <strong style="color:#be123c;">{{ number_format($ligne['arrieres'], 0, ',', ' ') }} FCFA</strong>
                                @else
                                    0 FCFA
                                @endif
                            </td>
                            <td>
                                @if($ancien)
                                    {{ $ancien['echeance']->format('d/m/Y') }}
                                    <span class="cell-sub">{{ $ancien['retard'] }} j de retard</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td><span class="pill {{ $pill }}">{{ $etat }}</span></td>
                            <td>
                                @if(($courant['solde'] ?? 0) > 0 || $ligne['arrieres'] > 0)
                                    <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                        <a class="btn btn-primary btn-sm" href="/paiements/creer?bail_id={{ $bail->id }}&mois={{ $moisEncaissement }}&montant={{ $montantSuggere }}">Encaisser</a>
                                        <form method="POST" action="{{ route('impayes.rappeler', $bail->id) }}">
                                            @csrf
                                            <input type="hidden" name="mois" value="{{ $mois }}">
                                            <input type="hidden" name="canal" value="whatsapp">
                                            <button class="btn btn-light btn-sm" type="submit">WhatsApp</button>
                                        </form>
                                        <form method="POST" action="{{ route('impayes.rappeler', $bail->id) }}">
                                            @csrf
                                            <input type="hidden" name="mois" value="{{ $mois }}">
                                            <input type="hidden" name="canal" value="sms">
                                            <button class="btn btn-light btn-sm" type="submit">SMS</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="cell-sub">À jour</span>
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
