<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agences', function (Blueprint $table) {
            $table->string('formule', 20)->default('essai')->after('type');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->json('droits')->nullable()->after('role');
            $table->boolean('actif')->default(true)->after('droits');
        });

        Schema::table('paiement_abonnements', function (Blueprint $table) {
            $table->string('formule', 20)->nullable()->after('agence_id');
            $table->string('reference', 100)->nullable()->unique()->after('mode');
            $table->string('statut', 20)->default('valide')->after('reference');
            $table->string('provider', 30)->nullable()->after('statut');
        });
    }

    public function down(): void
    {
        Schema::table('paiement_abonnements', function (Blueprint $table) {
            $table->dropUnique(['reference']);
            $table->dropColumn(['formule', 'reference', 'statut', 'provider']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['droits', 'actif']);
        });

        Schema::table('agences', function (Blueprint $table) {
            $table->dropColumn('formule');
        });
    }
};
