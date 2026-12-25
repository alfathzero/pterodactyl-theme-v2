import { ChangeEvent, useEffect, useRef, useState } from 'react';
import { musicApi } from './api';

type Track = {
    id: number;
    title: string;
    filename: string;
    size: number;
    created_at: string;
    url: string;
};

type Quota = {
    max_tracks: number;
    max_bytes: number;
    max_upload_mb: number;
    allowed_formats: string[];
    used_bytes: number;
    used_tracks: number;
};

type Data = { tracks: Track[]; quota: Quota };

function formatBytes(value: number): string {
    if (value >= 1024 * 1024) return `${(value / 1024 / 1024).toFixed(1)} MB`;
    if (value >= 1024) return `${(value / 1024).toFixed(0)} KB`;
    return `${value} B`;
}

export default function MusicScreen() {
    const [data, setData] = useState<Data | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const [current, setCurrent] = useState<number | null>(null);
    const [playing, setPlaying] = useState(false);
    const input = useRef<HTMLInputElement | null>(null);
    const audio = useRef<HTMLAudioElement | null>(null);

    const load = () => {
        musicApi<Data>('/tracks')
            .then((result) => {
                setData(result);
                setError(null);
                window.dispatchEvent(new Event('alfa-music-updated'));
            })
            .catch((err: Error) => setError(err.message));
    };

    useEffect(() => {
        load();
    }, []);

    const upload = async (event: ChangeEvent<HTMLInputElement>) => {
        const file = event.target.files?.[0];
        if (!file) return;
        setBusy(true);
        setError(null);
        try {
            const form = new FormData();
            form.append('file', file);
            await musicApi('/tracks', { method: 'POST', body: form });
            load();
        } catch (err) {
            setError((err as Error).message);
        } finally {
            setBusy(false);
            if (input.current) input.current.value = '';
        }
    };

    const remove = async (id: number) => {
        try {
            await musicApi(`/tracks/${id}`, { method: 'DELETE' });
            if (current === id) {
                audio.current?.pause();
                setCurrent(null);
            }
            load();
        } catch (err) {
            setError((err as Error).message);
        }
    };

    const play = (track: Track) => {
        if (current === track.id) {
            if (audio.current?.paused) audio.current.play().catch(() => setError('Lagu gagal diputar.'));
            else audio.current?.pause();
            return;
        }
        setCurrent(track.id);
    };

    const tracks = data?.tracks ?? [];
    const skip = (step: number) => {
        const index = tracks.findIndex(track => track.id === current);
        if (tracks.length === 1 && audio.current) {
            audio.current.currentTime = 0;
            audio.current.play().catch(() => setError('Lagu gagal diputar.'));
        } else if (tracks.length) setCurrent(tracks[(index + step + tracks.length) % tracks.length].id);
    };

    const quota = data?.quota;
    const pct = quota ? Math.min(100, Math.round((quota.used_bytes / quota.max_bytes) * 100)) : 0;
    const formats = quota?.allowed_formats?.length ? quota.allowed_formats : ['mp3', 'wav', 'ogg', 'm4a', 'aac', 'flac', 'opus'];
    const accept = formats.map((format) => '.' + format).join(',');

    return (
        <div className='alfa-m-shell'>
            <div className='alfa-m-card'>
                <div className='alfa-m-head'>
                    <div>
                        <h1>🎵 Musik Saya</h1>
                        <p>Upload lagu pribadi, diputar di panel. Privat per akun.</p>
                    </div>
                    <label className={`alfa-m-upload ${busy ? 'is-busy' : ''}`}>
                        {busy ? 'Mengupload…' : '+ Upload Lagu'}
                        <input ref={input} type='file' accept={`${accept},audio/*`} onChange={upload} disabled={busy} />
                    </label>
                </div>

                {quota && (
                    <div className='alfa-m-quota'>
                        <div className='alfa-m-quota-row'>
                            <span>{quota.used_tracks}/{quota.max_tracks} lagu</span>
                            <span>{formatBytes(quota.used_bytes)} / {formatBytes(quota.max_bytes)}</span>
                        </div>
                        <div className='alfa-m-bar'><span style={{ width: `${pct}%` }} /></div>
                    </div>
                )}

                {error && <div className='alfa-m-error'>{error}</div>}

                {current !== null && <div className='alfa-player'>
                    <b>{tracks.find(track => track.id === current)?.title}</b>
                    <audio ref={audio} controls autoPlay className='alfa-m-audio'
                        src={tracks.find(track => track.id === current)?.url}
                        onPlay={() => setPlaying(true)} onPause={() => setPlaying(false)}
                        onError={() => setError('Lagu gagal diputar.')} onEnded={() => skip(1)} />
                    <div>
                        <button type='button' aria-label='Sebelumnya' onClick={() => skip(-1)}>⏮</button>
                        <button type='button' aria-label='Berikutnya' onClick={() => skip(1)}>⏭</button>
                        <label>Volume <input type='range' min='0' max='1' step='.01' defaultValue='1'
                            onChange={e => { if (audio.current) audio.current.volume = Number(e.target.value); }} /></label>
                    </div>
                </div>}
                <div className='alfa-m-list'>
                    {!data && <div className='alfa-m-empty'>Memuat playlist…</div>}
                    {data && data.tracks.length === 0 && (
                        <div className='alfa-m-empty'>Belum ada lagu. Upload {formats.join('/')} maks {quota?.max_upload_mb ?? 25} MB, kuota {quota?.max_tracks ?? 25} lagu / {Math.round((quota?.max_bytes ?? 300 * 1024 * 1024) / 1024 / 1024)} MB.</div>
                    )}
                    {data?.tracks.map((track) => (
                        <div key={track.id} className={`alfa-m-row ${current === track.id ? 'is-playing' : ''}`}>
                            <button type='button' className='alfa-m-play' onClick={() => play(track)} aria-label={current === track.id && playing ? 'Jeda' : 'Putar'}>
                                {current === track.id && playing ? '⏸' : '▶'}
                            </button>
                            <div className='alfa-m-info'>
                                <b>{track.title}</b>
                                <span>{track.filename} · {formatBytes(track.size)}</span>
                            </div>
                            <button type='button' className='alfa-m-del' onClick={() => remove(track.id)}>Hapus</button>
                        </div>
                    ))}
                </div>

            </div>
        </div>
    );
}
