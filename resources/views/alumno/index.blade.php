@extends('layouts.app')

@php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $alumnos */
    $campos = ['apellidop' => 'Apellido paterno', 'apellidom' => 'Apellido materno', 'nombres' => 'Nombres', 'matricula' => 'Matrícula', 'id' => 'ID'];
    $hayFiltros = collect(array_keys($campos))->contains(fn ($campo) => request()->filled($campo));
    $contexto = request()->only(['genero', 'fecha_nac', 'correo', 'telefono', 'ciudad']);
    $parametrosLimpiar = array_filter(array_merge(['id_grupo' => $grupoSeleccionado?->id], $contexto), fn ($valor) => $valor !== null && $valor !== '');
@endphp

@section('title', 'Alumnos')
@section('breadcrumbs')
    <li class="breadcrumb-item active" aria-current="page">Alumnos</li>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/alumnos.css') }}?v={{ filemtime(public_path('css/alumnos.css')) }}">
@endpush

@section('content')
<div class="alumno-index">
    <x-ui.page-header eyebrow="Gestión de alumnos" title="Alumnos" description="Listado de alumnos registrados.">
        <a class="btn btn-outline-primary" href="{{ route('alumno.importar') }}"><i class="fas fa-file-excel" aria-hidden="true"></i> Importar Excel</a>
        <a class="btn btn-primary" href="{{ url('/alumno/create'.($grupoSeleccionado ? '/'.$grupoSeleccionado->id : '')) }}"><i class="fas fa-user-plus" aria-hidden="true"></i> Nuevo alumno</a>
    </x-ui.page-header>

    <section class="alumnos-panel" aria-labelledby="alumnos-listado">
        <div class="alumnos-panel__heading">
            <div class="alumnos-panel__title">
                <span class="alumnos-panel__icon"><i class="fas fa-user-graduate" aria-hidden="true"></i></span>
                <div>
                    <h2 id="alumnos-listado">Directorio por grupo</h2>
                    <p>
                        @if($grupoSeleccionado)
                            {{ number_format($alumnos->total()) }} {{ $alumnos->total() === 1 ? 'alumno en este grupo' : 'alumnos en este grupo' }}
                        @else
                            Selecciona un grupo para consultar su lista de alumnos.
                        @endif
                    </p>
                </div>
            </div>
            <span class="alumnos-page-info">
                @if($grupoSeleccionado)
                    {{ $grupoSeleccionado->nombre }} · Página {{ $alumnos->currentPage() }} de {{ $alumnos->lastPage() }}
                @else
                    {{ $grupos->count() }} grupos disponibles
                @endif
            </span>
        </div>

        <form method="get" action="{{ url('/alumno/index') }}" id="alumno-grid" class="alumnos-filters" role="search" aria-label="Filtrar alumnos">
            @foreach ($contexto as $campo => $valor)
                <input type="hidden" name="{{ $campo }}" value="{{ $valor }}">
            @endforeach
            <div class="alumnos-filters__heading"><i class="fas fa-filter" aria-hidden="true"></i> Buscar alumnos <span>Primero selecciona el grupo que quieres consultar.</span></div>
            <div class="alumnos-group-filter">
                <label for="filtro-grupo">Grupo</label>
                <select class="form-control" id="filtro-grupo" name="id_grupo" required>
                    <option value="">Selecciona un grupo</option>
                    @foreach($grupos as $grupo)
                        <option value="{{ $grupo->id }}" @selected($grupoSeleccionado?->id === $grupo->id)>{{ $grupo->nombre }} · {{ $grupo->alumnos_count }} {{ $grupo->alumnos_count === 1 ? 'alumno' : 'alumnos' }}</option>
                    @endforeach
                </select>
                <small>El listado se ordena por apellido paterno, apellido materno y nombres.</small>
            </div>
            @if($grupoSeleccionado)
                <div class="alumnos-filters__fields">
                    @foreach ($campos as $campo => $etiqueta)
                        <div class="alumnos-filter">
                            <label for="filtro-{{ $campo }}">{{ $etiqueta }}</label>
                            <input type="text" class="form-control" id="filtro-{{ $campo }}" name="{{ $campo }}" value="{{ request()->query($campo) }}" placeholder="{{ $campo === 'id' ? 'Ej. 123' : 'Buscar…' }}" data-reset-on-group-change @if($campo === 'id') inputmode="numeric" @endif>
                        </div>
                    @endforeach
                </div>
                <div class="alumnos-filters__actions">
                    @if ($hayFiltros)
                        <a href="{{ url('/alumno/index').($parametrosLimpiar ? '?'.http_build_query($parametrosLimpiar) : '') }}" class="alumnos-clear"><i class="fas fa-times" aria-hidden="true"></i> Limpiar filtros</a>
                    @endif
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search" aria-hidden="true"></i> Buscar</button>
                </div>
            @endif
        </form>

        @if($grupoSeleccionado)
        <div class="table-responsive alumnos-table-wrap">
            <table class="table alumnos-table mb-0">
                <caption class="sr-only">Directorio de alumnos con matrícula y acciones de consulta, edición y eliminación.</caption>
                <thead>
                    <tr>
                        <th scope="col" class="alumnos-number">#</th>
                        <th scope="col">Alumno</th>
                        <th scope="col">Matrícula</th>
                        <th scope="col" class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($alumnos as $alumno)
                        <tr>
                            <td class="alumnos-number">{{ $alumnos->firstItem() + $loop->index }}</td>
                            <td>
                                <div class="alumnos-person">
                                    <span class="alumnos-avatar" aria-hidden="true">{{ mb_substr($alumno->apellidop, 0, 1) }}{{ mb_substr($alumno->nombres, 0, 1) }}</span>
                                    <div>
                                        <a class="alumnos-name" href="{{ url('/alumno/view/' . $alumno->id) }}">{{ $alumno->apellidop }} {{ $alumno->apellidom }} {{ $alumno->nombres }}</a>
                                        <span class="alumnos-id">ID: {{ $alumno->id }}</span>
                                    </div>
                                </div>
                            </td>
                            <td><span class="alumnos-matricula">{{ $alumno->matricula }}</span></td>
                            <td>
                                <div class="alumnos-row-actions">
                                    <a href="{{ url('/alumno/view/' . $alumno->id) }}" title="Ver alumno" aria-label="Ver a {{ $alumno->nombres }}" class="btn alumnos-action"><i class="fas fa-eye" aria-hidden="true"></i></a>
                                    <a href="{{ url('/alumno/update/' . $alumno->id) }}" title="Editar alumno" aria-label="Editar a {{ $alumno->nombres }}" class="btn alumnos-action"><i class="fas fa-pencil-alt" aria-hidden="true"></i></a>
                                    @if($alumno->user)
                                        <a href="{{ url('/admin/users?edit='.$alumno->user->id.'#account-form') }}" title="Actualizar usuario y contraseña" aria-label="Actualizar acceso de {{ $alumno->nombre_completo }}" class="btn alumnos-action"><i class="fas fa-key" aria-hidden="true"></i></a>
                                    @endif
                                    <form method="post" action="{{ url('/alumno/delete/' . $alumno->id) }}" class="js-form-confirm" data-confirm="¿Deseas eliminar este alumno?">
                                        @csrf
                                        <button type="submit" title="Eliminar alumno" aria-label="Eliminar a {{ $alumno->nombres }}" class="btn alumnos-action alumnos-action--delete"><i class="fas fa-trash-alt" aria-hidden="true"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="alumnos-empty">
                            <i class="fas fa-search" aria-hidden="true"></i>
                            <strong>No se encontraron alumnos</strong>
                            <p>{{ $hayFiltros ? 'Prueba con otros datos o limpia los filtros para ver más resultados.' : 'Agrega un alumno a este grupo o importa el listado desde Excel.' }}</p>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="alumnos-panel__footer">
            <p>Mostrando <strong>{{ $alumnos->firstItem() ?? 0 }}–{{ $alumnos->lastItem() ?? 0 }}</strong> de <strong>{{ number_format($alumnos->total()) }}</strong> alumnos</p>
            @if ($alumnos->hasPages())
                {{ $alumnos->withQueryString()->links() }}
            @endif
        </footer>
        @else
            <div class="alumnos-select-group" role="status"><span><i class="fas fa-users" aria-hidden="true"></i></span><strong>Selecciona un grupo para comenzar</strong><p>Elige un grupo en el menú de arriba y te mostraremos únicamente sus alumnos.</p></div>
        @endif
    </section>
</div>
@endsection

@push('scripts')
<script>
const alumnoFilterForm = document.getElementById('alumno-grid');
const alumnoGroupFilter = document.getElementById('filtro-grupo');
alumnoGroupFilter?.addEventListener('change', function () {
    alumnoFilterForm?.querySelectorAll('[data-reset-on-group-change]').forEach(function (field) { field.value = ''; });
    alumnoFilterForm?.requestSubmit();
});
document.querySelectorAll('.alumno-index .js-form-confirm').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});
</script>
@endpush
