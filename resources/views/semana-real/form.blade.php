@extends('layouts.app')
@section('title', isset($registro) ? 'Editar semana' : 'Registrar semana')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('semana-real.index') }}">Semanas realizadas</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ isset($registro) ? 'Editar' : 'Registrar' }} semana</li>
@endsection
@section('content')
<div class="ui-resource-page">
    <x-ui.page-header eyebrow="Seguimiento tutorial" :title="isset($registro) ? 'Editar semana' : 'Registrar semana'" :description="$semana->nombre.' · '.$grupo->nombre">
        <a class="btn btn-outline-primary" href="{{ route('semana-real.index') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Volver al historial</a>
    </x-ui.page-header>
    <form method="POST" enctype="multipart/form-data" class="card ui-form-card">
        @csrf
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger" role="alert"><strong>Revisa los datos antes de guardar.</strong><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            <section class="planned-pat-week mb-4" aria-labelledby="planned-pat-week-title">
                <div class="planned-pat-week__heading"><span><i class="fas fa-book-open" aria-hidden="true"></i></span><div><small>Planeación del PAT</small><h2 id="planned-pat-week-title">{{ $semana->nombre }}</h2></div></div>
                <div class="planned-pat-week__meta"><span>{{ (int) $semana->tipo_tutoria === 1 ? 'Tutoría individual' : 'Tutoría grupal' }}</span>@if($semana->fecha_inicio || $semana->fecha_fin)<span>{{ $semana->fecha_inicio?->format('d/m/Y') ?? 'Sin fecha' }} al {{ $semana->fecha_fin?->format('d/m/Y') ?? 'Sin fecha' }}</span>@endif</div>
                <div class="planned-pat-week__grid">
                    @foreach(['tematica' => 'Temática', 'objetivos' => 'Objetivos', 'justificacion' => 'Justificación', 'estrategias_tutor' => 'Estrategias del tutor', 'acciones' => 'Acciones', 'estrategias_tutorado' => 'Estrategias del tutorado'] as $field => $label)
                        <article><h3>{{ $label }}</h3><div class="rich-text-output">{!! \App\Support\RichTextSanitizer::clean($semana->{$field}) ?: '<span class="text-muted">Sin información</span>' !!}</div></article>
                    @endforeach
                </div>
            </section>
            <fieldset class="ui-form-section">
                <legend>Tipo de tutoría</legend>
                <p class="ui-form-intro">Registra una sesión grupal o el seguimiento individual de un alumno.</p>
                <div class="form-row align-items-end">
                    <div class="form-group col-md-5"><label for="week-modality">Modalidad</label><select class="form-control" id="week-modality" name="modalidad" required><option value="grupal" @selected(old('modalidad', $registro->modalidad ?? 'grupal') === 'grupal')>Tutoría grupal</option><option value="individual" @selected(old('modalidad', $registro->modalidad ?? 'grupal') === 'individual')>Tutoría individual</option></select></div>
                    <div class="form-group col-md-7" id="individual-student-field"><label for="week-student">Alumno atendido</label><select class="form-control" id="week-student" name="id_alumno"><option value="">Selecciona un alumno</option>@foreach($alumnos as $alumno)<option value="{{ $alumno->id }}" @selected((string) old('id_alumno', $registro->id_alumno ?? '') === (string) $alumno->id)>{{ $alumno->apellidop }} {{ $alumno->apellidom }} {{ $alumno->nombres }} · {{ $alumno->matricula }}</option>@endforeach</select></div>
                </div>
                <div id="group-attendance-fields">
                <p class="ui-form-intro">Resumen de participantes de la sesión grupal.</p>
                <div class="form-row">
                    <div class="form-group col-md-3">
                        <label for="semana_atendida">Semana atendida</label>
                        <input class="form-control" id="semana_atendida" name="semana_atendida" type="number" min="0" value="{{ old('semana_atendida', $registro->semana_atendida ?? 0) }}" required>
                    </div>
                    @foreach (['alumnos_atendidos' => 'Alumnos atendidos', 'alumnos_faltantes' => 'Alumnos faltantes', 'total_alumnos' => 'Total de alumnos', 'atendidos_hombres' => 'Hombres atendidos', 'atendidos_mujeres' => 'Mujeres atendidas', 'total_gatendidos' => 'Grupos atendidos'] as $campo => $label)
                        <div class="form-group col-md-3"><label for="semana-{{ $campo }}">{{ $label }}</label><input class="form-control" id="semana-{{ $campo }}" type="number" min="0" name="{{ $campo }}" value="{{ old($campo, $registro->$campo ?? 0) }}" required></div>
                    @endforeach
                </div>
                </div>
            </fieldset>
            <fieldset class="ui-form-section">
                <legend>Detalle de la actividad</legend>
                <div class="form-row">
                    <div class="form-group col-md-6"><label for="semana-alumnos">Alumnos</label><textarea id="semana-alumnos" class="form-control" name="alumnos" placeholder="Anota los alumnos que participaron.">{{ old('alumnos', $registro->alumnos ?? '') }}</textarea></div>
                    <div class="form-group col-md-6"><label id="semana-observaciones-label" for="semana-observaciones">Observaciones</label><x-rich-text-editor id="semana-observaciones" name="observaciones" label="Observaciones" :value="old('observaciones', $registro->observaciones ?? '')" :required="true" rows="5" maxlength="20000" placeholder="Describe las actividades y los resultados de la semana." /></div>
                </div>
                <div class="form-group ui-upload">
                    <label for="semana-evidencias"><i class="fas fa-paperclip" aria-hidden="true"></i> Adjuntar evidencias</label>
                    @php($evidenciaActual = isset($registro) ? array_values(array_filter(explode(';', (string) $registro->evidencias))) : [])
                    <input id="semana-evidencias" class="form-control-file" type="file" name="evidencias[]" multiple accept=".jpg,.jpeg,.png,.pdf" aria-describedby="evidencias-ayuda evidencias-seleccionadas">
                    <small class="form-text" id="evidencias-ayuda">Adjunta hasta 3 archivos JPG, PNG o PDF (máximo 5 MB cada uno).</small>
                    <small class="form-text font-weight-bold" id="evidencias-seleccionadas" aria-live="polite">0 de 3 evidencias seleccionadas.</small>
                    @if($evidenciaActual)
                        <div class="current-evidence"><strong>{{ count($evidenciaActual) }} {{ count($evidenciaActual) === 1 ? 'evidencia guardada' : 'evidencias guardadas' }}</strong><span>Al subir archivos nuevos, reemplazarán las evidencias actuales.</span><ul>@foreach($evidenciaActual as $evidenceIndex => $path)<li><a href="{{ route('semana-real.evidence', ['id' => $registro->id, 'index' => $evidenceIndex]) }}"><i class="fas fa-paperclip" aria-hidden="true"></i> Evidencia {{ $evidenceIndex + 1 }}</a></li>@endforeach</ul></div>
                    @endif
                </div>
            </fieldset>
            <div class="ui-form-actions"><button class="btn btn-primary" type="submit"><i class="fas fa-save" aria-hidden="true"></i> Guardar semana</button><a class="btn btn-outline-secondary" href="{{ route('semana-real.index') }}">Cancelar</a></div>
        </div>
    </form>
</div>
@endsection
@push('scripts')
<script>
(() => {
    const modality = document.getElementById('week-modality');
    const studentField = document.getElementById('individual-student-field');
    const student = document.getElementById('week-student');
    const groupFields = document.getElementById('group-attendance-fields');
    const evidenceInput = document.getElementById('semana-evidencias');
    const evidenceCount = document.getElementById('evidencias-seleccionadas');
    const refresh = () => {
        const individual = modality.value === 'individual';
        studentField.hidden = !individual;
        student.required = individual;
        groupFields.hidden = individual;
        groupFields.querySelectorAll('input').forEach(input => input.disabled = individual);
    };
    modality.addEventListener('change', refresh);
    refresh();
    if (evidenceInput && evidenceCount) {
        evidenceInput.addEventListener('change', () => {
            const count = evidenceInput.files?.length || 0;
            const tooMany = count > 3;
            evidenceInput.setCustomValidity(tooMany ? 'Selecciona como máximo 3 evidencias.' : '');
            evidenceCount.textContent = tooMany
                ? 'Seleccionaste '+count+' archivos. El máximo es 3.'
                : count+' de 3 '+(count === 1 ? 'evidencia seleccionada.' : 'evidencias seleccionadas.');
            evidenceCount.classList.toggle('text-danger', tooMany);
            if (tooMany) evidenceInput.reportValidity();
        });
    }
})();
</script>
@endpush
@push('styles')
<style>
.planned-pat-week{padding:18px;border:1px solid #d8e3ef;border-radius:13px;background:#f8fbfe}
.planned-pat-week__heading{display:flex;align-items:center;gap:12px}
.planned-pat-week__heading>span{display:grid;width:42px;height:42px;place-items:center;border-radius:11px;background:#e7f0f8;color:#135b8b}
.planned-pat-week__heading small{color:#60758a;font-weight:600}
.planned-pat-week__heading h2{margin:2px 0 0;color:#123858;font-size:1.15rem;font-weight:700}
.planned-pat-week__meta{display:flex;flex-wrap:wrap;gap:8px;margin:12px 0}
.planned-pat-week__meta span{padding:5px 9px;border-radius:999px;background:#eaf2f8;color:#456783;font-size:.82rem;font-weight:600}
.planned-pat-week__grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.planned-pat-week__grid article{padding:12px;border:1px solid #e2ebf3;border-radius:9px;background:#fff}
.planned-pat-week__grid h3{margin:0 0 7px;color:#123858;font-size:.9rem;font-weight:700}
.planned-pat-week__grid .rich-text-output{color:#456078;font-size:.9rem}
.current-evidence{margin-top:10px;padding:12px 14px;border:1px solid #dfe8f0;border-radius:9px;background:#f7fafc}
.current-evidence strong,.current-evidence span{display:block}.current-evidence span{margin-top:2px;color:#60758a;font-size:.85rem}
.current-evidence ul{display:flex;flex-wrap:wrap;gap:8px 16px;margin:8px 0 0;padding:0;list-style:none}
.current-evidence a{color:#145b8c;font-weight:600}
@media(max-width:767px){.planned-pat-week{padding:14px}.planned-pat-week__grid{grid-template-columns:1fr}}
</style>
@endpush
