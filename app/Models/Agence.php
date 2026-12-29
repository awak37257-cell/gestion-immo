<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agence extends Model
{
    public const FORMULES = [
        'essai' => [
            'nom' => 'Essai',
            'prix' => 0,
            'max_biens' => 5,
            'max_utilisateurs' => 2,
            'description' => 'Pour découvrir ImmoSuite avec jusqu’à 5 biens et 2 utilisateurs.',
        ],
        'standard' => [
            'nom' => 'Standard',
            'prix' => 15000,
            'max_biens' => 30,
            'max_utilisateurs' => 5,
            'description' => 'Idéal pour les agences en croissance (30 biens, 5 utilisateurs).',
        ],
        'pro' => [
            'nom' => 'Pro',
            'prix' => 35000,
            'max_biens' => null,
            'max_utilisateurs' => null,
            'description' => 'Biens et utilisateurs illimités pour les agences structurées.',
        ],
    ];

    protected $fillable = ['nom', 'telephone', 'adresse', 'type', 'formule', 'abonne_jusqu_au', 'statut', 'suspendu_le'];

    protected $attributes = ['statut' => 'actif', 'formule' => 'essai'];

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

    public function formuleInfo(): array
    {
        return self::FORMULES[$this->formule] ?? self::FORMULES['essai'];
    }

    public function nombreBiens(): int
    {
        return Bien::whereHas('proprietaire', fn ($q) => $q->where('agence_id', $this->id))->count();
    }

    public function nombreUtilisateurs(): int
    {
        return $this->users()->count();
    }

    public function peutAjouterBien(): bool
    {
        $max = $this->formuleInfo()['max_biens'];

        return $max === null || $this->nombreBiens() < $max;
    }

    public function peutAjouterUtilisateur(): bool
    {
        $max = $this->formuleInfo()['max_utilisateurs'];

        return $max === null || $this->nombreUtilisateurs() < $max;
    }
}
