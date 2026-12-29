<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'agence_id', 'proprietaire_id', 'locataire_id', 'role', 'droits', 'actif'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const DROITS = [
        'encaisser_loyers' => 'Encaisser les loyers',
        'gerer_biens' => 'Ajouter / gérer les biens',
        'gerer_locataires' => 'Gérer les locataires',
        'gerer_contrats' => 'Gérer les contrats de bail',
        'voir_impayes' => 'Consulter les impayés',
        'voir_reversements' => 'Consulter les reversements',
    ];

    protected $attributes = ['actif' => true];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'droits' => 'array',
            'actif' => 'boolean',
        ];
    }

    public function aDroit(string $droit): bool
    {
        if ($this->role === 'gerant') {
            return true;
        }

        if ($this->role !== 'agent') {
            return false;
        }

        if ($this->droits === null) {
            return in_array($droit, ['encaisser_loyers', 'voir_impayes'], true);
        }

        return (bool) ($this->droits[$droit] ?? false);
    }
    public function estLectureSeule(): bool
    {
        return in_array($this->role, ['locataire', 'proprietaire'], true);
    }

    public function agence() { return $this->belongsTo(Agence::class); }
    public function proprietaire() { return $this->belongsTo(Proprietaire::class); }
    public function locataire() { return $this->belongsTo(Locataire::class); }
}
