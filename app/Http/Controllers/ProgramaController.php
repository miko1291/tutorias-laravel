<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\Canalizacion;
use App\Models\CicloEscolar;
use App\Models\Criterio;
use App\Models\Diagnostico;
use App\Models\Evaluacion;
use App\Models\GrupoMaster;
use App\Models\LiberacionCredito;
use App\Models\Notification;
use App\Models\Pat;
use App\Models\Performance;
use App\Models\Semana;
use App\Support\RichTextSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProgramaController extends Controller
{
    public function diagnostico()
    {
        $alumnos = $this->alumnosVisibles()
            ->load(['grupo.carrera', 'grupo.semestre', 'grupo.grupoLetra'])
            ->sortBy(fn (Alumno $alumno): string => mb_strtolower(trim($alumno->apellidop.' '.$alumno->apellidom.' '.$alumno->nombres)))
            ->values();
        $grupos = $alumnos->pluck('grupo')->filter()->unique('id')->sortBy('nombre')->values();
        $motivos = [1 => 'Repetición', 2 => 'Atrasada', 3 => 'Especial', 4 => 'Global'];
        $grupoDiagnosticoSeleccionado = old('id_grupo', $grupos->count() === 1 ? $grupos->first()->id : '');

        return view('programa.index', [
            'titulo' => 'Diagnóstico',
            'columnas' => ['Alumno', 'Motivo', 'Asignaturas', 'Información complementaria', 'Especifique'],
            'filas' => Diagnostico::with('alumno')->whereIn('id_alumno', $alumnos->pluck('id'))->latest('id')->get()->map(fn (Diagnostico $item): array => [$item->alumno->nombre_completo, $motivos[$item->motivo] ?? '—', RichTextSanitizer::clean($item->asignaturas), RichTextSanitizer::clean($item->otro), RichTextSanitizer::clean($item->especifique)]),
            'formulario' => 'diagnostico',
            'alumnos' => $alumnos,
            'gruposDiagnostico' => $grupos,
            'grupoDiagnosticoSeleccionado' => (string) $grupoDiagnosticoSeleccionado,
        ]);
    }

    public function guardarDiagnostico(Request $request)
    {
        $data = $request->validate([
            'id_alumno' => ['required', 'integer', Rule::exists('alumno', 'id')],
            'motivo' => ['required', 'integer', Rule::in([1, 2, 3, 4])],
            'asignaturas' => ['required', 'string', 'max:5000'],
            'otro' => ['nullable', 'string', 'max:5000'],
            'especifique' => ['nullable', 'string', 'max:5000'],
        ]);
        $this->authorizeAlumno((int) $data['id_alumno']);
        foreach (['asignaturas', 'otro', 'especifique'] as $field) {
            $data[$field] = RichTextSanitizer::clean($data[$field] ?? '');
        }
        $data['otro'] = $data['otro'] ?? '';
        $data['especifique'] = $data['especifique'] ?? '';
        Diagnostico::create($data);

        return back()->with('success', 'Diagnóstico guardado correctamente.');
    }

    public function eliminarDiagnostico(int $id)
    {
        $item = Diagnostico::findOrFail($id);
        $this->authorizeAlumno((int) $item->id_alumno);
        $item->delete();

        return back()->with('success', 'Diagnóstico eliminado correctamente.');
    }

    public function editarDiagnostico(int $id)
    {
        $item = Diagnostico::findOrFail($id);
        $this->authorizeAlumno((int) $item->id_alumno);

        return $this->formularioPrograma('diagnostico', $item);
    }

    public function actualizarDiagnostico(Request $request, int $id)
    {
        $item = Diagnostico::findOrFail($id);
        $this->authorizeAlumno((int) $item->id_alumno);
        $data = $request->validate([
            'motivo' => ['required', 'integer', Rule::in([1, 2, 3, 4])],
            'asignaturas' => ['required', 'string', 'max:5000'],
            'otro' => ['nullable', 'string', 'max:5000'],
            'especifique' => ['nullable', 'string', 'max:5000'],
        ]);
        foreach (['asignaturas', 'otro', 'especifique'] as $field) {
            $data[$field] = RichTextSanitizer::clean($data[$field] ?? '');
        }
        $data['otro'] = $data['otro'] ?? '';
        $data['especifique'] = $data['especifique'] ?? '';
        $item->update($data);

        return redirect('/diagnostico/index')->with('success', 'Diagnóstico actualizado correctamente.');
    }

    public function evaluacion()
    {
        $alumnos = $this->alumnosVisibles();
        $alumnos->load(['grupo.periodo.ciclo', 'grupo.carrera', 'grupo.semestre', 'grupo.grupoLetra']);
        $ciclos = CicloEscolar::whereHas('periodos')->orderByDesc('fecha_inicial')->get();
        $esAdministrador = Auth::user()->hasRole('admin');
        $historialCreditos = LiberacionCredito::with(['alumno.grupo.periodo.ciclo', 'periodo', 'ciclo'])
            ->whereIn('id_alumno', $alumnos->pluck('id'))
            ->whereNotNull('id_ciclo')
            ->orderByDesc('updated_at')
            ->get();
        $creditosPorAlumnoCiclo = $historialCreditos->groupBy('id_alumno')->map(fn ($registros) => $registros->mapWithKeys(fn (LiberacionCredito $registro): array => [$registro->id_ciclo => (int) $registro->creditos])->all())->all();
        $creditosRegistrados = $esAdministrador
            ? $historialCreditos
            : $historialCreditos->filter(fn (LiberacionCredito $registro): bool => (int) $registro->alumno?->grupo?->periodo?->id_ciclo === $registro->id_ciclo)->values();
        $alumnosElegiblesPorGrupo = $alumnos
            ->filter(fn (Alumno $alumno): bool => $alumno->grupo && $alumno->grupo->periodo?->ciclo)
            ->groupBy('id_grupo')
            ->map(fn ($integrantes) => $integrantes->map(fn (Alumno $alumno): array => [
                'id' => (int) $alumno->id,
                'nombre' => $alumno->nombre_completo,
                'matricula' => (string) $alumno->matricula,
                'creditosPorCiclo' => $creditosPorAlumnoCiclo[$alumno->id] ?? [],
                'creditosCompletados' => count(array_filter($creditosPorAlumnoCiclo[$alumno->id] ?? [], fn ($credito): bool => (int) $credito === 1)),
            ])->values()->all())->all();
        $gruposDisponibles = $alumnos
            ->map(fn (Alumno $alumno) => $alumno->grupo)
            ->filter(fn ($grupo): bool => $grupo && $grupo->periodo?->ciclo)
            ->unique('id')
            ->sortBy(fn ($grupo): string => mb_strtolower($grupo->nombre))
            ->values();

        return view('programa.index', [
            'titulo' => 'Liberación de crédito',
            'columnas' => ['Alumno', 'Criterio', 'Calificación', 'Promedio de resultados'],
            'filas' => tap(Evaluacion::with(['alumno', 'criterio'])->whereIn('id_alumno', $alumnos->pluck('id'))->latest('id')->get(), function ($items): void {
                $promedios = $items->groupBy('id_alumno')->map(fn ($rows) => round($rows->avg('calificacion'), 1));
                $items->each(fn (Evaluacion $item) => $item->promedio_alumno = $promedios[$item->id_alumno] ?? 0);
            })->map(fn (Evaluacion $item): array => [$item->alumno->nombre_completo, $item->criterio->nombre, $item->calificacion, $item->promedio_alumno]),
            'formulario' => 'evaluacion',
            'alumnos' => $alumnos,
            'criterios' => Criterio::orderBy('id')->get(),
            'creditosRegistrados' => $creditosRegistrados,
            'totalCreditos' => LiberacionCredito::CREDITOS_REQUERIDOS,
            'ciclos' => $ciclos,
            'esAdministrador' => $esAdministrador,
            'gruposDisponibles' => $gruposDisponibles,
            'alumnosElegiblesPorGrupo' => $alumnosElegiblesPorGrupo,
        ]);
    }

    public function guardarEvaluacion(Request $request)
    {
        $data = $request->validate([
            'id_alumno' => ['required', 'integer', Rule::exists('alumno', 'id')],
            'id_criterio' => ['required', 'integer', Rule::exists('criterios', 'id')],
            'calificacion' => ['required', 'integer', 'min:0', 'max:100'],
        ]);
        $this->authorizeAlumno((int) $data['id_alumno']);
        Evaluacion::create($data);

        return back()->with('success', 'Evaluación guardada correctamente.');
    }

    public function eliminarEvaluacion(int $id)
    {
        $item = Evaluacion::findOrFail($id);
        $this->authorizeAlumno((int) $item->id_alumno);
        $item->delete();

        return back()->with('success', 'Evaluación eliminada correctamente.');
    }

    public function editarEvaluacion(int $id)
    {
        $item = Evaluacion::findOrFail($id);
        $this->authorizeAlumno((int) $item->id_alumno);

        return $this->formularioPrograma('evaluacion', $item);
    }

    public function actualizarEvaluacion(Request $request, int $id)
    {
        $item = Evaluacion::findOrFail($id);
        $this->authorizeAlumno((int) $item->id_alumno);
        $item->update($request->validate([
            'id_criterio' => ['required', 'integer', Rule::exists('criterios', 'id')],
            'calificacion' => ['required', 'integer', 'min:0', 'max:100'],
        ]));

        return redirect('/evaluacion/index')->with('success', 'Evaluación actualizada correctamente.');
    }

    public function canalizacion()
    {
        $alumnos = $this->alumnosVisibles();

        return view('programa.index', [
            'titulo' => 'Canalización',
            'columnas' => ['Alumno', 'Estado', 'Asunto', 'Cuerpo'],
            'filas' => Canalizacion::with('alumno')->whereIn('id_alumno', $alumnos->pluck('id'))->latest('id')->get()->map(fn (Canalizacion $item): array => [$item->alumno->nombre_completo, $item->estatus ? 'Canalizado' : 'No canalizado', $item->asunto, RichTextSanitizer::clean($item->cuerpo)]),
            'formulario' => 'canalizacion',
            'alumnos' => $alumnos,
        ]);
    }

    public function guardarCanalizacion(Request $request)
    {
        $data = $request->validate([
            'id_alumno' => ['required', 'integer', Rule::exists('alumno', 'id')],
            'estatus' => ['required', 'integer', Rule::in([0, 1])],
            'asunto' => ['required', 'string'],
            'cuerpo' => ['required', 'string', 'max:20000'],
        ]);
        $data['cuerpo'] = RichTextSanitizer::clean($data['cuerpo']);
        $this->authorizeAlumno((int) $data['id_alumno']);
        $alumno = Alumno::findOrFail((int) $data['id_alumno']);

        DB::transaction(function () use ($data, $alumno): void {
            Canalizacion::create($data);

            if ((int) $data['estatus'] !== 1) {
                return;
            }

            $administradores = DB::table('user as U')
                ->join('auth_assignment as AA', 'U.id', '=', 'AA.user_id')
                ->where('AA.item_name', 'admin')
                ->where('U.status', \App\Models\User::STATUS_ACTIVE)
                ->distinct()
                ->pluck('U.id');

            $mensaje = 'El alumno '.$alumno->nombre_completo.' (matrícula '.$alumno->matricula.') fue canalizado. Asunto: '.$data['asunto'].'. '.$data['cuerpo'];

            foreach ($administradores as $administradorId) {
                Notification::create([
                    'user_id' => $administradorId,
                    'title' => 'Alumno canalizado',
                    'message' => $mensaje,
                    'type' => 'info',
                    'url' => '/canalizacion/index',
                    'created_at' => time(),
                ]);
            }
        });

        return back()->with('success', 'Canalización guardada correctamente.');
    }

    public function eliminarCanalizacion(int $id)
    {
        $item = Canalizacion::findOrFail($id);
        $this->authorizeAlumno((int) $item->id_alumno);
        $item->delete();

        return back()->with('success', 'Canalización eliminada correctamente.');
    }

    public function editarCanalizacion(int $id)
    {
        $item = Canalizacion::findOrFail($id);
        $this->authorizeAlumno((int) $item->id_alumno);

        return $this->formularioPrograma('canalizacion', $item);
    }

    public function actualizarCanalizacion(Request $request, int $id)
    {
        $item = Canalizacion::findOrFail($id);
        $this->authorizeAlumno((int) $item->id_alumno);
        $data = $request->validate([
            'estatus' => ['required', 'integer', Rule::in([0, 1])],
            'asunto' => ['required', 'string'],
            'cuerpo' => ['required', 'string', 'max:20000'],
        ]);
        $data['cuerpo'] = RichTextSanitizer::clean($data['cuerpo']);
        $item->update($data);

        return redirect('/canalizacion/index')->with('success', 'Canalización actualizada correctamente.');
    }

    public function pat()
    {
        $grupoQuery = GrupoMaster::with(['carrera', 'semestre', 'grupoLetra', 'periodo'])
            ->whereKey((int) session('id_grupo'));
        if (Auth::user()->hasRole('tutor')) {
            $grupoQuery->where('id_tutor', Auth::user()->tutor?->id ?? 0);
        }
        $grupo = (int) session('id_grupo') > 0 ? $grupoQuery->first() : null;
        $pats = Pat::with([
            'semestre',
            'semanas' => fn ($query) => $query->orderBy('num_semana')->orderBy('id'),
        ])
            ->when($grupo, fn ($query) => $query->where('id_semestre', $grupo->id_semestre))
            ->orderByDesc('estatus')
            ->orderByDesc('id')
            ->get();

        return view('programa.pat', compact('grupo', 'pats'));
    }

    public function semanas()
    {
        return view('programa.index', [
            'titulo' => 'Semanas del programa',
            'columnas' => ['Semana', 'Nombre', 'PAT', 'Temática'],
            'filas' => Semana::with('pat')->orderBy('num_semana')->get()->map(fn (Semana $item): array => [$item->num_semana, $item->nombre, $item->pat->nombre, RichTextSanitizer::clean($item->tematica)]),
            'formulario' => null,
        ]);
    }

    public function performance()
    {
        return view('programa.index', [
            'titulo' => 'Desempeño de grupos',
            'columnas' => ['Grupo', 'Excelente', 'Bueno', 'Alto riesgo', 'Comentarios'],
            'filas' => Performance::with('grupo')->latest('id')->get()->map(fn (Performance $item): array => [$item->grupo->nombre, $item->eDesempeño, $item->bDesempeño, $item->arDesempeño, RichTextSanitizer::clean($item->comentarios)]),
            'formulario' => null,
        ]);
    }

    private function alumnosVisibles()
    {
        if (Auth::user()->hasAnyRole(['admin', 'psicologo'])) {
            return Alumno::orderBy('apellidop')->orderBy('nombres')->get();
        }

        return Alumno::whereIn('id_grupo', $this->gruposDelTutor())
            ->orderBy('nombres')
            ->orderBy('apellidop')
            ->orderBy('apellidom')
            ->get();
    }

    private function gruposDelTutor()
    {
        $tutor = Auth::user()->tutor;
        $grupoSeleccionado = (int) session('id_grupo');

        return $tutor && $grupoSeleccionado > 0
            ? $tutor->grupoMasters()->where('grupo_master.id', $grupoSeleccionado)->pluck('grupo_master.id')
            : collect();
    }

    private function authorizeAlumno(int $id): void
    {
        abort_unless($this->alumnosVisibles()->contains('id', $id), 403, 'No tienes permiso para este alumno.');
    }

    private function formularioPrograma(string $tipo, object $item)
    {
        $alumnos = $this->alumnosVisibles();

        return view('programa.edit', [
            'tipo' => $tipo,
            'item' => $item,
            'alumnos' => $alumnos,
            'criterios' => Criterio::orderBy('id')->get(),
        ]);
    }
}
