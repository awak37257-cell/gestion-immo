@extends('layouts.admin')
@section('title', $agence->nom)
@section('content')
@php
    $jours = $agence->joursRestants();
    $peutSupprimer = $agence->estExpiree() || $agence->estSuspendue();
    $prochaineEcheance = ($agence->abonne_jusqu_au && $agence->abonne_jusqu_au->copy()->startOfDay()->gte(today()))
        ? $agence->abonne_jusqu_au->copy()->addDay()->format('d/m/Y')
        : today()->format('d/m/Y');
@endphp

@if(session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-error">{{ session('error') }}</div>
@endif

<div class="page-head">
    <div>
        <div class="crumbs"><a href="/admin">Administration</a> <span>/</span> <a href="/admin/organisations">Organisations</a> <span>/</span> {{ $agence->nom }}</div>
        <h1>{{ $agence->nom }} <span class="pill {{ $agence->etatClass() }}" style="vertical-align:middle;">{{ $agence->etatLibelle() }}</span></h1>
        <p>{{ $agence->type === 'agence' ? 'Agence immobilière' : 'Compte propriétaire' }} · {{ $agence->telephone }}</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-light" href="/admin/organisations">← Retour</a>
        <a class="btn btn-primary" href="#renouveler">Renouveler l'abonnement</a>
    </div>
</div>

@if($agence->estExpiree() && ! $agence->estSuspendue())
    <div class="alert alert-error">
        Le délai de paiement de cette organisation est dépassé. Renouvelez son abonnement, suspendez-la ou supprimez-la.
    </div>
@elseif($agence->estSuspendue())
    <div class="alert alert-error">
        Cette organisation est suspendue{{ $agence->suspendu_le ? ' depuis le ' . $agence->suspendu_le->format('d/m/Y') : '' }}. Ses utilisateurs ne peuvent plus se connecter tant qu'elle n'est pas renouvelée ou réactivée.
    </div>
@endif

<section class="org-grid">
    <article class="card org-card">
        <div class="card-head">
            <div>
                <h2>Informations</h2>
                <p>Détails de l'organisation et de son activité</p>
            </div>
        </div>
            <div class="org-body">
                <form method="POST" action="{{ route('admin.organisations.impersonate', $agence->id) }}">
                    @csrf
                    <button class="btn btn-light btn-block" type="submit">Se connecter à cet espace</button>
                </form>
                <form method="POST" action="{{ route('admin.organisations.password', $agence->id) }}" onsubmit="return confirm('Réinitialiser le mot de passe du gérant ?');">
                    @csrf
                    <button class="btn btn-light btn-block" type="submit">Réinitialiser le mot de passe</button>
                </form>
                <details>
                    <summary>Modifier les informations</summary>
                    <form method="POST" action="{{ route('admin.organisations.update', $agence->id) }}">
                        @csrf @method('PUT')
                        <div class="field"><label for="nom">Nom</label><input id="nom" name="nom" value="{{ old('nom', $agence->nom) }}" required></div>
                        <div class="field"><label for="telephone">Téléphone</label><input id="telephone" name="telephone" value="{{ old('telephone', $agence->telephone) }}" required></div>
                        <div class="field"><label for="adresse">Adresse</label><input id="adresse" name="adresse" value="{{ old('adresse', $agence->adresse) }}"></div>
                        <button class="btn btn-primary" type="submit">Enregistrer</button>
                    </form>
                </details>
                <dl class="info-list">
                <div><dt>Type</dt><dd>{{ $agence->type === 'agence' ? 'Agence immobilière' : 'Propriétaire' }}</dd></div>
                <div><dt>Téléphone</dt><dd>{{ $agence->telephone }}</dd></div>
                <div><dt>Adresse</dt><dd>{{ $agence->adresse ?: '—' }}</dd></div>
                <div><dt>Créée le</dt><dd>{{ $agence->created_at->format('d/m/Y') }}</dd></div>
                <div><dt>Utilisateurs</dt><dd>{{ $agence->users_count }}</dd></div>
                <div><dt>Propriétaires</dt><dd>{{ $agence->proprietaires_count }}</dd></div>
                <div><dt>Locataires</dt><dd>{{ $agence->locataires_count }}</dd></div>
                <div><dt>Biens gérés</dt><dd>{{ $biensCount }}</dd></div>
            </dl>

            <h3 class="org-subtitle">Utilisateurs de l'espace</h3>
            @if($agence->users->isEmpty())
                <p class="org-muted">Aucun utilisateur rattaché à cette organisation.</p>
            @else
                <ul class="org-users">
                    @foreach($agence->users as $member)
                        <li>
                            <span class="cell-badge">{{ strtoupper(substr($member->name, 0, 1)) }}</span>
                            <div>
                                <strong>{{ $member->name }}</strong>
                                <small>{{ $member->email }} · {{ $member->role }}</small>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </article>

    <div class="org-side">
        <article class="card org-card">
            <div class="card-head">
                <div>
                    <h2>Abonnement</h2>
                    <p>Échéance et encaissements</p>
                </div>
                <span class="pill {{ $agence->etatClass() }}">{{ $agence->etatLibelle() }}</span>
            </div>
            <div class="org-body">
                <div class="sub-status {{ $agence->etat() === 'actif' ? 'ok' : 'late' }}">
                    <div>
                        <span>Fin d'abonnement</span>
                        <strong>{{ $agence->abonne_jusqu_au?->format('d/m/Y') ?? 'Non définie' }}</strong>
                    </div>
                    <div class="sub-status-note">
                        @if($agence->abonne_jusqu_au)
                            @if($jours !== null && $jours < 0)
                                Expiré depuis {{ abs($jours) }} jour{{ abs($jours) > 1 ? 's' : '' }}
                            @elseif($jours === 0)
                                Expire aujourd'hui
                            @else
                                Reste {{ $jours }} jour{{ $jours > 1 ? 's' : '' }}
                            @endif
                        @else
                            Aucune date d'échéance
                        @endif
                    </div>
                </div>

                <dl class="info-list info-list-compact">
                    <div><dt>Total encaissé</dt><dd>{{ number_format($totalPaye, 0, ',', ' ') }} FCFA</dd></div>
                    <div><dt>Paiements</dt><dd>{{ $paiements->count() }}</dd></div>
                    <div><dt>Dernier paiement</dt><dd>{{ $paiements->first()?->paye_le?->format('d/m/Y') ?? 'Aucun' }}</dd></div>
                </dl>

                <div class="org-actions">
                    @if(! $agence->estSuspendue())
                        <form method="POST" action="/admin/organisations/{{ $agence->id }}/suspendre">
                            @csrf
                            <button class="btn btn-light btn-block" type="submit">Suspendre l'organisation</button>
                        </form>
                    @else
                        <form method="POST" action="/admin/organisations/{{ $agence->id }}/reactiver">
                            @csrf
                            <button class="btn btn-light btn-block" type="submit">Réactiver sans paiement</button>
                        </form>
                    @endif

                    @if($peutSupprimer)
                        <form method="POST" action="/admin/organisations/{{ $agence->id }}/supprimer" onsubmit="return confirm('Supprimer définitivement cette organisation et toutes ses données ?');">
                            @csrf
                            <button class="btn btn-danger btn-block" type="submit">Supprimer l'organisation</button>
                        </form>
                    @else
                        <p class="org-muted" style="margin:0;">La suppression est possible uniquement lorsque le délai de paiement est dépassé ou l'organisation suspendue.</p>
                    @endif
                </div>
            </div>
        </article>

        <article class="card org-card" id="renouveler">
            <div class="card-head">
                <div>
                    <h2>Renouveler / encaisser</h2>
                    <p>Enregistrez un paiement et prolongez l'abonnement</p>
                </div>
            </div>
            <div class="org-body">
                @if($errors->any())
                    <div class="alert alert-error">
                        @foreach($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="/admin/organisations/{{ $agence->id }}/renouveler" class="renew-form">
                    @csrf
                    <div class="form-grid-2">
                        <div class="field">
                            <label for="montant">Montant encaissé (FCFA)</label>
                            <input id="montant" type="number" name="montant" min="1" required placeholder="Ex. 25000" value="{{ old('montant') }}">
                        </div>
                        <div class="field">
                            <label for="duree_mois">Durée</label>
                            <select id="duree_mois" name="duree_mois" required>
                                @foreach([1 => '1 mois', 3 => '3 mois', 6 => '6 mois', 12 => '12 mois (1 an)'] as $value => $label)
                                    <option value="{{ $value }}" {{ (int) old('duree_mois', 1) === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-grid-2">
                        <div class="field">
                            <label for="mode">Mode de paiement</label>
                            <select id="mode" name="mode" required>
                                @foreach($modes as $value => $label)
                                    <option value="{{ $value }}" {{ old('mode', 'especes') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="paye_le">Date du paiement</label>
                            <input id="paye_le" type="date" name="paye_le" required value="{{ old('paye_le', today()->toDateString()) }}">
                        </div>
                    </div>
                    <div class="field">
                        <label for="note">Note <small>optionnel</small></label>
                        <input id="note" name="note" maxlength="255" placeholder="Ex. Renouvellement trimestriel par Wave" value="{{ old('note') }}">
                    </div>
                    <p class="org-muted" style="margin:0 0 12px;">
                        Le nouvel abonnement démarrera le {{ $prochaineEcheance }} et réactivera automatiquement l'organisation si elle est suspendue.
                    </p>
                    <button class="btn btn-primary btn-block" type="submit">Enregistrer le paiement et renouveler</button>
                </form>
            </div>
        </article>
    </div>
</section>

<section class="card admin-panel" data-search-scope>
    <div class="card-head">
        <div>
            <span>HISTORIQUE</span>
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
            <p>Le premier renouvellement de {{ $agence->nom }} apparaîtra ici.</p>
        </div>
    @else
        <div class="table-wrap" style="margin-top:14px;">
            <table class="data-table" data-filterable-table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Période couverte</th>
                        <th>Durée</th>
                        <th>Montant</th>
                        <th>Mode</th>
                        <th>Enregistré par</th>
                        <th>Note</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($paiements as $paiement)
                        <tr>
                            <td><strong>{{ $paiement->paye_le->format('d/m/Y') }}</strong></td>
                            <td>{{ $paiement->periode_debut->format('d/m/Y') }} → {{ $paiement->periode_fin->format('d/m/Y') }}</td>
                            <td>{{ $paiement->duree_mois }} mois</td>
                            <td><strong>{{ number_format($paiement->montant, 0, ',', ' ') }} FCFA</strong></td>
                            <td><span class="pill pill-slate pill-plain">{{ $paiement->modeLibelle() }}</span></td>
                            <td>{{ $paiement->auteur?->name ?? 'Administrateur' }}</td>
                            <td>{{ $paiement->note ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
