import { ChangeEvent, useEffect, useRef, useState } from 'react';
import { adminMusicApi } from './api';

type LoginTrackData = {
    track: { size: number; mime: string; url: string } | null;
    max_mb: number;
};

function formatBytes(value: number): string {
    if (value >= 1024 * 1024) return `${(value / 1024 / 1024).toFixed(1)} MB`;
    if (value >= 1024) return `${(value / 1024).toFixed(0)} KB`;
    return `${value} B`;
}

export default function AdminLoginTrackScreen() {
    const [data, setData] = useState<LoginTrackData | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const [notice, setNotice] = useState<string | null>(null);
    const input = useRef<HTMLInputElement | null>(null);

    const load = () => {
        adminMusicApi<LoginTrackData>('/login-track')
            .then((result) => {
                setData(result);
                setError(null);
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
        setNotice(null);
        try {
            const form = new FormData();
            form.append('file', file);
            const result = await adminMusicApi<LoginTrackData>('/login-track', { method: 'POST', body: form });
            setData(result);
            setNotice('Lagu login berhasil dipasang.');
        } catch (err) {
            setError((err as Error).message);
        } finally {
            setBusy(false);
            if (input.current) input.current.value = '';
        }
    };

    const remove = async () => {
        setBusy(true);
        setError(null);
        setNotice(null);
        try {
            const result = await adminMusicApi<LoginTrackData>('/login-track', { method: 'DELETE' });
            setData(result);
            setNotice('Lagu login dihapus.');
        } catch (err) {
            setError((err as Error).message);
        } finally {
            setBusy(false);
        }
    };

    return (
        <div className='alfa-m-shell'>
            <div className='alfa-m-card'>
                <div className='alfa-m-head'>
                    <div>
                        <h1>Lagu Login</h1>
                        <p>Lagu yang diputar otomatis di halaman login. Upload 1 file audio, bisa diganti kapan saja.</p>
                    </div>
                    <label className={`alfa-m-upload${busy ? ' is-busy' : ''}`}>
                        {busy ? 'Memproses...' : data?.track ? 'Ganti lagu' : 'Upload lagu'}
                        <input
                            ref={input}
                            type='file'
                            accept='audio/mpeg,audio/wav,audio/ogg,audio/mp4,audio/aac,audio/flac,.mp3,.wav,.ogg,.m4a,.aac,.flac,.opus'
                            onChange={upload}
                            disabled={busy}
                        />
                    </label>
                </div>

                {error ? <div className='alfa-m-error'>{error}</div> : null}
                {notice ? <div className='alfa-m-notice'>{notice}</div> : null}

                {data?.track ? (
                    <div className='alfa-m-row'>
                        <div className='alfa-m-info'>
                            <b>Lagu login aktif</b>
                            <span>
                                {data.track.mime} · {formatBytes(data.track.size)}
                            </span>
                        </div>
                        <button type='button' className='alfa-m-del' onClick={remove} disabled={busy}>
                            Hapus
                        </button>
                        <audio className='alfa-m-audio' controls src={data.track.url} />
                    </div>
                ) : (
                    <div className='alfa-m-empty'>
                        Belum ada lagu login. Upload file audio (maks {data?.max_mb ?? 30} MB) — mp3, wav, ogg, m4a, aac, flac, atau opus.
                    </div>
                )}
            </div>
        </div>
    );
}
