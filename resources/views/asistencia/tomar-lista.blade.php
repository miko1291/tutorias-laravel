@extends('layouts.app')
@section('title', 'Tomar lista')
@section('content')
<div class="ui-resource-page attendance-take-list">
    <x-ui.page-header eyebrow="Seguimiento tutorial" title="Tomar lista" :description="$grupo->nombre">
        <a class="btn btn-outline-primary" href="{{ route('asistencia.index', ['id_grupo' => $grupo->id]) }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Volver al historial</a>
    </x-ui.page-header>
    <form method="POST" enctype="multipart/form-data">
        @csrf
        <div class="card ui-form-card mb-4"><div class="card-body">
            <h2 class="ui-form-card__title"><i class="fas fa-calendar-check" aria-hidden="true"></i> Fecha de asistencia</h2>
            <p class="ui-form-intro">Selecciona la fecha y marca a los alumnos presentes antes de guardar.</p>
            <div class="form-group ui-attendance-date mb-0">
                <label for="fecha">Fecha del pase de lista</label>
                <input class="form-control @error('fecha') is-invalid @enderror" id="fecha" name="fecha" type="date" value="{{ old('fecha', $fecha) }}" required>
                @error('fecha')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="attendance-toolbar">
                <div class="attendance-toolbar-note" id="attendanceSelectionCount" role="status" aria-live="polite"></div>
                <div class="attendance-toolbar-actions">
                    <label class="mb-0 mr-2" for="attendanceGenderFilter">Filtrar lista</label>
                    <select class="form-control" id="attendanceGenderFilter" style="width:auto"><option value="">Todos los géneros</option><option value="0">Masculino</option><option value="1">Femenino</option></select>
                    <button class="btn btn-outline-primary" id="selectAllPresent" type="button" @disabled($grupo->alumnos->isEmpty())><i class="fas fa-check-double" aria-hidden="true"></i> <span>Seleccionar todos</span></button>
                </div>
            </div>
        </div></div>
        <x-ui.list-panel title="Lista del grupo">
            <table class="table ui-table attendance-table">
                <thead><tr><th scope="col">Alumno</th><th scope="col">Género</th><th scope="col">Asistencia</th><th scope="col">Observación de falta</th><th scope="col">Evidencia</th></tr></thead>
                <tbody>
                    @forelse ($grupo->alumnos as $alumno)
                        <tr data-gender="{{ (int) $alumno->genero }}"><td><strong>{{ $alumno->nombre_completo }}</strong><small class="d-block text-muted">{{ $alumno->matricula }}</small></td>
                            <td>{{ $alumno->genero != 0 ? 'Femenino' : 'Masculino' }}</td>
                            <td>
                                @php
                                    $estadoActual = old('estado.'.$alumno->id, $asistencias[$alumno->id] ?? 0);
                                @endphp
                                <div class="ui-attendance-options" role="radiogroup" aria-label="Asistencia de {{ $alumno->nombre_completo }}">
                                    <label class="ui-attendance-option is-present" for="presente-{{ $alumno->id }}"><input id="presente-{{ $alumno->id }}" type="radio" name="estado[{{ $alumno->id }}]" value="1" @checked((string) $estadoActual === '1')> Presente</label>
                                    <label class="ui-attendance-option is-absent" for="ausente-{{ $alumno->id }}"><input id="ausente-{{ $alumno->id }}" type="radio" name="estado[{{ $alumno->id }}]" value="0" @checked((string) $estadoActual === '0')> Ausente</label>
                                </div>
                            </td>
                            <td><input class="form-control" type="text" name="observacion[{{ $alumno->id }}]" maxlength="2000" value="{{ old('observacion.'.$alumno->id) }}" placeholder="Motivo o seguimiento" aria-label="Observación de falta para {{ $alumno->nombre_completo }}"></td>
                            <td><input class="form-control-file" type="file" name="evidencia[{{ $alumno->id }}]" accept=".jpg,.jpeg,.png,.pdf" aria-label="Adjuntar evidencia de {{ $alumno->nombre_completo }}"><small class="text-muted">PDF/JPG/PNG, máx. 5 MB</small></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="ui-empty-state"><strong>Este grupo aún no tiene alumnos</strong>Asigna alumnos al grupo para registrar la asistencia.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-ui.list-panel>
        <div class="attendance-sticky-actions">
            <div class="attendance-sticky-actions-inner">
                <div class="attendance-sticky-summary"><strong>Lista de asistencia</strong><small id="attendanceStickyCount" aria-live="polite"></small></div>
                <div class="attendance-sticky-buttons">
                    <a class="btn btn-outline-secondary" href="{{ route('asistencia.index', ['id_grupo' => $grupo->id]) }}">Cancelar</a>
                    <button class="btn btn-primary" type="submit" @disabled($grupo->alumnos->isEmpty())><i class="fas fa-save" aria-hidden="true"></i> Registrar asistencia</button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
@push('scripts')
<script>
(() => {
    const checkboxes = [...document.querySelectorAll('.attendance-table input[type="radio"][value="1"]')];
    const selectAll = document.getElementById('selectAllPresent');
    const count = document.getElementById('attendanceSelectionCount');
    const genderFilter = document.getElementById('attendanceGenderFilter');
    if (!selectAll || !count) return;

    const refresh = () => {
        const selected = checkboxes.filter(input => input.checked).length;
        const allSelected = checkboxes.length > 0 && selected === checkboxes.length;
        count.textContent = `${selected} de ${checkboxes.length} alumnos marcados como presentes`;
        document.getElementById('attendanceStickyCount').textContent = `${selected} de ${checkboxes.length} presentes`;
        selectAll.querySelector('span').textContent = allSelected ? 'Desmarcar todos' : 'Seleccionar todos';
        selectAll.setAttribute('aria-pressed', allSelected ? 'true' : 'false');
        selectAll.classList.toggle('is-selected', allSelected);
    };

    selectAll.addEventListener('click', () => {
        const allSelected = checkboxes.length > 0 && checkboxes.every(input => input.checked);
        checkboxes.forEach(input => {
            input.checked = !allSelected;
            if (input.checked) input.dispatchEvent(new Event('change', { bubbles: true }));
            else document.getElementById(input.id.replace('presente-', 'ausente-')).checked = true;
        });
        refresh();
    });
    genderFilter?.addEventListener('change', () => {
        document.querySelectorAll('.attendance-table tbody tr[data-gender]').forEach(row => {
            row.hidden = genderFilter.value !== '' && row.dataset.gender !== genderFilter.value;
        });
    });
    document.querySelectorAll('.attendance-table input[type="radio"]').forEach(input => input.addEventListener('change', refresh));
    refresh();
})();
</script>
@endpush
@push('styles')
<style>
.attendance-take-list{padding-bottom:110px}
.attendance-toolbar{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-top:20px;padding-top:18px;border-top:1px solid #e5ebf1}
.attendance-toolbar-note{color:#6f8295;font-size:.84rem}
.attendance-toolbar-actions{display:flex;align-items:center;justify-content:flex-end;flex-wrap:wrap;gap:10px}
.attendance-toolbar-actions .btn{white-space:nowrap}
.attendance-toolbar-actions .btn.is-selected{border-color:#c7d8e8;background:#eef4f9;color:#45617b}
.attendance-toolbar-actions .btn>i{margin-right:5px}
.attendance-table{min-width:600px}
.attendance-table tbody td:last-child{width:42%;}
.ui-attendance-options{display:flex;align-items:center;flex-wrap:wrap;gap:10px}
.ui-attendance-option{display:inline-flex;align-items:center;gap:7px;margin:0;padding:7px 11px;border:1px solid #dce5ee;border-radius:999px;background:#f8fafc;color:#47617a;font-size:.84rem;font-weight:600;cursor:pointer;transition:background-color .15s,border-color .15s,color .15s}
.ui-attendance-option input{width:16px;height:16px;margin:0;accent-color:#1c68a2}
.ui-attendance-option.is-present:has(input:checked){border-color:#b5e0c6;background:#eaf7ef;color:#187348}
.ui-attendance-option.is-present input{accent-color:#218653}
.ui-attendance-option.is-absent:has(input:checked){border-color:#e7c9c9;background:#fff1f1;color:#a33d3d}
.ui-attendance-option.is-absent input{accent-color:#b74747}
.attendance-sticky-actions{position:fixed;right:0;bottom:0;left:0;z-index:1020;border-top:1px solid #dce5ee;background:rgba(255,255,255,.97);box-shadow:0 -8px 24px rgba(20,48,75,.09);backdrop-filter:blur(10px)}
.attendance-sticky-actions-inner{display:flex;width:min(100%,1320px);min-height:76px;align-items:center;justify-content:space-between;gap:20px;margin:auto;padding:12px 24px}
.attendance-sticky-summary{display:flex;flex-direction:column;gap:3px;color:#173b5d}
.attendance-sticky-summary strong{font-size:.9rem}
.attendance-sticky-summary small{color:#6c8094;font-size:.8rem}
.attendance-sticky-buttons{display:flex;align-items:center;gap:10px}
.attendance-sticky-buttons .btn{white-space:nowrap}
@media(max-width:700px){.attendance-toolbar{align-items:stretch;flex-direction:column}.attendance-toolbar-actions{justify-content:stretch}.attendance-toolbar-actions .btn{flex:1}}
@media(max-width:600px){.attendance-sticky-actions-inner{min-height:68px;padding:10px 14px}.attendance-sticky-summary strong{font-size:.8rem}.attendance-sticky-summary small{font-size:.72rem}.attendance-sticky-buttons{gap:7px}.attendance-sticky-buttons .btn{padding:8px 10px;font-size:.78rem}}
@media(max-width:480px){.attendance-toolbar-actions{flex-direction:column}.attendance-toolbar-actions .btn{width:100%}.attendance-sticky-actions-inner{align-items:stretch;flex-direction:column;gap:8px}.attendance-sticky-summary{flex-direction:row;justify-content:space-between;align-items:center}.attendance-sticky-buttons{display:grid;grid-template-columns:auto 1fr}.attendance-sticky-buttons .btn{width:100%}.attendance-take-list{padding-bottom:130px}.ui-attendance-options{gap:6px}.ui-attendance-option{padding:6px 9px;font-size:.8rem}}
</style>
@endpush
