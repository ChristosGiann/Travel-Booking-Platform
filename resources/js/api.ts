export class ApiError extends Error {
    constructor(
        public readonly status: number,
        public readonly errors: Record<string, string[]> = {},
    ) {
        super(`Request failed (${status})`);
    }
}

export async function jsonRequest<T>(url: string, init?: RequestInit): Promise<T> {
    const headers = new Headers(init?.headers);
    headers.set('Accept', 'application/json');
    const response = await fetch(url, { ...init, headers, credentials: 'same-origin' });
    if (!response.ok) {
        const data = response.status === 422 ? await response.json() : null;
        throw new ApiError(response.status, data?.errors);
    }

    return (await response.json()) as T;
}

export function postWithCsrf<T>(url: string, payload: Record<string, string> = {}) {
    return sendWithCsrf<T>(url, 'POST', JSON.stringify(payload));
}

export async function sendWithCsrf<T>(url: string, method: 'PUT' | 'POST', body: string) {
    const response = await fetch('/sanctum/csrf-cookie', {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });
    if (!response.ok) throw new ApiError(response.status);

    const cookie = document.cookie.split('; ').find((part) => part.startsWith('XSRF-TOKEN='));
    if (!cookie) throw new ApiError(419);

    return jsonRequest<T>(url, {
        method,
        headers: {
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)),
        },
        body,
    });
}
