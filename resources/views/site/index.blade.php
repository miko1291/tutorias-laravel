@extends('layouts.app')
@section('title', 'Mi inicio · Tutorías')
@php
    $roles = auth()->user()->roles();
    $esAlumno = in_array('alumno', $roles, true);
    $esPsicologia = !$esAlumno && (bool) array_intersect(['psicologo', 'psicologa'], $roles);
    $esTutor = !$esAlumno && !$esPsicologia && in_array('tutor', $roles, true);
    $usaCarrusel = $esAlumno || $esTutor;
    $enviado = $expediente && in_array($expediente->estatus, ['enviado', 'aprobado'], true);
    $perfilManual = $esAlumno ? 'alumno' : ($esTutor ? 'tutor' : ($esPsicologia ? 'psicologo' : 'alumno'));
    $iconoInicio = $esAlumno ? 'mortarboard' : ($esTutor ? 'person-workspace' : ($esPsicologia ? 'clipboard-pulse' : 'grid'));
@endphp
@section('content')
<div class="portal-page">
    @if($usaCarrusel) @include('site._student-carousel', ['audiencia' => $esTutor ? 'tutor' : 'alumno']) @endif
    <header class="portal-hero"><div class="portal-hero-heading"><span class="portal-hero-icon"><i class="bi bi-{{ $iconoInicio }}" aria-hidden="true"></i></span><div>@unless($esAlumno)<span class="portal-kicker">{{ $esTutor ? 'Espacio de tutoría' : ($esPsicologia ? 'Espacio de psicología' : 'Programa Institucional de Tutorías') }}</span>@endunless<h1>Hola, {{ $esAlumno && $alumno ? $alumno->nombres : ($esTutor && $tutor ? $tutor->nombre : auth()->user()->username) }}</h1><p>{{ $esAlumno ? 'Consulta tu expediente y los avisos de tutoría.' : ($esTutor ? 'Consulta tus grupos, asistencias y expedientes pendientes.' : 'Consulta los expedientes y registros de atención.') }}</p>
        @if($esAlumno)
            <div class="portal-student-tutor-inline" aria-label="Información de tu tutor"><i class="bi bi-person-workspace" aria-hidden="true"></i><span><b>Tutor/a:</b> {{ $alumno?->grupo?->tutor?->nombre_completo ?? 'Aún no asignado' }}</span>@if($alumno?->grupo?->nombre)<span class="portal-tutor-inline-group">{{ $alumno->grupo->nombre }}</span>@endif @if($alumno?->grupo?->tutor?->correo)<a href="mailto:{{ $alumno->grupo->tutor->correo }}"><i class="bi bi-envelope" aria-hidden="true"></i>{{ $alumno->grupo->tutor->correo }}</a>@elseif(!$alumno?->grupo?->tutor)<span class="portal-tutor-inline-help">Consulta con coordinación</span>@endif</div>
        @endif
        </div></div>
    @if($esAlumno)<a class="portal-primary" href="{{ url($enviado ? '/expediente/ficha' : '/expediente/index') }}">{{ $enviado ? 'Ver mi expediente' : 'Completar mi expediente' }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    @elseif($esTutor)<a class="portal-primary" href="{{ url($grupoActual ? '/grupo-master/index' : '/select-grupo/index') }}">{{ $grupoActual ? 'Mi grupo' : 'Seleccionar grupo' }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    @elseif($esPsicologia)<a class="portal-primary" href="{{ url('/expediente-pregunta/index') }}">Diseñar expediente <i class="bi bi-arrow-right" aria-hidden="true"></i></a>@endif
    </header>
    @if($esAlumno)
        <div class="portal-student-dashboard">
            <div class="portal-student-main-column">
            <section class="portal-state {{ $enviado ? '' : 'is-pending' }} portal-student-status" aria-label="Estado de tu expediente">
                <i class="bi bi-{{ $enviado ? 'check-circle' : 'clipboard' }}" aria-hidden="true"></i>
                <div><strong>Estado del expediente</strong><span class="portal-status-pill"><i class="bi bi-{{ $enviado ? 'check-circle-fill' : 'clock-fill' }}" aria-hidden="true"></i>{{ $enviado ? 'Enviado' : 'Pendiente' }}</span><p>{{ $enviado ? 'Puedes consultar tus respuestas y actualizar tu información cuando lo necesites.' : 'Completa las secciones y envía tu expediente al terminar.' }}</p></div>
                <a class="portal-status-link" href="{{ url($enviado ? '/expediente/ficha' : '/expediente/index') }}">{{ $enviado ? 'Ver mi expediente' : 'Completar expediente' }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </section>
            <section class="portal-student-activities">
                <div class="portal-section-heading"><h2>¿Qué necesitas hacer?</h2></div>
                <div class="portal-cards">
                    <x-ui.portal-card title="Actualizar expediente" description="Responde por secciones y envía tu información." href="/expediente/index" icon="pencil-square" />
                    <x-ui.portal-card title="Mi expediente" description="Consulta la ficha con tus respuestas enviadas." href="/expediente/ficha" icon="folder2-open" />
                    <x-ui.portal-card title="Mi perfil" description="Revisa tus datos personales y académicos." href="/expediente/perfil" icon="person" />
                    <x-ui.portal-card title="Notificaciones" description="Lee los avisos y abre la actividad relacionada." href="/notification/index" icon="bell" />
                </div>
            </section>
            </div>
            <aside class="portal-student-sidebar">
            <section class="portal-panel portal-student-notices" aria-labelledby="recent-notices-title">
                <h2 id="recent-notices-title"><i class="bi bi-bell" aria-hidden="true"></i> Avisos recientes</h2>
                @forelse($avisosRecientes as $aviso)
                    <a class="portal-notice" href="{{ url('/notification/read/'.$aviso->id) }}"><span class="portal-notice-icon"><i class="bi bi-{{ $aviso->type === 'warning' ? 'exclamation-circle' : 'file-earmark-text' }}" aria-hidden="true"></i></span><div class="portal-notice-copy"><strong>{{ $aviso->title }}</strong><div class="portal-notice-message rich-text-output">{!! \App\Support\RichTextSanitizer::clean($aviso->message) !!}</div></div></a>
                @empty
                    <p class="portal-notice-empty">No tienes avisos recientes.</p>
                @endforelse
                <a class="portal-notices-all" href="{{ url('/notification/index') }}">Ver todos los avisos <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </section>
            <div class="portal-support portal-student-help">
                <section class="portal-panel"><span class="portal-kicker">Ayuda</span><h2>Manual de usuario</h2><p>Consulta las instrucciones para usar el sistema.</p><a class="portal-secondary" href="{{ url('/manual?perfil='.$perfilManual) }}">Consultar manual <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a></section>
            </div>
            </aside>
        </div>
    @elseif($esTutor)
        <div class="portal-student-dashboard portal-tutor-dashboard">
            <div class="portal-student-main-column">
            <section class="portal-state portal-student-status portal-tutor-group-status {{ $grupoActual ? '' : 'is-pending' }}" aria-label="Grupo de trabajo seleccionado">
                <i class="bi bi-collection" aria-hidden="true"></i>
                <div>
                    <span class="portal-kicker">{{ $grupoActual ? 'Grupo de trabajo' : 'Tu espacio tutorial' }}</span>
                    <strong>{{ $grupoActual ? $grupoActual->nombre : 'Selecciona un grupo para comenzar' }}</strong>
                    <p>{{ $grupoActual ? $grupoActual->carrera->nombre.' · '.$grupoActual->semestre->nombre.' · Grupo '.$grupoActual->grupoLetra->letra_key : ($grupos->isEmpty() ? 'Aún no tienes grupos asignados. Solicita a la coordinación que revise tu cuenta.' : 'Elige uno de tus grupos para consultar alumnos y registrar su seguimiento.') }}</p>
                    <div class="portal-tutor-statline" aria-label="Resumen tutorial">
                        <span><strong>{{ $grupos->count() }}</strong> {{ $grupos->count() === 1 ? 'grupo' : 'grupos' }}</span>
                        <span><strong>{{ $grupos->sum('alumnos_count') }}</strong> alumnos</span>
                        <a href="{{ url('/grupo-master/pendientes') }}"><strong>{{ $pendientesTutor }}</strong> expedientes pendientes</a>
                    </div>
                </div>
                @if($grupoActual)
                    <a class="portal-status-link" href="{{ url('/select-grupo/index') }}">Cambiar grupo <i class="bi bi-arrow-left-right" aria-hidden="true"></i></a>
                @elseif($grupos->isNotEmpty())
                    <a class="portal-primary" href="{{ url('/select-grupo/index') }}">Seleccionar grupo <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                @endif
            </section>
            <section class="portal-student-activities">
                <div class="portal-section-heading"><h2>¿Qué necesitas hacer?</h2><small>Accesos a tus actividades</small></div>
                <div class="portal-cards">
                    <x-ui.portal-card title="Mi grupo" description="Consulta a tus estudiantes y sus expedientes." :href="$grupoActual ? '/grupo-master/index' : '/select-grupo/index'" icon="people" />
                    <x-ui.portal-card title="Expedientes pendientes" description="Identifica quiénes aún no han enviado su expediente." href="/grupo-master/pendientes" icon="file-earmark-text" />
                    <x-ui.portal-card title="Asistencia" description="Registra asistencias y consulta las listas por fecha." :href="$grupoActual ? '/asistencia/index' : '/select-grupo/index'" icon="calendar-check" />
                    <x-ui.portal-card title="Diagnóstico" description="Registra las necesidades de atención de tus alumnos." :href="$grupoActual ? '/diagnostico/index' : '/select-grupo/index'" icon="clipboard-pulse" />
                    <x-ui.portal-card title="Programa tutorial" description="Consulta las actividades y objetivos del programa." :href="$grupoActual ? '/pat/index' : '/select-grupo/index'" icon="journal-bookmark" />
                    <x-ui.portal-card title="Semanas realizadas" description="Consulta y corrige los avances semanales." :href="$grupoActual ? '/semana-real/index' : '/select-grupo/index'" icon="calendar-week" />
                    <x-ui.portal-card title="Liberación" description="Consulta y registra la evaluación tutorial." :href="$grupoActual ? '/evaluacion/index' : '/select-grupo/index'" icon="patch-check" />
                    <x-ui.portal-card title="Contacto y canalización" description="Registra situaciones que requieren atención." :href="$grupoActual ? '/canalizacion/index' : '/select-grupo/index'" icon="chat-square-heart" />
                </div>
            </section>
            </div>
            <aside class="portal-student-sidebar">
            <section class="portal-panel portal-student-notices" aria-labelledby="recent-notices-title">
                <h2 id="recent-notices-title"><i class="bi bi-bell" aria-hidden="true"></i> Avisos recientes</h2>
                @forelse($avisosRecientes as $aviso)
                    <a class="portal-notice" href="{{ url('/notification/read/'.$aviso->id) }}"><span class="portal-notice-icon"><i class="bi bi-{{ $aviso->type === 'warning' ? 'exclamation-circle' : 'file-earmark-text' }}" aria-hidden="true"></i></span><div class="portal-notice-copy"><strong>{{ $aviso->title }}</strong><div class="portal-notice-message rich-text-output">{!! \App\Support\RichTextSanitizer::clean($aviso->message) !!}</div></div></a>
                @empty
                    <p class="portal-notice-empty">No tienes avisos recientes.</p>
                @endforelse
                <a class="portal-notices-all" href="{{ url('/notification/index') }}">Ver todos los avisos <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </section>
            <div class="portal-support portal-student-help">
                <section class="portal-panel portal-tutor-groups"><h2>Mis grupos</h2>@forelse($grupos as $grupo)<div class="portal-group"><strong>{{ $grupo->nombre ?: 'Grupo '.$grupo->id }}</strong><small>{{ $grupo->alumnos_count }} alumnos {{ $grupoActual?->id === $grupo->id ? '· Seleccionado' : '' }}</small>@if($grupoActual?->id === $grupo->id)<a href="{{ url('/grupo-master/index') }}">Abrir mi grupo →</a>@else<a href="{{ url('/site/assign-id-grupo/'.$grupo->id) }}">Seleccionar este grupo →</a>@endif</div>@empty<p>La coordinación puede ayudarte a revisar la asignación de grupos.</p>@endforelse</section>
                <section class="portal-panel"><span class="portal-kicker">Ayuda</span><h2>Manual de usuario</h2><p>Consulta las instrucciones para usar el sistema.</p><a class="portal-secondary" href="{{ url('/manual?perfil='.$perfilManual) }}">Consultar manual <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a></section>
            </div>
            </aside>
        </div>
    @else
    <div class="portal-content-grid"><section><div class="portal-section-heading"><h2>¿Qué necesitas hacer?</h2><small>Accesos a tus actividades</small></div><div class="portal-cards">
    @if($esPsicologia)
        <x-ui.portal-card title="Diseñar expediente" description="Organiza las preguntas, secciones y condiciones del formulario." href="/expediente-pregunta/index" icon="ui-checks" />
        @if(in_array('psicologo', $roles, true))<x-ui.portal-card title="Seguimiento de asistencia" description="Consulta grupos, listas y reportes de asistencia." href="/asistencia/index" icon="calendar-check" /><x-ui.portal-card title="Diagnóstico" description="Consulta y registra las necesidades de atención." href="/diagnostico/index" icon="clipboard-pulse" /><x-ui.portal-card title="Contacto y canalización" description="Consulta las situaciones registradas para acompañamiento." href="/canalizacion/index" icon="chat-square-heart" />@endif
    @endif
        <x-ui.portal-card title="Notificaciones" description="Lee los avisos y abre la actividad relacionada." href="/notification/index" icon="bell" />
    </div></section>
    <aside class="portal-support">
        <section class="portal-panel"><span class="portal-kicker">Ayuda</span><h2>Manual de usuario</h2><p>Consulta las instrucciones para usar el sistema.</p><a class="portal-secondary" href="{{ url('/manual?perfil='.$perfilManual) }}">Consultar manual <i class="bi bi-book" aria-hidden="true"></i></a></section>
        <section class="portal-panel"><h2>Contacto de tutoría</h2><p>Si necesitas apoyo académico o tienes dudas sobre tu expediente, consulta a tu tutor o a la coordinación.</p></section>
    </aside></div>
    @endif
    <footer class="portal-bottom"><span>Programa Institucional de Tutorías · ITSVA</span><span>Tu información merece un uso responsable.</span></footer>
</div>
@endsection
@push('styles') @include('partials.portal-styles') @endpush
@if($usaCarrusel)
    @push('styles')<link rel="stylesheet" href="{{ asset('css/student-carousel.css') }}?v={{ filemtime(public_path('css/student-carousel.css')) }}">@endpush
    @push('scripts')<script src="{{ asset('js/student-carousel.js') }}?v={{ filemtime(public_path('js/student-carousel.js')) }}"></script>@endpush
@endif
