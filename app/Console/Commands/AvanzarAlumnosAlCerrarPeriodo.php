<?php

namespace App\Console\Commands;

use App\Models\Alumno;
use App\Models\GrupoMaster;
use App\Models\Notification;
use App\Models\PeriodoEscolar;
use App\Models\Semestre;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AvanzarAlumnosAlCerrarPeriodo extends Command
{
    protected $signature = 'tutorias:avanzar-alumnos';

    protected $description = 'Avanza alumnos al siguiente semestre cuando termina su periodo escolar';

    public function handle(): int
    {
        $today = now('America/Mexico_City')->toDateString();
        $groupIds = GrupoMaster::query()
            ->join('periodo_escolar', 'periodo_escolar.id', '=', 'grupo_master.id_periodo')
            ->whereDate('periodo_escolar.date_end', '<', $today)
            ->orderBy('periodo_escolar.date_end')
            ->orderBy('grupo_master.id')
            ->pluck('grupo_master.id');

        $moved = 0;
        $graduates = 0;
        $waiting = 0;

        foreach ($groupIds as $groupId) {
            $result = DB::transaction(function () use ($groupId, $today): array {
                $group = GrupoMaster::with(['periodo', 'semestre'])
                    ->lockForUpdate()
                    ->find($groupId);
                if (! $group || ! $group->periodo || ! $group->semestre) {
                    return ['moved' => 0, 'graduates' => 0, 'waiting' => 0];
                }

                $students = Alumno::query()
                    ->where('id_grupo', $group->id)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();
                if ($students->isEmpty()) {
                    return ['moved' => 0, 'graduates' => 0, 'waiting' => 0];
                }

                $nextSemester = Semestre::where('num_semestre', $group->semestre->num_semestre + 1)->first();
                if (! $nextSemester) {
                    foreach ($students as $student) {
                        $student->update(['id_grupo' => 0]);
                        Notification::createForUser(
                            $student->id_user,
                            'Fin de trayectoria escolar',
                            'Terminó el último semestre configurado de tu grupo. Si necesitas continuar en otro programa, contacta a coordinación.',
                            '/',
                            'success',
                        );
                    }

                    return ['moved' => 0, 'graduates' => $students->count(), 'waiting' => 0];
                }

                $nextPeriod = PeriodoEscolar::query()
                    ->whereDate('date_start', '>', $group->periodo->date_end->toDateString())
                    ->orderBy('date_start')
                    ->orderBy('id')
                    ->first();
                if (! $nextPeriod) {
                    return ['moved' => 0, 'graduates' => 0, 'waiting' => $students->count()];
                }

                $periodLetter = strtoupper($nextPeriod->letra_periodo);
                $semesterMatchesPeriod = $periodLetter === 'A'
                    ? $nextSemester->num_semestre % 2 === 0
                    : ($periodLetter === 'B' ? $nextSemester->num_semestre % 2 === 1 : true);
                if (! $semesterMatchesPeriod) {
                    return ['moved' => 0, 'graduates' => 0, 'waiting' => $students->count()];
                }

                $destination = GrupoMaster::firstOrCreate([
                    'id_periodo' => $nextPeriod->id,
                    'id_carrera' => $group->id_carrera,
                    'id_semestre' => $nextSemester->id,
                    'id_grupoLetra' => $group->id_grupoLetra,
                ], ['id_tutor' => $group->id_tutor]);
                $destination->loadMissing(['periodo', 'semestre', 'grupoLetra']);

                foreach ($students as $student) {
                    $student->update(['id_grupo' => $destination->id]);
                    Notification::createForUser(
                        $student->id_user,
                        'Tu grupo se actualizó',
                        'Fuiste asignado a '.$destination->nombre.' para el periodo '.$destination->periodo->nombre.'.',
                        '/',
                        'success',
                    );
                }

                return ['moved' => $students->count(), 'graduates' => 0, 'waiting' => 0];
            });

            $moved += $result['moved'];
            $graduates += $result['graduates'];
            $waiting += $result['waiting'];
        }

        $this->info("Alumnos avanzados: {$moved}. Alumnos que concluyeron: {$graduates}. Pendientes de configurar periodo o semestre: {$waiting}.");

        return self::SUCCESS;
    }
}
