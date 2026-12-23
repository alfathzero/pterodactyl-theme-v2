import { useEffect, useState } from 'react';
import { CalendarDays, Network, Pencil, Server, Settings } from 'lucide-react';

type HeroUser = {
    username: string;
    root_admin: boolean;
    avatar?: string | null;
    joined?: string | null;
};

type HeroNetwork = {
    total: number;
    online: number;
    nodes: number;
    uptime_pct: number;
};

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

function joinedLabel(iso?: string | null): string {
    if (!iso) return '';
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) return '';
    return `Gabung ${MONTHS[date.getMonth()]} ${date.getFullYear()}`;
}

function useCountUp(target: number): number {
    const [value, setValue] = useState(target);
    useEffect(() => {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || target === 0) {
            setValue(target);
            return;
        }
        let frame = 0;
        const start = performance.now();
        const tick = (now: number) => {
            const progress = Math.min(1, (now - start) / 650);
            setValue(Math.round(target * (1 - Math.pow(1 - progress, 3))));
            if (progress < 1) frame = requestAnimationFrame(tick);
        };
        frame = requestAnimationFrame(tick);
        return () => cancelAnimationFrame(frame);
    }, [target]);
    return value;
}

function HeroStat({ value, label, suffix }: { value: number; label: string; suffix?: string }) {
    const shown = useCountUp(value);
    return (
        <div className='alfa-hero-stat'>
            <b>{shown}{suffix}</b>
            <span>{label}</span>
        </div>
    );
}

function Avatar({ user }: { user: HeroUser }) {
    const [broken, setBroken] = useState(false);
    useEffect(() => setBroken(false), [user.avatar]);
    const initials = String(user.username || '?').slice(0, 2).toUpperCase();

    return (
        <div className='alfa-hero-avatar'>
            <div className='alfa-hero-avatar-frame'>
                {user.avatar && !broken ? (
                    <img src={user.avatar} alt={`Avatar ${user.username}`} onError={() => setBroken(true)} />
                ) : (
                    <span aria-hidden>{initials}</span>
                )}
            </div>
            <i className='alfa-hero-dot' aria-label='Online' />
        </div>
    );
}

export default function ProfileHero({ user, network, serverCount }: {
    user: HeroUser;
    network: HeroNetwork;
    serverCount: number;
}) {
    const joined = joinedLabel(user.joined);

    return (
        <section className='alfa-hero' aria-label='Profil pengguna'>
            <div className='alfa-hero-cover' aria-hidden>
                <svg className='alfa-hero-waves' viewBox='0 0 720 160' preserveAspectRatio='none'>
                    <g fill='none' stroke='currentColor' strokeWidth='1'>
                        <path className='alfa-hero-wave w1' d='M-40 116 C 90 68, 190 142, 340 98 S 575 40, 780 86' />
                        <path className='alfa-hero-wave w2' d='M-40 96 C 95 44, 198 122, 345 78 S 580 18, 780 62' />
                        <path className='alfa-hero-wave w3' d='M-40 136 C 85 90, 195 160, 350 116 S 585 58, 780 104' />
                    </g>
                </svg>
            </div>

            <div className='alfa-hero-body'>
                <div className='alfa-hero-top'>
                    <Avatar user={user} />
                    <div className='alfa-hero-actions'>
                        <a href='/account' className='alfa-hero-btn'>
                            <Settings size={14} /> Akun
                        </a>
                        <a href='/account' className='alfa-hero-btn is-primary'>
                            <Pencil size={14} /> Edit Profil
                        </a>
                    </div>
                </div>

                <div className='alfa-hero-identity'>
                    <div className='alfa-hero-name'>
                        <h2>{user.username || 'User'}</h2>
                        <span className={`alfa-hero-badge ${user.root_admin ? 'is-admin' : ''}`}>
                            {user.root_admin ? 'Root Admin' : 'User'}
                        </span>
                    </div>
                    <div className='alfa-hero-handle'>
                        @{user.username || 'user'} · {user.root_admin ? 'Administrator' : 'Member'}
                    </div>
                    <p className='alfa-hero-bio'>
                        Selamat datang di dashboard. Status server, kuota resource, dan aktivitas panel tampil real-time di sini.
                    </p>
                </div>

                <div className='alfa-hero-chips'>
                    <span className='alfa-hero-chip is-live'><i /> Online</span>
                    <span className='alfa-hero-chip'><Network size={12} /> {network.nodes} node</span>
                    <span className='alfa-hero-chip'><Server size={12} /> {network.online} server online</span>
                    {joined && <span className='alfa-hero-chip'><CalendarDays size={12} /> {joined}</span>}
                </div>

                <div className='alfa-hero-stats'>
                    <HeroStat value={serverCount} label='Server Saya' />
                    <HeroStat value={network.online} label='Online' />
                    <HeroStat value={network.total} label='Total Server' />
                    <HeroStat value={network.uptime_pct} suffix='%' label='Uptime' />
                </div>
            </div>
        </section>
    );
}
