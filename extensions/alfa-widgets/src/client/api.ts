function csrf(): string {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

export async function api<T>(path: string, options: RequestInit = {}, scope: 'client' | 'admin' = 'client'): Promise<T> {
    const base = scope === 'admin'
        ? '/api/admin/extensions/alfa-widgets'
        : '/api/client/extensions/alfa-widgets';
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
    if (!response.ok) {
        let message = `Request failed (${response.status})`;
        try {
            const data = await response.json();
            message = data.message ?? message;
        } catch {
            // ignore non-json error body
        }
        throw new Error(message);
    }
    return response.json() as Promise<T>;
}
