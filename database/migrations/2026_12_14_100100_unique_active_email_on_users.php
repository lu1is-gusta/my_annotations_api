<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_email_unique');
            $table->string('active_email')
                ->nullable()
                ->virtualAs('case when deleted_at is null then email end');
            $table->unique('active_email');
        });
    }

    /**
     * Falha se houver e-mails repetidos entre contas excluídas.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['active_email']);
            $table->dropColumn('active_email');
            $table->unique('email');
        });
    }
};
