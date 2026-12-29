<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Quittance de loyer #{{ $paiement->id }}</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; color: #0f172a; font-size: 12px; line-height: 1.5; margin: 32px; }
        .header { border-bottom: 2px solid #4f46e5; padding-bottom: 14px; margin-bottom: 24px; }
        .header h1 { margin: 0; font-size: 20px; color: #1e1b4b; }
        .header p { margin: 4px 0 0; color: #475569; font-size: 11px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 22px; }
        .meta td { width: 50%; vertical-align: top; padding: 10px 12px; border: 1px solid #e2e8f0; background: #f8fafc; }
        .label { font-size: 10px; text-transform: uppercase; letter-spacing: .06em; color: #64748b; margin-bottom: 4px; }
        .value { font-size: 12px; font-weight: bold; color: #0f172a; }
        .table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        .table th, .table td { border: 1px solid #cbd5e1; padding: 10px 12px; text-align: left; }
        .table th { background: #f1f5f9; font-size: 11px; text-transform: uppercase; color: #334155; }
        .total { text-align: right; font-size: 15px; font-weight: bold; color: #047857; }
        .footer { margin-top: 28px; padding-top: 14px; border-top: 1px solid #e2e8f0; font-size: 11px; color: #475569; }
        .signature { margin-top: 26px; text-align: right; font-size: 11px; }
    </style>
</head>
<body>
@php
    $bail = $paiement->bail;
    $bien = $bail->bien;
    $proprietaire = $bien->proprietaire;
    $agence = $proprietaire->agence;
    $locataire = $bail->locataire;
    $mois = $paiement->mois ? \Illuminate\Support\Carbon::parse($paiement->mois)->translatedFormat('F Y') : '—';
    $payeLe = $paiement->paye_le ? \Illuminate\Support\Carbon::parse($paiement->paye_le)->format('d/m/Y') : '—';
    $mode = \App\Models\Paiement::MODES[$paiement->mode] ?? $paiement->mode;
@endphp

    <div class="header">
        <h1>QUITTANCE DE LOYER N° {{ str_pad((string) $paiement->id, 5, '0', STR_PAD_LEFT) }}</h1>
        <p>{{ $agence->nom ?? 'ImmoSuite' }} · Tél. {{ $agence->telephone ?? '—' }} · Édition révision {{ $paiement->revision ?? 1 }}</p>
    </div>

    <table class="meta">
        <tr>
            <td>
                <div class="label">Bailleur / Agence</div>
                <div class="value">{{ $agence->nom ?? $proprietaire->nom }}</div>
                <div>Propriétaire : {{ $proprietaire->nom ?? '—' }}</div>
                <div>Téléphone : {{ $agence->telephone ?? $proprietaire->telephone ?? '—' }}</div>
            </td>
            <td>
                <div class="label">Locataire</div>
                <div class="value">{{ $locataire->nom ?? '—' }}</div>
                <div>Téléphone : {{ $locataire->telephone ?? '—' }}</div>
                @if($locataire->email)
                    <div>E-mail : {{ $locataire->email }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table class="table">
        <thead>
            <tr>
                <th>Désignation</th>
                <th>Bien loué</th>
                <th>Période</th>
                <th>Mode</th>
                <th>Montant</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Loyer encaissé (payé le {{ $payeLe }})</td>
                <td>{{ $bien->libelle }} ({{ $bien->quartier }})</td>
                <td>{{ ucfirst($mois) }}</td>
                <td>{{ $mode }}</td>
                <td><strong>{{ number_format($paiement->montant, 0, ',', ' ') }} FCFA</strong></td>
            </tr>
        </tbody>
    </table>

    <div class="total">
        Total acquitté : {{ number_format($paiement->montant, 0, ',', ' ') }} FCFA
    </div>

    <div class="footer">
        Je soussigné(e) {{ $agence->nom ?? $proprietaire->nom }}, reconnais avoir reçu de {{ $locataire->nom }} la somme de
        <strong>{{ number_format($paiement->montant, 0, ',', ' ') }} FCFA</strong> au titre du loyer de <strong>{{ $mois }}</strong>
        pour le bien situé à {{ $bien->quartier }}. Dont quittance, sous réserve de tous autres droits.
    </div>

    <div class="signature">
        Fait le {{ now()->format('d/m/Y') }}<br>
        <strong>{{ $agence->nom ?? 'La Direction' }}</strong>
    </div>
</body>
</html>
