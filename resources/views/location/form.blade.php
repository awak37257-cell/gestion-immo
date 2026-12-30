@extends('layouts.app')
@section('title', ($record ? 'Modifier' : 'Ajouter') . ' — ' . $title)
@section('content')
@php
    $isEdit = $record !== null;
    $action = $isEdit ? "/{$module}/{$record->id}" : "/{$module}";
    $labels = [
        'proprietaires' => $isEdit ? 'Modifier le propriétaire' : 'Nouveau propriétaire',
        'locataires' => $isEdit ? 'Modifier le locataire' : 'Nouveau locataire',
        'contrats' => $isEdit ? 'Modifier le contrat de bail' : 'Nouveau contrat de bail',
        'paiements' => $isEdit ? 'Modifier l’encaissement' : 'Nouvel encaissement de loyer',
    ];
@endphp

<div class="page-head">
    <div>
        <div class="crumbs">ImmoSuite <span>/</span> <a href="/{{ $module }}">{{ $title }}</a> <span>/</span> {{ $isEdit ? 'Modifier' : 'Ajouter' }}</div>
        <h1>{{ $labels[$module] ?? $title }}</h1>
    </div>
    <div class="page-actions">
        <a class="btn btn-light" href="/{{ $module }}">Retour</a>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-error">
        @foreach($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

<section class="card" style="padding: 24px;">
    <form method="POST" action="{{ $action }}" class="bien-form" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px;align-items:end;">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        @if($module === 'proprietaires')
            <div class="field">
                <label for="nom">Nom complet</label>
                <input id="nom" name="nom" required maxlength="150" value="{{ old('nom', $record->nom ?? '') }}" placeholder="Ex. Moussa Diallo">
            </div>
            <div class="field">
                <label for="telephone">Téléphone</label>
                <input id="telephone" name="telephone" required maxlength="30" value="{{ old('telephone', $record->telephone ?? '') }}" placeholder="Ex. +225 07 00 00 00">
            </div>
            <div class="field">
                <label for="taux_commission">Taux de commission (%)</label>
                <input id="taux_commission" name="taux_commission" type="number" step="0.01" min="0" max="100" required value="{{ old('taux_commission', $record->taux_commission ?? '10') }}">
            </div>

        @elseif($module === 'locataires')
            <div class="field">
                <label for="nom">Nom complet</label>
                <input id="nom" name="nom" required maxlength="150" value="{{ old('nom', $record->nom ?? '') }}" placeholder="Ex. Aminata Koné">
            </div>
            <div class="field">
                <label for="telephone">Téléphone</label>
                <input id="telephone" name="telephone" required maxlength="30" value="{{ old('telephone', $record->telephone ?? '') }}" placeholder="Ex. +225 05 00 00 00">
            </div>
            <div class="field">
                <label for="email">E-mail <small>(optionnel, pour les quittances)</small></label>
                <input id="email" name="email" type="email" maxlength="255" value="{{ old('email', $record->email ?? '') }}" placeholder="locataire@exemple.com">
            </div>

         @if($libres->isNotEmpty())
    <div class="field">
        <label for="bien_id">Logement occupé (facultatif)</label>
        <select id="bien_id" name="bien_id" onchange="document.getElementById('loyer').value = this.selectedOptions[0].dataset.loyer || ''">
            <option value="">Aucun pour le moment</option>
            @foreach($libres as $bien)
                <option value="{{ $bien->id }}" data-loyer="{{ $bien->loyer }}" @selected((string) old('bien_id') === (string) $bien->id)>{{ $bien->libelle }} ({{ $bien->quartier }})</option>
            @endforeach
        </select>
    </div>
    <div class="field"><label for="loyer">Loyer mensuel</label><input id="loyer" name="loyer" type="number" min="1" value="{{ old('loyer') }}"></div>
    <div class="field"><label for="caution">Caution</label><input id="caution" name="caution" type="number" min="0" value="{{ old('caution', 0) }}"></div>
    <div class="field"><label for="date_debut">Date d’entrée</label><input id="date_debut" name="date_debut" type="date" value="{{ old('date_debut', date('Y-m-d')) }}"></div>
    <div class="field"><label for="jour_echeance">Jour d’échéance</label><input id="jour_echeance" name="jour_echeance" type="number" min="1" max="31" value="{{ old('jour_echeance', 5) }}"></div>
@endif
        @elseif($module === 'contrats')
            <div class="field">
                <label for="bien_id">Bien immobilier</label>
                <select id="bien_id" name="bien_id" required @if(!$isEdit) data-autofill-loyer @endif>
                    <option value="">Sélectionner un bien</option>
                    @foreach($biens as $bien)
                        <option value="{{ $bien->id }}" data-loyer="{{ $bien->loyer }}" @selected((string) old('bien_id', $record->bien_id ?? '') === (string) $bien->id)>
                            {{ $bien->libelle }} ({{ $bien->quartier }} — {{ number_format($bien->loyer, 0, ',', ' ') }} FCFA)
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="locataire_id">Locataire</label>
                <select id="locataire_id" name="locataire_id" required>
                    <option value="">Sélectionner un locataire</option>
                    @foreach($locataires as $locataire)
                        <option value="{{ $locataire->id }}" @selected((string) old('locataire_id', $record->locataire_id ?? '') === (string) $locataire->id)>
                            {{ $locataire->nom }} ({{ $locataire->telephone }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="loyer">Loyer mensuel (FCFA)</label>
                <input id="loyer" name="loyer" type="number" min="1" required value="{{ old('loyer', $record->loyer ?? '') }}" placeholder="250000">
            </div>
            <div class="field">
                <label for="caution">Caution (FCFA)</label>
                <input id="caution" name="caution" type="number" min="0" required value="{{ old('caution', $record->caution ?? 0) }}">
            </div>
            <div class="field">
                <label for="date_debut">Date de début</label>
                <input id="date_debut" name="date_debut" type="date" required value="{{ old('date_debut', $record->date_debut ?? date('Y-m-d')) }}">
            </div>
            <div class="field">
                <label for="date_fin">Date de fin <small>(optionnelle)</small></label>
                <input id="date_fin" name="date_fin" type="date" value="{{ old('date_fin', $record->date_fin ?? '') }}">
            </div>
            <div class="field">
                <label for="jour_echeance">Jour d'échéance (1–31)</label>
                <input id="jour_echeance" name="jour_echeance" type="number" min="1" max="31" required value="{{ old('jour_echeance', $record->jour_echeance ?? 5) }}">
            </div>
            <div class="field">
                <label for="premier_mois_suivi">Premier mois suivi <small>(AAAA-MM)</small></label>
                <input id="premier_mois_suivi" name="premier_mois_suivi" type="month" @if($isEdit) required @endif value="{{ old('premier_mois_suivi', $record?->premier_mois_suivi ? substr($record->premier_mois_suivi, 0, 7) : '') }}">
            </div>

        @elseif($module === 'paiements')
            <div class="field">
                <label for="bail_id">Contrat de bail</label>
                <select id="bail_id" name="bail_id" required @if(!$isEdit) data-autofill-montant @endif>
                    <option value="">Sélectionner un bail</option>
                    @foreach($baux as $bail)
                        <option value="{{ $bail->id }}" data-loyer="{{ $bail->loyer }}" @selected((string) old('bail_id', $record->bail_id ?? request('bail_id')) === (string) $bail->id)>
                            {{ $bail->locataire->nom ?? 'Locataire' }} — {{ $bail->bien->libelle ?? 'Bien' }} ({{ number_format($bail->loyer, 0, ',', ' ') }} FCFA)
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="mois">Mois concerné</label>
                <input id="mois" name="mois" type="month" required value="{{ old('mois', $record?->mois ? substr($record->mois, 0, 7) : request('mois', date('Y-m'))) }}">
            </div>
            <div class="field">
                <label for="montant">Montant encaissé (FCFA)</label>
                <input id="montant" name="montant" type="number" min="1" required value="{{ old('montant', $record->montant ?? request('montant', '')) }}" placeholder="250000">
            </div>
            <div class="field">
                <label for="mode">Mode de paiement</label>
                <select id="mode" name="mode" required>
                    @foreach(\App\Models\Paiement::MODES as $cle => $libelle)
                        <option value="{{ $cle }}" @selected(old('mode', $record->mode ?? 'especes') === $cle)>{{ $libelle }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="paye_le">Date de paiement</label>
                <input id="paye_le" name="paye_le" type="date" max="{{ date('Y-m-d') }}" required value="{{ old('paye_le', $record->paye_le ?? date('Y-m-d')) }}">
            </div>
        @endif

        <div class="field" style="display:flex;gap:10px;">
            <button class="btn btn-primary" type="submit">{{ $isEdit ? 'Enregistrer les modifications' : 'Enregistrer' }}</button>
            <a class="btn btn-light" href="/{{ $module }}">Annuler</a>
        </div>
    </form>
</section>
@endsection
