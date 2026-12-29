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

    const tryPlay = () => {
        const node = audioRef.current;
        if (!node) return;
        const pending = node.play();
        if (pending) {
            pending.then(() => {
                setPlaying(true);
                setBlocked(false);
            }).catch(() => {
                setBlocked(true);
                setPlaying(false);
            });
        }
    };

    useEffect(() => {
        if (ready && track) tryPlay();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [ready, track]);

    const toggle = () => {
        const node = audioRef.current;
        if (!node) return;
        if (playing && !node.paused) {
            node.pause();
            setPlaying(false);
        } else {
            setBlocked(false);
            tryPlay();
        }
    };

    if (!track) return null;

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
                    {blocked ? <span className='alfa-lm-hint'>Ketuk untuk putar</span> : null}
                </div>
            </div>
            <audio
                ref={audioRef}
                src={track.url}
                loop
                preload='auto'
                onPlaying={() => {
                    setPlaying(true);
                    setBlocked(false);
                }}
                onPause={() => setPlaying(false)}
                onLoadedData={() => setReady(true)}
            />
        </div>
    );
}
