<?php

namespace App\Console\Commands;

use App\Models\Alumno;
use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class EnviarRecordatorioExpediente extends Command
{
    protected $signature = 'tutorias:recordatorio-expediente';

    protected $description = 'Envía una vez por ciclo escolar el recordatorio para actualizar el expediente del alumno';

    public function handle(): int
    {
        $today = Carbon::today('America/Mexico_City')->toDateString();
        $alumnos = Alumno::query()
            ->with('grupo.periodo.ciclo')
            ->whereNotNull('id_user')
            ->whereHas('grupo.periodo.ciclo', function (Builder $ciclos) use ($today): void {
                $ciclos->whereDate('fecha_inicial', '<=', $today)->whereDate('fecha_final', '>=', $today);
            })
            ->get();

        $enviados = 0;
        foreach ($alumnos as $alumno) {
            $ciclo = $alumno->grupo?->periodo?->ciclo;
            if (! $ciclo || ! $alumno->id_user) {
                continue;
            }

            $url = '/expediente/index?recordatorio_ciclo='.$ciclo->id;
            if (Notification::where('user_id', $alumno->id_user)->where('url', $url)->exists()) {
                continue;
            }

            Notification::create([
                'user_id' => $alumno->id_user,
                'title' => 'Actualiza tu expediente',
                'message' => 'Comenzó el ciclo escolar '.$ciclo->nombre.'. Revisa tus datos personales y académicos y actualiza tu expediente para mantener tu información al día.',
                'type' => 'info',
                'url' => $url,
                'created_at' => Carbon::now('America/Mexico_City')->timestamp,
            ]);
            $enviados++;
        }

        $this->info("Recordatorios enviados: {$enviados}.");

        return self::SUCCESS;
    }
}
