<?php

namespace App\Http\Controllers;

use App\Mail\QuittanceLoyerMail;
use App\Models\Bail;
use App\Models\JournalActivite;
use App\Models\Paiement;
use App\Models\RappelLoyer;
use App\Services\EcheancierLoyer;
use App\Services\NotificationClient;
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
        abort_unless($p->user->aDroit('voir_impayes'), 403);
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
        abort_unless($p->user->aDroit('voir_reversements'), 403);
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

    public function rappeler(
        Request $request,
        Portefeuille $p,
        EcheancierLoyer $calcul,
        NotificationClient $client,
        int $bailId
    ): RedirectResponse {
        abort_unless($p->user->aDroit('voir_impayes'), 403);

        $data = $request->validate([
            'canal' => ['required', 'in:sms,whatsapp'],
            'mois' => ['nullable', 'date_format:Y-m'],
        ]);

        $bail = $p->baux()->with(['bien', 'locataire', 'paiements'])->findOrFail($bailId);
        $mois = $this->moisValide($data['mois'] ?? null);
        $paye = (int) $bail->paiements->filter(fn ($v) => substr($v->mois, 0, 7) === $mois)->sum('montant');
        $periode = $calcul->periode($bail, $mois, $paye);
        $solde = $periode ? $periode['solde'] : $bail->loyer;

        if (! $bail->locataire?->telephone) {
            return back()->withErrors(['rappel' => 'Ce locataire n’a pas de numéro de téléphone.']);
        }

        $message = sprintf(
            'Bonjour %s, rappel pour le loyer de %s (%s) : reste à payer %s FCFA. Merci.',
            $bail->locataire->nom,
            $bail->bien->libelle,
            $mois,
            number_format($solde, 0, ',', ' ')
        );

        $ok = $client->envoyer($data['canal'], $bail->locataire->telephone, $message);

        RappelLoyer::updateOrCreate(
            ['bail_id' => $bail->id, 'mois' => $mois, 'canal' => $data['canal']],
            [
                'agence_id' => $p->user->agence_id,
                'locataire_id' => $bail->locataire_id,
                'destinataire' => $bail->locataire->telephone,
                'message' => $message,
                'statut' => $ok ? 'envoye' : 'echoue',
                'envoye_le' => now(),
            ]
        );

        JournalActivite::enregistrer(
            $p->user->agence_id,
            $p->user->id,
            'rappel.envoye',
            'Bail',
            $bail->id,
            "Rappel {$data['canal']} envoyé à {$bail->locataire->nom} ({$mois})"
        );

        return back()->with('status', "Rappel {$data['canal']} envoyé à {$bail->locataire->nom}.");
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
