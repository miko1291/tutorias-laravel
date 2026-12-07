<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\AlumnoExpediente;
use App\Models\GrupoMaster;
use App\Models\Notification;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function index()
    {
        if (! Auth::check()) {
            return redirect('/site/acceso');
        }

        if (Auth::user()->hasRole('admin')) {
            return redirect('/admin/index');
        }

        $alumno = Alumno::with('grupo.tutor')->where('id_user', Auth::id())->first();
        $tutor = Tutor::where('id_user', Auth::id())->first();
        $expediente = $alumno
            ? AlumnoExpediente::where('id_alumno', $alumno->id)->orderByDesc('id')->first()
            : null;

        $grupos = $tutor ? GrupoMaster::with(['carrera', 'semestre', 'grupoLetra'])->withCount('alumnos')->where('id_tutor', $tutor->id)->get() : collect();
        $grupoActual = $grupos->firstWhere('id', (int) session('id_grupo'));
        if (! $grupoActual && session()->has('id_grupo')) {
            session()->forget('id_grupo');
        }
        $pendientesTutor = $tutor ? Alumno::pendientesExpediente()->whereIn('id_grupo', $grupos->pluck('id'))->count() : 0;
        $avisosRecientes = Notification::where('user_id', Auth::id())->orderByDesc('created_at')->limit(3)->get();
        $bannerImages = DB::table('portal_banners')->pluck('image_path', 'position')->all();

        return view('site.index', [
            'alumno' => $alumno,
            'tutor' => $tutor,
            'expediente' => $expediente,
            'grupos' => $grupos,
            'grupoActual' => $grupoActual,
            'pendientesTutor' => $pendientesTutor,
            'avisosRecientes' => $avisosRecientes,
            'bannerImages' => $bannerImages,
        ]);
    }

    public function acceso()
    {
        return view('site.acceso');
    }

    public function showLogin(Request $request)
    {
        if (Auth::check()) {
            return redirect('/');
        }

        $perfil = $request->query('perfil', 'alumno');
        $perfiles = [
            'alumno' => [
                'nombre' => 'Alumnos',
                'titulo' => 'Acceso para alumnos',
                'descripcion' => 'Consulta y actualiza tu perfil y expediente tutorial.',
                'icono' => 'fa-user-graduate',
            ],
            'tutor' => [
                'nombre' => 'Tutores',
                'titulo' => 'Acceso para tutores',
                'descripcion' => 'Consulta tus grupos y da seguimiento a tus estudiantes.',
                'icono' => 'fa-chalkboard-teacher',
            ],
            'admin' => [
                'nombre' => 'Administradores',
                'titulo' => 'Acceso administrativo',
                'descripcion' => 'Administra usuarios, grupos, permisos y la configuración del programa.',
                'icono' => 'fa-shield-alt',
            ],
            'psicologo' => [
                'nombre' => 'Psicología',
                'titulo' => 'Acceso para psicología',
                'descripcion' => 'Organiza el expediente institucional y consulta las herramientas de seguimiento disponibles para tu cuenta.',
                'icono' => 'fa-heart',
            ],
        ];
        $perfil = is_string($perfil) && array_key_exists($perfil, $perfiles) ? $perfil : 'alumno';
        $perfilActual = $perfiles[$perfil] ?? $perfiles['alumno'];

        return view('site.login', ['perfil' => $perfilActual, 'perfilClave' => $perfil]);
    }

    public function manual(Request $request): View
    {
        $manuales = require resource_path('manuales.php');
        $roles = $request->user()?->roles() ?? [];
        if (in_array('alumno', $roles, true) && ! array_intersect(['admin', 'tutor', 'psicologo', 'psicologa'], $roles)) {
            $manuales = ['alumno' => $manuales['alumno']];
        }
        $default = in_array('admin', $roles, true) ? 'admin' : (in_array('alumno', $roles, true) ? 'alumno' : (array_intersect(['psicologo', 'psicologa'], $roles) ? 'psicologo' : (in_array('tutor', $roles, true) ? 'tutor' : 'alumno')));
        $perfil = $request->query('perfil', $default);
        $perfil = is_string($perfil) && isset($manuales[$perfil]) ? $perfil : $default;

        return view('site.manual', ['manuales' => $manuales, 'perfil' => $perfil, 'manual' => $manuales[$perfil]]);
    }

    public function login(Request $request)
    {
        if (Auth::check()) {
            return redirect('/');
        }

        $credentials = $request->validate([
            'username' => ['required'],
            'password' => ['required'],
        ], [
            'username.required' => 'Escribe tu usuario.',
            'password.required' => 'Escribe tu contraseña.',
        ]);

        $user = User::findActiveByUsername($credentials['username']);
        $passwordMatches = $user && Hash::check($credentials['password'], $user->getAuthPassword());

        if (! $passwordMatches && $request->input('perfil') === 'alumno') {
            $driver = DB::connection()->getDriverName();
            $fullNameExpression = in_array($driver, ['mysql', 'mariadb'], true)
                ? "TRIM(CONCAT_WS(' ', alumno.nombres, alumno.apellidop, alumno.apellidom))"
                : "TRIM(alumno.nombres || ' ' || alumno.apellidop || ' ' || alumno.apellidom)";

            $user = User::query()
                ->select('user.*')
                ->join('alumno', 'alumno.id_user', '=', 'user.id')
                ->where('user.status', User::STATUS_ACTIVE)
                ->whereRaw("LOWER({$fullNameExpression}) = ?", [mb_strtolower(trim($credentials['username']))])
                ->get()
                ->first(fn (User $candidate): bool => Hash::check($credentials['password'], $candidate->getAuthPassword()));
            $passwordMatches = (bool) $user;
        }

        if (! $passwordMatches) {
            return back()
                ->withErrors(['password' => 'El usuario o la contraseña son incorrectos.'])
                ->withInput($request->only('username'));
        }

        Auth::login($user, $request->boolean('rememberMe', true));
        $request->session()->regenerate();

        if ($user->hasRole('tutor')) {
            $request->session()->forget('id_grupo');
        }

        return redirect()->intended('/');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function assignIdGrupo(Request $request, $id_grupo)
    {
        abort_unless(Auth::check(), 401);
        if (! $id_grupo) {
            return redirect('/select-grupo/index')->with('error', 'Selecciona un grupo válido.');
        }

        $grupoQuery = GrupoMaster::whereKey((int) $id_grupo);
        if (Auth::user()->hasRole('tutor')) {
            $tutor = Tutor::where('id_user', Auth::id())->first();
            $grupoQuery->where('id_tutor', $tutor?->id ?? 0);
        } elseif (! Auth::user()->hasRole('admin')) {
            abort(403, 'No tienes permiso para seleccionar grupos.');
        }

        $grupo = $grupoQuery->first();
        abort_unless($grupo, 403, 'El grupo no está asignado a tu cuenta.');

        $request->session()->put('id_grupo', (int) $grupo->id);

        return redirect('/site/index')->with('success', 'Grupo seleccionado: '.$grupo->nombre.'.');
    }

    public function clearIdGrupo(Request $request)
    {
        $request->session()->forget('id_grupo');

        return redirect('/select-grupo/index');
    }
}
