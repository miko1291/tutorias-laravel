@extends('layouts.app')
@section('title', $title)
@section('breadcrumbs')
    <li class="breadcrumb-item active" aria-current="page">{{ $title }}</li>
@endsection
@php
    $semanaEditar = $semanaEditar ?? null;
    $patEditar = $patEditar ?? null;
    $formTitle = $kind === 'pat' && $patEditar
        ? 'Editar programa de acción tutorial'
        : ($kind === 'semana' && $semanaEditar
        ? 'Editar semana del PAT'
        : ['pat' => 'Crear programa de acción tutorial', 'semana' => 'Crear semana del PAT', 'performance' => 'Registrar desempeño'][$kind]);
    $formAction = $kind === 'pat' && $patEditar
        ? url('/admin/pat/'.$patEditar->id.'/save')
        : ($kind === 'semana' && $semanaEditar
            ? url('/admin/semanas/'.$semanaEditar->id.'/save')
            : url('/admin/'.['pat' => 'pat', 'semana' => 'semanas', 'performance' => 'performance'][$kind].'/save'));
@endphp
@section('content')
<div class="ui-resource-page">
    <x-ui.page-header eyebrow="Administración académica" :title="$title" :description="$kind === 'semana' ? 'Organiza la planeación semanal de cada programa y periodo.' : 'Registra las actividades y los resultados de los grupos.'" />
    @if($kind === 'semana')
        <section class="card ui-week-import mb-4" aria-labelledby="week-import-title">
            <div class="card-body">
                <div class="ui-week-import__heading"><span class="ui-week-import__icon"><i class="fas fa-file-import" aria-hidden="true"></i></span><div><h2 id="week-import-title">Importar semanas desde Excel</h2><p>Completa la plantilla una sola vez y asignaremos cada fila a su semana por número.</p></div></div>
                @if($errors->any())
                    <div class="alert alert-danger" role="alert"><strong>No se pudo completar la importación.</strong><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                @endif
                <form method="POST" action="{{ route('admin.semanas.import') }}" enctype="multipart/form-data" class="ui-week-import__form">
                    @csrf
                    <div class="form-group"><label for="import-week-pat">Programa de acción tutorial</label><select class="form-control" id="import-week-pat" name="id_pat" required><option value="">Selecciona el PAT destino</option>@foreach($pats as $patOption)<option value="{{ $patOption->id }}" @selected((string) old('id_pat', $patSeleccionado) === (string) $patOption->id)>{{ $patOption->nombre }}</option>@endforeach</select><small class="form-text">Las filas se vinculan a este PAT. El mismo número actualiza una semana existente.</small></div>
                    <div class="form-group"><label for="import-week-file">Archivo de semanas</label><input class="form-control-file" type="file" id="import-week-file" name="archivo" accept=".xlsx,.xls,.csv" required><small class="form-text">Excel o CSV, hasta 5 MB. Incluye las fechas de inicio y fin en cada semana.</small></div>
                    <div class="ui-week-import__actions"><a href="{{ route('admin.semanas.template') }}" class="btn btn-outline-primary"><i class="fas fa-download" aria-hidden="true"></i> Descargar plantilla</a><button type="submit" class="btn btn-primary"><i class="fas fa-file-import" aria-hidden="true"></i> Importar semanas</button></div>
                </form>
            </div>
        </section>
    @endif
    @if(in_array($kind, ['pat', 'semana'], true))
    <details class="ui-pat-create mb-4 {{ $kind === 'semana' ? 'ui-week-create' : '' }}" id="{{ $kind === 'pat' ? 'pat-form' : 'semana-form' }}" @if($patEditar || $semanaEditar || $errors->any()) open @endif>
        <summary class="ui-pat-create__summary">
            <span><i class="fas {{ ($kind === 'pat' && $patEditar) || ($kind === 'semana' && $semanaEditar) ? 'fa-edit' : 'fa-plus-circle' }}" aria-hidden="true"></i><span><strong>{{ $kind === 'pat' ? ($patEditar ? 'Editar PAT' : 'Crear PAT') : ($semanaEditar ? 'Editar semana del PAT' : 'Crear semana manualmente') }}</strong><small>{{ $kind === 'pat' ? ($patEditar ? 'Actualiza los datos del programa seleccionado.' : 'Abre el formulario para registrar un programa de acción tutorial.') : ($semanaEditar ? 'Actualiza los datos de esta semana.' : 'Usa esta opción para registrar una semana individual.') }}</small></span></span>
            <span class="btn btn-primary"><i class="fas {{ ($kind === 'pat' && $patEditar) || ($kind === 'semana' && $semanaEditar) ? 'fa-edit' : 'fa-plus' }}" aria-hidden="true"></i> {{ $kind === 'pat' ? ($patEditar ? 'Editar programa' : 'Crear PAT') : ($semanaEditar ? 'Editar semana' : 'Crear semana') }}</span>
        </summary>
        <div class="ui-pat-create__body">
    @endif
    <form method="POST" action="{{ $formAction }}" class="card ui-form-card mb-4">
        @csrf
        <div class="card-body">
            <h2 class="ui-form-card__title"><i class="fas {{ $kind === 'semana' && $semanaEditar ? 'fa-edit' : 'fa-plus-circle' }}" aria-hidden="true"></i> {{ $formTitle }}</h2>
            <p class="ui-form-intro">{{ $kind === 'semana' ? 'Da formato al contenido con negritas, listas y subtítulos para que sea más claro al consultarlo.' : 'Completa los campos y guarda el registro.' }}</p>
            @if($errors->any())
                <div class="alert alert-danger" role="alert"><strong>Revisa los campos del formulario.</strong><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            @if($kind === 'pat')
                <div class="form-row">
                    <div class="form-group col-md-4"><label for="pat-semestre">Semestre</label><select id="pat-semestre" name="id_semestre" class="form-control" required><option value="">Selecciona un semestre</option>@foreach($semestres as $item)<option value="{{ $item->id }}" @selected((string) old('id_semestre', $patEditar?->id_semestre) === (string) $item->id)>{{ $item->nombre }}</option>@endforeach</select></div>
                    <div class="form-group col-md-6"><label for="pat-nombre">Nombre del programa</label><input id="pat-nombre" name="nombre" class="form-control" value="{{ old('nombre', $patEditar?->nombre) }}" required></div>
                    <div class="form-group col-md-2"><label for="pat-estatus">Estado</label><select id="pat-estatus" name="estatus" class="form-control"><option value="1" @selected((string) old('estatus', $patEditar?->estatus ?? '1') === '1')>Activo</option><option value="0" @selected((string) old('estatus', $patEditar?->estatus ?? '1') === '0')>Inactivo</option></select></div>
                </div>
                <div class="form-group"><label id="pat-descripcion-label" for="pat-descripcion">Descripción</label><x-rich-text-editor id="pat-descripcion" name="descripcion" label="Descripción" :value="old('descripcion', $patEditar?->descripcion)" :required="false" rows="4" maxlength="20000" placeholder="Describe el propósito del programa." /></div>
            @elseif($kind === 'semana')
                <div class="form-row">
                    <div class="form-group col-md-2"><label for="semana-numero">Número de semana</label><input id="semana-numero" name="num_semana" value="{{ old('num_semana', $semanaEditar?->num_semana) }}" type="number" min="1" class="form-control" required></div>
                    <div class="form-group col-md-4"><label for="semana-nombre">Nombre</label><input id="semana-nombre" name="nombre" value="{{ old('nombre', $semanaEditar?->nombre) }}" class="form-control" required></div>
                    <div class="form-group col-md-4"><label for="semana-pat">Programa de acción tutorial</label><select id="semana-pat" name="id_pat" class="form-control">@foreach($pats as $item)<option value="{{ $item->id }}" @selected((string) old('id_pat', $semanaEditar?->id_pat ?? $patSeleccionado) === (string) $item->id)>{{ $item->nombre }}</option>@endforeach</select></div>
                    <div class="form-group col-md-2"><label for="semana-tipo">Tipo de tutoría</label><select id="semana-tipo" name="tipo_tutoria" class="form-control" required><option value="">Selecciona una opción</option><option value="1" @selected((string) old('tipo_tutoria', $semanaEditar?->tipo_tutoria) === '1')>Individual</option><option value="2" @selected((string) old('tipo_tutoria', $semanaEditar?->tipo_tutoria) === '2')>Grupal</option></select></div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6"><label for="semana-fecha-inicio">Fecha de inicio <span class="text-muted font-weight-normal">(opcional al crear manualmente)</span></label><input id="semana-fecha-inicio" name="fecha_inicio" type="date" value="{{ old('fecha_inicio', $semanaEditar?->fecha_inicio?->format('Y-m-d')) }}" class="form-control"></div>
                    <div class="form-group col-md-6"><label for="semana-fecha-fin">Fecha de fin <span class="text-muted font-weight-normal">(opcional al crear manualmente)</span></label><input id="semana-fecha-fin" name="fecha_fin" type="date" value="{{ old('fecha_fin', $semanaEditar?->fecha_fin?->format('Y-m-d')) }}" class="form-control"></div>
                </div>
                <div class="form-row">
                    @foreach(['tematica' => 'Temática', 'objetivos' => 'Objetivos', 'justificacion' => 'Justificación', 'estrategias_tutor' => 'Estrategias del tutor', 'acciones' => 'Acciones', 'estrategias_tutorado' => 'Estrategias del tutorado'] as $field => $label)
                        <div class="form-group col-md-6 pat-rich-field">
                            <x-rich-text-editor :id="'semana-'.$field" :name="$field" :label="$label" :value="old($field, $semanaEditar?->{$field})" :required="$field !== 'estrategias_tutorado'" rows="5" maxlength="20000" />
                        </div>
                    @endforeach
                </div>
            @else
                <div class="form-row">
                    <div class="form-group col-md-6"><label for="desempeno-grupo">Grupo</label><select id="desempeno-grupo" name="id_grupo" class="form-control">@foreach($groups as $item)<option value="{{ $item->id }}" @selected((string) old('id_grupo') === (string) $item->id)>{{ $item->nombre }}</option>@endforeach</select></div>
                    @foreach(['eDesempeño' => 'Excelente', 'bDesempeño' => 'Bueno', 'arDesempeño' => 'Alto riesgo'] as $field => $label)
                        <div class="form-group col-md-2"><label for="desempeno-{{ $loop->index }}">{{ $label }}</label><input id="desempeno-{{ $loop->index }}" name="{{ $field }}" value="{{ old($field) }}" type="number" min="0" class="form-control" required></div>
                    @endforeach
                </div>
                <div class="form-group"><label id="desempeno-comentarios-label" for="desempeno-comentarios">Comentarios</label><x-rich-text-editor id="desempeno-comentarios" name="comentarios" label="Comentarios" :value="old('comentarios')" :required="false" rows="4" maxlength="20000" placeholder="Agrega contexto sobre el desempeño del grupo." /></div>
            @endif
            <div class="ui-form-actions">@if(($kind === 'semana' && $semanaEditar) || ($kind === 'pat' && $patEditar))<a href="{{ url('/admin/'.($kind === 'pat' ? 'pat' : 'semanas')) }}" class="btn btn-outline-secondary">Cancelar edición</a>@endif<button type="submit" class="btn btn-primary"><i class="fas fa-save" aria-hidden="true"></i> {{ ($kind === 'semana' && $semanaEditar) || ($kind === 'pat' && $patEditar) ? 'Guardar cambios' : ['pat' => 'Crear PAT', 'semana' => 'Crear semana', 'performance' => 'Crear desempeño'][$kind] }}</button></div>
        </div>
    </form>
    @if(in_array($kind, ['pat', 'semana'], true))
        </div>
    </details>
    @endif
    <x-ui.list-panel :title="$title" :paginator="$items">
        <table class="table ui-table">
            <thead><tr>
                @foreach(['pat' => ['Nombre', 'Semestre', 'Estado'], 'semana' => ['Número', 'Nombre', 'Fechas', 'PAT'], 'performance' => ['Grupo', 'Excelente', 'Bueno', 'Alto riesgo']][$kind] as $column)
                    <th scope="col">{{ $column }}</th>
                @endforeach
                <th scope="col" class="text-right">Acciones</th>
            </tr></thead>
            <tbody>
                @forelse($items as $item)
                    <tr>
                        @if($kind === 'pat')
                            <td><strong>{{ $item->nombre }}</strong><small class="d-block text-muted">{{ $item->semanas_count }} {{ $item->semanas_count === 1 ? 'semana programada' : 'semanas programadas' }}</small></td><td>{{ $item->semestre?->nombre }}</td><td><x-ui.status-badge :status="$item->estatus ? 'active' : 'inactive'" :label="$item->estatus ? 'Activo' : 'Inactivo'" /></td>
                        @elseif($kind === 'semana')
                            <td>{{ $item->num_semana }}</td><td><strong>{{ $item->nombre }}</strong><small class="d-block text-muted">{{ (int) $item->tipo_tutoria === 1 ? 'Individual' : 'Grupal' }}</small></td><td>{{ $item->fecha_inicio?->format('d/m/Y') ?? '—' }}@if($item->fecha_fin)<span class="text-muted"> a </span>{{ $item->fecha_fin->format('d/m/Y') }}@endif</td><td>{{ $item->pat?->nombre }}</td>
                        @else
                            <td><strong>{{ $item->grupo?->nombre }}</strong></td><td>{{ $item->eDesempeño }}</td><td>{{ $item->bDesempeño }}</td><td>{{ $item->arDesempeño }}</td>
                        @endif
                        <td><div class="ui-inline-actions">@if($kind === 'pat')<a href="{{ url('/admin/pat/'.$item->id) }}" class="btn btn-outline-primary"><i class="fas fa-eye" aria-hidden="true"></i> Ver PAT</a><a href="{{ url('/admin/pat?editar='.$item->id.'#pat-form') }}" class="btn btn-outline-secondary"><i class="fas fa-edit" aria-hidden="true"></i> Editar</a>@elseif($kind === 'semana')<a href="{{ url('/admin/semanas?editar='.$item->id.'#semana-form') }}" class="btn btn-outline-primary"><i class="fas fa-edit" aria-hidden="true"></i> Editar</a>@endif<form method="POST" action="{{ url('/admin/'.['pat' => 'pat', 'semana' => 'semanas', 'performance' => 'performance'][$kind].'/'.$item->id.'/delete') }}" onsubmit="return confirm('¿Eliminar este registro?')">@csrf<button type="submit" class="btn btn-outline-danger"><i class="fas fa-trash-alt" aria-hidden="true"></i> Eliminar</button></form></div></td>
                    </tr>
                @empty
                    <tr><td colspan="{{ in_array($kind, ['performance', 'semana'], true) ? 5 : 4 }}" class="ui-empty-state"><strong>Aún no hay registros</strong>Utiliza el formulario para agregar el primero.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.list-panel>
</div>
@endsection

@if($kind === 'semana')
@push('styles')
<style>
.pat-rich-field{margin-bottom:1.25rem}
#semana-form .ui-form-actions{justify-content:flex-end;gap:9px}
@media(max-width:767px){.pat-rich-field{width:100%}#semana-form .ui-form-actions{flex-direction:column-reverse}#semana-form .ui-form-actions .btn{width:100%}}
</style>
@endpush
@endif

@if(in_array($kind, ['pat', 'semana'], true))
@push('styles')
<style>
.ui-pat-create{overflow:hidden;border:1px solid var(--ui-border,#d8e3ef);border-radius:14px;background:#fff;box-shadow:0 5px 18px rgba(18,53,82,.04)}
.ui-pat-create__summary{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:18px 20px;cursor:pointer;list-style:none}
.ui-pat-create__summary::-webkit-details-marker{display:none}
.ui-pat-create__summary>span:first-child{display:flex;align-items:center;gap:14px;color:var(--ui-primary,#0b5a91)}
.ui-pat-create__summary>span:first-child>i{font-size:1.15rem}
.ui-pat-create__summary strong,.ui-pat-create__summary small{display:block}
.ui-pat-create__summary strong{color:var(--ui-primary,#0b3558);font-size:1rem}
.ui-pat-create__summary small{margin-top:3px;color:var(--ui-muted,#60758a)}
.ui-pat-create__summary>.btn{white-space:nowrap}
.ui-pat-create__body{padding:0 14px 14px}
.ui-pat-create__body .ui-form-card{margin-bottom:0!important;box-shadow:none}
.ui-pat-create__body .ui-form-card .card-body{padding:10px}
.ui-pat-create[open]>.ui-pat-create__summary{border-bottom:1px solid var(--ui-border,#d8e3ef)}
.ui-pat-create[open]>.ui-pat-create__summary>.btn{display:none}
.ui-pat-create:not([open])>.ui-pat-create__summary>span:first-child>i{display:none}
@media(max-width:600px){.ui-pat-create__summary{align-items:flex-start;padding:15px}.ui-pat-create__summary small{max-width:250px}.ui-pat-create__summary>.btn{padding:.45rem .65rem;font-size:.85rem}.ui-pat-create__body{padding:8px}}
.ui-week-import{border:1px solid var(--ui-border,#d8e3ef);border-radius:14px;box-shadow:0 5px 18px rgba(18,53,82,.04)}
.ui-week-import__heading{display:flex;align-items:center;gap:14px;margin-bottom:18px}
.ui-week-import__icon{display:grid;width:44px;height:44px;flex:0 0 44px;place-items:center;border-radius:12px;background:#eaf2f9;color:#0b5a91;font-size:1.05rem}
.ui-week-import__heading h2{margin:0;color:#123858;font-size:1.05rem;font-weight:700}
.ui-week-import__heading p{margin:4px 0 0;color:#60758a}
.ui-week-import__form{display:grid;grid-template-columns:minmax(220px,1fr) minmax(220px,1fr) auto;align-items:end;gap:14px}
.ui-week-import__form .form-group{margin:0}
.ui-week-import__actions{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:8px;padding-bottom:24px}
.ui-week-import__form .form-text{min-height:20px}
.ui-week-create .ui-form-card{scroll-margin-top:24px}
@media(max-width:900px){.ui-week-import__form{grid-template-columns:1fr 1fr}.ui-week-import__actions{grid-column:1/-1;justify-content:flex-start;padding-bottom:0}}
@media(max-width:600px){.ui-week-import__form{grid-template-columns:1fr}.ui-week-import__actions{grid-column:auto;flex-direction:column}.ui-week-import__actions .btn{width:100%}}
</style>
@endpush
@endif

@if($kind === 'semana')
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const formPanel = document.getElementById('semana-form');
    if (formPanel && window.location.hash === '#semana-form') {
        formPanel.open = true;
    }
});
</script>
@endpush
@endif
