<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumno', function (Blueprint $table): void {
            $table->string('correo', 50)->nullable()->change();
            $table->string('telefono', 20)->nullable()->change();
            $table->date('fecha_nac')->nullable()->change();
            $table->string('ciudad', 50)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Preserve imported students without inventing contact or birth data.
    }
};
