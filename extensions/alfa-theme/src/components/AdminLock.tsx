import type { MouseEvent as ReactMouseEvent } from 'react';

export const RESTRICTED_ADMIN_PREFIXES = [
    '/panel/nodes',
    '/panel/locations',
    '/panel/databases',
    '/panel/mounts',
    '/panel/eggs',
    '/panel/settings',
    '/panel/extensions',
    '/panel/themes',
    '/panel/widgets',
] as const;

export const LOCK_MESSAGE = 'Maaf area sensitif di larang di akses';

export function isRestrictedAdminPath(pathname: string): boolean {
    const path = `/${pathname.replace(/^\/+|\/+$/g, '')}`;

    return RESTRICTED_ADMIN_PREFIXES.some((prefix) => path === prefix || path.startsWith(`${prefix}/`));
}

function LockIcon({ className }: { className?: string }) {
    return (
        <svg
            className={className}
            viewBox='0 0 24 24'
            fill='none'
            stroke='currentColor'
            strokeWidth='1.9'
            strokeLinecap='round'
            strokeLinejoin='round'
            aria-hidden='true'
        >
            <rect x='4' y='11' width='16' height='10' rx='2.5' />
            <path d='M8 11V7.8a4 4 0 0 1 8 0V11' />
            <circle cx='12' cy='16' r='1.3' fill='currentColor' stroke='none' />
        </svg>
    );
}

interface AdminLockProps {
    message?: string;
    title?: string;
    onClose?: () => void;
    overlay?: boolean;
}

export default function AdminLock({
    message = LOCK_MESSAGE,
    title = 'Akses Ditolak',
    onClose,
    overlay = false,
}: AdminLockProps) {
    const stop = (event: ReactMouseEvent) => event.stopPropagation();

    return (
        <div
            className={overlay ? 'alfa-lock-overlay' : 'alfa-lock-inline'}
            role='alert'
            aria-live='assertive'
            onClick={overlay ? onClose : undefined}
        >
            <div className='alfa-lock-card' onClick={overlay ? stop : undefined}>
                <div className='alfa-lock-icon' aria-hidden='true'>
                    <LockIcon />
                </div>
                <div className='alfa-lock-title'>{title}</div>
                <p className='alfa-lock-text'>{message}</p>
                <div className='alfa-lock-actions'>
                    {onClose && (
                        <button type='button' className='alfa-lock-btn is-primary' onClick={onClose}>
                            Kembali
                        </button>
                    )}
                    <a className='alfa-lock-btn' href='/panel'>
                        Dashboard Admin
                    </a>
                </div>
                <div className='alfa-lock-code'>Kode: 503 · Area sensitif</div>
            </div>
        </div>
    );
}
