<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bien extends Model
{
    protected $fillable = ['proprietaire_id', 'libelle', 'quartier', 'loyer','ensemble_id'];

    public function proprietaire() { return $this->belongsTo(Proprietaire::class); }
    public function baux() { return $this->hasMany(Bail::class); }
    public function scopeLibre($query)
{
    return $query->whereDoesntHave('baux', fn ($q) => $q->whereNull('date_fin')
        ->orWhere('date_fin', '>=', today()->toDateString()));
}
}
