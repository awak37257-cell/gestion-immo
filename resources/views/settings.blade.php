@extends('layouts.app')
@section('title', 'Paramètres')
@section('content')
<div class="page-head">
    <div>
        <div class="crumbs">ImmoSuite <span>/</span> Paramètres</div>
        <h1>Paramètres du compte</h1>
        <p>Adaptez votre espace à l'évolution de votre activité.</p>
    </div>
</div>

@if(session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
@endif

<section class="card settings-card">
    <form method="POST" action="/parametres/type">
        @csrf
        <h2>Type d'activité</h2>
        <p>Changer de type ne déplace aucune donnée existante.</p>
        <div class="choice-grid">
            <label class="choice">
                <input type="radio" name="type" value="proprietaire" {{ $agence->type === 'proprietaire' ? 'checked' : '' }}>
                <span>
                    <b>Propriétaire</b>
                    <small>Je gère uniquement mes biens</small>
                </span>
            </label>
            <label class="choice">
                <input type="radio" name="type" value="agence" {{ $agence->type === 'agence' ? 'checked' : '' }}>
                <span>
                    <b>Agence immobilière</b>
                    <small>Je gère les biens d'autres personnes</small>
                </span>
            </label>
        </div>
        <button class="btn btn-primary" type="submit">Mettre à jour</button>
    </form>
</section>
@endsection
