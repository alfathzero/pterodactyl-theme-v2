export type AiConfig = {
    configured: boolean;
    enabled: boolean;
    endpoint: string;
    model: string;
    custom_instruction: string;
    has_api_key: boolean;
    last_tested_at: string | null;
    last_test_status: string | null;
    server: {
        id: number;
        name: string;
        identifier: string;
        uuid: string;
    };
    settings: {
        max_steps: number;
        max_file_bytes: number;
        request_timeout: number;
        max_models: number;
        max_test_models: number;
    };
};

export type AiModel = {
    id: number;
    model_id: string;
    display_name: string | null;
    owned_by: string | null;
    is_free: boolean;
    status: 'untested' | 'alive' | 'dead' | string;
    enabled: boolean;
    last_tested_at: string | null;
    last_test_status: string | null;
};

export type ModelsResponse = {
    models: AiModel[];
};

export type ImportModelsResponse = ModelsResponse & {
    message: string;
    total_fetched: number;
    imported: number;
    added: number;
    updated: number;
    skipped: number;
    truncated: boolean;
};

export type TestModelsResponse = ModelsResponse & {
    message: string;
    tested: number;
    alive: number;
    dead: number;
    total: number;
};

export type ModelsActionResponse = ModelsResponse & {
    message: string;
};

export type Conversation = {
    id: number;
    title: string;
    created_at: string;
    updated_at: string;
    last_message: string | null;
    run_status?: 'idle' | 'running' | string;
    is_running?: boolean;
    run_started_at?: string | null;
    run_error?: string | null;
    cancel_requested?: boolean;
};

export type ToolCall = {
    id: string;
    type?: string;
    function: {
        name: string;
        arguments: string;
    };
};

export type AiMessage = {
    id: number;
    role: 'user' | 'assistant' | 'tool' | string;
    content: string | null;
    tool_calls: ToolCall[];
    tool_call_id: string | null;
    name: string | null;
    created_at: string | null;
};

export type ConfigResponse = {
    config: AiConfig;
};

export type ConversationsResponse = {
    conversations: Conversation[];
    config: AiConfig;
};

export type ConversationResponse = {
    conversation: Conversation;
    messages: AiMessage[];
};

export type SendMessageResponse = ConversationResponse & {
    error: string | null;
};

export type ProgressResponse = ConversationResponse & {
    error: string | null;
};

export type CancelResponse = {
    message: string;
    conversation: Conversation;
};

function csrf(): string {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

export async function aaApi<T>(
    serverIdentifier: string,
    path: string,
    options: RequestInit = {}
): Promise<T> {
    const response = await fetch(
        `/api/client/servers/${encodeURIComponent(serverIdentifier)}/extensions/alfa-ai-agent${path}`,
        {
            credentials: 'same-origin',
            cache: 'no-store',
            ...options,
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf(),
                'Content-Type': 'application/json',
                ...(options.headers ?? {}),
            },
        }
    );

    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        const message =
            typeof data?.message === 'string' && data.message
                ? data.message
                : `Request gagal (${response.status})`;
        throw new Error(message);
    }

    return data as T;
}

export function formatTime(value: string | null): string {
    if (!value) return '';
    const date = new Date(value.includes('T') ? value : value.replace(' ', 'T'));
    if (Number.isNaN(date.getTime())) return value;
    return date.toLocaleString([], {
        day: '2-digit',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    });
}
