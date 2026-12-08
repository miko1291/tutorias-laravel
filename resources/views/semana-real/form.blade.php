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
                    <input id="semana-evidencias" class="form-control-file" type="file" name="evidencias[]" multiple accept=".jpg,.jpeg,.png,.pdf" aria-describedby="evidencias-ayuda">
                    <small class="form-text" id="evidencias-ayuda">Adjunta hasta 3 archivos JPG, PNG o PDF (máximo 5 MB cada uno).</small>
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
    const refresh = () => {
        const individual = modality.value === 'individual';
        studentField.hidden = !individual;
        student.required = individual;
        groupFields.hidden = individual;
        groupFields.querySelectorAll('input').forEach(input => input.disabled = individual);
    };
    modality.addEventListener('change', refresh);
    refresh();
})();
</script>
@endpush
