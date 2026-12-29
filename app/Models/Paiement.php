<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Paiement extends Model
{
    protected $fillable = ['bail_id', 'user_id', 'mois', 'montant', 'mode', 'paye_le'];

    public function bail() { return $this->belongsTo(Bail::class); }
    public function user() { return $this->belongsTo(User::class); }
}
