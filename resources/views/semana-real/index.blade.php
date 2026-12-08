@extends('layouts.app')
@section('title', 'Semanas realizadas')
@section('breadcrumbs')
    <li class="breadcrumb-item active" aria-current="page">Semanas realizadas</li>
@endsection
@section('content')
<div class="ui-resource-page">
    <x-ui.page-header eyebrow="Seguimiento tutorial" title="Semanas realizadas" description="Actividades y alumnos atendidos por semana.">
        <a class="btn btn-outline-primary" href="{{ url('/semana/index') }}"><i class="fas fa-calendar-alt" aria-hidden="true"></i> Consultar semanas del PAT</a>
    </x-ui.page-header>
    <x-ui.list-panel title="Historial de actividades" :paginator="$registros">
        <table class="table ui-table">
            <thead><tr><th scope="col">Semana</th><th scope="col">Grupo / alumno</th><th scope="col">Modalidad</th><th scope="col">Atendida</th><th scope="col">Atendidos</th><th scope="col">Distribución por género</th><th scope="col">Evidencias</th><th scope="col">Observaciones</th><th scope="col" class="text-right">Acciones</th></tr></thead>
            <tbody>
                @forelse ($registros as $registro)
                    <tr>
                        <td><strong>{{ $registro->semana->nombre }}</strong></td><td>{{ $registro->grupo->nombre }}@if($registro->alumno)<small class="d-block text-muted">{{ $registro->alumno->nombre_completo }}</small>@endif</td>
                        <td>{{ $registro->modalidad === 'individual' ? 'Individual' : 'Grupal' }}</td>
                        <td><x-ui.status-badge :status="$registro->semana_atendida ? 'active' : 'inactive'" :label="$registro->semana_atendida ? 'Sí' : 'No'" /></td>
                        <td>{{ $registro->alumnos_atendidos }} de {{ $registro->total_alumnos }}</td><td>{{ $registro->atendidos_mujeres }} mujeres · {{ $registro->atendidos_hombres }} hombres</td><td>@php($evidencePaths = array_values(array_filter(explode(';', (string) $registro->evidencias))))@if($evidencePaths)<div class="ui-evidence-links">@foreach($evidencePaths as $evidenceIndex => $path)<a class="btn btn-sm btn-outline-primary" href="{{ route('semana-real.evidence', ['id' => $registro->id, 'index' => $evidenceIndex]) }}"><i class="fas fa-paperclip" aria-hidden="true"></i> Evidencia {{ $evidenceIndex + 1 }}</a>@endforeach</div>@else<span class="text-muted">Sin archivos</span>@endif</td><td class="ui-cell-note"><div class="rich-text-output">{!! \App\Support\RichTextSanitizer::clean($registro->observaciones) !!}</div></td>
                        <td><div class="ui-inline-actions">
                            <a class="btn btn-outline-primary" href="{{ route('semana-real.edit', $registro->id) }}"><i class="fas fa-pencil-alt" aria-hidden="true"></i> Editar</a>
                            <form method="POST" action="{{ route('semana-real.delete', $registro->id) }}" onsubmit="return confirm('¿Eliminar este registro?')">@csrf<button type="submit" class="btn btn-outline-danger"><i class="fas fa-trash-alt" aria-hidden="true"></i> Eliminar</button></form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="ui-empty-state"><strong>Aún no hay actividades registradas</strong>Consulta las semanas del PAT para registrar la atención de tu grupo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.list-panel>
</div>
@endsection
@push('styles')
<style>
.ui-evidence-links{display:flex;flex-wrap:wrap;gap:5px}.ui-evidence-links .btn{white-space:nowrap}
</style>
@endpush
