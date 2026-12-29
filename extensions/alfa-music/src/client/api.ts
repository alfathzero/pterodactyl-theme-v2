function csrf(): string {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

async function request<T>(base: string, path: string, options: RequestInit = {}): Promise<T> {
    const response = await fetch(base + path, {
        credentials: 'same-origin',
        ...options,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrf(),
            ...(options.body instanceof FormData ? {} : { 'Content-Type': 'application/json' }),
            ...(options.headers ?? {}),
        },
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        throw new Error(data.message ?? `Request failed (${response.status})`);
    }
    return data as T;
}

export function musicApi<T>(path: string, options: RequestInit = {}): Promise<T> {
    return request<T>('/api/client/extensions/alfa-music', path, options);
}

export function adminMusicApi<T>(path: string, options: RequestInit = {}): Promise<T> {
    return request<T>('/api/admin/extensions/alfa-music', path, options);
}
