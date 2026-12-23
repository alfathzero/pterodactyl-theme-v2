import { useCallback, useEffect, useRef, useState, type ComponentType } from 'react';
import { ExternalLink, Minus, X } from 'lucide-react';
import { useThemeSettings } from '@pterodactyl/sdk/theme';

type AlfaSettings = {
    shop_url?: string;
    dev_url?: string;
};

const items = [
    { key: 'chat', label: 'Chat Room', href: '/account/chat', icon: '💬' },
    { key: 'leaderboard', label: 'Leaderboard', href: '/account/leaderboard', icon: '🏆' },
    { key: 'music', label: 'Musik', href: '/account/music', icon: '🎵' },
    { key: 'shop', label: 'Shop Bot', href: '', icon: '🛍️' },
    { key: 'dev', label: 'Developer Telegram', href: '', icon: '✈️' },
];

type Screen = ComponentType<{ visible: boolean; floating: boolean; onRead: (id: number) => void }>;
type Loader = () => Promise<{ default: Screen }>;
type Modules = { alfaChatScreen?: Loader; alfaLeaderboardScreen?: Loader; alfaMusicScreen?: Loader };

export default function Orb({ floating = false }: { floating?: boolean }) {
    const [open, setOpen] = useState(false);
    const [active, setActive] = useState('');
    const [screens, setScreens] = useState<Record<string, Screen>>({});
    const [failed, setFailed] = useState('');
    const [unread, setUnread] = useState(0);
    const seen = useRef(-1);
    const trigger = useRef<HTMLButtonElement>(null);
    const panel = useRef<HTMLDivElement>(null);
    const onRead = useCallback((id: number) => {
        seen.current = Math.max(seen.current, id);
        setUnread(0);
    }, []);
    const chatOpen = active === 'chat';
    useEffect(() => {
        if (!floating || chatOpen || !(window as Modules).alfaChatScreen) return;
        const controller = new AbortController();
        const check = async () => {
            if (document.hidden) return;
            try {
                const res = await fetch(`/api/client/extensions/alfa-chat/messages?since=${seen.current}`, {
                    headers: { Accept: 'application/json' }, signal: controller.signal,
                });
                if (!res.ok) return;
                const result = await res.json();
                if (controller.signal.aborted || typeof result.latest !== 'number') return;
                if (seen.current < 0) seen.current = result.latest;
                setUnread(result.unread);
            } catch { /* Retry on the next poll. */ }
        };
        check();
        const timer = window.setInterval(check, 15000);
        document.addEventListener('visibilitychange', check);
        return () => {
            controller.abort();
            window.clearInterval(timer);
            document.removeEventListener('visibilitychange', check);
        };
    }, [floating, chatOpen]);

    useEffect(() => {
        if (!active) return;
        panel.current?.focus({ preventScroll: true });
        if (screens[active]) return;
        const modules = window as Modules;
        const load = active === 'chat' ? modules.alfaChatScreen : active === 'music' ? modules.alfaMusicScreen : modules.alfaLeaderboardScreen;
        if (!load) { setFailed(active); return; }
        let cancelled = false;
        load().then(({ default: Screen }) => {
            if (!cancelled) setScreens(prev => ({ ...prev, [active]: Screen }));
        }).catch(() => { if (!cancelled) setFailed(active); });
        return () => { cancelled = true; };
    }, [active, screens]);

    const hide = (discard = false) => {
        if (discard) setScreens(prev => Object.fromEntries(Object.entries(prev).filter(([key]) => key !== active)));
        setActive('');
        setOpen(false);
        trigger.current?.focus({ preventScroll: true });
    };
    const selected = items.find(item => item.key === active);
    const settings = useThemeSettings<AlfaSettings>();

    const resolveHref = (key: string, fallback: string) => {
        if (key === 'shop') return settings.shop_url || fallback;
        if (key === 'dev') return settings.dev_url || fallback;
        return fallback;
    };

    return (
        <div className='alfa-orb' data-open={open ? 'true' : 'false'} onKeyDown={e => {
            if (e.key === 'Escape' && (active || open)) { e.stopPropagation(); hide(); }
        }}>
            <div className='alfa-float' role='dialog' aria-label={selected?.label} tabIndex={-1} ref={panel} hidden={!selected}>
                {selected && <header>
                    <strong>{selected.icon} {selected.label}</strong>
                    <a href={selected.href} aria-label='Halaman penuh'><ExternalLink size={16}/></a>
                    <button type='button' aria-label='Minimalkan' onClick={() => hide()}><Minus size={18}/></button>
                    <button type='button' aria-label='Tutup jendela' onClick={() => hide(true)}><X size={18}/></button>
                </header>}
                {active && !screens[active] && <p role='status'>{failed === active ? 'Gagal memuat. Coba buka halaman penuh.' : 'Memuat…'}</p>}
                {Object.entries(screens).map(([key, Screen]) => <div key={key} hidden={key !== active} className='alfa-float-body'>
                    <Screen visible={key === active} floating onRead={onRead} />
                </div>)}
            </div>
            <div className='alfa-orb-menu' inert={!open} aria-label='Menu cepat'>
                {items.map((item, index) => {
                    const href = resolveHref(item.key, item.href);
                    if (!href) return null;
                    if (floating && item.href) return <button type='button' key={item.key} className='alfa-orb-item'
                        style={{ transitionDelay: open ? `${index * 35}ms` : '0ms' }}
                        onClick={() => { setOpen(false); setFailed(''); setActive(item.key); }}>
                        <span aria-hidden>{item.icon}</span>{item.label}
                        {item.key === 'chat' && unread > 0 && <b>{unread}</b>}
                    </button>;
                    return (
                        <a
                            key={item.key}
                            href={href || '#'}
                            target={item.key === 'shop' || item.key === 'dev' ? '_blank' : undefined}
                            rel={item.key === 'shop' || item.key === 'dev' ? 'noreferrer' : undefined}
                            className='alfa-orb-item'
                            style={{ transitionDelay: open ? `${index * 35}ms` : '0ms' }}
                            title={item.label}
                            aria-label={item.label}
                        >
                            <span aria-hidden>{item.icon}</span>
                            <span className='alfa-orb-label'>{item.label}</span>
                        </a>
                    );
                })}
            </div>
            {!open && !active && Object.keys(screens).length > 0 && <div className='alfa-resume'>
                {items.filter(item => screens[item.key]).map(item => <button type='button' key={item.key}
                    aria-label={`Buka kembali ${item.label}`} onClick={() => setActive(item.key)}>{item.icon}</button>)}
            </div>}
            <button
                ref={trigger}
                type='button'
                className='alfa-orb-trigger'
                aria-expanded={open}
                aria-label={open ? 'Tutup menu' : 'Buka menu'}
                onClick={() => { setActive(''); setOpen(value => !value); }}
            >
                <span aria-hidden>{open ? '✕' : '✦'}</span>
                {unread > 0 && <b className='alfa-unread' aria-label={`${unread} pesan baru`}>{unread > 99 ? '99+' : unread}</b>}
            </button>
        </div>
    );
}
