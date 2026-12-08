<?php

namespace App\Http\Controllers;

use App\Models\CicloEscolar;
use App\Models\GrupoMaster;
use App\Models\LiberacionCredito;
use App\Models\PeriodoEscolar;
use App\Models\Semestre;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LiberacionCreditoController extends Controller
{
    public function guardar(Request $request)
    {
        $user = Auth::user();
        $esAdministrador = $user->hasRole('admin');
        $data = $request->validate([
            'id_grupo' => ['required', 'integer', Rule::exists('grupo_master', 'id')],
            'id_ciclo' => [$esAdministrador ? 'required' : 'nullable', 'integer', Rule::exists('ciclo_escolar', 'id')],
            'excluir' => ['nullable', 'array'],
            'excluir.*' => ['required', 'integer', Rule::exists('alumno', 'id')],
        ], [
            'id_grupo.required' => 'Selecciona un grupo para registrar el crédito.',
            'id_ciclo.required' => 'Selecciona el ciclo escolar al que corresponde el crédito.',
            'excluir.array' => 'La lista de exclusiones no es válida.',
        ]);

        $grupo = GrupoMaster::with('periodo.ciclo')->findOrFail($data['id_grupo']);
        $puedeRegistrar = $user->hasAnyRole(['admin', 'psicologo'])
            || ($user->hasRole('tutor') && (int) $grupo->id_tutor === (int) $user->tutor?->id);
        abort_unless($puedeRegistrar, 403, 'No tienes permiso para liberar créditos en este grupo.');
        if ($user->hasRole('tutor')) {
            abort_unless((int) $grupo->id === (int) session('id_grupo'), 403, 'Selecciona primero el grupo con el que vas a trabajar.');
        }

        if ($esAdministrador) {
            $ciclo = CicloEscolar::findOrFail($data['id_ciclo']);
            $periodo = PeriodoEscolar::where('id_ciclo', $ciclo->id)->orderBy('date_start')->first();
            abort_unless($periodo, 422, 'El ciclo escolar seleccionado todavía no tiene periodos configurados.');
        } else {
            $periodo = $grupo->periodo;
            abort_unless($periodo, 422, 'El grupo debe tener un periodo escolar asignado.');
            $ciclo = $periodo->ciclo;
            abort_unless($ciclo, 422, 'El periodo escolar del grupo debe tener un ciclo anual asignado.');
        }

        $fechaCierre = $ciclo->fecha_final ?? $periodo->date_end;
        if (! $fechaCierre) {
            return back()->withErrors([
                'id_ciclo' => 'No se puede liberar el crédito hasta que el ciclo escolar tenga una fecha de cierre configurada.',
            ])->withInput();
        }
        if (today()->lt($fechaCierre)) {
            return back()->withErrors([
                'id_ciclo' => 'El crédito se podrá registrar cuando concluya el ciclo escolar, el '.$fechaCierre->format('d/m/Y').'.',
            ])->withInput();
        }

        $alumnos = $grupo->alumnos()->orderBy('apellidop')->orderBy('apellidom')->orderBy('nombres')->get();
        abort_if($alumnos->isEmpty(), 422, 'El grupo seleccionado todavía no tiene alumnos.');

        $exclusiones = collect($data['excluir'] ?? [])->map(fn ($id): int => (int) $id)->unique()->values();
        abort_unless($alumnos->pluck('id')->intersect($exclusiones)->count() === $exclusiones->count(), 403, 'Solo puedes excluir alumnos del grupo seleccionado.');

        $liberados = 0;
        $yaLiberados = 0;
        $completaronMaximo = 0;
        $excluidos = $exclusiones->count();
        $inscritosSiguienteSemestre = 0;
        $sinGrupoSiguienteSemestre = 0;

        DB::transaction(function () use ($alumnos, $exclusiones, $ciclo, $periodo, $grupo, $user, &$liberados, &$yaLiberados, &$completaronMaximo, &$inscritosSiguienteSemestre, &$sinGrupoSiguienteSemestre): void {
            $registrosPorAlumno = LiberacionCredito::whereIn('id_alumno', $alumnos->pluck('id'))
                ->lockForUpdate()
                ->get()
                ->groupBy('id_alumno');

            foreach ($alumnos as $alumno) {
                if ($exclusiones->contains((int) $alumno->id)) {
                    continue;
                }

                $registrosAlumno = $registrosPorAlumno->get($alumno->id, collect());
                $registro = $registrosAlumno->firstWhere('id_ciclo', $ciclo->id);
                if ((int) $registro?->creditos === 1) {
                    $yaLiberados++;
                    continue;
                }

                $creditosCompletados = $registrosAlumno->where('creditos', 1)->count();
                if ($creditosCompletados >= LiberacionCredito::CREDITOS_REQUERIDOS) {
                    $completaronMaximo++;
                    continue;
                }

                LiberacionCredito::updateOrCreate(
                    ['id_alumno' => $alumno->id, 'id_ciclo' => $ciclo->id],
                    ['id_periodo' => $periodo->id, 'creditos' => 1, 'registrado_por' => $user->id],
                );
                $liberados++;

                $siguienteSemestre = Semestre::where('num_semestre', $grupo->semestre->num_semestre + 1)->first();
                if (! $siguienteSemestre) continue;
                $fechaCorte = $grupo->periodo?->date_end?->toDateString();
                $destino = GrupoMaster::query()
                    ->where('id_carrera', $grupo->id_carrera)
                    ->where('id_semestre', $siguienteSemestre->id)
                    ->where('id_grupoLetra', $grupo->id_grupoLetra)
                    ->when($fechaCorte, fn ($query) => $query->whereHas('periodo', fn ($periodoQuery) => $periodoQuery->whereDate('date_start', '>', $fechaCorte)))
                    ->with('periodo')
                    ->get()
                    ->sortBy(fn (GrupoMaster $item) => $item->periodo?->date_start?->timestamp ?? PHP_INT_MAX)
                    ->first();
                if (! $destino && $fechaCorte) {
                    $periodoSiguiente = PeriodoEscolar::whereDate('date_start', '>', $fechaCorte)->orderBy('date_start')->first();
                    if ($periodoSiguiente) {
                        $destino = GrupoMaster::firstOrCreate([
                            'id_periodo' => $periodoSiguiente->id,
                            'id_carrera' => $grupo->id_carrera,
                            'id_semestre' => $siguienteSemestre->id,
                            'id_grupoLetra' => $grupo->id_grupoLetra,
                        ], ['id_tutor' => $grupo->id_tutor]);
                    }
                }
                if ($destino) {
                    $alumno->update(['id_grupo' => $destino->id]);
                    $inscritosSiguienteSemestre++;
                } else {
                    $sinGrupoSiguienteSemestre++;
                }
            }
        });

        $resumen = 'Crédito liberado a '.$liberados.' '.($liberados === 1 ? 'alumno' : 'alumnos').'.';
        if ($excluidos) {
            $resumen .= ' Excluidos: '.$excluidos.'.';
        }
        if ($yaLiberados) {
            $resumen .= ' Ya lo tenían en este ciclo: '.$yaLiberados.'.';
        }
        if ($completaronMaximo) {
            $resumen .= ' Ya completaron los seis créditos: '.$completaronMaximo.'.';
        }
        if ($inscritosSiguienteSemestre) {
            $resumen .= ' Inscritos en el siguiente semestre: '.$inscritosSiguienteSemestre.'.';
        }
        if ($sinGrupoSiguienteSemestre) {
            $resumen .= ' Sin cambio de semestre por falta de grupo siguiente configurado: '.$sinGrupoSiguienteSemestre.'.';
        }

        return redirect('/evaluacion/index')->with('success', $resumen);
    }
}
