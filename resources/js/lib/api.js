export class ApiError extends Error {
    constructor(message, status, errors = {}) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.errors = errors;
    }
}

export function esc(value) {
    return String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    })[character]);
}

export async function apiRequest(url, options = {}) {
    const headers = new Headers(options.headers ?? {});
    headers.set('Accept', 'application/json');

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    if (csrfToken) {
        headers.set('X-CSRF-TOKEN', csrfToken);
    }

    let body = options.body;
    if (body && !(body instanceof FormData) && typeof body !== 'string') {
        headers.set('Content-Type', 'application/json');
        body = JSON.stringify(body);
    }

    let response;
    try {
        response = await fetch(url, {
            ...options,
            body,
            headers,
            credentials: 'same-origin',
        });
    } catch (error) {
        throw new ApiError(error instanceof Error ? error.message : 'Koneksi jaringan gagal.', 0);
    }

    if (response.status === 204) {
        return null;
    }

    const responseText = await response.text();
    let payload = {};
    if (responseText !== '') {
        try {
            payload = JSON.parse(responseText);
        } catch {
            payload = { message: 'Server mengirim respons yang tidak dapat dibaca.' };
        }
    }

    if (!response.ok) {
        throw new ApiError(
            payload.message ?? 'Permintaan tidak dapat diproses.',
            response.status,
            payload.errors ?? {},
        );
    }

    return payload;
}
