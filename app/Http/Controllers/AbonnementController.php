<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use App\Models\PaiementAbonnement;
use App\Services\AgregateurPaiement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AbonnementController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->role === 'gerant', 403);
        $agence = $user->agence;

        return view('abonnement.index', [
            'agence' => $agence,
            'formuleActuelle' => $agence->formuleInfo(),
            'formules' => Agence::FORMULES,
            'nbBiens' => $agence->nombreBiens(),
            'nbUtilisateurs' => $agence->nombreUtilisateurs(),
            'modes' => AgregateurPaiement::MODES_EN_LIGNE,
            'historique' => $agence->paiementsAbonnement()->latest()->take(15)->get(),
        ]);
    }

    public function payer(Request $request, AgregateurPaiement $agregateur): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'gerant', 403);

        $data = $request->validate([
            'formule' => ['required', Rule::in(['standard', 'pro'])],
            'duree_mois' => ['required', 'integer', Rule::in([1, 3, 6, 12])],
            'mode' => ['required', Rule::in(array_keys(AgregateurPaiement::MODES_EN_LIGNE))],
        ]);

        $resultat = $agregateur->initier(
            $user->agence,
            $data['formule'],
            (int) $data['duree_mois'],
            $data['mode'],
            $user
        );

        return redirect()->away($resultat['checkout_url']);
    }

    public function checkout(Request $request, string $reference): View
    {
        $user = $request->user();
        abort_unless($user->role === 'gerant', 403);

        $paiement = PaiementAbonnement::where('agence_id', $user->agence_id)
            ->where('reference', $reference)
            ->firstOrFail();

        return view('abonnement.checkout', compact('paiement'));
    }

    public function simuler(Request $request, AgregateurPaiement $agregateur, string $reference): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'gerant', 403);

        $paiement = PaiementAbonnement::where('agence_id', $user->agence_id)
            ->where('reference', $reference)
            ->firstOrFail();

        $action = $request->input('action') === 'valider' ? 'valide' : 'echoue';
        $agregateur->traiterCallback($paiement->reference, $action);

        if ($action === 'valide') {
            return redirect()->route('abonnement.index')
                ->with('status', 'Paiement confirmé ! Votre abonnement a été renouvelé automatiquement.');
        }

        return redirect()->route('abonnement.index')
            ->withErrors(['paiement' => 'Le paiement a été annulé ou refusé.']);
    }

    public function webhook(Request $request, AgregateurPaiement $agregateur): JsonResponse
    {
        $secret = (string) config('services.paiement.webhook_secret');
        $signature = (string) $request->header('X-Signature', '');
        $attendue = hash_hmac('sha256', $request->getContent(), $secret);

        if ($secret !== '' && ! hash_equals($attendue, $signature)) {
            return response()->json(['message' => 'Signature invalide.'], 401);
        }

        $data = $request->validate([
            'reference' => ['required', 'string', 'max:100'],
            'statut' => ['required', Rule::in(['valide', 'echoue'])],
        ]);

        $paiement = $agregateur->traiterCallback($data['reference'], $data['statut']);
        if (! $paiement) {
            return response()->json(['message' => 'Transaction introuvable.'], 404);
        }

        return response()->json([
            'reference' => $paiement->reference,
            'statut' => $paiement->statut,
            'abonne_jusqu_au' => $paiement->agence->abonne_jusqu_au?->toDateString(),
        ]);
    }
}
