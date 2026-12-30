@extends('layouts.app')
@section('title', 'Abonnement & Formules')
@section('content')
<div class="page-head">
    <div>
        <div class="crumbs">ImmoSuite <span>/</span> Abonnement</div>
        <h1>Abonnement &amp; Formules</h1>
        <p>Gérez votre formule, vos quotas et renouvelez en ligne par Wave, Orange Money ou MTN Money.</p>
    </div>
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
            <span class="kpi-icon indigo">PLAN</span>
            <span class="pill {{ $agence->etatClass() }}">{{ $agence->etatLibelle() }}</span>
        </div>
        <strong>{{ $formuleActuelle['nom'] }}</strong>
        <small>Expire le {{ $agence->abonne_jusqu_au?->format('d/m/Y') ?? '—' }}</small>
    </article>

    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon emerald">BIENS</span>
            <span class="trend neutral">Quota biens</span>
        </div>
        <strong>{{ $nbBiens }} / {{ $formuleActuelle['max_biens'] ?? 'Illimité' }}</strong>
        <small>Biens immobiliers utilisés</small>
    </article>

    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon amber">ÉQUIPE</span>
            <span class="trend neutral">Quota utilisateurs</span>
        </div>
        <strong>{{ $nbUtilisateurs }} / {{ $formuleActuelle['max_utilisateurs'] ?? 'Illimité' }}</strong>
        <small>Comptes actifs dans l'agence</small>
    </article>
</div>

<section class="card" style="padding:24px;margin-bottom:20px;">
    <h2 style="margin-bottom:6px;">Renouveler ou changer de formule</h2>
    <p style="margin-bottom:18px;color:var(--muted);">Le paiement en ligne prolonge automatiquement votre date d'expiration dès confirmation.</p>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin-bottom:20px;">
        @foreach($formules as $cle => $info)
            <div style="border:1px solid {{ $agence->formule === $cle ? 'var(--brand)' : 'var(--line)' }};border-radius:12px;padding:16px;background:var(--surface);">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                    <strong>{{ $info['nom'] }}</strong>
                    @if($agence->formule === $cle)
                        <span class="pill pill-indigo">Actuelle</span>
                    @endif
                </div>
                <div style="font-size:20px;font-weight:700;margin-bottom:6px;">
                    {{ $info['prix'] > 0 ? number_format($info['prix'], 0, ',', ' ').' FCFA / mois' : 'Gratuit' }}
                </div>
                <p style="font-size:13px;color:var(--muted);margin:0 0 8px;">{{ $info['description'] }}</p>
                <small style="color:var(--muted);">
                    Biens : {{ $info['max_biens'] ?? 'Illimités' }} · Utilisateurs : {{ $info['max_utilisateurs'] ?? 'Illimités' }}
                </small>
            </div>
        @endforeach
    </div>

    <form method="POST" action="{{ route('abonnement.payer') }}" data-subscription-form data-prices='@json(collect($formules)->map->prix)' style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;align-items:end;">
        @csrf
        <div class="field">
            <label for="formule">Formule choisie</label>
            <select id="formule" name="formule" required>
                <option value="standard" @selected(old('formule', $agence->formule === 'pro' ? 'pro' : 'standard') === 'standard')>Standard — 15 000 FCFA / mois</option>
                <option value="pro" @selected(old('formule', $agence->formule) === 'pro')>Pro — 35 000 FCFA / mois</option>
            </select>
        </div>
        <div class="field">
            <label for="duree_mois">Durée</label>
            <select id="duree_mois" name="duree_mois" required>
                <option value="1">1 mois</option>
                <option value="3">3 mois</option>
                <option value="6">6 mois</option>
                <option value="12">12 mois</option>
            </select>
        </div>
        <div class="field">
            <label for="mode">Moyen de paiement</label>
            <select id="mode" name="mode" required>
                @foreach($modes as $cle => $libelle)
                    <option value="{{ $cle }}" @selected(old('mode') === $cle)>{{ $libelle }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <button class="btn btn-primary" type="submit" data-subscription-total>Payer en ligne</button>
        </div>
    </form>
</section>

<section class="card data-card">
    <div class="table-tools">
        <strong>Historique des paiements d'abonnement</strong>
        <span class="table-count">{{ $historique->count() }} {{ $historique->count() > 1 ? 'opérations' : 'opération' }}</span>
    </div>
    @if($historique->isEmpty())
        <div class="empty-state">
            <h3>Aucun paiement enregistré</h3>
            <p>Vos paiements d'abonnement apparaîtront ici.</p>
        </div>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Référence</th><th>Formule</th><th>Montant</th><th>Mode</th><th>Période</th><th>Statut</th></tr>
                </thead>
                <tbody>
                    @foreach($historique as $item)
                        @php
                            $statutPill = match($item->statut) {
                                'valide' => 'pill-green',
                                'en_attente' => 'pill-amber',
                                default => 'pill-rose',
                            };
                            $statutLabel = match($item->statut) {
                                'valide' => 'Validé',
                                'en_attente' => 'En attente',
                                default => 'Échoué',
                            };
                        @endphp
                        <tr>
                            <td>{{ $item->reference ?? '#'.$item->id }}</td>
                            <td>{{ ucfirst($item->formule ?? $agence->formule) }} ({{ $item->duree_mois }} mois)</td>
                            <td><strong>{{ number_format($item->montant, 0, ',', ' ') }} FCFA</strong></td>
                            <td>{{ $item->modeLibelle() }}</td>
                            <td>{{ $item->periode_debut?->format('d/m/Y') }} → {{ $item->periode_fin?->format('d/m/Y') }}</td>
                            <td><span class="pill {{ $statutPill }}">{{ $statutLabel }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
