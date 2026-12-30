<?php

namespace App\Http\Controllers;

use App\Mail\AccesOrganisation;
use App\Models\AccountRequest;
use App\Models\Agence;
use App\Models\Bien;
use App\Models\Locataire;
use App\Models\PaiementAbonnement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class SuperAdminController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeSuperAdmin($request);

        $agences = Agence::withCount(['users', 'proprietaires', 'locataires'])
            ->with(['users' => fn ($query) => $query->latest()->limit(1)])
            ->latest()
            ->get();

        $agencyCount = $agences->where('type', 'agence')->count();
        $ownerCount = $agences->where('type', 'proprietaire')->count();
        $growth = $agences->count() > 0
            ? (int) round($agences->where('created_at', '>=', now()->subDays(30))->count() * 100 / max($agences->count(), 1))
            : 0;

        $growthData = collect(range(11, 0))->map(function (int $monthsAgo) {
            $month = Carbon::now()->subMonths($monthsAgo)->startOfMonth();

            return [
                'label' => $month->translatedFormat('M'),
                'value' => Agence::whereYear('created_at', $month->year)
                    ->whereMonth('created_at', $month->month)
                    ->count(),
            ];
        });

        $accountRequests = AccountRequest::latest()->take(8)->get();
        $pendingRequests = AccountRequest::where('status', 'pending')->count();

        $comptesEnRetard = $agences
            ->filter(fn (Agence $agence) => $agence->estExpiree() || $agence->estSuspendue())
            ->sortBy(fn (Agence $agence) => $agence->abonne_jusqu_au?->getTimestamp() ?? 0)
            ->values();

        return view('admin.index', [
            'agences' => $agences,
            'accountsCount' => User::count(),
            'agencyCount' => $agencyCount,
            'ownerCount' => $ownerCount,
            'propertyCount' => Bien::count(),
            'tenantCount' => Locataire::count(),
            'growth' => $growth,
            'growthData' => $growthData,
            'accountRequests' => $accountRequests,
            'pendingRequests' => $pendingRequests,
            'comptesEnRetard' => $comptesEnRetard->take(8),
            'expiredCount' => $agences->filter(fn (Agence $agence) => $agence->etat() === 'expire')->count(),
            'suspendedCount' => $agences->filter(fn (Agence $agence) => $agence->etat() === 'suspendu')->count(),
            'lateCount' => $comptesEnRetard->count(),
            'derniersPaiements' => PaiementAbonnement::with('agence')->latest('paye_le')->latest('id')->take(5)->get(),
        ]);
    }

    public function requests(Request $request): View
    {
        $this->authorizeSuperAdmin($request);

        $counts = [
            'toutes' => AccountRequest::count(),
            'pending' => AccountRequest::where('status', 'pending')->count(),
            'approved' => AccountRequest::where('status', 'approved')->count(),
            'rejected' => AccountRequest::where('status', 'rejected')->count(),
        ];

        $statut = (string) $request->query('statut', 'toutes');
        if (! array_key_exists($statut, $counts)) {
            $statut = 'toutes';
        }

        $query = AccountRequest::with('processor')->latest();
        if ($statut !== 'toutes') {
            $query->where('status', $statut);
        }

        return view('admin.demandes.index', [
            'accountRequests' => $query->get(),
            'statut' => $statut,
            'counts' => $counts,
        ]);
    }

    public function payments(Request $request): View
    {
        $this->authorizeSuperAdmin($request);

        $paiements = PaiementAbonnement::with(['agence', 'auteur'])
            ->orderByDesc('paye_le')
            ->orderByDesc('id')
            ->get();

        $startOfMonth = now()->startOfMonth()->toDateString();
        $endOfMonth = now()->endOfMonth()->toDateString();

        return view('admin.paiements.index', [
            'paiements' => $paiements,
            'totalPaye' => (int) $paiements->sum('montant'),
            'totalMois' => (int) $paiements
                ->filter(fn (PaiementAbonnement $paiement) => $paiement->paye_le->toDateString() >= $startOfMonth
                    && $paiement->paye_le->toDateString() <= $endOfMonth)
                ->sum('montant'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeSuperAdmin($request);

        $accountRequest = $request->integer('demande')
            ? AccountRequest::where('status', 'pending')->findOrFail($request->integer('demande'))
            : null;

        return view('admin.create', compact('accountRequest'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        $data = $request->validate([
            'type' => ['required', 'in:agence,proprietaire'],
            'formule' => ['nullable', 'in:essai,standard,pro'],
            'nom_agence' => ['required', 'string', 'max:150'],
            'name' => ['required', 'string', 'max:150'],
            'telephone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'request_id' => ['nullable', 'integer', 'exists:account_requests,id'],
        ]);

        $agence = DB::transaction(function () use ($data, $request) {
            $agence = Agence::create([
                'type' => $data['type'],
                'nom' => $data['nom_agence'],
                'telephone' => $data['telephone'],
                'statut' => 'actif',
                'formule' => $data['formule'] ?? 'essai',
                'abonne_jusqu_au' => now()->addDays(30)->toDateString(),
            ]);

            $proprietaireId = null;
            if ($data['type'] === 'proprietaire') {
                $proprietaire = $agence->proprietaires()->create([
                    'nom' => $data['name'],
                    'telephone' => $data['telephone'],
                    'taux_commission' => 0,
                ]);
                $proprietaireId = $proprietaire->id;
            }

            $agence->users()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'gerant',
                'proprietaire_id' => $proprietaireId,
            ]);

            if (! empty($data['request_id'])) {
                AccountRequest::whereKey($data['request_id'])
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'approved',
                        'processed_at' => now(),
                        'processed_by' => $request->user()->id,
                    ]);
            }

            return $agence;
        });

        // Un échec d'envoi ne doit pas annuler un compte déjà créé.
        rescue(fn () => Mail::to($data['email'])->send(new AccesOrganisation($agence, $data['email'])));

        return redirect()->route('admin.index')
            ->with('status', 'Le compte a été créé et peut se connecter immédiatement.');
    }

    public function rejectRequest(Request $request, AccountRequest $accountRequest): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        if ($accountRequest->status === 'pending') {
            $accountRequest->update([
                'status' => 'rejected',
                'processed_at' => now(),
                'processed_by' => $request->user()->id,
            ]);
        }

        $redirect = str_contains((string) $request->headers->get('referer'), '/admin/demandes')
            ? redirect()->route('admin.requests.index')
            : redirect()->route('admin.index');

        return $redirect->with('status', 'La demande a été refusée.');
    }

    private function authorizeSuperAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'super_admin', 403);
    }
}
