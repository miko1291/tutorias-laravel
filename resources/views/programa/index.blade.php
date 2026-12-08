@extends('layouts.app')

@section('title', $titulo)

@if($formulario === 'canalizacion')
    @section('breadcrumbs')
        <li class="breadcrumb-item active" aria-current="page">{{ $titulo }}</li>
    @endsection
@endif

@section('content')
    <div class="ui-resource-page">
        <x-ui.page-header eyebrow="Seguimiento tutorial" :title="$titulo" :description="$formulario === 'evaluacion' ? 'Libera créditos tutoriales por grupo y ciclo escolar.' : 'Registra y consulta la información de seguimiento de tus alumnos.'" />
    @if($formulario === 'evaluacion')
        <div class="card ui-form-card mb-4">
            <div class="card-body">
                <h2 class="ui-form-card__title"><i class="bi bi-patch-check" aria-hidden="true"></i> Liberar crédito por grupo</h2>
                <p class="ui-form-intro">{{ $esAdministrador ? 'Selecciona un grupo y un ciclo. Se liberará un crédito a cada alumno elegible; puedes excluir a quienes no correspondan.' : 'Selecciona tu grupo para liberar el crédito del ciclo a todos sus alumnos elegibles. Marca a quienes deban quedar excluidos.' }}</p>
                @if($gruposDisponibles->isNotEmpty())
                    <form method="POST" action="{{ url('/evaluacion/guardar-creditos') }}" id="creditBatchForm">
                        @csrf
                        <div class="form-row align-items-end">
                            <div class="form-group col-md-{{ $esAdministrador ? '7' : '12' }}">
                                <label for="creditGroup">Grupo de tutoría</label>
                                <select id="creditGroup" name="id_grupo" class="form-control" required>
                                    <option value="">Selecciona un grupo</option>
                                    @foreach($gruposDisponibles as $grupo)
                                        @php($cantidadAlumnos = count($alumnosElegiblesPorGrupo[$grupo->id] ?? []))
                                        <option value="{{ $grupo->id }}" data-ciclo="{{ $grupo->periodo->ciclo->id }}" data-fin="{{ $grupo->periodo->ciclo->fecha_final?->toDateString() ?? $grupo->periodo->date_end?->toDateString() }}" data-fin-label="{{ ($grupo->periodo->ciclo->fecha_final ?? $grupo->periodo->date_end)?->format('d/m/Y') }}" @selected((string) old('id_grupo') === (string) $grupo->id)>{{ $grupo->nombre }} · {{ $cantidadAlumnos }} {{ $cantidadAlumnos === 1 ? 'alumno' : 'alumnos' }}</option>
                                    @endforeach
                                </select>
                                @error('id_grupo')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            @if($esAdministrador)
                                <div class="form-group col-md-5">
                                    <label for="creditCycle">Ciclo escolar</label>
                                    <select id="creditCycle" name="id_ciclo" class="form-control" required><option value="">Selecciona un ciclo</option>@foreach($ciclos as $ciclo)<option value="{{ $ciclo->id }}" data-fin="{{ $ciclo->fecha_final?->toDateString() }}" data-fin-label="{{ $ciclo->fecha_final?->format('d/m/Y') }}" @selected((string) old('id_ciclo') === (string) $ciclo->id)>{{ $ciclo->nombre }}@if($ciclo->fecha_final) · concluye {{ $ciclo->fecha_final->format('d/m/Y') }}@endif</option>@endforeach</select>
                                    @error('id_ciclo')<small class="text-danger d-block">{{ $message }}</small>@enderror
                                </div>
                            @else
                                <input type="hidden" id="creditCycle" name="id_ciclo">
                            @endif
                        </div>

                        <p class="credit-cycle-deadline text-muted" id="creditCycleDeadline" role="status" aria-live="polite"></p>
                        <section class="credit-batch-panel" aria-labelledby="creditBatchTitle">
                            <div class="credit-batch-heading">
                                <div><h3 id="creditBatchTitle">Alumnos del grupo</h3><p>Por defecto se incluye a todos los elegibles. Marca “Excluir” para omitir a alguien.</p></div>
                                <div class="credit-batch-tools"><button class="credit-batch-tool" id="excludeAllCredits" type="button" disabled>Excluir a todos</button><button class="credit-batch-tool" id="includeAllCredits" type="button" disabled>Incluir a todos</button></div>
                            </div>
                            <div class="credit-batch-empty" id="creditBatchEmpty"><i class="bi bi-people" aria-hidden="true"></i><span>Selecciona un grupo para consultar su lista.</span></div>
                            <div class="credit-batch-roster" id="creditBatchRoster" hidden></div>
                            <p class="credit-batch-summary" id="creditBatchSummary" aria-live="polite"></p>
                            @error('excluir')<small class="text-danger">{{ $message }}</small>@enderror
                        </section>
                        <div class="credit-batch-submit"><small>Se registra como máximo un crédito por alumno y solo al finalizar el ciclo escolar.</small><button class="btn btn-primary" id="releaseGroupCredits" type="submit" disabled><i class="fas fa-check-circle" aria-hidden="true"></i> Liberar crédito al grupo</button></div>
                    </form>
                @else
                    <div class="alert alert-info mb-0">No hay grupos visibles con ciclo escolar asignado.</div>
                @endif
                @if($creditosRegistrados->isNotEmpty())
                    <div class="table-responsive mt-3"><table class="table ui-table mb-0">
                        <thead><tr><th>Alumno</th><th>Ciclo escolar</th><th>Crédito</th><th>Estado</th></tr></thead>
                        <tbody>@foreach($creditosRegistrados as $registro)<tr><td>{{ $registro->alumno->nombre_completo }}</td><td>{{ $registro->ciclo?->nombre ?? $registro->periodo->nombre }}</td><td><strong>{{ $registro->creditos }} / 1</strong></td><td><span class="badge {{ $registro->creditos === 1 ? 'badge-success' : 'badge-light' }}">{{ $registro->creditos === 1 ? 'Liberado' : 'Pendiente' }}</span></td></tr>@endforeach</tbody>
                    </table></div>
                @endif
            </div>
        </div>
        <script>
            (() => {
                const group = document.getElementById('creditGroup');
                const cycle = document.getElementById('creditCycle');
                const isAdmin = @json($esAdministrador);
                const studentsByGroup = @json($alumnosElegiblesPorGrupo);
                const initialExclusions = @json(old('excluir', []));
                const emptyState = document.getElementById('creditBatchEmpty');
                const roster = document.getElementById('creditBatchRoster');
                const summary = document.getElementById('creditBatchSummary');
                const excludeAll = document.getElementById('excludeAllCredits');
                const includeAll = document.getElementById('includeAllCredits');
                const submit = document.getElementById('releaseGroupCredits');
                const deadline = document.getElementById('creditCycleDeadline');
                if (!group || !cycle || !roster) return;

                let restoreExclusions = Array.isArray(initialExclusions) ? initialExclusions.map(String) : [];

                const selectedCycleEnd = () => {
                    const selectedGroup = group.options[group.selectedIndex];
                    if (!isAdmin) return { date: selectedGroup?.dataset.fin || '', label: selectedGroup?.dataset.finLabel || '' };
                    const selectedCycle = cycle.options[cycle.selectedIndex];
                    return { date: selectedCycle?.dataset.fin || '', label: selectedCycle?.dataset.finLabel || '' };
                };

                const cycleHasEnded = () => {
                    const { date } = selectedCycleEnd();
                    if (!date) return false;
                    const now = new Date();
                    const todayLocal = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
                    return todayLocal >= date;
                };

                const updateDeadline = () => {
                    const { date, label } = selectedCycleEnd();
                    if (!deadline) return;
                    if (!date) deadline.textContent = '';
                    else if (cycleHasEnded()) deadline.textContent = `El ciclo escolar concluyó el ${label}; ya se puede registrar el crédito.`;
                    else deadline.textContent = `El crédito podrá registrarse al concluir el ciclo escolar, el ${label}.`;
                };

                const updateSummary = () => {
                    const eligible = [...roster.querySelectorAll('[data-eligible="true"]')];
                    const excluded = eligible.filter(row => row.querySelector('input[type="checkbox"]').checked).length;
                    const already = Number(roster.dataset.already || 0);
                    const completed = Number(roster.dataset.completed || 0);
                    const included = eligible.length - excluded;
                    summary.textContent = `${included} ${included === 1 ? 'alumno recibirá' : 'alumnos recibirán'} el crédito${excluded ? ` · ${excluded} excluidos` : ''}${already ? ` · ${already} ya liberados` : ''}${completed ? ` · ${completed} con seis créditos completados` : ''}.`;
                    excludeAll.disabled = eligible.length === 0 || excluded === eligible.length;
                    includeAll.disabled = eligible.length === 0 || excluded === 0;
                    submit.disabled = included === 0 || !cycleHasEnded();
                };

                const addText = (parent, tag, className, value) => {
                    const element = document.createElement(tag);
                    if (className) element.className = className;
                    element.textContent = value;
                    parent.append(element);
                    return element;
                };

                const renderRoster = (keepExclusions = false) => {
                    const selectedGroup = group.options[group.selectedIndex];
                    const groupId = group.value;
                    const groupStudents = studentsByGroup[groupId] || [];
                    if (!isAdmin) cycle.value = selectedGroup?.dataset.ciclo || '';
                    else if (!cycle.value && selectedGroup?.dataset.ciclo && [...cycle.options].some(option => option.value === selectedGroup.dataset.ciclo)) cycle.value = selectedGroup.dataset.ciclo;
                    updateDeadline();

                    roster.replaceChildren();
                    roster.hidden = !groupId;
                    emptyState.hidden = Boolean(groupId);
                    summary.textContent = '';
                    if (!groupId) {
                        submit.disabled = true;
                        excludeAll.disabled = true;
                        includeAll.disabled = true;
                        return;
                    }

                    if (!cycle.value) {
                        roster.hidden = true;
                        emptyState.hidden = false;
                        emptyState.querySelector('span').textContent = 'Selecciona un ciclo para consultar quiénes recibirán el crédito.';
                        submit.disabled = true;
                        return;
                    }

                    emptyState.querySelector('span').textContent = 'Selecciona un grupo para consultar su lista.';
                    if (!groupStudents.length) {
                        roster.hidden = true;
                        emptyState.hidden = false;
                        emptyState.querySelector('span').textContent = 'Este grupo no tiene alumnos para mostrar.';
                        submit.disabled = true;
                        return;
                    }

                    const cycleId = cycle.value;
                    const excludedBeforeChange = new Set(keepExclusions ? restoreExclusions : []);
                    let already = 0;
                    let completed = 0;
                    groupStudents.forEach(studentData => {
                        const row = document.createElement('div');
                        row.className = 'credit-batch-student';
                        const identity = document.createElement('div');
                        identity.className = 'credit-batch-identity';
                        addText(identity, 'strong', '', studentData.nombre);
                        addText(identity, 'small', '', `Matrícula: ${studentData.matricula || 'Sin matrícula'}`);
                        row.append(identity);

                        const studentCycleCredit = Number((studentData.creditosPorCiclo || {})[cycleId] || 0);
                        const total = Number(studentData.creditosCompletados || 0);
                        if (studentCycleCredit === 1) {
                            already++;
                            addText(row, 'span', 'credit-batch-status is-done', 'Ya liberado en este ciclo');
                        } else if (total >= {{ $totalCreditos }}) {
                            completed++;
                            addText(row, 'span', 'credit-batch-status is-done', 'Completó los seis créditos');
                        } else {
                            row.dataset.eligible = 'true';
                            const excludeLabel = document.createElement('label');
                            excludeLabel.className = 'credit-batch-exclude';
                            const checkbox = document.createElement('input');
                            checkbox.type = 'checkbox';
                            checkbox.name = 'excluir[]';
                            checkbox.value = studentData.id;
                            checkbox.checked = excludedBeforeChange.has(String(studentData.id));
                            checkbox.addEventListener('change', updateSummary);
                            excludeLabel.append(checkbox);
                            addText(excludeLabel, 'span', '', 'Excluir');
                            row.append(excludeLabel);
                            addText(row, 'span', 'credit-batch-status', 'Pendiente');
                        }
                        roster.append(row);
                    });
                    roster.dataset.already = already;
                    roster.dataset.completed = completed;
                    restoreExclusions = [];
                    roster.hidden = false;
                    updateSummary();
                };

                group.addEventListener('change', () => renderRoster(false));
                cycle.addEventListener('change', () => renderRoster(false));
                excludeAll.addEventListener('click', () => {
                    roster.querySelectorAll('[data-eligible="true"] input[type="checkbox"]').forEach(input => input.checked = true);
                    updateSummary();
                });
                includeAll.addEventListener('click', () => {
                    roster.querySelectorAll('[data-eligible="true"] input[type="checkbox"]').forEach(input => input.checked = false);
                    updateSummary();
                });
                renderRoster(true);
            })();
        </script>
    @endif
    @if($formulario)
        <div class="card ui-form-card mb-4 {{ $formulario === 'diagnostico' ? 'diagnosis-form-card' : '' }}">
            <div class="card-body"><h2 class="ui-form-card__title"><i class="fas fa-plus-circle" aria-hidden="true"></i> {{ $formulario === 'evaluacion' ? 'Nueva evaluación por criterio' : ($formulario === 'diagnostico' ? 'Nuevo diagnóstico' : 'Nueva canalización') }}</h2><p class="ui-form-intro">{{ $formulario === 'evaluacion' ? 'La evaluación se registra por separado de los créditos liberados.' : ($formulario === 'diagnostico' ? 'Selecciona al alumno y registra el motivo y las asignaturas relacionadas.' : 'Selecciona al alumno y completa los datos del seguimiento.') }}</p>
                @if($formulario === 'diagnostico' && $gruposDiagnostico->isEmpty())<div class="alert alert-info" role="status">No hay alumnos con grupo asignado disponibles para registrar un diagnóstico.</div>@endif
                <form class="{{ $formulario === 'diagnostico' ? 'diagnosis-form' : '' }}" method="POST" action="{{ url('/'.$formulario.'/guardar') }}">
                    @csrf
                    @if($formulario === 'diagnostico')
                        <section class="diagnosis-step" aria-labelledby="diagnosis-student-title">
                            <div class="diagnosis-step-heading"><span>01</span><div><h3 id="diagnosis-student-title">Identifica al alumno</h3><p>Elige primero el grupo para encontrar al estudiante con mayor facilidad.</p></div></div>
                            <div class="form-row">
                                <div class="form-group col-lg-5 col-md-6"><label for="diagnostico-grupo">Grupo</label><select id="diagnostico-grupo" name="id_grupo" class="form-control" required><option value="">Selecciona un grupo</option>@foreach($gruposDiagnostico as $grupo)<option value="{{ $grupo->id }}" @selected((string) $grupoDiagnosticoSeleccionado === (string) $grupo->id)>{{ $grupo->nombre }}</option>@endforeach</select>@error('id_grupo')<small class="text-danger">{{ $message }}</small>@enderror</div>
                                <div class="form-group col-lg-7 col-md-6"><label for="diagnostico-alumno">Alumno</label><select id="diagnostico-alumno" name="id_alumno" class="form-control" required disabled><option value="">Selecciona primero un grupo</option>@foreach($alumnos as $alumno)<option value="{{ $alumno->id }}" data-grupo="{{ $alumno->id_grupo }}" @selected((string) old('id_alumno') === (string) $alumno->id)>{{ $alumno->apellidop }} {{ $alumno->apellidom }} {{ $alumno->nombres }} · {{ $alumno->matricula }}</option>@endforeach</select><small class="form-text text-muted">La lista está ordenada alfabéticamente por apellidos.</small>@error('id_alumno')<small class="text-danger">{{ $message }}</small>@enderror</div>
                            </div>
                        </section>
                        <section class="diagnosis-step" aria-labelledby="diagnosis-reason-title">
                            <div class="diagnosis-step-heading"><span>02</span><div><h3 id="diagnosis-reason-title">Motivo y asignaturas</h3><p>Registra la situación académica que requiere seguimiento.</p></div></div>
                            <div class="form-row">
                                <div class="form-group col-lg-4 col-md-5"><label for="diagnostico-motivo">Motivo</label><select id="diagnostico-motivo" name="motivo" class="form-control" required>@foreach([1=>'Repetición',2=>'Atrasada',3=>'Especial',4=>'Global'] as $key=>$value)<option value="{{ $key }}" @selected((string) old('motivo', 1) === (string) $key)>{{ $value }}</option>@endforeach</select>@error('motivo')<small class="text-danger">{{ $message }}</small>@enderror</div>
                                <div class="form-group col-lg-8 col-md-7"><label id="diagnostico-asignaturas-label" for="diagnostico-asignaturas">Asignaturas relacionadas</label><x-rich-text-editor id="diagnostico-asignaturas" name="asignaturas" label="Asignaturas relacionadas" :value="old('asignaturas')" :required="true" rows="3" maxlength="5000" placeholder="Ej. Matemáticas, Física" /><small class="form-text text-muted">Indica las materias vinculadas con el motivo del diagnóstico.</small>@error('asignaturas')<small class="text-danger">{{ $message }}</small>@enderror</div>
                            </div>
                        </section>
                        <section class="diagnosis-step diagnosis-step--optional" aria-labelledby="diagnosis-extra-title">
                            <div class="diagnosis-step-heading"><span>03</span><div><h3 id="diagnosis-extra-title">Información adicional <small>Opcional</small></h3><p>Añade contexto o una recomendación de seguimiento si hace falta.</p></div></div>
                            <div class="form-row">
                                <div class="form-group col-md-6"><label id="diagnostico-otro-label" for="diagnostico-otro">Otra información</label><x-rich-text-editor id="diagnostico-otro" name="otro" label="Otra información" :value="old('otro')" :required="false" rows="3" maxlength="5000" placeholder="Contexto adicional relevante" /></div>
                                <div class="form-group col-md-6"><label id="diagnostico-especifique-label" for="diagnostico-especifique">Especifique / seguimiento sugerido</label><x-rich-text-editor id="diagnostico-especifique" name="especifique" label="Seguimiento sugerido" :value="old('especifique')" :required="false" rows="3" maxlength="5000" placeholder="Acuerdos, apoyos o próximos pasos" /></div>
                            </div>
                        </section>
                    @else
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label>Alumno</label>
                                <select name="id_alumno" class="form-control" required>
                                    <option value="">Selecciona un alumno</option>
                                    @foreach($alumnos as $alumno)
                                        <option value="{{ $alumno->id }}">{{ $alumno->nombre_completo }} ({{ $alumno->matricula }})</option>
                                    @endforeach
                                </select>
                            </div>
                        @if($formulario === 'evaluacion')
                            <div class="form-group col-md-4"><label>Criterio</label><select name="id_criterio" class="form-control">@foreach($criterios as $criterio)<option value="{{ $criterio->id }}">{{ $criterio->nombre }}</option>@endforeach</select></div>
                            <div class="form-group col-md-2"><label>Calificación</label><input name="calificacion" type="number" min="0" max="100" value="{{ old('calificacion', 100) }}" class="form-control" required></div>
                        @elseif($formulario === 'canalizacion')
                            <div class="form-group col-md-2"><label>Estado</label><select name="estatus" class="form-control"><option value="0">No canalizado</option><option value="1">Canalizado</option></select></div>
                            <div class="form-group col-md-3"><label>Asunto</label><input name="asunto" class="form-control" required></div>
                            <div class="form-group col-md-3"><label id="canalizacion-cuerpo-label" for="canalizacion-cuerpo">Cuerpo</label><x-rich-text-editor id="canalizacion-cuerpo" name="cuerpo" label="Descripción y seguimiento" :value="old('cuerpo')" :required="true" rows="4" maxlength="20000" placeholder="Describe la situación y el seguimiento que necesita el alumno." /></div>
                        @endif
                        </div>
                    @endif
                    <div class="ui-form-actions {{ $formulario === 'diagnostico' ? 'diagnosis-form-actions' : '' }}"><button class="btn btn-primary" type="submit"><i class="fas fa-save" aria-hidden="true"></i> {{ $formulario === 'diagnostico' ? 'Guardar diagnóstico' : 'Guardar registro' }}</button></div>
                </form>
            </div>
        </div>
    @endif
    @if($formulario === 'diagnostico')
        <script>
            (() => {
                const group = document.getElementById('diagnostico-grupo');
                const student = document.getElementById('diagnostico-alumno');
                if (!group || !student) return;

                const placeholder = student.options[0];
                const filterStudents = () => {
                    const groupId = group.value;
                    let available = 0;
                    let selectedIsAvailable = false;

                    [...student.options].slice(1).forEach(option => {
                        const matches = groupId !== '' && option.dataset.grupo === groupId;
                        option.hidden = !matches;
                        option.disabled = !matches;
                        if (matches) available++;
                        if (matches && option.value === student.value) selectedIsAvailable = true;
                    });

                    if (!selectedIsAvailable) student.value = '';
                    placeholder.textContent = !groupId
                        ? 'Selecciona primero un grupo'
                        : (available ? 'Selecciona un alumno' : 'Este grupo no tiene alumnos disponibles');
                    student.disabled = !groupId || available === 0;
                };

                group.addEventListener('change', filterStudents);
                filterStudents();
            })();
        </script>
    @endif

    <x-ui.list-panel :title="$formulario === 'evaluacion' ? 'Evaluaciones registradas' : ($formulario === 'diagnostico' ? 'Diagnósticos registrados' : 'Registros de seguimiento')"><table class="table ui-table mb-0 {{ $formulario === 'diagnostico' ? 'diagnosis-table' : '' }}">
        <thead><tr>@foreach($columnas as $columna)<th>{{ $columna }}</th>@endforeach</tr></thead>
        <tbody>@forelse($filas as $fila)<tr>@foreach($fila as $valor)<td>@if($formulario === 'diagnostico' && $loop->index === 1)<span class="diagnosis-reason-pill">{{ $valor }}</span>@elseif(($formulario === 'diagnostico' && $loop->index >= 2) || ($titulo === 'Semanas del programa' && $loop->index === 3) || ($titulo === 'Programa de Acción Tutorial' && $loop->index === 2) || ($titulo === 'Desempeño de grupos' && $loop->index === 4) || ($formulario === 'canalizacion' && $loop->index === 3))<div class="rich-text-output">{!! $valor !== '' ? $valor : '—' !!}</div>@else{{ $valor !== '' ? $valor : '—' }}@endif</td>@endforeach</tr>@empty<tr><td colspan="{{ count($columnas) }}" class="ui-empty-state"><strong>No hay registros.</strong>Los registros de seguimiento aparecerán aquí.</td></tr>@endforelse</tbody>
    </table></x-ui.list-panel></div>
@endsection

@push('styles')
<style>
.credit-batch-panel{margin-top:8px;padding:18px;border:1px solid #d9e4ef;border-radius:12px;background:#f8fbfe}
.credit-batch-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:18px;margin-bottom:13px}
.credit-batch-heading h3{margin:0;color:#163653;font-size:16px;font-weight:750}
.credit-batch-heading p{margin:4px 0 0;color:#62788e;font-size:13px}
.credit-batch-tools{display:flex;flex:0 0 auto;gap:8px}
.credit-batch-tool{min-height:35px;padding:6px 11px;border:1px solid #c8d8e7;border-radius:8px;background:#fff;color:#174c79;font-size:12px;font-weight:700;cursor:pointer}
.credit-batch-tool:hover:not(:disabled){border-color:#185b91;background:#eff6fc}
.credit-batch-tool:disabled{opacity:.48;cursor:not-allowed}
.credit-batch-empty{display:flex;align-items:center;gap:10px;min-height:70px;padding:16px;border:1px dashed #cbd9e7;border-radius:9px;background:#fff;color:#61788e;font-size:13px}
.credit-batch-empty[hidden]{display:none!important}
.credit-batch-empty i{color:#4276a1;font-size:20px}
.credit-batch-roster[hidden]{display:none!important}
.credit-batch-roster{max-height:340px;overflow-y:auto;border:1px solid #d7e2ed;border-radius:9px;background:#fff}
.credit-batch-student{display:grid;grid-template-columns:minmax(0,1fr) auto auto;align-items:center;gap:18px;min-height:62px;padding:10px 14px;border-bottom:1px solid #e9eef3}
.credit-batch-student:last-child{border-bottom:0}
.credit-batch-identity{display:flex;min-width:0;flex-direction:column;gap:3px}
.credit-batch-identity strong{overflow:hidden;color:#1c3854;font-size:13px;font-weight:700;text-overflow:ellipsis;white-space:nowrap}
.credit-batch-identity small{color:#73869a;font-size:11px}
.credit-batch-exclude{display:inline-flex;align-items:center;gap:6px;margin:0;color:#526b82;font-size:12px;cursor:pointer}
.credit-batch-exclude input{width:15px;height:15px;margin:0;accent-color:#15558f}
.credit-batch-status{display:inline-flex;justify-content:center;min-width:100px;padding:5px 9px;border-radius:999px;background:#e9f1f8;color:#44627e;font-size:11px;font-weight:700;text-align:center}
.credit-batch-status.is-done{background:#e7f4eb;color:#237346}
.credit-batch-summary{margin:12px 0 0;color:#335774;font-size:12px;font-weight:650}
.credit-batch-submit{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-top:15px}
.credit-batch-submit small{color:#6a7f93;font-size:12px}
.credit-batch-submit .btn{min-height:42px;padding:9px 16px;font-weight:700}
.diagnosis-form-card .ui-form-intro{max-width:680px}
.diagnosis-step{padding:18px 0 4px;border-bottom:1px solid #e7edf3}
.diagnosis-step:first-child{padding-top:6px}
.diagnosis-step:last-of-type{border-bottom:0}
.diagnosis-step-heading{display:flex;align-items:center;gap:12px;margin-bottom:16px}
.diagnosis-step-heading>span{display:grid;place-items:center;flex:0 0 36px;width:36px;height:36px;border-radius:11px;background:#e8f2fb;color:#15558f;font-size:12px;font-weight:800}
.diagnosis-step-heading h3{margin:0;color:#173b5d;font-size:15px;font-weight:750}
.diagnosis-step-heading h3 small{margin-left:6px;color:#73869a;font-size:11px;font-weight:600}
.diagnosis-step-heading p{margin:3px 0 0;color:#718397;font-size:12px}
.diagnosis-form .form-row{align-items:end}
.diagnosis-form .form-group{margin-bottom:14px}
.diagnosis-form .form-control{min-height:44px}
.diagnosis-form textarea.form-control{min-height:78px;padding-top:10px;resize:vertical}
.diagnosis-form .form-text{font-size:11px}
.diagnosis-form-actions{display:flex;justify-content:flex-end;margin-top:16px}
.diagnosis-form-actions .btn{min-height:44px;padding:10px 18px}
.diagnosis-reason-pill{display:inline-flex;align-items:center;padding:5px 10px;border-radius:999px;background:#e8f2fb;color:#174b76;font-size:12px;font-weight:700}
.program-rich-text{min-width:240px;max-width:720px;overflow-wrap:anywhere;line-height:1.5}.program-rich-text p,.program-rich-text div{margin:0 0 .45rem}.program-rich-text ul,.program-rich-text ol{margin:.35rem 0;padding-left:1.4rem}.program-rich-text blockquote{margin:.4rem 0;padding:.35rem .75rem;border-left:3px solid #8baac5;color:#526c84}
.diagnosis-table{table-layout:fixed}
.diagnosis-table th:first-child{width:20%}
.diagnosis-table th:nth-child(2){width:13%}
.diagnosis-table th:nth-child(3){width:18%}
.diagnosis-table th:nth-child(4){width:19%}
.diagnosis-table th:nth-child(5){width:30%}
.diagnosis-table td{overflow-wrap:anywhere}
@media(max-width:700px){.credit-batch-heading{flex-direction:column}.credit-batch-tools{width:100%}.credit-batch-tool{flex:1}.credit-batch-student{grid-template-columns:minmax(0,1fr) auto;gap:10px}.credit-batch-status{grid-column:2;grid-row:1;min-width:0}.credit-batch-exclude{grid-column:2;grid-row:2;justify-self:end}.credit-batch-submit{align-items:stretch;flex-direction:column}.credit-batch-submit .btn{width:100%}}
@media(max-width:700px){.diagnosis-step{padding:15px 0 2px}.diagnosis-step-heading{align-items:flex-start}.diagnosis-form-actions .btn{width:100%}.diagnosis-table{min-width:760px}}
</style>
@endpush
