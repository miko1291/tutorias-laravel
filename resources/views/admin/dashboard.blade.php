@extends('layouts.app')
@section('title', 'Dashboard y reportes')
@section('breadcrumbs')<li class="breadcrumb-item active" aria-current="page">Dashboard y reportes</li>@endsection
@section('content')
<div class="portal-page admin-dashboard">
    <header class="portal-hero">
        <div class="portal-hero-heading">
            <span class="portal-hero-icon"><i class="bi bi-speedometer2" aria-hidden="true"></i></span>
            <div>
                <span class="portal-kicker">Administración · Programa de Tutorías</span>
                <h1>Dashboard y reportes</h1>
                <p>Un vistazo al avance de expedientes, asistencia y desempeño de los grupos.</p>
            </div>
        </div>
        <div class="admin-dashboard-period">
            <span><i class="bi bi-calendar3" aria-hidden="true"></i> Periodo de referencia</span>
            <strong>{{ $periodoDashboard?->nombre ?? 'Todos los periodos' }}</strong>
            @if($periodoDashboard?->ciclo)<small>{{ $periodoDashboard->ciclo->nombre }}</small>@endif
        </div>
    </header>

    <form class="admin-dashboard-filters" method="GET" action="{{ route('admin.dashboard') }}">
        <label for="dashboard-period">Consultar periodo escolar</label>
        <select id="dashboard-period" name="periodo" class="form-control">
            @foreach($periodosDashboard as $periodItem)
                <option value="{{ $periodItem->id }}" @selected((string) $selectedPeriodId === (string) $periodItem->id)>{{ $periodItem->nombre }}{{ $periodItem->ciclo ? ' · '.$periodItem->ciclo->nombre : '' }}</option>
            @endforeach
        </select>
        <button class="portal-primary" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Aplicar</button>
        <a class="portal-secondary admin-dashboard-export" href="{{ route('admin.dashboard.pdf', request()->query()) }}"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Exportar reporte PDF</a>
    </form>

    <section class="admin-dashboard-kpis" aria-label="Indicadores del periodo">
        <article class="admin-dashboard-kpi">
            <span class="admin-dashboard-kpi-icon"><i class="bi bi-file-earmark-check" aria-hidden="true"></i></span>
            <div><span>Expedientes enviados</span><strong>{{ $expedientePercent }}%</strong><small>{{ $submittedExpedientes }} de {{ $studentTotal }} alumnos</small></div>
            <div class="admin-dashboard-progress" role="progressbar" aria-label="Expedientes enviados" aria-valuenow="{{ $expedientePercent }}" aria-valuemin="0" aria-valuemax="100"><span style="width: {{ $expedientePercent }}%"></span></div>
        </article>
        <article class="admin-dashboard-kpi">
            <span class="admin-dashboard-kpi-icon"><i class="bi bi-calendar-check" aria-hidden="true"></i></span>
            <div><span>Asistencia registrada</span><strong>{{ $attendancePercent }}%</strong><small>{{ number_format((int) $attendanceTotals->presentes) }} presentes · {{ number_format((int) $attendanceTotals->faltas) }} faltas</small></div>
            <div class="admin-dashboard-progress is-green" role="progressbar" aria-label="Porcentaje de asistencia" aria-valuenow="{{ $attendancePercent }}" aria-valuemin="0" aria-valuemax="100"><span style="width: {{ $attendancePercent }}%"></span></div>
        </article>
        <article class="admin-dashboard-kpi">
            <span class="admin-dashboard-kpi-icon"><i class="bi bi-people" aria-hidden="true"></i></span>
            <div><span>Alumnos en los grupos</span><strong>{{ number_format($studentTotal) }}</strong><small>{{ $dashboardGroups->count() }} grupos en seguimiento</small></div>
            <a class="admin-dashboard-kpi-link" href="{{ url('/admin/groups') }}" aria-label="Consultar grupos"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
        </article>
        <article class="admin-dashboard-kpi">
            <span class="admin-dashboard-kpi-icon"><i class="bi bi-clipboard-data" aria-hidden="true"></i></span>
            <div><span>Casos de alto riesgo</span><strong>{{ number_format($performanceTotals['riesgo']) }}</strong><small>{{ $performanceTotal ? number_format($performanceTotals['riesgo'] * 100 / $performanceTotal, 1) : 0 }}% de las clasificaciones</small></div>
            <a class="admin-dashboard-kpi-link" href="{{ url('/admin/performance') }}" aria-label="Consultar desempeño"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
        </article>
    </section>

    <section class="admin-dashboard-charts" aria-label="Gráficas del periodo">
        <article class="admin-dashboard-panel">
            <div class="admin-dashboard-panel-heading"><div><span class="portal-kicker">Asistencia</span><h2>Actividad por pase de lista</h2></div><span class="admin-dashboard-note">{{ $attendanceTotals->registros }} registros</span></div>
            @if($attendanceByDay->isNotEmpty())
                <div class="admin-dashboard-daily-chart" role="img" aria-label="Asistencias y faltas por fecha">
                    <div class="admin-dashboard-legend"><span><i class="is-present"></i> Presentes</span><span><i class="is-absent"></i> Faltas</span></div>
                    @foreach($attendanceByDay as $day)
                        @php($totalDay = (int) $day->presentes + (int) $day->faltas)
                        @php($presentWidth = $totalDay ? round($day->presentes * 100 / $totalDay, 1) : 0)
                        <div class="admin-dashboard-day-row" title="{{ \Carbon\Carbon::parse($day->fecha)->format('d/m/Y') }}: {{ $day->presentes }} presentes, {{ $day->faltas }} faltas">
                            <time datetime="{{ $day->fecha }}">{{ \Carbon\Carbon::parse($day->fecha)->format('d/m') }}</time>
                            <div class="admin-dashboard-day-track"><div class="admin-dashboard-day-total" style="width: {{ max(3, round($totalDay * 100 / $maxDailyMarks, 1)) }}%"><span class="is-present" style="width: {{ $presentWidth }}%"></span><span class="is-absent" style="width: {{ 100 - $presentWidth }}%"></span></div></div>
                            <strong>{{ $totalDay }}</strong>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="admin-dashboard-empty"><i class="bi bi-calendar2-x" aria-hidden="true"></i><strong>Aún no hay pases de lista</strong><span>Cuando se registre asistencia en este periodo, verás aquí la tendencia por fecha.</span></div>
            @endif
        </article>

        <article class="admin-dashboard-panel admin-dashboard-performance">
            <div class="admin-dashboard-panel-heading"><div><span class="portal-kicker">Desempeño</span><h2>Distribución registrada</h2></div><a href="{{ url('/admin/performance') }}">Ver detalle <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
            @if($performanceTotal)
                <p class="admin-dashboard-performance-total">{{ number_format($performanceTotal) }} clasificaciones registradas en las evaluaciones de desempeño.</p>
                <div class="admin-dashboard-stacked" role="img" aria-label="{{ $performanceTotals['excelente'] }} excelente, {{ $performanceTotals['bueno'] }} bueno y {{ $performanceTotals['riesgo'] }} en alto riesgo">
                    @foreach([['excelente', 'Excelente', 'is-excellent'], ['bueno', 'Bueno', 'is-good'], ['riesgo', 'Alto riesgo', 'is-risk']] as [$key, $label, $class])
                        <span class="{{ $class }}" style="width: {{ round($performanceTotals[$key] * 100 / $performanceTotal, 1) }}%"></span>
                    @endforeach
                </div>
                <div class="admin-dashboard-performance-legend">
                    @foreach([['excelente', 'Excelente', 'is-excellent'], ['bueno', 'Bueno', 'is-good'], ['riesgo', 'Alto riesgo', 'is-risk']] as [$key, $label, $class])
                        <div><span><i class="{{ $class }}"></i>{{ $label }}</span><strong>{{ number_format($performanceTotals[$key]) }}</strong><small>{{ round($performanceTotals[$key] * 100 / $performanceTotal) }}%</small></div>
                    @endforeach
                </div>
            @else
                <div class="admin-dashboard-empty"><i class="bi bi-graph-up" aria-hidden="true"></i><strong>Sin datos de desempeño</strong><span>Los registros capturados para los grupos aparecerán en este resumen.</span></div>
            @endif
        </article>
    </section>

    <section class="admin-dashboard-expedientes admin-dashboard-panel">
        <div class="admin-dashboard-panel-heading"><div><span class="portal-kicker">Expedientes</span><h2>Avance de entrega</h2></div><a href="{{ url('/grupo-master/pendientes') }}">Ver pendientes <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
        <div class="admin-dashboard-expediente-content">
            <div class="admin-dashboard-donut" style="--dashboard-value: {{ $expedientePercent }}%" role="img" aria-label="{{ $expedientePercent }} por ciento de expedientes enviados"><div><strong>{{ $expedientePercent }}%</strong><span>enviados</span></div></div>
            <div class="admin-dashboard-expediente-stats"><div><i class="is-submitted"></i><span>Enviados o aprobados</span><strong>{{ number_format($submittedExpedientes) }}</strong></div><div><i class="is-pending"></i><span>Pendientes o en borrador</span><strong>{{ number_format(max(0, $studentTotal - $submittedExpedientes)) }}</strong></div><p>El avance considera la última versión registrada por cada alumno del periodo seleccionado.</p><form method="POST" action="{{ route('admin.dashboard.notify-pending') }}">@csrf<input type="hidden" name="periodo" value="{{ $selectedPeriodId }}"><button type="submit" class="admin-dashboard-notify-button" @disabled($pendingNotificationCount === 0) title="{{ $pendingNotificationCount ? 'Enviar aviso a los alumnos con expediente pendiente' : 'No hay alumnos pendientes con cuenta en este periodo' }}"><i class="bi bi-bell" aria-hidden="true"></i> Notificar pendientes <span>{{ $pendingNotificationCount }}</span></button></form></div>
        </div>
    </section>

    <section class="admin-dashboard-panel admin-dashboard-groups">
        <div class="admin-dashboard-panel-heading"><div><span class="portal-kicker">Seguimiento por grupo</span><h2>Avance del periodo</h2></div><a href="{{ url('/admin/groups') }}">Administrar grupos <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
        @if($groupSummary->isNotEmpty())
            <div class="admin-dashboard-table-wrap">
                <table class="admin-dashboard-table">
                    <thead><tr><th scope="col">Grupo</th><th scope="col">Tutor</th><th scope="col">Alumnos</th><th scope="col">Expedientes enviados</th><th scope="col">Desempeño registrado</th></tr></thead>
                    <tbody>
                        @foreach($groupSummary as $row)
                            <tr>
                                <td><strong>{{ $row['group']->nombre }}</strong><small>{{ $row['group']->periodo?->nombre ?? $periodoDashboard?->nombre }}</small></td>
                                <td>{{ $row['group']->tutor?->nombre }} {{ $row['group']->tutor?->apellido }}</td>
                                <td>{{ $row['students'] }}</td>
                                <td><div class="admin-dashboard-table-progress"><span>{{ $row['submitted'] }}/{{ $row['students'] }}</span><div class="admin-dashboard-progress"><span style="width: {{ $row['submitted_percent'] }}%"></span></div><strong>{{ $row['submitted_percent'] }}%</strong></div></td>
                                <td><span class="admin-dashboard-score is-excellent">{{ $row['excellent'] }} excelente</span><span class="admin-dashboard-score is-good">{{ $row['good'] }} bueno</span><span class="admin-dashboard-score is-risk">{{ $row['risk'] }} riesgo</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="admin-dashboard-empty"><i class="bi bi-people" aria-hidden="true"></i><strong>No hay grupos para mostrar</strong><span>Asigna grupos a un periodo escolar para comenzar el seguimiento.</span><a href="{{ url('/admin/groups') }}">Revisar grupos</a></div>
        @endif
    </section>

    <section class="admin-dashboard-shortcuts">
        <div class="admin-dashboard-panel-heading"><div><span class="portal-kicker">Accesos directos</span><h2>Administración del programa</h2></div></div>
        <div class="portal-cards">
            <x-ui.portal-card title="Usuarios y roles" description="Cuentas, permisos y estado de acceso." href="/admin/users" icon="person-gear" />
            <x-ui.portal-card title="Alumnos" description="Consulta y organiza la información de los estudiantes." href="/alumno/index" icon="mortarboard" />
            <x-ui.portal-card title="Tutores" description="Relaciona a cada tutor con su cuenta." href="/admin/tutors" icon="person-workspace" />
            <x-ui.portal-card title="Grupos" description="Organiza grupos, tutores y estudiantes." href="/admin/groups" icon="collection" />
            <x-ui.portal-card title="Expedientes pendientes" description="Consulta quiénes aún no han enviado su información." href="/grupo-master/pendientes" icon="file-earmark-text" />
            <x-ui.portal-card title="Programa tutorial" description="Organiza el PAT, las semanas y los desempeños." href="/admin/pat" icon="journal-bookmark" />
        </div>
    </section>
</div>
@endsection
@push('styles')
@include('partials.portal-styles')
<style>
.admin-dashboard{max-width:1500px}.admin-dashboard .portal-hero{grid-template-columns:minmax(0,1fr) minmax(220px,300px);border-top:0;box-shadow:0 5px 20px #153b600b}.admin-dashboard .portal-hero-heading{display:flex;align-items:center;gap:20px}.admin-dashboard .portal-hero-icon{display:grid;place-items:center;flex:0 0 64px;width:64px;height:64px;border-radius:16px;background:var(--tecm-blue-soft);color:var(--tecm-blue);font-size:27px}.admin-dashboard .portal-hero h1{margin-bottom:6px}.admin-dashboard .portal-hero p{margin:0}.admin-dashboard-period{display:grid;gap:5px;padding:15px 17px;border:1px solid var(--tecm-blue-line);border-radius:11px;background:var(--tecm-blue-soft);color:var(--portal-ink)}.admin-dashboard-period span{font-size:11px;color:var(--portal-muted);text-transform:uppercase;font-weight:750;letter-spacing:.08em}.admin-dashboard-period span i{color:var(--tecm-blue);margin-right:5px}.admin-dashboard-period strong{font-size:14px}.admin-dashboard-period small{color:var(--portal-muted)}.admin-dashboard-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:18px}.admin-dashboard-kpi,.admin-dashboard-panel{background:#fff;border:1px solid var(--portal-line);border-radius:13px;box-shadow:0 4px 16px #16395c0a}.admin-dashboard-kpi{position:relative;display:grid;grid-template-columns:42px minmax(0,1fr);align-items:start;gap:12px;padding:19px}.admin-dashboard-kpi-icon{display:grid;place-items:center;width:42px;height:42px;border-radius:11px;background:var(--tecm-blue-soft);color:var(--tecm-blue);font-size:19px}.admin-dashboard-kpi>div:nth-child(2)>span,.admin-dashboard-kpi small{display:block;color:var(--portal-muted);font-size:12px}.admin-dashboard-kpi strong{display:block;color:var(--portal-ink);font-size:27px;line-height:1.25;margin:3px 0}.admin-dashboard-kpi small{font-size:11px}.admin-dashboard-progress{height:7px;background:#e8eef4;border-radius:99px;overflow:hidden}.admin-dashboard-kpi .admin-dashboard-progress{grid-column:1/-1}.admin-dashboard-progress>span{display:block;height:100%;border-radius:inherit;background:var(--tecm-blue)}.admin-dashboard-progress.is-green>span{background:#2e9c69}.admin-dashboard-kpi-link{position:absolute;right:16px;top:15px;color:#8296a9}.admin-dashboard-charts{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(300px,.8fr);gap:16px;margin-bottom:16px}.admin-dashboard-panel{padding:22px;margin-bottom:16px}.admin-dashboard-panel-heading{display:flex;justify-content:space-between;align-items:center;gap:15px;margin-bottom:16px}.admin-dashboard-panel-heading .portal-kicker{margin:0 0 3px;font-size:10px}.admin-dashboard-panel-heading h2{margin:0;color:var(--portal-ink);font-size:18px;font-weight:750}.admin-dashboard-panel-heading>a{font-size:12px;font-weight:650;color:var(--tecm-blue);white-space:nowrap}.admin-dashboard-note{padding:6px 9px;border-radius:7px;background:#f1f5f8;color:var(--portal-muted);font-size:11px}.admin-dashboard-legend{display:flex;gap:17px;margin-bottom:13px;color:var(--portal-muted);font-size:11px}.admin-dashboard-legend span,.admin-dashboard-performance-legend span{display:inline-flex;align-items:center;gap:7px}.admin-dashboard-legend i,.admin-dashboard-performance-legend i{width:9px;height:9px;display:inline-block;border-radius:50%;background:#2e9c69}.admin-dashboard-legend i.is-absent{background:#e7a347}.admin-dashboard-day-row{display:grid;grid-template-columns:42px minmax(0,1fr) 32px;gap:10px;align-items:center;margin:10px 0}.admin-dashboard-day-row time{color:var(--portal-muted);font-size:11px}.admin-dashboard-day-row>strong{color:var(--portal-ink);font-size:11px;text-align:right}.admin-dashboard-day-track{height:12px;border-radius:99px;background:#eef2f6;overflow:hidden}.admin-dashboard-day-total{height:100%;display:flex;border-radius:inherit;overflow:hidden}.admin-dashboard-day-total .is-present{height:100%;background:#2e9c69}.admin-dashboard-day-total .is-absent{height:100%;background:#e7a347}.admin-dashboard-performance-total{font-size:12px;color:var(--portal-muted);margin:5px 0 18px}.admin-dashboard-stacked{height:15px;display:flex;overflow:hidden;border-radius:99px;background:#eef2f6}.admin-dashboard-stacked .is-excellent{background:#2e9c69}.admin-dashboard-stacked .is-good{background:#e7b34f}.admin-dashboard-stacked .is-risk{background:#cf6a6a}.admin-dashboard-performance-legend{display:grid;gap:12px;margin-top:20px}.admin-dashboard-performance-legend>div{display:grid;grid-template-columns:minmax(0,1fr) 44px 40px;align-items:center;gap:8px;font-size:12px}.admin-dashboard-performance-legend>div>strong{text-align:right;color:var(--portal-ink)}.admin-dashboard-performance-legend small{text-align:right;color:var(--portal-muted)}.admin-dashboard-performance-legend i.is-excellent{background:#2e9c69}.admin-dashboard-performance-legend i.is-good{background:#e7b34f}.admin-dashboard-performance-legend i.is-risk{background:#cf6a6a}.admin-dashboard-empty{min-height:175px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:7px;text-align:center;color:var(--portal-muted);font-size:12px}.admin-dashboard-empty>i{font-size:23px;color:var(--tecm-blue)}.admin-dashboard-empty strong{color:var(--portal-ink);font-size:14px}.admin-dashboard-empty a{color:var(--tecm-blue);font-weight:650}.admin-dashboard-groups{padding:0;overflow:hidden}.admin-dashboard-groups>.admin-dashboard-panel-heading{padding:21px 22px 0}.admin-dashboard-table-wrap{overflow-x:auto}.admin-dashboard-table{width:100%;border-collapse:collapse;font-size:12px}.admin-dashboard-table th{padding:11px 16px;background:#f5f8fb;color:var(--portal-muted);font-size:10px;letter-spacing:.06em;text-align:left;text-transform:uppercase;white-space:nowrap}.admin-dashboard-table td{padding:13px 16px;border-top:1px solid #e9eff4;color:var(--portal-ink);vertical-align:middle}.admin-dashboard-table td:first-child strong,.admin-dashboard-table td:first-child small{display:block}.admin-dashboard-table td:first-child small{margin-top:3px;color:var(--portal-muted);font-size:10px}.admin-dashboard-table-progress{display:grid;grid-template-columns:48px minmax(70px,120px) 35px;gap:8px;align-items:center}.admin-dashboard-table-progress>span,.admin-dashboard-table-progress>strong{font-size:11px}.admin-dashboard-table-progress>strong{text-align:right}.admin-dashboard-table-progress .admin-dashboard-progress{height:6px}.admin-dashboard-score{display:inline-flex;margin:2px 4px 2px 0;padding:4px 7px;border-radius:99px;font-size:10px;white-space:nowrap}.admin-dashboard-score.is-excellent{background:#e8f5ee;color:#26764f}.admin-dashboard-score.is-good{background:#fff4dd;color:#8a641c}.admin-dashboard-score.is-risk{background:#fae9e9;color:#a14747}.admin-dashboard-shortcuts{margin-top:24px}.admin-dashboard-shortcuts .admin-dashboard-panel-heading{margin-bottom:12px}
.admin-dashboard-notify-button{display:inline-flex;align-items:center;gap:7px;min-height:35px;margin-top:10px;padding:7px 11px;border:1px solid var(--tecm-blue-line);border-radius:8px;background:var(--tecm-blue-soft);color:var(--tecm-blue);font-size:11px;font-weight:700;white-space:nowrap}.admin-dashboard-notify-button:hover:not(:disabled){background:var(--tecm-blue);color:#fff}.admin-dashboard-notify-button:disabled{cursor:not-allowed;opacity:.55}.admin-dashboard-notify-button span{display:grid;place-items:center;min-width:20px;height:20px;padding:0 5px;border-radius:999px;background:#fff;color:var(--tecm-blue);font-size:10px}
.admin-dashboard-filters{display:grid;grid-template-columns:minmax(180px,1fr) minmax(250px,2fr) auto auto;align-items:center;gap:12px;padding:14px 17px;margin:-7px 0 18px;background:#fff;border:1px solid var(--portal-line);border-radius:12px}.admin-dashboard-filters label{margin:0;color:var(--portal-muted);font-size:12px;font-weight:700}.admin-dashboard-filters .form-control{height:42px;border-color:var(--portal-line);color:var(--portal-ink)}.admin-dashboard-filters .portal-primary,.admin-dashboard-filters .portal-secondary{min-height:42px;white-space:nowrap}.admin-dashboard-export{color:var(--tecm-blue)!important}.admin-dashboard-expedientes{max-width:560px}.admin-dashboard-expediente-content{display:flex;align-items:center;gap:24px;padding:5px 4px 3px}.admin-dashboard-donut{display:grid;place-items:center;flex:0 0 130px;width:130px;height:130px;border-radius:50%;background:conic-gradient(var(--tecm-blue) var(--dashboard-value),#e8eef4 0);position:relative}.admin-dashboard-donut:before{content:"";position:absolute;inset:12px;border-radius:50%;background:#fff}.admin-dashboard-donut>div{z-index:1;text-align:center}.admin-dashboard-donut strong,.admin-dashboard-donut span{display:block}.admin-dashboard-donut strong{color:var(--portal-ink);font-size:24px;line-height:1.1}.admin-dashboard-donut span{color:var(--portal-muted);font-size:11px}.admin-dashboard-expediente-stats{flex:1;min-width:0}.admin-dashboard-expediente-stats>div{display:grid;grid-template-columns:10px 1fr auto;gap:7px;align-items:center;margin:11px 0;font-size:11px}.admin-dashboard-expediente-stats>div>i{width:8px;height:8px;border-radius:50%;background:var(--tecm-blue)}.admin-dashboard-expediente-stats>div>i.is-pending{background:#c5d1dc}.admin-dashboard-expediente-stats>div>span{color:var(--portal-muted)}.admin-dashboard-expediente-stats>div>strong{color:var(--portal-ink)}.admin-dashboard-expediente-stats p{margin:14px 0 0;color:var(--portal-muted);font-size:10px;line-height:1.5}
@media(max-width:1000px){.admin-dashboard-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.admin-dashboard-charts{grid-template-columns:1fr}.admin-dashboard .portal-hero{grid-template-columns:1fr}.admin-dashboard-period{max-width:none}}
@media(max-width:750px){.admin-dashboard-filters{grid-template-columns:1fr auto}.admin-dashboard-filters label{grid-column:1/-1}.admin-dashboard-filters select{grid-column:1/-1}}
@media(max-width:600px){.admin-dashboard .portal-hero{padding:22px}.admin-dashboard .portal-hero-heading{align-items:flex-start;gap:13px}.admin-dashboard .portal-hero-icon{flex-basis:48px;width:48px;height:48px;font-size:21px}.admin-dashboard-kpis{grid-template-columns:1fr 1fr;gap:9px}.admin-dashboard-kpi{grid-template-columns:32px minmax(0,1fr);gap:8px;padding:13px}.admin-dashboard-kpi-icon{width:32px;height:32px;font-size:15px}.admin-dashboard-kpi strong{font-size:22px}.admin-dashboard-kpi>div:nth-child(2)>span{font-size:10px}.admin-dashboard-kpi small{font-size:9px}.admin-dashboard-panel{padding:16px}.admin-dashboard-groups{padding:0}.admin-dashboard-groups>.admin-dashboard-panel-heading{padding:17px 16px 0}.admin-dashboard-table{min-width:780px}.admin-dashboard-shortcuts .portal-cards{grid-template-columns:1fr}.admin-dashboard-filters{grid-template-columns:1fr}.admin-dashboard-filters label,.admin-dashboard-filters select{grid-column:auto}.admin-dashboard-filters .portal-primary,.admin-dashboard-filters .portal-secondary{width:100%}.admin-dashboard-expediente-content{gap:14px}.admin-dashboard-donut{flex-basis:104px;width:104px;height:104px}.admin-dashboard-donut:before{inset:10px}}
</style>
@endpush
