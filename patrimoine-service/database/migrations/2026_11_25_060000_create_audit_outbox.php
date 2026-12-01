<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_outbox', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->json('payload');
            $table->timestamp('created_at');
            $table->timestamp('exported_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_outbox');
    }
};
