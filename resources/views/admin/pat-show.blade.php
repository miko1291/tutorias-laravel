@extends('layouts.app')
@section('title', $pat->nombre)
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ url('/admin/pat') }}">Programas de acción tutorial</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $pat->nombre }}</li>
@endsection
@section('content')
<div class="ui-resource-page ui-pat-detail-page">
    <x-ui.page-header eyebrow="Administración académica" :title="$pat->nombre" :description="$pat->semestre?->nombre ?? 'Programa de acción tutorial'">
        <a href="{{ url('/admin/pat') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left" aria-hidden="true"></i> Volver a programas</a>
        <a href="{{ url('/admin/pat?editar='.$pat->id.'#pat-form') }}" class="btn btn-outline-primary"><i class="fas fa-edit" aria-hidden="true"></i> Editar PAT</a>
        <a href="{{ url('/admin/semanas?pat='.$pat->id.'#semana-form') }}" class="btn btn-primary"><i class="fas fa-plus" aria-hidden="true"></i> Agregar semana</a>
    </x-ui.page-header>

    <section class="card ui-pat-overview mb-4" aria-labelledby="pat-overview-title">
        <div class="card-body">
            <div class="ui-pat-overview__heading">
                <div><span class="ui-pat-overview__eyebrow">Programa de acción tutorial</span><h2 id="pat-overview-title">{{ $pat->nombre }}</h2></div>
                <x-ui.status-badge :status="$pat->estatus ? 'active' : 'inactive'" :label="$pat->estatus ? 'Activo' : 'Inactivo'" />
            </div>
            <div class="ui-pat-overview__meta"><span><i class="fas fa-graduation-cap" aria-hidden="true"></i> {{ $pat->semestre?->nombre ?? 'Sin semestre' }}</span><span><i class="fas fa-calendar-week" aria-hidden="true"></i> {{ $pat->semanas->count() }} {{ $pat->semanas->count() === 1 ? 'semana programada' : 'semanas programadas' }}</span></div>
            @if($pat->descripcion)
                <div class="ui-pat-overview__description"><h3>Descripción del programa</h3><div class="rich-text-output">{!! \App\Support\RichTextSanitizer::clean($pat->descripcion) !!}</div></div>
            @endif
        </div>
    </section>

    <section class="ui-pat-weeks" aria-labelledby="pat-weeks-title">
        <div class="ui-pat-weeks__heading"><div><span class="ui-pat-overview__eyebrow">Planeación</span><h2 id="pat-weeks-title">Semanas del PAT</h2><p>Consulta los objetivos, estrategias y acciones registradas para cada semana.</p></div><span class="ui-pat-weeks__count">{{ $pat->semanas->count() }} {{ $pat->semanas->count() === 1 ? 'semana' : 'semanas' }}</span></div>

        @forelse($pat->semanas as $semana)
            <details class="ui-pat-week" @if($loop->first) open @endif>
                <summary class="ui-pat-week__summary">
                    <span class="ui-pat-week__number">{{ str_pad((string) $semana->num_semana, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="ui-pat-week__title"><strong>{{ $semana->nombre }}</strong><small>Semana {{ $semana->num_semana }} · {{ (int) $semana->tipo_tutoria === 1 ? 'Individual' : ((int) $semana->tipo_tutoria === 2 ? 'Grupal' : 'Tipo '.$semana->tipo_tutoria) }}@if($semana->fecha_inicio || $semana->fecha_fin) · {{ $semana->fecha_inicio?->format('d/m/Y') ?? 'Sin fecha' }} al {{ $semana->fecha_fin?->format('d/m/Y') ?? 'Sin fecha' }}@endif</small></span>
                    <span class="ui-pat-week__actions"><a href="{{ url('/admin/semanas?editar='.$semana->id.'#semana-form') }}" class="btn btn-sm btn-outline-primary" onclick="event.stopPropagation()"><i class="fas fa-edit" aria-hidden="true"></i> Editar semana</a><i class="fas fa-chevron-down ui-pat-week__chevron" aria-hidden="true"></i></span>
                </summary>
                <div class="ui-pat-week__content">
                    <div class="table-responsive ui-pat-week__table-wrap">
                        <table class="table ui-table ui-pat-week__table">
                            <thead><tr><th>Tipo Tutoría</th><th>Temática</th><th>Objetivos</th><th>Justificación</th><th>Estrategias Tutor</th><th>Acciones</th><th>Estrategias Tutorado</th></tr></thead>
                            <tbody><tr>
                                <td><div class="ui-pat-week__type">{{ (int) $semana->tipo_tutoria === 1 ? 'Individual' : ((int) $semana->tipo_tutoria === 2 ? 'Grupal' : 'Tipo '.$semana->tipo_tutoria) }}</div>@if($semana->fecha_inicio || $semana->fecha_fin)<small class="d-block mt-2 text-muted">{{ $semana->fecha_inicio?->format('d/m/Y') ?? 'Sin fecha' }}<br>al {{ $semana->fecha_fin?->format('d/m/Y') ?? 'Sin fecha' }}</small>@endif</td>
                                @foreach(['tematica', 'objetivos', 'justificacion', 'estrategias_tutor', 'acciones', 'estrategias_tutorado'] as $field)
                                    <td><div class="rich-text-output ui-pat-week__rich">{!! \App\Support\RichTextSanitizer::clean($semana->{$field}) ?: '<span class="text-muted">Sin información</span>' !!}</div></td>
                                @endforeach
                            </tr></tbody>
                        </table>
                    </div>
                </div>
            </details>
        @empty
            <div class="card ui-pat-empty"><div class="card-body"><span class="ui-pat-empty__icon"><i class="fas fa-calendar-plus" aria-hidden="true"></i></span><h3>Este PAT aún no tiene semanas</h3><p>Agrega la primera semana para completar la planeación del programa.</p><a href="{{ url('/admin/semanas?pat='.$pat->id.'#semana-form') }}" class="btn btn-primary"><i class="fas fa-plus" aria-hidden="true"></i> Agregar semana</a></div></div>
        @endforelse
    </section>
</div>
@endsection

@push('styles')
<style>
.ui-pat-overview,.ui-pat-week,.ui-pat-empty{border:1px solid var(--ui-border,#d8e3ef);border-radius:14px;box-shadow:0 5px 18px rgba(18,53,82,.04)}
.ui-pat-overview__heading,.ui-pat-weeks__heading{display:flex;align-items:flex-start;justify-content:space-between;gap:20px}
.ui-pat-overview__eyebrow{display:block;margin-bottom:5px;color:var(--ui-muted,#60758a);font-size:.75rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase}
.ui-pat-overview__heading h2,.ui-pat-weeks__heading h2{margin:0;color:var(--ui-primary,#0b3558);font-size:1.35rem;font-weight:700}
.ui-pat-overview__meta{display:flex;flex-wrap:wrap;gap:12px 24px;margin-top:16px;color:var(--ui-muted,#60758a)}
.ui-pat-overview__meta i{margin-right:6px;color:var(--ui-primary,#0b5a91)}
.ui-pat-overview__description{margin-top:20px;padding-top:18px;border-top:1px solid var(--ui-border,#d8e3ef)}
.ui-pat-overview__description h3{font-size:1rem;font-weight:700;color:var(--ui-primary,#0b3558)}
.ui-pat-weeks__heading{align-items:center;margin:0 0 16px}
.ui-pat-weeks__heading p{margin:5px 0 0;color:var(--ui-muted,#60758a)}
.ui-pat-weeks__count{padding:7px 12px;border-radius:999px;background:#eaf2f9;color:#345f84;font-size:.875rem;font-weight:600;white-space:nowrap}
.ui-pat-week{overflow:hidden;margin-bottom:12px;background:#fff}
.ui-pat-week__summary{display:flex;align-items:center;gap:14px;padding:16px 18px;cursor:pointer;list-style:none}
.ui-pat-week__summary::-webkit-details-marker{display:none}
.ui-pat-week__number{display:grid;width:42px;height:42px;place-items:center;flex:0 0 42px;border-radius:12px;background:#eaf2f9;color:var(--ui-primary,#0b5a91);font-weight:700}
.ui-pat-week__title{display:flex;min-width:0;flex:1;flex-direction:column;gap:3px;color:var(--ui-primary,#0b3558)}
.ui-pat-week__title strong{font-size:1rem}.ui-pat-week__title small{color:var(--ui-muted,#60758a)}
.ui-pat-week__actions{display:flex;align-items:center;gap:16px}.ui-pat-week__chevron{color:#637b91;transition:transform .2s}.ui-pat-week[open] .ui-pat-week__chevron{transform:rotate(180deg)}
.ui-pat-week__content{padding:0 16px 16px}
.ui-pat-week__table-wrap{border:1px solid var(--ui-border,#d8e3ef);border-radius:10px}
.ui-pat-week__table{min-width:1100px;margin:0;table-layout:fixed}
.ui-pat-week__table th{width:14.28%;background:#f4f7fa;color:#526b82;font-size:.75rem;letter-spacing:.035em;vertical-align:middle}
.ui-pat-week__table td{vertical-align:top;overflow-wrap:anywhere}
.ui-pat-week__rich{min-height:44px;font-size:.9rem}.ui-pat-week__rich ul,.ui-pat-week__rich ol{padding-left:1.15rem}
.ui-pat-week__type{display:inline-flex;padding:5px 9px;border-radius:8px;background:#f0f5fa;color:#244e73;font-weight:600}
.ui-pat-empty .card-body{padding:36px;text-align:center}.ui-pat-empty__icon{display:grid;width:52px;height:52px;margin:0 auto 12px;place-items:center;border-radius:15px;background:#eaf2f9;color:#0b5a91;font-size:1.2rem}.ui-pat-empty h3{color:#0b3558;font-size:1.1rem}.ui-pat-empty p{color:#60758a}
@media(max-width:640px){.ui-pat-overview__heading,.ui-pat-weeks__heading{align-items:flex-start}.ui-pat-week__summary{gap:10px;padding:12px}.ui-pat-week__actions{gap:8px}.ui-pat-week__actions .btn{font-size:.8rem}.ui-pat-week__content{padding:0 10px 10px}}
</style>
@endpush
