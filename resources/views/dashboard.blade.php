@extends('layouts.app')
@section('title', 'Tableau de bord')
@section('content')
<div class="page-head">
    <div>
        <div class="crumbs">ImmoSuite <span>/</span> Tableau de bord</div>
        <h1>Bonjour, {{ explode(' ', auth()->user()->name)[0] }}</h1>
        <p>Voici l'état de votre portefeuille immobilier aujourd'hui.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-light" href="/paiements">Voir les paiements</a>
        <a class="btn btn-primary" href="/biens#bien-form">
            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            Nouveau bien
        </a>
    </div>
</div>

<div class="kpi-grid">
    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon indigo">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h2M14 7h2M8 11h2M14 11h2M8 15h2M14 15h2M10 21v-3h4v3"/></svg>
            </span>
            <span class="trend up">+8% ce mois</span>
        </div>
        <strong>{{ $biens }}</strong>
        <small>Biens immobiliers</small>
    </article>

    @if(!$isOwner)
        <article class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-icon emerald">
                    <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M15 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><path d="m17 11 2 2 4-4"/></svg>
                </span>
                <span class="trend up">+3% ce mois</span>
            </div>
            <strong>{{ $proprietaires }}</strong>
            <small>Propriétaires</small>
        </article>
    @endif

    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon amber">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
            <span class="trend up">+5% ce mois</span>
        </div>
        <strong>{{ $locataires }}</strong>
        <small>Locataires actifs</small>
    </article>

    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon violet">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/><path d="M10 13h6M10 17h4"/></svg>
            </span>
            <span class="trend neutral">{{ $paiements }} paiements</span>
        </div>
        <strong>{{ $baux }}</strong>
        <small>Contrats en cours</small>
    </article>
</div>

<div class="dash-grid">
    <section class="card">
        <div class="card-head">
            <div>
                <h2>Évolution des loyers</h2>
                <p>Encaissements mensuels sur l'année</p>
            </div>
            <select aria-label="Période">
                <option>Cette année</option>
            </select>
        </div>
        <div class="chart-body">
            <div class="chart-summary">
                <strong>18 450 000 <small>FCFA</small></strong>
                <span class="trend up">+12,5% vs. année précédente</span>
            </div>
            <div class="chart" role="img" aria-label="Graphique des encaissements mensuels">
                <div class="chart-y"><span>20M</span><span>15M</span><span>10M</span><span>5M</span><span>0</span></div>
                <div class="chart-area">
                    @foreach([['Jan', 42], ['Fév', 52], ['Mar', 48], ['Avr', 62], ['Mai', 58], ['Jun', 70], ['Jul', 66], ['Aoû', 82], ['Sep', 76], ['Oct', 88], ['Nov', 79], ['Déc', 94]] as [$month, $height])
                        <div class="bar-col">
                            <div class="bar-track"><i class="bar" style="height: {{ $height }}%"></i></div>
                            <span class="bar-label">{{ $month }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <div>
                <h2>Activité récente</h2>
                <p>Derniers mouvements</p>
            </div>
            <a class="card-link" href="/paiements">Voir tout</a>
        </div>
        <div class="activity-body">
            @forelse($recentBaux as $bail)
                <div class="activity-item">
                    <div class="activity-icon">
                        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 10-11"/></svg>
                    </div>
                    <div>
                        <strong>Nouveau contrat actif</strong>
                        <p>{{ $bail->bien->libelle ?? 'Bien immobilier' }}</p>
                    </div>
                    <time>{{ $bail->created_at->diffForHumans() }}</time>
                </div>
            @empty
                <div class="empty-activity">
                    <div class="empty-icon">
                        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/><path d="M10 13h6M10 17h4"/></svg>
                    </div>
                    <strong>Aucune activité pour le moment</strong>
                    <p>Vos prochains contrats apparaîtront ici.</p>
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
