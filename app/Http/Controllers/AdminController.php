<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\Asistencia;
use App\Models\Carreras;
use App\Models\Canalizacion;
use App\Models\CicloEscolar;
use App\Models\Criterio;
use App\Models\Diagnostico;
use App\Models\Estatus;
use App\Models\GrupoLetra;
use App\Models\GrupoMaster;
use App\Models\LiberacionCredito;
use App\Models\Notification;
use App\Models\Pat;
use App\Models\Performance;
use App\Models\PeriodoEscolar;
use App\Models\Semana;
use App\Models\SemanaReal;
use App\Models\Semestre;
use App\Models\Tutor;
use App\Models\User;
use App\Support\RichTextSanitizer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function banners(): View
    {
        $saved = DB::table('portal_banners')->pluck('image_path', 'position');
        $banners = collect([
            1 => ['title' => 'Comunidad ITSVA', 'default' => 'tuto1.png'],
            2 => ['title' => 'Acompañamiento tutorial', 'default' => 'tuto2.png'],
            3 => ['title' => 'Vida estudiantil', 'default' => 'tuto3.png'],
        ])->map(fn (array $banner, int $position): array => $banner + [
            'position' => $position,
            'image_path' => $saved->get($position),
        ]);

        return view('admin.banners', ['banners' => $banners]);
    }

    public function saveBanner(Request $request, int $position): RedirectResponse
    {
        abort_unless(in_array($position, [1, 2, 3], true), 404);

        $data = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'image.required' => 'Selecciona una imagen para el banner.',
            'image.image' => 'El archivo debe ser una imagen válida.',
            'image.mimes' => 'Usa una imagen JPG, PNG o WebP.',
            'image.max' => 'La imagen debe pesar 5 MB o menos.',
        ]);

        $path = $data['image']->store('banners', 'public');
        $previous = DB::table('portal_banners')->where('position', $position)->value('image_path');
        DB::table('portal_banners')->updateOrInsert(
            ['position' => $position],
            ['image_path' => $path, 'updated_at' => now(), 'created_at' => now()]
        );
        if ($previous && $previous !== $path) {
            Storage::disk('public')->delete($previous);
        }

        return back()->with('success', 'La imagen del banner se actualizó correctamente.');
    }

    public function theme(): View
    {
        return view('admin.theme', [
            'selectedTheme' => DB::table('portal_theme_settings')->value('theme') ?? 'azul',
            'logoPath' => DB::table('portal_theme_settings')->value('logo_path'),
        ]);
    }

    public function saveTheme(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'theme' => ['required', 'in:azul,guinda'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg,webp', 'max:3072'],
        ]);
        $settings = DB::table('portal_theme_settings')->where('id', 1)->first();
        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('branding', 'public');
            if ($settings?->logo_path) Storage::disk('public')->delete($settings->logo_path);
        }
        DB::table('portal_theme_settings')->updateOrInsert(
            ['id' => 1],
            array_merge(['theme' => $data['theme'], 'updated_at' => now(), 'created_at' => now()], isset($data['logo_path']) ? ['logo_path' => $data['logo_path']] : [])
        );
        Cache::forget('portal_theme_name');

        return back()->with('success', 'La paleta de colores se actualizó para todo el sistema.');
    }

    public function index(): View
    {
        return view('admin.index', [
            'usersCount' => User::count(),
            'studentsCount' => Alumno::count(),
            'tutorsCount' => Tutor::count(),
            'groupsCount' => GrupoMaster::count(),
            'pendingExpedientes' => Alumno::pendientesExpediente()->count(),
        ]);
    }

    public function dashboard(Request $request): View
    {
        return view('admin.dashboard', $this->dashboardData($request->integer('periodo') ?: null));
    }

    public function dashboardPdf(Request $request)
    {
        $data = $this->dashboardData($request->integer('periodo') ?: null);
        $data['generatedAt'] = now();
        $logoPath = DB::table('portal_theme_settings')->value('logo_path');
        $logoFile = $logoPath ? Storage::disk('public')->path($logoPath) : public_path('images/logoitsva.png');
        $data['logo'] = is_file($logoFile) ? 'data:'.(mime_content_type($logoFile) ?: 'image/png').';base64,'.base64_encode(file_get_contents($logoFile)) : null;

        return Pdf::loadView('admin.dashboard-pdf', $data)
            ->setPaper('a4', 'landscape')
            ->download('reporte-tutorias-'.($data['periodoDashboard']?->id ?? 'general').'-'.now()->format('Ymd').'.pdf');
    }

    public function notifyPendingExpedientes(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'periodo' => ['required', 'integer', 'exists:periodo_escolar,id'],
        ]);
        $groupIds = GrupoMaster::where('id_periodo', $data['periodo'])->pluck('id');
        $students = $groupIds->isEmpty()
            ? collect()
            : Alumno::pendientesExpediente()
                ->whereIn('id_grupo', $groupIds)
                ->whereNotNull('id_user')
                ->get(['id', 'id_user']);

        if ($students->isEmpty()) {
            return redirect()->route('admin.dashboard', ['periodo' => $data['periodo']])
                ->with('info', 'No hay alumnos con cuenta y expediente pendiente en este periodo.');
        }

        $timestamp = now()->timestamp;
        DB::transaction(function () use ($students, $timestamp): void {
            foreach ($students as $student) {
                Notification::create([
                    'user_id' => $student->id_user,
                    'title' => 'Actualiza tu expediente',
                    'message' => 'Revisa tus datos personales y académicos y actualiza tu expediente para mantener tu información al día.',
                    'type' => 'info',
                    'url' => '/expediente/index',
                    'created_at' => $timestamp,
                ]);
            }
        });

        return redirect()->route('admin.dashboard', ['periodo' => $data['periodo']])
            ->with('success', 'Se notificó a '.$students->count().' '.($students->count() === 1 ? 'alumno pendiente' : 'alumnos pendientes').' para actualizar su expediente.');
    }

    private function dashboardData(?int $periodoId): array
    {
        $today = now()->toDateString();
        $periodo = $periodoId
            ? PeriodoEscolar::with('ciclo')->findOrFail($periodoId)
            : PeriodoEscolar::with('ciclo')
                ->whereDate('date_start', '<=', $today)
                ->whereDate('date_end', '>=', $today)
                ->orderByDesc('date_start')
                ->first();

        if (! $periodo) {
            $periodo = PeriodoEscolar::with('ciclo')
                ->whereHas('grupoMasters')
                ->orderByDesc('date_start')
                ->first();
        }

        $groupsQuery = GrupoMaster::with(['carrera', 'semestre', 'grupoLetra', 'tutor'])
            ->withCount('alumnos')
            ->orderBy('id');
        if ($periodo) {
            $groupsQuery->where('id_periodo', $periodo->id);
        }
        $dashboardGroups = $groupsQuery->get();
        $groupIds = $dashboardGroups->modelKeys();
        $studentTotal = (int) $dashboardGroups->sum('alumnos_count');
        $pendingNotificationCount = $groupIds
            ? Alumno::pendientesExpediente()->whereIn('id_grupo', $groupIds)->whereNotNull('id_user')->count()
            : 0;

        $latestExpedienteIds = DB::table('alumno_expediente')
            ->selectRaw('MAX(id) as id')
            ->groupBy('id_alumno');
        $expedientesByGroup = collect();
        if ($groupIds) {
            $expedientesByGroup = DB::table('alumno_expediente as ae')
                ->joinSub($latestExpedienteIds, 'latest', fn ($join) => $join->on('ae.id', '=', 'latest.id'))
                ->join('alumno as a', 'a.id', '=', 'ae.id_alumno')
                ->whereIn('a.id_grupo', $groupIds)
                ->select('a.id_grupo')
                ->selectRaw("SUM(CASE WHEN ae.estatus IN ('enviado', 'aprobado') THEN 1 ELSE 0 END) as enviados")
                ->groupBy('a.id_grupo')
                ->get()
                ->keyBy('id_grupo');
        }
        $submittedExpedientes = (int) $expedientesByGroup->sum('enviados');
        $expedientePercent = $studentTotal ? (int) round($submittedExpedientes * 100 / $studentTotal) : 0;

        $attendanceQuery = Asistencia::query()->whereIn('id_grupo', $groupIds);
        if ($periodo) {
            $attendanceQuery->whereBetween('fecha', [$periodo->date_start->toDateString(), $periodo->date_end->toDateString()]);
        }
        $attendanceTotals = (clone $attendanceQuery)
            ->selectRaw('COALESCE(SUM(estado), 0) as presentes')
            ->selectRaw('COUNT(*) - COALESCE(SUM(estado), 0) as faltas')
            ->selectRaw('COUNT(*) as registros')
            ->first();
        $attendancePercent = $attendanceTotals->registros
            ? (int) round($attendanceTotals->presentes * 100 / $attendanceTotals->registros)
            : 0;
        $attendanceByDay = (clone $attendanceQuery)
            ->select('fecha')
            ->selectRaw('COALESCE(SUM(estado), 0) as presentes')
            ->selectRaw('COUNT(*) - COALESCE(SUM(estado), 0) as faltas')
            ->groupBy('fecha')
            ->orderByDesc('fecha')
            ->limit(10)
            ->get()
            ->reverse()
            ->values();

        $performanceRows = $groupIds
            ? Performance::whereIn('id_grupo', $groupIds)->get()
            : collect();
        $performanceTotals = [
            'excelente' => (int) $performanceRows->sum('eDesempeño'),
            'bueno' => (int) $performanceRows->sum('bDesempeño'),
            'riesgo' => (int) $performanceRows->sum('arDesempeño'),
        ];
        $performanceTotal = array_sum($performanceTotals);
        $performanceByGroup = $performanceRows->groupBy('id_grupo');
        $maxDailyMarks = max(1, (int) $attendanceByDay->max(fn ($day) => (int) $day->presentes + (int) $day->faltas));

        $groupSummary = $dashboardGroups->map(function (GrupoMaster $group) use ($expedientesByGroup, $performanceByGroup): array {
            $scores = $performanceByGroup->get($group->id, collect());
            $submitted = (int) ($expedientesByGroup->get($group->id)->enviados ?? 0);
            $total = (int) $group->alumnos_count;

            return [
                'group' => $group,
                'students' => $total,
                'submitted' => $submitted,
                'submitted_percent' => $total ? (int) round($submitted * 100 / $total) : 0,
                'excellent' => (int) $scores->sum('eDesempeño'),
                'good' => (int) $scores->sum('bDesempeño'),
                'risk' => (int) $scores->sum('arDesempeño'),
            ];
        });

        return [
            'periodoDashboard' => $periodo,
            'periodosDashboard' => PeriodoEscolar::with('ciclo')->orderByDesc('date_start')->get(),
            'selectedPeriodId' => $periodo?->id,
            'dashboardGroups' => $dashboardGroups,
            'groupSummary' => $groupSummary,
            'studentTotal' => $studentTotal,
            'pendingNotificationCount' => $pendingNotificationCount,
            'submittedExpedientes' => $submittedExpedientes,
            'expedientePercent' => $expedientePercent,
            'attendanceTotals' => $attendanceTotals,
            'attendancePercent' => $attendancePercent,
            'attendanceByDay' => $attendanceByDay,
            'maxDailyMarks' => $maxDailyMarks,
            'performanceTotals' => $performanceTotals,
            'performanceTotal' => $performanceTotal,
        ];
    }

    public function users(Request $request): View
    {
        $users = User::orderBy('username')->paginate(30);
        $roles = DB::table('auth_assignment')
            ->whereIn('user_id', $users->getCollection()->pluck('id')->map(static fn (int $id): string => (string) $id))
            ->get()
            ->groupBy('user_id')
            ->map(static fn ($assignments): string => $assignments->pluck('item_name')->implode(', '));

        $editUser = $request->integer('edit') ? User::findOrFail($request->integer('edit')) : null;

        return view('admin.users', [
            'users' => $users,
            'roles' => $roles,
            'editUser' => $editUser,
            'editRole' => $editUser ? DB::table('auth_assignment')->where('user_id', (string) $editUser->id)->value('item_name') : null,
        ]);
    }

    public function saveUser(Request $request, ?int $id = null): RedirectResponse
    {
        $user = $id ? User::findOrFail($id) : new User;
        $isRoot = $user->exists && $user->username === 'root';
        if ($isRoot) {
            $request->merge(['username' => 'root', 'status' => User::STATUS_ACTIVE, 'role' => 'admin']);
        }
        $data = $request->validate([
            'username' => ['required', 'string', 'max:255', 'unique:user,username'.($id ? ','.$id : '')],
            'email' => ['required', 'email', 'max:255'],
            'status' => ['required', 'integer', 'in:0,9,10'],
            'role' => ['required', 'string', 'max:64'],
            'password' => [$id ? 'nullable' : 'required', 'string', 'min:8'],
        ]);
        $user->fill($data);
        if ($data['password'] ?? null) {
            $user->password_hash = Hash::make($data['password']);
        }
        if (! $id) {
            $user->auth_key = str_repeat('a', 32);
        }

        DB::transaction(function () use ($user, $data): void {
            $user->save();
            DB::table('auth_assignment')->where('user_id', (string) $user->id)->delete();
            DB::table('auth_assignment')->insert([
                'item_name' => $data['role'],
                'user_id' => (string) $user->id,
                'created_at' => now()->timestamp,
            ]);
        });

        return back()->with('success', 'Usuario guardado correctamente.');
    }

    public function deleteUser(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        if ($user->username === 'root') {
            return back()->with('error', 'La cuenta root es el administrador principal del sistema y no se puede desactivar.');
        }

        $user->update(['status' => User::STATUS_DELETED]);

        return back()->with('success', 'Usuario desactivado correctamente.');
    }

    public function tutors(Request $request): View
    {
        return view('admin.tutors', [
            'tutors' => Tutor::with('user')->withCount('grupoMasters')->orderBy('apellido')->paginate(30),
            'users' => User::where('status', User::STATUS_ACTIVE)->orderBy('username')->get(),
            'editTutor' => $request->integer('edit') ? Tutor::findOrFail($request->integer('edit')) : null,
        ]);
    }

    public function saveTutor(Request $request, ?int $id = null): RedirectResponse
    {
        $tutor = $id ? Tutor::findOrFail($id) : new Tutor;
        $tutor->fill($request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:45'],
            'correo' => ['required', 'email', 'max:100'],
            'telefono' => ['required', 'string', 'max:20'],
            'genero' => ['required', 'integer', 'in:0,1'],
            'id_user' => ['required', 'integer', 'exists:user,id'],
        ]))->save();

        return back()->with('success', 'Tutor guardado correctamente.');
    }

    public function deleteTutor(int $id): RedirectResponse
    {
        Tutor::findOrFail($id)->delete();

        return back()->with('success', 'Tutor eliminado correctamente.');
    }

    public function catalog(Request $request, string $catalog): View
    {
        [$model, $title, $fields] = $this->catalogDefinition($catalog);
        $editable = in_array($catalog, ['ciclos', 'periodos'], true);

        return view('admin.catalog', [
            'catalog' => $catalog,
            'title' => $title,
            'fields' => $fields,
            'editItem' => $editable && $request->integer('editar') ? $model::findOrFail($request->integer('editar')) : null,
            'editable' => $editable,
            'statuses' => in_array($catalog, ['ciclos', 'periodos'], true) ? Estatus::orderBy('nombre')->get() : collect(),
            'cycles' => $catalog === 'periodos' ? CicloEscolar::orderByDesc('fecha_inicial')->get() : collect(),
            'items' => $catalog === 'periodos'
                ? PeriodoEscolar::with(['ciclo', 'estatus'])->orderByDesc('date_start')->paginate(30)
                : ($catalog === 'ciclos'
                    ? CicloEscolar::with('estatus')->orderByDesc('fecha_inicial')->paginate(30)
                    : ($catalog === 'semestres'
                        ? $model::orderBy('num_semestre')->orderBy('nombre')->paginate(30)
                        : $model::orderBy('id')->paginate(30))),
        ]);
    }

    public function saveCatalog(Request $request, string $catalog, ?int $id = null): RedirectResponse
    {
        [$model, , $fields] = $this->catalogDefinition($catalog);
        $item = $id ? $model::findOrFail($id) : new $model;
        if ($catalog === 'periodos') {
            $request->merge(['letra_periodo' => strtoupper(trim((string) $request->input('letra_periodo')))]);
        }
        $data = $request->validate($fields);
        if ($catalog === 'periodos' && $id && $item->letra_periodo !== $data['letra_periodo']) {
            $hasGroupsWithWrongSemester = GrupoMaster::where('id_periodo', $item->id)
                ->whereHas('semestre', function ($query) use ($data): void {
                    if ($data['letra_periodo'] === 'A') {
                        $query->whereRaw('MOD(num_semestre, 2) = 1');
                    } else {
                        $query->whereRaw('MOD(num_semestre, 2) = 0');
                    }
                })
                ->exists();

            if ($hasGroupsWithWrongSemester) {
                return back()->withErrors([
                    'letra_periodo' => 'No se puede cambiar el bloque mientras haya grupos con semestres que no corresponden. Ajusta primero esos grupos.',
                ])->withInput();
            }
        }
        if ($catalog === 'criterios') {
            $data['descripcion'] = RichTextSanitizer::clean($data['descripcion'] ?? '');
        }
        $item->fill($data)->save();

        return redirect('/admin/catalogos/'.$catalog.($id ? '?editar='.$item->id : ''))
            ->with('success', $id ? 'Registro actualizado correctamente.' : 'Catálogo actualizado correctamente.');
    }

    public function deleteCatalog(string $catalog, int $id): RedirectResponse
    {
        [$model] = $this->catalogDefinition($catalog);
        $model::findOrFail($id)->delete();

        return back()->with('success', 'Registro eliminado correctamente.');
    }

    public function groups(Request $request): View
    {
        $editGroup = $request->integer('edit') ? GrupoMaster::findOrFail($request->integer('edit')) : null;
        $groups = GrupoMaster::with(['periodo.estatus', 'carrera', 'semestre', 'grupoLetra', 'tutor'])
            ->withCount('alumnos')
            ->orderByDesc('id')
            ->get();
        $groups->each(function (GrupoMaster $group): void {
            $group->is_active = mb_strtolower(trim((string) $group->periodo?->estatus?->nombre)) === 'activo';
        });

        return view('admin.groups', [
            'groups' => $groups,
            'activeGroups' => $groups->where('is_active', true),
            'inactiveGroups' => $groups->where('is_active', false),
            'periodos' => PeriodoEscolar::with('ciclo')->orderByDesc('date_start')->get(),
            'carreras' => Carreras::orderBy('id')->get(),
            'semestres' => Semestre::orderBy('num_semestre')->get(),
            'letras' => GrupoLetra::orderBy('id')->get(),
            'tutores' => Tutor::orderBy('apellido')->get(),
            'editGroup' => $editGroup,
            'importStatus' => $request->filled('import_token')
                ? app(\App\Services\GrupoRosterImportService::class)->status((string) $request->query('import_token'), (int) $request->user()->id)
                : null,
            'groupStudents' => $editGroup
                ? Alumno::where('id_grupo', $editGroup->id)->orderBy('apellidop')->orderBy('nombres')->get()
                : collect(),
            'availableStudents' => Alumno::where(function ($query): void {
                $query->whereNull('id_grupo')->orWhere('id_grupo', 0);
            })->orderBy('apellidop')->orderBy('nombres')->get(),
        ]);
    }

    public function groupDetails(Request $request, int $id): View
    {
        $group = GrupoMaster::with([
            'periodo.ciclo', 'periodo.estatus', 'carrera', 'semestre', 'grupoLetra', 'tutor',
            'alumnos' => fn ($query) => $query->with('latestExpediente')->orderBy('apellidop')->orderBy('apellidom')->orderBy('nombres'),
        ])->findOrFail($id);
        $request->session()->put('id_grupo', (int) $group->id);
        $studentIds = $group->alumnos->modelKeys();
        $pats = Pat::with(['semanas' => fn ($query) => $query->with(['semanasReales' => fn ($real) => $real->where('id_grupomaster', $group->id)->with('alumno')->orderByDesc('id')])->orderBy('num_semana')->orderBy('id')])
            ->where('id_semestre', $group->id_semestre)
            ->orderByDesc('estatus')->orderByDesc('id')->get();
        $patIds = $pats->pluck('id');
        $weeklyRecords = SemanaReal::with(['semana.pat', 'alumno'])
            ->where('id_grupomaster', $group->id)
            ->whereHas('semana', fn ($query) => $query->whereIn('id_pat', $patIds))
            ->orderByDesc('id')->get();
        $diagnostics = Diagnostico::with('alumno')->whereIn('id_alumno', $studentIds)->orderByDesc('id')->get();
        $channelings = Canalizacion::with('alumno')->whereIn('id_alumno', $studentIds)->orderByDesc('id')->get();
        $attendance = Asistencia::with('alumno')->where('id_grupo', $group->id)->orderByDesc('fecha')->orderBy('id_alumno')->get();
        $attendanceByDate = $attendance->groupBy(fn (Asistencia $item): string => (string) $item->fecha?->format('Y-m-d'));
        $performance = Performance::where('id_grupo', $group->id)->orderByDesc('id')->get();
        $creditRecords = LiberacionCredito::with(['alumno', 'periodo.ciclo', 'ciclo'])
            ->whereIn('id_alumno', $studentIds)
            ->orderByDesc('updated_at')->get();

        return view('admin.group-details', compact(
            'group', 'pats', 'weeklyRecords', 'diagnostics', 'channelings', 'attendance',
            'attendanceByDate', 'performance', 'creditRecords'
        ));
    }

    public function saveGroup(Request $request, ?int $id = null): RedirectResponse
    {
        $group = $id ? GrupoMaster::findOrFail($id) : new GrupoMaster;
        $data = $request->validate([
            'id_periodo' => ['required', 'integer', 'exists:periodo_escolar,id'],
            'id_carrera' => ['required', 'integer', 'exists:carreras,id'],
            'id_semestre' => ['required', 'integer', 'exists:semestre,id'],
            'id_grupoLetra' => ['required', 'integer', 'exists:grupo_letra,id'],
            'id_tutor' => ['nullable', 'integer', 'exists:tutor,id'],
        ]);
        $periodo = PeriodoEscolar::findOrFail($data['id_periodo']);
        $semestre = Semestre::findOrFail($data['id_semestre']);
        $letraPeriodo = strtoupper(trim($periodo->letra_periodo));
        $paridadCorrecta = $letraPeriodo === 'A'
            ? $semestre->num_semestre % 2 === 0
            : ($letraPeriodo === 'B' ? $semestre->num_semestre % 2 === 1 : true);
        $mantieneAsignacionExistente = $id
            && (int) $group->id_periodo === (int) $data['id_periodo']
            && (int) $group->id_semestre === (int) $data['id_semestre'];

        if (! $paridadCorrecta && ! $mantieneAsignacionExistente) {
            $semestresPermitidos = $letraPeriodo === 'A' ? '2, 4 y 6' : '1, 3 y 5';
            return back()->withErrors([
                'id_semestre' => 'El periodo '.$periodo->nombre.' ('.$letraPeriodo.') solo admite los semestres '.$semestresPermitidos.'.',
            ])->withInput();
        }

        $group->fill($data)->save();

        return back()->with('success', 'Grupo guardado correctamente.');
    }

    public function assignStudent(Request $request, int $id): RedirectResponse
    {
        GrupoMaster::findOrFail($id);
        $data = $request->validate([
            'id_alumno' => ['required', 'integer', 'exists:alumno,id'],
        ]);

        Alumno::whereKey($data['id_alumno'])->update(['id_grupo' => $id]);

        return redirect('/admin/groups?edit='.$id)
            ->with('success', 'Alumno asignado al grupo correctamente.');
    }

    public function unassignStudent(int $id, int $idAlumno): RedirectResponse
    {
        $group = GrupoMaster::findOrFail($id);
        Alumno::whereKey($idAlumno)->where('id_grupo', $group->id)->update(['id_grupo' => 0]);

        return redirect('/admin/groups?edit='.$id)
            ->with('success', 'Alumno retirado del grupo. Sus datos se conservaron.');
    }

    public function deleteGroup(int $id): RedirectResponse
    {
        DB::transaction(function () use ($id): void {
            $group = GrupoMaster::findOrFail($id);
            Alumno::where('id_grupo', $group->id)->update(['id_grupo' => 0]);
            $group->delete();
        });

        return back()->with('success', 'Grupo eliminado correctamente. Los alumnos quedaron sin grupo.');
    }

    public function pats(Request $request): View
    {
        $patEditar = $request->integer('editar') ? Pat::findOrFail($request->integer('editar')) : null;

        return view('admin.program', [
            'title' => 'Programas de acción tutorial',
            'kind' => 'pat',
            'items' => Pat::with('semestre')->withCount('semanas')->orderBy('id')->paginate(30),
            'semestres' => Semestre::orderBy('num_semestre')->get(),
            'patEditar' => $patEditar,
        ]);
    }

    public function showPat(int $id): View
    {
        $pat = Pat::with([
            'semestre',
            'semanas' => fn ($query) => $query->orderBy('num_semana')->orderBy('id'),
        ])->findOrFail($id);

        return view('admin.pat-show', compact('pat'));
    }

    public function savePat(Request $request, ?int $id = null): RedirectResponse
    {
        $pat = $id ? Pat::findOrFail($id) : new Pat;
        $data = $request->validate([
            'id_semestre' => ['required', 'integer', 'exists:semestre,id'],
            'nombre' => ['required', 'string', 'max:100'],
            'descripcion' => ['nullable', 'string', 'max:20000'],
            'estatus' => ['required', 'integer', 'in:0,1'],
        ]);
        $data['descripcion'] = RichTextSanitizer::clean($data['descripcion'] ?? '');
        $pat->fill($data)->save();

        return redirect('/admin/pat'.($id ? '?editar='.$pat->id.'#pat-form' : ''))
            ->with('success', $id ? 'PAT actualizado correctamente.' : 'PAT guardado correctamente.');
    }

    public function deletePat(int $id): RedirectResponse
    {
        Pat::findOrFail($id)->delete();

        return back()->with('success', 'PAT eliminado correctamente.');
    }

    public function semanasAdmin(Request $request): View
    {
        $semanaEditar = $request->filled('editar')
            ? Semana::findOrFail($request->integer('editar'))
            : null;
        $patSeleccionado = $semanaEditar?->id_pat ?? ($request->integer('pat') ?: null);
        $semanasQuery = Semana::with('pat')->orderBy('num_semana')->orderBy('id');
        if ($patSeleccionado) {
            $semanasQuery->where('id_pat', $patSeleccionado);
        }

        return view('admin.program', [
            'title' => 'Semanas del PAT',
            'kind' => 'semana',
            'items' => $semanasQuery->paginate(30),
            'pats' => Pat::orderBy('id')->get(),
            'semanaEditar' => $semanaEditar,
            'patSeleccionado' => $patSeleccionado,
        ]);
    }

    public function saveSemana(Request $request, ?int $id = null): RedirectResponse
    {
        $semana = $id ? Semana::findOrFail($id) : new Semana;
        $validated = $request->validate([
            'num_semana' => ['required', 'integer', 'min:1'],
            'nombre' => ['required', 'string', 'max:100'],
            'tipo_tutoria' => ['required', 'integer', 'in:1,2'],
            'fecha_inicio' => ['nullable', 'date_format:Y-m-d', 'required_with:fecha_fin'],
            'fecha_fin' => ['nullable', 'date_format:Y-m-d', 'required_with:fecha_inicio', 'after_or_equal:fecha_inicio'],
            'tematica' => ['required', 'string', 'max:20000'],
            'objetivos' => ['required', 'string', 'max:20000'],
            'justificacion' => ['required', 'string', 'max:20000'],
            'estrategias_tutor' => ['required', 'string', 'max:20000'],
            'acciones' => ['required', 'string', 'max:20000'],
            'estrategias_tutorado' => ['nullable', 'string', 'max:20000'],
            'id_pat' => ['required', 'integer', 'exists:pat,id'],
        ]);

        foreach (['tematica', 'objetivos', 'justificacion', 'estrategias_tutor', 'acciones', 'estrategias_tutorado'] as $field) {
            $validated[$field] = RichTextSanitizer::clean($validated[$field] ?? '');
        }

        $semana->fill($validated)->save();

        return redirect('/admin/pat/'.$semana->id_pat)->with('success', $id ? 'Semana del PAT actualizada correctamente.' : 'Semana del PAT creada correctamente.');
    }

    public function deleteSemana(int $id): RedirectResponse
    {
        Semana::findOrFail($id)->delete();

        return back()->with('success', 'Semana eliminada correctamente.');
    }

    public function performances(): View
    {
        return view('admin.program', [
            'title' => 'Desempeño de grupos',
            'kind' => 'performance',
            'items' => Performance::with('grupo')->orderByDesc('id')->paginate(30),
            'groups' => GrupoMaster::with(['carrera', 'semestre', 'grupoLetra'])->orderBy('id')->get(),
        ]);
    }

    public function savePerformance(Request $request, ?int $id = null): RedirectResponse
    {
        $performance = $id ? Performance::findOrFail($id) : new Performance;
        $data = $request->validate([
            'id_grupo' => ['required', 'integer', 'exists:grupo_master,id'],
            'eDesempeño' => ['required', 'integer', 'min:0'],
            'bDesempeño' => ['required', 'integer', 'min:0'],
            'arDesempeño' => ['required', 'integer', 'min:0'],
            'comentarios' => ['nullable', 'string', 'max:20000'],
        ]);
        $data['comentarios'] = RichTextSanitizer::clean($data['comentarios'] ?? '');
        $performance->fill($data)->save();

        return back()->with('success', 'Desempeño guardado correctamente.');
    }

    public function deletePerformance(int $id): RedirectResponse
    {
        Performance::findOrFail($id)->delete();

        return back()->with('success', 'Desempeño eliminado correctamente.');
    }

    private function catalogDefinition(string $catalog): array
    {
        return match ($catalog) {
            'carreras' => [Carreras::class, 'Carreras', ['nombre' => ['required', 'string', 'max:150']]],
            'estatus' => [Estatus::class, 'Estatus', ['nombre' => ['required', 'string', 'max:50']]],
            'grupo-letra' => [GrupoLetra::class, 'Letras de grupo', ['letra_key' => ['required', 'string', 'max:2']]],
            'semestres' => [Semestre::class, 'Semestres', ['nombre' => ['required', 'string', 'max:50'], 'num_semestre' => ['required', 'integer', 'min:1']]],
            'criterios' => [Criterio::class, 'Criterios', ['nombre' => ['required', 'string', 'max:150'], 'descripcion' => ['nullable', 'string', 'max:20000']]],
            'ciclos' => [CicloEscolar::class, 'Ciclos escolares', ['nombre' => ['required', 'string', 'max:100'], 'fecha_inicial' => ['required', 'date'], 'fecha_final' => ['required', 'date', 'after_or_equal:fecha_inicial'], 'id_estatus' => ['required', 'integer', 'exists:estatus,id']]],
            'periodos' => [PeriodoEscolar::class, 'Periodos escolares', ['nombre' => ['required', 'string', 'max:50'], 'id_estatus' => ['required', 'integer', 'exists:estatus,id'], 'letra_periodo' => ['required', 'string', 'max:2', Rule::in(['A', 'B'])], 'date_start' => ['required', 'date'], 'date_end' => ['required', 'date', 'after_or_equal:date_start'], 'id_ciclo' => ['required', 'integer', 'exists:ciclo_escolar,id']]],
            default => abort(404),
        };
    }
}
