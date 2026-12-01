<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['categories', 'localisations', 'biens'] as $nom) {
            Schema::table($nom, function (Blueprint $table) {
                // Référence externe : les régions appartiennent à auth-service.
                $table->unsignedBigInteger('region_id')->nullable()->index();
                $table->timestamp('archived_at')->nullable()->index();
            });
        }

        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['nom']);
            $table->unique(['region_id', 'nom']);
        });
    }

    public function down(): void
    {
        // Refuser une restauration ambiguë si des régions utilisent le même nom.
        if (\Illuminate\Support\Facades\DB::table('categories')
            ->select('nom')
            ->groupBy('nom')
            ->havingRaw('COUNT(*) > 1')
            ->exists()) {
            throw new RuntimeException(
                'Des catégories ont le même nom : résolution nécessaire avant rollback.'
            );
        }

        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['region_id', 'nom']);
            $table->unique('nom');
        });

        foreach (['biens', 'localisations', 'categories'] as $nom) {
            Schema::table($nom, function (Blueprint $table) {
                $table->dropColumn(['region_id', 'archived_at']);
            });
        }
    }
};
