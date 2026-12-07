@extends('layouts.app')
@section('title', 'Colores del sistema')
@section('content')
<div class="ui-resource-page">
    <x-ui.page-header eyebrow="Configuración" title="Colores del sistema" description="Elige una paleta para aplicar los colores principales en todo el portal." />

    @if(session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.theme.save') }}" class="card border-0 shadow-sm">
        @csrf
        <div class="card-body p-4">
            <fieldset class="mb-4">
                <legend class="h5 mb-3">Paleta institucional</legend>
                <div class="row">
                    @foreach([
                        'azul' => ['name' => 'Azul ITSVA', 'primary' => '#00325f', 'soft' => '#edf3f9', 'line' => '#cbdbea'],
                        'guinda' => ['name' => 'Guinda institucional', 'primary' => '#741d3c', 'soft' => '#f8edf1', 'line' => '#e7cbd5'],
                    ] as $key => $palette)
                        <div class="col-md-6 mb-3">
                            <label class="d-flex align-items-center p-3 h-100 border rounded" style="cursor:pointer;background:{{ $palette['soft'] }};border:{{ $selectedTheme === $key ? '2px solid '.$palette['primary'] : '1px solid '.$palette['line'] }}!important">
                                <input class="mr-3" type="radio" name="theme" value="{{ $key }}" @checked($selectedTheme === $key)>
                                <span class="mr-3 rounded" style="width:42px;height:42px;background:{{ $palette['primary'] }};display:inline-block;flex:0 0 42px"></span>
                                <span><strong class="d-block">{{ $palette['name'] }}</strong><small class="text-muted">Botones, navegación, enlaces y acentos</small></span>
                            </label>
                        </div>
                    @endforeach
                </div>
            </fieldset>
            <div class="alert alert-info" role="note"><i class="bi bi-info-circle" aria-hidden="true"></i> El cambio se aplicará al portal para administradores, tutores y alumnos. Los estados semánticos, como éxito y alerta, conservarán sus colores propios.</div>
            <button class="btn btn-primary" type="submit"><i class="bi bi-palette" aria-hidden="true"></i> Aplicar paleta</button>
        </div>
    </form>
</div>
@endsection
