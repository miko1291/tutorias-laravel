@extends('layouts.app')
@section('title', $manual['title'])
@section('content')
<div class="guide-page" id="acceso">
    <header class="guide-heading">
        <div class="guide-heading-main">
            <span class="guide-heading-icon"><i class="bi bi-book-half" aria-hidden="true"></i></span>
            <div><span class="portal-kicker">Centro de ayuda · Tutorías ITSVA</span><h1>{{ $manual['title'] }}</h1><p>{{ $manual['subtitle'] }}</p></div>
        </div>
        <button type="button" class="portal-secondary guide-print-button" id="printManual"><i class="bi bi-printer" aria-hidden="true"></i> Imprimir o guardar PDF</button>
    </header>
    <nav class="guide-tabs" aria-label="Manuales por perfil">
        @foreach($manuales as $key => $guide)<a href="{{ url('/manual?perfil='.$key) }}" @if($perfil === $key) aria-current="page" @endif>{{ ['alumno'=>'Alumno','tutor'=>'Tutora o tutor','admin'=>'Administrador','psicologo'=>'Psicología'][$key] }}</a>@endforeach
    </nav>
    <p class="guide-print">Manual de usuario · Programa Institucional de Tutorías · ITSVA</p>
    <div class="guide-layout">
        <nav class="guide-toc" aria-label="Contenido del manual"><div class="guide-toc-title"><i class="bi bi-list-ul" aria-hidden="true"></i><strong>En este manual</strong></div>
            @foreach($manual['chapters'] as $chapter)<a href="#{{ $chapter['id'] }}"><span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>{{ $chapter['title'] }}</a>@endforeach
        </nav>
        <div class="guide-chapters">
            @foreach($manual['chapters'] as $chapter)
                <section class="guide-chapter" id="{{ $chapter['id'] }}">
                    <div class="guide-chapter-heading"><span class="guide-chapter-number">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><div><span class="portal-kicker">Guía de uso</span><h2>{{ $chapter['title'] }}</h2></div></div>
                    <p>{{ $chapter['intro'] }}</p>
                    <ol>@foreach($chapter['steps'] as $step)<li>{{ $step }}</li>@endforeach</ol>
                    <div class="guide-tip"><i class="bi bi-lightbulb" aria-hidden="true"></i><div><strong>Ten en cuenta</strong><p>{{ $chapter['tip'] }}</p></div></div>
                </section>
            @endforeach
            <div class="guide-actions"><a class="portal-primary" href="{{ url(auth()->check() ? '/site/index' : '/site/acceso') }}">{{ auth()->check() ? 'Volver a mi inicio' : 'Ir al acceso' }}</a><a class="portal-secondary" href="#acceso">Volver al principio</a></div>
        </div>
    </div>
</div>
@endsection
@push('styles') @include('partials.portal-styles') @endpush
@push('scripts')<script>document.getElementById('printManual').addEventListener('click', () => window.print());</script>@endpush

