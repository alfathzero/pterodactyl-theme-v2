export type LeaderboardMetric = 'cpu' | 'memory' | 'disk';

export type AlfaLeaderboardConfig = {
    default_metric: LeaderboardMetric;
    default_limit: number;
    refresh_seconds: number;
};

const defaults: AlfaLeaderboardConfig = {
    default_metric: 'cpu',
    default_limit: 10,
    refresh_seconds: 10,
};

let current: AlfaLeaderboardConfig = { ...defaults };

const asNumber = (value: unknown, fallback: number): number => {
    const number = typeof value === 'number' ? value : Number(value);
    return Number.isFinite(number) ? number : fallback;
};

export function setAlfaLeaderboardConfig(config: Record<string, unknown>): void {
    const metric = config.default_metric === 'memory' || config.default_metric === 'disk' ? config.default_metric : 'cpu';
    current = {
        default_metric: metric,
        default_limit: Math.min(50, Math.max(5, Math.round(asNumber(config.default_limit, defaults.default_limit)))),
        refresh_seconds: Math.min(120, Math.max(5, Math.round(asNumber(config.refresh_seconds, defaults.refresh_seconds)))),
    };
}

export function getAlfaLeaderboardConfig(): AlfaLeaderboardConfig {
    return current;
}
