<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bail extends Model
{
    protected $table = 'baux'; // sinon Laravel cherche "bails"
    protected $fillable = ['bien_id', 'locataire_id', 'loyer', 'caution', 'date_debut', 'date_fin', 'jour_echeance', 'premier_mois_suivi'];

    public function statut(): string
    {
        $jour = today()->toDateString();
        if ($this->date_debut > $jour) {
            return 'À venir';
        }

        return $this->date_fin && $this->date_fin < $jour ? 'Terminé' : 'En cours';
    }

    public function bien() { return $this->belongsTo(Bien::class); }
    public function locataire() { return $this->belongsTo(Locataire::class); }
    public function paiements() { return $this->hasMany(Paiement::class); }
}
