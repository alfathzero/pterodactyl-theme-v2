import { useEffect, useMemo, useState } from 'react';

type Announcement = { id: number; message: string; created_at: string };

function dismissedIds(): number[] {
    try {
        const raw = window.localStorage.getItem('alfa_dismissed_announcements');
        const parsed = raw ? JSON.parse(raw) : [];
        return Array.isArray(parsed) ? parsed.filter((value) => typeof value === 'number') : [];
    } catch {
        return [];
    }
}

export default function AnnouncementIsland() {
    const [items, setItems] = useState<Announcement[]>([]);
    const [dismissed, setDismissed] = useState<number[]>(() => dismissedIds());
    const [open, setOpen] = useState(false);

    useEffect(() => {
        let alive = true;
        fetch('/api/client/extensions/alfa-widgets/announcements', {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then((response) => (response.ok ? response.json() : null))
            .then((data) => {
                if (alive && data?.announcements) setItems(data.announcements);
            })
            .catch(() => undefined);
        return () => {
            alive = false;
        };
    }, []);

    const visible = useMemo(
        () => items.filter((item) => !dismissed.includes(item.id)),
        [items, dismissed]
    );

    if (visible.length === 0) return null;
    const active = visible[0];

    const dismiss = () => {
        const next = [...new Set([...dismissed, active.id])];
        setDismissed(next);
        setOpen(false);
        try {
            window.localStorage.setItem('alfa_dismissed_announcements', JSON.stringify(next.slice(-100)));
        } catch {
            // ignore storage failures
        }
    };

    return (
        <div className='alfa-island-wrap'>
            <div className='alfa-island' data-open={open ? 'true' : 'false'}>
                <button type='button' className='alfa-island-main' onClick={() => setOpen((value) => !value)}>
                    <span className='alfa-island-dot' aria-hidden />
                    <span className='alfa-island-text'>{active.message}</span>
                    {visible.length > 1 && <span className='alfa-island-count'>+{visible.length - 1}</span>}
                </button>
                <button type='button' className='alfa-island-close' aria-label='Tutup pengumuman' onClick={dismiss}>
                    ✕
                </button>
            </div>
            {open && (
                <div className='alfa-island-panel'>
                    {visible.map((item) => (
                        <div key={item.id} className='alfa-island-item'>
                            <p>{item.message}</p>
                            <span>{new Date(item.created_at).toLocaleString()}</span>
                        </div>
                    ))}
                    <button type='button' className='alfa-island-dismiss-all' onClick={dismiss}>
                        Tandai sudah dibaca
                    </button>
                </div>
            )}
        </div>
    );
}
