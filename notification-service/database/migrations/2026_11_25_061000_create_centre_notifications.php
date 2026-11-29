<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_evenements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('source', 30);
            $table->uuid('source_id');
            $table->unsignedBigInteger('acteur_id')->index();
            $table->string('acteur_nom');
            $table->unsignedBigInteger('region_id')->nullable()->index();
            $table->unsignedBigInteger('destinataire_id')->nullable()->index();
            $table->string('ressource');
            $table->unsignedBigInteger('objet_id')->nullable();
            $table->string('action');
            $table->timestamp('survenu_at')->index();
            $table->timestamp('created_at');
            $table->unique(['source', 'source_id']);
        });

        Schema::create('notification_lectures', function (Blueprint $table) {
            $table->id();
            $table->uuid('evenement_id');
            $table->unsignedBigInteger('utilisateur_id');
            $table->timestamp('lu_at');
            $table->foreign('evenement_id')
                ->references('id')->on('audit_evenements');
            $table->unique(['evenement_id', 'utilisateur_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_lectures');
        Schema::dropIfExists('audit_evenements');
    }
};
