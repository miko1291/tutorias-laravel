@extends('layouts.app')
@section('title', 'Programa de Acción Tutorial')
@section('breadcrumbs')
    <li class="breadcrumb-item active" aria-current="page">Programa tutorial</li>
@endsection
@section('content')
<div class="ui-resource-page ui-tutor-pat-page">
    <x-ui.page-header eyebrow="Seguimiento tutorial" title="Programa de Acción Tutorial" description="Consulta las actividades planeadas para tu grupo y registra su realización con evidencias." />

    @if($grupo)
        <section class="ui-tutor-pat-group mb-4">
            <span class="ui-tutor-pat-group__icon"><i class="fas fa-users" aria-hidden="true"></i></span>
            <div><small>Grupo seleccionado</small><strong>{{ $grupo->nombre }}</strong><span>{{ $grupo->periodo?->nombre }} · {{ $grupo->semestre?->nombre }}</span></div>
        </section>
    @else
        <div class="alert alert-info">Selecciona un grupo para ver el PAT correspondiente y registrar sus actividades.</div>
    @endif

    @forelse($pats as $pat)
        <section class="ui-tutor-pat card mb-4" aria-labelledby="tutor-pat-{{ $pat->id }}">
            <div class="ui-tutor-pat__header">
                <div><span class="ui-tutor-pat__eyebrow">{{ $pat->semestre?->nombre ?? 'Programa tutorial' }}</span><h2 id="tutor-pat-{{ $pat->id }}">{{ $pat->nombre }}</h2></div>
                <x-ui.status-badge :status="$pat->estatus ? 'active' : 'inactive'" :label="$pat->estatus ? 'Activo' : 'Inactivo'" />
            </div>
            @if($pat->descripcion)
                <div class="ui-tutor-pat__description"><div class="rich-text-output">{!! \App\Support\RichTextSanitizer::clean($pat->descripcion) !!}</div></div>
            @endif
            <div class="ui-tutor-pat__weeks-heading"><div><h3>Semanas planeadas</h3><p>Abre una semana para revisar sus detalles y registrar la actividad realizada.</p></div><span>{{ $pat->semanas->count() }} {{ $pat->semanas->count() === 1 ? 'semana' : 'semanas' }}</span></div>

            @forelse($pat->semanas as $semana)
                <details class="ui-tutor-pat-week">
                    <summary>
                        <span class="ui-tutor-pat-week__number">{{ str_pad((string) $semana->num_semana, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="ui-tutor-pat-week__title"><strong>{{ $semana->nombre }}</strong><small>{{ (int) $semana->tipo_tutoria === 1 ? 'Individual' : ((int) $semana->tipo_tutoria === 2 ? 'Grupal' : 'Tipo '.$semana->tipo_tutoria) }}@if($semana->fecha_inicio || $semana->fecha_fin) · {{ $semana->fecha_inicio?->format('d/m/Y') ?? 'Sin fecha' }} al {{ $semana->fecha_fin?->format('d/m/Y') ?? 'Sin fecha' }}@endif</small></span>
                        <i class="fas fa-chevron-down ui-tutor-pat-week__chevron" aria-hidden="true"></i>
                    </summary>
                    <div class="ui-tutor-pat-week__body">
                        <div class="table-responsive ui-tutor-pat-week__table-wrap">
                            <table class="table ui-table ui-tutor-pat-week__table">
                                <thead><tr><th>Tipo Tutoría</th><th>Temática</th><th>Objetivos</th><th>Justificación</th><th>Estrategias Tutor</th><th>Acciones</th><th>Estrategias Tutorado</th></tr></thead>
                                <tbody><tr>
                                    <td><strong class="ui-tutor-pat-week__type">{{ (int) $semana->tipo_tutoria === 1 ? 'Individual' : ((int) $semana->tipo_tutoria === 2 ? 'Grupal' : 'Tipo '.$semana->tipo_tutoria) }}</strong></td>
                                    @foreach(['tematica', 'objetivos', 'justificacion', 'estrategias_tutor', 'acciones', 'estrategias_tutorado'] as $field)
                                        <td><div class="rich-text-output">{!! \App\Support\RichTextSanitizer::clean($semana->{$field}) ?: '<span class="text-muted">Sin información</span>' !!}</div></td>
                                    @endforeach
                                </tr></tbody>
                            </table>
                        </div>
                        @if($grupo)
                            <div class="ui-tutor-pat-week__footer"><span><i class="fas fa-paperclip" aria-hidden="true"></i> Podrás adjuntar hasta 3 evidencias al registrar la actividad.</span><a href="{{ route('semana-real.create', ['idSemana' => $semana->id, 'idGrupo' => $grupo->id]) }}" class="btn btn-primary"><i class="fas fa-clipboard-check" aria-hidden="true"></i> Registrar actividad</a></div>
                        @endif
                    </div>
                </details>
            @empty
                <div class="ui-tutor-pat-empty">Este programa aún no tiene semanas planeadas.</div>
            @endforelse
        </section>
    @empty
        <section class="ui-tutor-pat-empty ui-tutor-pat-empty--page"><i class="fas fa-book-open" aria-hidden="true"></i><h2>No hay PAT para este grupo</h2><p>El grupo {{ $grupo?->semestre?->nombre ?? 'seleccionado' }} aún no tiene un Programa de Acción Tutorial asignado.</p></section>
    @endforelse
</div>
@endsection
@push('styles')
<style>
.ui-tutor-pat-group,.ui-tutor-pat{border:1px solid var(--ui-border,#d8e3ef);border-radius:14px;background:#fff;box-shadow:0 5px 18px rgba(18,53,82,.04)}
.ui-tutor-pat-group{display:flex;align-items:center;gap:14px;padding:16px 18px}
.ui-tutor-pat-group__icon{display:grid;width:44px;height:44px;flex:0 0 44px;place-items:center;border-radius:12px;background:#eaf2f9;color:#0b5a91}
.ui-tutor-pat-group small,.ui-tutor-pat-group strong,.ui-tutor-pat-group div>span{display:block}
.ui-tutor-pat-group small,.ui-tutor-pat-group div>span{color:#60758a}
.ui-tutor-pat-group strong{color:#123858}
.ui-tutor-pat__header,.ui-tutor-pat__weeks-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:18px}
.ui-tutor-pat__header{padding:20px 22px 14px}
.ui-tutor-pat__eyebrow{color:#60758a;font-size:.75rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase}
.ui-tutor-pat__header h2{margin:4px 0 0;color:#123858;font-size:1.35rem;font-weight:700}
.ui-tutor-pat__description{margin:0 22px 16px;padding:14px 16px;border-radius:10px;background:#f5f8fb;color:#35546e}
.ui-tutor-pat__weeks-heading{align-items:center;margin:0 22px 12px;padding:16px 0 12px;border-top:1px solid #e4ecf3}
.ui-tutor-pat__weeks-heading h3{margin:0;color:#123858;font-size:1.05rem;font-weight:700}
.ui-tutor-pat__weeks-heading p{margin:4px 0 0;color:#60758a}
.ui-tutor-pat__weeks-heading>span{padding:6px 10px;border-radius:999px;background:#edf3f8;color:#466783;font-size:.85rem;font-weight:600}
.ui-tutor-pat-week{margin:0 22px 10px;border:1px solid #dfe8f0;border-radius:11px;background:#fff;overflow:hidden}
.ui-tutor-pat-week:last-of-type{margin-bottom:22px}
.ui-tutor-pat-week>summary{display:flex;align-items:center;gap:13px;padding:13px 15px;cursor:pointer;list-style:none}
.ui-tutor-pat-week>summary::-webkit-details-marker{display:none}
.ui-tutor-pat-week__number{display:grid;width:38px;height:38px;flex:0 0 38px;place-items:center;border-radius:10px;background:#eaf2f9;color:#0b5a91;font-weight:700}
.ui-tutor-pat-week__title{display:flex;flex:1;flex-direction:column;gap:3px;color:#123858}
.ui-tutor-pat-week__title small{color:#60758a}
.ui-tutor-pat-week__chevron{color:#688198;transition:transform .2s}
.ui-tutor-pat-week[open] .ui-tutor-pat-week__chevron{transform:rotate(180deg)}
.ui-tutor-pat-week__body{padding:0 14px 14px}
.ui-tutor-pat-week__table-wrap{border:1px solid #e0e9f1;border-radius:9px}
.ui-tutor-pat-week__table{min-width:1050px;margin:0;table-layout:fixed}
.ui-tutor-pat-week__table th{width:14.28%;background:#f5f8fb;color:#526b82;font-size:.72rem;vertical-align:middle}
.ui-tutor-pat-week__table td{vertical-align:top;overflow-wrap:anywhere}
.ui-tutor-pat-week__type{display:inline-flex;padding:5px 8px;border-radius:8px;background:#edf4f9;color:#315b7c}
.ui-tutor-pat-week__footer{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-top:12px}
.ui-tutor-pat-week__footer>span{color:#60758a;font-size:.87rem}
.ui-tutor-pat-week__footer>span i{margin-right:5px;color:#2a6999}
.ui-tutor-pat-empty{padding:16px 22px;color:#60758a}
.ui-tutor-pat-empty--page{padding:48px 24px;text-align:center;border:1px solid #d8e3ef;border-radius:14px;background:#fff}
.ui-tutor-pat-empty--page>i{color:#39729e;font-size:1.6rem}.ui-tutor-pat-empty--page h2{margin:12px 0 6px;color:#123858;font-size:1.2rem}.ui-tutor-pat-empty--page p{margin:0}
@media(max-width:640px){.ui-tutor-pat__header,.ui-tutor-pat__weeks-heading{margin-left:14px;margin-right:14px;padding-left:0;padding-right:0}.ui-tutor-pat__header{margin:0;padding:16px}.ui-tutor-pat__description{margin-left:14px;margin-right:14px}.ui-tutor-pat-week{margin-left:12px;margin-right:12px}.ui-tutor-pat-week:last-of-type{margin-bottom:14px}.ui-tutor-pat-week__footer{align-items:stretch;flex-direction:column}.ui-tutor-pat-week__footer .btn{width:100%}}
</style>
@endpush
