function csrf(): string {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

async function request<T>(path: string, options: RequestInit = {}): Promise<T> {
    const response = await fetch('/api/admin/extensions/alfa-maintenance' + path, {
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
        throw new Error((data as { message?: string }).message ?? `Request failed (${response.status})`);
    }

    return data as T;
}

export function maintenanceApi<T>(path: string, options: RequestInit = {}): Promise<T> {
    return request<T>(path, options);
}
