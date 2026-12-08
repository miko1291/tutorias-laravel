<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de seguimiento tutorial</title>
    <style>
        @page{margin:30px 34px 38px}*{box-sizing:border-box}body{font-family:DejaVu Sans,sans-serif;color:#203650;font-size:10px;line-height:1.45;margin:0}.header{border-bottom:3px solid #12385c;padding:0 0 13px;margin-bottom:17px}.brand{font-size:9px;font-weight:bold;color:#60758a;letter-spacing:1.2px;text-transform:uppercase}.header h1{font-size:22px;color:#12385c;margin:5px 0 3px}.subtitle{color:#60758a;font-size:10px}.period{float:right;text-align:right;color:#203650;font-size:10px}.period strong{display:block;font-size:12px;color:#12385c}.period span{color:#60758a}.kpis{width:100%;border-spacing:8px 0;margin:0 -8px 17px}.kpis td{width:25%;padding:12px;border:1px solid #d8e3ed;border-radius:6px;background:#f8fafc;vertical-align:top}.kpis span{display:block;color:#60758a;font-size:8px;text-transform:uppercase;letter-spacing:.5px}.kpis strong{display:block;color:#12385c;font-size:20px;margin:3px 0}.kpis small{color:#60758a;font-size:8px}.section{margin:0 0 17px;border:1px solid #d8e3ed;border-radius:6px;overflow:hidden}.section-title{padding:9px 12px;background:#f2f6fa;border-bottom:1px solid #d8e3ed}.section-title strong{font-size:12px;color:#12385c}.section-title span{float:right;color:#60758a;font-size:9px}.body{padding:12px}.columns{width:100%;border-spacing:10px 0;margin:0 -10px}.columns td{width:50%;vertical-align:top}.chart-row{width:100%;margin:6px 0;border-collapse:collapse}.chart-row td{padding:3px 2px}.chart-date{width:48px;color:#60758a}.chart-bar{height:9px;background:#edf2f6;border-radius:5px}.chart-total{width:38px;text-align:right;font-weight:bold}.present{height:9px;background:#27865d;border-radius:5px 0 0 5px}.absent{height:9px;background:#dfa043}.legend{color:#60758a;font-size:8px;margin-bottom:7px}.legend b{color:#27865d}.legend .orange{color:#dfa043}.stack{width:100%;height:13px;background:#e9eef3;border-radius:7px;overflow:hidden;margin:10px 0}.stack td{height:13px;padding:0}.excellent{background:#27865d}.good{background:#dfa043}.risk{background:#c95b5b}.distribution{width:100%;border-collapse:collapse}.distribution td{padding:5px 2px;border-bottom:1px solid #edf1f4}.distribution td:last-child{text-align:right;font-weight:bold}.groups{width:100%;border-collapse:collapse}.groups th{background:#f2f6fa;color:#60758a;font-size:8px;text-transform:uppercase;text-align:left;padding:8px}.groups td{padding:8px;border-bottom:1px solid #e6edf3;vertical-align:top}.groups tr:nth-child(even) td{background:#fbfcfd}.meter{width:110px;height:6px;background:#e9eef3;border-radius:4px;margin:3px 0}.meter b{display:block;height:6px;background:#17609a;border-radius:4px}.score{font-size:8px;white-space:nowrap;color:#526b80}.empty{padding:20px;text-align:center;color:#60758a}.footer{position:fixed;bottom:-20px;left:0;right:0;border-top:1px solid #d8e3ed;padding-top:6px;color:#60758a;font-size:8px}.footer .page:after{content:counter(page)}
    </style>
</head>
<body>
    <div class="header">
        <div class="period"><span>Periodo del reporte</span><strong>{{ $periodoDashboard?->nombre ?? 'Todos los periodos' }}</strong>@if($periodoDashboard?->ciclo)<span>{{ $periodoDashboard->ciclo->nombre }}</span>@endif @if($periodoDashboard?->date_start && $periodoDashboard?->date_end)<span>{{ $periodoDashboard->date_start->format('d/m/Y') }} – {{ $periodoDashboard->date_end->format('d/m/Y') }}</span>@endif</div>
        @if($logo)<img src="{{ $logo }}" alt="Logo institucional" style="display:block;max-width:85px;max-height:65px;margin-bottom:8px">@endif
        <div class="brand">Instituto Tecnológico Superior de Valladolid · Programa de Tutorías</div>
        <h1>Reporte de seguimiento tutorial</h1>
        <div class="subtitle">Generado el {{ $generatedAt->format('d/m/Y H:i') }}</div>
    </div>

    <table class="kpis"><tr>
        <td><span>Expedientes enviados</span><strong>{{ $expedientePercent }}%</strong><small>{{ $submittedExpedientes }} de {{ $studentTotal }} alumnos</small></td>
        <td><span>Asistencia promedio</span><strong>{{ $attendancePercent }}%</strong><small>{{ number_format((int) $attendanceTotals->presentes) }} presentes · {{ number_format((int) $attendanceTotals->faltas) }} faltas</small></td>
        <td><span>Alumnos en grupos</span><strong>{{ number_format($studentTotal) }}</strong><small>{{ $dashboardGroups->count() }} grupos considerados</small></td>
        <td><span>Clasificaciones de desempeño</span><strong>{{ number_format($performanceTotal) }}</strong><small>{{ number_format($performanceTotals['riesgo']) }} en alto riesgo</small></td>
    </tr></table>

    <table class="columns"><tr>
        <td><div class="section"><div class="section-title"><strong>Asistencia por pase de lista</strong><span>{{ $attendanceTotals->registros }} registros</span></div><div class="body">
            @if($attendanceByDay->isNotEmpty())
                <div class="legend"><b>● Presentes</b> &nbsp; <span class="orange">● Faltas</span></div>
                @foreach($attendanceByDay as $day)
                    @php($totalDay = (int) $day->presentes + (int) $day->faltas)
                    @php($presentWidth = $totalDay ? round($day->presentes * 100 / $totalDay, 1) : 0)
                    <table class="chart-row"><tr><td class="chart-date">{{ \Carbon\Carbon::parse($day->fecha)->format('d/m/Y') }}</td><td><table class="chart-bar" width="100%"><tr><td class="present" width="{{ $presentWidth }}%"></td><td class="absent" width="{{ 100 - $presentWidth }}%"></td></tr></table></td><td class="chart-total">{{ $totalDay }}</td></tr></table>
                @endforeach
            @else<div class="empty">No hay pases de lista registrados para este periodo.</div>@endif
        </div></div></td>
        <td><div class="section"><div class="section-title"><strong>Distribución del desempeño</strong></div><div class="body">
            @if($performanceTotal)
                <table class="stack"><tr><td class="excellent" width="{{ round($performanceTotals['excelente'] * 100 / $performanceTotal, 1) }}%"></td><td class="good" width="{{ round($performanceTotals['bueno'] * 100 / $performanceTotal, 1) }}%"></td><td class="risk" width="{{ round($performanceTotals['riesgo'] * 100 / $performanceTotal, 1) }}%"></td></tr></table>
                <table class="distribution"><tr><td><span class="excellent">●</span> Excelente</td><td>{{ number_format($performanceTotals['excelente']) }}</td><td>{{ round($performanceTotals['excelente'] * 100 / $performanceTotal) }}%</td></tr><tr><td><span class="good">●</span> Bueno</td><td>{{ number_format($performanceTotals['bueno']) }}</td><td>{{ round($performanceTotals['bueno'] * 100 / $performanceTotal) }}%</td></tr><tr><td><span class="risk">●</span> Alto riesgo</td><td>{{ number_format($performanceTotals['riesgo']) }}</td><td>{{ round($performanceTotals['riesgo'] * 100 / $performanceTotal) }}%</td></tr></table>
            @else<div class="empty">No hay evaluaciones de desempeño registradas para este periodo.</div>@endif
        </div></div></td>
    </tr></table>

    <div class="section"><div class="section-title"><strong>Avance por grupo</strong><span>Expedientes y clasificaciones de desempeño</span></div>
        @if($groupSummary->isNotEmpty())
            <table class="groups"><thead><tr><th>Grupo</th><th>Tutor</th><th>Alumnos</th><th>Expedientes enviados</th><th>Avance</th><th>Desempeño</th></tr></thead><tbody>
                @foreach($groupSummary as $row)
                    <tr><td><strong>{{ $row['group']->nombre }}</strong><br>{{ $row['group']->periodo?->nombre ?? $periodoDashboard?->nombre }}</td><td>{{ $row['group']->tutor?->nombre }} {{ $row['group']->tutor?->apellido }}</td><td>{{ $row['students'] }}</td><td>{{ $row['submitted'] }} / {{ $row['students'] }}</td><td>{{ $row['submitted_percent'] }}%<div class="meter"><b style="width:{{ $row['submitted_percent'] }}%"></b></div></td><td class="score">{{ $row['excellent'] }} exc. · {{ $row['good'] }} bueno · {{ $row['risk'] }} riesgo</td></tr>
                @endforeach
            </tbody></table>
        @else<div class="empty">No hay grupos asociados al periodo seleccionado.</div>@endif
    </div>
    <div class="footer">Reporte del Programa Institucional de Tutorías · ITSVA <span style="float:right">Página <span class="page"></span></span></div>
</body>
</html>
