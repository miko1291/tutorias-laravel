<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('liberacion_credito')->where('creditos', '>', 1)->update(['creditos' => 1]);
    }

    public function down(): void
    {
        // Los valores anteriores representaban un avance por periodo; no se pueden reconstruir al revertir.
    }
};
