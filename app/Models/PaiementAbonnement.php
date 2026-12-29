<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaiementAbonnement extends Model
{
    public const MODES = [
        'wave' => 'Wave',
        'orange_money' => 'Orange Money',
        'mtn_money' => 'MTN Money',
        'especes' => 'Espèces',
        'virement' => 'Virement bancaire',
    ];

    protected $fillable = [
        'agence_id',
        'formule',
        'montant',
        'duree_mois',
        'mode',
        'reference',
        'statut',
        'provider',
        'paye_le',
        'periode_debut',
        'periode_fin',
        'note',
        'enregistre_par',
    ];

    protected function casts(): array
    {
        return [
            'paye_le' => 'date',
            'periode_debut' => 'date',
            'periode_fin' => 'date',
        ];
    }

    public function agence(): BelongsTo
    {
        return $this->belongsTo(Agence::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enregistre_par');
    }

    public function modeLibelle(): string
    {
        return self::MODES[$this->mode] ?? ucfirst($this->mode);
    }
}
