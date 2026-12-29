<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locataires', function (Blueprint $table) {
            $table->string('email')->nullable();
            $table->foreignId('proprietaire_id')->nullable()->constrained('proprietaires')->nullOnDelete();
        });
        Schema::table('baux', function (Blueprint $table) {
            $table->date('premier_mois_suivi')->nullable();
            $table->index(['bien_id', 'date_debut']);
        });
        Schema::table('paiements', function (Blueprint $table) {
            $table->decimal('taux_commission', 5, 2)->default(0);
            $table->boolean('taux_estime')->default(false);
            $table->unsignedInteger('revision')->default(1);
            $table->index(['bail_id', 'mois']);
        });

        // Le taux historique n'était pas enregistré. Figer celui de la reprise une seule fois.
        DB::table('paiements')->update([
            'taux_estime' => true,
            'taux_commission' => DB::raw('(SELECT p.taux_commission FROM baux b JOIN biens i ON i.id = b.bien_id JOIN proprietaires p ON p.id = i.proprietaire_id WHERE b.id = paiements.bail_id)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->dropIndex(['bail_id', 'mois']);
            $table->dropColumn(['taux_commission', 'taux_estime', 'revision']);
        });
        Schema::table('baux', function (Blueprint $table) {
            $table->dropIndex(['bien_id', 'date_debut']);
            $table->dropColumn('premier_mois_suivi');
        });
        Schema::table('locataires', function (Blueprint $table) {
            $table->dropConstrainedForeignId('proprietaire_id');
            $table->dropColumn('email');
        });
    }
};