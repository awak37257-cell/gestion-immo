<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agences', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('telephone');
            $table->enum('type', ['agence', 'proprietaire'])->default('proprietaire');
            $table->string('adresse')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('agence_id')->nullable()->constrained('agences');
            $table->enum('role', ['gerant', 'agent'])->default('agent');
        });

        Schema::create('proprietaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agence_id')->constrained('agences');
            $table->string('nom');
            $table->string('telephone');
            $table->decimal('taux_commission', 5, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('locataires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agence_id')->constrained('agences');
            $table->string('nom');
            $table->string('telephone');
            $table->timestamps();
        });

        Schema::create('biens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaire_id')->constrained('proprietaires');
            $table->string('libelle');
            $table->string('quartier');
            $table->unsignedInteger('loyer');
            $table->timestamps();
        });

        Schema::create('baux', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bien_id')->constrained('biens');
            $table->foreignId('locataire_id')->constrained('locataires');
            $table->unsignedInteger('loyer');
            $table->unsignedInteger('caution')->default(0);
            $table->date('date_debut');
            $table->date('date_fin')->nullable();
            $table->unsignedTinyInteger('jour_echeance')->default(5);
            $table->timestamps();
        });

        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bail_id')->constrained('baux');
            $table->foreignId('user_id')->constrained();
            $table->date('mois');
            $table->unsignedInteger('montant');
            $table->enum('mode', ['wave', 'orange_money', 'mtn_money', 'especes']);
            $table->date('paye_le');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements');
        Schema::dropIfExists('baux');
        Schema::dropIfExists('biens');
        Schema::dropIfExists('locataires');
        Schema::dropIfExists('proprietaires');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('agence_id');
            $table->dropColumn('role');
        });
        Schema::dropIfExists('agences');
    }
};