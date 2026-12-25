import { useEffect, useState } from 'react';
import { leaderboardApi } from './api';
import { getAlfaLeaderboardConfig, type LeaderboardMetric } from './config';

type Row = { uuid: string; name: string; owner: string | null; cpu: number; memory: number; disk: number };
type Data = { metric: string; limit: number; collected_at: string | null; rows: Row[] };

const metrics = [
    { key: 'cpu', label: 'CPU', suffix: '%' },
    { key: 'memory', label: 'RAM', suffix: ' MB' },
    { key: 'disk', label: 'Disk', suffix: ' MB' },
];

export default function LeaderboardScreen({ visible = true, floating = false } = {}) {
    const config = getAlfaLeaderboardConfig();
    const [metric, setMetric] = useState<LeaderboardMetric>(config.default_metric);
    const [limit, setLimit] = useState(config.default_limit);
    const [data, setData] = useState<Data | null>(null);
    const [error, setError] = useState<string | null>(null);
    const limitOptions = Array.from(new Set([...([5, 10, 20, 50]), config.default_limit])).sort((a, b) => a - b);

    useEffect(() => {
        if (!visible) return;
        let active = true;
        const load = () => {
            leaderboardApi<Data>(`/top?metric=${metric}&limit=${limit}`)
                .then((result) => {
                    if (!active) return;
                    setData(result);
                    setError(null);
                })
                .catch((err: Error) => { if (active) setError(err.message); });
        };
        setData(null);
        load();
        const timer = window.setInterval(load, config.refresh_seconds * 1000);
        return () => { active = false; window.clearInterval(timer); };
    }, [metric, limit, visible, config.refresh_seconds]);

    const active = metrics.find((item) => item.key === metric)!;
    const valueOf = (row: Row) => (metric === 'cpu' ? row.cpu : metric === 'memory' ? row.memory : row.disk);

    return (
        <div className='alfa-l-shell'>
            <div className='alfa-l-card'>
                <div className='alfa-l-head'>
                    <div>
                        <h1>🏆 Leaderboard Server</h1>
                        <p>Top {limit} server berdasarkan pemakaian live · refresh {config.refresh_seconds} detik</p>
                    </div>
                    <div className='alfa-l-controls'>
                        {metrics.map((item) => (
                            <button
                                key={item.key}
                                type='button'
                                className={metric === item.key ? 'is-active' : ''}
                                onClick={() => setMetric(item.key)}
                            >
                                {item.label}
                            </button>
                        ))}
                        <select value={limit} onChange={(event) => setLimit(Number(event.target.value))}>
                            {limitOptions.map((option) => (
                                <option key={option} value={option}>Top {option}</option>
                            ))}
                        </select>
                    </div>
                </div>

                {error && <div className='alfa-l-error'>{error}</div>}

                {floating && !!data?.rows.length && <div className='alfa-podium'>
                    {data.rows.slice(0, 3).map((row, i) => <a key={row.uuid} href={`/server/${row.uuid}`} title={row.name}>
                        <span>{['🥇','🥈','🥉'][i]}</span><b>{row.name}</b>
                        <small>{valueOf(row)}{active.suffix}</small>
                    </a>)}
                </div>}
                <div className='alfa-l-list'>
                    {!data && <div className='alfa-l-empty'>Memuat leaderboard…</div>}
                    {data && data.rows.length === 0 && <div className='alfa-l-empty'>Belum ada data server online.</div>}
                    {data?.rows.map((row, index) => {
                        const max = Math.max(1, ...data.rows.map(valueOf));
                        const pct = Math.min(100, (valueOf(row) / max) * 100);
                        return (
                            <a key={row.uuid} href={`/server/${row.uuid}`} className='alfa-l-row'>
                                <span className={`alfa-l-rank rank-${index + 1}`}>{index + 1}</span>
                                <div className='alfa-l-main'>
                                    <div className='alfa-l-top'>
                                        <b>{row.name}</b>
                                        <span>{row.owner ? `@${row.owner}` : '-'}</span>
                                        <strong>{metric === 'cpu' ? row.cpu.toFixed(1) : valueOf(row)}{active.suffix}</strong>
                                    </div>
                                    <div className='alfa-l-bar'><span style={{ width: `${pct}%` }} /></div>
                                </div>
                            </a>
                        );
                    })}
                </div>
                {data?.collected_at && <div className='alfa-l-foot'>Update terakhir: {data.collected_at}</div>}
            </div>
        </div>
    );
}
