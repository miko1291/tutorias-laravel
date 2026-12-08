@extends('layouts.app')

@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\Notification> $notifications */
@endphp

@section('title', 'Notificaciones')

@section('content')
<div class="notification-page">
    <header class="notification-heading">
        <div class="notification-heading-main"><span class="notification-heading-icon"><i class="bi bi-bell" aria-hidden="true"></i></span><div><span class="notification-kicker">Mi información tutorial</span><h1>Notificaciones</h1><p>Avisos de tutoría y del sistema.</p></div></div>
        <div class="notification-heading-help"><i class="bi bi-info-circle" aria-hidden="true"></i><span>Selecciona un aviso para marcarlo como leído y abrir su detalle.</span></div>
    </header>
    @if(session('success'))<div class="notification-feedback" role="status"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>{{ session('success') }}</div>@endif
    <section class="notification-feed" aria-labelledby="notificationFeedTitle">
        <header class="notification-feed-heading"><h2 id="notificationFeedTitle">Notificaciones del sistema</h2><span>{{ $notifications->count() }} recientes</span></header>
    @if ($notifications->isEmpty())
        <div class="notification-empty"><span class="notification-empty-icon"><i class="bi bi-bell-slash" aria-hidden="true"></i></span><strong>No tienes notificaciones</strong><span>Cuando exista un aviso, aparecerá aquí.</span></div>
    @else
        <div class="notification-list">
            @foreach ($notifications as $notification)
                @php($notificationActionPath = $notification->url ? parse_url($notification->url, PHP_URL_PATH) : null)
                <article class="notification-item {{ $notification->read_at === null ? 'is-unread' : '' }}">
                    <a class="notification-item-main" href="{{ url('/notification/read/' . $notification->id) }}">
                        <span class="notification-item-icon"><i class="bi bi-{{ $notification->type === 'warning' ? 'exclamation-circle' : 'bell' }}" aria-hidden="true"></i></span>
                        <div class="notification-item-content"><strong>{{ $notification->title }}</strong><div class="notification-item-message rich-text-output">{!! \App\Support\RichTextSanitizer::clean($notification->message) !!}</div><em>{{ \Illuminate\Support\Carbon::createFromTimestamp((int) $notification->created_at)->format('d/m/Y · H:i') }}</em></div>
                        @if($notification->read_at === null)<span class="notification-unread-label">Nuevo</span>@endif
                        @if(!$notification->url)<i class="bi bi-arrow-up-right notification-item-arrow" aria-hidden="true"></i>@endif
                    </a>
                    @if($notificationActionPath === '/expediente/index')<a class="notification-action-button" href="{{ url('/notification/read/' . $notification->id) }}"><i class="bi bi-pencil-square" aria-hidden="true"></i> Actualizar expediente</a>@endif
                </article>
            @endforeach
        </div>
    @endif
    </section>
    @if($canCompose)
        <details class="notification-composer" aria-labelledby="notificationComposerTitle" @if($errors->any()) open @endif>
            <summary class="notification-composer-toggle" aria-controls="notificationComposerContent"><span class="notification-composer-icon"><i class="bi bi-send" aria-hidden="true"></i></span><span class="notification-composer-copy"><strong id="notificationComposerTitle">Redactar aviso</strong><small>Elige el destinatario y prepara el mensaje para enviarlo.</small></span><span class="notification-composer-chevron" aria-hidden="true"><i class="bi bi-chevron-down"></i></span></summary>
            <div class="notification-composer-content" id="notificationComposerContent">
            @if($students->isEmpty())
                <p class="notification-no-students">No hay alumnos con una cuenta disponible para recibir avisos.</p>
            @else
                <form method="POST" action="{{ url('/notification/send') }}" class="notification-compose-form">
                    @csrf
                    @php($selectedType = old('tipo', 'expediente'))
                    @php($expedienteTitle = 'Actualiza tu expediente')
                    @php($expedienteMessage = 'Revisa tus datos personales y académicos y actualiza tu expediente para mantener tu información al día.')
                    <fieldset class="notification-audience-field notification-recipient-field">
                        <legend>Destinatarios</legend>
                        <div class="notification-audience-options">
                            <label class="notification-audience-option"><input type="radio" name="audiencia" value="alumno" @checked(old('audiencia', 'alumno') === 'alumno')><span><i class="bi bi-person" aria-hidden="true"></i><strong>Un alumno</strong><small>Enviar a una persona</small></span></label>
                            <label class="notification-audience-option"><input type="radio" name="audiencia" value="grupo" @checked(old('audiencia') === 'grupo')><span><i class="bi bi-people" aria-hidden="true"></i><strong>Todo un grupo</strong><small>Enviar a sus alumnos con cuenta</small></span></label>
                        </div>
                        @error('audiencia')<small class="notification-field-error">{{ $message }}</small>@enderror
                    </fieldset>
                    <div class="notification-form-field notification-recipient-field" id="notificationStudentGroupField">
                        <label for="notificationStudentGroup">Grupo del alumno</label>
                        <select id="notificationStudentGroup" name="id_grupo" class="form-control @error('id_grupo') is-invalid @enderror" data-selected="{{ old('id_grupo') }}">
                            <option value="">Selecciona primero un grupo</option>
                            @foreach($groups as $group)
                                <option value="{{ $group->id }}" @disabled($group->alumnos_notificables_count < 1) @selected((string) old('id_grupo') === (string) $group->id)>{{ $group->nombre }} · {{ $group->alumnos_notificables_count }} {{ $group->alumnos_notificables_count === 1 ? 'alumno' : 'alumnos' }}</option>
                            @endforeach
                        </select>
                        @error('id_grupo')<small class="notification-field-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="notification-form-field notification-recipient-field" id="notificationStudentField">
                        <label for="notificationStudent">Alumno destinatario</label>
                        <select id="notificationStudent" name="id_alumno" class="form-control @error('id_alumno') is-invalid @enderror" data-selected="{{ old('id_alumno') }}" disabled>
                            <option value="">Selecciona primero un grupo</option>
                        </select>
                        @error('id_alumno')<small class="notification-field-error">{{ $message }}</small>@enderror
                        <small class="notification-field-hint">La lista aparece ordenada alfabéticamente dentro del grupo elegido.</small>
                    </div>
                    <div class="notification-form-field notification-recipient-field" id="notificationGroupField" hidden>
                        <label for="notificationGroup">Grupo destinatario</label>
                        <select id="notificationGroup" name="id_grupo" class="form-control @error('id_grupo') is-invalid @enderror" disabled>
                            <option value="">Selecciona un grupo</option>
                            @foreach($groups as $group)
                                <option value="{{ $group->id }}" @disabled($group->alumnos_notificables_count < 1) @selected((string) old('id_grupo') === (string) $group->id)>{{ $group->nombre }} · {{ $group->alumnos_notificables_count }} {{ $group->alumnos_notificables_count === 1 ? 'alumno' : 'alumnos' }}</option>
                            @endforeach
                        </select>
                        @error('id_grupo')<small class="notification-field-error">{{ $message }}</small>@enderror
                        <small class="notification-field-hint">Se enviará individualmente a cada alumno del grupo que tenga cuenta.</small>
                    </div>
                    <div class="notification-form-field notification-recipient-field" id="notificationKindField">
                        <label for="notificationKind">Tipo de aviso</label>
                        <select id="notificationKind" name="tipo" class="form-control">
                            <option value="expediente" @selected($selectedType === 'expediente')>Recordatorio de expediente</option>
                            <option value="personalizado" @selected($selectedType === 'personalizado')>Aviso personalizado</option>
                        </select>
                        <small class="notification-field-hint">El recordatorio incluye el botón para abrir Actualizar expediente. Puedes editar el texto.</small>
                    </div>
                    <div class="notification-form-field">
                        <label for="notificationTitle">Título</label>
                        <input id="notificationTitle" name="title" type="text" maxlength="255" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $selectedType === 'expediente' ? $expedienteTitle : '') }}" placeholder="Ej. Reunión de tutoría" required>
                        @error('title')<small class="notification-field-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="notification-form-field notification-message-field">
                        <label id="notificationMessage-label" for="notificationMessage">Cuerpo del aviso</label>
                        <x-rich-text-editor id="notificationMessage" name="message" label="Cuerpo del aviso" :value="old('message', $selectedType === 'expediente' ? $expedienteMessage : '')" :required="true" rows="5" maxlength="5000" placeholder="Escribe aquí la información que necesita conocer el alumno." />
                        @error('message')<small class="notification-field-error">{{ $message }}</small>@enderror
                    </div>
                    <label class="notification-action-option" id="notificationActionField" @if($selectedType === 'expediente') hidden @endif><input type="checkbox" name="update_expediente" value="1" @checked(old('update_expediente'))><span><strong>Añadir botón “Actualizar expediente”</strong><small>El botón abrirá directamente el formulario del alumno.</small></span><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></label>
                    <div class="notification-compose-actions"><small>El aviso se enviará como notificación dentro del sistema.</small><button type="submit" class="notification-send-button"><i class="bi bi-send" aria-hidden="true"></i> Enviar aviso</button></div>
                </form>
            @endif
            </div>
        </details>
    @endif
</div>
@endsection

@push('styles')
<style>
.pit-home-shell .pit-main>.pit-content:has(.notification-page){width:100%;max-width:none!important;padding:12px clamp(18px,3vw,46px) 20px}
.notification-page{max-width:1480px;margin:8px auto 24px;color:#263b50;font:15px/1.6 system-ui,-apple-system,"Segoe UI",sans-serif}
.notification-heading{display:flex;align-items:center;justify-content:space-between;gap:24px;margin-bottom:20px;padding:20px 22px;border:1px solid #d7e3ef;border-radius:14px;background:#fff;box-shadow:0 4px 16px #183e6408;color:#142b48}
.notification-heading-main{display:flex;align-items:center;gap:18px;min-width:0}
.notification-heading-icon{display:grid;place-items:center;flex:0 0 76px;width:76px;height:72px;border-radius:16px;background:#e1edfa;color:#1760a3;font-size:29px}
.notification-kicker{display:block;margin-bottom:3px;color:#174d7e;font-size:11px;font-weight:750;letter-spacing:.12em;text-transform:uppercase}
.notification-heading h1{margin:3px 0 5px;color:#102e50;font-size:clamp(27px,3vw,36px);font-weight:750;line-height:1.2}
.notification-heading p{margin:0;color:#435d78;font-size:14px}
.pit-app-shell .notification-heading h1{color:#102e50!important}
.pit-app-shell .notification-heading p{color:#435d78!important}
.notification-page [hidden]{display:none!important}
.notification-heading-help{display:flex;align-items:center;gap:10px;max-width:420px;padding:13px 16px;border:1px solid #d7e4f2;border-radius:12px;background:#e6f0fb;color:#17416e;font-size:13px}
.notification-heading-help i{flex:0 0 auto;font-size:19px}
.notification-feedback{display:flex;align-items:center;gap:9px;margin-bottom:18px;padding:12px 15px;border:1px solid #b9dfc7;border-radius:11px;background:#edf8f0;color:#216d3a;font-weight:650}
.notification-feed{margin-bottom:20px}
.notification-feed-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px;padding:0 2px}
.notification-feed-heading h2{margin:0;color:#173653;font-size:17px;font-weight:750}
.notification-feed-heading>span{padding:4px 10px;border-radius:999px;background:#e8f1fa;color:#526d87;font-size:11px;font-weight:700}
.notification-feed .notification-list,.notification-feed .notification-empty{margin-top:0}
.notification-composer{margin:0 0 20px;padding:0;overflow:hidden;border:1px solid #d8e4ef;border-radius:14px;background:#fff;box-shadow:0 4px 16px #183e6408}
.notification-composer-toggle{display:flex;align-items:center;gap:13px;padding:16px 20px;cursor:pointer;list-style:none;transition:background .16s ease}
.notification-composer-toggle::-webkit-details-marker{display:none}
.notification-composer-toggle:hover{background:#f8fbfe}
.notification-composer-toggle:focus-visible{outline:3px solid #75a7d1;outline-offset:-3px}
.notification-composer[open] .notification-composer-toggle{border-bottom:1px solid #e5edf4;background:#f9fbfd}
.notification-composer-copy{display:flex;min-width:0;flex:1;flex-direction:column;gap:2px}
.notification-composer-copy strong{color:#173653;font-size:16px;font-weight:750}
.notification-composer-copy small{color:#5d7289;font-size:12px}
.notification-composer-chevron{display:grid;place-items:center;flex:0 0 34px;width:34px;height:34px;border:1px solid #d3dfeb;border-radius:9px;background:#fff;color:#315f88;transition:transform .18s ease}
.notification-composer[open] .notification-composer-chevron{transform:rotate(180deg)}
.notification-composer-content{padding:21px 22px 22px}
.notification-composer-heading{display:flex;align-items:center;gap:13px;margin-bottom:19px}
.notification-composer-icon{display:grid;place-items:center;width:46px;height:46px;border-radius:12px;background:#e5effa;color:#1a5a93;font-size:20px}
.notification-composer-heading h2{margin:0;color:#173653;font-size:19px;font-weight:750}
.notification-composer-heading p{margin:3px 0 0;color:#5d7289;font-size:13px}
.notification-compose-form{display:grid;grid-template-columns:minmax(240px,1.1fr) minmax(220px,.9fr);gap:15px}
.notification-form-field{display:flex;min-width:0;flex-direction:column;gap:6px}
.notification-form-field label{margin:0;color:#263b50;font-size:13px;font-weight:700}
.notification-form-field .form-control{min-height:43px;border:1px solid #cbd9e7;border-radius:9px;background:#fff;color:#263b50;font:inherit}
.notification-form-field textarea.form-control{min-height:108px;resize:vertical}
.notification-message-field,.notification-compose-actions{grid-column:1/-1}
.notification-recipient-field:not([hidden]){grid-column:span 1}
#notificationGroupField:not([hidden]){grid-column:1/-1}
#notificationKindField{grid-column:span 1}
.notification-audience-field{grid-column:1/-1;min-width:0;margin:0;padding:0;border:0}
.notification-compose-form>.notification-audience-field{grid-column:1/-1}
.notification-audience-field legend{margin-bottom:8px;color:#263b50;font-size:13px;font-weight:700}
.notification-audience-options{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.notification-audience-option{display:flex;align-items:center;gap:10px;min-height:66px;margin:0;padding:10px 13px;border:1px solid #d3dfeb;border-radius:10px;background:#fff;color:#263b50;cursor:pointer}
.notification-audience-option:has(input:checked){border-color:#4d83b1;background:#f0f6fc;box-shadow:inset 0 0 0 1px #4d83b1}
.notification-audience-option>input{width:16px;height:16px;accent-color:#15558f}
.notification-audience-option>span{display:grid;grid-template-columns:18px 1fr;column-gap:7px;align-items:center}
.notification-audience-option>span>i{grid-row:span 2;color:#17558f;font-size:17px}
.notification-audience-option strong{font-size:13px}
.notification-audience-option small{color:#60768d;font-size:11px}
.notification-field-hint{color:#60768d;font-size:12px}
.notification-field-error{color:#b42318;font-size:12px}
.notification-compose-actions{display:flex;align-items:center;justify-content:space-between;gap:16px}
.notification-action-option{grid-column:1/-1;display:flex;align-items:center;gap:11px;margin:0;padding:12px 14px;border:1px solid #d8e4ef;border-radius:10px;background:#f7fafe;color:#263b50;cursor:pointer}
.notification-action-option input{width:17px;height:17px;accent-color:#15558f}
.notification-action-option span{display:flex;flex:1;flex-direction:column;gap:2px}
.notification-action-option strong{font-size:13px}
.notification-action-option small{color:#60768d;font-size:12px}
.notification-action-option>i{color:#47749b}
.notification-compose-actions>small,.notification-no-students{color:#60768d;font-size:13px}
.notification-send-button{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:42px;padding:0 17px;border:1px solid #0d3b66;border-radius:9px;background:#0d3b66;color:#fff;font:inherit;font-weight:700;cursor:pointer}
.notification-send-button:hover{background:#174f80}
.notification-list{overflow:hidden;margin-top:18px;border:1px solid #d8e4ef;border-radius:14px;background:#fff;box-shadow:0 4px 16px #183e6408}
.notification-item{display:flex;align-items:center;justify-content:space-between;gap:15px;padding:15px 20px;border-bottom:1px solid #e7edf2;color:#263d53;transition:background .15s ease}
.notification-item:last-child{border-bottom:0}.notification-item:hover{background:#f6f9fc}
.notification-item.is-unread{background:#f3f8fd;box-shadow:inset 4px 0 #1d65a0}
.notification-item-main{display:flex;flex:1;min-width:0;align-items:center;gap:15px;color:#263d53;text-decoration:none!important}
.notification-item-main:hover{color:#173e63}
.notification-item-icon{display:grid;place-items:center;flex:0 0 44px;width:44px;height:44px;border-radius:12px;background:#e5effa;color:#1a5a93;font-size:20px}
.notification-item-content{display:flex;flex:1;min-width:0;flex-direction:column;gap:3px}
.notification-item-content strong{color:#172f4e;font-size:15px}.notification-item-message{color:#5d7289;font-size:13px;line-height:1.45}.notification-item-content em{margin-top:2px;color:#8191a2;font-size:12px;font-style:normal}
.notification-unread-label{flex:0 0 auto;padding:4px 9px;border-radius:999px;background:#e3f0fb;color:#15558f;font-size:11px;font-weight:700}
.notification-item-arrow{color:#6b8198;font-size:17px}
.notification-action-button{display:inline-flex;flex:0 0 auto;align-items:center;justify-content:center;gap:7px;min-height:38px;padding:7px 12px;border:1px solid #b9cde0;border-radius:8px;background:#fff;color:#164c7d;text-decoration:none!important;font-size:12px;font-weight:700}
.notification-action-button:hover{border-color:#164c7d;background:#edf5fc;color:#103e69}
.notification-empty{display:flex;min-height:200px;flex-direction:column;align-items:center;justify-content:center;gap:8px;margin-top:18px;padding:28px 20px;border:1px solid #d8e4ef;border-radius:14px;background:#fff;color:#61778d;box-shadow:0 4px 16px #183e6408}
.notification-empty-icon{display:grid;place-items:center;width:52px;height:52px;margin-bottom:4px;border-radius:15px;background:#e5effa;color:#1a5a93;font-size:23px}
.notification-empty strong{color:#173653;font-size:16px}.notification-empty>span:last-child{font-size:13px}
@media(max-width:760px){.notification-heading{align-items:flex-start;flex-direction:column;gap:14px}.notification-heading-icon{flex-basis:60px;width:60px;height:58px;font-size:24px}.notification-heading-help{max-width:none;width:100%}.notification-item{gap:11px;padding:15px}.notification-item-main{gap:11px}.notification-item-icon{flex-basis:38px;width:38px;height:38px;font-size:18px}.notification-compose-form{grid-template-columns:1fr}.notification-recipient-field:not([hidden]),#notificationKindField,.notification-group-field:not([hidden]),.notification-message-field,.notification-action-option,.notification-compose-actions,.notification-audience-field{grid-column:1}}
@media(max-width:520px){.notification-audience-options{grid-template-columns:1fr}}
@media(max-width:600px){.notification-item{align-items:flex-start;flex-direction:column}.notification-action-button{align-self:flex-end}}
@media(max-width:520px){.pit-home-shell .pit-main>.pit-content:has(.notification-page){padding-right:12px;padding-left:12px}.notification-heading{padding:16px}.notification-heading-main{gap:12px}.notification-unread-label{display:none}.notification-item-arrow{font-size:14px}.notification-empty{min-height:170px}.notification-composer-toggle{padding:14px}.notification-composer-content{padding:16px}.notification-compose-actions{align-items:stretch;flex-direction:column}.notification-send-button{width:100%}}
</style>
@endpush

@push('scripts')
<script>
(() => {
    const audienceInputs = document.querySelectorAll('input[name="audiencia"]');
    const studentGroupField = document.getElementById('notificationStudentGroupField');
    const studentGroupSelect = document.getElementById('notificationStudentGroup');
    const studentField = document.getElementById('notificationStudentField');
    const studentSelect = document.getElementById('notificationStudent');
    const groupField = document.getElementById('notificationGroupField');
    const groupSelect = document.getElementById('notificationGroup');
    const typeSelect = document.getElementById('notificationKind');
    const title = document.getElementById('notificationTitle');
    const message = document.getElementById('notificationMessage');
    const actionField = document.getElementById('notificationActionField');
    const actionCheckbox = actionField?.querySelector('input[name="update_expediente"]');
    if (!typeSelect) return;
    const defaultTitle = 'Actualiza tu expediente';
    const defaultMessage = 'Revisa tus datos personales y académicos y actualiza tu expediente para mantener tu información al día.';
    const studentsByGroup = @json($studentsByGroup);
    let previousType = typeSelect.value;

    const populateStudents = (preserveSelected = false) => {
        const oldStudentId = preserveSelected ? (studentSelect.value || studentSelect.dataset.selected) : '';
        const groupId = studentGroupSelect.value;
        studentSelect.replaceChildren(new Option(groupId ? 'Selecciona un alumno' : 'Selecciona primero un grupo', ''));
        (studentsByGroup[groupId] || []).forEach(person => studentSelect.add(new Option(person.label, person.id)));
        if (oldStudentId && [...studentSelect.options].some(option => option.value === oldStudentId)) {
            studentSelect.value = oldStudentId;
        }
        const singleAudience = document.querySelector('input[name="audiencia"]:checked')?.value === 'alumno';
        studentSelect.disabled = !singleAudience || !groupId;
        studentSelect.required = singleAudience && Boolean(groupId);
        studentSelect.dataset.selected = '';
    };

    const syncAudience = () => {
        const audience = document.querySelector('input[name="audiencia"]:checked')?.value || 'alumno';
        const sendToGroup = audience === 'grupo';
        if (sendToGroup && !groupSelect.value && studentGroupSelect.value) groupSelect.value = studentGroupSelect.value;
        if (!sendToGroup && !studentGroupSelect.value && groupSelect.value) {
            studentGroupSelect.value = groupSelect.value;
            populateStudents(false);
        }
        studentGroupField.hidden = sendToGroup;
        studentGroupSelect.disabled = sendToGroup;
        studentGroupSelect.required = !sendToGroup;
        studentField.hidden = sendToGroup;
        studentSelect.disabled = sendToGroup || !studentGroupSelect.value;
        studentSelect.required = !sendToGroup && Boolean(studentGroupSelect.value);
        groupField.hidden = !sendToGroup;
        groupSelect.disabled = !sendToGroup;
        groupSelect.required = sendToGroup;
    };

    const syncType = (previousType = typeSelect.value) => {
        const isExpediente = typeSelect.value === 'expediente';
        if (isExpediente) {
            if (!title.value.trim()) title.value = defaultTitle;
            if (!message.value.trim()) message.value = defaultMessage;
            actionCheckbox.checked = true;
            actionField.hidden = true;
        } else {
            if (previousType === 'expediente') {
                if (title.value.trim() === defaultTitle) title.value = '';
                if (message.value.trim() === defaultMessage) message.value = '';
                actionCheckbox.checked = false;
            }
            actionField.hidden = false;
        }
        title.required = !isExpediente;
        message.required = !isExpediente;
    };

    studentGroupSelect.addEventListener('change', () => populateStudents(false));
    audienceInputs.forEach(input => input.addEventListener('change', syncAudience));
    typeSelect.addEventListener('change', () => {
        syncType(previousType);
        previousType = typeSelect.value;
    });
    populateStudents(true);
    syncAudience();
    syncType();
})();
</script>
@endpush
