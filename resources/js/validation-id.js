function resolveFieldLabel(element) {
    const rawLabel = element.labels?.[0]?.innerText
        || element.getAttribute('aria-label')
        || element.getAttribute('placeholder')
        || 'Kolom ini';

    const cleaned = rawLabel.replace(/\*/g, '').replace(/\s+/g, ' ').trim();
    return cleaned || 'Kolom ini';
}

function buildIndonesianMessage(element) {
    const label = resolveFieldLabel(element);
    const { validity } = element;

    if (validity.valueMissing) {
        if (element.tagName === 'SELECT') {
            return `Silakan pilih ${label.toLowerCase()}.`;
        }
        if (element.type === 'file') {
            return `Silakan pilih berkas untuk ${label.toLowerCase()}.`;
        }
        if (element.type === 'checkbox' || element.type === 'radio') {
            return `Silakan pilih salah satu opsi pada ${label.toLowerCase()}.`;
        }
        return `${label} wajib diisi.`;
    }

    if (validity.typeMismatch) {
        if (element.type === 'email') {
            return 'Format alamat email tidak valid (contoh: nama@domain.com).';
        }
        if (element.type === 'url') {
            return 'Format URL tidak valid. Gunakan awalan http:// atau https:// (contoh: https://domain.com).';
        }
        return `Format ${label.toLowerCase()} tidak valid.`;
    }

    if (validity.patternMismatch) {
        return element.title?.trim() || `Format ${label.toLowerCase()} tidak sesuai.`;
    }

    if (validity.tooShort) {
        return `${label} minimal terdiri dari ${element.minLength} karakter (saat ini ${element.value.length} karakter).`;
    }

    if (validity.tooLong) {
        return `${label} maksimal ${element.maxLength} karakter.`;
    }

    if (validity.rangeUnderflow) {
        if (element.type === 'date' || element.type === 'datetime-local') {
            return `${label} tidak boleh sebelum ${element.min.replace('T', ' ')}.`;
        }
        return `${label} minimal bernilai ${element.min}.`;
    }

    if (validity.rangeOverflow) {
        if (element.type === 'date' || element.type === 'datetime-local') {
            return `${label} tidak boleh melebihi ${element.max.replace('T', ' ')}.`;
        }
        return `${label} maksimal bernilai ${element.max}.`;
    }

    if (validity.stepMismatch) {
        return `${label} harus berupa nilai kelipatan yang sesuai.`;
    }

    if (validity.badInput) {
        return `${label} harus diisi dengan format angka yang valid.`;
    }

    return '';
}

function clearCustomValidity(element) {
    if (typeof element.setCustomValidity !== 'function') {
        return;
    }

    element.setCustomValidity('');

    if (element.type === 'radio' && element.name && element.form) {
        element.form.querySelectorAll(`input[type="radio"][name="${CSS.escape(element.name)}"]`).forEach((radio) => {
            radio.setCustomValidity('');
        });
    }
}

document.addEventListener('invalid', (event) => {
    const target = event.target;
    if (!(target instanceof HTMLInputElement || target instanceof HTMLSelectElement || target instanceof HTMLTextAreaElement)) {
        return;
    }

    target.setCustomValidity('');
    const message = buildIndonesianMessage(target);
    if (message) {
        target.setCustomValidity(message);
    }
}, true);

document.addEventListener('input', (event) => {
    clearCustomValidity(event.target);
}, true);

document.addEventListener('change', (event) => {
    clearCustomValidity(event.target);
}, true);
