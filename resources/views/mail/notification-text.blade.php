ITSVA · CONTROL DE TUTORÍAS

{{ $title }}

@php
    $plainMessage = \App\Support\RichTextSanitizer::clean($contenido);
    $plainMessage = preg_replace('/<br\s*\/?\s*>|<\/(?:p|div|li|h3|blockquote)>/i', "\n", $plainMessage);
    $plainMessage = html_entity_decode(strip_tags($plainMessage), ENT_QUOTES | ENT_HTML5, 'UTF-8');
@endphp
{{ trim($plainMessage) }}
@if ($url)

Abrir notificación: {!! $url !!}
@endif

Mensaje automático. No respondas a este correo.
