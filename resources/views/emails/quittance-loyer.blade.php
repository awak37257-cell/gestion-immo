<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"></head>
<body style="font-family:Arial,sans-serif;color:#0f172a;line-height:1.5;">
@php
    $bail = $paiement->bail;
    $mois = $paiement->mois ? \Illuminate\Support\Carbon::parse($paiement->mois)->translatedFormat('F Y') : '';
@endphp
<p>Bonjour {{ $bail->locataire->nom }},</p>
<p>Veuillez trouver ci-joint votre quittance de loyer pour le bien <strong>{{ $bail->bien->libelle }}</strong> ({{ $mois }}).</p>
<p>
    <strong>Montant encaissé :</strong> {{ number_format($paiement->montant, 0, ',', ' ') }} FCFA<br>
    <strong>Date de paiement :</strong> {{ $paiement->paye_le ? \Illuminate\Support\Carbon::parse($paiement->paye_le)->format('d/m/Y') : '—' }}<br>
    <strong>Mode de règlement :</strong> {{ \App\Models\Paiement::MODES[$paiement->mode] ?? $paiement->mode }}
</p>
<p>Cordialement,<br>{{ $bail->bien->proprietaire->agence->nom ?? 'ImmoSuite' }}</p>
</body>
</html>
