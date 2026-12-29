<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RappelLoyer extends Model
{
    protected $table = 'rappels_loyers';

    protected $fillable = [
        'agence_id',
        'bail_id',
        'locataire_id',
        'mois',
        'canal',
        'destinataire',
        'message',
        'statut',
        'envoye_le',
    ];

    protected function casts(): array
    {
        return ['envoye_le' => 'datetime'];
    }

    public function bail(): BelongsTo
    {
        return $this->belongsTo(Bail::class);
    }

    public function locataire(): BelongsTo
    {
        return $this->belongsTo(Locataire::class);
    }
}
