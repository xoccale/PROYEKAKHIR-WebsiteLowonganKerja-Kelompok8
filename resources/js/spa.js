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
    const saveButtonClasses = saved
        ? 'border-brand-blue bg-brand-blue text-white shadow-sm hover:bg-primary'
        : 'border-slate-200 bg-white text-brand-blue hover:bg-blue-50';
    const saveIconName = saved ? 'bookmark_added' : 'bookmark';
    const saveIconFill = saved ? '1' : '0';
    const saveTitle = saved ? 'Hapus dari lowongan tersimpan' : 'Simpan lowongan';
    const savedControl = root.dataset.canSave === 'true'
        ? `<button type="button" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border transition ${saveButtonClasses}" data-save-job data-save-url="${esc(`${root.dataset.apiUrl}/${encodeURIComponent(job.slug)}/simpan`)}" data-saved="${saved ? 'true' : 'false'}" title="${saveTitle}" aria-label="${saveTitle}" aria-pressed="${saved ? 'true' : 'false'}"><span class="material-symbols-outlined" aria-hidden="true" style="font-variation-settings: 'FILL' ${saveIconFill}">${saveIconName}</span></button>`
        : root.dataset.authenticated === 'false'
            ? `<a href="${esc(root.dataset.loginUrl)}" title="Masuk untuk menyimpan lowongan" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-brand-blue hover:bg-blue-50" aria-label="Masuk untuk menyimpan lowongan"><span class="material-symbols-outlined" aria-hidden="true" style="font-variation-settings: 'FILL' 0">bookmark</span></a>`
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

let saveToastTimer;

function showSaveToast({ variant, title, description, actionHref = '', actionLabel = '' }) {
    let toast = document.querySelector('[data-save-toast]');
    if (!toast) {
        toast = document.createElement('div');
        toast.setAttribute('data-save-toast', '');
        toast.setAttribute('role', 'status');
        toast.setAttribute('aria-live', 'polite');
        document.body.appendChild(toast);
    }

    const styles = {
        saved: {
            wrapper: 'border-emerald-200 bg-emerald-50 text-emerald-950 ring-emerald-200',
            badge: 'bg-emerald-600 text-white',
            icon: 'bookmark_added',
            fill: '1',
            action: 'text-emerald-800 hover:text-emerald-950',
        },
        removed: {
            wrapper: 'border-amber-200 bg-amber-50 text-amber-950 ring-amber-200',
            badge: 'bg-amber-600 text-white',
            icon: 'bookmark_remove',
            fill: '0',
            action: 'text-amber-800 hover:text-amber-950',
        },
        error: {
            wrapper: 'border-rose-200 bg-rose-50 text-rose-950 ring-rose-200',
            badge: 'bg-rose-600 text-white',
            icon: 'error',
            fill: '1',
            action: 'text-rose-800 hover:text-rose-950',
        },
    }[variant];

    toast.className = `fixed bottom-5 left-4 right-4 z-50 flex items-start gap-3 rounded-2xl border p-4 shadow-xl ring-1 sm:left-auto sm:w-96 ${styles.wrapper}`;
    const actionMarkup = actionHref && actionLabel
        ? `<a href="${esc(actionHref)}" class="mt-2 inline-flex items-center gap-1 text-xs font-extrabold underline ${styles.action}">${esc(actionLabel)}<span class="material-symbols-outlined text-[15px]" aria-hidden="true">arrow_forward</span></a>`
        : '';

    toast.innerHTML = `
        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ${styles.badge}">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true" style="font-variation-settings: 'FILL' ${styles.fill}">${styles.icon}</span>
        </span>
        <div class="min-w-0 flex-1">
            <p class="text-sm font-extrabold">${esc(title)}</p>
            <p class="mt-0.5 text-xs leading-relaxed opacity-90">${esc(description)}</p>
            ${actionMarkup}
        </div>
        <button type="button" data-close-save-toast aria-label="Tutup pemberitahuan" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg opacity-70 hover:bg-black/5 hover:opacity-100">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
        </button>
    `;

    toast.hidden = false;
    toast.querySelector('[data-close-save-toast]')?.addEventListener('click', () => {
        toast.hidden = true;
        window.clearTimeout(saveToastTimer);
    });

    window.clearTimeout(saveToastTimer);
    saveToastTimer = window.setTimeout(() => {
        toast.hidden = true;
    }, 4500);
}

function applySaveButtonState(button, saved) {
    const labelText = saved ? 'Hapus dari lowongan tersimpan' : 'Simpan lowongan';
    const isPillButton = Boolean(button.querySelector('[data-save-label]'));

    button.dataset.saved = saved ? 'true' : 'false';
    button.setAttribute('aria-pressed', saved ? 'true' : 'false');
    button.setAttribute('aria-label', labelText);
    button.setAttribute('title', labelText);

    if (isPillButton) {
        button.classList.toggle('bg-brand-blue', saved);
        button.classList.toggle('text-white', saved);
        button.classList.toggle('shadow-sm', saved);
        button.classList.toggle('hover:bg-primary', saved);
        button.classList.toggle('bg-white', !saved);
        button.classList.toggle('text-brand-blue', !saved);
        button.classList.toggle('hover:bg-blue-50', !saved);
    } else {
        button.classList.toggle('border-brand-blue', saved);
        button.classList.toggle('bg-brand-blue', saved);
        button.classList.toggle('text-white', saved);
        button.classList.toggle('shadow-sm', saved);
        button.classList.toggle('hover:bg-primary', saved);
        button.classList.toggle('border-slate-200', !saved);
        button.classList.toggle('bg-white', !saved);
        button.classList.toggle('text-brand-blue', !saved);
        button.classList.toggle('hover:bg-blue-50', !saved);
    }

    const icon = button.querySelector('.material-symbols-outlined');
    if (icon) {
        icon.textContent = saved ? 'bookmark_added' : 'bookmark';
        icon.style.fontVariationSettings = `'FILL' ${saved ? 1 : 0}`;
    }

    const text = button.querySelector('[data-save-label]');
    if (text) {
        text.textContent = saved ? 'Tersimpan' : 'Simpan lowongan';
    }
}

async function saveJob(button) {
    const message = document.querySelector('[data-save-message]');
    button.disabled = true;
    if (message) {
        message.textContent = '';
    }

    try {
        const result = await apiRequest(button.dataset.saveUrl, { method: 'POST' });
        const saved = Boolean(result.saved);
        applySaveButtonState(button, saved);

        if (message) {
            message.textContent = saved
                ? 'Lowongan berhasil disimpan ke daftar Tersimpan.'
                : 'Lowongan dihapus dari daftar simpanan.';
        }

        showSaveToast(saved
            ? {
                variant: 'saved',
                title: 'Lowongan disimpan!',
                description: 'Lowongan berhasil ditambahkan ke daftar Tersimpan Anda.',
                actionHref: '/app/tersimpan',
                actionLabel: 'Lihat Lowongan Tersimpan',
            }
            : {
                variant: 'removed',
                title: 'Dihapus dari simpanan',
                description: 'Lowongan telah dikeluarkan dari daftar Tersimpan Anda.',
            });
    } catch (error) {
        if (error.status === 401) {
            window.location.assign('/login');
        } else {
            if (message) {
                message.textContent = error.message;
            }
            showSaveToast({
                variant: 'error',
                title: 'Gagal memperbarui simpanan',
                description: error.message || 'Terjadi kesalahan. Silakan coba lagi.',
            });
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

    // Submit through the regular authenticated web route. It shares the same
    // CSRF/session cookies and is more reliable on serverless deployments.
    form.addEventListener('submit', () => {
        message.textContent = '';
        const submitButton = form.querySelector('button[type="submit"]');
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.textContent = 'Mengirim...';
        }
    });
}

if (searchRoot) {
    initJobSearch(searchRoot);
}
initSaveButtons();
initApplicationModal();
