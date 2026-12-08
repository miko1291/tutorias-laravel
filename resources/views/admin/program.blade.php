@extends('layouts.app')
@section('title', $title)
@section('breadcrumbs')
    <li class="breadcrumb-item active" aria-current="page">{{ $title }}</li>
@endsection
@php
    $semanaEditar = $semanaEditar ?? null;
    $formTitle = $kind === 'semana' && $semanaEditar
        ? 'Editar semana del PAT'
        : ['pat' => 'Crear programa de acción tutorial', 'semana' => 'Crear semana del PAT', 'performance' => 'Registrar desempeño'][$kind];
    $formAction = $kind === 'semana' && $semanaEditar
        ? url('/admin/semanas/'.$semanaEditar->id.'/save')
        : url('/admin/'.['pat' => 'pat', 'semana' => 'semanas', 'performance' => 'performance'][$kind].'/save');
@endphp
@section('content')
<div class="ui-resource-page">
    <x-ui.page-header eyebrow="Administración académica" :title="$title" description="Registra las actividades y los resultados de los grupos." />
    <form method="POST" action="{{ $formAction }}" class="card ui-form-card mb-4" @if($kind === 'semana') id="semana-form" @endif>
        @csrf
        <div class="card-body">
            <h2 class="ui-form-card__title"><i class="fas {{ $kind === 'semana' && $semanaEditar ? 'fa-edit' : 'fa-plus-circle' }}" aria-hidden="true"></i> {{ $formTitle }}</h2>
            <p class="ui-form-intro">{{ $kind === 'semana' ? 'Da formato al contenido con negritas, listas y subtítulos para que sea más claro al consultarlo.' : 'Completa los campos y guarda el registro.' }}</p>
            @if($errors->any())
                <div class="alert alert-danger" role="alert"><strong>Revisa los campos del formulario.</strong><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            @if($kind === 'pat')
                <div class="form-row">
                    <div class="form-group col-md-4"><label for="pat-semestre">Semestre</label><select id="pat-semestre" name="id_semestre" class="form-control">@foreach($semestres as $item)<option value="{{ $item->id }}" @selected((string) old('id_semestre') === (string) $item->id)>{{ $item->nombre }}</option>@endforeach</select></div>
                    <div class="form-group col-md-6"><label for="pat-nombre">Nombre del programa</label><input id="pat-nombre" name="nombre" class="form-control" value="{{ old('nombre') }}" required></div>
                    <div class="form-group col-md-2"><label for="pat-estatus">Estado</label><select id="pat-estatus" name="estatus" class="form-control"><option value="1" @selected((string) old('estatus', '1') === '1')>Activo</option><option value="0" @selected((string) old('estatus', '1') === '0')>Inactivo</option></select></div>
                </div>
                <div class="form-group"><label for="pat-descripcion">Descripción</label><textarea id="pat-descripcion" name="descripcion" class="form-control" placeholder="Describe el propósito del programa.">{{ old('descripcion') }}</textarea></div>
            @elseif($kind === 'semana')
                <div class="form-row">
                    <div class="form-group col-md-2"><label for="semana-numero">Número de semana</label><input id="semana-numero" name="num_semana" value="{{ old('num_semana', $semanaEditar?->num_semana) }}" type="number" min="1" class="form-control" required></div>
                    <div class="form-group col-md-4"><label for="semana-nombre">Nombre</label><input id="semana-nombre" name="nombre" value="{{ old('nombre', $semanaEditar?->nombre) }}" class="form-control" required></div>
                    <div class="form-group col-md-4"><label for="semana-pat">Programa de acción tutorial</label><select id="semana-pat" name="id_pat" class="form-control">@foreach($pats as $item)<option value="{{ $item->id }}" @selected((string) old('id_pat', $semanaEditar?->id_pat) === (string) $item->id)>{{ $item->nombre }}</option>@endforeach</select></div>
                    <div class="form-group col-md-2"><label for="semana-tipo">Tipo de tutoría</label><input id="semana-tipo" name="tipo_tutoria" value="{{ old('tipo_tutoria', $semanaEditar?->tipo_tutoria) }}" type="number" class="form-control" required></div>
                </div>
                <div class="form-row">
                    @foreach(['tematica' => 'Temática', 'objetivos' => 'Objetivos', 'justificacion' => 'Justificación', 'estrategias_tutor' => 'Estrategias del tutor', 'acciones' => 'Acciones', 'estrategias_tutorado' => 'Estrategias del tutorado'] as $field => $label)
                        <div class="form-group col-md-6 pat-rich-field">
                            <label id="semana-{{ $field }}-label" for="semana-{{ $field }}">{{ $label }}{{ $field === 'estrategias_tutorado' ? ' (opcional)' : '' }}</label>
                            <div class="pat-rich-editor" data-rich-editor>
                                <div class="pat-rich-editor__toolbar" role="toolbar" aria-label="Formato de {{ strtolower($label) }}" hidden>
                                    <button type="button" data-command="bold" title="Negrita" aria-label="Negrita"><strong>B</strong></button>
                                    <button type="button" data-command="italic" title="Cursiva" aria-label="Cursiva"><em>I</em></button>
                                    <button type="button" data-command="underline" title="Subrayado" aria-label="Subrayado"><u>U</u></button>
                                    <span class="pat-rich-editor__separator" aria-hidden="true"></span>
                                    <button type="button" data-command="insertUnorderedList" title="Lista con viñetas" aria-label="Lista con viñetas"><i class="fas fa-list-ul" aria-hidden="true"></i></button>
                                    <button type="button" data-command="insertOrderedList" title="Lista numerada" aria-label="Lista numerada"><i class="fas fa-list-ol" aria-hidden="true"></i></button>
                                    <button type="button" data-command="formatBlock" data-value="h3" title="Subtítulo" aria-label="Subtítulo"><strong>H</strong></button>
                                    <button type="button" data-command="formatBlock" data-value="blockquote" title="Cita" aria-label="Cita"><i class="fas fa-quote-right" aria-hidden="true"></i></button>
                                    <span class="pat-rich-editor__separator" aria-hidden="true"></span>
                                    <button type="button" data-command="undo" title="Deshacer" aria-label="Deshacer"><i class="fas fa-undo" aria-hidden="true"></i></button>
                                    <button type="button" data-command="redo" title="Rehacer" aria-label="Rehacer"><i class="fas fa-redo" aria-hidden="true"></i></button>
                                    <button type="button" data-command="removeFormat" title="Quitar formato" aria-label="Quitar formato"><i class="fas fa-eraser" aria-hidden="true"></i></button>
                                </div>
                                <textarea id="semana-{{ $field }}" name="{{ $field }}" class="form-control pat-rich-editor__source" data-rich-source rows="5" placeholder="Escribe {{ strtolower($label) }}..." @required($field !== 'estrategias_tutorado')>{{ old($field, $semanaEditar?->{$field}) }}</textarea>
                                <div class="pat-rich-editor__surface" data-rich-surface contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="semana-{{ $field }}-label" data-placeholder="Escribe {{ strtolower($label) }}..." hidden></div>
                            </div>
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
                <div class="form-group"><label for="desempeno-comentarios">Comentarios</label><textarea id="desempeno-comentarios" name="comentarios" class="form-control" placeholder="Agrega contexto sobre el desempeño del grupo.">{{ old('comentarios') }}</textarea></div>
            @endif
            <div class="ui-form-actions">@if($kind === 'semana' && $semanaEditar)<a href="{{ url('/admin/semanas') }}" class="btn btn-outline-secondary">Cancelar edición</a>@endif<button type="submit" class="btn btn-primary"><i class="fas fa-save" aria-hidden="true"></i> {{ $kind === 'semana' && $semanaEditar ? 'Guardar cambios' : ['pat' => 'Crear PAT', 'semana' => 'Crear semana', 'performance' => 'Crear desempeño'][$kind] }}</button></div>
        </div>
    </form>
    <x-ui.list-panel :title="$title" :paginator="$items">
        <table class="table ui-table">
            <thead><tr>
                @foreach(['pat' => ['Nombre', 'Semestre', 'Estado'], 'semana' => ['Número', 'Nombre', 'PAT'], 'performance' => ['Grupo', 'Excelente', 'Bueno', 'Alto riesgo']][$kind] as $column)
                    <th scope="col">{{ $column }}</th>
                @endforeach
                <th scope="col" class="text-right">Acciones</th>
            </tr></thead>
            <tbody>
                @forelse($items as $item)
                    <tr>
                        @if($kind === 'pat')
                            <td><strong>{{ $item->nombre }}</strong></td><td>{{ $item->semestre?->nombre }}</td><td><x-ui.status-badge :status="$item->estatus ? 'active' : 'inactive'" :label="$item->estatus ? 'Activo' : 'Inactivo'" /></td>
                        @elseif($kind === 'semana')
                            <td>{{ $item->num_semana }}</td><td><strong>{{ $item->nombre }}</strong></td><td>{{ $item->pat?->nombre }}</td>
                        @else
                            <td><strong>{{ $item->grupo?->nombre }}</strong></td><td>{{ $item->eDesempeño }}</td><td>{{ $item->bDesempeño }}</td><td>{{ $item->arDesempeño }}</td>
                        @endif
                        <td><div class="ui-inline-actions">@if($kind === 'semana')<a href="{{ url('/admin/semanas?editar='.$item->id.'#semana-form') }}" class="btn btn-outline-primary"><i class="fas fa-edit" aria-hidden="true"></i> Editar</a>@endif<form method="POST" action="{{ url('/admin/'.['pat' => 'pat', 'semana' => 'semanas', 'performance' => 'performance'][$kind].'/'.$item->id.'/delete') }}" onsubmit="return confirm('¿Eliminar este registro?')">@csrf<button type="submit" class="btn btn-outline-danger"><i class="fas fa-trash-alt" aria-hidden="true"></i> Eliminar</button></form></div></td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $kind === 'performance' ? 5 : 4 }}" class="ui-empty-state"><strong>Aún no hay registros</strong>Utiliza el formulario para agregar el primero.</td></tr>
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
.pat-rich-editor{overflow:hidden;border:1px solid #cbd9e7;border-radius:9px;background:#fff;transition:border-color .15s ease,box-shadow .15s ease}
.pat-rich-editor:focus-within{border-color:#4a83b5;box-shadow:0 0 0 3px #4a83b526}
.pat-rich-editor__toolbar{display:flex;align-items:center;flex-wrap:wrap;gap:4px;padding:7px;border-bottom:1px solid #dce6ef;background:#f5f8fb}
.pat-rich-editor__toolbar[hidden],.pat-rich-editor__surface[hidden]{display:none!important}
.pat-rich-editor__toolbar button{display:inline-grid;place-items:center;min-width:34px;height:32px;padding:0 8px;border:1px solid transparent;border-radius:6px;background:transparent;color:#244865;font-size:13px;cursor:pointer}
.pat-rich-editor__toolbar button:hover,.pat-rich-editor__toolbar button:focus-visible{border-color:#cbd9e7;background:#fff;color:#063b67;outline:none}
.pat-rich-editor__separator{height:22px;margin:0 3px;border-left:1px solid #d5e0ea}
.pat-rich-editor__source{min-height:112px;border:0!important;resize:vertical;box-shadow:none!important}
.pat-rich-editor.is-ready .pat-rich-editor__source{display:none}
.pat-rich-editor__surface{min-height:112px;padding:10px 12px;color:#20384f;font-size:.95rem;line-height:1.55;outline:none;overflow-wrap:anywhere}
.pat-rich-editor__surface:empty:before{content:attr(data-placeholder);color:#7d8fa0;pointer-events:none}
.pat-rich-editor__surface p,.pat-rich-editor__surface div{margin:0 0 .55rem}.pat-rich-editor__surface p:last-child,.pat-rich-editor__surface div:last-child{margin-bottom:0}
.pat-rich-editor__surface h3{margin:.4rem 0;font-size:1.02rem;font-weight:750}
.pat-rich-editor__surface ul,.pat-rich-editor__surface ol{margin:.35rem 0;padding-left:1.6rem}
.pat-rich-editor__surface blockquote{margin:.45rem 0;padding:.35rem .75rem;border-left:3px solid #8baac5;background:#f4f8fb;color:#526c84}
.pat-rich-editor__surface:focus-visible{outline:none}
#semana-form .ui-form-actions{justify-content:flex-end;gap:9px}
@media(max-width:767px){.pat-rich-editor__toolbar{gap:3px}.pat-rich-editor__toolbar button{min-width:32px}.pat-rich-field{width:100%}#semana-form .ui-form-actions{flex-direction:column-reverse}#semana-form .ui-form-actions .btn{width:100%}}
</style>
@endpush
@push('scripts')
<script>
(() => {
    const form = document.getElementById('semana-form');
    if (!form) return;
    const allowedTags = new Set(['P', 'DIV', 'BR', 'STRONG', 'B', 'EM', 'I', 'U', 'UL', 'OL', 'LI', 'H3', 'BLOCKQUOTE']);
    const blockedTags = new Set(['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED', 'SVG', 'MATH']);
    const sanitize = html => {
        if (html && !/<\s*\/?\s*[a-z][^>]*>/i.test(html)) {
            const escaped = html.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;');
            html = `<p>${escaped.replace(/\r\n?|\n/g, '<br>')}</p>`;
        }
        const parsed = new DOMParser().parseFromString(html, 'text/html');
        const cleanNode = node => {
            if (node.nodeType === Node.TEXT_NODE) return document.createTextNode(node.textContent || '');
            if (node.nodeType !== Node.ELEMENT_NODE || blockedTags.has(node.tagName)) return document.createDocumentFragment();
            const fragment = document.createDocumentFragment();
            [...node.childNodes].forEach(child => fragment.append(cleanNode(child)));
            if (!allowedTags.has(node.tagName)) return fragment;
            const element = document.createElement(node.tagName.toLowerCase());
            element.append(fragment);
            return element;
        };
        const result = document.createDocumentFragment();
        [...parsed.body.childNodes].forEach(node => result.append(cleanNode(node)));
        const container = document.createElement('div');
        container.append(result);
        return container.innerHTML;
    };

    form.querySelectorAll('[data-rich-editor]').forEach(editor => {
        const source = editor.querySelector('[data-rich-source]');
        const surface = editor.querySelector('[data-rich-surface]');
        const toolbar = editor.querySelector('.pat-rich-editor__toolbar');
        if (!source || !surface || !toolbar) return;

        surface.innerHTML = sanitize(source.value);
        source.required = false;
        source.hidden = true;
        surface.hidden = false;
        toolbar.hidden = false;
        editor.classList.add('is-ready');

        toolbar.addEventListener('mousedown', event => {
            if (event.target.closest('button')) event.preventDefault();
        });
        toolbar.addEventListener('click', event => {
            const button = event.target.closest('button[data-command]');
            if (!button) return;
            surface.focus();
            document.execCommand(button.dataset.command, false, button.dataset.value || null);
            source.value = sanitize(surface.innerHTML);
        });
        surface.addEventListener('input', () => {
            surface.removeAttribute('aria-invalid');
            source.value = sanitize(surface.innerHTML);
        });
        surface.addEventListener('paste', event => {
            event.preventDefault();
            const text = event.clipboardData?.getData('text/plain') || '';
            document.execCommand('insertText', false, text);
            source.value = sanitize(surface.innerHTML);
        });
    });

    form.addEventListener('submit', event => {
        let firstInvalid = null;
        form.querySelectorAll('[data-rich-editor]').forEach(editor => {
            const source = editor.querySelector('[data-rich-source]');
            const surface = editor.querySelector('[data-rich-surface]');
            if (!source || !surface || surface.hidden) return;
            source.value = sanitize(surface.innerHTML);
            if (source.name !== 'estrategias_tutorado' && !surface.innerText.trim()) firstInvalid ||= surface;
        });
        if (firstInvalid) {
            event.preventDefault();
            firstInvalid.focus();
            firstInvalid.setAttribute('aria-invalid', 'true');
            firstInvalid.closest('.pat-rich-field')?.querySelector('label')?.scrollIntoView({behavior: 'smooth', block: 'center'});
        }
    });
})();
</script>
@endpush
@endif
