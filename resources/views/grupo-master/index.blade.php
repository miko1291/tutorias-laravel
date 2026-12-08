@extends('layouts.app')
@php
    $titulo = $model->carrera->nombre.' · '.$model->semestre->nombre.' · '.$model->grupoLetra->letra_key;
    $hayFiltros = collect($filtros)->contains(fn ($valor) => $valor !== '');
@endphp
@section('title', $titulo)
@section('content')
<div class="ui-resource-page grupo-master-view">
    <x-ui.page-header eyebrow="Gestión tutorial" :title="'Grupo '.$model->grupoLetra->letra_key" :description="$model->carrera->nombre.' · '.$model->semestre->nombre">
        <a class="btn btn-outline-primary" href="{{ url(auth()->user()->hasRole('admin') ? '/admin/groups' : '/select-grupo/index') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Volver a grupos</a>
        @if(auth()->user()->hasRole('admin'))
            <a class="btn btn-primary" href="{{ route('alumno.importar', ['id_grupo' => $model->id]) }}"><i class="fas fa-file-excel" aria-hidden="true"></i> Importar alumnos</a>
        @endif
        <button type="button" class="btn btn-outline-primary" onclick="window.print()"><i class="fas fa-print" aria-hidden="true"></i> Imprimir lista</button>
    </x-ui.page-header>
    <dl class="ui-summary-grid">
        <div class="ui-summary-item"><dt>Periodo escolar</dt><dd>{{ $model->periodo->nombre }}</dd></div>
        <div class="ui-summary-item"><dt>Tutor del grupo</dt><dd>{{ $model->tutor ? $model->tutor->nombre.' '.$model->tutor->apellido : 'Sin asignar' }}</dd></div>
        <div class="ui-summary-item"><dt>Semestre y grupo</dt><dd>{{ $model->semestre->nombre }} · {{ $model->grupoLetra->letra_key }}</dd></div>
    </dl>
    @if ($model->id_tutor == null)
        <div class="alert alert-warning" role="alert"><strong>Este grupo aún no tiene tutor.</strong> Asigna un tutor desde la administración de grupos.</div>
    @endif
    @if (session('err'))
        <div class="alert alert-danger" role="alert">{{ session('err') }}</div>
    @endif
    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    <section class="group-print-sheet" aria-label="Formato imprimible de asistencia">
        <header class="group-print-heading">
            <img src="{{ $portalBrandLogo ?? asset('images/logoitsva.png') }}" alt="Logo institucional">
            <div><p>Instituto Tecnológico Superior de Valladolid · Programa Institucional de Tutorías</p><h1>Lista de asistencia</h1><span>Control de asistencia y seguimiento del grupo</span></div>
        </header>
        <dl class="group-print-meta">
            <div><dt>Periodo escolar</dt><dd>{{ $model->periodo?->nombre ?? 'No asignado' }}</dd></div>
            <div><dt>Carrera</dt><dd>{{ $model->carrera?->nombre ?? '—' }}</dd></div>
            <div><dt>Semestre</dt><dd>{{ $model->semestre?->nombre ?? '—' }}</dd></div>
            <div><dt>Grupo</dt><dd>{{ $model->grupoLetra?->letra_key ?? '—' }}</dd></div>
            <div><dt>Tutor</dt><dd>{{ $model->tutor ? $model->tutor->nombre.' '.$model->tutor->apellido : 'Sin asignar' }}</dd></div>
        </dl>
        <table class="group-print-roster">
            <colgroup>
                <col class="print-col-number"><col class="print-col-grade"><col class="print-col-enrollment"><col class="print-col-name"><col class="print-col-email">
                @for($sesion = 1; $sesion <= 12; $sesion++)<col class="print-col-attendance">@endfor
                <col class="print-col-notes">
            </colgroup>
            <thead>
                <tr><th rowspan="2">No.</th><th rowspan="2">Calif.</th><th rowspan="2">Matrícula</th><th rowspan="2">Nombre del alumno</th><th rowspan="2">Correo electrónico</th><th colspan="12">Asistencia</th><th rowspan="2">Observaciones</th></tr>
                <tr>@for($sesion = 1; $sesion <= 12; $sesion++)<th>{{ $sesion }}</th>@endfor</tr>
            </thead>
            <tbody>
                @forelse($alumnosImpresion as $alumno)
                    <tr><td>{{ $loop->iteration }}</td><td></td><td>{{ $alumno->matricula }}</td><td>{{ $alumno->apellidop }} {{ $alumno->apellidom }} {{ $alumno->nombres }}</td><td>{{ $alumno->correo }}</td>@for($sesion = 1; $sesion <= 12; $sesion++)<td></td>@endfor<td></td></tr>
                @empty
                    <tr><td colspan="18" class="group-print-empty">No hay alumnos asignados a este grupo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    <div class="ui-group-toolbar">
        <div class="ui-form-actions ml-auto">
            <a class="btn btn-outline-primary js-open-diagnosis-modal" data-clear-student="true" href="{{ url('/diagnostico/index') }}"><i class="fas fa-notes-medical" aria-hidden="true"></i> Registrar diagnóstico</a>
            <a class="btn btn-outline-primary" href="{{ url('/canalizacion/index') }}">Canalizaciones</a>
            <form method="get" action="{{ url('/grupo-master/index') }}" id="studentFilterForm" class="m-0" aria-label="Filtros del directorio"></form>
            @if($hayFiltros)<a href="{{ url('/grupo-master/index') }}" class="btn btn-outline-secondary">Limpiar filtros</a>@endif
            @if(auth()->user()->hasAnyRole(['admin', 'tutor']))
                <a class="btn btn-primary" href="{{ url('/alumno/create/'.$model->id) }}"><i class="fas fa-user-plus" aria-hidden="true"></i> Añadir alumno</a>
            @endif
        </div>
    </div>
    <x-ui.list-panel title="Alumnos del grupo" :paginator="$alumnos">
        <div class="table-responsive grupo-master-table-wrap">
        <table class="table ui-table grupo-master-student-table" id="frontend-grid-alumnos">
            <thead>
                <tr><th scope="col">#</th><th scope="col">Matrícula</th><th scope="col">Apellido paterno</th><th scope="col">Apellido materno</th><th scope="col">Nombres</th><th scope="col">Género</th><th scope="col">Canalización</th><th scope="col" class="text-right">Acciones</th></tr>
                <tr class="grupo-master-filter-row">
                    <th></th>
                    @foreach(['matricula' => 'Buscar matrícula', 'apellidop' => 'Buscar', 'apellidom' => 'Buscar', 'nombres' => 'Buscar'] as $campo => $placeholder)
                        <th><input form="studentFilterForm" aria-label="{{ $placeholder }} {{ $campo }}" type="search" class="form-control" name="{{ $campo }}" value="{{ $filtros[$campo] }}" placeholder="{{ $placeholder }}"></th>
                    @endforeach
                    <th><select form="studentFilterForm" aria-label="Filtrar por género" class="form-control" name="genero"><option value="">Todos</option><option value="0" @selected($filtros['genero'] === '0')>Masculino</option><option value="1" @selected($filtros['genero'] === '1')>Femenino</option></select></th>
                    <th></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($alumnos as $alumno)
                    @php($respuestasAlumno = $alumno->latestExpediente?->getRespuestas() ?? [])
                    @php($saludAlumno = array_intersect_key($respuestasAlumno, array_flip(['tipo_sangre', 'campo_022', 'enfermedad', 'enfermedades', 'infecciosas', 'alergia_medicamentos', 'cirugias', 'seguro', 'contacto_accidente', 'campo_025', 'campo_026', 'campo_027'])))
                    @php($saludAlumno['observaciones_tutor'] = $alumno->observaciones_salud)
                    <tr>
                        <td>{{ $alumnos->firstItem() + $loop->index }}</td>
                        <td><strong>{{ $alumno->matricula }}</strong></td>
                        <td>{{ $alumno->apellidop }}</td><td>{{ $alumno->apellidom }}</td><td><a class="grupo-master-student-name" href="{{ url('/alumno/ficha/'.$alumno->id) }}">{{ $alumno->nombres }}</a></td>
                        <td>{{ $alumno->genero != 0 ? 'Femenino' : 'Masculino' }}</td>
                        @php($canalizacionActual = $canalizacionesPorAlumno->get($alumno->id))
                        <td><span class="grupo-master-channeling-status {{ $canalizacionActual && (int) $canalizacionActual->estatus === 1 ? 'is-channelled' : 'is-not-channelled' }}"><i class="bi {{ $canalizacionActual && (int) $canalizacionActual->estatus === 1 ? 'bi-check-circle-fill' : 'bi-dash-circle' }}" aria-hidden="true"></i>{{ $canalizacionActual && (int) $canalizacionActual->estatus === 1 ? 'Canalizado' : 'No canalizado' }}</span></td>
                        <td><div class="ui-inline-actions grupo-master-row-actions" aria-label="Acciones para {{ $alumno->nombre_completo }}">
                            <button type="button" class="btn js-open-channeling grupo-master-action-channel" data-student-id="{{ $alumno->id }}" data-student-name="{{ $alumno->nombre_completo }}" data-student-enrollment="{{ $alumno->matricula }}" aria-label="Canalizar a {{ $alumno->nombre_completo }}" title="Canalizar alumno"><i class="fas fa-share-square" aria-hidden="true"></i></button>
                            <button type="button" class="btn grupo-master-action-icon grupo-master-action-diagnosis js-open-diagnosis-modal" data-student-id="{{ $alumno->id }}" data-student-name="{{ $alumno->nombre_completo }}" data-student-enrollment="{{ $alumno->matricula }}" aria-label="Registrar diagnóstico de {{ $alumno->nombre_completo }}" title="Registrar diagnóstico"><i class="fas fa-notes-medical" aria-hidden="true"></i></button>
                            <button type="button" class="btn grupo-master-action-icon js-open-student-profile" data-student-id="{{ $alumno->id }}" data-student-name="{{ $alumno->nombre_completo }}" data-student-enrollment="{{ $alumno->matricula }}" data-student-email="{{ $alumno->correo }}" data-student-phone="{{ $alumno->telefono }}" data-student-birthdate="{{ $alumno->fecha_nac }}" data-student-city="{{ $alumno->ciudad }}" data-student-gender="{{ $alumno->genero != 0 ? 'Femenino' : 'Masculino' }}" data-student-health="{{ json_encode($saludAlumno, JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_TAG|JSON_HEX_AMP) }}" data-student-record-url="{{ url('/alumno/ficha/'.$alumno->id) }}" aria-label="Ver perfil de {{ $alumno->nombre_completo }}" title="Ver perfil"><i class="fas fa-user" aria-hidden="true"></i></button>
                            <a href="{{ url('/alumno/ficha/'.$alumno->id) }}" class="btn grupo-master-action-icon" aria-label="Ver expediente de {{ $alumno->nombre_completo }}" title="Ver expediente"><i class="fas fa-file-alt" aria-hidden="true"></i></a>
                            <a href="{{ url('/alumno/update/'.$alumno->id) }}" class="btn grupo-master-action-icon" aria-label="Editar {{ $alumno->nombre_completo }}" title="Editar alumno"><i class="fas fa-pen" aria-hidden="true"></i></a>
                            <form method="post" action="{{ url('/alumno/delete/'.$alumno->id) }}" class="m-0" onsubmit="return confirm('¿Retirar a este alumno del grupo? Su expediente se conservará.');">@csrf<button class="btn grupo-master-action-icon grupo-master-action-remove" type="submit" aria-label="Retirar a {{ $alumno->nombre_completo }}" title="Retirar del grupo"><i class="fas fa-user-minus" aria-hidden="true"></i></button></form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="ui-empty-state"><strong>{{ $hayFiltros ? 'No se encontraron alumnos' : 'Aún no hay alumnos asignados a este grupo.' }}</strong>{{ $hayFiltros ? 'Prueba con otros datos o limpia los filtros para volver al listado.' : 'Los alumnos asignados aparecerán en este directorio.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </x-ui.list-panel>
</div>

<dialog class="channeling-dialog" id="channelingDialog" aria-labelledby="channelingDialogTitle">
    <form method="post" action="{{ url('/canalizacion/guardar') }}" class="channeling-form" id="channelingForm">
        @csrf
        <input type="hidden" name="id_alumno" id="channelingStudentId" value="{{ old('id_alumno') }}">
        <input type="hidden" name="_modal" value="canalizacion">
        <header class="channeling-dialog-header">
            <div class="channeling-dialog-icon"><i class="fas fa-share-alt" aria-hidden="true"></i></div>
            <div><span class="channeling-eyebrow">Acompañamiento tutorial</span><h2 id="channelingDialogTitle">Canalizar alumno</h2><p>Registra el motivo y los detalles para dar seguimiento.</p></div>
            <button type="button" class="channeling-close" data-close-channeling aria-label="Cerrar ventana"><i class="fas fa-times" aria-hidden="true"></i></button>
        </header>
        <div class="channeling-dialog-body">
            @if($errors->any())
                <div class="alert alert-danger" role="alert">Revisa los datos del formulario. {{ $errors->first() }}</div>
            @endif
            <div class="channeling-student-summary"><i class="fas fa-user-graduate" aria-hidden="true"></i><div><span>Alumno seleccionado</span><strong id="channelingStudentName">Selecciona un alumno</strong><small id="channelingStudentEnrollment"></small></div></div>
            <div class="form-group">
                <label for="channelingStatus">Estado de canalización</label>
                <select class="form-control" name="estatus" id="channelingStatus" required>
                    <option value="1" @selected(old('estatus', '1') == '1')>Canalizado</option>
                    <option value="0" @selected(old('estatus') === '0')>No canalizado</option>
                </select>
            </div>
            <div class="form-group">
                <label for="channelingSubject">Asunto</label>
                <input class="form-control" type="text" name="asunto" id="channelingSubject" maxlength="255" value="{{ old('asunto') }}" placeholder="Ej. Apoyo académico" required>
            </div>
            <div class="form-group mb-0">
                <label for="channelingBody">Descripción y seguimiento</label>
                <x-rich-text-editor id="channelingBody" name="cuerpo" label="Descripción y seguimiento" :value="old('cuerpo')" :required="true" rows="5" maxlength="20000" placeholder="Describe la situación y el seguimiento que necesita el alumno." />
            </div>
        </div>
        <footer class="channeling-dialog-footer"><button type="button" class="btn btn-outline-secondary" data-close-channeling>Cancelar</button><button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane" aria-hidden="true"></i> Guardar canalización</button></footer>
    </form>
</dialog>

<dialog class="channeling-dialog diagnosis-dialog" id="diagnosisDialog" aria-labelledby="diagnosisDialogTitle">
    <form method="post" action="{{ url('/diagnostico/guardar') }}" class="channeling-form" id="diagnosisForm">
        @csrf
        <input type="hidden" name="_modal" value="diagnostico">
        <header class="channeling-dialog-header">
            <div class="channeling-dialog-icon"><i class="fas fa-notes-medical" aria-hidden="true"></i></div>
            <div><span class="channeling-eyebrow">Seguimiento tutorial</span><h2 id="diagnosisDialogTitle">Registrar diagnóstico</h2><p>Documenta el motivo académico y los apoyos que pueden ayudar al estudiante.</p></div>
            <button type="button" class="channeling-close" data-close-diagnosis aria-label="Cerrar ventana"><i class="fas fa-times" aria-hidden="true"></i></button>
        </header>
        <div class="channeling-dialog-body diagnosis-dialog-body">
            @if($errors->any())<div class="alert alert-danger" role="alert">Revisa los datos del diagnóstico. {{ $errors->first() }}</div>@endif
            <div class="channeling-student-summary"><i class="fas fa-user-graduate" aria-hidden="true"></i><div><span>Alumno seleccionado</span><strong id="diagnosisStudentName">Selecciona un alumno</strong><small id="diagnosisStudentEnrollment">{{ $model->nombre }}</small></div></div>
            <div class="form-group"><label for="diagnosisStudentSelect">Alumno</label><select class="form-control" name="id_alumno" id="diagnosisStudentSelect" required><option value="">Selecciona un alumno</option>@foreach($alumnos as $alumno)<option value="{{ $alumno->id }}" data-name="{{ $alumno->nombre_completo }}" data-enrollment="{{ $alumno->matricula }}" @selected((string) old('id_alumno') === (string) $alumno->id)>{{ $alumno->apellidop }} {{ $alumno->apellidom }} {{ $alumno->nombres }} · {{ $alumno->matricula }}</option>@endforeach</select>@error('id_alumno')<small class="text-danger">{{ $message }}</small>@enderror</div>
            <div class="form-group"><label for="diagnosisReason">Motivo</label><select class="form-control" name="motivo" id="diagnosisReason" required>@foreach([1=>'Repetición',2=>'Atrasada',3=>'Especial',4=>'Global'] as $key=>$value)<option value="{{ $key }}" @selected((string) old('motivo', 1) === (string) $key)>{{ $value }}</option>@endforeach</select>@error('motivo')<small class="text-danger">{{ $message }}</small>@enderror</div>
            <div class="form-group"><label id="diagnosisSubjects-label" for="diagnosisSubjects">Asignaturas relacionadas</label><x-rich-text-editor id="diagnosisSubjects" name="asignaturas" label="Asignaturas relacionadas" :value="old('asignaturas')" :required="true" rows="3" maxlength="5000" placeholder="Ej. Matemáticas, Física" /><small class="form-text text-muted">Escribe las materias relacionadas con el motivo.</small>@error('asignaturas')<small class="text-danger">{{ $message }}</small>@enderror</div>
            <div class="diagnosis-extra-heading"><strong>Información adicional</strong><span>Opcional</span></div>
            <div class="form-group"><label id="diagnosisOther-label" for="diagnosisOther">Contexto adicional</label><x-rich-text-editor id="diagnosisOther" name="otro" label="Contexto adicional" :value="old('otro')" :required="false" rows="3" maxlength="5000" placeholder="Información importante para comprender la situación" /></div>
            <div class="form-group mb-0"><label id="diagnosisSpecify-label" for="diagnosisSpecify">Seguimiento sugerido</label><x-rich-text-editor id="diagnosisSpecify" name="especifique" label="Seguimiento sugerido" :value="old('especifique')" :required="false" rows="3" maxlength="5000" placeholder="Acuerdos, apoyos o próximos pasos" /></div>
        </div>
        <footer class="channeling-dialog-footer"><button type="button" class="btn btn-outline-secondary" data-close-diagnosis>Cancelar</button><button type="submit" class="btn btn-primary"><i class="fas fa-save" aria-hidden="true"></i> Guardar diagnóstico</button></footer>
    </form>
</dialog>

<dialog class="student-profile-dialog" id="studentProfileDialog" aria-labelledby="studentProfileTitle">
    <div class="student-profile-modal">
        <header class="student-profile-modal-header">
            <div class="grupo-student-modal-avatar" id="studentProfileAvatar" aria-hidden="true">A</div>
            <div class="student-profile-heading"><span class="channeling-eyebrow">Perfil del estudiante</span><h2 id="studentProfileTitle">Datos del alumno</h2><p id="studentProfileSubheading"></p></div>
            <button type="button" class="channeling-close" data-close-student-profile aria-label="Cerrar perfil"><i class="fas fa-times" aria-hidden="true"></i></button>
        </header>
        <div class="student-profile-modal-body">
            <section class="student-profile-detail-card" aria-labelledby="studentProfileAcademicTitle">
                <h3 id="studentProfileAcademicTitle"><i class="fas fa-graduation-cap" aria-hidden="true"></i> Información académica</h3>
                <dl class="student-profile-details">
                    <div><dt>Matrícula</dt><dd id="studentProfileEnrollment">—</dd></div>
                    <div><dt>Género</dt><dd id="studentProfileGender">—</dd></div>
                    <div><dt>Carrera</dt><dd>{{ $model->carrera->nombre }}</dd></div>
                    <div><dt>Semestre</dt><dd>{{ $model->semestre->nombre }}</dd></div>
                    <div><dt>Grupo</dt><dd>{{ $model->grupoLetra->letra_key }}</dd></div>
                    <div><dt>Periodo escolar</dt><dd>{{ $model->periodo->nombre }}</dd></div>
                </dl>
            </section>
            <section class="student-profile-detail-card" aria-labelledby="studentProfileContactTitle">
                <h3 id="studentProfileContactTitle"><i class="fas fa-address-card" aria-hidden="true"></i> Datos personales y contacto</h3>
                <dl class="student-profile-details">
                    <div><dt>Correo electrónico</dt><dd id="studentProfileEmail">Sin registrar</dd></div>
                    <div><dt>Teléfono</dt><dd id="studentProfilePhone">Sin registrar</dd></div>
                    <div><dt>Fecha de nacimiento</dt><dd id="studentProfileBirthdate">Sin registrar</dd></div>
                    <div><dt>Ciudad o localidad</dt><dd id="studentProfileCity">Sin registrar</dd></div>
                </dl>
            </section>
            <section class="student-profile-detail-card student-profile-health-card" aria-labelledby="studentProfileHealthTitle">
                <h3 id="studentProfileHealthTitle"><i class="fas fa-heartbeat" aria-hidden="true"></i> Salud y contacto de emergencia</h3>
                <dl class="student-profile-details">
                    <div><dt>Grupo sanguíneo</dt><dd id="studentProfileBlood">—</dd></div>
                    <div><dt>Padecimientos</dt><dd id="studentProfileConditions">—</dd></div>
                    <div><dt>Alergias</dt><dd id="studentProfileAllergies">—</dd></div>
                    <div><dt>Contacto de emergencia</dt><dd id="studentProfileEmergencyName">—</dd></div>
                    <div><dt>Parentesco</dt><dd id="studentProfileEmergencyRelation">—</dd></div>
                    <div><dt>Teléfono de emergencia</dt><dd id="studentProfileEmergencyPhone">—</dd></div>
                    <div><dt>Observaciones tutoriales</dt><dd id="studentProfileHealthNotes">—</dd></div>
                </dl>
            </section>
        </div>
        <footer class="student-profile-modal-footer"><button type="button" class="btn btn-outline-secondary" data-close-student-profile>Cerrar</button><a href="#" class="btn btn-primary" id="studentProfileExpediente"><i class="fas fa-file-alt" aria-hidden="true"></i> Ver expediente</a></footer>
    </div>
</dialog>
@endsection
@push('scripts')
<script>
(() => {
    const form = document.getElementById('studentFilterForm');
    if (!form) return;
    const controls = [...document.querySelectorAll('[form="studentFilterForm"]')];
    let timer;
    const submitFilters = () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(() => form.requestSubmit(), 350);
    };
    controls.filter(control => control.type === 'search' || control.type === 'text').forEach(control => {
        control.addEventListener('input', submitFilters);
    });
    controls.filter(control => control.tagName === 'SELECT').forEach(control => {
        control.addEventListener('change', () => form.requestSubmit());
    });

    const dialog = document.getElementById('channelingDialog');
    const studentId = document.getElementById('channelingStudentId');
    const studentName = document.getElementById('channelingStudentName');
    const studentEnrollment = document.getElementById('channelingStudentEnrollment');
    const openDialog = button => {
        studentId.value = button.dataset.studentId;
        studentName.textContent = button.dataset.studentName;
        studentEnrollment.textContent = `Matrícula ${button.dataset.studentEnrollment}`;
        if (typeof dialog.showModal === 'function') dialog.showModal();
        else dialog.setAttribute('open', '');
    };
    document.querySelectorAll('.js-open-channeling').forEach(button => button.addEventListener('click', () => openDialog(button)));
    dialog?.querySelectorAll('[data-close-channeling]').forEach(button => button.addEventListener('click', () => dialog.close()));
    dialog?.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });

    const diagnosisDialog = document.getElementById('diagnosisDialog');
    const diagnosisStudentSelect = document.getElementById('diagnosisStudentSelect');
    const diagnosisGroupName = @json($model->nombre);
    const updateDiagnosisStudent = () => {
        const selected = diagnosisStudentSelect?.selectedOptions[0];
        document.getElementById('diagnosisStudentName').textContent = selected?.dataset.name || 'Selecciona un alumno';
        document.getElementById('diagnosisStudentEnrollment').textContent = selected?.dataset.enrollment ? `Matrícula ${selected.dataset.enrollment} · ${diagnosisGroupName}` : diagnosisGroupName;
    };
    const openDiagnosis = button => {
        if (button?.dataset.studentId) diagnosisStudentSelect.value = button.dataset.studentId;
        else if (button?.dataset.clearStudent === 'true') diagnosisStudentSelect.value = '';
        updateDiagnosisStudent();
        if (typeof diagnosisDialog.showModal === 'function') diagnosisDialog.showModal();
        else diagnosisDialog.setAttribute('open', '');
    };
    document.querySelectorAll('.js-open-diagnosis-modal').forEach(button => button.addEventListener('click', event => {
        if (button.tagName === 'A') event.preventDefault();
        openDiagnosis(button);
    }));
    diagnosisStudentSelect?.addEventListener('change', updateDiagnosisStudent);
    diagnosisDialog?.querySelectorAll('[data-close-diagnosis]').forEach(button => button.addEventListener('click', () => diagnosisDialog.close()));
    diagnosisDialog?.addEventListener('click', event => { if (event.target === diagnosisDialog) diagnosisDialog.close(); });

    const profileDialog = document.getElementById('studentProfileDialog');
    const profileField = id => document.getElementById(id);
    const setProfileValue = (id, value) => { profileField(id).textContent = value?.trim() || 'Sin registrar'; };
    const openProfile = button => {
        const name = button.dataset.studentName || 'Alumno';
        profileField('studentProfileTitle').textContent = name;
        profileField('studentProfileAvatar').textContent = Array.from(name.trim())[0]?.toLocaleUpperCase('es-MX') || 'A';
        profileField('studentProfileSubheading').textContent = `Matrícula ${button.dataset.studentEnrollment} · ${button.dataset.studentGender}`;
        setProfileValue('studentProfileEnrollment', button.dataset.studentEnrollment);
        setProfileValue('studentProfileGender', button.dataset.studentGender);
        setProfileValue('studentProfileEmail', button.dataset.studentEmail);
        setProfileValue('studentProfilePhone', button.dataset.studentPhone);
        setProfileValue('studentProfileBirthdate', button.dataset.studentBirthdate);
        setProfileValue('studentProfileCity', button.dataset.studentCity);
        let health = {};
        try { health = JSON.parse(button.dataset.studentHealth || '{}'); } catch (_) { health = {}; }
        const joined = (...values) => values.flat().filter(value => value !== null && value !== undefined && String(value).trim() !== '').join(' · ');
        setProfileValue('studentProfileBlood', joined(health.campo_022, health.tipo_sangre));
        setProfileValue('studentProfileConditions', joined(health.enfermedad, health.enfermedades, health.infecciosas));
        setProfileValue('studentProfileAllergies', joined(health.alergia_medicamentos));
        setProfileValue('studentProfileEmergencyName', joined(health.campo_026, health.contacto_accidente));
        setProfileValue('studentProfileEmergencyRelation', joined(health.campo_025));
        setProfileValue('studentProfileEmergencyPhone', joined(health.campo_027));
        setProfileValue('studentProfileHealthNotes', joined(health.observaciones_tutor));
        profileField('studentProfileExpediente').href = button.dataset.studentRecordUrl;
        if (typeof profileDialog.showModal === 'function') profileDialog.showModal();
        else profileDialog.setAttribute('open', '');
    };
    document.querySelectorAll('.js-open-student-profile').forEach(button => button.addEventListener('click', () => openProfile(button)));
    profileDialog?.querySelectorAll('[data-close-student-profile]').forEach(button => button.addEventListener('click', () => profileDialog.close()));
    profileDialog?.addEventListener('click', event => { if (event.target === profileDialog) profileDialog.close(); });

    const previousStudentId = @json(old('id_alumno'));
    const previousModal = @json(old('_modal'));
    if (previousStudentId && dialog && previousModal === 'canalizacion' && @json($errors->any())) {
        const previousButton = [...document.querySelectorAll('.js-open-channeling')].find(button => button.dataset.studentId === String(previousStudentId));
        if (previousButton) openDialog(previousButton);
    }
    if (previousStudentId && diagnosisDialog && previousModal === 'diagnostico' && @json($errors->any())) {
        const previousButton = [...document.querySelectorAll('.js-open-diagnosis-modal[data-student-id]')].find(button => button.dataset.studentId === String(previousStudentId));
        openDiagnosis(previousButton || { dataset: { studentId: String(previousStudentId) } });
    }
})();
</script>
@endpush
@push('styles')
<style>
.grupo-master-view .grupo-master-table-wrap{overflow-x:auto}
.grupo-master-view .grupo-master-student-table{min-width:920px}
.grupo-master-view .grupo-master-filter-row th{padding:8px 6px;background:#f5f8fb;vertical-align:top}
.grupo-master-view .grupo-master-filter-row .form-control{min-width:90px;height:34px;padding:5px 8px;font-size:.78rem;font-weight:400;text-transform:none}
.grupo-master-view .grupo-master-channeling-status{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;font-size:.78rem;font-weight:700;white-space:nowrap}
.grupo-master-view .grupo-master-channeling-status.is-channelled{background:#e4f4eb;color:#167347}
.grupo-master-view .grupo-master-channeling-status.is-not-channelled{background:#f0f3f6;color:#67798a}
.grupo-master-view .grupo-master-student-table th:last-child,.grupo-master-view .grupo-master-student-table td:last-child{width:270px;text-align:right;white-space:nowrap}
.grupo-master-view .grupo-master-table-wrap .grupo-master-student-table{border:1px solid #cbd8e5;border-collapse:separate;border-spacing:0;border-radius:9px;overflow:hidden}
.grupo-master-view .grupo-master-table-wrap .grupo-master-student-table thead th{background:#edf3f9;border-right:1px solid #d6e0ea;border-bottom:1px solid #cbd8e5;color:#526b82}
.grupo-master-view .grupo-master-table-wrap .grupo-master-student-table thead th:last-child{border-right:0}
.grupo-master-view .grupo-master-table-wrap .grupo-master-student-table tbody td{border-right:1px solid #e0e7ef;border-bottom:1px solid #dce4ec;vertical-align:middle}
.grupo-master-view .grupo-master-table-wrap .grupo-master-student-table tbody td:last-child{border-right:0}
.grupo-master-view .grupo-master-table-wrap .grupo-master-student-table tbody tr:nth-child(even) td{background:#f8fafc}
.grupo-master-view .grupo-master-table-wrap .grupo-master-student-table tbody tr:hover td{background:#edf5fc}
.grupo-master-view .grupo-master-table-wrap .grupo-master-student-table tbody tr:last-child td{border-bottom:0}
.grupo-master-view .grupo-master-table-wrap .grupo-master-student-table .grupo-master-filter-row th{background:#f5f8fb;border-right:1px solid #dce5ee;border-bottom:1px solid #cbd8e5}
.grupo-master-view .grupo-master-table-wrap .grupo-master-student-table .grupo-master-filter-row th:last-child{border-right:0}
.grupo-master-view .grupo-master-row-actions{justify-content:flex-end;gap:7px}
.grupo-master-view .grupo-master-student-name{color:inherit;text-decoration:underline;text-decoration-color:#b7c9da;text-underline-offset:3px}
.grupo-master-view .grupo-master-action-remove{color:#a74646;border-color:#ecd2d2;background:#fff7f7}
.pit-app-shell .ui-resource-page.grupo-master-view .grupo-master-student-table .grupo-master-row-actions .btn{display:inline-grid;place-items:center;width:38px;min-width:38px;height:38px;min-height:38px;padding:0;border-radius:10px;font-size:.95rem;transition:background-color .16s ease,border-color .16s ease,color .16s ease,transform .16s ease}
.grupo-master-view .grupo-master-row-actions .btn:hover{transform:translateY(-1px)}
.grupo-master-view .grupo-master-action-channel{border:1px solid #0d426d;background:#0d426d;color:#fff}
.grupo-master-view .grupo-master-action-channel:hover,.grupo-master-view .grupo-master-action-channel:focus{border-color:#082f50;background:#082f50;color:#fff}
.grupo-master-view .grupo-master-action-icon{border:1px solid #d4e1ed;background:#f3f7fb;color:#315a7d}
.grupo-master-view .grupo-master-action-icon:hover,.grupo-master-view .grupo-master-action-icon:focus{border-color:#9db9d3;background:#e5eff8;color:#0d426d}
.grupo-master-view .grupo-master-action-diagnosis{border-color:#bdd4e8;background:#edf5fc;color:#15558f}
.grupo-master-view .grupo-master-action-diagnosis:hover,.grupo-master-view .grupo-master-action-diagnosis:focus{border-color:#83add0;background:#dcecf9;color:#0d426d}
.group-print-sheet{display:none}
.channeling-dialog{width:min(680px,calc(100vw - 32px));height:min(820px,calc(100vh - 48px));height:min(820px,calc(100dvh - 48px));max-width:none;max-height:min(820px,calc(100vh - 48px));max-height:min(820px,calc(100dvh - 48px));overflow:hidden;padding:0;border:1px solid #d8e3ef;border-radius:18px;color:#12385d;background:#fff;box-shadow:0 24px 80px rgba(8,38,67,.28)}
.channeling-dialog::backdrop{background:rgba(8,29,51,.68)}
.channeling-form{display:flex;flex-direction:column;min-height:0;max-height:inherit;margin:0}
.channeling-dialog-header{display:flex;align-items:center;gap:16px;padding:24px 26px 20px;border-bottom:1px solid #e3ebf4}
.channeling-dialog-icon{display:grid;place-items:center;flex:0 0 52px;height:52px;border-radius:15px;background:#eaf3fc;color:#17609d;font-size:1.25rem}
.channeling-dialog-header h2{margin:3px 0 4px;color:#0c3458;font-size:1.35rem;font-weight:700}
.channeling-dialog-header p{margin:0;color:#627b95;font-size:.92rem}
.channeling-eyebrow{color:#32688f;font-size:.7rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase}
.channeling-close{margin-left:auto;align-self:flex-start;width:36px;height:36px;border:0;border-radius:10px;background:#f1f5f9;color:#4e6680}
.channeling-dialog-body{min-height:0;flex:1 1 auto;overflow-y:auto;overscroll-behavior:contain;padding:22px 26px;scrollbar-width:thin;scrollbar-color:#a8bbcf #f1f5f9}
.channeling-dialog-body::-webkit-scrollbar{width:8px}
.channeling-dialog-body::-webkit-scrollbar-thumb{border:2px solid #f1f5f9;border-radius:8px;background:#a8bbcf}
.channeling-student-summary{display:flex;align-items:center;gap:14px;margin-bottom:20px;padding:15px 17px;border:1px solid #d8e7f5;border-radius:13px;background:#f4f8fc;color:#1a5c91}
.channeling-student-summary>i{font-size:1.25rem}
.channeling-student-summary span,.channeling-student-summary small{display:block;color:#688099;font-size:.78rem}
.channeling-student-summary strong{display:block;margin:2px 0;color:#12385d;font-size:1rem}
.channeling-dialog .form-group{margin-bottom:16px}
.channeling-dialog label{margin-bottom:6px;color:#173c60;font-size:.88rem;font-weight:600}
.channeling-dialog .form-control{min-height:43px;border-color:#cbd9e8;border-radius:9px;color:#173c60}
.channeling-dialog textarea.form-control{min-height:120px;resize:vertical}
.diagnosis-dialog{width:min(720px,calc(100vw - 32px))}
.diagnosis-dialog .channeling-dialog-icon{background:#e8f2fb;color:#15558f}
.diagnosis-dialog .channeling-dialog-body{padding-top:20px;padding-bottom:20px}
.diagnosis-dialog .form-group{margin-bottom:15px}
.diagnosis-dialog label{margin-bottom:6px;color:#173c60;font-size:.88rem;font-weight:650}
.diagnosis-dialog .form-control{min-height:43px;border-color:#cbd9e8;border-radius:9px;color:#173c60}
.diagnosis-dialog textarea.form-control{min-height:86px;resize:vertical}
.diagnosis-dialog .form-text{font-size:.76rem}
.diagnosis-extra-heading{display:flex;align-items:center;gap:9px;margin:4px 0 14px;padding-top:16px;border-top:1px solid #e3ebf4;color:#173c60;font-size:.9rem}
.diagnosis-extra-heading span{padding:3px 8px;border-radius:999px;background:#f1f5f9;color:#70849a;font-size:.7rem;font-weight:650}
.channeling-dialog-footer{display:flex;justify-content:flex-end;gap:10px;padding:16px 26px 22px;border-top:1px solid #e3ebf4}
@media(max-width:575.98px){.channeling-dialog{width:calc(100vw - 20px);height:calc(100vh - 20px);height:calc(100dvh - 20px);max-height:calc(100vh - 20px);max-height:calc(100dvh - 20px);border-radius:14px}.channeling-dialog-header,.channeling-dialog-body{padding-right:18px;padding-left:18px}.channeling-dialog-footer{padding-right:18px;padding-left:18px}.channeling-dialog-header{align-items:flex-start;gap:12px}.channeling-dialog-header h2{font-size:1.15rem}}
.student-profile-dialog{width:min(760px,calc(100vw - 32px));max-height:min(800px,calc(100vh - 48px));max-height:min(800px,calc(100dvh - 48px));overflow:hidden;padding:0;border:1px solid #d8e3ef;border-radius:18px;color:#12385d;background:#fff;box-shadow:0 24px 80px rgba(8,38,67,.28)}
.student-profile-dialog::backdrop{background:rgba(8,29,51,.68)}
.student-profile-modal{display:flex;max-height:inherit;flex-direction:column}
.student-profile-modal-header{display:flex;align-items:center;gap:16px;padding:24px 26px 20px;border-bottom:1px solid #e3ebf4}
.grupo-student-modal-avatar{display:grid;place-items:center;flex:0 0 54px;width:54px;height:54px;border-radius:16px;background:#eaf3fc;color:#14558a;font-size:1.35rem;font-weight:700}
.student-profile-heading{min-width:0}
.student-profile-heading h2{overflow-wrap:anywhere;margin:3px 0 4px;color:#0c3458;font-size:1.35rem;font-weight:700}
.student-profile-heading p{margin:0;color:#627b95;font-size:.9rem}
.student-profile-modal-body{display:grid;min-height:0;flex:1 1 auto;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;overflow-y:auto;padding:22px 26px;scrollbar-width:thin;scrollbar-color:#a8bbcf #f1f5f9}
.student-profile-detail-card{min-width:0;padding:18px;border:1px solid #dce7f1;border-radius:13px;background:#f9fbfd}
.student-profile-detail-card h3{display:flex;align-items:center;gap:9px;margin:0 0 14px;color:#12385d;font-size:.98rem;font-weight:700}
.student-profile-detail-card h3 i{color:#17609d}
.student-profile-details{margin:0}
.student-profile-details>div{display:grid;grid-template-columns:minmax(90px,.75fr) minmax(0,1.25fr);gap:12px;padding:10px 0;border-top:1px solid #e6edf4}
.student-profile-details>div:first-child{border-top:0}
.student-profile-details dt{margin:0;color:#70849a;font-size:.8rem;font-weight:500}
.student-profile-details dd{overflow-wrap:anywhere;margin:0;color:#183d61;font-size:.84rem;font-weight:600;text-align:right}
.student-profile-modal-footer{display:flex;justify-content:flex-end;gap:10px;padding:16px 26px 22px;border-top:1px solid #e3ebf4}
@media(max-width:680px){.student-profile-modal-body{grid-template-columns:1fr}}
@media(max-width:575.98px){.student-profile-dialog{width:calc(100vw - 20px);max-height:calc(100vh - 20px);max-height:calc(100dvh - 20px);border-radius:14px}.student-profile-modal-header,.student-profile-modal-body{padding-right:18px;padding-left:18px}.student-profile-modal-footer{padding-right:18px;padding-left:18px}.student-profile-modal-header{align-items:flex-start;gap:12px}.student-profile-heading h2{font-size:1.15rem}}
@media print{
    @page{size:A4 landscape;margin:9mm}
    html,body,.pit-app-shell{height:auto!important;margin:0!important;background:#fff!important;color:#203040!important;font-family:Arial,Helvetica,sans-serif!important}
    .navbar,.pit-navbar,.pit-home-topbar,.ui-group-toolbar,.grupo-master-view>.ui-page-header,.grupo-master-view>.ui-summary-grid,.grupo-master-view>.alert,.grupo-master-view>.ui-table-card,.grupo-master-filter-row,.grupo-master-row-actions,.ui-form-actions,.pagination,.student-profile-dialog,.channeling-dialog{display:none!important}
    .grupo-master-view{width:100%!important;max-width:none!important;margin:0!important;padding:0!important}
    .grupo-master-view>.group-print-sheet{display:block!important;width:100%!important;color:#203040!important}
    .group-print-heading{display:flex;align-items:center;gap:5mm;margin-bottom:4mm;padding-bottom:3mm;border-bottom:1.4pt solid #183b5b}
    .group-print-heading img{width:auto;height:auto;max-width:18mm;max-height:17mm;object-fit:contain}
    .group-print-heading p{margin:0 0 1mm;color:#566878;font-size:7.5pt;font-weight:700;letter-spacing:.08em;text-transform:uppercase}
    .group-print-heading h1{margin:0;color:#183b5b;font-size:16pt;font-weight:700}
    .group-print-heading span{display:block;margin-top:1mm;color:#617181;font-size:8pt}
    .group-print-meta{display:grid;grid-template-columns:2fr 2fr 1fr 1fr 2fr;gap:2mm;margin:0 0 4mm;padding:0}
    .group-print-meta>div{min-width:0;padding:2mm;border:0.6pt solid #cbd4dc}
    .group-print-meta dt{margin:0 0 .8mm;color:#637281;font-size:6.5pt;font-weight:700;letter-spacing:.05em;text-transform:uppercase}
    .group-print-meta dd{overflow-wrap:anywhere;margin:0;color:#20384f;font-size:8pt;font-weight:600}
    .group-print-roster{width:100%;table-layout:fixed;border-collapse:collapse;border:0.7pt solid #aebbc7;font-size:7pt}
    .group-print-roster col.print-col-number{width:7mm}.group-print-roster col.print-col-grade{width:10mm}.group-print-roster col.print-col-enrollment{width:25mm}.group-print-roster col.print-col-name{width:48mm}.group-print-roster col.print-col-email{width:45mm}.group-print-roster col.print-col-attendance{width:6mm}.group-print-roster col.print-col-notes{width:72mm}
    .group-print-roster thead{display:table-header-group}
    .group-print-roster th,.group-print-roster td{padding:1.3mm 1mm;border:0.55pt solid #aebbc7;color:#263746;line-height:1.2;vertical-align:middle}
    .group-print-roster th{background:#edf1f4;color:#263f55;font-size:6.5pt;font-weight:700;text-align:center}
    .group-print-roster tbody tr{height:7mm;break-inside:avoid;page-break-inside:avoid}
    .group-print-roster tbody tr:nth-child(even){background:#fafbfc}
    .group-print-roster td:nth-child(1),.group-print-roster td:nth-child(2),.group-print-roster td:nth-child(6),.group-print-roster td:nth-child(7),.group-print-roster td:nth-child(8),.group-print-roster td:nth-child(9),.group-print-roster td:nth-child(10),.group-print-roster td:nth-child(11),.group-print-roster td:nth-child(12),.group-print-roster td:nth-child(13),.group-print-roster td:nth-child(14),.group-print-roster td:nth-child(15),.group-print-roster td:nth-child(16),.group-print-roster td:nth-child(17){text-align:center}
    .group-print-roster td:nth-child(4),.group-print-roster td:nth-child(5){overflow-wrap:anywhere}
    .group-print-empty{text-align:center}
}
</style>
@endpush
