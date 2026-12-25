export type AlfaWidgetsConfig = {
    vps_refresh_seconds: number;
};

const defaults: AlfaWidgetsConfig = {
    vps_refresh_seconds: 15,
};

let current: AlfaWidgetsConfig = { ...defaults };

const asNumber = (value: unknown, fallback: number): number => {
    const number = typeof value === 'number' ? value : Number(value);
    return Number.isFinite(number) ? number : fallback;
};

export function setAlfaWidgetsConfig(config: Record<string, unknown>): void {
    current = {
        vps_refresh_seconds: Math.min(120, Math.max(5, Math.round(asNumber(config.vps_refresh_seconds, defaults.vps_refresh_seconds)))),
    };
}

export function getAlfaWidgetsConfig(): AlfaWidgetsConfig {
    return current;
}
