<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('locataire_id')->nullable()->after('proprietaire_id')->constrained('locataires')->nullOnDelete();
        });

        Schema::create('rappels_loyers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agence_id')->constrained('agences')->cascadeOnDelete();
            $table->foreignId('bail_id')->constrained('baux')->cascadeOnDelete();
            $table->foreignId('locataire_id')->constrained('locataires')->cascadeOnDelete();
            $table->string('mois', 7);
            $table->string('canal', 20);
            $table->string('destinataire', 40);
            $table->text('message');
            $table->string('statut', 20)->default('envoye');
            $table->timestamp('envoye_le')->nullable();
            $table->timestamps();
            $table->unique(['bail_id', 'mois', 'canal']);
        });

        Schema::create('journaux_activite', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agence_id')->constrained('agences')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);
            $table->string('cible_type', 50);
            $table->unsignedBigInteger('cible_id')->nullable();
            $table->string('description');
            $table->json('donnees')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['agence_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journaux_activite');
        Schema::dropIfExists('rappels_loyers');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('locataire_id');
        });
    }
};
