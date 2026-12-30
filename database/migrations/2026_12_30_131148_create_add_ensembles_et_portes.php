<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ensembles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaire_id')->constrained('proprietaires')->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('nom');
            $table->string('quartier');
            $table->timestamps();
        });
        Schema::table('biens', function (Blueprint $table) {
            $table->foreignId('ensemble_id')->nullable()->constrained('ensembles')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('biens', fn (Blueprint $table) => $table->dropConstrainedForeignId('ensemble_id'));
        Schema::dropIfExists('ensembles');
    }
};