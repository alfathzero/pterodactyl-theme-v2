import { useEffect, useRef, useState } from 'react';

type LoginTrack = {
    enabled: boolean;
    url: string;
    title: string;
    art: string | null;
};

export default function LoginMusic() {
    const [track, setTrack] = useState<LoginTrack | null>(null);
    const [playing, setPlaying] = useState(false);
    const [ready, setReady] = useState(false);
    const audioRef = useRef<HTMLVideoElement | null>(null);
    const unlockedRef = useRef(false);
    const pausedByUserRef = useRef(false);
    const startingRef = useRef(false);
    const canUnmuteRef = useRef(true);
    const lastUnlockRef = useRef(0);
    const retryRef = useRef<number | null>(null);
    const triesRef = useRef(0);

    useEffect(() => {
        let cancelled = false;
        fetch('/extensions/alfa-music/login-track', {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        })
            .then((r) => (r.ok ? r.json() : null))
            .then((data) => {
                if (cancelled || !data || !data.enabled || !data.url) return;
                setTrack(data);
            })
            .catch(() => undefined);
        return () => {
            cancelled = true;
            audioRef.current?.pause();
        };
    }, []);

    const stopRetry = () => {
        if (retryRef.current !== null) {
            window.clearInterval(retryRef.current);
            retryRef.current = null;
        }
    };

    // Autoplay senyap selalu diizinkan browser. Lagu & vinyl langsung jalan,
    // lalu suara dicoba dinyalakan; kalau browser minta interaksi,
    // suara kebuka otomatis di sentuhan/scroll pertama.
    const startMuted = () => {
        const node = audioRef.current;
        if (!node || startingRef.current || pausedByUserRef.current) return;
        if (!node.getAttribute('src') || !node.paused) return;
        startingRef.current = true;
        node.muted = true;
        node.play()
            .then(() => {
                startingRef.current = false;
                triesRef.current = 0;
                setPlaying(true);
                if (unlockedRef.current) {
                    node.muted = false;
                    return;
                }
                if (!canUnmuteRef.current) return;
                window.setTimeout(() => {
                    if (canUnmuteRef.current && !unlockedRef.current && !pausedByUserRef.current && !node.paused) {
                        node.muted = false;
                    }
                }, 180);
            })
            .catch(() => {
                startingRef.current = false;
                setPlaying(false);
            });
    };

    useEffect(() => {
        if (!ready || !track) return;
        startMuted();
        stopRetry();
        triesRef.current = 0;
        retryRef.current = window.setInterval(() => {
            triesRef.current += 1;
            if (triesRef.current > 15) {
                stopRetry();
                return;
            }
            if (pausedByUserRef.current || !audioRef.current?.paused) return;
            startingRef.current = false;
            startMuted();
        }, 1000);
        return stopRetry;
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [ready, track]);

    // Satu kali interaksi pertama di halaman -> buka suara (untuk kasus muted-fallback).
    useEffect(() => {
        const unlock = () => {
            if (unlockedRef.current) return;
            unlockedRef.current = true;
            canUnmuteRef.current = true;
            lastUnlockRef.current = Date.now();
            pausedByUserRef.current = false;
            const node = audioRef.current;
            if (!node) return;
            node.muted = false;
            if (node.paused) {
                startingRef.current = false;
                node.play()
                    .then(() => setPlaying(true))
                    .catch(() => setPlaying(false));
            }
        };
        const events = ['pointerdown', 'touchstart', 'touchend', 'click', 'keydown', 'wheel', 'scroll'];
        const opts: AddEventListenerOptions = { once: true, capture: true, passive: true };
        for (const e of events) window.addEventListener(e, unlock, opts);
        return () => {
            for (const e of events) window.removeEventListener(e, unlock, true);
        };
    }, []);

    const toggle = () => {
        const node = audioRef.current;
        if (!node) return;
        // Interaksi pertama yang barusan membuka suara jangan langsung menjeda lagu.
        if (Date.now() - lastUnlockRef.current < 450 && !node.paused) return;
        if (!node.paused) {
            pausedByUserRef.current = true;
            node.pause();
            setPlaying(false);
        } else {
            pausedByUserRef.current = false;
            unlockedRef.current = true;
            canUnmuteRef.current = true;
            lastUnlockRef.current = Date.now();
            node.muted = false;
            startingRef.current = false;
            startMuted();
        }
    };

    const handlePause = () => {
        const node = audioRef.current;
        if (!node) return;
        // Browser nolak unmute tanpa interaksi -> lanjut muter senyap, jangan berhenti.
        if (!pausedByUserRef.current && !unlockedRef.current && canUnmuteRef.current && node.muted === false && !node.ended && node.currentTime > 0) {
            canUnmuteRef.current = false;
            node.muted = true;
            startingRef.current = false;
            startMuted();
            return;
        }
        setPlaying(false);
    };

    if (!track) return null;

    return (
        <div className={`alfa-login-music${playing ? ' is-playing' : ''}`}>
            <button type='button' className='alfa-lm-disc' onClick={toggle} aria-label={playing ? 'Jeda lagu login' : 'Putar lagu login'}>
                <span className='alfa-lm-vinyl'>
                    {track.art ? (
                        <img src={track.art} alt='' className='alfa-lm-art' loading='lazy' referrerPolicy='no-referrer' />
                    ) : null}
                </span>
                <span className='alfa-lm-center' />
            </button>
            <div className='alfa-lm-side'>
                <b className='alfa-lm-title'>{track.title}</b>
                <div className='alfa-lm-line'>
                    <div className='alfa-lm-eq' aria-hidden>
                        <i />
                        <i />
                        <i />
                        <i />
                    </div>
                </div>
            </div>
            <video
                ref={audioRef}
                className='alfa-lm-media'
                src={track.url}
                muted
                autoPlay
                loop
                preload='auto'
                playsInline
                onPlaying={() => {
                    setPlaying(true);
                }}
                onPause={handlePause}
                onLoadedData={() => setReady(true)}
                onLoadedMetadata={() => setReady(true)}
                onCanPlay={() => setReady(true)}
            />
        </div>
    );
}
