function csrf(): string {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

export async function chatApi<T>(path: string, options: RequestInit = {}): Promise<T> {
    const response = await fetch('/api/client/extensions/alfa-chat' + path, {
        credentials: 'same-origin',
        ...options,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrf(),
            'Content-Type': 'application/json',
            ...(options.headers ?? {}),
        },
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        throw new Error(data.message ?? `Request failed (${response.status})`);
    }
    return data as T;
}
