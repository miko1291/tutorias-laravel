<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\GrupoMaster;
use App\Models\Notification;
use App\Models\Tutor;
use App\Support\RichTextSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = Notification::where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        $canCompose = Auth::user()->hasAnyRole(['admin', 'tutor']);
        $students = $canCompose ? $this->studentsAvailableToCurrentUser() : collect();

        return view('notification.index', [
            'notifications' => $notifications,
            'canCompose' => $canCompose,
            'students' => $students,
            'studentsByGroup' => $students->groupBy('id_grupo')->map(fn ($groupStudents) => $groupStudents->map(fn (Alumno $student): array => [
                'id' => $student->id,
                'label' => $student->nombre_completo.' · '.$student->matricula,
            ])->values())->all(),
            'groups' => $canCompose ? $this->groupsAvailableToCurrentUser() : collect(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(Auth::user()->hasAnyRole(['admin', 'tutor']), 403);

        $data = $request->validate([
            'audiencia' => ['required', Rule::in(['alumno', 'grupo'])],
            'id_alumno' => ['nullable', 'required_if:audiencia,alumno', 'integer', Rule::exists('alumno', 'id')],
            'id_grupo' => ['required', 'integer', Rule::exists('grupo_master', 'id')],
            'tipo' => ['required', Rule::in(['expediente', 'personalizado'])],
            'title' => ['nullable', 'string', 'required_if:tipo,personalizado', 'max:255'],
            'message' => ['nullable', 'string', 'required_if:tipo,personalizado', 'max:5000'],
            'update_expediente' => ['nullable', 'boolean'],
        ], [
            'id_alumno.required_if' => 'Selecciona el alumno que recibirá el aviso.',
            'id_grupo.required' => 'Selecciona primero el grupo.',
            'title.required_if' => 'Escribe un título para el aviso personalizado.',
            'message.required_if' => 'Escribe el contenido del aviso personalizado.',
        ]);

        $grupo = $this->groupsAvailableToCurrentUser()->firstWhere('id', (int) $data['id_grupo']);
        abort_unless($grupo, 403, 'No tienes permiso para enviar avisos a ese grupo.');

        if ($data['audiencia'] === 'alumno') {
            $alumno = $this->studentsAvailableToCurrentUser()->firstWhere('id', (int) $data['id_alumno']);
            abort_unless($alumno && $alumno->id_user && (int) $alumno->id_grupo === (int) $grupo->id, 403, 'El alumno debe pertenecer al grupo seleccionado.');
            $recipients = collect([$alumno]);
        } else {
            $recipients = Alumno::where('id_grupo', $grupo->id)->whereNotNull('id_user')->get();
            if ($recipients->isEmpty()) {
                return back()->withErrors(['id_grupo' => 'Este grupo no tiene alumnos con una cuenta para recibir notificaciones.'])->withInput();
            }
        }

        $esAvisoExpediente = $data['tipo'] === 'expediente';
        $title = trim((string) ($data['title'] ?? '')) ?: ($esAvisoExpediente ? 'Actualiza tu expediente' : '');
        $message = trim((string) ($data['message'] ?? '')) ?: ($esAvisoExpediente ? 'Revisa tus datos personales y académicos y actualiza tu expediente para mantener tu información al día.' : '');
        $message = RichTextSanitizer::clean($message);
        if (trim(strip_tags($message)) === '') {
            return back()->withErrors(['message' => 'Escribe el contenido del aviso.'])->withInput();
        }
        $url = ($esAvisoExpediente || ! empty($data['update_expediente'])) ? '/expediente/index' : null;

        DB::transaction(function () use ($recipients, $title, $message, $url): void {
            foreach ($recipients as $recipient) {
                Notification::create([
                    'user_id' => $recipient->id_user,
                    'title' => $title,
                    'message' => $message,
                    'type' => 'info',
                    'url' => $url,
                    'created_at' => time(),
                ]);
            }
        });

        $destinatarios = $recipients->count();
        $confirmation = $data['audiencia'] === 'grupo'
            ? 'El aviso se envió a '.$destinatarios.' '.($destinatarios === 1 ? 'alumno del grupo' : 'alumnos del grupo').'.'
            : 'El aviso se envió a '.$recipients->first()->nombre_completo.'.';

        return redirect('/notification/index')->with('success', $confirmation);
    }

    public function read(int $id)
    {
        $notification = Notification::where('id', $id)
            ->where('user_id', Auth::id())
            ->first();

        if (! $notification) {
            abort(404, 'Notificación no encontrada.');
        }

        if ($notification->read_at === null) {
            $notification->read_at = time();
            $notification->save();
        }

        if (! $notification->url) {
            return redirect('/notification/index');
        }

        $notificationUrl = rawurldecode($notification->url);
        // Los avisos antiguos pueden incluir el dominio del portal anterior.
        if (str_contains($notificationUrl, 'grupo-master/pendientes')) {
            parse_str((string) parse_url($notificationUrl, PHP_URL_QUERY), $params);
            $idGrupo = (int) ($params['idGrupo'] ?? 0);

            if (! $idGrupo) {
                $tutor = Tutor::where('id_user', Auth::id())->first();
                if ($tutor) {
                    $grupos = GrupoMaster::where('id_tutor', $tutor->id)
                        ->with(['carrera', 'semestre', 'grupoLetra'])
                        ->get();
                    foreach ($grupos as $grupo) {
                        if (str_contains($notification->message, $grupo->nombre)) {
                            $idGrupo = (int) $grupo->id;
                            break;
                        }
                    }
                }
            }

            return redirect()->to('/grupo-master/pendientes'.($idGrupo ? '?idGrupo='.$idGrupo : ''));
        }

        return redirect()->to($notification->url);
    }

    private function studentsAvailableToCurrentUser()
    {
        $query = Alumno::query()->with(['grupo.carrera', 'grupo.semestre', 'grupo.grupoLetra'])
            ->whereNotNull('id_user');

        if (Auth::user()->hasRole('admin')) {
            return $query->orderBy('apellidop')->orderBy('apellidom')->orderBy('nombres')->get();
        }

        return $query->whereIn('id_grupo', $this->groupsAvailableToCurrentUser()->pluck('id'))
            ->orderBy('apellidop')->orderBy('apellidom')->orderBy('nombres')->get();
    }

    private function groupsAvailableToCurrentUser()
    {
        $query = GrupoMaster::query()
            ->with(['carrera', 'semestre', 'grupoLetra'])
            ->withCount(['alumnos as alumnos_notificables_count' => fn ($alumnos) => $alumnos->whereNotNull('id_user')])
            ->orderBy('id');
        if (Auth::user()->hasRole('admin')) {
            return $query->get()->sortBy(fn (GrupoMaster $grupo): string => mb_strtolower($grupo->nombre))->values();
        }

        $tutor = Tutor::where('id_user', Auth::id())->first();
        return $tutor
            ? $query->where('id_tutor', $tutor->id)->get()->sortBy(fn (GrupoMaster $grupo): string => mb_strtolower($grupo->nombre))->values()
            : collect();
    }
}
