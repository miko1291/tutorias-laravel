<?php

use App\Models\Alumno;
use App\Services\AlumnoAccountService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            Alumno::query()->orderBy('id')->chunkById(100, function ($alumnos): void {
                $accounts = app(AlumnoAccountService::class);

                foreach ($alumnos as $alumno) {
                    $accounts->sync($alumno);
                }
            });
        });
    }

    public function down(): void
    {
        // Credentials are intentionally not reverted: existing accounts may have been used after this migration.
    }
};
