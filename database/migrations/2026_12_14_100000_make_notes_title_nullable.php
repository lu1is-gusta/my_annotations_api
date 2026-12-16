<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->text('title')->nullable()->change();
        });
    }

    /**
     * Falha se existirem notas com título nulo.
     */
    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->text('title')->nullable(false)->change();
        });
    }
};
