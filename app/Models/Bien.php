<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bien extends Model
{
    protected $fillable = ['proprietaire_id', 'libelle', 'quartier', 'loyer'];

    public function proprietaire() { return $this->belongsTo(Proprietaire::class); }
    public function baux() { return $this->hasMany(Bail::class); }
}
