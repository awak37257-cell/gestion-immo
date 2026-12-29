<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Locataire extends Model
{
    protected $fillable = ['agence_id', 'nom', 'telephone', 'email', 'proprietaire_id'];

    public function agence() { return $this->belongsTo(Agence::class); }
    public function baux() { return $this->hasMany(Bail::class); }
}
