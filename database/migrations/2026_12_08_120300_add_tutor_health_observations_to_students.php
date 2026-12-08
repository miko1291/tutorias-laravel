<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumno', function (Blueprint $table): void {
            $table->text('observaciones_salud')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('alumno', fn (Blueprint $table) => $table->dropColumn('observaciones_salud'));
    }
};
