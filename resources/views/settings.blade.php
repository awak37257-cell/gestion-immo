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

@if($errors->any())
    <div class="alert alert-error">
        @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
    </div>
@endif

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

@unless(session()->has('impersonateur_id'))
<section class="card settings-card">
    <form method="POST" action="{{ route('settings.profile') }}">
        @csrf
        <h2>Mon profil</h2>
        <div class="field"><label for="name">Nom</label><input id="name" name="name" value="{{ old('name', $user->name) }}" required></div>
        <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required></div>
        <div class="field"><label for="telephone">Téléphone de l'organisation</label><input id="telephone" name="telephone" value="{{ old('telephone', $agence->telephone) }}" required @readonly($user->role !== 'gerant')></div>
        <button class="btn btn-primary" type="submit">Enregistrer</button>
    </form>
</section>

<section class="card settings-card">
    <form method="POST" action="{{ route('settings.password') }}">
        @csrf
        <h2>Mot de passe</h2>
        <div class="field"><label for="current_password">Mot de passe actuel</label><input id="current_password" type="password" name="current_password" required></div>
        <div class="field"><label for="password">Nouveau mot de passe</label><input id="password" type="password" name="password" required></div>
        <div class="field"><label for="password_confirmation">Confirmation</label><input id="password_confirmation" type="password" name="password_confirmation" required></div>
        <button class="btn btn-primary" type="submit">Changer le mot de passe</button>
    </form>
</section>
@endunless
@endsection
