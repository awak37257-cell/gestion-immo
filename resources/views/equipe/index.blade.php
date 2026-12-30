@extends('layouts.app')
@section('title', 'Gestion de l’équipe')
@section('content')
<div class="page-head">
    <div>
        <div class="crumbs">ImmoSuite <span>/</span> Équipe</div>
        <h1>Gestion de l’équipe</h1>
        <p>Créez des comptes agents et définissez précisément leurs droits d’accès ({{ $nbUtilisateurs }} / {{ $maxUtilisateurs ?? 'Illimité' }} utilisateurs).</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-light" href="{{ route('abonnement.index') }}">Gérer ma formule</a>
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

<section class="card" style="padding:24px;margin-bottom:20px;">
    <h2 style="margin-bottom:12px;">Ajouter un agent</h2>
    @if(! $peutAjouter)
        <div class="alert alert-info">
            <strong>Limite d’utilisateurs atteinte.</strong>
            <p>Passez à une formule supérieure pour ajouter d’autres membres à votre équipe.</p>
        </div>
    @else
        <form method="POST" action="{{ route('equipe.store') }}">
            @csrf
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin-bottom:16px;">
                <div class="field">
                    <label for="name">Nom complet</label>
                    <input id="name" name="name" required value="{{ old('name') }}" placeholder="Ex. Jean Kouadio">
                </div>
                <div class="field">
                    <label for="email">Adresse e-mail</label>
                    <input id="email" type="email" name="email" required value="{{ old('email') }}" placeholder="agent@agence.com">
                </div>
                <div class="field">
                    <label for="password">Mot de passe initial</label>
                    <input id="password" type="password" name="password" required placeholder="8 caractères minimum">
                </div>
            </div>

            <div style="margin-bottom:16px;">
                <span class="field-label" style="display:block;margin-bottom:8px;">Droits accordés</span>
                <div style="display:flex;gap:14px;flex-wrap:wrap;">
                    @foreach($droitsDisponibles as $cle => $libelle)
                        <label style="display:inline-flex;align-items:center;gap:6px;font-size:13.5px;">
                            <input type="checkbox" name="droits[{{ $cle }}]" value="1" @checked($cle === 'encaisser_loyers' || $cle === 'voir_impayes')>
                            <span>{{ $libelle }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <button class="btn btn-primary" type="submit">Créer l’agent</button>
        </form>
    @endif
</section>

<section class="card data-card">
    <div class="table-tools">
        <strong>Membres agents</strong>
        <span class="table-count">{{ $agents->count() }} {{ $agents->count() > 1 ? 'agents' : 'agent' }}</span>
    </div>

    @if($agents->isEmpty())
        <div class="empty-state">
            <h3>Aucun agent pour le moment</h3>
            <p>Créez votre premier agent pour déléguer les encaissements ou le suivi.</p>
        </div>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Agent</th>
                        <th>Droits</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($agents as $agent)
                        <tr>
                            <td>
                                <div class="cell-main">
                                    <span class="cell-badge indigo">{{ strtoupper(substr($agent->name, 0, 1)) }}</span>
                                    <div>
                                        <span class="cell-title">{{ $agent->name }}</span>
                                        <span class="cell-sub">{{ $agent->email }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('equipe.update', $agent->id) }}" id="agent-form-{{ $agent->id }}">
                                    @csrf @method('PUT')
                                    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:8px;">
                                        @foreach($droitsDisponibles as $cle => $libelle)
                                            <label style="display:inline-flex;align-items:center;gap:5px;font-size:12.5px;">
                                                <input type="checkbox" name="droits[{{ $cle }}]" value="1" @checked($agent->aDroit($cle))>
                                                <span>{{ $libelle }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <label style="display:inline-flex;align-items:center;gap:5px;font-size:12.5px;">
                                        <input type="checkbox" name="actif" value="1" @checked($agent->actif)>
                                        <span>Compte actif</span>
                                    </label>
                                </form>
                            </td>
                            <td>
                                <span class="pill {{ $agent->actif ? 'pill-green' : 'pill-rose' }}">
                                    {{ $agent->actif ? 'Actif' : 'Désactivé' }}
                                </span>
                            </td>
                            <td>
                                <div style="display:flex;gap:8px;align-items:center;">
                                    <button class="btn btn-light btn-sm" type="submit" form="agent-form-{{ $agent->id }}">Enregistrer</button>
                                    <form method="POST" action="{{ route('equipe.destroy', $agent->id) }}" onsubmit="return confirm('Supprimer ce compte agent ?');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-ghost btn-sm" type="submit">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="card" style="padding:24px;margin-top:20px;">
    <h2 style="margin-bottom:6px;">Accès portail en lecture seule (Locataire / Propriétaire)</h2>
    <p style="margin-bottom:16px;color:var(--muted);">Permet à un locataire de consulter ses quittances ou à un propriétaire de suivre ses loyers et reversements sans pouvoir modifier les données.</p>

    <form method="POST" action="{{ route('equipe.lecture') }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;align-items:end;">
        @csrf
        <div class="field">
            <label for="type_acces">Type d’espace</label>
            <select id="type_acces" name="type_acces" required data-filter-cible>
                <option value="locataire">Locataire</option>
                <option value="proprietaire">Propriétaire</option>
            </select>
        </div>
        <div class="field">
            <label for="cible_id">Dossier associé (Locataire ou Propriétaire)</label>
            <select id="cible_id" name="cible_id" required>
                <optgroup label="Locataires" data-type="locataire">
                    @foreach($locataires as $loc)
                        <option value="{{ $loc->id }}">{{ $loc->nom }} ({{ $loc->telephone }})</option>
                    @endforeach
                </optgroup>
                <optgroup label="Propriétaires" data-type="proprietaire">
                    @foreach($proprietaires as $prop)
                        <option value="{{ $prop->id }}">{{ $prop->nom }} ({{ $prop->telephone }})</option>
                    @endforeach
                </optgroup>
            </select>
        </div>
        <div class="field">
            <label for="lecture_email">Adresse e-mail</label>
            <input id="lecture_email" type="email" name="email" required placeholder="portail@exemple.com">
        </div>
        <div class="field">
            <label for="lecture_password">Mot de passe</label>
            <input id="lecture_password" type="password" name="password" required placeholder="8 caractères minimum">
        </div>
        <div class="field">
            <button class="btn btn-primary" type="submit">Créer l’accès lecture seule</button>
        </div>
    </form>

    @if(($accesLecture ?? collect())->isNotEmpty())
        <div style="margin-top:16px;">
            <strong>Accès existants :</strong>
            @foreach($accesLecture as $acces)
                <span class="pill pill-indigo" style="margin-left:6px;">{{ $acces->name }} ({{ $acces->role }}) — {{ $acces->email }}</span>
            @endforeach
        </div>
    @endif
</section>
@endsection
