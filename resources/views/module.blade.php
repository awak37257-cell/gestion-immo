@extends('layouts.app')
@section('title', $title)
@section('content')
@php
    $descriptions = [
        'proprietaires' => "Suivez les propriétaires rattachés à votre agence.",
        'locataires' => "Retrouvez les locataires et leurs coordonnées.",
        'biens' => "Centralisez votre portefeuille de biens immobiliers.",
        'contrats' => "Suivez les baux en cours et leurs échéances.",
        'paiements' => "Consultez les loyers encaissés et leur mode de règlement.",
    ];
    $modes = [
        'wave' => 'Wave',
        'orange_money' => 'Orange Money',
        'mtn_money' => 'MTN Money',
        'especes' => 'Espèces',
    ];
@endphp

<div class="page-head">
    <div>
        <div class="crumbs">ImmoSuite <span>/</span> {{ $title }}</div>
        <h1>{{ $title }}</h1>
        <p>{{ $descriptions[$module] ?? 'Gérez les informations de votre portefeuille.' }}</p>
    </div>
    @if($module === 'biens')
        <div class="page-actions">
            <a class="btn btn-primary" href="#bien-form">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                Ajouter un bien
            </a>
        </div>
    @endif
</div>

@if(session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
@endif

@if($module === 'biens')
    <section class="card add-card" id="bien-form">
        <h3>Nouveau bien</h3>
        <form method="POST" action="/biens" class="bien-form">
            @csrf
            <div class="field">
                <label for="libelle">Nom du bien</label>
                <input id="libelle" name="libelle" required placeholder="Ex. Appartement Cocody" value="{{ old('libelle') }}">
            </div>
            <div class="field">
                <label for="quartier">Quartier</label>
                <input id="quartier" name="quartier" required placeholder="Ex. Cocody" value="{{ old('quartier') }}">
            </div>
            <div class="field">
                <label for="loyer">Loyer mensuel (FCFA)</label>
                <input id="loyer" type="number" name="loyer" required min="0" placeholder="0" value="{{ old('loyer') }}">
            </div>
            @if(auth()->user()->agence->type === 'agence')
                <div class="field">
                    <label for="proprietaire_id">Propriétaire</label>
                    <select id="proprietaire_id" name="proprietaire_id" required>
                        @foreach(auth()->user()->agence->proprietaires as $proprietaire)
                            <option value="{{ $proprietaire->id }}">{{ $proprietaire->nom }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <button class="btn btn-primary" type="submit">Ajouter le bien</button>
        </form>
    </section>
@endif

<section class="card data-card">
    <div class="table-tools">
        <label class="table-search">
            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" placeholder="Rechercher..." aria-label="Rechercher dans {{ strtolower($title) }}" data-table-search>
        </label>
        <span class="table-count" data-table-count>{{ $rows->count() }} {{ $rows->count() > 1 ? 'éléments' : 'élément' }}</span>
    </div>

    @if($rows->isEmpty())
        <div class="empty-state">
            <div class="empty-icon">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9.5 21v-6h5v6"/></svg>
            </div>
            <h3>Aucun élément pour le moment</h3>
            <p>Commencez par ajouter votre premier élément à cette section.</p>
            @if($module === 'biens')
                <a class="btn btn-primary" href="#bien-form">Ajouter un bien</a>
            @endif
        </div>
    @else
        <div class="table-wrap">
            <table class="data-table" data-filterable-table>
                @if($module === 'biens')
                    <thead>
                        <tr><th>Bien</th><th>Quartier</th><th>Loyer mensuel</th><th>Statut</th><th>Ajouté le</th></tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $row)
                            <tr>
                                <td>
                                    <div class="cell-main">
                                        <span class="cell-badge"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h2M14 7h2M8 11h2M14 11h2M8 15h2M14 15h2M10 21v-3h4v3"/></svg></span>
                                        <div>
                                            <span class="cell-title">{{ $row->libelle }}</span>
                                            <span class="cell-sub">{{ $row->proprietaire->nom ?? '—' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $row->quartier }}</td>
                                <td><strong>{{ number_format($row->loyer, 0, ',', ' ') }} FCFA</strong></td>
                                <td><span class="pill pill-green">Actif</span></td>
                                <td>{{ $row->created_at->format('d/m/Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                @elseif($module === 'proprietaires')
                    <thead>
                        <tr><th>Propriétaire</th><th>Téléphone</th><th>Commission</th><th>Depuis</th><th>Statut</th></tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $row)
                            <tr>
                                <td>
                                    <div class="cell-main">
                                        <span class="cell-badge emerald">{{ strtoupper(substr($row->nom, 0, 1)) }}</span>
                                        <div>
                                            <span class="cell-title">{{ $row->nom }}</span>
                                            <span class="cell-sub">Propriétaire</span>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $row->telephone }}</td>
                                <td>{{ rtrim(rtrim(number_format($row->taux_commission, 2, ',', ' '), '0'), ',') }} %</td>
                                <td>{{ $row->created_at->format('d/m/Y') }}</td>
                                <td><span class="pill pill-green">Actif</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                @elseif($module === 'locataires')
                    <thead>
                        <tr><th>Locataire</th><th>Téléphone</th><th>Depuis</th><th>Statut</th></tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $row)
                            <tr>
                                <td>
                                    <div class="cell-main">
                                        <span class="cell-badge amber">{{ strtoupper(substr($row->nom, 0, 1)) }}</span>
                                        <div>
                                            <span class="cell-title">{{ $row->nom }}</span>
                                            <span class="cell-sub">Locataire</span>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $row->telephone }}</td>
                                <td>{{ $row->created_at->format('d/m/Y') }}</td>
                                <td><span class="pill pill-green">Actif</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                @elseif($module === 'contrats')
                    <thead>
                        <tr><th>Bien</th><th>Locataire</th><th>Loyer</th><th>Période</th><th>Statut</th></tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $row)
                            @php
                                $isActive = ! $row->date_fin || \Illuminate\Support\Carbon::parse($row->date_fin)->endOfDay()->isFuture();
                            @endphp
                            <tr>
                                <td>
                                    <div class="cell-main">
                                        <span class="cell-badge violet"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/><path d="M10 13h6M10 17h4"/></svg></span>
                                        <div>
                                            <span class="cell-title">{{ $row->bien->libelle ?? 'Bien immobilier' }}</span>
                                            <span class="cell-sub">{{ $row->bien->quartier ?? '—' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $row->locataire->nom ?? '—' }}</td>
                                <td><strong>{{ number_format($row->loyer, 0, ',', ' ') }} FCFA</strong></td>
                                <td>
                                    {{ $row->date_debut ? \Illuminate\Support\Carbon::parse($row->date_debut)->format('d/m/Y') : '—' }}
                                    <span class="cell-sub" style="display:inline;margin-left:4px;">→ {{ $row->date_fin ? \Illuminate\Support\Carbon::parse($row->date_fin)->format('d/m/Y') : 'Indéterminée' }}</span>
                                </td>
                                <td><span class="pill {{ $isActive ? 'pill-green' : 'pill-slate' }}">{{ $isActive ? 'En cours' : 'Terminé' }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                @elseif($module === 'paiements')
                    <thead>
                        <tr><th>Locataire</th><th>Bien</th><th>Montant</th><th>Mode</th><th>Payé le</th><th>Statut</th></tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $row)
                            <tr>
                                <td>
                                    <div class="cell-main">
                                        <span class="cell-badge emerald">{{ strtoupper(substr($row->bail->locataire->nom ?? 'P', 0, 1)) }}</span>
                                        <div>
                                            <span class="cell-title">{{ $row->bail->locataire->nom ?? 'Paiement #' . $row->id }}</span>
                                            <span class="cell-sub">Échéance {{ $row->mois ? \Illuminate\Support\Carbon::parse($row->mois)->translatedFormat('F Y') : '—' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $row->bail->bien->libelle ?? '—' }}</td>
                                <td><strong>{{ number_format($row->montant, 0, ',', ' ') }} FCFA</strong></td>
                                <td>{{ $modes[$row->mode] ?? $row->mode }}</td>
                                <td>{{ $row->paye_le ? \Illuminate\Support\Carbon::parse($row->paye_le)->format('d/m/Y') : '—' }}</td>
                                <td><span class="pill pill-green">Encaissé</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                @endif
            </table>
        </div>
    @endif
</section>
@endsection
