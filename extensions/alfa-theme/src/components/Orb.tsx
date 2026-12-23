import { useState } from 'react';
import { useThemeSettings } from '@pterodactyl/sdk/theme';

type AlfaSettings = {
    shop_url?: string;
    dev_url?: string;
};

const items = [
    { key: 'chat', label: 'Chat Room', href: '/account/chat', icon: '💬' },
    { key: 'music', label: 'Musik', href: '/account/music', icon: '🎵' },
    { key: 'shop', label: 'Shop Bot', href: '', icon: '🛍️' },
    { key: 'dev', label: 'Developer Telegram', href: '', icon: '✈️' },
];

export default function Orb() {
    const [open, setOpen] = useState(false);
    const settings = useThemeSettings<AlfaSettings>();

    const resolveHref = (key: string, fallback: string) => {
        if (key === 'shop') return settings.shop_url || fallback;
        if (key === 'dev') return settings.dev_url || fallback;
        return fallback;
    };

    return (
        <div className='alfa-orb' data-open={open ? 'true' : 'false'}>
            <div className='alfa-orb-menu' role='menu' aria-label='Menu cepat'>
                {items.map((item, index) => {
                    const href = resolveHref(item.key, item.href);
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
            <button
                type='button'
                className='alfa-orb-trigger'
                aria-expanded={open}
                aria-label={open ? 'Tutup menu' : 'Buka menu'}
                onClick={() => setOpen((value) => !value)}
            >
                <span aria-hidden>{open ? '✕' : '✦'}</span>
            </button>
        </div>
    );
}
