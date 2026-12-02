import { apiRequest, esc } from './lib/api';

const searchRoot = document.querySelector('[data-job-search]');

function formValue(form, name) {
    return form?.elements.namedItem(name)?.value?.trim() ?? '';
}

function updateHistory(params) {
    const query = params.toString();
    const nextUrl = `${window.location.pathname}${query ? `?${query}` : ''}`;
    window.history.pushState({}, '', nextUrl);
}

function restoreSearchControls(root) {
    const params = new URLSearchParams(window.location.search);
    const searchForm = document.querySelector('[data-job-search-form]');

    if (searchForm) {
        for (const field of ['q', 'lokasi']) {
            searchForm.elements.namedItem(field).value = params.get(field) ?? '';
        }
    }

    root.querySelectorAll('#desktop-filter-form, #mobile-filter-form').forEach((filterForm) => {
        for (const field of ['kategori', 'tipe', 'sistem', 'gaji_min', 'gaji_max', 'posting']) {
            const control = filterForm.elements.namedItem(field);
            if (control) {
                control.value = params.get(field) ?? '';
            }
        }
    });

    const sort = root.querySelector('[data-job-sort]');
    if (sort) {
        sort.value = params.get('sort') ?? 'terbaru';
    }
}

function syncFilterForms(root, sourceForm) {
    if (!sourceForm) {
        return;
    }

    root.querySelectorAll('#desktop-filter-form, #mobile-filter-form').forEach((targetForm) => {
        if (targetForm === sourceForm) {
            return;
        }

        for (const field of ['kategori', 'tipe', 'sistem', 'gaji_min', 'gaji_max', 'posting']) {
            const sourceControl = sourceForm.elements.namedItem(field);
            const targetControl = targetForm.elements.namedItem(field);
            if (sourceControl && targetControl) {
                targetControl.value = sourceControl.value;
            }
        }
    });
}

function currentFilters(root) {
    const params = new URLSearchParams();
    const searchForm = document.querySelector('[data-job-search-form]');
    const mobileToggle = document.getElementById('mobile-filter-toggle');
    const filterForm = mobileToggle?.checked
        ? root.querySelector('#mobile-filter-form')
        : root.querySelector('#desktop-filter-form');

    for (const field of ['q', 'lokasi']) {
        const value = formValue(searchForm, field);
        if (value !== '') {
            params.set(field, value);
        }
    }

    for (const field of ['kategori', 'tipe', 'sistem', 'gaji_min', 'gaji_max', 'posting']) {
        const value = formValue(filterForm, field);
        if (value !== '') {
            params.set(field, value);
        }
    }

    const sort = root.querySelector('[data-job-sort]')?.value ?? 'terbaru';
    params.set('sort', sort);

    return params;
}

function cardMarkup(job, root) {
    const detailUrl = `${root.dataset.detailBase}/${encodeURIComponent(job.slug)}`;
    const companyUrl = `${root.dataset.companyBase}/${encodeURIComponent(job.company.slug)}`;
    const logoMarkup = job.company.logo_url
        ? `<img src="${esc(job.company.logo_url)}" alt="${esc(`Logo ${job.company.name}`)}" class="h-full w-full object-cover">`
        : `<span aria-hidden="true">${esc(job.company.name.split(/\s+/).slice(0, 2).map((part) => part[0] ?? '').join('').toUpperCase() || 'P')}</span>`;
    const saved = Boolean(job.is_saved);
    const savedControl = root.dataset.canSave === 'true'
        ? `<button type="button" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-slate-200 text-brand-blue hover:bg-blue-50" data-save-job data-save-url="${esc(`${root.dataset.apiUrl}/${encodeURIComponent(job.slug)}/simpan`)}" data-saved="${saved ? 'true' : 'false'}" aria-label="${saved ? 'Hapus dari lowongan tersimpan' : 'Simpan lowongan'}" aria-pressed="${saved ? 'true' : 'false'}"><span class="material-symbols-outlined" aria-hidden="true">${saved ? 'bookmark' : 'bookmark_border'}</span></button>`
        : root.dataset.authenticated === 'false'
            ? `<a href="${esc(root.dataset.loginUrl)}" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-slate-200 text-brand-blue hover:bg-blue-50" aria-label="Masuk untuk menyimpan lowongan"><span class="material-symbols-outlined" aria-hidden="true">bookmark_border</span></a>`
            : '';
    const salary = job.formatted_salary
        ? `<span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-brand-ink">${esc(job.formatted_salary)}</span>`
        : '';
    const featured = job.is_featured
        ? '<span class="rounded-full bg-brand-orange/20 px-3 py-1 text-xs font-bold text-brand-ink">Unggulan</span>'
        : '';
    const published = job.published_at
        ? `<span class="text-xs text-brand-slate">${esc(new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(new Date(job.published_at)))}</span>`
        : '';

    return `<article class="rounded-xl bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:shadow-lg" data-job-card>
        <div class="flex items-start gap-4">
            <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-blue-50 text-sm font-bold text-brand-blue">${logoMarkup}</span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">${featured}${published}</div>
                <h2 class="mt-1 text-lg font-bold text-brand-ink"><a href="${esc(detailUrl)}" class="hover:text-brand-blue hover:underline">${esc(job.title)}</a></h2>
                <a href="${esc(companyUrl)}" class="mt-1 inline-block text-sm font-semibold text-brand-blue hover:underline">${esc(job.company.name)}</a>
                <p class="mt-1 text-sm text-brand-slate">${esc(job.location)}</p>
            </div>${savedControl}
        </div>
        <div class="mt-4 flex flex-wrap gap-2">
            <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-brand-blue">${esc(job.work_system_label ?? job.work_system)}</span>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-brand-ink">${esc(job.employment_type_label ?? job.employment_type)}</span>
            ${salary}
        </div>
    </article>`;
}

function emptyResults() {
    return `<div class="rounded-xl bg-white p-8 text-center shadow-card">
        <span class="material-symbols-outlined text-4xl text-brand-blue" aria-hidden="true">work_off</span>
        <h2 class="mt-3 text-lg font-bold text-brand-ink">Belum ada hasil yang cocok</h2>
        <p class="mt-2 text-brand-slate">Coba ubah kata kunci atau filter pencarian.</p>
    </div>`;
}

function paginationMarkup(links, meta) {
    if (!meta || meta.last_page <= 1) {
        return '';
    }

    const previous = links.prev
        ? `<button type="button" data-job-page="${meta.current_page - 1}" class="min-h-11 rounded-full border border-brand-blue px-4 font-semibold text-brand-blue hover:bg-blue-50">Sebelumnya</button>`
        : '<span></span>';
    const next = links.next
        ? `<button type="button" data-job-page="${meta.current_page + 1}" class="min-h-11 rounded-full border border-brand-blue px-4 font-semibold text-brand-blue hover:bg-blue-50">Berikutnya</button>`
        : '<span></span>';

    return `<div class="flex items-center justify-between gap-3">${previous}<span class="text-sm text-brand-slate">Halaman ${meta.current_page} dari ${meta.last_page}</span>${next}</div>`;
}

function initJobSearch(root) {
    const results = root.querySelector('[data-job-results]');
    const pagination = root.querySelector('[data-job-pagination]');
    const error = root.querySelector('[data-search-error]');
    const count = root.querySelector('[data-result-count]');
    const summary = root.querySelector('[data-result-summary]');
    let debounce;
    let activeRequest = 0;

    async function load(params, pushHistory = true) {
        const requestId = ++activeRequest;
        const requestParams = new URLSearchParams(params);
        if (pushHistory) {
            updateHistory(params);
        }
        requestParams.set('page', params.get('page') ?? '1');
        error.textContent = '';
        root.setAttribute('aria-busy', 'true');

        try {
            const response = await apiRequest(`${root.dataset.apiUrl}?${requestParams.toString()}`);
            if (requestId !== activeRequest) {
                return;
            }
            const jobs = response.data ?? [];
            results.innerHTML = jobs.length
                ? jobs.map((job) => cardMarkup(job, root)).join('')
                : emptyResults();
            pagination.innerHTML = paginationMarkup(response.links ?? {}, response.meta ?? {});
            count.textContent = new Intl.NumberFormat('id-ID').format(response.meta?.total ?? jobs.length);
            const query = params.get('q') ?? '';
            const location = params.get('lokasi') ?? '';
            summary.textContent = query || location
                ? [query, location].filter(Boolean).join(' · ')
                : 'Semua posisi aktif';
            root.dataset.currentPage = requestParams.get('page');
        } catch (requestError) {
            if (requestId !== activeRequest) {
                return;
            }
            error.textContent = requestError.status === 0
                ? 'Koneksi gagal. Periksa jaringan Anda dan coba lagi.'
                : requestError.message;
        } finally {
            if (requestId === activeRequest) {
                root.removeAttribute('aria-busy');
            }
        }
    }

    function submitSearch() {
        const mobileToggle = document.getElementById('mobile-filter-toggle');
        const activeFilterForm = mobileToggle?.checked
            ? root.querySelector('#mobile-filter-form')
            : root.querySelector('#desktop-filter-form');
        syncFilterForms(root, activeFilterForm);
        const params = currentFilters(root);
        params.set('page', '1');
        load(params);
        const toggle = document.getElementById('mobile-filter-toggle');
        if (toggle?.checked) {
            toggle.checked = false;
            toggle.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    root.querySelectorAll('[data-job-filter-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            submitSearch();
        });
        if (form.id === 'desktop-filter-form') {
            form.addEventListener('change', submitSearch);
        }
    });

    document.querySelector('[data-job-search-form]')?.addEventListener('submit', (event) => {
        event.preventDefault();
        submitSearch();
    });
    document.querySelector('[data-job-search-form]')?.addEventListener('input', (event) => {
        if (['q', 'lokasi'].includes(event.target.name)) {
            window.clearTimeout(debounce);
            debounce = window.setTimeout(submitSearch, 350);
        }
    });

    root.querySelector('[data-job-sort]')?.addEventListener('change', submitSearch);
    pagination.addEventListener('click', (event) => {
        const button = event.target.closest('[data-job-page]');
        if (!button) {
            return;
        }

        const params = currentFilters(root);
        params.set('page', button.dataset.jobPage);
        load(params);
        window.scrollTo({ top: root.offsetTop, behavior: 'smooth' });
    });

    window.addEventListener('popstate', () => {
        restoreSearchControls(root);
        const params = new URLSearchParams(window.location.search);
        load(params, false);
    });

    restoreSearchControls(root);
}

async function saveJob(button) {
    const message = document.querySelector('[data-save-message]');
    button.disabled = true;
    if (message) {
        message.textContent = '';
    }

    try {
        const result = await apiRequest(button.dataset.saveUrl, { method: 'POST' });
        button.dataset.saved = result.saved ? 'true' : 'false';
        button.setAttribute('aria-pressed', result.saved ? 'true' : 'false');
        button.setAttribute('aria-label', result.saved ? 'Hapus dari lowongan tersimpan' : 'Simpan lowongan');
        const icon = button.querySelector('.material-symbols-outlined');
        if (icon) {
            icon.textContent = result.saved ? 'bookmark' : 'bookmark_border';
        }
        const text = button.querySelector('[data-save-label]');
        if (text) {
            text.textContent = result.saved ? 'Tersimpan' : 'Simpan lowongan';
        }
        if (message) {
            message.textContent = result.saved ? 'Lowongan disimpan.' : 'Lowongan dihapus dari simpanan.';
        }
    } catch (error) {
        if (error.status === 401) {
            window.location.assign('/login');
        } else if (message) {
            message.textContent = error.message;
        }
    } finally {
        button.disabled = false;
    }
}

function initSaveButtons() {
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-save-job]');
        if (!button || button.closest('form[data-save-form]')) {
            return;
        }

        event.preventDefault();
        saveJob(button);
    });

    document.querySelectorAll('form[data-save-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const button = form.querySelector('[data-save-job]');
            if (button) {
                saveJob(button);
            }
        });
    });
}

function initApplicationModal() {
    const modal = document.querySelector('[data-application-modal]');
    if (!modal) {
        return;
    }

    const openButton = document.querySelector('[data-open-application]');
    const closeButton = modal.querySelector('[data-close-application]');
    const form = modal.querySelector('[data-application-form]');
    const message = modal.querySelector('[data-application-message]');

    if (openButton) {
        openButton.hidden = false;
    }
    document.querySelectorAll('[data-fallback-apply]').forEach((element) => {
        element.hidden = true;
    });

    function close() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.setAttribute('aria-hidden', 'true');
        openButton?.focus();
    }

    openButton?.addEventListener('click', () => {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
        form.querySelector('input:not([type="hidden"])')?.focus();
    });
    closeButton?.addEventListener('click', close);
    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            close();
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal.getAttribute('aria-hidden') === 'false') {
            close();
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        message.textContent = '';
        form.querySelectorAll('[data-error-for]').forEach((field) => {
            field.textContent = '';
        });

        const formData = new FormData(form);
        const cv = formData.get('cv_file');
        const documentFile = formData.get('document_file');
        formData.delete('cv_file');
        formData.delete('document_file');
        if (cv instanceof File && cv.size > 0) {
            formData.set('cv', cv);
        }
        if (documentFile instanceof File && documentFile.size > 0) {
            formData.set('document', documentFile);
        }

        const submitButton = form.querySelector('button[type="submit"]');
        submitButton.disabled = true;
        submitButton.textContent = 'Mengirim...';

        try {
            await apiRequest(form.dataset.apiUrl, { method: 'POST', body: formData });
            form.remove();
            message.textContent = 'Lamaran berhasil dikirim.';
            const applicationsLink = document.createElement('a');
            applicationsLink.href = '/app/lamaran';
            applicationsLink.textContent = 'Lihat lamaran saya';
            applicationsLink.className = 'mt-4 inline-flex min-h-11 items-center font-bold text-brand-blue hover:underline';
            message.after(applicationsLink);
            document.querySelectorAll('[data-open-application], [data-fallback-apply]').forEach((element) => {
                element.hidden = true;
            });
            const appliedMessage = document.querySelector('[data-applied-message]');
            if (appliedMessage) {
                appliedMessage.hidden = false;
            }
        } catch (error) {
            if (error.status === 422) {
                for (const [field, messages] of Object.entries(error.errors)) {
                    const targetField = field === 'cv' ? 'cv' : field === 'document' ? 'document' : field;
                    const target = form.querySelector(`[data-error-for="${CSS.escape(targetField)}"]`);
                    if (target) {
                        target.textContent = messages[0] ?? '';
                    }
                }
                message.textContent = 'Periksa kembali data lamaran Anda.';
            } else if (error.status === 409) {
                message.textContent = 'Anda sudah melamar pada lowongan ini.';
            } else {
                message.textContent = error.message;
            }
        } finally {
            if (submitButton.isConnected) {
                submitButton.disabled = false;
                submitButton.textContent = 'Kirim lamaran';
            }
        }
    });
}

if (searchRoot) {
    initJobSearch(searchRoot);
}
initSaveButtons();
initApplicationModal();
