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
    const [blocked, setBlocked] = useState(false);
    const [ready, setReady] = useState(false);
    const audioRef = useRef<HTMLAudioElement | null>(null);
    const unlockedRef = useRef(false);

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

    // Coba muter (bersuara). Kalau diblokir browser mobile, mulai muted (tetap dianggap 'auto putar'),
    // lalu bunyi kebuka pas scan pertama user interaksi di mana pun.
    const tryPlay = async () => {
        const node = audioRef.current;
        if (!node) return;
        node.muted = false;
        try {
            await node.play();
            setPlaying(true);
            setBlocked(false);
        } catch {
            setBlocked(true);
            setPlaying(false);
            try {
                node.muted = true;
                await node.play();
                setPlaying(true);
            } catch {
                setPlaying(false);
            }
        }
    };

    useEffect(() => {
        if (ready && track) tryPlay();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [ready, track]);

    // Satu kali interaksi pertama di halaman -> buka suara (untuk kasus muted-fallback).
    useEffect(() => {
        const unlock = () => {
            const node = audioRef.current;
            if (unlockedRef.current) return;
            unlockedRef.current = true;
            if (!node) return;
            node.muted = false;
            setBlocked(false);
            if (node.paused) {
                node.play().then(() => {
                    setPlaying(true);
                }).catch(() => {
                    setPlaying(false);
                    setBlocked(true);
                });
            }
        };
        const events = ['pointerdown', 'touchstart', 'click', 'keydown'];
        const opts = { once: true, capture: true };
        for (const e of events) window.addEventListener(e, unlock, opts);
        return () => {
            for (const e of events) window.removeEventListener(e, unlock, opts);
        };
    }, []);

    const toggle = () => {
        const node = audioRef.current;
        if (!node) return;
        // Kalau lagi muter senyap (baru buka halaman, browser blokir suara) -> buka suaranya dulu.
        if (node.muted && !node.paused) {
            node.muted = false;
            setBlocked(false);
            return;
        }
        if (!node.paused) {
            node.pause();
            setPlaying(false);
        } else {
            setBlocked(false);
            node.muted = false;
            tryPlay();
        }
    };

    if (!track) return null;

    const hint = blocked ? (playing ? 'Ketuk aktifkan suara' : 'Ketuk untuk putar') : null;

    return (
        <div className={`alfa-login-music${playing ? ' is-playing' : ''}${blocked ? ' is-blocked' : ''}`}>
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
                    {hint ? <span className='alfa-lm-hint'>{hint}</span> : null}
                </div>
            </div>
            <audio
                ref={audioRef}
                src={track.url}
                loop
                preload='auto'
                playsInline
                onPlaying={() => {
                    setPlaying(true);
                }}
                onPause={() => {
                    if (!audioRef.current?.muted) setBlocked(false);
                    setPlaying(false);
                }}
                onLoadedData={() => setReady(true)}
            />
        </div>
    );
}
