@extends('layouts.app')

@section('title', 'Liberación de crédito · Tutorías')

@section('content')
<div class="student-area-page credit-release-page">
    @include('expediente._student-header', [
        'activePage' => 'liberacion',
        'pageIcon' => 'patch-check',
        'pageTitle' => 'Liberación de crédito',
        'pageDescription' => 'Consulta tu avance. Se libera un crédito al finalizar cada ciclo escolar y la constancia se habilita con seis créditos.',
    ])

    @php($completado = $constanciaDisponible)
    <section class="credit-release-card {{ $completado ? 'is-complete' : '' }}" aria-labelledby="creditReleaseTitle">
        <div class="credit-release-main">
            <span class="credit-release-icon"><i class="bi {{ $completado ? 'bi-check-lg' : 'bi-hourglass-split' }}" aria-hidden="true"></i></span>
            <div class="credit-release-copy">
                <span class="credit-release-eyebrow">{{ $cicloActual?->nombre ?? 'Programa Institucional de Tutorías' }}</span>
                <h2 id="creditReleaseTitle">{{ $completado ? '¡Completaste tus seis créditos!' : 'Tu avance de créditos' }}</h2>
                @if($completado)<p>Has completado seis créditos tutoriales, uno por cada ciclo escolar concluido.</p>@endif
            </div>
            <div class="credit-release-total"><strong>{{ $creditosCompletados }}<span> / {{ $totalCreditos }}</span></strong><small>Créditos</small></div>
        </div>
        <div class="credit-release-progress" role="progressbar" aria-label="Créditos tutoriales liberados" aria-valuemin="0" aria-valuemax="{{ $totalCreditos }}" aria-valuenow="{{ min($creditosCompletados, $totalCreditos) }}"><span style="width: {{ min(100, $creditosCompletados / $totalCreditos * 100) }}%"></span></div>
        @if($completado)
            <div class="credit-release-footer"><small>Tu constancia institucional está disponible.</small><a class="student-button credit-release-download" href="{{ url('/expediente/liberacion/constancia') }}"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Descargar constancia PDF</a></div>
        @endif
    </section>

    <section class="credit-history" aria-labelledby="creditHistoryTitle">
        <div class="credit-history-heading"><div><span class="student-eyebrow">Avance por ciclo</span><h2 id="creditHistoryTitle">Ciclos escolares con crédito</h2></div></div>
        <div class="student-info-card credit-history-card">
            <div class="table-responsive"><table class="credit-history-table">
                <thead><tr><th>Ciclo escolar</th><th>Crédito del ciclo</th><th>Estado</th></tr></thead>
                <tbody>
                    @if($cicloActual && !$registroActual)
                        <tr><td><strong>{{ $cicloActual->nombre }}</strong><small class="d-block">Ciclo actual</small></td><td>0 de 1</td><td><span class="credit-history-status">Pendiente</span></td></tr>
                    @endif
                    @forelse($historial as $registro)
                        <tr>
                            <td><strong>{{ $registro->ciclo?->nombre ?? 'Ciclo escolar' }}</strong>@if($cicloActual && $registro->id_ciclo === $cicloActual->id)<small class="d-block">Ciclo actual</small>@endif</td>
                            <td>{{ $registro->creditos }} de 1</td>
                            <td><span class="credit-history-status {{ $registro->creditos === 1 ? 'is-complete' : '' }}">{{ $registro->creditos === 1 ? 'Liberado' : 'Pendiente' }}</span></td>
                        </tr>
                    @empty
                        @unless($cicloActual)
                            <tr><td colspan="3" class="text-center">Aún no hay ciclos escolares registrados.</td></tr>
                        @endunless
                    @endforelse
                </tbody>
            </table></div>
        </div>
    </section>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/student-pages.css') }}?v={{ filemtime(public_path('css/student-pages.css')) }}">
<link rel="stylesheet" href="{{ asset('css/credit-release.css') }}?v={{ filemtime(public_path('css/credit-release.css')) }}">
@endpush
