<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agences', function (Blueprint $table) {
            $table->date('abonne_jusqu_au')->nullable();
            $table->string('statut', 20)->default('actif');
            $table->timestamp('suspendu_le')->nullable();
        });

        DB::table('agences')->select('id', 'created_at')->orderBy('id')->get()->each(function ($agence) {
            $base = $agence->created_at ? Carbon::parse($agence->created_at) : now();

            DB::table('agences')->where('id', $agence->id)->update([
                'abonne_jusqu_au' => $base->copy()->addDays(30)->toDateString(),
            ]);
        });

        Schema::create('paiement_abonnements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agence_id')->constrained('agences')->cascadeOnDelete();
            $table->unsignedInteger('montant');
            $table->unsignedTinyInteger('duree_mois')->default(1);
            $table->string('mode', 30)->default('especes');
            $table->date('paye_le');
            $table->date('periode_debut');
            $table->date('periode_fin');
            $table->string('note')->nullable();
            $table->foreignId('enregistre_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paiement_abonnements');

        Schema::table('agences', function (Blueprint $table) {
            $table->dropColumn(['abonne_jusqu_au', 'statut', 'suspendu_le']);
        });
    }
};
