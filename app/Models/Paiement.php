<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Paiement extends Model
{
    public const MODES = ['wave' => 'Wave', 'orange_money' => 'Orange Money', 'mtn_money' => 'MTN Money', 'especes' => 'Espèces'];

    protected $fillable = ['bail_id', 'user_id', 'mois', 'montant', 'mode', 'paye_le', 'taux_commission'];

    public function commission(): int
    {
        $centiemes = (int) round($this->taux_commission * 100);

        return intdiv($this->montant * $centiemes + 5000, 10000);
    }

    public function bail() { return $this->belongsTo(Bail::class); }
    public function user() { return $this->belongsTo(User::class); }
}
