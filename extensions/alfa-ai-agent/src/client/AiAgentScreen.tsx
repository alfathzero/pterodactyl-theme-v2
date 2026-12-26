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
    TriangleAlert,
    Wrench,
} from 'lucide-react';
import {
    aaApi,
    formatTime,
    type AiConfig,
    type AiMessage,
    type Conversation,
    type ConversationResponse,
    type ConversationsResponse,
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

function ToolChips({ calls }: { calls: ToolCall[] }) {
    if (!calls.length) return null;
    return (
        <div className="aa-toolchips">
            {calls.map((call) => (
                <span key={call.id} className="aa-toolchip">
                    <Wrench size={11} aria-hidden />
                    {call.function.name}
                    {toolArgsPreview(call.function.name, call.function.arguments)
                        ? ` · ${toolArgsPreview(call.function.name, call.function.arguments)}`
                        : ''}
                </span>
            ))}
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
    const [sending, setSending] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [input, setInput] = useState('');
    const [configOpen, setConfigOpen] = useState(false);
    const [sidebarOpen, setSidebarOpen] = useState(false);
    const [sidebarCollapsed, setSidebarCollapsed] = useState(false);
    const scrollRef = useRef<HTMLDivElement | null>(null);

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

    useEffect(() => {
        const node = scrollRef.current;
        if (!node) return;
        node.scrollTop = node.scrollHeight;
    }, [messages, sending]);

    const activeConversation = useMemo(
        () => conversations.find((item) => item.id === activeId) ?? null,
        [conversations, activeId]
    );

    const toolArgsById = useMemo(() => {
        const map: Record<string, { name: string; arguments: string }> = {};
        messages.forEach((message) => {
            message.tool_calls?.forEach((call) => {
                map[call.id] = { name: call.function.name, arguments: call.function.arguments };
            });
        });
        return map;
    }, [messages]);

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
    };

    const selectConversation = async (id: number) => {
        if (!identifier) return;
        setSidebarOpen(false);
        setLoadingMessages(true);
        setError(null);
        try {
            const res = await aaApi<ConversationResponse>(identifier, `/conversations/${id}`);
            setActiveId(id);
            setMessages(res.messages);
            setConversations((prev) => [
                res.conversation,
                ...prev.filter((item) => item.id !== res.conversation.id),
            ]);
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

    const sendMessage = async () => {
        const prompt = input.trim();
        if (!prompt || sending || !identifier || !config?.configured) return;

        setSending(true);
        setError(null);

        try {
            let id = activeId;
            if (id === null) {
                const created = await aaApi<{
                    conversation: Conversation;
                    messages: AiMessage[];
                }>(identifier, '/conversations', { method: 'POST', body: JSON.stringify({}) });
                id = created.conversation.id;
                setActiveId(id);
                setConversations((prev) => [
                    created.conversation,
                    ...prev.filter((item) => item.id !== created.conversation.id),
                ]);
            }

            const res = await aaApi<SendMessageResponse>(identifier, `/conversations/${id}/messages`, {
                method: 'POST',
                body: JSON.stringify({ message: prompt }),
            });

            setInput('');
            setMessages(res.messages);
            setConversations((prev) => [
                res.conversation,
                ...prev.filter((item) => item.id !== res.conversation.id),
            ]);
            if (res.error) setError(res.error);
        } catch (err) {
            setError((err as Error).message);
            void loadConversations();
        } finally {
            setSending(false);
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
                                    if (!hasText && message.tool_calls?.length) {
                                        return (
                                            <div key={message.id} className="aa-msg is-assistant is-toolonly">
                                                <ToolChips calls={message.tool_calls} />
                                            </div>
                                        );
                                    }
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
                                                {message.tool_calls?.length ? (
                                                    <ToolChips calls={message.tool_calls} />
                                                ) : null}
                                                <div className="aa-content">
                                                    <RichText text={message.content ?? ''} />
                                                </div>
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
                                <span>AI Agent sedang menganalisa dan menjalankan tools...</span>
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
                        <button
                            type="submit"
                            className="aa-btn is-primary aa-send"
                            disabled={!enabled || sending || input.trim() === ''}
                        >
                            {sending ? (
                                <LoaderCircle size={15} className="aa-spin" aria-hidden />
                            ) : (
                                <Send size={15} aria-hidden />
                            )}
                            <span>{sending ? 'Berjalan' : 'Kirim'}</span>
                        </button>
                    </form>
                </section>
            </div>
        </div>
    );
}
