<?php

namespace App\Http\Controllers;

use App\Models\Bail;
use App\Models\Bien;
use App\Models\Paiement;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class EspaceLectureController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->estLectureSeule(), 403);

        if ($user->role === 'locataire') {
            $baux = Bail::with(['bien.proprietaire'])
                ->where('locataire_id', $user->locataire_id)
                ->whereHas('locataire', fn ($q) => $q->where('agence_id', $user->agence_id))
                ->latest('date_debut')
                ->get();

            $paiements = Paiement::with(['bail.bien'])
                ->whereIn('bail_id', $baux->pluck('id'))
                ->latest('paye_le')
                ->get();

            return view('espace.index', [
                'user' => $user,
                'role' => 'locataire',
                'baux' => $baux,
                'paiements' => $paiements,
                'biens' => collect(),
                'totalBrut' => (int) $paiements->sum('montant'),
                'totalCommission' => 0,
                'totalNet' => (int) $paiements->sum('montant'),
            ]);
        }

        $biens = Bien::where('proprietaire_id', $user->proprietaire_id)
            ->whereHas('proprietaire', fn ($q) => $q->where('agence_id', $user->agence_id))
            ->latest('id')
            ->get();

        $baux = Bail::with(['bien', 'locataire'])
            ->whereIn('bien_id', $biens->pluck('id'))
            ->latest('date_debut')
            ->get();

        $paiements = Paiement::with(['bail.bien', 'bail.locataire'])
            ->whereIn('bail_id', $baux->pluck('id'))
            ->latest('paye_le')
            ->get();

        $totalBrut = (int) $paiements->sum('montant');
        $totalCommission = (int) $paiements->sum(fn (Paiement $p) => $p->commission());

        return view('espace.index', [
            'user' => $user,
            'role' => 'proprietaire',
            'biens' => $biens,
            'baux' => $baux,
            'paiements' => $paiements,
            'totalBrut' => $totalBrut,
            'totalCommission' => $totalCommission,
            'totalNet' => $totalBrut - $totalCommission,
        ]);
    }

    public function quittance(Request $request, int $id): Response
    {
        $user = $request->user();
        abort_unless($user->estLectureSeule(), 403);

        $paiement = Paiement::with(['bail.bien.proprietaire.agence', 'bail.locataire'])
            ->whereHas('bail', function ($q) use ($user) {
                if ($user->role === 'locataire') {
                    $q->where('locataire_id', $user->locataire_id)
                        ->whereHas('locataire', fn ($l) => $l->where('agence_id', $user->agence_id));
                } else {
                    $q->whereHas('bien', fn ($b) => $b->where('proprietaire_id', $user->proprietaire_id)
                        ->whereHas('proprietaire', fn ($p) => $p->where('agence_id', $user->agence_id)));
                }
            })
            ->findOrFail($id);

        $html = view('location.quittance-pdf', compact('paiement'))->render();
        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="quittance-'.$paiement->id.'.pdf"',
        ]);
    }
}
