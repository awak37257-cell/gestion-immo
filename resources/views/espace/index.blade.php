<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mon espace {{ $role === 'locataire' ? 'locataire' : 'propriétaire' }} — ImmoSuite</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-body" style="display:block;padding:28px;max-width:1100px;margin:0 auto;">
    <header style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;gap:16px;flex-wrap:wrap;">
        <div>
            <div class="crumbs">ImmoSuite <span>/</span> Espace {{ $role === 'locataire' ? 'Locataire' : 'Propriétaire' }} (lecture seule)</div>
            <h1 style="margin:4px 0;">Bonjour, {{ $user->name }}</h1>
            <p style="color:var(--muted);margin:0;">{{ $user->agence->nom ?? 'ImmoSuite' }}</p>
        </div>
        <form method="POST" action="/deconnexion">
            @csrf
            <button class="btn btn-light" type="submit">Déconnexion</button>
        </form>
    </header>

    <div class="kpi-grid" style="margin-bottom:20px;">
        @if($role === 'proprietaire')
            <article class="kpi-card">
                <strong>{{ $biens->count() }}</strong>
                <small>Biens en gestion</small>
            </article>
            <article class="kpi-card">
                <strong>{{ number_format($totalBrut, 0, ',', ' ') }} FCFA</strong>
                <small>Loyers encaissés</small>
            </article>
            <article class="kpi-card">
                <strong>{{ number_format($totalCommission, 0, ',', ' ') }} FCFA</strong>
                <small>Commission agence</small>
            </article>
            <article class="kpi-card">
                <strong style="color:#047857;">{{ number_format($totalNet, 0, ',', ' ') }} FCFA</strong>
                <small>Net reversé</small>
            </article>
        @else
            <article class="kpi-card">
                <strong>{{ $baux->count() }}</strong>
                <small>Contrat(s) de bail</small>
            </article>
            <article class="kpi-card">
                <strong>{{ $paiements->count() }}</strong>
                <small>Quittances enregistrées</small>
            </article>
            <article class="kpi-card">
                <strong>{{ number_format($totalBrut, 0, ',', ' ') }} FCFA</strong>
                <small>Total loyers réglés</small>
            </article>
        @endif
    </div>

    <section class="card data-card" style="margin-bottom:20px;">
        <div class="table-tools">
            <strong>{{ $role === 'locataire' ? 'Mes contrats de bail' : 'Mes biens & baux' }}</strong>
        </div>
        @if($baux->isEmpty())
            <div class="empty-state"><p>Aucun contrat enregistré.</p></div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Bien</th><th>Loyer mensuel</th><th>Début</th><th>Échéance</th><th>Statut</th></tr>
                    </thead>
                    <tbody>
                        @foreach($baux as $bail)
                            <tr>
                                <td><strong>{{ $bail->bien->libelle ?? '—' }}</strong> <span class="cell-sub">{{ $bail->bien->quartier ?? '' }}</span></td>
                                <td>{{ number_format($bail->loyer, 0, ',', ' ') }} FCFA</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($bail->date_debut)->format('d/m/Y') }}</td>
                                <td>Le {{ $bail->jour_echeance }}</td>
                                <td><span class="pill pill-green">{{ $bail->statut() }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="card data-card">
        <div class="table-tools">
            <strong>Historique des paiements</strong>
        </div>
        @if($paiements->isEmpty())
            <div class="empty-state"><p>Aucun paiement enregistré.</p></div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Bien</th><th>Mois</th><th>Montant</th><th>Mode</th><th>Payé le</th><th>Quittance</th></tr>
                    </thead>
                    <tbody>
                        @foreach($paiements as $p)
                            <tr>
                                <td>{{ $p->bail->bien->libelle ?? '—' }}</td>
                                <td>{{ $p->mois ? \Illuminate\Support\Carbon::parse($p->mois)->translatedFormat('F Y') : '—' }}</td>
                                <td><strong>{{ number_format($p->montant, 0, ',', ' ') }} FCFA</strong></td>
                                <td>{{ \App\Models\Paiement::MODES[$p->mode] ?? $p->mode }}</td>
                                <td>{{ $p->paye_le ? \Illuminate\Support\Carbon::parse($p->paye_le)->format('d/m/Y') : '—' }}</td>
                                <td><a class="btn btn-light btn-sm" href="{{ route('espace.quittance', $p->id) }}" target="_blank">PDF</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</body>
</html>
