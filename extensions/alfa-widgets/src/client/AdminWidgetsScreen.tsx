import { FormEvent, useEffect, useState } from 'react';
import { api } from './api';

type Announcement = {
    id: number;
    message: string;
    active: boolean;
    created_at: string;
};

export default function AdminWidgetsScreen() {
    const [items, setItems] = useState<Announcement[]>([]);
    const [message, setMessage] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);

    const load = () => {
        api<{ announcements: Announcement[] }>('/announcements', {}, 'admin')
            .then((data) => setItems(data.announcements))
            .catch((err: Error) => setError(err.message));
    };

    useEffect(() => {
        load();
    }, []);

    const add = async (event: FormEvent) => {
        event.preventDefault();
        if (message.trim().length < 3) return;
        setBusy(true);
        setError(null);
        try {
            await api('/announcements', { method: 'POST', body: JSON.stringify({ message: message.trim(), active: true }) }, 'admin');
            setMessage('');
            load();
        } catch (err) {
            setError((err as Error).message);
        } finally {
            setBusy(false);
        }
    };

    const toggle = async (item: Announcement) => {
        await api(`/announcements/${item.id}`, { method: 'PATCH', body: JSON.stringify({ active: !item.active }) }, 'admin');
        load();
    };

    const remove = async (id: number) => {
        await api(`/announcements/${id}`, { method: 'DELETE' }, 'admin');
        load();
    };

    return (
        <div className='alfa-w-admin'>
            <h1>Widget &amp; Pengumuman</h1>
            <p className='alfa-w-sub'>Pengumuman aktif tampil sebagai island di dashboard dan halaman server.</p>

            <form className='alfa-w-form' onSubmit={add}>
                <textarea
                    value={message}
                    onChange={(event) => setMessage(event.target.value)}
                    placeholder='Tulis pengumuman/promo… (maks 500 karakter)'
                    maxLength={500}
                    rows={3}
                />
                <button type='submit' disabled={busy || message.trim().length < 3}>
                    {busy ? 'Menyimpan…' : 'Tambah Pengumuman'}
                </button>
            </form>

            {error && <div className='alfa-w-err'>{error}</div>}

            <div className='alfa-w-ann-list'>
                {items.length === 0 && <div className='alfa-w-sub'>Belum ada pengumuman.</div>}
                {items.map((item) => (
                    <div key={item.id} className='alfa-w-ann-row'>
                        <div className='alfa-w-ann-body'>
                            <span className={`alfa-w-pill ${item.active ? 'is-on' : 'is-off'}`}>{item.active ? 'Aktif' : 'Nonaktif'}</span>
                            <p>{item.message}</p>
                        </div>
                        <div className='alfa-w-ann-actions'>
                            <button type='button' onClick={() => toggle(item)}>{item.active ? 'Matikan' : 'Aktifkan'}</button>
                            <button type='button' className='is-danger' onClick={() => remove(item.id)}>Hapus</button>
                        </div>
                    </div>
                ))}
            </div>
        </div>
    );
}
