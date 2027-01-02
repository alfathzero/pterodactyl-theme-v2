import { useEffect, useState } from 'react';
import { Activity, Globe2, Server, Users } from 'lucide-react';
import { api } from './api';
import { getAlfaWidgetsConfig } from './config';
import ProfileHero from './ProfileHero';

type Overview = {
    user: { username: string; root_admin: boolean; avatar?: string | null; joined?: string | null };
    network: {
        total: number; online: number; offline: number;
        suspended: number; installing: number; nodes: number; uptime_pct: number;
    };
    servers: Array<{
        uuid: string;
        name: string;
        status: string | null;
        online: boolean;
        memory: number;
        disk: number;
        cpu: number;
        address: string | null;
    }>;
    quota: {
        servers: number; memory: number; disk: number; cpu: number; swap: number;
        unlimited: { memory: boolean; disk: boolean; cpu: boolean; swap: boolean };
    };
    bandwidth: {
        interface: string | null; rx: number; tx: number; rx_bps: number; tx_bps: number;
    };
    traffic: { online: number; today: number; total: number; week: number; series: number[] };
};

function Sparkline({ values, id = 'alfaSpGrad', ceiling }: { values: number[]; id?: string; ceiling?: number }) {
    const max = ceiling ?? Math.max(1, ...values);
    const points = values.map((value, index) => {
        const x = (index / Math.max(1, values.length - 1)) * 100;
        const y = 30 - (value / max) * 24;
        return `${x},${y}`;
    });
    const line = points.join(' ');
    const area = `0,32 ${line} 100,32`;

    return (
        <svg viewBox='0 0 100 32' preserveAspectRatio='none' className='alfa-w-spark' aria-hidden>
            <defs>
                <linearGradient id={id} x1='0' y1='0' x2='0' y2='1'>
                    <stop offset='0%' stopColor='currentColor' stopOpacity='0.35' />
                    <stop offset='100%' stopColor='currentColor' stopOpacity='0' />
                </linearGradient>
            </defs>
            <polygon points={area} fill={`url(#${id})`} />
            <polyline points={line} fill='none' stroke='currentColor' strokeWidth='1.8' strokeLinejoin='round' strokeLinecap='round' vectorEffect='non-scaling-stroke' />
        </svg>
    );
}

function formatMb(value: number): string {
    if (value >= 1024) return `${(value / 1024).toFixed(value % 1024 === 0 ? 0 : 1)} GB`;
    return `${value} MB`;
}
function formatBytes(value: number): string {
    if (!Number.isFinite(value) || value <= 0) return '0 B';
    const units = ['B', 'KB', 'MB', 'GB', 'TB'];
    const exp = Math.min(units.length - 1, Math.floor(Math.log(value) / Math.log(1024)));
    const scaled = value / Math.pow(1024, exp);
    return `${exp === 0 || scaled >= 100 ? Math.round(scaled) : scaled.toFixed(1)} ${units[exp]}`;
}
function formatRate(value: number): string {
    return `${formatBytes(value)}/s`;
}

type Usage = { used: number; total: number; pct: number };
type Sample = {
    cpu: number | null; cores: number; ram: Usage; disk: Usage | null;
    load: number | null; uptime: number | null; history: [number | null, number][];
};

function Vps() {
    const { vps_refresh_seconds } = getAlfaWidgetsConfig();
    const [sample, setSample] = useState<Sample | null>(null);
    const [failed, setFailed] = useState(false);
    useEffect(() => {
        let request: AbortController | undefined;
        const refresh = async () => {
            request?.abort();
            if (document.hidden) return;
            const controller = new AbortController();
            request = controller;
            try {
                const result = await api<Sample>('/vps', { signal: controller.signal });
                if (!controller.signal.aborted) {
                    setSample(result);
                    setFailed(false);
                }
            } catch {
                if (!controller.signal.aborted) setFailed(true);
            }
        };
        refresh();
        const timer = window.setInterval(refresh, vps_refresh_seconds * 1000);
        document.addEventListener('visibilitychange', refresh);
        return () => {
            request?.abort();
            window.clearInterval(timer);
            document.removeEventListener('visibilitychange', refresh);
        };
    }, [vps_refresh_seconds]);

    const up = sample?.uptime;
    return <section className='alfa-w-card alfa-vps'>
        <div className='alfa-w-head'>
            <span className='alfa-w-icon is-cyan'><Activity size={16} /></span>
            <h3>VPS Real-Time</h3>
            <span className='alfa-w-count'>Host panel · {vps_refresh_seconds} dtk</span>
        </div>
        {failed ? <span role='status'>Data VPS belum tersedia. Mencoba lagi…</span> : !sample ? 'Memuat…' : <>
            <div className='alfa-vps-grid'>
                {(['cpu', 'ram', 'disk'] as const).map(key => {
                    const usage = key === 'cpu' ? null : sample[key];
                    const pct = key === 'cpu' ? sample.cpu : usage?.pct;
                    const history = key === 'disk' ? [] : sample.history.map(p => p[key === 'cpu' ? 0 : 1]).filter(v => v !== null);
                    return <div key={key}>
                        <div className='alfa-vps-line'><b>{key.toUpperCase()}</b>
                            <strong>{pct != null ? `${pct}%` : key === 'cpu' ? 'Sampling…' : '—'}</strong>
                        </div>
                        <div className='alfa-w-bar'><span style={{ width: `${pct ?? 0}%` }} /></div>
                        <div className='alfa-vps-line'>
                            <span>{usage ? `${usage.used} / ${usage.total} GiB` : key === 'cpu' ? `${sample.cores} vCPU` : 'Partisi /'}</span>
                            {history.length > 1 && <Sparkline values={history} id={`vps-${key}`} ceiling={100} />}
                        </div>
                    </div>;
                })}
            </div>
            <div className='alfa-w-chips'>
                {up != null && <span className='alfa-w-chip'>Uptime {Math.floor(up/86400)} hari {Math.floor(up/3600)%24} jam {Math.floor(up/60)%60} mnt</span>}
                <span className='alfa-w-chip'>Load 1m · {sample.load?.toFixed(2) ?? '—'}</span>
            </div>
        </>}
    </section>;
}

export default function Widgets() {
    const [data, setData] = useState<Overview | null>(null);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        let alive = true;
        let initial = true;

        const refresh = () => {
            if (document.hidden) return;
            api<Overview>('/overview')
                .then((result) => {
                    if (alive) {
                        setData(result);
                        setError(null);
                    }
                })
                .catch((err: Error) => {
                    if (alive && initial) setError(err.message);
                })
                .finally(() => {
                    initial = false;
                });
        };

        refresh();
        const timer = window.setInterval(refresh, 10000);
        document.addEventListener('visibilitychange', refresh);
        api('/visit', { method: 'POST', body: '{}' }).catch(() => undefined);

        return () => {
            alive = false;
            window.clearInterval(timer);
            document.removeEventListener('visibilitychange', refresh);
        };
    }, []);

    if (error) {
        return (
            <div className='alfa-w-wrap'>
                <div className='alfa-w-grid'>
                    <div className='alfa-w-card'><strong>Widget error:</strong> {error}</div>
                </div>
            </div>
        );
    }

    if (!data) {
        return (
            <div className='alfa-w-wrap'>
                <div className='alfa-w-grid'>
                    {[0, 1, 2, 3].map((item) => (
                        <div key={item} className='alfa-w-card alfa-w-skeleton'>Loading…</div>
                    ))}
                </div>
            </div>
        );
    }

    const { network, servers, bandwidth, traffic } = data;
    const onlinePct = network.total ? Math.round((network.online / network.total) * 100) : 0;

    return (
        <div className='alfa-w-wrap'>
            <ProfileHero user={data.user} network={network} serverCount={servers.length} />
            {data.user.root_admin && <Vps />}
            <div className='alfa-w-grid'>
                <div className='alfa-w-card'>
                    <div className='alfa-w-head'>
                        <span className='alfa-w-icon is-cyan'><Globe2 size={15} /></span>
                        <h3>Status Jaringan</h3>
                    </div>
                    <div className='alfa-w-big'>{network.online}<small>/ {network.total} server online</small></div>
                    <div className='alfa-w-bar'><span style={{ width: `${onlinePct}%` }} /></div>
                    <div className='alfa-w-chips'>
                        <span className='alfa-w-chip'><i className='is-muted' /> Offline {network.offline}</span>
                        <span className='alfa-w-chip'><i className='is-danger' /> Suspended {network.suspended}</span>
                        <span className='alfa-w-chip'><i className='is-warn' /> Install {network.installing}</span>
                    </div>
                </div>

                <div className='alfa-w-card'>
                    <div className='alfa-w-head'>
                        <span className='alfa-w-icon is-violet'><Server size={15} /></span>
                        <h3>Server Saya</h3>
                        <span className='alfa-w-count'>{servers.length}</span>
                    </div>
                    <div className='alfa-w-list'>
                        {servers.length === 0 && <div className='alfa-w-sub'>Belum ada server.</div>}
                        {servers.map((server) => (
                            <a key={server.uuid} href={`/server/${server.uuid}`} className='alfa-w-server'>
                                <span className={`alfa-w-dot ${server.online ? 'is-on' : 'is-off'}`} />
                                <span className='alfa-w-name'>{server.name}</span>
                                <span className='alfa-w-meta'>{formatMb(server.memory)} · {server.cpu}%</span>
                            </a>
                        ))}
                    </div>
                </div>

                <div className='alfa-w-card'>
                    <div className='alfa-w-head'>
                        <span className='alfa-w-icon is-emerald'><Activity size={15} /></span>
                        <h3>Bandwidth VPS</h3>
                        <span className='alfa-w-count'>{bandwidth.interface ?? 'host'}</span>
                    </div>
                    <div className='alfa-w-stats'>
                        <div className='alfa-w-stat'>
                            <span>Total Masuk</span>
                            <b>{formatBytes(bandwidth.rx)}</b>
                        </div>
                        <div className='alfa-w-stat'>
                            <span>Total Keluar</span>
                            <b>{formatBytes(bandwidth.tx)}</b>
                        </div>
                        <div className='alfa-w-stat'>
                            <span>Kecepatan Masuk</span>
                            <b>{formatRate(bandwidth.rx_bps)}</b>
                        </div>
                        <div className='alfa-w-stat'>
                            <span>Kecepatan Keluar</span>
                            <b>{formatRate(bandwidth.tx_bps)}</b>
                        </div>
                    </div>
                </div>

                <div className='alfa-w-card'>
                    <div className='alfa-w-head'>
                        <span className='alfa-w-icon is-pink'><Users size={15} /></span>
                        <h3>Traffic Pengunjung</h3>
                    </div>
                    <div className='alfa-w-big'>{traffic.online}<small> online sekarang</small></div>
                    <div className='alfa-w-chart'><Sparkline values={traffic.series} /></div>
                    <div className='alfa-w-chips'>
                        <span className='alfa-w-chip'><Activity size={10} /> Hari ini {traffic.today}</span>
                        <span className='alfa-w-chip'>7 hari {traffic.week}</span>
                        <span className='alfa-w-chip'>Total {traffic.total}</span>
                    </div>
                </div>
            </div>
        </div>
    );
}
