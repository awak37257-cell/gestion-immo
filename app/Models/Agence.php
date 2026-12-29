<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agence extends Model
{
    protected $fillable = ['nom', 'telephone', 'adresse', 'type', 'abonne_jusqu_au', 'statut', 'suspendu_le'];

    protected $attributes = ['statut' => 'actif'];

    protected function casts(): array
    {
        return [
            'abonne_jusqu_au' => 'date',
            'suspendu_le' => 'datetime',
        ];
    }

    public function users() { return $this->hasMany(User::class); }
    public function proprietaires() { return $this->hasMany(Proprietaire::class); }
    public function locataires() { return $this->hasMany(Locataire::class); }

    public function paiementsAbonnement(): HasMany
    {
        return $this->hasMany(PaiementAbonnement::class);
    }

    public function estSuspendue(): bool
    {
        return $this->statut === 'suspendu';
    }

    public function estExpiree(): bool
    {
        if (! $this->abonne_jusqu_au) {
            return true;
        }

        return $this->abonne_jusqu_au->copy()->startOfDay()->lt(today());
    }

    public function estActive(): bool
    {
        return ! $this->estSuspendue() && ! $this->estExpiree();
    }

    /**
     * État affiché dans la console : suspendu, expire ou actif.
     */
    public function etat(): string
    {
        if ($this->estSuspendue()) {
            return 'suspendu';
        }

        return $this->estExpiree() ? 'expire' : 'actif';
    }

    public function etatLibelle(): string
    {
        return [
            'suspendu' => 'Suspendu',
            'expire' => 'Expiré',
            'actif' => 'Actif',
        ][$this->etat()];
    }

    public function etatClass(): string
    {
        return [
            'suspendu' => 'pill-rose',
            'expire' => 'pill-amber',
            'actif' => 'pill-green',
        ][$this->etat()];
    }

    /**
     * Jours restants avant l'échéance (négatif si l'abonnement est dépassé).
     */
    public function joursRestants(): ?int
    {
        if (! $this->abonne_jusqu_au) {
            return null;
        }

        $expiry = $this->abonne_jusqu_au->copy()->startOfDay();

        return (int) round(($expiry->getTimestamp() - today()->getTimestamp()) / 86400);
    }
}
