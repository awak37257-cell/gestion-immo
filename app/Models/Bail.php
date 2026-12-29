<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bail extends Model
{
    protected $table = 'baux'; // sinon Laravel cherche "bails"
    protected $fillable = ['bien_id', 'locataire_id', 'loyer', 'caution', 'date_debut', 'date_fin', 'jour_echeance'];

    public function bien() { return $this->belongsTo(Bien::class); }
    public function locataire() { return $this->belongsTo(Locataire::class); }
    public function paiements() { return $this->hasMany(Paiement::class); }
}
