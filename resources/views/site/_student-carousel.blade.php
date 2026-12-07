@php
    $audiencia = $audiencia ?? 'alumno';
    $slides = $audiencia === 'tutor' ? [
        ['image' => 'tuto1.png', 'eyebrow' => 'Comunidad ITSVA', 'title' => 'Acompañamiento tutorial', 'description' => 'Da seguimiento a tus grupos y acompaña el desarrollo de tus estudiantes.', 'alt' => 'Estudiantes del ITSVA en una actividad de la comunidad'],
        ['image' => 'tuto2.png', 'eyebrow' => 'Gestión tutorial', 'title' => 'Tu grupo de trabajo', 'description' => 'Consulta estudiantes, expedientes y actividades del grupo seleccionado.', 'alt' => 'Comunidad estudiantil del Instituto Tecnológico Superior de Valladolid'],
        ['image' => 'tuto3.png', 'eyebrow' => 'Seguimiento académico', 'title' => 'Atención y avances', 'description' => 'Registra asistencias, avisos y canalizaciones desde tu espacio tutorial.', 'alt' => 'Participación de estudiantes en actividades institucionales del ITSVA'],
    ] : [
        ['image' => 'tuto1.png', 'eyebrow' => 'Comunidad ITSVA', 'title' => 'Expediente del estudiante', 'description' => 'Revisa tus datos personales y actualízalos cuando sea necesario.', 'alt' => 'Estudiantes del ITSVA en una actividad de la comunidad'],
        ['image' => 'tuto2.png', 'eyebrow' => 'Acompañamiento tutorial', 'title' => 'Tu tutor y tu grupo', 'description' => 'Consulta con tu tutor las actividades y las fechas de atención.', 'alt' => 'Comunidad estudiantil del Instituto Tecnológico Superior de Valladolid'],
        ['image' => 'tuto3.png', 'eyebrow' => 'Vida estudiantil', 'title' => 'Avisos de tutoría', 'description' => 'Revisa las notificaciones para conocer las actividades pendientes.', 'alt' => 'Participación de estudiantes en actividades institucionales del ITSVA'],
    ];
@endphp
<section class="student-carousel" data-student-carousel role="region" aria-roledescription="carrusel" aria-label="{{ $audiencia === 'tutor' ? 'Espacio de acompañamiento tutorial' : 'Nuestra comunidad ITSVA' }}">
    <div class="student-carousel-slides" id="studentCarouselSlides" aria-live="off">
        @foreach($slides as $slide)
            <article class="student-carousel-slide" data-carousel-slide role="group" aria-roledescription="diapositiva" aria-label="{{ $loop->iteration }} de {{ count($slides) }}" @if(!$loop->first) hidden @endif>
                <div class="student-carousel-copy"><span>{{ $slide['eyebrow'] }}</span><h2>{{ $slide['title'] }}</h2><p>{{ $slide['description'] }}</p></div>
                <div class="student-carousel-photo"><img src="{{ !empty($bannerImages[$loop->iteration]) ? asset('storage/'.$bannerImages[$loop->iteration]) : asset('images/'.$slide['image']) }}" alt="{{ $slide['alt'] }}" @if(!$loop->first) loading="lazy" @endif decoding="async"></div>
            </article>
        @endforeach
    </div>
    <div class="student-carousel-controls" hidden data-carousel-controls>
        <div class="student-carousel-dots" role="group" aria-label="Elegir fotografía">@foreach($slides as $slide)<button type="button" data-carousel-dot="{{ $loop->index }}" aria-label="Ver fotografía {{ $loop->iteration }}: {{ $slide['title'] }}" @if($loop->first) aria-current="true" @endif aria-controls="studentCarouselSlides"></button>@endforeach</div>
        <button class="student-carousel-pause" type="button" data-carousel-play aria-label="Reanudar presentación" aria-pressed="false" title="Reanudar presentación"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i></button>
    </div>
</section>
