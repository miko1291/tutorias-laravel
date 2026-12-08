<?php

namespace App\Http\Controllers;

use App\Models\GrupoMaster;
use App\Models\Alumno;
use App\Models\Semana;
use App\Models\SemanaReal;
use App\Support\RichTextSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SemanaRealController extends Controller
{
    public function index()
    {
        $registros = SemanaReal::with(['grupo', 'semana', 'alumno'])
            ->whereIn('id_grupomaster', $this->gruposVisibles()->pluck('id'))
            ->latest('id')
            ->paginate(30);

        return view('semana-real.index', compact('registros'));
    }

    public function create(Request $request, int $idSemana, int $idGrupo)
    {
        $grupo = $this->grupoVisible($idGrupo);
        $semana = Semana::with('pat')->findOrFail($idSemana);
        $this->assertSemanaForGroup($semana, $grupo);
        $alumnos = $grupo->alumnos()->orderBy('apellidop')->orderBy('apellidom')->orderBy('nombres')->get();

        if ($request->isMethod('post')) {
            $data = $this->validated($request);
            $data = $this->normalizeModality($data, $request, $alumnos);
            $data['id_semana'] = $semana->id;
            $data['id_grupomaster'] = $grupo->id;
            $data['evidencias'] = $this->storeEvidence($request) ?? '';
            SemanaReal::create($data);

            return redirect()->route('semana-real.index')->with('success', 'Semana registrada correctamente.');
        }

        return view('semana-real.form', compact('grupo', 'semana', 'alumnos'));
    }

    public function update(Request $request, int $id)
    {
        $registro = SemanaReal::findOrFail($id);
        $grupo = $this->grupoVisible($registro->id_grupomaster);
        $this->assertSemanaForGroup($registro->semana, $grupo);

        if ($request->isMethod('post')) {
            $data = $this->validated($request);
            $data = $this->normalizeModality($data, $request, $registro->grupo->alumnos()->get());
            $newEvidence = $this->storeEvidence($request);
            if ($newEvidence !== null) {
                $this->deleteEvidence($registro->evidencias);
                $data['evidencias'] = $newEvidence;
            }
            $registro->update($data);

            return redirect()->route('semana-real.index')->with('success', 'Semana actualizada correctamente.');
        }

        $grupo = $registro->grupo;
        $semana = $registro->semana;

        $alumnos = $grupo->alumnos()->orderBy('apellidop')->orderBy('apellidom')->orderBy('nombres')->get();

        return view('semana-real.form', compact('registro', 'grupo', 'semana', 'alumnos'));
    }

    public function delete(int $id)
    {
        $registro = SemanaReal::findOrFail($id);
        $this->grupoVisible($registro->id_grupomaster);
        $this->deleteEvidence($registro->evidencias);
        $registro->delete();

        return back()->with('success', 'Registro eliminado correctamente.');
    }

    public function evidence(int $id, int $index)
    {
        $registro = SemanaReal::findOrFail($id);
        $this->grupoVisible($registro->id_grupomaster);
        $paths = array_values(array_filter(explode(';', (string) $registro->evidencias)));
        abort_unless(isset($paths[$index]) && Storage::exists($paths[$index]), 404);

        return Storage::download($paths[$index]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'modalidad' => ['required', 'in:grupal,individual'],
            'id_alumno' => ['required_if:modalidad,individual', 'nullable', 'integer', 'exists:alumno,id'],
            'semana_atendida' => ['required', 'integer', 'min:0'],
            'alumnos_atendidos' => ['required_if:modalidad,grupal', 'nullable', 'integer', 'min:0'],
            'alumnos_faltantes' => ['required_if:modalidad,grupal', 'nullable', 'integer', 'min:0'],
            'total_alumnos' => ['required_if:modalidad,grupal', 'nullable', 'integer', 'min:0'],
            'atendidos_hombres' => ['required_if:modalidad,grupal', 'nullable', 'integer', 'min:0'],
            'atendidos_mujeres' => ['required_if:modalidad,grupal', 'nullable', 'integer', 'min:0'],
            'total_gatendidos' => ['required_if:modalidad,grupal', 'nullable', 'integer', 'min:0'],
            'observaciones' => ['required', 'string', 'max:20000'],
            'alumnos' => ['nullable', 'string'],
            'evidencias' => ['nullable', 'array', 'max:3'],
            'evidencias.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'evidencias.max' => 'Puedes adjuntar hasta tres archivos de evidencia.',
        ]);

        $data['observaciones'] = RichTextSanitizer::clean($data['observaciones']);

        return $data;
    }

    private function normalizeModality(array $data, Request $request, $alumnos): array
    {
        if ($data['modalidad'] !== 'individual') {
            $data['id_alumno'] = null;
            return $data;
        }

        $studentId = (int) ($data['id_alumno'] ?? 0);
        $alumno = $alumnos->firstWhere('id', $studentId);
        abort_unless($alumno, 422, 'Selecciona un alumno que pertenezca al grupo.');
        $data['id_alumno'] = $alumno->id;
        $data['alumnos_atendidos'] = 1;
        $data['alumnos_faltantes'] = 0;
        $data['total_alumnos'] = 1;
        $data['atendidos_hombres'] = (int) ($alumno->genero == 0);
        $data['atendidos_mujeres'] = (int) ($alumno->genero != 0);
        $data['total_gatendidos'] = 1;
        $data['alumnos'] = $alumno->nombre_completo;

        return $data;
    }

    private function assertSemanaForGroup(Semana $semana, GrupoMaster $grupo): void
    {
        $semana->loadMissing('pat');
        abort_unless(
            $semana->pat && (int) $semana->pat->id_semestre === (int) $grupo->id_semestre,
            404,
            'Esta semana del PAT no corresponde al semestre del grupo seleccionado.',
        );
    }

    private function storeEvidence(Request $request): ?string
    {
        $files = $request->file('evidencias', []);
        if ($files === []) {
            return null;
        }

        return collect($files)->map(fn ($file): string => $file->store('evidencias'))->implode(';');
    }

    private function deleteEvidence(?string $paths): void
    {
        foreach (array_filter(explode(';', (string) $paths)) as $path) {
            Storage::delete($path);
        }
    }

    private function gruposVisibles()
    {
        $query = GrupoMaster::with(['carrera', 'semestre', 'grupoLetra'])->orderBy('id');
        if (! Auth::user()->hasAnyRole(['admin', 'psicologo'])) {
            $query->where('id_tutor', Auth::user()->tutor?->id ?? 0);
            $query->whereKey((int) session('id_grupo'));
        }

        return $query->get();
    }

    private function grupoVisible(int $idGrupo): GrupoMaster
    {
        $grupo = $this->gruposVisibles()->firstWhere('id', $idGrupo);
        abort_unless($grupo, 403, 'No tienes permiso para este grupo.');

        return $grupo;
    }
}
