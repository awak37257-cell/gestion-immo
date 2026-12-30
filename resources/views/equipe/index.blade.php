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




@endsection
