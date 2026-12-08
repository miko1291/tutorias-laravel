<!DOCTYPE html>
<html lang="es" class="h-100">
<head>
    @include('partials.head')
</head>
@php
    $portalRoles = auth()->user()?->roles() ?? [];
    $portalStudent = in_array('alumno', $portalRoles, true);
    $portalTutor = in_array('tutor', $portalRoles, true);
    $portalProfileUrl = $portalStudent ? '/expediente/perfil' : ($portalTutor ? '/tutor/index' : null);
    $showPortalShell = auth()->check() && !auth()->user()->hasRole('admin') && ($portalStudent || $portalTutor);
    $portalIsHome = request()->is('/') || request()->is('site/index');
    $portalUnreadNotifications = $showPortalShell ? \App\Models\Notification::unreadCount(auth()->id()) : 0;
    $portalSelectedGroup = null;
    if ($portalTutor) {
        $portalTutorRecord = auth()->user()->tutor;
        $portalSelectedGroupId = (int) session('id_grupo');
        if ($portalTutorRecord && $portalSelectedGroupId > 0) {
            $portalSelectedGroup = \App\Models\GrupoMaster::whereKey($portalSelectedGroupId)
                ->where('id_tutor', $portalTutorRecord->id)
                ->first();
        }
    }
@endphp
<body class="d-flex flex-column h-100 pit-app-shell {{ $showPortalShell ? 'pit-home-shell' : '' }}" style="--tecm-blue:{{ $portalTheme['primary'] }};--tecm-blue-hover:{{ $portalTheme['hover'] }};--tecm-blue-soft:{{ $portalTheme['soft'] }};--tecm-blue-line:{{ $portalTheme['line'] }};--tecm-focus:{{ $portalTheme['focus'] }};--tecm-focus-ring:{{ $portalTheme['focusRing'] }};--pit-blue:{{ $portalTheme['primary'] }};--pit-blue-2:{{ $portalTheme['primary'] }};--portal-accent:{{ $portalTheme['primary'] }};--student-blue:{{ $portalTheme['primary'] }};--student-accent:{{ $portalTheme['primary'] }};--student-line:{{ $portalTheme['line'] }}">
@if($showPortalShell)
    <div class="pit-home-workspace">
        <header class="pit-home-topbar">
            <a class="pit-topbar-brand" href="{{ url('/') }}"><img src="{{ $portalBrandLogo }}" alt="Logo institucional"><span class="pit-brand-institution"><strong>ITSVA</strong><small>Instituto Tecnológico<br>Superior de Valladolid</small></span><span class="pit-brand-divider"></span><strong class="pit-brand-title">Control de Tutorías</strong></a>
            <nav aria-label="Navegación principal">
                <a class="pit-topbar-action {{ $portalIsHome ? 'is-current' : '' }}" href="{{ url('/') }}" @if($portalIsHome) aria-current="page" @endif><i class="bi bi-house-door" aria-hidden="true"></i><span>Inicio</span></a>
                @if($portalStudent)
                    <a class="pit-topbar-action {{ request()->is('expediente/ficha') ? 'is-current' : '' }}" href="{{ url('/expediente/ficha') }}"><i class="bi bi-folder2-open" aria-hidden="true"></i><span>Mi expediente</span></a>
                    <a class="pit-topbar-action {{ request()->is('expediente/liberacion*') ? 'is-current' : '' }}" href="{{ url('/expediente/liberacion') }}"><i class="bi bi-patch-check" aria-hidden="true"></i><span>Liberación</span></a>
                    <a class="pit-topbar-action {{ request()->is('expediente/index') ? 'is-current' : '' }}" href="{{ url('/expediente/index') }}"><i class="bi bi-pencil-square" aria-hidden="true"></i><span>Actualizar expediente</span></a>
                @elseif($portalTutor)
                    <a class="pit-topbar-action {{ request()->is('select-grupo/index') || request()->is('grupo-master/index') ? 'is-current' : '' }}" href="{{ url($portalSelectedGroup ? '/grupo-master/index' : '/select-grupo/index') }}"><i class="bi bi-people" aria-hidden="true"></i><span>{{ $portalSelectedGroup ? 'Mi grupo' : 'Seleccionar grupo' }}</span></a>
                    <a class="pit-topbar-action {{ request()->is('grupo-master/pendientes*') ? 'is-current' : '' }}" href="{{ url('/grupo-master/pendientes') }}"><i class="bi bi-folder2-open" aria-hidden="true"></i><span>Expedientes pendientes</span></a>
                    <a class="pit-topbar-action {{ request()->is('asistencia/*') ? 'is-current' : '' }}" href="{{ url($portalSelectedGroup ? '/asistencia/index' : '/select-grupo/index') }}"><i class="bi bi-calendar-check" aria-hidden="true"></i><span>Asistencia</span></a>
                    <div class="dropdown pit-topbar-section-dropdown">
                        <a class="pit-topbar-action dropdown-toggle {{ request()->is('diagnostico/*') || request()->is('pat/*') || request()->is('semana-real/*') || request()->is('evaluacion/*') || request()->is('canalizacion/*') ? 'is-current' : '' }}" href="{{ url($portalSelectedGroup ? '/diagnostico/index' : '/select-grupo/index') }}" id="tutorTrackingMenu" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i class="bi bi-clipboard-data" aria-hidden="true"></i><span>Seguimiento</span></a>
                        <div class="dropdown-menu" aria-labelledby="tutorTrackingMenu">
                            <a class="dropdown-item" href="{{ url($portalSelectedGroup ? '/diagnostico/index' : '/select-grupo/index') }}"><i class="bi bi-clipboard-data" aria-hidden="true"></i>Diagnóstico</a>
                            <a class="dropdown-item" href="{{ url($portalSelectedGroup ? '/pat/index' : '/select-grupo/index') }}"><i class="bi bi-journal-text" aria-hidden="true"></i>Programa tutorial</a>
                            <a class="dropdown-item" href="{{ url($portalSelectedGroup ? '/semana-real/index' : '/select-grupo/index') }}"><i class="bi bi-calendar-week" aria-hidden="true"></i>Semanas realizadas</a>
                            <a class="dropdown-item" href="{{ url($portalSelectedGroup ? '/evaluacion/index' : '/select-grupo/index') }}"><i class="bi bi-patch-check" aria-hidden="true"></i>Liberación</a>
                            <a class="dropdown-item" href="{{ url($portalSelectedGroup ? '/canalizacion/index' : '/select-grupo/index') }}"><i class="bi bi-chat-square-heart" aria-hidden="true"></i>Contacto y canalización</a>
                        </div>
                    </div>
                @else
                    <a class="pit-topbar-action" href="{{ url('/expediente-pregunta/index') }}"><i class="bi bi-ui-checks" aria-hidden="true"></i><span>Diseño de expediente</span></a>
                    <a class="pit-topbar-action" href="{{ url('/asistencia/index') }}"><i class="bi bi-calendar-check" aria-hidden="true"></i><span>Asistencia</span></a>
                @endif
                <a class="pit-topbar-action {{ request()->is('manual') ? 'is-current' : '' }}" href="{{ url('/manual') }}"><i class="bi bi-question-circle" aria-hidden="true"></i><span>Ayuda</span></a>
                <a class="pit-topbar-action pit-notification-action {{ request()->is('notification/*') ? 'is-current' : '' }} {{ $portalUnreadNotifications > 0 ? 'has-unread-notifications' : '' }}" href="{{ url('/notification/index') }}" title="Notificaciones" aria-label="{{ $portalUnreadNotifications > 0 ? 'Notificaciones, '.$portalUnreadNotifications.' avisos sin leer' : 'Notificaciones' }}"><i class="bi bi-bell" aria-hidden="true"></i>@if($portalUnreadNotifications > 0)<span class="pit-notification-dot" aria-hidden="true"></span>@endif</a>
                <div class="dropdown pit-profile-dropdown">
                    <button class="pit-profile-toggle" id="portalProfileMenu" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Abrir menú de perfil">
                        <i class="bi bi-person-circle" aria-hidden="true"></i><span class="pit-profile-name">{{ auth()->user()->username }}</span><i class="bi bi-chevron-down pit-profile-chevron" aria-hidden="true"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right pit-profile-menu" aria-labelledby="portalProfileMenu">
                        <div class="pit-profile-menu-heading"><strong>{{ auth()->user()->username }}</strong><small>{{ $portalStudent ? 'Alumno' : ($portalTutor ? 'Tutor' : 'Psicología') }}</small></div>
                        @if($portalProfileUrl)<a class="dropdown-item" href="{{ url($portalProfileUrl) }}"><i class="bi bi-person" aria-hidden="true"></i>Mi perfil</a>@endif
                        @if($portalStudent)<a class="dropdown-item" href="{{ route('account.password.edit') }}"><i class="bi bi-key" aria-hidden="true"></i>Cambiar contraseña</a>@endif
                        <div class="dropdown-divider"></div>
                        <form action="{{ route('logout') }}" method="post">@csrf<button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Cerrar sesión</button></form>
                    </div>
                </div>
            </nav>
        </header>
@else
    <header class="sticky-top">
        @include('partials.navbar', ['ingresarUrl' => url('/site/login'), 'expedienteUrl' => '/expediente/ficha'])
    </header>
@endif

<main id="main-content" role="main" class="flex-shrink-0 pit-main">
    <div class="container pit-content">
        @hasSection('breadcrumbs')
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ url('/') }}">Inicio</a></li>
                    @yield('breadcrumbs')
                </ol>
            </nav>
        @endif
        @include('partials.flash')
        @yield('content')
    </div>
</main>

@if($showPortalShell)</div>@endif

@include('partials.scripts')
@stack('scripts')
</body>
</html>

