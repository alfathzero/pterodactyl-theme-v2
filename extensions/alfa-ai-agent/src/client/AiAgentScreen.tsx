import { FormEvent, KeyboardEvent, useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { useCurrentServer } from '@pterodactyl/sdk';
import {
    Bot,
    LoaderCircle,
    Menu,
    Plus,
    Send,
    Settings,
    Sparkles,
    Square,
    TriangleAlert,
    Wrench,
} from 'lucide-react';
import {
    aaApi,
    formatTime,
    type AiConfig,
    type AiMessage,
    type CancelResponse,
    type Conversation,
    type ConversationResponse,
    type ConversationsResponse,
    type ProgressResponse,
    type SendMessageResponse,
    type ToolCall,
} from './api';
import ConfigForm from './ConfigForm';
import ConversationSidebar from './ConversationSidebar';

function RichText({ text }: { text: string }) {
    const parts = text.split(/(```[\s\S]*?```)/g);
    return (
        <>
            {parts.map((part, index) => {
                if (part.startsWith('```')) {
                    const body = part.replace(/^```[^\n]*\n?/, '').replace(/```$/, '');
                    return (
                        <pre key={index} className="aa-code">
                            <code>{body}</code>
                        </pre>
                    );
                }
                if (!part) return null;
                return (
                    <span key={index} className="aa-text">
                        {part}
                    </span>
                );
            })}
        </>
    );
}

function toolArgsPreview(name: string, raw: string): string {
    try {
        const args = JSON.parse(raw || '{}') as Record<string, unknown>;
        if (typeof args.path === 'string') {
            if (name === 'write_file' && typeof args.content === 'string') {
                return `${args.path} · ${args.content.length} karakter`;
            }
            return args.path;
        }
        if (typeof args.command === 'string') return args.command;
        if (typeof args.lines === 'number') return `${args.lines} baris`;
        return '';
    } catch {
        return raw.slice(0, 80);
    }
}

function ToolCards({
    calls,
    results,
}: {
    calls: ToolCall[];
    results: Record<string, AiMessage>;
}) {
    if (!calls.length) return null;

    return (
        <div className="aa-tools">
            {calls.map((call) => {
                const preview = toolArgsPreview(call.function.name, call.function.arguments);
                const result = results[call.id];

                if (!result) {
                    return (
                        <div key={call.id} className="aa-tool is-pending" role="status">
                            <div className="aa-tool-head">
                                <LoaderCircle size={13} className="aa-spin" aria-hidden />
                                <span>{call.function.name}</span>
                                {preview ? <code>{preview}</code> : null}
                                <em>jalan...</em>
                            </div>
                        </div>
                    );
                }

                return (
                    <details key={call.id} className="aa-tool">
                        <summary>
                            <Wrench size={13} aria-hidden />
                            <span>{call.function.name}</span>
                            {preview ? <code>{preview}</code> : null}
                            <em className="aa-tool-state">selesai</em>
                        </summary>
                        <pre>{result.content ?? ''}</pre>
                    </details>
                );
            })}
        </div>
    );
}

export default function AiAgentScreen() {
    const server = useCurrentServer();
    const identifier = server?.attributes.identifier ?? '';
    const serverName = server?.attributes.name ?? 'Server';

    const [config, setConfig] = useState<AiConfig | null>(null);
    const [conversations, setConversations] = useState<Conversation[]>([]);
    const [activeId, setActiveId] = useState<number | null>(null);
    const [messages, setMessages] = useState<AiMessage[]>([]);
    const [loading, setLoading] = useState(true);
    const [loadingConversations, setLoadingConversations] = useState(true);
    const [loadingMessages, setLoadingMessages] = useState(false);
    const [posting, setPosting] = useState(false);
    const [clock, setClock] = useState(() => Date.now());
    const [error, setError] = useState<string | null>(null);
    const [input, setInput] = useState('');
    const [configOpen, setConfigOpen] = useState(false);
    const [sidebarOpen, setSidebarOpen] = useState(false);
    const [sidebarCollapsed, setSidebarCollapsed] = useState(false);
    const scrollRef = useRef<HTMLDivElement | null>(null);
    const messagesRef = useRef<AiMessage[]>([]);
    const pollFailuresRef = useRef(0);
    messagesRef.current = messages;

    const upsertConversation = useCallback((conversation: Conversation) => {
        setConversations((prev) => [
            conversation,
            ...prev.filter((item) => item.id !== conversation.id),
        ]);
    }, []);

    const mergeMessages = useCallback((incoming: AiMessage[]) => {
        if (!incoming.length) return;
        setMessages((prev) => {
            const map = new Map(prev.map((message) => [message.id, message]));
            incoming.forEach((message) => map.set(message.id, message));
            return Array.from(map.values()).sort((a, b) => a.id - b.id);
        });
    }, []);

    const loadConversations = useCallback(async () => {
        if (!identifier) return;
        setLoadingConversations(true);
        try {
            const res = await aaApi<ConversationsResponse>(identifier, '/conversations');
            setConfig(res.config);
            setConversations(res.conversations);
            if (!res.config.configured) setConfigOpen(true);
        } catch (err) {
            setError((err as Error).message);
        } finally {
            setLoadingConversations(false);
        }
    }, [identifier]);

    useEffect(() => {
        if (!identifier) return;
        let cancelled = false;
        setLoading(true);
        aaApi<ConversationsResponse>(identifier, '/conversations')
            .then((res) => {
                if (cancelled) return;
                setConfig(res.config);
                setConversations(res.conversations);
                if (!res.config.configured) setConfigOpen(true);
            })
            .catch((err) => {
                if (!cancelled) setError((err as Error).message);
            })
            .finally(() => {
                if (!cancelled) {
                    setLoading(false);
                    setLoadingConversations(false);
                }
            });
        return () => {
            cancelled = true;
        };
    }, [identifier]);

    const activeConversation = useMemo(
        () => conversations.find((item) => item.id === activeId) ?? null,
        [conversations, activeId]
    );
    const running = activeConversation?.is_running === true;
    const sending = posting || running;
    const cancelRequested = activeConversation?.cancel_requested === true;

    useEffect(() => {
        const node = scrollRef.current;
        if (!node) return;
        node.scrollTop = node.scrollHeight;
    }, [messages, sending]);

    const toolArgsById = useMemo(() => {
        const map: Record<string, { name: string; arguments: string }> = {};
        messages.forEach((message) => {
            message.tool_calls?.forEach((call) => {
                map[call.id] = { name: call.function.name, arguments: call.function.arguments };
            });
        });
        return map;
    }, [messages]);

    const toolResultsById = useMemo(() => {
        const map: Record<string, AiMessage> = {};
        messages.forEach((message) => {
            if (message.role === 'tool' && message.tool_call_id) {
                map[message.tool_call_id] = message;
            }
        });
        return map;
    }, [messages]);

    const toolCallIds = useMemo(() => {
        const ids = new Set<string>();
        messages.forEach((message) => {
            if (message.role === 'assistant') {
                message.tool_calls?.forEach((call) => ids.add(call.id));
            }
        });
        return ids;
    }, [messages]);

    useEffect(() => {
        if (!sending) return;
        setClock(Date.now());
        const timer = window.setInterval(() => setClock(Date.now()), 1000);
        return () => window.clearInterval(timer);
    }, [sending]);

    useEffect(() => {
        if (!identifier || activeId === null || !running) return;
        let cancelled = false;
        let timer: number | undefined;

        const poll = async () => {
            const lastId = messagesRef.current.reduce((max, message) => Math.max(max, message.id), 0);
            try {
                const res = await aaApi<ProgressResponse>(
                    identifier,
                    `/conversations/${activeId}/progress?after_id=${lastId}`
                );
                if (cancelled) return;
                pollFailuresRef.current = 0;
                mergeMessages(res.messages);
                upsertConversation(res.conversation);
                if (res.conversation.is_running) {
                    timer = window.setTimeout(() => void poll(), 700);
                }
            } catch (err) {
                if (cancelled) return;
                pollFailuresRef.current += 1;
                if (pollFailuresRef.current >= 5) {
                    setError(`Koneksi progress terputus: ${(err as Error).message}`);
                }
                timer = window.setTimeout(
                    () => void poll(),
                    pollFailuresRef.current >= 5 ? 4000 : 1200
                );
            }
        };

        timer = window.setTimeout(() => void poll(), 250);
        return () => {
            cancelled = true;
            if (timer !== undefined) window.clearTimeout(timer);
        };
    }, [identifier, activeId, running, mergeMessages, upsertConversation]);

    const toggleSidebar = () => {
        setSidebarOpen((value) => !value);
        setSidebarCollapsed((value) => !value);
    };

    const startNew = () => {
        setActiveId(null);
        setMessages([]);
        setInput('');
        setError(null);
        setConfigOpen(false);
        setSidebarOpen(false);
        pollFailuresRef.current = 0;
    };

    const selectConversation = async (id: number) => {
        if (!identifier) return;
        setSidebarOpen(false);
        setLoadingMessages(true);
        setError(null);
        pollFailuresRef.current = 0;
        try {
            const res = await aaApi<ConversationResponse>(identifier, `/conversations/${id}`);
            setActiveId(id);
            setMessages(res.messages);
            upsertConversation(res.conversation);
        } catch (err) {
            setError((err as Error).message);
        } finally {
            setLoadingMessages(false);
        }
    };

    const renameConversation = async (id: number, title: string) => {
        if (!identifier) return;
        try {
            const res = await aaApi<{ conversation: Conversation }>(identifier, `/conversations/${id}`, {
                method: 'PATCH',
                body: JSON.stringify({ title }),
            });
            setConversations((prev) =>
                prev.map((item) => (item.id === id ? res.conversation : item))
            );
        } catch (err) {
            setError((err as Error).message);
        }
    };

    const deleteConversation = async (id: number) => {
        if (!identifier) return;
        try {
            await aaApi(identifier, `/conversations/${id}`, { method: 'DELETE' });
            setConversations((prev) => prev.filter((item) => item.id !== id));
            if (activeId === id) {
                setActiveId(null);
                setMessages([]);
            }
        } catch (err) {
            setError((err as Error).message);
        }
    };

    const sendPrompt = async (raw: string, clearInputAfter: boolean) => {
        const prompt = raw.trim();
        if (!prompt || sending || !identifier || !config?.configured) return;

        setPosting(true);
        setError(null);
        pollFailuresRef.current = 0;

        try {
            let id = activeId;
            if (id === null) {
                const created = await aaApi<{
                    conversation: Conversation;
                    messages: AiMessage[];
                }>(identifier, '/conversations', { method: 'POST', body: JSON.stringify({}) });
                id = created.conversation.id;
                setActiveId(id);
                upsertConversation(created.conversation);
            }

            const res = await aaApi<SendMessageResponse>(identifier, `/conversations/${id}/messages`, {
                method: 'POST',
                body: JSON.stringify({ message: prompt }),
            });

            if (clearInputAfter) setInput('');
            setMessages(res.messages);
            upsertConversation(res.conversation);
            if (res.error) setError(res.error);
        } catch (err) {
            setError((err as Error).message);
            void loadConversations();
        } finally {
            setPosting(false);
        }
    };

    const sendMessage = () => sendPrompt(input, true);

    const cancelRun = async () => {
        if (!identifier || activeId === null || !running) return;
        try {
            const res = await aaApi<CancelResponse>(identifier, `/conversations/${activeId}/cancel`, {
                method: 'POST',
                body: JSON.stringify({}),
            });
            upsertConversation(res.conversation);
        } catch (err) {
            setError((err as Error).message);
        }
    };

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        void sendMessage();
    };

    const handleKeyDown = (event: KeyboardEvent<HTMLTextAreaElement>) => {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            void sendMessage();
        }
    };

    const handleConfigSaved = (next: AiConfig) => {
        if (!config?.configured) {
            setConfigOpen(true);
        }
        setConfig(next);
        setError(null);
    };

    if (loading && !config) {
        return (
            <div className="aa-shell">
                <div className="aa-card aa-loading">
                    <LoaderCircle size={20} className="aa-spin" aria-hidden />
                    <span>Memuat AI Agent...</span>
                </div>
            </div>
        );
    }

    const configured = config?.configured === true;
    const enabled = configured && config?.enabled !== false;
    const showConfig = config !== null && configOpen;
    const startedTs = activeConversation?.run_started_at
        ? new Date(
              activeConversation.run_started_at.includes('T')
                  ? activeConversation.run_started_at
                  : activeConversation.run_started_at.replace(' ', 'T')
          ).getTime()
        : NaN;
    const elapsed = sending && Number.isFinite(startedTs)
        ? Math.max(0, Math.floor((clock - startedTs) / 1000))
        : null;

    return (
        <div className="aa-shell">
            <header className="aa-card aa-topbar">
                <button
                    type="button"
                    className="aa-icon-btn aa-hamburger"
                    onClick={toggleSidebar}
                    aria-label="Buka atau tutup riwayat percakapan"
                    aria-expanded={sidebarOpen}
                >
                    <Menu size={18} aria-hidden />
                </button>

                <div className="aa-brand">
                    <span className="aa-brand-icon">
                        <Bot size={19} aria-hidden />
                    </span>
                    <div>
                        <h1>AI Agent</h1>
                        <p>
                            {serverName}
                            {activeConversation ? ` · ${activeConversation.title}` : ' · Percakapan baru'}
                        </p>
                    </div>
                </div>

                <div className="aa-topbar-actions">
                    <button
                        type="button"
                        className="aa-btn"
                        onClick={() => setConfigOpen((value) => !value)}
                        aria-expanded={showConfig}
                    >
                        <Settings size={15} aria-hidden />
                        <span>Pengaturan</span>
                    </button>
                    <button
                        type="button"
                        className="aa-btn is-primary"
                        onClick={startNew}
                        disabled={!configured || sending}
                        title={!configured ? 'Atur konfigurasi dulu' : 'Mulai percakapan baru'}
                    >
                        <Plus size={15} aria-hidden />
                        <span>Baru</span>
                    </button>
                </div>
            </header>

            {config && showConfig ? (
                <ConfigForm
                    serverIdentifier={identifier}
                    config={config}
                    onSaved={handleConfigSaved}
                    onClose={() => setConfigOpen(false)}
                />
            ) : null}

            <div className={`aa-layout ${sidebarCollapsed ? 'is-collapsed' : ''}`}>
                <ConversationSidebar
                    conversations={conversations}
                    activeId={activeId}
                    isOpen={sidebarOpen}
                    isCollapsed={sidebarCollapsed}
                    loading={loadingConversations}
                    onSelect={(id) => void selectConversation(id)}
                    onCreate={startNew}
                    onRename={renameConversation}
                    onDelete={deleteConversation}
                    onClose={() => setSidebarOpen(false)}
                />

                <section className="aa-card aa-chat" aria-label="Chat AI Agent">
                    {error ? (
                        <div className="aa-banner is-danger" role="alert">
                            <TriangleAlert size={15} aria-hidden />
                            <span>{error}</span>
                        </div>
                    ) : null}

                    <div className="aa-messages" ref={scrollRef}>
                        {loadingMessages ? (
                            <div className="aa-loading">
                                <LoaderCircle size={18} className="aa-spin" aria-hidden />
                                <span>Memuat percakapan...</span>
                            </div>
                        ) : messages.length === 0 ? (
                            <div className="aa-welcome">
                                <span className="aa-welcome-icon">
                                    <Sparkles size={22} aria-hidden />
                                </span>
                                <h2>Halo, saya AI Agent server ini</h2>
                                <p>
                                    Saya bisa baca/tulis file, baca log console, dan kirim command ke server{' '}
                                    <strong>{serverName}</strong>. Contoh:
                                </p>
                                <ul>
                                    <li>“Cek log error terakhir dan perbaiki konfigurasi yang bermasalah.”</li>
                                    <li>“Baca file server.properties lalu aktifkan white-list.”</li>
                                    <li>“Buat plugin sederhana dan jelaskan cara build-nya.”</li>
                                </ul>
                                {!configured ? (
                                    <>
                                        <p className="aa-hint">
                                            Isi konfigurasi endpoint, API key, dan model di panel atas dulu.
                                        </p>
                                        <button
                                            type="button"
                                            className="aa-btn is-primary"
                                            onClick={() => setConfigOpen(true)}
                                        >
                                            <Settings size={15} aria-hidden />
                                            <span>Buka Pengaturan</span>
                                        </button>
                                    </>
                                ) : (
                                    <p className="aa-hint">
                                        Tulis permintaan di bawah. Agent boleh membaca/menulis file dan mengirim
                                        command console tanpa approval.
                                    </p>
                                )}
                            </div>
                        ) : (
                            messages.map((message) => {
                                if (message.role === 'tool') {
                                    if (message.tool_call_id && toolCallIds.has(message.tool_call_id)) {
                                        return null;
                                    }
                                    const call = message.tool_call_id
                                        ? toolArgsById[message.tool_call_id]
                                        : undefined;
                                    const preview = call
                                        ? toolArgsPreview(call.name, call.arguments)
                                        : '';
                                    return (
                                        <details key={message.id} className="aa-tool">
                                            <summary>
                                                <Wrench size={13} aria-hidden />
                                                <span>{message.name ?? call?.name ?? 'tool'}</span>
                                                {preview ? <code>{preview}</code> : null}
                                            </summary>
                                            <pre>{message.content ?? ''}</pre>
                                        </details>
                                    );
                                }

                                if (message.role === 'assistant') {
                                    const hasText = (message.content ?? '').trim() !== '';
                                    const toolCalls = message.tool_calls ?? [];
                                    if (!hasText && toolCalls.length) {
                                        return (
                                            <div key={message.id} className="aa-msg is-assistant is-toolonly">
                                                <ToolCards calls={toolCalls} results={toolResultsById} />
                                            </div>
                                        );
                                    }
                                    const hitLimit = (message.content ?? '').includes(
                                        'batas langkah maksimum'
                                    );
                                    return (
                                        <div key={message.id} className="aa-msg is-assistant">
                                            <span className="aa-avatar" aria-hidden>
                                                <Bot size={15} />
                                            </span>
                                            <div className="aa-bubble">
                                                <div className="aa-meta">
                                                    <b>AI Agent</b>
                                                    <time>{formatTime(message.created_at)}</time>
                                                </div>
                                                {toolCalls.length ? (
                                                    <ToolCards calls={toolCalls} results={toolResultsById} />
                                                ) : null}
                                                <div className="aa-content">
                                                    <RichText text={message.content ?? ''} />
                                                </div>
                                                {hitLimit && !sending && enabled ? (
                                                    <button
                                                        type="button"
                                                        className="aa-btn aa-continue"
                                                        onClick={() =>
                                                            void sendPrompt(
                                                                'Lanjutkan pekerjaan sebelumnya dari langkah terakhir. Jangan ulangi membaca file yang sudah dibaca.',
                                                                false
                                                            )
                                                        }
                                                    >
                                                        <Send size={13} aria-hidden />
                                                        <span>Lanjutkan</span>
                                                    </button>
                                                ) : null}
                                            </div>
                                        </div>
                                    );
                                }

                                return (
                                    <div key={message.id} className="aa-msg is-user">
                                        <div className="aa-bubble">
                                            <div className="aa-meta">
                                                <b>Kamu</b>
                                                <time>{formatTime(message.created_at)}</time>
                                            </div>
                                            <div className="aa-content">
                                                <RichText text={message.content ?? ''} />
                                            </div>
                                        </div>
                                    </div>
                                );
                            })
                        )}

                        {sending ? (
                            <div className="aa-thinking" role="status">
                                <LoaderCircle size={15} className="aa-spin" aria-hidden />
                                <span>
                                    AI Agent sedang menganalisa dan menjalankan tools...
                                    {elapsed !== null ? ` · ${elapsed} dtk` : ''}
                                    {cancelRequested ? ' · menghentikan...' : ''}
                                </span>
                            </div>
                        ) : null}
                    </div>

                    <form className="aa-composer" onSubmit={handleSubmit}>
                        <textarea
                            value={input}
                            onChange={(event) => setInput(event.target.value)}
                            onKeyDown={handleKeyDown}
                            rows={2}
                            placeholder={
                                !configured
                                    ? 'Atur konfigurasi dulu untuk mulai chat'
                                    : !enabled
                                      ? 'AI Agent sedang dinonaktifkan. Aktifkan di Pengaturan.'
                                      : 'Tulis permintaan untuk AI Agent... (Enter kirim, Shift+Enter baris baru)'
                            }
                            disabled={!enabled || sending}
                            aria-label="Pesan untuk AI Agent"
                        />
                        {running ? (
                            <button
                                type="button"
                                className="aa-btn aa-send is-stop"
                                onClick={() => void cancelRun()}
                                disabled={cancelRequested}
                            >
                                {cancelRequested ? (
                                    <LoaderCircle size={15} className="aa-spin" aria-hidden />
                                ) : (
                                    <Square size={13} aria-hidden />
                                )}
                                <span>{cancelRequested ? 'Menghentikan' : 'Stop'}</span>
                            </button>
                        ) : (
                            <button
                                type="submit"
                                className="aa-btn is-primary aa-send"
                                disabled={!enabled || sending || input.trim() === ''}
                            >
                                {posting ? (
                                    <LoaderCircle size={15} className="aa-spin" aria-hidden />
                                ) : (
                                    <Send size={15} aria-hidden />
                                )}
                                <span>{posting ? 'Berjalan' : 'Kirim'}</span>
                            </button>
                        )}
                    </form>
                </section>
            </div>
        </div>
    );
}
