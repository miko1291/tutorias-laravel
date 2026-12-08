<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\AlumnoExpediente;
use App\Models\GrupoMaster;
use App\Services\AlumnoAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;

class AlumnoController extends Controller
{
    public function index(Request $request)
    {
        $grupos = GrupoMaster::with(['carrera', 'semestre', 'grupoLetra'])
            ->withCount('alumnos')
            ->get()
            ->sortBy(fn (GrupoMaster $grupo): string => mb_strtolower($grupo->nombre))
            ->values();
        $grupoSeleccionado = $grupos->firstWhere('id', $request->integer('id_grupo'));
        $query = Alumno::with('user');

        if ($grupoSeleccionado) {
            $query->where('id_grupo', $grupoSeleccionado->id);
        } else {
            $query->whereRaw('1 = 0');
        }

        foreach (['id', 'genero'] as $campo) {
            if ($request->filled($campo)) {
                $query->where($campo, (int) $request->query($campo));
            }
        }

        if ($request->filled('fecha_nac')) {
            $query->where('fecha_nac', $request->query('fecha_nac'));
        }

        foreach (['nombres', 'apellidop', 'apellidom', 'matricula', 'correo', 'telefono', 'ciudad'] as $campo) {
            if ($request->filled($campo)) {
                $query->where($campo, 'like', '%'.trim((string) $request->query($campo)).'%');
            }
        }

        $query->orderBy('apellidop')->orderBy('apellidom')->orderBy('nombres')->orderBy('id');

        $alumnos = $query->paginate(100)->withQueryString();

        return view('alumno.index', [
            'alumnos' => $alumnos,
            'grupos' => $grupos,
            'grupoSeleccionado' => $grupoSeleccionado,
        ]);
    }

    public function view(int $id)
    {
        $model = Alumno::findOrFail($id);
        if (auth()->user()?->hasRole('tutor')) {
            abort_unless((int) $model->id_grupo === (int) session('id_grupo'), 403, 'El alumno no pertenece al grupo seleccionado.');
        }

        return view('alumno.view', ['model' => $model]);
    }

    public function ficha(int $id)
    {
        $alumno = Alumno::findOrFail($id);
        $grupoSeleccionado = (int) Session::get('id_grupo');

        if ($grupoSeleccionado !== (int) $alumno->id_grupo) {
            abort(403, 'No tienes permiso para consultar este expediente.');
        }

        $expediente = AlumnoExpediente::where('id_alumno', $alumno->id)->orderByDesc('id')->first();

        return view('alumno.ficha', [
            'alumno' => $alumno,
            'expediente' => $expediente,
            'respuestas' => $expediente ? $expediente->getRespuestas() : [],
            'allowEdit' => false,
        ]);
    }

    public function create(Request $request, int $id_grupo = 0)
    {
        $user = $request->user();
        $id_grupo = $user->hasRole('tutor') ? (int) session('id_grupo') : ($id_grupo ?: $request->integer('id_grupo'));
        $grupo = GrupoMaster::find($id_grupo);
        if ($id_grupo <= 0 || ! $grupo || ($user->hasRole('tutor') && (int) $grupo->id_tutor !== (int) $user->tutor?->id)) {
            return redirect('/alumno/index')->with('error', 'Selecciona un grupo antes de registrar un alumno.');
        }

        $model = new Alumno;
        $model->id_grupo = $id_grupo;

        if ($request->isMethod('post')) {
            $model->fill($request->validate(self::reglas()));
            $model->id_grupo = $id_grupo;
            DB::transaction(function () use ($model): void {
                $model->save();
                app(AlumnoAccountService::class)->sync($model);
            });

            return redirect($user->hasRole('tutor') ? '/grupo-master/index' : '/alumno/index?id_grupo='.$id_grupo)
                ->with('success', 'Alumno creado. Usuario: nombre completo; contraseña inicial: matrícula.');
        }

        return view('alumno.create', ['model' => $model, 'id_grupo' => $id_grupo]);
    }

    public function update(Request $request, int $id)
    {
        $model = Alumno::findOrFail($id);
        $user = $request->user();
        if ($user->hasRole('tutor')) {
            abort_unless((int) $model->id_grupo === (int) session('id_grupo'), 403, 'El alumno no pertenece a tu grupo seleccionado.');
        }

        if ($request->isMethod('post')) {
            $data = $request->validate(self::reglas());
            if ($user->hasRole('tutor')) $data['id_grupo'] = $model->id_grupo;
            $model->fill($data);
            DB::transaction(function () use ($model): void {
                $model->save();
                app(AlumnoAccountService::class)->sync($model);
            });

            return redirect($user->hasRole('tutor') ? '/grupo-master/index' : '/grupo-master/index?id='.$model->id)
                ->with('success', 'Alumno actualizado. Su usuario y contraseña se sincronizaron con el nombre completo y la matrícula.');
        }

        return view('alumno.update', ['model' => $model]);
    }

    public function delete(int $id)
    {
        $alumno = Alumno::findOrFail($id);
        if (request()->user()->hasRole('tutor')) {
            abort_unless((int) $alumno->id_grupo === (int) session('id_grupo'), 403, 'El alumno no pertenece a tu grupo seleccionado.');
            $alumno->update(['id_grupo' => 0]);

            return redirect('/grupo-master/index')->with('success', 'El alumno fue retirado de tu grupo. Sus datos y expediente se conservaron.');
        }
        $alumno->delete();

        return redirect('/grupo-master/index');
    }

    protected static function reglas(): array
    {
        return [
            'nombres' => ['required', 'string', 'max:100'],
            'apellidop' => ['required', 'string', 'max:50'],
            'apellidom' => ['required', 'string', 'max:50'],
            'matricula' => ['required', 'string', 'max:50'],
            'correo' => ['required', 'string', 'max:50'],
            'telefono' => ['required', 'string', 'max:20'],
            'fecha_nac' => ['required', 'date'],
            'ciudad' => ['required', 'string', 'max:50'],
            'genero' => ['required', 'integer', Rule::in([0, 1])],
            'id_grupo' => ['nullable', 'integer', Rule::exists('grupo_master', 'id')],
            'observaciones_salud' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
