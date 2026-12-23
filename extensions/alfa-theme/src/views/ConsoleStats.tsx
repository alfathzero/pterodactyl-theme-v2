import { useEffect, useRef, useState } from 'react';
import { Clock, Copy, Cpu, Download, HardDrive, MemoryStick, Upload, Wifi } from 'lucide-react';
import { bytesToString, CopyOnClick } from '@pterodactyl/sdk';
import type { ServerStatMetric, ViewProps } from '@pterodactyl/sdk/theme';

function duration(ms: number) {
    const seconds = Math.floor(ms / 1000);
    const days = Math.floor(seconds / 86400);
    const hm = `${Math.floor(seconds / 3600) % 24}h ${Math.floor(seconds / 60) % 60}m`;
    return days ? `${days}d ${hm}` : `${hm} ${seconds % 60}s`;
}

// Read the panel's websocket model once per second, including unchanged readings.
function Trend({ value }: { value: number }) {
    const latest = useRef(value);
    const [samples, setSamples] = useState([value]);
    useEffect(() => { latest.current = value; }, [value]);
    useEffect(() => {
        const timer = window.setInterval(() => {
            const reading = latest.current;
            if (!document.hidden) setSamples(prev => [...prev.slice(-29), reading]);
        }, 1000);
        return () => window.clearInterval(timer);
    }, []);
    const peak = Math.max(1, ...samples);
    const start = 100 - (samples.length - 1) * 100 / 29;
    const points = samples.map((v, i) => `${start + i * 100 / 29},${15 - 12 * v / peak}`).join(' ');
    return <svg className='acs-trend' viewBox='0 0 100 18' preserveAspectRatio='none' aria-hidden>
        <polygon points={`${start},18 ${points} 100,18`} fill='currentColor' opacity='.1' />
        <polyline points={points} fill='none' stroke='currentColor' strokeWidth='1.6' vectorEffect='non-scaling-stroke' />
    </svg>;
}

export default function ConsoleStats({ model, className }: ViewProps<'server.stats'>) {
    const { state, address, cpu, memory, disk, network, uptime } = model;
    const offline = state === 'offline' || !state;
    const tiles: {label: string; icon: typeof Cpu; value: string; metric?: ServerStatMetric; color: string; limit?: string}[] = [
        { label: 'Uptime', icon: Clock, value: offline ? 'Offline' : uptime ? duration(uptime) : state, color: 'mint' },
        { label: 'CPU Load', icon: Cpu, value: `${cpu.value.toFixed(2)}%`, metric: cpu, limit: `${cpu.limit}%`, color: 'cyan' },
        { label: 'Memory', icon: MemoryStick, value: bytesToString(memory.value), metric: memory, limit: bytesToString(memory.limit), color: 'purple' },
        { label: 'Disk', icon: HardDrive, value: bytesToString(disk.value), metric: disk, limit: bytesToString(disk.limit), color: 'gold' },
        { label: 'Inbound', icon: Download, value: bytesToString(network.rx), color: 'blue' },
        { label: 'Outbound', icon: Upload, value: bytesToString(network.tx), color: 'pink' },
    ];
    return <section className={`acs ${className ?? ''}`} aria-label='Statistik server'>
        <div className='acs-grid'>
            <CopyOnClick text={address}>
                <button type='button' className='acs-card acs-address' disabled={!address} aria-label={`Salin alamat ${address ?? ''}`}>
                    <Wifi size={17}/><span><small>Address</small><b>{address ?? '—'}</b></span><Copy size={16}/>
                </button>
            </CopyOnClick>
            {tiles.map(({label, icon: Icon, value, metric, limit, color}) => {
                const unavailable = offline && metric !== disk;
                return <div key={label} className='acs-card' data-color={color} data-alarm={metric?.alarm}>
                    <small><Icon size={15}/>{label}{label === 'Uptime' && state === 'running' && <i />}</small>
                    <b>{unavailable ? 'Offline' : value}
                        {metric && !unavailable && <span> / {metric.limit ? limit : '∞'}</span>}
                    </b>
                    {metric && !unavailable && (metric.limit > 0 ?
                        <div className='acs-track'><div style={{width: `${Math.min(100, 100 * metric.value / metric.limit)}%`}} /></div> :
                        <Trend key={address ?? label} value={metric.value} />)}
                </div>;
            })}
        </div>
    </section>;
}
