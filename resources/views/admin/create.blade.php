@extends('layouts.admin')
@section('title', 'Créer un compte')
@section('content')
<div class="page-head">
    <div>
        <div class="crumbs">ImmoSuite <span>/</span> Comptes <span>/</span> Créer un compte</div>
        <h1>Créer un compte</h1>
        <p>Créez l'accès d'une agence ou d'un propriétaire.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-light" href="/admin">← Retour</a>
    </div>
</div>

@if($accountRequest)
    <div class="alert alert-info">
        Demande de {{ $accountRequest->name }} — {{ $accountRequest->email }}
    </div>
@endif

@if($errors->any())
    <div class="alert alert-error">
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<section class="card settings-card">
    <form method="POST" action="/admin/comptes">
        @csrf
        @if($accountRequest)
            <input type="hidden" name="request_id" value="{{ $accountRequest->id }}">
        @endif

        <h2>Type de compte</h2>
        <p>Choisissez le profil de l'espace à provisionner.</p>
        <div class="choice-grid">
            <label class="choice">
                <input type="radio" name="type" value="agence" {{ old('type', $accountRequest->type ?? 'agence') === 'agence' ? 'checked' : '' }}>
                <span>
                    <b>Agence immobilière</b>
                    <small>Gère plusieurs propriétaires</small>
                </span>
            </label>
            <label class="choice">
                <input type="radio" name="type" value="proprietaire" {{ old('type', $accountRequest->type ?? '') === 'proprietaire' ? 'checked' : '' }}>
                <span>
                    <b>Propriétaire</b>
                    <small>Gère ses propres biens</small>
                </span>
            </label>
        </div>

        <div class="field">
            <label for="formule">Formule d'abonnement</label>
            <select id="formule" name="formule" required>
                <option value="essai" @selected(old('formule', $accountRequest->formule ?? 'essai') === 'essai')>Essai — 30 jours gratuits</option>
                <option value="standard" @selected(old('formule', $accountRequest->formule ?? '') === 'standard')>Standard — 15 000 FCFA / mois</option>
                <option value="pro" @selected(old('formule', $accountRequest->formule ?? '') === 'pro')>Pro — 35 000 FCFA / mois</option>
            </select>
        </div>

        <div class="field">
            <label for="nom_agence">Nom de l'agence ou du propriétaire</label>
            <input id="nom_agence" name="nom_agence" value="{{ old('nom_agence', $accountRequest->nom_agence ?? '') }}" required>
        </div>

        <div class="form-grid-2">
            <div class="field">
                <label for="name">Nom du responsable</label>
                <input id="name" name="name" value="{{ old('name', $accountRequest->name ?? '') }}" required>
            </div>
            <div class="field">
                <label for="telephone">Téléphone</label>
                <input id="telephone" name="telephone" value="{{ old('telephone', $accountRequest->telephone ?? '') }}" required>
            </div>
        </div>

        <div class="field">
            <label for="email">Email de connexion</label>
            <input id="email" type="email" name="email" value="{{ old('email', $accountRequest->email ?? '') }}" required>
        </div>

        <div class="form-grid-2">
            <div class="field">
                <label for="password">Mot de passe initial</label>
                <input id="password" type="password" name="password" required>
            </div>
            <div class="field">
                <label for="password_confirmation">Confirmation</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required>
            </div>
        </div>

        <div class="alert alert-info">
            <strong>Essai de 30 jours inclus.</strong>
            <p>L'abonnement de la nouvelle organisation démarrera automatiquement pour 30 jours. Vous pourrez ensuite l'enregistrer dans sa fiche de renouvellement.</p>
        </div>

        <button class="btn btn-primary" type="submit">Créer le compte</button>
    </form>
</section>
@endsection
