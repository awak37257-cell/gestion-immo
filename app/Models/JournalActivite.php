<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalActivite extends Model
{
    public $timestamps = false;

    protected $table = 'journaux_activite';

    protected $fillable = [
        'agence_id',
        'user_id',
        'action',
        'cible_type',
        'cible_id',
        'description',
        'donnees',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'donnees' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function enregistrer(
        int $agenceId,
        ?int $userId,
        string $action,
        string $cibleType,
        ?int $cibleId,
        string $description,
        array $donnees = []
    ): self {
        return self::create([
            'agence_id' => $agenceId,
            'user_id' => $userId,
            'action' => $action,
            'cible_type' => $cibleType,
            'cible_id' => $cibleId,
            'description' => $description,
            'donnees' => $donnees ?: null,
            'created_at' => now(),
        ]);
    }
}
