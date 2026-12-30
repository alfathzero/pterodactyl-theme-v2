import { FormEvent, useEffect, useState } from 'react';
import { maintenanceApi } from './api';

type State = {
    enabled: boolean;
    title: string;
    message: string;
    badge: string;
    brand: string;
    progress: number | null;
    eta: string;
    admin_ids: string;
    allow_ips: string;
    bypass_admin_ids: number[];
    preview_url: string;
    public_url: string;
};

type Form = {
    title: string;
    message: string;
    badge: string;
    brand: string;
    progress: string;
    eta: string;
    admin_ids: string;
    allow_ips: string;
};

function formFromState(state: State): Form {
    return {
        title: state.title ?? '',
        message: state.message ?? '',
        badge: state.badge ?? '',
        brand: state.brand ?? '',
        progress: state.progress === null || state.progress === undefined ? '' : String(state.progress),
        eta: state.eta ?? '',
        admin_ids: state.admin_ids ?? '',
        allow_ips: state.allow_ips ?? '',
    };
}

export default function MaintenanceScreen() {
    const [state, setState] = useState<State | null>(null);
    const [form, setForm] = useState<Form | null>(null);
    const [loading, setLoading] = useState(true);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [notice, setNotice] = useState<string | null>(null);
    const [previewKey, setPreviewKey] = useState(0);

    const applyState = (next: State, syncForm: boolean) => {
        setState(next);
        if (syncForm) setForm(formFromState(next));
    };

    const load = () => {
        setLoading(true);
        maintenanceApi<State>('/state')
            .then((data) => {
                applyState(data, true);
                setError(null);
            })
            .catch((err: Error) => setError(err.message))
            .finally(() => setLoading(false));
    };

    useEffect(() => {
        load();
    }, []);

    const toggle = async () => {
        setBusy(true);
        setError(null);
        setNotice(null);
        try {
            const result = await maintenanceApi<{ message: string; state: State }>('/toggle', { method: 'POST' });
            applyState(result.state, false);
            setNotice(result.message);
            setPreviewKey((value) => value + 1);
        } catch (err) {
            setError((err as Error).message);
        } finally {
            setBusy(false);
        }
    };

    const save = async (event: FormEvent) => {
        event.preventDefault();
        if (!form) return;
        setBusy(true);
        setError(null);
        setNotice(null);
        try {
            const rawProgress = form.progress.trim();
            const payload = {
                title: form.title,
                message: form.message,
                badge: form.badge,
                brand: form.brand,
                progress: rawProgress === '' ? null : Number(rawProgress),
                eta: form.eta,
                admin_ids: form.admin_ids,
                allow_ips: form.allow_ips,
            };
            const result = await maintenanceApi<{ message: string; state: State }>('/settings', {
                method: 'PUT',
                body: JSON.stringify(payload),
            });
            applyState(result.state, true);
            setNotice(result.message);
            setPreviewKey((value) => value + 1);
        } catch (err) {
            setError((err as Error).message);
        } finally {
            setBusy(false);
        }
    };

    const setField = (key: keyof Form, value: string) => {
        setForm((current) => (current ? { ...current, [key]: value } : current));
    };

    if (loading && !state) {
        return (
            <div className='alfa-maint-shell'>
                <div className='alfa-maint-card'>Memuat pengaturan maintenance...</div>
            </div>
        );
    }

    if (!state || !form) {
        return (
            <div className='alfa-maint-shell'>
                <div className='alfa-maint-card'>
                    <h1>Maintenance</h1>
                    <div className='alfa-maint-error'>{error ?? 'Gagal memuat pengaturan maintenance.'}</div>
                </div>
            </div>
        );
    }

    return (
        <div className='alfa-maint-shell'>
            <div className='alfa-maint-card'>
                <div className='alfa-maint-head'>
                    <div>
                        <h1>Maintenance Mode</h1>
                        <p>Kunci panel dengan halaman maintenance bergaya galaksi + lagu login. Admin bypass dan IP whitelist tetap bisa masuk.</p>
                    </div>
                    <div className={`alfa-maint-status${state.enabled ? ' is-on' : ''}`}>
                        <i aria-hidden />
                        {state.enabled ? 'AKTIF' : 'NONAKTIF'}
                    </div>
                </div>

                {error ? <div className='alfa-maint-error'>{error}</div> : null}
                {notice ? <div className='alfa-maint-notice'>{notice}</div> : null}

                <div className='alfa-maint-toggle-row'>
                    <div>
                        <b>{state.enabled ? 'Panel sedang dikunci' : 'Panel berjalan normal'}</b>
                        <span>
                            {state.enabled
                                ? 'Semua halaman & API panel diblok, kecuali admin bypass, IP whitelist, dan Wings.'
                                : 'Aktifkan untuk menampilkan halaman maintenance ke semua pengunjung.'}
                        </span>
                    </div>
                    <button
                        type='button'
                        className={`alfa-maint-toggle${state.enabled ? ' is-danger' : ''}`}
                        onClick={toggle}
                        disabled={busy}
                    >
                        {state.enabled ? 'Matikan maintenance' : 'Aktifkan maintenance'}
                    </button>
                </div>

                <form className='alfa-maint-form' onSubmit={save}>
                    <div className='alfa-maint-grid'>
                        <label>
                            Judul
                            <input
                                type='text'
                                value={form.title}
                                onChange={(e) => setField('title', e.target.value)}
                                maxLength={120}
                                required
                            />
                        </label>
                        <label>
                            Badge
                            <input
                                type='text'
                                value={form.badge}
                                onChange={(e) => setField('badge', e.target.value)}
                                maxLength={60}
                            />
                        </label>
                    </div>

                    <label>
                        Pesan
                        <textarea
                            value={form.message}
                            onChange={(e) => setField('message', e.target.value)}
                            maxLength={1000}
                            rows={3}
                            required
                        />
                    </label>

                    <div className='alfa-maint-grid three'>
                        <label>
                            Brand
                            <input
                                type='text'
                                value={form.brand}
                                onChange={(e) => setField('brand', e.target.value)}
                                maxLength={120}
                                placeholder='Default: nama panel'
                            />
                        </label>
                        <label>
                            Progres (0-100)
                            <input
                                type='number'
                                min={0}
                                max={100}
                                value={form.progress}
                                onChange={(e) => setField('progress', e.target.value)}
                                placeholder='Kosongkan = sembunyi'
                            />
                        </label>
                        <label>
                            Estimasi selesai
                            <input
                                type='text'
                                value={form.eta}
                                onChange={(e) => setField('eta', e.target.value)}
                                maxLength={120}
                                placeholder='mis. 30 menit'
                            />
                        </label>
                    </div>

                    <div className='alfa-maint-grid'>
                        <label>
                            ID admin bypass
                            <input
                                type='text'
                                value={form.admin_ids}
                                onChange={(e) => setField('admin_ids', e.target.value)}
                                maxLength={2000}
                                placeholder='pisahkan dengan koma, mis. 1, 2'
                            />
                            <small>
                                Admin Utama (ID {state.bypass_admin_ids.join(', ') || '-'}) otomatis ikut sebagai bypass.
                            </small>
                        </label>
                        <label>
                            IP whitelist
                            <textarea
                                value={form.allow_ips}
                                onChange={(e) => setField('allow_ips', e.target.value)}
                                maxLength={4000}
                                rows={2}
                                placeholder={'satu IP per baris\nmis. 10.0.0.0/24 atau 203.0.113.*'}
                            />
                        </label>
                    </div>

                    <div className='alfa-maint-actions'>
                        <button type='submit' className='alfa-maint-save' disabled={busy}>
                            {busy ? 'Memproses...' : 'Simpan info'}
                        </button>
                        <a className='alfa-maint-link' href={state.public_url} target='_blank' rel='noopener noreferrer'>
                            Lihat halaman maintenance
                        </a>
                    </div>
                </form>
            </div>

            <div className='alfa-maint-card alfa-maint-preview'>
                <div className='alfa-maint-preview-head'>
                    <div>
                        <h2>Preview</h2>
                        <p>Tampilan halaman maintenance dengan pengaturan tersimpan.</p>
                    </div>
                    <button type='button' className='alfa-maint-ghost' onClick={() => setPreviewKey((v) => v + 1)}>
                        Refresh preview
                    </button>
                </div>
                <iframe
                    key={previewKey}
                    src={`${state.preview_url}?v=${previewKey}`}
                    title='Preview halaman maintenance'
                    loading='lazy'
                />
            </div>
        </div>
    );
}
