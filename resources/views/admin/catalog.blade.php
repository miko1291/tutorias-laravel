@extends('layouts.app')
@section('title', $title)
@section('content')
<div class="ui-resource-page">
    @php
        $isCriteriaCatalog = $catalog === 'criterios';
        $isEditableCatalog = $editable ?? false;
    @endphp
    <x-ui.page-header :eyebrow="$isCriteriaCatalog ? 'Evaluación tutorial' : 'Catálogos'" :title="$isCriteriaCatalog ? 'Criterios de evaluación' : $title" :description="$isCriteriaCatalog ? 'Define los criterios que se utilizarán para evaluar el seguimiento tutorial.' : 'Consulta y agrega registros al catálogo.'" />
    <div class="{{ count($fields) <= 2 && !$isCriteriaCatalog ? 'ui-catalog-layout' : '' }}">
    <form method="POST" action="{{ url('/admin/catalogos/'.$catalog.($editItem ? '/'.$editItem->id : '').'/save') }}" class="card ui-form-card mb-4 {{ $isCriteriaCatalog ? 'criteria-form-card' : '' }}">
        @csrf
        <div class="card-body">
            <h2 class="ui-form-card__title"><i class="fas fa-{{ $editItem ? 'edit' : 'plus-circle' }}" aria-hidden="true"></i> {{ $editItem ? 'Editar registro' : ($isCriteriaCatalog ? 'Añadir criterio de evaluación' : 'Nuevo registro') }}</h2>
            <p class="ui-form-intro">{{ $editItem ? 'Actualiza los datos y guarda los cambios.' : ($isCriteriaCatalog ? 'Asigna un nombre breve y describe qué se evaluará.' : 'Completa los datos para agregar un registro al catálogo.') }}</p>
            <div class="form-row">
                @foreach($fields as $field => $rules)
                    @php
                        $label = ['nombre' => $isCriteriaCatalog ? 'Nombre del criterio' : 'Nombre', 'descripcion' => 'Descripción', 'letra_key' => 'Letra del grupo', 'letra_periodo' => 'Letra del periodo', 'id_estatus' => 'Estatus', 'id_ciclo' => 'Ciclo escolar', 'date_start' => 'Fecha de inicio', 'date_end' => 'Fecha de fin', 'fecha_inicial' => 'Fecha de inicio', 'fecha_final' => 'Fecha de fin'][$field] ?? ucfirst(str_replace('_', ' ', $field));
                        $type = str_contains($field, 'fecha') || str_contains($field, 'date_') ? 'date' : (in_array('integer', $rules, true) ? 'number' : 'text');
                        $currentValue = old($field, data_get($editItem, $field));
                        if ($currentValue instanceof \DateTimeInterface) $currentValue = $currentValue->format('Y-m-d');
                    @endphp
                    <div class="form-group {{ $isCriteriaCatalog ? 'col-12' : 'col-md-4' }}">
                        @if($field === 'descripcion' && $isCriteriaCatalog)
                            <label id="catalog-descripcion-label" for="catalog-descripcion">{{ $label }}</label>
                            <x-rich-text-editor id="catalog-descripcion" name="descripcion" label="Descripción" :value="old('descripcion')" :required="false" rows="8" maxlength="20000" placeholder="Describe el propósito y los aspectos que se tomarán en cuenta." />
                        @else
                        <label for="catalog-{{ $field }}">{{ $label }}</label>
                        @if($field === 'letra_periodo')
                            <select class="form-control @error($field) is-invalid @enderror" id="catalog-{{ $field }}" name="{{ $field }}" required>
                                <option value="">Selecciona el bloque escolar</option>
                                <option value="A" @selected($currentValue === 'A')>Bloque A · Semestres 2, 4 y 6</option>
                                <option value="B" @selected($currentValue === 'B')>Bloque B · Semestres 1, 3 y 5</option>
                            </select>
                        @elseif($field === 'id_estatus')
                            <select class="form-control @error($field) is-invalid @enderror" id="catalog-{{ $field }}" name="{{ $field }}" required>
                                <option value="">Selecciona un estatus</option>
                                @foreach($statuses as $status)<option value="{{ $status->id }}" @selected((string) $currentValue === (string) $status->id)>{{ $status->nombre }}</option>@endforeach
                            </select>
                        @elseif($field === 'id_ciclo')
                            <select class="form-control @error($field) is-invalid @enderror" id="catalog-{{ $field }}" name="{{ $field }}" required @disabled($cycles->isEmpty())>
                                <option value="">{{ $cycles->isEmpty() ? 'Primero crea un ciclo escolar' : 'Selecciona un ciclo escolar' }}</option>
                                @foreach($cycles as $cycle)
                                    <option value="{{ $cycle->id }}" @selected((string) $currentValue === (string) $cycle->id)>{{ $cycle->nombre }} · {{ $cycle->fecha_inicial->format('d/m/Y') }} – {{ $cycle->fecha_final->format('d/m/Y') }}</option>
                                @endforeach
                            </select>
                        @else
                            <input class="form-control @error($field) is-invalid @enderror" id="catalog-{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ $currentValue }}" @required(in_array('required', $rules, true))>
                        @endif
                        @endif
                        @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                @endforeach
            </div>
            @if($catalog === 'periodos' && $cycles->isEmpty())
                <p class="small text-muted mb-3">Para agregar periodos, primero registra un ciclo escolar en el catálogo de ciclos.</p>
            @endif
            <div class="ui-form-actions"><button class="btn btn-primary" type="submit" @disabled($catalog === 'periodos' && $cycles->isEmpty())><i class="fas fa-save" aria-hidden="true"></i> {{ $editItem ? 'Guardar cambios' : ($isCriteriaCatalog ? 'Guardar criterio' : 'Crear registro') }}</button>@if($editItem)<a class="btn btn-outline-secondary" href="{{ url('/admin/catalogos/'.$catalog) }}">Cancelar</a>@endif</div>
        </div>
    </form>
    <x-ui.list-panel :title="$isCriteriaCatalog ? 'Criterios registrados' : 'Registros del catálogo'" :paginator="$items">
        <table class="table ui-table">
            <thead><tr>
                @foreach(array_keys($fields) as $field)
                    <th scope="col">{{ ['nombre' => $isCriteriaCatalog ? 'Nombre del criterio' : 'Nombre', 'descripcion' => 'Descripción', 'letra_key' => 'Letra del grupo', 'num_semestre' => 'Semestre', 'id_estatus' => 'Estatus', 'id_ciclo' => 'Ciclo escolar', 'date_start' => 'Inicio', 'date_end' => 'Fin'][$field] ?? ucfirst(str_replace('_', ' ', $field)) }}</th>
                @endforeach
                <th scope="col" class="text-right">Acciones</th>
            </tr></thead>
            <tbody>
                @forelse($items as $item)
                    <tr>
                        @foreach(array_keys($fields) as $field)
                            @if($isCriteriaCatalog && $field === 'descripcion')
                                <td class="criterion-description-cell"><div class="rich-text-output">{!! \App\Support\RichTextSanitizer::clean($item->$field) ?: '—' !!}</div></td>
                            @elseif($isEditableCatalog && $field === 'id_estatus')
                                <td>{{ $item->estatus?->nombre ?? '—' }}</td>
                            @elseif($catalog === 'periodos' && $field === 'id_ciclo')
                                <td>{{ $item->ciclo?->nombre ?? '—' }}</td>
                            @elseif($catalog === 'periodos' && $field === 'letra_periodo')
                                <td><span class="badge badge-light">Bloque {{ $item->letra_periodo }} · {{ $item->letra_periodo === 'A' ? '2, 4 y 6' : '1, 3 y 5' }}</span></td>
                            @else
                                <td>{{ $item->$field }}</td>
                            @endif
                        @endforeach
                        <td><div class="ui-inline-actions">@if($isEditableCatalog)<a class="btn btn-outline-primary" href="{{ url('/admin/catalogos/'.$catalog.'?editar='.$item->id) }}"><i class="fas fa-edit" aria-hidden="true"></i> Editar</a>@endif<form method="POST" action="{{ url('/admin/catalogos/'.$catalog.'/'.$item->id.'/delete') }}" onsubmit="return confirm('¿Eliminar este registro del catálogo?')">@csrf<button type="submit" class="btn btn-outline-danger"><i class="fas fa-trash-alt" aria-hidden="true"></i> Eliminar</button></form></div></td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($fields) + 1 }}" class="ui-empty-state"><strong>Aún no hay registros</strong>Agrega el primer registro con el formulario de arriba.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.list-panel>
    </div>
</div>
@endsection

@push('styles')
<style>
.criteria-form-card{width:100%;max-width:none}
.criterion-description-cell{min-width:260px;max-width:620px}
.criterion-description-cell .rich-text-output{max-height:180px;overflow:auto}
.criterion-description-cell .rich-text-output ul,.criterion-description-cell .rich-text-output ol{padding-left:1.25rem}
</style>
@endpush
