<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interventions', function (Blueprint $table) {
            $table->unsignedBigInteger('region_id')->nullable()->index();
            $table->index(['region_id', 'technicien_id']);
        });
    }

    public function down(): void
    {
        Schema::table('interventions', function (Blueprint $table) {
            $table->dropIndex(['region_id', 'technicien_id']);
            $table->dropColumn('region_id');
        });
    }
};
