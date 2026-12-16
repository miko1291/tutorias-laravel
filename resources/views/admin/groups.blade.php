@extends('layouts.app')

@section('title', 'Grupos')

@section('breadcrumbs')
    <li class="breadcrumb-item active" aria-current="page">Grupos</li>
@endsection

@section('content')
<div class="admin-resource">
    <div class="admin-resource__heading">
        <div><span>Administración académica</span><h1>Grupos maestros</h1><p>Crea grupos y asigna tutores y alumnos.</p></div>
        @if($editGroup)<a class="btn btn-outline-secondary" href="{{ url('/admin/groups') }}">Cerrar edición</a>@endif
    </div>

    <div class="admin-resource__layout {{ $editGroup ? 'is-editing' : 'is-creating' }}">
        <details class="card admin-resource__form admin-group-create" @if($editGroup || $errors->any()) open @endif>
            <summary class="card-header admin-group-create__summary">
                <span class="admin-group-create__icon"><i class="fas {{ $editGroup ? 'fa-pen' : 'fa-plus' }}" aria-hidden="true"></i></span>
                <span class="admin-group-create__copy"><strong>{{ $editGroup ? 'Editar grupo' : 'Crear grupo' }}</strong><small>{{ $editGroup ? 'Actualiza la asignación académica y el tutor responsable.' : 'Abre el formulario para definir periodo, carrera, semestre y tutor.' }}</small></span>
                <span class="admin-group-create__action">{{ $editGroup ? 'Formulario de edición' : 'Nuevo grupo' }} <i class="fas fa-chevron-down" aria-hidden="true"></i></span>
            </summary>
            <div class="card-body">
                <form method="POST" action="{{ url($editGroup ? '/admin/groups/'.$editGroup->id.'/save' : '/admin/groups/save') }}" data-existing-period="{{ $editGroup?->id_periodo }}" data-existing-semester="{{ $editGroup?->id_semestre }}">
                    @csrf
                    <div class="form-row">
                        @foreach([
                            'id_periodo' => ['label' => 'Periodo escolar', 'items' => $periodos],
                            'id_carrera' => ['label' => 'Carrera', 'items' => $carreras],
                            'id_semestre' => ['label' => 'Semestre', 'items' => $semestres],
                            'id_grupoLetra' => ['label' => 'Letra', 'items' => $letras],
                            'id_tutor' => ['label' => 'Tutor', 'items' => $tutores],
                        ] as $field => $definition)
                            <div class="form-group col-md-6 admin-group-field admin-group-field--{{ $field }}">
                                <label for="{{ $field }}">{{ $definition['label'] }}</label>
                                <select id="{{ $field }}" class="form-control" name="{{ $field }}" {{ $field !== 'id_tutor' ? 'required' : '' }}>
                                    <option value="">{{ $field === 'id_tutor' ? 'Sin tutor asignado' : 'Selecciona una opción' }}</option>
                                @foreach($definition['items'] as $item)
                                        @php
                                            $label = $item->nombre ?? $item->letra_key;
                                            if ($field === 'id_tutor') $label = $item->nombre_completo;
                                            if ($field === 'id_periodo') $label .= ' · '.$item->ciclo?->nombre.' · Bloque '.strtoupper($item->letra_periodo);
                                        @endphp
                                        <option value="{{ $item->id }}" data-period-letter="{{ $field === 'id_periodo' ? strtoupper($item->letra_periodo) : '' }}" data-semester-number="{{ $field === 'id_semestre' ? $item->num_semestre : '' }}" @selected((int) old($field, data_get($editGroup, $field)) === (int) $item->id)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @if($field === 'id_semestre')<small id="semester-availability-hint" class="form-text text-muted">El bloque A habilita los semestres 2, 4 y 6; el bloque B, 1, 3 y 5.</small>@endif
                                @error($field)<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                        @endforeach
                    </div>
                    <div class="admin-resource__form-actions">
                        <button class="btn btn-primary"><i class="fas fa-save"></i> {{ $editGroup ? 'Guardar cambios' : 'Crear grupo' }}</button>
                    </div>
                </form>
            </div>
        </details>

        @if($editGroup)
        <section class="card admin-resource__form">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>Alumnos del grupo</strong><span class="badge badge-primary">{{ $groupStudents->count() }}</span>
                <a class="btn btn-sm btn-outline-primary" href="{{ route('alumno.importar', ['id_grupo' => $editGroup->id]) }}">Importar Excel</a>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ url('/admin/groups/'.$editGroup->id.'/assign-student') }}" class="form-inline mb-3">
                    @csrf
                    <label class="sr-only" for="id_alumno">Alumno</label>
                    <select class="form-control mr-2 flex-grow-1" id="id_alumno" name="id_alumno" required>
                        <option value="">Selecciona un alumno sin grupo</option>
                        @foreach($availableStudents as $student)
                            <option value="{{ $student->id }}">{{ $student->matricula }} · {{ $student->nombre_completo }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-success mt-2 mt-md-0"><i class="fas fa-user-plus"></i> Asignar</button>
                </form>
                @if($availableStudents->isEmpty())<p class="small text-muted">No hay alumnos sin grupo disponibles.</p>@endif
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Matrícula</th><th>Alumno</th><th class="text-right">Acción</th></tr></thead>
                        <tbody>
                        @forelse($groupStudents as $student)
                            <tr>
                                <td>{{ $student->matricula }}</td><td>{{ $student->nombre_completo }}</td>
                                <td class="text-right">
                                    <form method="POST" action="{{ url('/admin/groups/'.$editGroup->id.'/students/'.$student->id.'/unassign') }}" class="d-inline" onsubmit="return confirm('¿Retirar este alumno del grupo?');">
                                        @csrf<button class="btn btn-sm btn-outline-danger"><i class="fas fa-user-minus"></i> Retirar</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">Este grupo aún no tiene alumnos.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
        @endif
    </div>

    <details class="card admin-roster-import" @if($errors->has('archivos') || $errors->has('archivo') || $errors->has('id_periodo')) open @endif>
        <summary class="card-header admin-roster-import__summary">
            <span class="admin-roster-import__icon"><i class="fas fa-file-import" aria-hidden="true"></i></span>
            <span class="admin-roster-import__copy"><strong>Importar grupos y listas</strong><small>Selecciona archivos del portal escolar o usa nuestra plantilla para organizar los datos.</small></span>
            <span class="admin-roster-import__action">Importar listas <i class="fas fa-chevron-down" aria-hidden="true"></i></span>
        </summary>
        <div class="card-body">
            <div class="admin-roster-import__toolbar"><span>Detectaremos automáticamente el periodo, la carrera, el semestre y la letra del grupo.</span><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.groups.import.template') }}"><i class="fas fa-download" aria-hidden="true"></i> Descargar formato</a></div>
            <form method="POST" action="{{ route('admin.groups.import.start') }}" enctype="multipart/form-data" class="admin-roster-import__form" data-stage-endpoint="{{ route('admin.groups.import.stage') }}" data-start-endpoint="{{ route('admin.groups.import.start') }}">
                @csrf
                <div class="form-row align-items-end">
                    <div class="form-group col-md-5">
                        <label for="roster-files">Listas del portal o archivo de plantilla</label>
                        <input class="form-control-file" id="roster-files" type="file" name="archivos[]" accept=".xls,.xlsx,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" multiple required>
                        <small class="form-text text-muted">Sube los .xls originales del portal o usa el formato .xlsx descargable. Puedes seleccionar hasta 100 archivos.</small>
                        @error('archivos')<small class="text-danger d-block">{{ $message }}</small>@enderror
                    </div>
                    <div class="form-group col-md-4">
                        <label for="roster-period">Periodo destino <span class="font-weight-normal text-muted">(opcional)</span></label>
                        <select class="form-control" id="roster-period" name="id_periodo">
                            <option value="">Detectar desde las listas</option>
                            @foreach($periodos as $periodo)
                                <option value="{{ $periodo->id }}" @selected((string) old('id_periodo') === (string) $periodo->id)>{{ $periodo->nombre }} · {{ $periodo->ciclo?->nombre }} · {{ strtoupper($periodo->letra_periodo) }}</option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">Solo elige uno si hay varios periodos que coinciden con el código del archivo.</small>
                        @error('id_periodo')<small class="text-danger d-block">{{ $message }}</small>@enderror
                    </div>
                    <div class="form-group col-md-3 admin-roster-import__submit">
                        <button class="btn btn-primary btn-block" id="roster-import-submit"><i class="fas fa-file-import" aria-hidden="true"></i> Importar listas</button>
                    </div>
                </div>
                <input type="hidden" name="stage_token" id="roster-stage-token">
                <div class="admin-roster-upload" id="roster-upload-progress" hidden>
                    <div class="admin-roster-upload__heading"><strong id="roster-upload-status">Preparando archivos…</strong><span id="roster-upload-count"></span></div>
                    <progress id="roster-upload-bar" max="1" value="0" aria-label="Progreso de carga de listas"></progress>
                    <p class="text-danger mb-0" id="roster-upload-error" role="alert"></p>
                </div>
            </form>
            <div class="admin-roster-import__note"><i class="fas fa-circle-info" aria-hidden="true"></i><span>Los grupos se crean o reutilizan automáticamente y los alumnos se vinculan por matrícula. Si los datos del grupo no coinciden con los catálogos o una matrícula aparece en varias listas, el alumno se importa sin grupo para revisión. Si faltan, se crean cuentas con usuario nombre completo y contraseña matrícula. El origen no incluye fecha de nacimiento, correo personal, teléfono ni ciudad; esos datos quedan pendientes para completarse.</span></div>
        </div>
    </details>

    @if($importStatus)
        <section class="card admin-import-progress" id="group-import-progress" data-token="{{ $importStatus['token'] }}" data-total="{{ $importStatus['total'] }}" data-processed="{{ $importStatus['processed'] }}" data-completed="{{ $importStatus['completed'] ? '1' : '0' }}" data-endpoint="{{ route('admin.groups.import.continue', $importStatus['token']) }}">
            <div class="card-body">
                <div class="admin-import-progress__heading"><div><strong>Importando listas escolares</strong><span id="group-import-status">{{ $importStatus['completed'] ? 'Importación completa.' : 'Procesando alumnos y creando sus cuentas…' }}</span></div><b id="group-import-count">{{ number_format($importStatus['processed']) }} / {{ number_format($importStatus['total']) }}</b></div>
                <progress id="group-import-bar" max="{{ max(1, $importStatus['total']) }}" value="{{ $importStatus['processed'] }}" aria-label="Progreso de importación"></progress>
                <p class="admin-import-progress__result" id="group-import-result" aria-live="polite">
                    @if($importStatus['completed'])
                        Grupos creados: {{ $importStatus['results']['groups_created'] }} · Reutilizados: {{ $importStatus['results']['groups_reused'] }} · Alumnos nuevos: {{ $importStatus['results']['students_created'] }} · Actualizados: {{ $importStatus['results']['students_updated'] }} · Alumnos sin grupo para revisar: {{ $importStatus['results']['students_unassigned'] }} · Filas omitidas por datos inválidos: {{ $importStatus['results']['rows_skipped_invalid'] ?? 0 }} · Listas sin grupo asignable: {{ $importStatus['results']['groups_unassigned'] }}{{ $importStatus['results']['duplicate_files'] ? ' · Archivos repetidos omitidos: '.$importStatus['results']['duplicate_files'] : '' }}
                    @else
                        @if($importStatus['results']['students_unassigned'] > 0){{ $importStatus['results']['students_unassigned'] }} alumnos quedarán sin grupo porque su matrícula aparece más de una vez o los datos del grupo no coinciden con los catálogos. @endif
                        @if(($importStatus['results']['rows_skipped_invalid'] ?? 0) > 0){{ $importStatus['results']['rows_skipped_invalid'] }} filas con matrícula, nombre o género inválido se omitirán; no se pueden guardar como alumnos hasta corregir esos datos. @endif
                        No cierres esta pestaña mientras termina. Si recargas, continuará desde donde quedó.
                    @endif
                </p>
                <input type="hidden" id="group-import-csrf" value="{{ csrf_token() }}">
            </div>
        </section>
    @endif

    <section class="admin-group-sections" aria-label="Grupos por estado">
        @foreach([['title' => 'Grupos activos', 'items' => $activeGroups, 'icon' => 'fa-circle-check', 'tone' => 'active', 'open' => true], ['title' => 'Grupos inactivos', 'items' => $inactiveGroups, 'icon' => 'fa-circle-pause', 'tone' => 'inactive', 'open' => false]] as $section)
            <details class="card admin-resource__groups admin-group-section admin-group-section--{{ $section['tone'] }}" @if($section['open']) open @endif>
                <summary class="card-header admin-resource__groups-heading">
                    <div class="admin-group-section__title"><span class="admin-group-section__icon"><i class="fas {{ $section['icon'] }}" aria-hidden="true"></i></span><span><strong>{{ $section['title'] }}</strong><small>{{ $section['items']->count() }} {{ $section['items']->count() === 1 ? 'grupo' : 'grupos' }} · {{ $section['tone'] === 'active' ? 'Periodos escolares activos' : 'Periodos escolares inactivos' }}</small></span></div>
                    <span class="admin-group-section__toggle" aria-hidden="true"><i class="fas fa-chevron-down"></i></span>
                </summary>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Grupo</th><th>Periodo</th><th>Tutor</th><th>Alumnos</th><th class="text-right">Acciones</th></tr>
                            <tr class="admin-group-filter-row"><th><input class="form-control form-control-sm" type="search" data-group-column="0" placeholder="Buscar grupo" aria-label="Buscar grupo"></th><th><input class="form-control form-control-sm" type="search" data-group-column="1" placeholder="Buscar periodo" aria-label="Buscar periodo"></th><th><input class="form-control form-control-sm" type="search" data-group-column="2" placeholder="Buscar tutor" aria-label="Buscar tutor"></th><th><input class="form-control form-control-sm" type="search" data-group-column="3" placeholder="Buscar cantidad" aria-label="Buscar por cantidad de alumnos"></th><th></th></tr>
                        </thead>
                        <tbody>
                        @forelse($section['items'] as $group)
                            <tr>
                                <td><strong>{{ $group->nombre ?: 'Grupo '.$group->id }}</strong><small class="d-block text-muted">ID {{ $group->id }}</small></td>
                                <td>{{ $group->periodo?->nombre ?? 'Sin periodo' }}</td>
                                <td>{{ $group->tutor?->nombre_completo ?? 'Sin asignar' }}</td>
                                <td><span class="badge badge-light">{{ $group->alumnos_count }}</span></td>
                                <td class="text-right text-nowrap admin-group-actions">
                                    <a class="btn btn-sm btn-primary" href="{{ route('admin.groups.show', $group->id) }}"><i class="fas fa-eye"></i> Visualizar</a>
                                    <a class="btn btn-sm btn-outline-primary" href="{{ url('/admin/groups?edit='.$group->id) }}"><i class="fas fa-edit"></i> Editar</a>
                                    <form method="POST" action="{{ url('/admin/groups/'.$group->id.'/delete') }}" class="d-inline" onsubmit="return confirm('¿Eliminar este grupo? Los alumnos conservarán sus datos.');">@csrf<button class="btn btn-sm btn-outline-danger" aria-label="Eliminar grupo"><i class="fas fa-trash"></i></button></form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">{{ $section['tone'] === 'active' ? 'No hay grupos activos.' : 'No hay grupos inactivos.' }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </details>
        @endforeach
    </section>
</div>
@endsection

@push('styles')
<style>
.admin-resource{width:100%;max-width:1600px;margin:12px auto 45px}.admin-resource__heading{display:flex;justify-content:space-between;align-items:center;gap:18px;margin-bottom:22px}.admin-resource__heading span{font-size:.72rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#6c7b8c}.admin-resource__heading h1{margin:5px 0;color:var(--tecm-blue);font-size:2rem}.admin-resource__heading p{margin:0;color:#718092}.admin-resource__layout{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:20px;margin-bottom:22px}.admin-resource__layout.is-creating{display:block}.admin-resource__form{min-width:0}.admin-resource__form .card-header,.admin-resource__groups-heading{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:16px 22px}.admin-resource .card-header{background:#f7fafd;color:var(--tecm-blue);border-bottom-color:#e1e8f0}.admin-resource .card-header small,.admin-resource__groups-heading small{display:block;margin-top:4px;color:#718092;font-size:.86rem;font-weight:400}.admin-resource__step{padding:6px 10px;border-radius:999px;background:#eaf2f9;color:#355672;font-size:.78rem;font-weight:700;white-space:nowrap}.admin-resource__form .card-body{padding:24px}.admin-resource__form .form-row{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;margin:0 0 20px}.admin-resource__layout.is-creating .form-row{grid-template-columns:repeat(5,minmax(0,1fr))}.admin-resource__form .form-row>[class*="col-"]{width:auto;max-width:none;padding:0}.admin-resource label{font-weight:700;color:#355672}.admin-resource .form-control{min-height:48px;border-color:#d4e0eb;border-radius:7px}.admin-resource__form-actions{display:flex;justify-content:flex-end;border-top:1px solid #e7edf3;padding-top:18px}.admin-resource__form-actions .btn{min-width:165px;min-height:46px}.admin-resource__groups{overflow:hidden}.admin-resource__groups-heading .badge{padding:8px 11px;color:#355672;font-weight:600}.admin-resource .table{margin:0}.admin-resource .table th{font-size:.78rem;text-transform:uppercase;letter-spacing:.04em;color:#6c7b8c;background:#f7fafd;border-top:0;border-bottom:1px solid #e1e8f0;padding:14px 18px}.admin-resource .table td{vertical-align:middle;padding:14px 18px;border-color:#e8eef4}.admin-resource .table tbody tr:hover{background:#f8fbfe}.admin-resource .card-body>.pagination{margin-bottom:0}@media(max-width:1100px){.admin-resource__layout.is-creating .form-row{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:900px){.admin-resource__layout{grid-template-columns:1fr}.admin-resource__form .form-row,.admin-resource__layout.is-creating .form-row{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:600px){.admin-resource__heading{display:block}.admin-resource__heading .btn{margin-top:12px}.admin-resource__form .card-body{padding:18px}.admin-resource__form .form-row,.admin-resource__layout.is-creating .form-row{grid-template-columns:1fr;gap:12px}.admin-resource__form .form-inline{display:block}.admin-resource__form .form-inline select{width:100%;margin-right:0!important}.admin-resource__form-actions{justify-content:stretch}.admin-resource__form-actions .btn{width:100%}}
.admin-group-sections{display:grid;gap:16px}.admin-group-section>summary{list-style:none;cursor:pointer;user-select:none}.admin-group-section>summary::-webkit-details-marker{display:none}.admin-group-section__title{display:flex;align-items:center;gap:13px}.admin-group-section__title strong{font-size:1rem}.admin-group-section__icon{width:38px;height:38px;display:grid;place-items:center;border-radius:11px;background:#e7f3ec;color:#26734b}.admin-group-section--inactive .admin-group-section__icon{background:#edf1f5;color:#738092}.admin-group-section__toggle{width:32px;height:32px;display:grid;place-items:center;border-radius:50%;background:#edf3f8;color:#315675;transition:transform .2s}.admin-group-section[open] .admin-group-section__toggle{transform:rotate(180deg)}.admin-group-actions{min-width:250px}.admin-group-actions .btn{margin:2px}.admin-group-section:not([open]) .table-responsive{display:none}@media(max-width:600px){.admin-group-actions{min-width:220px}}
.admin-group-filter-row th{background:#f2f6fa!important;padding:8px 10px!important}.admin-group-filter-row .form-control{min-width:100px;height:36px;font-size:.78rem}
.admin-roster-import{margin:0 0 22px;overflow:hidden}.admin-roster-import .card-body{padding:22px 24px}.admin-roster-import__form .form-row{margin-bottom:0}.admin-roster-import__form .form-group{margin-bottom:0}.admin-roster-import__form .form-control-file{display:block;width:100%;min-height:42px;padding:9px;border:1px solid #d4e0eb;border-radius:7px;background:#fff;color:#51687c}.admin-roster-import__submit .btn{min-height:42px}.admin-roster-import__note{display:flex;gap:10px;align-items:flex-start;margin-top:18px;padding:12px 14px;border:1px solid #dce9f4;border-radius:8px;background:#f5f9fc;color:#5d7185;font-size:.84rem;line-height:1.5}.admin-roster-import__note i{margin-top:3px;color:#286c9f}@media(max-width:600px){.admin-roster-import .card-body{padding:18px}.admin-roster-import__submit{margin-top:14px}}
.admin-import-progress{margin:0 0 22px;border-color:#a9c9e2}.admin-import-progress .card-body{padding:20px 24px}.admin-import-progress__heading{display:flex;justify-content:space-between;gap:15px;color:#194a70}.admin-import-progress__heading span{display:block;margin-top:4px;color:#667b90}.admin-import-progress progress{display:block;width:100%;height:14px;margin:16px 0 10px;overflow:hidden;border:0;border-radius:999px;background:#e5edf4;accent-color:#236b9e}.admin-import-progress progress::-webkit-progress-bar{background:#e5edf4;border-radius:999px}.admin-import-progress progress::-webkit-progress-value{background:#236b9e;border-radius:999px}.admin-import-progress progress::-moz-progress-bar{background:#236b9e;border-radius:999px}.admin-import-progress__result{margin:0;color:#687c90;font-size:.86rem}.admin-import-progress.is-complete{border-color:#a9d8bd}.admin-import-progress.is-complete progress{accent-color:#258455}@media(max-width:600px){.admin-import-progress__heading{display:block}.admin-import-progress__heading>b{display:block;margin-top:8px}}
.admin-roster-upload{margin-top:18px;padding:14px 16px;border:1px solid #dce9f4;border-radius:8px;background:#f8fbfd}.admin-roster-upload__heading{display:flex;justify-content:space-between;gap:10px;color:#315675}.admin-roster-upload__heading span{color:#6b7f92}.admin-roster-upload progress{display:block;width:100%;height:12px;margin:12px 0 6px;accent-color:#236b9e}.admin-roster-upload[hidden]{display:none}
.admin-group-create{overflow:hidden;border-radius:12px;box-shadow:0 4px 14px rgba(24,57,84,.045)}.admin-group-create>summary{list-style:none;cursor:pointer;user-select:none}.admin-group-create>summary::-webkit-details-marker{display:none}.admin-group-create__summary{display:flex;justify-content:flex-start!important;gap:14px!important;min-height:82px;padding:16px 20px!important;background:#fff!important;border:0!important}.admin-group-create__summary:hover{background:#f8fbfe!important}.admin-group-create__icon{display:grid;place-items:center;flex:0 0 42px;height:42px;border-radius:12px;background:#eaf2f9;color:#15598a}.admin-group-create__copy{flex:1;min-width:0}.admin-group-create__copy strong{color:#123e63}.admin-group-create__copy small{margin-top:4px!important}.admin-group-create__action{display:flex;align-items:center;gap:12px;padding:9px 13px;border:1px solid #d6e2ed;border-radius:8px;background:#f8fbfd;color:#164d77;font-size:.84rem;font-weight:700;white-space:nowrap}.admin-group-create[open] .admin-group-create__action{background:#eaf2f9;border-color:#c7d9e8}.admin-group-create__action i{transition:transform .2s}.admin-group-create[open] .admin-group-create__action i{transform:rotate(180deg)}.admin-group-create .card-body{padding:22px 24px!important;border-top:1px solid #e6edf3}.admin-resource__layout.is-creating .admin-group-create .form-row{grid-template-columns:repeat(6,minmax(0,1fr));gap:16px;margin-bottom:4px}.admin-group-field--id_periodo,.admin-group-field--id_carrera,.admin-group-field--id_semestre{grid-column:span 2}.admin-group-field--id_grupoLetra,.admin-group-field--id_tutor{grid-column:span 3}.admin-group-create .form-control{min-height:44px}.admin-group-create .form-text{min-height:1.3em}.admin-group-create .admin-resource__form-actions{padding-top:16px}.admin-group-create .admin-resource__form-actions .btn{min-height:42px}@media(max-width:1100px){.admin-resource__layout.is-creating .admin-group-create .form-row{grid-template-columns:repeat(2,minmax(0,1fr))}.admin-group-field--id_periodo,.admin-group-field--id_carrera,.admin-group-field--id_semestre,.admin-group-field--id_grupoLetra,.admin-group-field--id_tutor{grid-column:span 1}}@media(max-width:600px){.admin-group-create__summary{gap:10px!important;padding:14px!important}.admin-group-create__icon{flex-basis:36px;height:36px}.admin-group-create__action{padding:8px;font-size:0}.admin-group-create__action i{font-size:.8rem}.admin-group-create .card-body{padding:16px!important}}
@media(max-width:600px){.admin-resource__layout.is-creating .admin-group-create .form-row{grid-template-columns:1fr}}
.admin-roster-import{border-radius:12px;box-shadow:0 4px 14px rgba(24,57,84,.045)}.admin-roster-import>summary{list-style:none;cursor:pointer;user-select:none}.admin-roster-import>summary::-webkit-details-marker{display:none}.admin-roster-import__summary{display:flex;justify-content:flex-start!important;gap:14px!important;min-height:82px;padding:16px 20px!important;background:#fff!important;border:0!important}.admin-roster-import__summary:hover{background:#f8fbfe!important}.admin-roster-import__icon{display:grid;place-items:center;flex:0 0 42px;height:42px;border-radius:12px;background:#eaf2f9;color:#15598a}.admin-roster-import__copy{flex:1;min-width:0}.admin-roster-import__copy strong{color:#123e63}.admin-roster-import__copy small{display:block;margin-top:4px;color:#718092;font-size:.86rem;font-weight:400}.admin-roster-import__action{display:flex;align-items:center;gap:12px;padding:9px 13px;border:1px solid #d6e2ed;border-radius:8px;background:#f8fbfd;color:#164d77;font-size:.84rem;font-weight:700;white-space:nowrap}.admin-roster-import[open] .admin-roster-import__action{background:#eaf2f9;border-color:#c7d9e8}.admin-roster-import__action i{transition:transform .2s}.admin-roster-import[open] .admin-roster-import__action i{transform:rotate(180deg)}.admin-roster-import .card-body{padding:20px 24px!important;border-top:1px solid #e6edf3}.admin-roster-import__toolbar{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:18px;color:#657b90;font-size:.9rem}.admin-group-section{border-radius:12px;box-shadow:0 4px 14px rgba(24,57,84,.04)}.admin-group-section>summary:hover{background:#f8fbfe}.admin-group-section[open] .table-responsive{max-height:min(68vh,760px);overflow:auto}.admin-group-section[open] .table thead{position:sticky;top:0;z-index:2}.admin-group-actions{display:flex;justify-content:flex-end;align-items:center;gap:6px;min-width:250px}.admin-group-actions .btn{margin:0}.admin-group-section .table td:first-child strong{color:#173f61}.admin-group-section .table tbody tr:nth-child(even){background:#fbfcfe}@media(max-width:600px){.admin-roster-import__summary{gap:10px!important;padding:14px!important}.admin-roster-import__icon{flex-basis:36px;height:36px}.admin-roster-import__action{padding:8px;font-size:0}.admin-roster-import__action i{font-size:.8rem}.admin-roster-import .card-body{padding:16px!important}.admin-roster-import__toolbar{align-items:flex-start;flex-direction:column}.admin-group-section[open] .table-responsive{max-height:70vh}}
</style>
@endpush

@push('scripts')
<script>
(() => {
    const uploadForm = document.querySelector('.admin-roster-import__form');
    if (uploadForm) {
        const filesInput = document.getElementById('roster-files');
        const stageTokenInput = document.getElementById('roster-stage-token');
        const uploadPanel = document.getElementById('roster-upload-progress');
        const uploadBar = document.getElementById('roster-upload-bar');
        const uploadStatus = document.getElementById('roster-upload-status');
        const uploadCount = document.getElementById('roster-upload-count');
        const uploadError = document.getElementById('roster-upload-error');
        const submitButton = document.getElementById('roster-import-submit');
        const csrf = uploadForm.querySelector('input[name="_token"]').value;
        const describeError = data => Object.values(data.errors || {}).flat()[0] || data.message || 'No se pudo completar la importación.';
        const postForm = async (endpoint, body) => {
            const response = await fetch(endpoint, {method: 'POST', headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': csrf}, body});
            const data = await response.json();
            if (!response.ok) throw new Error(describeError(data));
            return data;
        };

        uploadForm.addEventListener('submit', async event => {
            event.preventDefault();
            const files = [...filesInput.files];
            if (!stageTokenInput.value && !files.length) return;
            if (files.length > 100) {
                uploadPanel.hidden = false;
                uploadError.textContent = 'Selecciona como máximo 100 archivos.';
                return;
            }

            uploadPanel.hidden = false;
            uploadError.textContent = '';
            submitButton.disabled = true;
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Procesando…';
            uploadBar.max = Math.max(1, files.length);
            uploadBar.value = 0;
            const randomToken = () => window.crypto?.randomUUID?.() || 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, char => { const random = Math.random() * 16 | 0; return (char === 'x' ? random : (random & 3 | 8)).toString(16); });
            stageTokenInput.value ||= randomToken();

            try {
                for (let offset = 0; offset < files.length; offset += 8) {
                    const body = new FormData();
                    body.append('stage_token', stageTokenInput.value);
                    files.slice(offset, offset + 8).forEach(file => body.append('archivos[]', file, file.name));
                    const staged = await postForm(uploadForm.dataset.stageEndpoint, body);
                    uploadBar.value = Math.min(files.length, offset + 8);
                    uploadCount.textContent = `${staged.files_staged} archivos recibidos`;
                    uploadStatus.textContent = 'Subiendo las listas seleccionadas…';
                }

                uploadStatus.textContent = 'Detectando grupos y preparando alumnos…';
                const body = new FormData();
                body.append('stage_token', stageTokenInput.value);
                if (uploadForm.querySelector('[name="id_periodo"]').value) body.append('id_periodo', uploadForm.querySelector('[name="id_periodo"]').value);
                const started = await postForm(uploadForm.dataset.startEndpoint, body);
                window.location.assign(`/admin/groups?import_token=${encodeURIComponent(started.token)}`);
            } catch (error) {
                uploadStatus.textContent = 'No se pudo iniciar la importación';
                uploadError.textContent = error.message;
                submitButton.disabled = false;
                submitButton.innerHTML = '<i class="fas fa-file-import" aria-hidden="true"></i> Reintentar importación';
            }
        });
    }

    const importPanel = document.getElementById('group-import-progress');
    if (importPanel && importPanel.dataset.completed !== '1') {
        const bar = document.getElementById('group-import-bar');
        const count = document.getElementById('group-import-count');
        const status = document.getElementById('group-import-status');
        const result = document.getElementById('group-import-result');
        const csrf = document.getElementById('group-import-csrf').value;
        const number = value => new Intl.NumberFormat('es-MX').format(value);
        const processNextBatch = async () => {
            try {
                let data;
                do {
                    const response = await fetch(importPanel.dataset.endpoint, {
                        method: 'POST',
                        headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                    });
                    data = await response.json();
                    if (!response.ok) throw new Error(data.message || 'No se pudo continuar la importación.');
                    bar.value = data.processed;
                    count.textContent = `${number(data.processed)} / ${number(data.total)}`;
                } while (!data.completed);

                const stats = data.results;
                status.textContent = 'Importación completa.';
                result.textContent = `Grupos creados: ${number(stats.groups_created)} · Reutilizados: ${number(stats.groups_reused)} · Alumnos nuevos: ${number(stats.students_created)} · Actualizados: ${number(stats.students_updated)} · Alumnos sin grupo para revisar: ${number(stats.students_unassigned)} · Filas omitidas por datos inválidos: ${number(stats.rows_skipped_invalid)} · Listas sin grupo asignable: ${number(stats.groups_unassigned)}${stats.duplicate_files ? ` · Archivos repetidos omitidos: ${number(stats.duplicate_files)}` : ''}`;
                importPanel.classList.add('is-complete');
                importPanel.dataset.completed = '1';
                const url = new URL(window.location.href);
                url.searchParams.delete('import_token');
                window.history.replaceState({}, '', url);
            } catch (error) {
                status.textContent = error.message;
                result.textContent = 'La importación se pausó. Recarga esta página para continuar desde donde quedó.';
            }
        };
        processNextBatch();
    }

    const form = document.querySelector('.admin-resource__form form[data-existing-period]');
    const period = document.getElementById('id_periodo');
    const semester = document.getElementById('id_semestre');
    const hint = document.getElementById('semester-availability-hint');
    if (!form || !period || !semester) return;

    const semesterOptions = [...semester.options].filter(option => option.value !== '');
    const filterSemesters = () => {
        const letter = period.selectedOptions[0]?.dataset.periodLetter?.toUpperCase() || '';
        semester.disabled = !letter;
        const keepExistingAssignment = form.dataset.existingPeriod === period.value
            && form.dataset.existingSemester === semester.value;
        semesterOptions.forEach(option => {
            const number = Number(option.dataset.semesterNumber);
            const allowed = letter === 'A' ? number % 2 === 0 : letter === 'B' ? number % 2 === 1 : true;
            const preserve = keepExistingAssignment && option.value === form.dataset.existingSemester;
            option.hidden = !allowed && !preserve;
            option.disabled = !allowed && !preserve;
        });

        if (semester.selectedOptions[0]?.disabled) semester.value = '';
        if (hint) {
            hint.textContent = letter === 'A'
                ? 'Bloque A: disponibles los semestres 2, 4 y 6.'
                : letter === 'B'
                    ? 'Bloque B: disponibles los semestres 1, 3 y 5.'
                    : 'Selecciona un periodo para ver los semestres disponibles.';
        }
    };

    period.addEventListener('change', filterSemesters);
    filterSemesters();

    document.querySelectorAll('[data-group-column]').forEach(input => input.addEventListener('input', () => {
        const table = input.closest('table');
        const filters = [...table.querySelectorAll('[data-group-column]')].map(field => ({
            column: Number(field.dataset.groupColumn),
            value: field.value.trim().toLocaleLowerCase(),
        })).filter(filter => filter.value);
        table.querySelectorAll('tbody tr').forEach(row => {
            const visible = filters.every(filter => (row.cells[filter.column]?.textContent || '').toLocaleLowerCase().includes(filter.value));
            row.hidden = !visible;
        });
    }));
})();
</script>
@endpush
