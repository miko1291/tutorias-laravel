<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('liberacion_credito', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_alumno');
            $table->unsignedInteger('id_periodo');
            $table->unsignedTinyInteger('creditos')->default(0);
            $table->unsignedInteger('registrado_por')->nullable();
            $table->timestamps();
            $table->unique(['id_alumno', 'id_periodo'], 'uq_liberacion_credito_alumno_periodo');
            $table->index('id_periodo', 'idx_liberacion_credito_periodo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('liberacion_credito');
    }
};
