(() => {
    function init(form) {
    if (!form) return;
    const fields = [...form.querySelectorAll('.ef-question')];
    const byKey = new Map(fields.map(field => [field.dataset.key, field]));
    const municipalFields = fields.filter(field => field.dataset.municipios);
    const selectedStates = new Map();
    function updateMunicipalities() {
        municipalFields.forEach(field => {
            const parent = byKey.get(field.dataset.estadoClave)?.querySelector('select');
            const select = field.querySelector('select');
            if (!parent || !select) return;
            const state = parent.value;
            if (selectedStates.has(field) && selectedStates.get(field) === state) return;
            const initial = !selectedStates.has(field);
            const previous = select.value;
            const municipalities = JSON.parse(field.dataset.municipios);
            const labels = JSON.parse(field.dataset.etiquetas || '{}');
            const options = [...new Set([...(municipalities[state] || []), 'Otro'])];
            if (initial && previous && !options.includes(previous)) options.push(previous);
            select.replaceChildren();
            ['', ...options].forEach(value => {
                const option = document.createElement('option');
                option.value = value;
                option.textContent = value ? (labels[value] || value) : 'Selecciona una opción';
                select.append(option);
            });
            select.value = initial ? previous : '';
            selectedStates.set(field, state);
        });
    }
    const answers = key => {
        const field = byKey.get(key);
        if (!field) return [];
        return [...field.querySelectorAll('input,select,textarea')].filter(control => !['radio','checkbox'].includes(control.type) || control.checked).map(control => control.value).filter(Boolean);
    };
    const visible = (field, seen = []) => {
        if (!field || seen.includes(field.dataset.key)) return false;
        const condition = JSON.parse(field.dataset.condition || 'null');
        if (!condition) return true;
        const parent = byKey.get(condition.clave);
        const next = [...seen, field.dataset.key];
        const primary = visible(parent, next) && answers(condition.clave).includes(condition.valor);
        const alternative = condition.alternativa && visible(byKey.get(condition.alternativa), next) && answers(condition.alternativa).includes(condition.valor);
        return Boolean(primary || alternative);
    };
    function update() {
        updateMunicipalities();
        fields.forEach(field => {
            const show = visible(field);
            field.hidden = !show;
            field.querySelectorAll('input,select,textarea').forEach(control => { control.disabled = !show; });
            const checkbox = field.querySelector('input[type="checkbox"]');
            const answered = answers(field.dataset.key).length > 0;
            if (checkbox) checkbox.setCustomValidity(show && field.dataset.required === '1' && !answered ? 'Selecciona al menos una opción.' : '');
        });
        form.querySelectorAll('.ef-section').forEach(section => { section.hidden = ![...section.querySelectorAll('.ef-question')].some(field => !field.hidden); });
        const visibleSections = [...form.querySelectorAll('.ef-section')].filter(section => !section.hidden);
        const completedSections = visibleSections.filter(section => {
            const requiredFields = [...section.querySelectorAll('.ef-question')]
                .filter(field => !field.hidden && field.dataset.required === '1');
            return requiredFields.length > 0 && requiredFields.every(field => {
                const controls = [...field.querySelectorAll('input,select,textarea')];
                const answered = controls.some(control => ['radio', 'checkbox'].includes(control.type)
                    ? control.checked
                    : control.value.trim() !== '');
                return answered && controls.every(control => !control.willValidate || control.validity.valid);
            });
        }).length;
        const percent = visibleSections.length ? Math.round(completedSections / visibleSections.length * 100) : 100;
        const progressLabel = form.closest('.ef-document')?.querySelector('#formProgressLabel');
        const progressPercent = form.closest('.ef-document')?.querySelector('#formProgressPercent');
        const progressBar = form.closest('.ef-document')?.querySelector('#formProgressBar');
        if (progressLabel) progressLabel.textContent = `${completedSections} de ${visibleSections.length} secciones completadas`;
        if (progressPercent) progressPercent.textContent = `${percent}%`;
        if (progressBar) { progressBar.style.width = `${percent}%`; progressBar.parentElement.setAttribute('aria-valuenow', String(percent)); }
        form.dispatchEvent(new CustomEvent('expediente:updated'));
    }
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    form.addEventListener('reset', () => window.setTimeout(update, 0));
    update();
    }
    window.ExpedienteForm = {init};
    init(document.getElementById('actualizacionForm'));
})();
