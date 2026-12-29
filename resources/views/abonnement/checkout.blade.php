@extends('layouts.app')
@section('title', 'Paiement en ligne')
@section('content')
<div class="page-head">
    <div>
        <div class="crumbs">ImmoSuite <span>/</span> <a href="{{ route('abonnement.index') }}">Abonnement</a> <span>/</span> Paiement</div>
        <h1>Finaliser le paiement ({{ $paiement->modeLibelle() }})</h1>
        <p>Référence transaction : <strong>{{ $paiement->reference }}</strong></p>
    </div>
</div>

<section class="card" style="padding:24px;max-width:540px;">
    <p style="margin-bottom:12px;">
        <strong>Formule :</strong> {{ ucfirst($paiement->formule ?? 'standard') }} ({{ $paiement->duree_mois }} mois)<br>
        <strong>Montant à régler :</strong> {{ number_format($paiement->montant, 0, ',', ' ') }} FCFA<br>
        <strong>Nouvelle échéance après validation :</strong> {{ $paiement->periode_fin?->format('d/m/Y') }}
    </p>

    <form method="POST" action="{{ route('abonnement.simuler', $paiement->reference) }}" style="display:flex;gap:12px;flex-wrap:wrap;margin-top:18px;">
        @csrf
        <button class="btn btn-primary" type="submit" name="action" value="valider">Confirmer le paiement {{ $paiement->modeLibelle() }}</button>
        <button class="btn btn-light" type="submit" name="action" value="annuler">Annuler</button>
    </form>
</section>
@endsection
