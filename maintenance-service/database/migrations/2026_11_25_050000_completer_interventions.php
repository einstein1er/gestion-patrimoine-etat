<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interventions', function (Blueprint $table) {
            $table->decimal('cout_final', 12, 2)->nullable();
            $table->text('compte_rendu')->nullable();

            // Libellés conservés lors de la création ou de la reprise.
            $table->string('bien_nom')->nullable();
            $table->string('technicien_nom')->nullable();
            $table->string('region_nom')->nullable();

            $table->timestamp('commencee_at')->nullable();
            $table->timestamp('terminee_at')->nullable();

            $table->timestamp('reprise_at')->nullable();
            $table->unsignedBigInteger('reprise_par')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('interventions', function (Blueprint $table) {
            $table->dropColumn([
                'cout_final',
                'compte_rendu',
                'bien_nom',
                'technicien_nom',
                'region_nom',
                'commencee_at',
                'terminee_at',
                'reprise_at',
                'reprise_par',
            ]);
        });
    }
};
