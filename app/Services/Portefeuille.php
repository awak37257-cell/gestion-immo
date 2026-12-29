<?php

namespace App\Services;

use App\Models\Bail;
use App\Models\Bien;
use App\Models\Locataire;
use App\Models\Paiement;
use App\Models\Proprietaire;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class Portefeuille
{
    public readonly ?int $ownerId;
    public readonly User $user;

    public function __construct(Request $request)
    {
        $user = $this->user = $request->user();
        $agence = $user->load('agence')->agence;
        abort_unless($agence && ! $agence->estSuspendue() && in_array($user->role, ['gerant', 'agent'], true), 403);
        $this->ownerId = $agence->type === 'proprietaire' ? $user->proprietaire_id : null;
        if ($agence->type === 'proprietaire') {
            abort_unless($this->ownerId && $agence->proprietaires()->whereKey($this->ownerId)->exists(), 403);
        }
    }

    public function proprietaires(): Builder
    {
        return Proprietaire::where('agence_id', $this->user->agence_id)
            ->when($this->ownerId, fn ($q, $id) => $q->whereKey($id));
    }

    public function locataires(): Builder
    {
        return Locataire::where('agence_id', $this->user->agence_id)
            ->when($this->ownerId, fn ($q, $id) => $q->where(fn ($sub) => $sub
                ->where('proprietaire_id', $id)
                ->orWhereHas('baux.bien', fn ($bien) => $bien->where('proprietaire_id', $id))));
    }

    public function biens(): Builder
    {
        return Bien::whereIn('proprietaire_id', $this->proprietaires()->select('id'));
    }

    public function baux(): Builder
    {
        return Bail::whereIn('bien_id', $this->biens()->select('id'))
            ->whereHas('locataire', fn ($q) => $q->where('agence_id', $this->user->agence_id));
    }

    public function paiements(): Builder
    {
        return Paiement::whereIn('bail_id', $this->baux()->select('id'));
    }
}