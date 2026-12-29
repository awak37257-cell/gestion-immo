<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Proprietaire extends Model
{
    protected $fillable = ['agence_id', 'nom', 'telephone', 'taux_commission'];

    public function agence() { return $this->belongsTo(Agence::class); }
    public function biens() { return $this->hasMany(Bien::class); }
}
