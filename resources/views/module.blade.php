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
    $modes = \App\Models\Paiement::MODES;
    $addLabels = [
        'proprietaires' => 'Ajouter un propriétaire',
        'locataires' => 'Ajouter un locataire',
        'contrats' => 'Nouveau contrat',
        'paiements' => 'Encaisser un loyer',
    ];
    $canCreate = ($gerant ?? false) || $module === 'paiements';
@endphp

<div class="page-head">
    <div>
        <div class="crumbs">ImmoSuite <span>/</span> {{ $title }}</div>
        <h1>{{ $title }}</h1>
        <p>{{ $descriptions[$module] ?? 'Gérez les informations de votre portefeuille.' }}</p>
    </div>
    <div class="page-actions">
        @if($module === 'biens')
            
        @elseif($canCreate && isset($addLabels[$module]))
            <a class="btn btn-primary" href="/{{ $module }}/creer">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                {{ $addLabels[$module] }}
            </a>
        @endif
    </div>
</div>

@if(session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
@endif

@if($errors->any())
    <div class="alert alert-error">
        @foreach($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

@if($module === 'biens')
    <section class="card add-card" id="bien-form">
        <h3>Nouveau bien</h3>
        <form method="POST" action="/biens" class="bien-form">
            @csrf
            <div class="field">
    <label for="type">Type de bien</label>
    <select id="type" name="type">
        <option value="maison">Maison individuelle</option>
        @foreach(\App\Models\Ensemble::TYPES as $cle => $nom)
            <option value="{{ $cle }}" @selected(old('type') === $cle)>{{ $nom }}</option>
        @endforeach
    </select>
</div>
<div class="field">
    <label for="nombre_portes">Nombre de portes (immeuble ou cour)</label>
    <input id="nombre_portes" name="nombre_portes" type="number" min="1" max="100" value="{{ old('nombre_portes') }}">
</div>
<div class="field" id="loyers-portes"></div>
<script>
(() => {
    const nombre = document.getElementById('nombre_portes');
    const zone = document.getElementById('loyers-portes');
    const anciens = @json(old('loyers', []));
    const afficher = () => {
        const saisis = {};
        zone.querySelectorAll('input').forEach(i => saisis[i.dataset.porte] = i.value);
        zone.innerHTML = '';
        for (let n = 1; n <= Math.min(Number(nombre.value) || 0, 100); n++) {
            const label = document.createElement('label');
            label.textContent = `Loyer porte ${n} (si différent)`;
            const champ = document.createElement('input');
            champ.type = 'number';
            champ.min = 0;
            champ.name = `loyers[${n}]`;
            champ.dataset.porte = n;
            champ.value = saisis[n] ?? anciens[n] ?? '';
            label.appendChild(champ);
            zone.appendChild(label);
        }
    };
    nombre.addEventListener('input', afficher);
    afficher();
})();
</script>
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

@if($module === 'biens' && request('ensemble'))
    <p><a class="btn btn-light" href="/biens">← Tous les biens</a></p>
@endif

<section class="card data-card">
    <div class="table-tools">
        <label class="table-search">
            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" placeholder="Rechercher..." aria-label="Rechercher dans {{ strtolower($title) }}" data-table-search>
        </label>
        <span class="table-count" data-table-count>{{ $rows->count() + $ensembles->count() }} {{ $rows->count() + $ensembles->count() > 1 ? 'éléments' : 'élément' }}</span>
    </div>

    @if($rows->isEmpty() && $ensembles->isEmpty())
        <div class="empty-state">
            <div class="empty-icon">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9.5 21v-6h5v6"/></svg>
            </div>
            <h3>Aucun élément pour le moment</h3>
            <p>Commencez par ajouter votre premier élément à cette section.</p>
            @if($module === 'biens')
            @elseif($canCreate && isset($addLabels[$module]))
                <a class="btn btn-primary" href="/{{ $module }}/creer">{{ $addLabels[$module] }}</a>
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
                        @foreach($ensembles as $e)
                            <tr>
                                <td>
                                    <a class="cell-title" href="/biens?ensemble={{ $e->id }}">{{ $e->nom }}</a>
                                    <span class="cell-sub">{{ \App\Models\Ensemble::TYPES[$e->type] ?? $e->type }} · {{ $e->biens_count }} portes · {{ $e->proprietaire->nom ?? '—' }}</span>
                                </td>
                                <td>{{ $e->quartier }}</td>
                                <td>
                                    <strong>{{ number_format($e->biens_min_loyer, 0, ',', ' ') }}@if($e->biens_min_loyer != $e->biens_max_loyer) – {{ number_format($e->biens_max_loyer, 0, ',', ' ') }}@endif FCFA</strong>
                                </td>
                                <td><span class="pill {{ $e->libres_count ? 'pill-green' : 'pill-slate' }}">{{ $e->libres_count }} libre(s) sur {{ $e->biens_count }}</span></td>
                                <td>{{ $e->created_at->format('d/m/Y') }}</td>
                            </tr>
                        @endforeach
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
<td>
    @php $occupe = $row->baux->contains(fn ($b) => ! $b->date_fin || $b->date_fin >= today()->toDateString()); @endphp
    <span class="pill {{ $occupe ? 'pill-slate' : 'pill-green' }}">{{ $occupe ? 'Occupé' : 'Libre' }}</span>
    @if(auth()->user()->aDroit('gerer_biens'))
        <details>
            <summary>Modifier</summary>
            <form method="POST" action="/biens/{{ $row->id }}">
                @csrf @method('PUT')
                <input name="libelle" value="{{ $row->libelle }}" required aria-label="Nom">
                <input name="loyer" type="number" min="0" value="{{ $row->loyer }}" required aria-label="Loyer">
                <button class="btn btn-light btn-sm" type="submit">OK</button>
            </form>
        </details>
    @endif
</td>                                <td>{{ $row->created_at->format('d/m/Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                @elseif($module === 'proprietaires')
                    <thead>
                        <tr><th>Propriétaire</th><th>Téléphone</th><th>Commission</th><th>Depuis</th><th>Statut</th>@if($gerant ?? false)<th>Actions</th>@endif</tr>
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
                                @if($gerant ?? false)
                                    <td>
                                        <div style="display:flex;gap:8px;align-items:center;">
                                            <a class="btn btn-light btn-sm" href="/proprietaires/{{ $row->id }}/modifier">Modifier</a>
                                            <form method="POST" action="/proprietaires/{{ $row->id }}" onsubmit="return confirm('Supprimer ce propriétaire ?');">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-ghost btn-sm" type="submit">Supprimer</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                @elseif($module === 'locataires')
                    <thead>
                        <tr><th>Locataire</th><th>Téléphone</th><th>E-mail</th><th>Depuis</th><th>Bien occupé</th>@if($gerant ?? false)<th>Actions</th>@endif</tr>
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
                                <td>{{ $row->email ?: '—' }}</td>
                                <td>{{ $row->created_at->format('d/m/Y') }}</td>
                                <td>{{ $row->baux->filter(fn ($b) => ! $b->date_fin || $b->date_fin >= today()->toDateString())->map(fn ($b) => $b->bien->libelle)->join(', ') ?: 'Aucun' }}</td>
                                @if($gerant ?? false)
                                    <td>
                                        <div style="display:flex;gap:8px;align-items:center;">
                                            <a class="btn btn-light btn-sm" href="/locataires/{{ $row->id }}/modifier">Modifier</a>
                                            <form method="POST" action="/locataires/{{ $row->id }}" onsubmit="return confirm('Supprimer ce locataire ?');">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-ghost btn-sm" type="submit">Supprimer</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                @elseif($module === 'contrats')
                    <thead>
                        <tr><th>Bien</th><th>Locataire</th><th>Loyer</th><th>Période</th><th>Échéance</th><th>Statut</th>@if($gerant ?? false)<th>Actions</th>@endif</tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $row)
                            @php
                                $statut = $row->statut();
                                $pillClass = match($statut) {
                                    'En cours' => 'pill-green',
                                    'À venir' => 'pill-indigo',
                                    default => 'pill-slate',
                                };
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
                                <td>Le {{ $row->jour_echeance }}</td>
                                <td><span class="pill {{ $pillClass }}">{{ $statut }}</span></td>
                                @if($gerant ?? false)
                                    <td>
                                        <div style="display:flex;gap:8px;align-items:center;">
                                            <a class="btn btn-light btn-sm" href="/contrats/{{ $row->id }}/modifier">Modifier</a>
                                            <form method="POST" action="/contrats/{{ $row->id }}" onsubmit="return confirm('Supprimer ce contrat ?');">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-ghost btn-sm" type="submit">Supprimer</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                @elseif($module === 'paiements')
                    <thead>
                        <tr><th>Locataire</th><th>Bien</th><th>Montant</th><th>Mode</th><th>Payé le</th><th>Quittance</th>@if($gerant ?? false)<th>Actions</th>@endif</tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $row)
                            @php
                                $telWa = preg_replace('/\D+/', '', (string) ($row->bail->locataire->telephone ?? ''));
                                $moisTxt = $row->mois ? \Illuminate\Support\Carbon::parse($row->mois)->translatedFormat('F Y') : '';
                                $msgWa = "Bonjour {$row->bail->locataire->nom}, voici la confirmation de votre paiement de loyer de "
                                    . number_format($row->montant, 0, ',', ' ') . " FCFA pour {$row->bail->bien->libelle} ({$moisTxt}).";
                            @endphp
                            <tr>
                                <td>
                                    <div class="cell-main">
                                        <span class="cell-badge emerald">{{ strtoupper(substr($row->bail->locataire->nom ?? 'P', 0, 1)) }}</span>
                                        <div>
                                            <span class="cell-title">{{ $row->bail->locataire->nom ?? 'Paiement #' . $row->id }}</span>
                                            <span class="cell-sub">Échéance {{ $moisTxt ?: '—' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $row->bail->bien->libelle ?? '—' }}</td>
                                <td><strong>{{ number_format($row->montant, 0, ',', ' ') }} FCFA</strong></td>
                                <td>{{ $modes[$row->mode] ?? $row->mode }}</td>
                                <td>{{ $row->paye_le ? \Illuminate\Support\Carbon::parse($row->paye_le)->format('d/m/Y') : '—' }}</td>
                                <td>
                                    <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                                        <a class="btn btn-light btn-sm" href="{{ route('paiements.quittance', $row->id) }}" target="_blank">PDF</a>
                                        @if($row->bail?->locataire?->email)
                                            <form method="POST" action="{{ route('paiements.quittance.email', $row->id) }}">
                                                @csrf
                                                <button class="btn btn-light btn-sm" type="submit">E-mail</button>
                                            </form>
                                        @endif
                                        @if($telWa !== '')
                                            <a class="btn btn-light btn-sm" href="https://wa.me/{{ $telWa }}?text={{ urlencode($msgWa) }}" target="_blank" rel="noopener">WhatsApp</a>
                                        @endif
                                    </div>
                                </td>
                                @if($gerant ?? false)
                                    <td>
                                        <div style="display:flex;gap:8px;align-items:center;">
                                            <a class="btn btn-light btn-sm" href="/paiements/{{ $row->id }}/modifier">Modifier</a>
                                            <form method="POST" action="/paiements/{{ $row->id }}" onsubmit="return confirm('Supprimer cet encaissement ?');">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-ghost btn-sm" type="submit">Supprimer</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                @endif
            </table>
        </div>
    @endif
</section>
@endsection