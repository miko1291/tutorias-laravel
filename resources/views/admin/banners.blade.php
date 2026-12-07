@extends('layouts.app')
@section('title', 'Banners del inicio')
@section('content')
<div class="ui-resource-page">
    <x-ui.page-header eyebrow="Configuración" title="Banners del inicio" description="Actualiza las imágenes que aparecen en el carrusel de inicio de alumnos y tutores." />

    @if(session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first('image') }}</div>
    @endif

    <div class="alert alert-info" role="note">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        Selecciona una imagen JPG, PNG o WebP de hasta 5 MB. Los cambios se verán en los inicios de alumnos y tutores.
    </div>

    <div class="row">
        @foreach($banners as $banner)
            <div class="col-lg-4 mb-4">
                <section class="card h-100 border-0 shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <strong>Banner {{ $banner['position'] }}</strong>
                        <span class="badge badge-light">{{ $banner['title'] }}</span>
                    </div>
                    <img
                        src="{{ $banner['image_path'] ? asset('storage/'.$banner['image_path']) : asset('images/'.$banner['default']) }}"
                        class="card-img-top"
                        alt="Vista previa del banner {{ $banner['position'] }}"
                        style="height: 190px; object-fit: cover;"
                    >
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.banners.save', $banner['position']) }}" enctype="multipart/form-data">
                            @csrf
                            <div class="form-group">
                                <label for="banner-image-{{ $banner['position'] }}">Reemplazar imagen</label>
                                <input
                                    class="form-control-file"
                                    type="file"
                                    id="banner-image-{{ $banner['position'] }}"
                                    name="image"
                                    accept="image/jpeg,image/png,image/webp"
                                    required
                                >
                            </div>
                            <button class="btn btn-primary" type="submit">
                                <i class="bi bi-upload" aria-hidden="true"></i> Guardar imagen
                            </button>
                        </form>
                    </div>
                </section>
            </div>
        @endforeach
    </div>
</div>
@endsection
