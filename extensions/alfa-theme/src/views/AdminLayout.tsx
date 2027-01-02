import { useEffect, useState } from 'react';
import type { ViewProps } from '@pterodactyl/sdk/theme';
import { usePanelLocation } from '@pterodactyl/sdk';
import Orb from '../components/Orb';
import MusicOrb from '../components/MusicOrb';
import AnnouncementIsland from '../components/AnnouncementIsland';
import PushOptIn from '../components/PushOptIn';
import ThemeBackground from '../components/ThemeBackground';
import AdminLock, { isRestrictedAdminPath } from '../components/AdminLock';

type GuardState = 'loading' | 'main' | 'other' | 'error';

interface GuardStatus {
    main_admin: boolean;
}

const STATUS_URL = '/api/client/extensions/alfa-admin-guard/status';

function Shell({ children, locked = false }: { children: React.ReactNode; locked?: boolean }) {
    return (
        <div className={`alfa-shell${locked ? ' alfa-admin-guard-locked' : ''}`}>
            <div className='alfa-aurora' aria-hidden>
                <span className='alfa-blob alfa-blob-1' />
                <span className='alfa-blob alfa-blob-2' />
                <span className='alfa-blob alfa-blob-3' />
            </div>
            {children}
            <ThemeBackground />
            <AnnouncementIsland />
            <PushOptIn />
            <MusicOrb />
            <Orb floating />
        </div>
    );
}

function Loading() {
    return (
        <div className='alfa-admin-guard-loading' role='status' aria-live='polite'>
            <div>
                <div className='alfa-admin-guard-spinner' aria-hidden='true' />
                Memeriksa akses admin...
            </div>
        </div>
    );
}

export default function AdminLayout({ Default }: ViewProps<'layout.admin'>) {
    const { pathname } = usePanelLocation();
    const [state, setState] = useState<GuardState>('loading');
    const [showLock, setShowLock] = useState(false);
    const [reloadKey, setReloadKey] = useState(0);

    useEffect(() => {
        let alive = true;

        fetch(STATUS_URL, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then(async (response) => {
                if (!response.ok) {
                    throw new Error(`Status admin gagal dimuat (${response.status})`);
                }

                return (await response.json()) as GuardStatus;
            })
            .then((data) => {
                if (alive) {
                    setState(data.main_admin ? 'main' : 'other');
                }
            })
            .catch(() => {
                if (alive) {
                    setState('error');
                }
            });

        return () => {
            alive = false;
        };
    }, [reloadKey]);

    useEffect(() => {
        setShowLock(false);
    }, [pathname]);

    // Cegat klik link ke area sensitif sebelum router memanggil API-nya.
    useEffect(() => {
        if (state !== 'other') {
            return;
        }

        const onClick = (event: MouseEvent) => {
            if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            const target = event.target instanceof Element ? event.target : null;
            const anchor = target?.closest('a[href]') as HTMLAnchorElement | null;
            if (!anchor) {
                return;
            }

            const url = new URL(anchor.href, window.location.origin);
            if (url.origin !== window.location.origin || !isRestrictedAdminPath(url.pathname)) {
                return;
            }

            event.preventDefault();
            event.stopPropagation();
            event.stopImmediatePropagation();
            setShowLock(true);
        };

        document.addEventListener('click', onClick, true);
        return () => document.removeEventListener('click', onClick, true);
    }, [state]);

    if (state === 'loading') {
        return (
            <Shell>
                <Loading />
            </Shell>
        );
    }

    if (state === 'error') {
        return (
            <Shell>
                <div className='alfa-lock-inline'>
                    <div className='alfa-lock-card' role='alert'>
                        <div className='alfa-lock-icon' aria-hidden='true'>
                            <svg viewBox='0 0 24 24' fill='none' stroke='currentColor' strokeWidth='1.9' strokeLinecap='round' strokeLinejoin='round'>
                                <rect x='4' y='11' width='16' height='10' rx='2.5' />
                                <path d='M8 11V7.8a4 4 0 0 1 8 0V11' />
                                <circle cx='12' cy='16' r='1.3' fill='currentColor' stroke='none' />
                            </svg>
                        </div>
                        <div className='alfa-lock-title'>Akses Ditolak</div>
                        <p className='alfa-lock-text'>Gagal memuat status admin.</p>
                        <div className='alfa-lock-actions'>
                            <button type='button' className='alfa-lock-btn is-primary' onClick={() => setReloadKey((key) => key + 1)}>
                                Coba Lagi
                            </button>
                        </div>
                    </div>
                </div>
            </Shell>
        );
    }

    if (state === 'other' && isRestrictedAdminPath(pathname)) {
        return (
            <Shell locked>
                <AdminLock />
            </Shell>
        );
    }

    return (
        <Shell locked={state === 'other'}>
            <Default />
            {state === 'other' && showLock && <AdminLock overlay onClose={() => setShowLock(false)} />}
        </Shell>
    );
}
