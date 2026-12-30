<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ensemble extends Model
{
    public const TYPES = ['immeuble' => 'Immeuble', 'cour' => 'Cour commune'];

    protected $fillable = ['proprietaire_id', 'type', 'nom', 'quartier'];

    public function biens() { return $this->hasMany(Bien::class); }
    public function proprietaire() { return $this->belongsTo(Proprietaire::class); }
}