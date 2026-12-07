<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('liberacion_credito', function (Blueprint $table): void {
            $table->unsignedInteger('id_ciclo')->nullable()->after('id_periodo');
        });

        DB::statement('UPDATE liberacion_credito lc INNER JOIN periodo_escolar pe ON pe.id = lc.id_periodo SET lc.id_ciclo = pe.id_ciclo');

        $rows = DB::table('liberacion_credito')->whereNotNull('id_ciclo')->orderBy('id')->get();
        foreach ($rows->groupBy(fn ($row) => $row->id_alumno.'-'.$row->id_ciclo) as $duplicates) {
            if ($duplicates->count() < 2) {
                continue;
            }

            $keeper = $duplicates->last();
            DB::table('liberacion_credito')->where('id', $keeper->id)->update([
                'creditos' => $duplicates->contains(fn ($row) => (int) $row->creditos > 0) ? 1 : 0,
                'id_periodo' => $keeper->id_periodo,
            ]);
            DB::table('liberacion_credito')->whereIn('id', $duplicates->pluck('id')->reject(fn ($id) => $id === $keeper->id))->delete();
        }

        DB::table('liberacion_credito')->where('creditos', '>', 0)->update(['creditos' => 1]);

        Schema::table('liberacion_credito', function (Blueprint $table): void {
            $table->dropUnique('uq_liberacion_credito_alumno_periodo');
            $table->unique(['id_alumno', 'id_ciclo'], 'uq_liberacion_credito_alumno_ciclo');
        });
    }

    public function down(): void
    {
        Schema::table('liberacion_credito', function (Blueprint $table): void {
            $table->dropUnique('uq_liberacion_credito_alumno_ciclo');
            $table->unique(['id_alumno', 'id_periodo'], 'uq_liberacion_credito_alumno_periodo');
            $table->dropColumn('id_ciclo');
        });
    }
};
