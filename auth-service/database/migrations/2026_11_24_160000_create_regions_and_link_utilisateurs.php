<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('nom')->unique();
            $table->timestamps();
        });

        $maintenant = now();

        DB::table('regions')->insert([
            [
                'code' => 'maritime',
                'nom' => 'Maritime',
                'created_at' => $maintenant,
                'updated_at' => $maintenant,
            ],
            [
                'code' => 'plateaux',
                'nom' => 'Plateaux',
                'created_at' => $maintenant,
                'updated_at' => $maintenant,
            ],
            [
                'code' => 'centrale',
                'nom' => 'Centrale',
                'created_at' => $maintenant,
                'updated_at' => $maintenant,
            ],
            [
                'code' => 'kara',
                'nom' => 'Kara',
                'created_at' => $maintenant,
                'updated_at' => $maintenant,
            ],
            [
                'code' => 'savanes',
                'nom' => 'Savanes',
                'created_at' => $maintenant,
                'updated_at' => $maintenant,
            ],
        ]);

        Schema::table('utilisateurs', function (Blueprint $table) {
            $table->foreignId('region_id')
                ->nullable()
                ->constrained('regions')
                ->restrictOnDelete();

            $table->index(['region_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::table('utilisateurs', function (Blueprint $table) {
            $table->dropIndex(['region_id', 'role']);
            $table->dropConstrainedForeignId('region_id');
        });

        Schema::dropIfExists('regions');
    }
};
