import { useEffect, useRef, useState } from 'react';

type Track = {
    id: number;
    title: string;
    filename: string;
    url: string;
};

export default function MusicOrb() {
    const [tracks, setTracks] = useState<Track[]>([]);
    const [index, setIndex] = useState(0);
    const [playing, setPlaying] = useState(false);
    const [open, setOpen] = useState(false);
    const audio = useRef<HTMLAudioElement | null>(null);

    useEffect(() => {
        const load = () => {
            fetch('/api/client/extensions/alfa-music/tracks', {
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            })
                .then((response) => (response.ok ? response.json() : null))
                .then((data) => {
                    if (data?.tracks) {
                        setTracks(data.tracks);
                        setIndex((current) => Math.min(current, Math.max(0, data.tracks.length - 1)));
                    }
                })
                .catch(() => undefined);
        };
        load();
        window.addEventListener('alfa-music-updated', load);
        return () => window.removeEventListener('alfa-music-updated', load);
    }, []);

    useEffect(() => {
        const node = audio.current;
        if (!node) return;
        if (playing) node.play().catch(() => setPlaying(false));
        else node.pause();
    }, [playing, index]);

    if (tracks.length === 0) return null;

    const track = tracks[index] ?? tracks[0];

    const toggle = () => setPlaying((value) => !value);
    const next = () => {
        setIndex((current) => (current + 1) % tracks.length);
        setPlaying(true);
    };
    const prev = () => {
        setIndex((current) => (current - 1 + tracks.length) % tracks.length);
        setPlaying(true);
    };

    return (
        <div className='alfa-morb' data-open={open ? 'true' : 'false'}>
            <button type='button' className='alfa-morb-toggle' onClick={() => setOpen((value) => !value)} aria-label='Player musik'>
                {playing ? '♫' : '♪'}
            </button>
            <div className='alfa-morb-panel'>
                <div className='alfa-morb-info'>
                    <b>{track.title}</b>
                    <span>{track.filename}</span>
                </div>
                <div className='alfa-morb-controls'>
                    <button type='button' onClick={prev} aria-label='Sebelumnya'>⏮</button>
                    <button type='button' className='is-main' onClick={toggle} aria-label={playing ? 'Jeda' : 'Putar'}>
                        {playing ? '⏸' : '▶'}
                    </button>
                    <button type='button' onClick={next} aria-label='Berikutnya'>⏭</button>
                </div>
                <a href='/account/music' className='alfa-morb-link'>Kelola playlist</a>
            </div>
            <audio ref={audio} src={track.url} onEnded={next} onPause={() => undefined} />
        </div>
    );
}
