<?php

namespace App\Http\Controllers;

use App\Mail\QuittanceLoyerMail;
use App\Models\Paiement;
use App\Services\EcheancierLoyer;
use App\Services\Portefeuille;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class SuiviLoyersController extends Controller
{
    public function impayes(Request $request, Portefeuille $p, EcheancierLoyer $calcul): View
    {
        $mois = $this->moisValide($request->query('mois'));
        $bilan = $calcul->bilan($p, $mois);

        return view('location.impayes', [
            'mois' => $mois,
            'lignes' => $bilan['lignes'],
            'reprises' => $bilan['reprises'],
            'totalRetard' => $bilan['totalRetard'],
            'totalMois' => $bilan['totalMois'],
            'enRetard' => $bilan['enRetard'],
        ]);
    }

    public function reversements(Request $request, Portefeuille $p): View
    {
        $brut = $request->query('mois');
        $mois = $brut === 'tous' ? 'tous' : $this->moisValide($brut);

        $paiements = $p->paiements()
            ->with(['bail.bien.proprietaire', 'bail.locataire'])
            ->when($mois !== 'tous', fn ($q) => $q->where('mois', $mois.'-01'))
            ->latest('paye_le')
            ->get();

        $lignes = $paiements
            ->groupBy(fn (Paiement $v) => $v->bail->bien->proprietaire_id)
            ->map(function ($groupe) {
                $proprietaire = $groupe->first()->bail->bien->proprietaire;
                $totalBrut = (int) $groupe->sum('montant');
                $totalCommission = (int) $groupe->sum(fn (Paiement $v) => $v->commission());

                return [
                    'proprietaire' => $proprietaire,
                    'brut' => $totalBrut,
                    'commission' => $totalCommission,
                    'net' => $totalBrut - $totalCommission,
                    'nombre' => $groupe->count(),
                    'paiements' => $groupe,
                ];
            })
            ->sortByDesc('net')
            ->values();

        return view('location.reversements', [
            'mois' => $mois,
            'lignes' => $lignes,
            'totalBrut' => (int) $lignes->sum('brut'),
            'totalCommission' => (int) $lignes->sum('commission'),
            'totalNet' => (int) $lignes->sum('net'),
            'isOwner' => $p->ownerId !== null,
        ]);
    }

    public function quittance(Portefeuille $p, int $id): Response
    {
        $paiement = $this->chargerPaiement($p, $id);
        $pdf = $this->genererPdfQuittance($paiement);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="quittance-'.$paiement->id.'.pdf"',
        ]);
    }

    public function envoyerQuittanceEmail(Portefeuille $p, int $id): RedirectResponse
    {
        $paiement = $this->chargerPaiement($p, $id);
        $email = $paiement->bail?->locataire?->email;

        if (! $email) {
            return back()->withErrors(['email' => "Ce locataire n'a pas d'adresse e-mail enregistrée."]);
        }

        $pdf = $this->genererPdfQuittance($paiement);
        Mail::to($email)->send(new QuittanceLoyerMail($paiement, $pdf));

        return back()->with('status', "La quittance a été envoyée par e-mail à {$email}.");
    }

    private function chargerPaiement(Portefeuille $p, int $id): Paiement
    {
        return $p->paiements()
            ->with(['bail.bien.proprietaire.agence', 'bail.locataire', 'user'])
            ->findOrFail($id);
    }

    private function genererPdfQuittance(Paiement $paiement): string
    {
        $html = view('location.quittance-pdf', compact('paiement'))->render();

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    private function moisValide(?string $mois): string
    {
        if ($mois && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mois)) {
            return $mois;
        }

        return today()->format('Y-m');
    }
}
