<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('semana_real', function (Blueprint $table): void {
            $table->string('modalidad', 20)->default('grupal');
            $table->unsignedInteger('id_alumno')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('semana_real', function (Blueprint $table): void {
            $table->dropIndex(['id_alumno']);
            $table->dropColumn(['modalidad', 'id_alumno']);
        });
    }
};
