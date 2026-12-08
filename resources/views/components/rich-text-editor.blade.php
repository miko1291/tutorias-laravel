@props([
    'id',
    'name',
    'label',
    'value' => '',
    'rows' => 5,
    'maxlength' => 20000,
    'required' => false,
    'placeholder' => null,
])
<div class="rich-text-editor" data-rich-editor data-rich-required="{{ $required ? 'true' : 'false' }}">
    <div class="rich-text-editor__toolbar" role="toolbar" aria-label="Formato de {{ strtolower($label) }}" hidden>
        <button type="button" data-command="bold" title="Negrita" aria-label="Negrita"><strong>B</strong></button>
        <button type="button" data-command="italic" title="Cursiva" aria-label="Cursiva"><em>I</em></button>
        <button type="button" data-command="underline" title="Subrayado" aria-label="Subrayado"><u>U</u></button>
        <span class="rich-text-editor__separator" aria-hidden="true"></span>
        <button type="button" data-command="insertUnorderedList" title="Lista con viñetas" aria-label="Lista con viñetas"><i class="fas fa-list-ul" aria-hidden="true"></i></button>
        <button type="button" data-command="insertOrderedList" title="Lista numerada" aria-label="Lista numerada"><i class="fas fa-list-ol" aria-hidden="true"></i></button>
        <button type="button" data-command="formatBlock" data-value="h3" title="Subtítulo" aria-label="Subtítulo"><strong>H</strong></button>
        <button type="button" data-command="formatBlock" data-value="blockquote" title="Cita" aria-label="Cita"><i class="fas fa-quote-right" aria-hidden="true"></i></button>
        <span class="rich-text-editor__separator" aria-hidden="true"></span>
        <button type="button" data-command="undo" title="Deshacer" aria-label="Deshacer"><i class="fas fa-undo" aria-hidden="true"></i></button>
        <button type="button" data-command="redo" title="Rehacer" aria-label="Rehacer"><i class="fas fa-redo" aria-hidden="true"></i></button>
        <button type="button" data-command="removeFormat" title="Quitar formato" aria-label="Quitar formato"><i class="fas fa-eraser" aria-hidden="true"></i></button>
    </div>
    <textarea id="{{ $id }}" name="{{ $name }}" class="form-control rich-text-editor__source" data-rich-source rows="{{ $rows }}" maxlength="{{ $maxlength }}" placeholder="{{ $placeholder ?? 'Escribe '.$label.'...' }}" @required($required)>{{ $value }}</textarea>
    <div class="rich-text-editor__surface" data-rich-surface contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="{{ $id }}-label" data-placeholder="{{ $placeholder ?? 'Escribe '.$label.'...' }}" hidden></div>
</div>
