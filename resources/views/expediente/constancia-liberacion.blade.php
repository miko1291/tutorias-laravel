<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Constancia de liberación de créditos</title>
    <style>
        @page{size:letter portrait;margin:16mm 18mm 15mm}
        *{box-sizing:border-box}
        body{margin:0;font-family:"DejaVu Sans",sans-serif;color:#24364b;font-size:11px;line-height:1.65}
        .top-rule{height:7px;margin-bottom:17px;background:#10365f;border-bottom:2px solid #bd9846}
        .letterhead{display:table;width:100%;padding:0 0 14px;border-bottom:1px solid #cbd6e2}
        .letterhead-logo,.letterhead-copy{display:table-cell;vertical-align:middle}
        .letterhead-logo{width:75px}
        .letterhead-logo img{display:block;width:61px;height:61px;object-fit:contain}
        .institution{color:#10365f;font-size:12px;font-weight:bold;letter-spacing:.45px;text-transform:uppercase}
        .campus{margin-top:3px;color:#4b627b;font-size:10px;font-weight:bold;letter-spacing:.8px;text-transform:uppercase}
        .program{margin-top:6px;color:#718197;font-size:9px;letter-spacing:.25px}
        .document-title{margin:26px 0 18px;text-align:center}
        .document-title .eyebrow{color:#8b6a26;font-size:9px;font-weight:bold;letter-spacing:2px;text-transform:uppercase}
        .document-title h1{margin:6px 0 0;color:#10365f;font-size:20px;line-height:1.35;font-weight:bold}
        .intro{margin:0 auto;max-width:620px;text-align:center;color:#3b4d62;font-size:12px;line-height:1.9}
        .student-name{display:block;margin:9px 0 2px;color:#10365f;font-size:16px;font-weight:bold;letter-spacing:.15px;text-align:center}
        .matricula{color:#65778b;font-size:10px;text-align:center}
        .credit-award{display:table;width:62%;margin:17px auto 18px;padding:8px 12px;border:1px solid #bfd9c7;border-radius:22px;background:#f1f8f2;color:#227345;text-align:center}
        .credit-award strong{font-size:12px;letter-spacing:.2px}
        .credit-award .check{display:inline-block;margin-right:7px;font-size:13px}
        .details-title{margin:0 0 7px;color:#10365f;font-size:9px;font-weight:bold;letter-spacing:1.1px;text-transform:uppercase}
        .details{width:100%;border-collapse:collapse;border-top:1px solid #d3dde7;border-bottom:1px solid #d3dde7}
        .details td{padding:8px 10px;border-bottom:1px solid #e5ebf1;vertical-align:top}
        .details tr:last-child td{border-bottom:0}
        .details td:first-child{width:34%;background:#f6f8fa;color:#60738a;font-size:10px}
        .details td:last-child{color:#263d56;font-size:10px;font-weight:bold}
        .issue-date{margin:17px 0 0;text-align:center;color:#566b81;font-size:10px}
        .signature{width:310px;margin:35px auto 0;padding-top:7px;border-top:1px solid #60738a;text-align:center;color:#344d67;font-size:9px;line-height:1.5}
        .signature strong{display:block;color:#10365f;font-size:9px}
        .footer{margin-top:22px;padding-top:8px;border-top:1px solid #d5dee7;color:#7a8898;text-align:center;font-size:8px;letter-spacing:.1px}
    </style>
</head>
<body>
    <div class="top-rule"></div>
    <header class="letterhead">
        <div class="letterhead-logo">@if($logo)<img src="{{ $logo }}" alt="Emblema ITSVA">@endif</div>
        <div class="letterhead-copy">
            <div class="institution">Instituto Tecnológico Superior de Valladolid</div>
            <div class="campus">TecNM · Campus Valladolid</div>
            <div class="program">Programa Institucional de Tutorías</div>
        </div>
    </header>

    <section class="document-title">
        <div class="eyebrow">Constancia</div>
        <h1>Liberación de créditos tutoriales</h1>
    </section>

    <p class="intro">Se expide la presente constancia a favor de</p>
    <div class="student-name">{{ $alumno->nombre_completo }}</div>
    <div class="matricula">Matrícula: {{ $alumno->matricula }}</div>
    <p class="intro">por haber completado satisfactoriamente los {{ $totalCreditos }} créditos tutoriales anuales, con un crédito liberado en cada uno de cinco ciclos escolares.</p>

    <div class="credit-award"><span class="check">&#10003;</span><strong>{{ $totalCreditos }} de {{ $totalCreditos }} créditos anuales completados</strong></div>

    <div class="details-title">Datos de la liberación</div>
    <table class="details"><tbody>
        <tr><td>Nombre del estudiante</td><td>{{ $alumno->nombre_completo }}</td></tr>
        <tr><td>Matrícula</td><td>{{ $alumno->matricula }}</td></tr>
        <tr><td>Ciclos con crédito liberado</td><td>@foreach($registros as $registro){{ $registro->ciclo?->nombre ?? 'Ciclo escolar' }}@if(!$loop->last); @endif @endforeach</td></tr>
        <tr><td>Créditos tutoriales anuales</td><td>{{ $totalCreditos }} de {{ $totalCreditos }}</td></tr>
    </tbody></table>

    <p class="issue-date">Se expide en Valladolid, Yucatán, el {{ $fechaEmision->locale('es')->translatedFormat('d \d\e F \d\e Y') }}.</p>
    <div class="signature"><strong>Coordinación del Programa Institucional de Tutorías</strong>Instituto Tecnológico Superior de Valladolid</div>
    <footer class="footer">Documento generado por el sistema Control de Tutorías · ITSVA</footer>
</body>
</html>
