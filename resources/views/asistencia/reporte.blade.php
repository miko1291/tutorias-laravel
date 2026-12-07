@extends('layouts.app')
@section('title', 'Reporte de asistencia')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('asistencia.index', ['id_grupo' => $grupo->id]) }}">Asistencia</a></li>
    <li class="breadcrumb-item active" aria-current="page">Reporte</li>
@endsection
@section('content')
<div class="ui-resource-page attendance-report">
    <style>
        .attendance-report .report-actions{display:flex;gap:10px;flex-wrap:wrap}
        .attendance-report .report-filter{display:grid;grid-template-columns:minmax(260px,1fr) auto;gap:16px;align-items:end}
        .attendance-report .report-filter .form-group{margin:0}
        .attendance-report .report-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-bottom:22px}
        .attendance-report .report-stat{padding:20px 22px;background:#fff;border:1px solid #dfe7ef;border-radius:14px;box-shadow:0 3px 12px #20344a06}
        .attendance-report .report-stat__label{display:block;color:#718397;font-size:.82rem;margin-bottom:8px}
        .attendance-report .report-stat__value{display:block;color:#0b355b;font-size:1.8rem;font-weight:800;line-height:1.1}
        .attendance-report .report-stat__hint{display:block;color:#718397;font-size:.78rem;margin-top:7px}
        .attendance-report .report-panels{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(260px,.8fr);gap:18px;margin-bottom:22px}
        .attendance-report .report-panel{background:#fff;border:1px solid #dfe7ef;border-radius:14px;box-shadow:0 3px 12px #20344a06;overflow:hidden}
        .attendance-report .report-panel__heading{padding:19px 22px;border-bottom:1px solid #e8edf3}
        .attendance-report .report-panel__heading h2{margin:0;color:#0b355b;font-size:1.08rem;font-weight:750}
        .attendance-report .report-panel__heading p{margin:6px 0 0;color:#718397;font-size:.84rem}
        .attendance-report .daily-chart{padding:18px 22px 20px}
        .attendance-report .daily-chart__legend{display:flex;gap:18px;align-items:center;color:#60758b;font-size:.8rem;margin-bottom:18px}
        .attendance-report .daily-chart__legend span{display:inline-flex;align-items:center;gap:7px}
        .attendance-report .legend-dot{width:10px;height:10px;border-radius:50%;display:inline-block}
        .attendance-report .legend-dot--present{background:#23945f}.attendance-report .legend-dot--absent{background:#e49a49}
        .attendance-report .daily-chart__row{display:grid;grid-template-columns:92px minmax(80px,1fr) 70px;gap:12px;align-items:center;margin:13px 0}
        .attendance-report .daily-chart__date{color:#526b83;font-size:.8rem;white-space:nowrap}
        .attendance-report .daily-chart__track{height:18px;background:#eef3f8;border-radius:999px;overflow:hidden}
        .attendance-report .daily-chart__bar{height:100%;display:flex;overflow:hidden;border-radius:999px}
        .attendance-report .daily-chart__present{height:100%;background:#23945f}.attendance-report .daily-chart__absent{height:100%;background:#e49a49}
        .attendance-report .daily-chart__total{text-align:right;color:#50677f;font-size:.78rem;font-weight:700;white-space:nowrap}
        .attendance-report .distribution{min-height:240px;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:22px}
        .attendance-report .distribution__ring{width:148px;height:148px;border-radius:50%;display:grid;place-items:center;position:relative}
        .attendance-report .distribution__ring:before{content:"";position:absolute;inset:14px;background:#fff;border-radius:50%}
        .attendance-report .distribution__center{position:relative;text-align:center;color:#0b355b;font-size:1.65rem;font-weight:800}
        .attendance-report .distribution__center small{display:block;color:#718397;font-size:.72rem;font-weight:600}
        .attendance-report .distribution__legend{width:100%;display:grid;gap:10px;margin-top:20px}
        .attendance-report .distribution__legend div{display:flex;justify-content:space-between;gap:10px;color:#526b83;font-size:.84rem}
        .attendance-report .report-empty{padding:34px 22px;text-align:center;color:#718397}
        .attendance-report .report-note{padding:13px 16px;margin:0 0 18px;border:1px solid #d8e5f1;border-radius:10px;background:#f3f8fd;color:#526b83;font-size:.85rem}
        @media(max-width:900px){.attendance-report .report-summary{grid-template-columns:repeat(2,minmax(0,1fr))}.attendance-report .report-panels{grid-template-columns:1fr}}
        @media(max-width:600px){.attendance-report .report-filter{grid-template-columns:1fr}.attendance-report .report-filter .ui-form-actions{display:flex}.attendance-report .report-filter .ui-form-actions .btn{flex:1}.attendance-report .report-summary{gap:10px}.attendance-report .report-stat{padding:16px}.attendance-report .report-stat__value{font-size:1.45rem}.attendance-report .daily-chart{padding:15px}.attendance-report .daily-chart__row{grid-template-columns:76px minmax(55px,1fr) 55px;gap:8px}.attendance-report .daily-chart__date,.attendance-report .daily-chart__total{font-size:.72rem}}
    </style>

    <x-ui.page-header eyebrow="Seguimiento tutorial" title="Reporte de asistencia" :description="$grupo->nombre.' · '.($grupo->periodo?->nombre ?? 'Sin periodo escolar asignado')">
        <div class="report-actions">
            <a class="btn btn-outline-primary" href="{{ route('asistencia.index', ['id_grupo' => $grupo->id]) }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Volver a asistencia</a>
            <a class="btn btn-primary" href="{{ route('asistencia.exportar', $grupo->id) }}"><i class="fas fa-download" aria-hidden="true"></i> Exportar CSV</a>
        </div>
    </x-ui.page-header>

    <form class="card ui-form-card mb-4" method="GET" action="{{ route('asistencia.reporte') }}">
        <div class="card-body report-filter">
            <div class="form-group">
                <label for="id_grupo">Grupo del reporte</label>
                <select class="form-control" id="id_grupo" name="id_grupo">
                    @foreach ($grupos as $item)<option value="{{ $item->id }}" @selected($item->id === $grupo->id)>{{ $item->nombre }}{{ $item->periodo ? ' · '.$item->periodo->nombre : '' }}</option>@endforeach
                </select>
            </div>
            <div class="ui-form-actions"><button class="btn btn-primary" type="submit"><i class="fas fa-sync-alt" aria-hidden="true"></i> Actualizar reporte</button></div>
        </div>
    </form>

    @if ($fechaInicio && $fechaFin)
        <p class="report-note"><i class="far fa-calendar-alt" aria-hidden="true"></i> Periodo del curso: <strong>{{ $fechaInicio->format('d/m/Y') }} – {{ $fechaFin->format('d/m/Y') }}</strong>. Solo se muestran pases de lista registrados en estas fechas.</p>
    @else
        <p class="report-note"><i class="fas fa-info-circle" aria-hidden="true"></i> Este grupo no tiene fechas de periodo configuradas; se muestran todos los pases de lista registrados.</p>
    @endif

    <section class="report-summary" aria-label="Resumen del periodo">
        <article class="report-stat"><span class="report-stat__label">Días con pase de lista</span><strong class="report-stat__value">{{ $registros->count() }}</strong><span class="report-stat__hint">Durante el periodo escolar</span></article>
        <article class="report-stat"><span class="report-stat__label">Asistencias registradas</span><strong class="report-stat__value">{{ $totalAsistencias }}</strong><span class="report-stat__hint">Marcas de presente</span></article>
        <article class="report-stat"><span class="report-stat__label">Faltas registradas</span><strong class="report-stat__value">{{ $totalFaltas }}</strong><span class="report-stat__hint">Marcas de ausente</span></article>
        <article class="report-stat"><span class="report-stat__label">Asistencia general</span><strong class="report-stat__value">{{ $porcentajeAsistencia }}%</strong><span class="report-stat__hint">De {{ $totalRegistros }} registros</span></article>
    </section>

    <section class="report-panels" aria-label="Gráficas de asistencia">
        <article class="report-panel">
            <header class="report-panel__heading"><h2>Asistencias por día</h2><p>Comparativo de presentes y faltas en cada pase de lista.</p></header>
            @if ($registros->isNotEmpty())
                <div class="daily-chart">
                    <div class="daily-chart__legend"><span><i class="legend-dot legend-dot--present"></i> Asistencias</span><span><i class="legend-dot legend-dot--absent"></i> Faltas</span></div>
                    @foreach ($registros as $registro)
                        @php($totalDia = (int) $registro->total_asistencias + (int) $registro->total_faltas)
                        @php($porcentajePresentesDia = $totalDia > 0 ? ((int) $registro->total_asistencias / $totalDia) * 100 : 0)
                        @php($anchoDia = $alumnosEnGrupo > 0 ? min(100, ($totalDia / $alumnosEnGrupo) * 100) : ($totalDia > 0 ? 100 : 0))
                        <div class="daily-chart__row" aria-label="{{ $registro->fecha->format('d/m/Y') }}: {{ $registro->total_asistencias }} asistencias y {{ $registro->total_faltas }} faltas">
                            <span class="daily-chart__date">{{ $registro->fecha->format('d/m/Y') }}</span>
                            <span class="daily-chart__track" aria-hidden="true"><span class="daily-chart__bar" style="width: {{ $anchoDia }}%"><span class="daily-chart__present" style="width: {{ $porcentajePresentesDia }}%"></span><span class="daily-chart__absent" style="width: {{ 100 - $porcentajePresentesDia }}%"></span></span></span>
                            <span class="daily-chart__total">{{ $totalDia }} alumnos</span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="report-empty">Aún no hay pases de lista registrados para este periodo.</div>
            @endif
        </article>
        <article class="report-panel">
            <header class="report-panel__heading"><h2>Distribución general</h2><p>Proporción de asistencias y faltas capturadas.</p></header>
            <div class="distribution">
                <div class="distribution__ring" role="img" aria-label="{{ $porcentajeAsistencia }} por ciento de asistencias" style="background: {{ $totalRegistros > 0 ? 'conic-gradient(#23945f 0 '.$porcentajeAsistencia.'%, #e49a49 '.$porcentajeAsistencia.'% 100%)' : '#e8eef5' }}">
                    <div class="distribution__center">{{ $porcentajeAsistencia }}%<small>asistencia</small></div>
                </div>
                <div class="distribution__legend"><div><span><i class="legend-dot legend-dot--present"></i> Asistencias</span><strong>{{ $totalAsistencias }}</strong></div><div><span><i class="legend-dot legend-dot--absent"></i> Faltas</span><strong>{{ $totalFaltas }}</strong></div></div>
            </div>
        </article>
    </section>

    <x-ui.list-panel title="Detalle por día">
        <table class="table ui-table">
            <thead><tr><th scope="col">Fecha</th><th scope="col">Asistencias</th><th scope="col">Faltas</th><th scope="col">Alumnos registrados</th><th scope="col">Asistencia del día</th></tr></thead>
            <tbody>
                @forelse ($registros as $registro)
                    @php($totalDia = (int) $registro->total_asistencias + (int) $registro->total_faltas)
                    @php($porcentajeDia = $totalDia > 0 ? (int) round(((int) $registro->total_asistencias / $totalDia) * 100) : 0)
                    <tr><td><strong>{{ $registro->fecha->format('d/m/Y') }}</strong></td><td>{{ $registro->total_asistencias }}</td><td>{{ $registro->total_faltas }}</td><td>{{ $totalDia }}{{ $alumnosEnGrupo ? ' de '.$alumnosEnGrupo : '' }}</td><td><strong>{{ $porcentajeDia }}%</strong></td></tr>
                @empty
                    <tr><td colspan="5" class="ui-empty-state"><strong>Sin datos para mostrar.</strong>Registra una asistencia para ver el reporte del curso.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.list-panel>
</div>
@endsection
