import { Cpu, HardDrive, MemoryStick, Server as ServerIcon, Plus } from 'lucide-react';
import { PanelLink, Spinner, bytesToString } from '@pterodactyl/sdk';
import type { ServerCardState, ServerListItem, ViewProps } from '@pterodactyl/sdk/theme';

const unavailableLabels: Record<string, string> = {
    suspended: 'Suspended',
    'connection-error': 'Connection Error',
    maintenance: 'Under Maintenance',
    transferring: 'Transferring',
    installing: 'Installing',
    'restoring-backup': 'Restoring Backup',
    unavailable: 'Unavailable',
};

function statusOf(item: ServerListItem): { label: string; tone: string } {
    const state = item.state;
    if (state.kind === 'loading') return { label: 'Loading', tone: 'loading' };
    if (state.kind === 'unavailable') return { label: unavailableLabels[state.reason] ?? 'Unavailable', tone: 'off' };
    if (state.power === 'running') return { label: 'Running', tone: 'on' };
    if (state.power === 'offline') return { label: 'Offline', tone: 'off' };
    return { label: state.power === 'starting' ? 'Starting' : 'Stopping', tone: 'warn' };
}

function pct(metric: { value: number; limit: number }): number {
    if (!metric.limit || metric.limit <= 0) return 0;
    return Math.min(100, Math.round((metric.value / metric.limit) * 100));
}

function Metric({
    icon,
    label,
    value,
    limit,
    percent,
    danger,
}: {
    icon: React.ReactNode;
    label: string;
    value: string;
    limit: string;
    percent: number;
    danger?: boolean;
}) {
    const unlimited = limit === 'Unlimited';
    return (
        <div className='alfa-sr-metric'>
            <div className='alfa-sr-metric-head'>
                <span>{icon} {label}</span>
                <b>
                    {value}
                    {!unlimited && <em> / {limit}</em>}
                </b>
            </div>
            <div className='alfa-sr-metric-bar'>
                <span className={danger ? 'is-danger' : ''} style={{ width: `${percent}%` }} />
            </div>
        </div>
    );
}

function Metrics({ state }: { state: ServerCardState }) {
    if (state.kind === 'loading') {
        return <div className='alfa-sr-loading'><Spinner size='small' /></div>;
    }
    if (state.kind === 'unavailable') {
        return <div className='alfa-sr-loading'>{unavailableLabels[state.reason] ?? 'Unavailable'}</div>;
    }

    return (
        <div className='alfa-sr-metrics'>
            <Metric
                icon={<Cpu size={12} />}
                label='CPU'
                value={`${state.cpu.value.toFixed(1)}%`}
                limit={state.cpu.limit === 0 ? 'Unlimited' : `${state.cpu.limit}%`}
                percent={pct(state.cpu)}
                danger={state.cpu.alarm === 'danger'}
            />
            <Metric
                icon={<MemoryStick size={12} />}
                label='RAM'
                value={bytesToString(state.memory.value)}
                limit={state.memory.limit === 0 ? 'Unlimited' : bytesToString(state.memory.limit)}
                percent={pct(state.memory)}
                danger={state.memory.alarm === 'danger'}
            />
            <Metric
                icon={<HardDrive size={12} />}
                label='Disk'
                value={bytesToString(state.disk.value)}
                limit={state.disk.limit === 0 ? 'Unlimited' : bytesToString(state.disk.limit)}
                percent={pct(state.disk)}
                danger={state.disk.alarm === 'danger'}
            />
        </div>
    );
}

export default function ServerList({ model }: ViewProps<'dashboard.serverList'>) {
    const { servers, pagination, loading, scope } = model;
    const page = pagination?.currentPage ?? 1;
    const totalPages = pagination?.totalPages ?? 1;

    return (
        <div className='alfa-sr'>
            <div className='alfa-sr-top'>
                <div>
                    <h2>Servers</h2>
                    <p>{pagination?.total ?? servers.length} server · {model.totals.runningOnPage} running</p>
                </div>
                <div className='alfa-sr-actions'>
                    {model.canViewOthers && (
                        <button
                            type='button'
                            className='alfa-sr-toggle'
                            onClick={() => model.actions.setScope(scope === 'mine' ? 'others' : 'mine')}
                        >
                            {scope === 'mine' ? 'Server saya' : 'Server orang lain'}
                        </button>
                    )}
                    {model.canCreateServers && (
                        <PanelLink destination={{ to: '/panel/servers/new' }} className='alfa-sr-new'>
                            <Plus size={14} /> New server
                        </PanelLink>
                    )}
                </div>
            </div>

            {loading && servers.length === 0 ? (
                <div className='alfa-sr-empty'><Spinner centered size='large' /></div>
            ) : servers.length === 0 ? (
                <div className='alfa-sr-empty'>
                    <div className='alfa-sr-empty-icon'><ServerIcon size={22} /></div>
                    <b>Belum ada server</b>
                    <span>Server yang kamu miliki atau diundang akan muncul di sini.</span>
                </div>
            ) : (
                <div className='alfa-sr-grid'>
                    {servers.map((item) => {
                        const status = statusOf(item);
                        const state = item.state;
                        return (
                            <PanelLink
                                key={item.uuid}
                                destination={{ to: '/server/$id', params: { id: item.identifier } }}
                                className={`alfa-sr-card is-${status.tone}`}
                            >
                                <div className='alfa-sr-head'>
                                    <span className='alfa-sr-ic'><ServerIcon size={16} /></span>
                                    <div className='alfa-sr-title'>
                                        <b>{item.name}</b>
                                        {item.description && <span>{item.description}</span>}
                                    </div>
                                    <span className={`alfa-sr-pill is-${status.tone}`}><i />{status.label}</span>
                                </div>
                                {item.address && <div className='alfa-sr-addr'>{item.address}</div>}
                                <Metrics state={state} />
                            </PanelLink>
                        );
                    })}
                </div>
            )}

            {pagination && totalPages > 1 && (
                <div className='alfa-sr-pager'>
                    <button type='button' disabled={page <= 1} onClick={() => model.actions.setPage(page - 1)}>Prev</button>
                    <span>{page} / {totalPages}</span>
                    <button type='button' disabled={page >= totalPages} onClick={() => model.actions.setPage(page + 1)}>Next</button>
                </div>
            )}
        </div>
    );
}
