import { useCallback, useEffect, useState } from 'react';

const DISMISS_KEY = 'alfa_push_prompt_dismissed_at';
const DISMISS_FOR_MS = 3 * 24 * 60 * 60 * 1000;
const SW_URL = '/extensions/alfa-widgets/push-sw.js';
const API_BASE = '/api/client/extensions/alfa-widgets';

type PermissionState = 'default' | 'granted' | 'denied' | 'unsupported';

function currentPermission(): PermissionState {
    if (typeof window === 'undefined' || !('Notification' in window) || !('serviceWorker' in navigator) || !('PushManager' in window)) {
        return 'unsupported';
    }
    if (!window.isSecureContext) return 'unsupported';
    return Notification.permission as PermissionState;
}

function dismissedRecently(): boolean {
    try {
        const raw = Number(window.localStorage.getItem(DISMISS_KEY) || 0);
        return Number.isFinite(raw) && raw > 0 && Date.now() - raw < DISMISS_FOR_MS;
    } catch {
        return false;
    }
}

function rememberDismiss(): void {
    try {
        window.localStorage.setItem(DISMISS_KEY, String(Date.now()));
    } catch {
        // ignore storage failures
    }
}

function urlBase64ToUint8Array(base64String: string): Uint8Array {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const raw = window.atob(base64);
    const output = new Uint8Array(raw.length);
    for (let i = 0; i < raw.length; i += 1) output[i] = raw.charCodeAt(i);
    return output;
}

function csrfToken(): string {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

async function api<T>(path: string, options: RequestInit = {}): Promise<T> {
    const response = await fetch(API_BASE + path, {
        credentials: 'same-origin',
        ...options,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken(),
            'Content-Type': 'application/json',
            ...(options.headers ?? {}),
        },
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(data?.message ?? `Request failed (${response.status})`);
    return data as T;
}

async function ensureSubscription(): Promise<void> {
    const registration = await navigator.serviceWorker.register(SW_URL, { scope: '/' });
    await navigator.serviceWorker.ready;
    let subscription = await registration.pushManager.getSubscription();
    if (!subscription) {
        const { publicKey } = await api<{ publicKey: string }>('/push/public-key');
        subscription = await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(publicKey),
        });
    }
    await api('/push/subscribe', { method: 'POST', body: JSON.stringify(subscription.toJSON()) });
}

export default function PushOptIn() {
    const [permission, setPermission] = useState<PermissionState>(() => currentPermission());
    const [visible, setVisible] = useState(
        () => currentPermission() === 'default' && !dismissedRecently()
    );
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        if (permission !== 'granted') return;
        ensureSubscription().catch(() => undefined);
    }, [permission]);

    const close = useCallback(() => {
        rememberDismiss();
        setVisible(false);
    }, []);

    const enable = useCallback(async () => {
        if (permission === 'unsupported') {
            setError('Browser ini tidak mendukung notifikasi web.');
            return;
        }
        setBusy(true);
        setError(null);
        try {
            const result = await Notification.requestPermission();
            setPermission(result as PermissionState);
            if (result === 'granted') {
                await ensureSubscription();
                setVisible(false);
            } else if (result === 'denied') {
                setError('Notifikasi diblokir. Buka pengaturan situs di browser lalu izinkan notifikasi.');
            }
        } catch (err) {
            setError(err instanceof Error ? err.message : 'Gagal mengaktifkan notifikasi.');
        } finally {
            setBusy(false);
        }
    }, [permission]);

    if (!visible || permission === 'unsupported') return null;

    const blocked = permission === 'denied';

    return (
        <div className='alfa-push-backdrop' role='dialog' aria-modal='true' aria-label='Aktifkan notifikasi pengumuman'>
            <div className='alfa-push-card'>
                <div className='alfa-push-icon' aria-hidden>
                    🔔
                </div>
                <h2>{blocked ? 'Notifikasi diblokir browser' : 'Aktifkan Notifikasi Pengumuman'}</h2>
                <p>
                    {blocked
                        ? 'Buka pengaturan situs di browser (ikon gembok / menu situs) → Notifikasi → Izinkan, supaya pengumuman admin sampai ke perangkat kamu.'
                        : 'Supaya pengumuman admin langsung masuk ke HP/PC kamu walau panel ditutup. Klik Izinkan lalu pilih Allow / Always allow.'}
                </p>
                {error && <div className='alfa-push-error'>{error}</div>}
                <div className='alfa-push-actions'>
                    {!blocked && (
                        <button type='button' className='alfa-push-primary' onClick={enable} disabled={busy}>
                            {busy ? 'Memproses…' : 'Izinkan Notifikasi'}
                        </button>
                    )}
                    <button type='button' className='alfa-push-ghost' onClick={close} disabled={busy}>
                        {blocked ? 'Tutup' : 'Nanti'}
                    </button>
                </div>
            </div>
        </div>
    );
}
