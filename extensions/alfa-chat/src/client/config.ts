export type AlfaChatConfig = {
    poll_seconds: number;
    max_message_length: number;
};

const defaults: AlfaChatConfig = {
    poll_seconds: 3,
    max_message_length: 2000,
};

let current: AlfaChatConfig = { ...defaults };

const asNumber = (value: unknown, fallback: number): number => {
    const number = typeof value === 'number' ? value : Number(value);
    return Number.isFinite(number) ? number : fallback;
};

export function setAlfaChatConfig(config: Record<string, unknown>): void {
    current = {
        poll_seconds: Math.min(30, Math.max(1, Math.round(asNumber(config.poll_seconds, defaults.poll_seconds)))),
        max_message_length: Math.min(10000, Math.max(100, Math.round(asNumber(config.max_message_length, defaults.max_message_length)))),
    };
}

export function getAlfaChatConfig(): AlfaChatConfig {
    return current;
}
