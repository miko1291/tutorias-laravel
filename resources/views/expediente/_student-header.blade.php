@php
    $studentTabs = [
        'perfil' => ['Mi perfil', '/expediente/perfil', 'bi-person'],
        'ficha' => ['Mi expediente', '/expediente/ficha', 'bi-folder2-open'],
        'liberacion' => ['Liberación', '/expediente/liberacion', 'bi-patch-check'],
        'formulario' => ['Actualizar expediente', '/expediente/index', 'bi-pencil-square'],
    ];
@endphp
<header class="student-page-heading no-print">
    <div class="student-heading-main">
        <span class="student-heading-icon"><i class="bi bi-{{ $pageIcon ?? 'person' }}" aria-hidden="true"></i></span>
        <div><span class="student-eyebrow">Mi información tutorial</span><h1>{{ $pageTitle }}</h1><p>{{ $pageDescription }}</p></div>
    </div>
    @if(!empty($showHelp))
        <a class="student-heading-help" href="{{ url('/manual?perfil=alumno#actualizar') }}"><i class="bi bi-info-circle" aria-hidden="true"></i><span><strong>¿Cómo consultar mi expediente?</strong><small>Revisa la guía y conoce cómo actualizar tus datos.</small></span><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
    @endif
</header>
<nav class="student-page-tabs no-print" aria-label="Mi espacio de estudiante">
    @foreach ($studentTabs as $key => [$label, $path, $icon])
        <a href="{{ url($path) }}" class="student-page-tab {{ $activePage === $key ? 'is-current' : '' }}" @if ($activePage === $key) aria-current="page" @endif>
            <i class="bi {{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span>
        </a>
    @endforeach
</nav>
