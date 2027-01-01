import { FormEvent, useEffect, useRef, useState } from 'react';
import { chatApi } from './api';
import { getAlfaChatConfig } from './config';

type Reaction = { emoji: string; count: number; mine: boolean };
type Message = {
    id: number;
    user_id: number;
    username: string;
    root_admin: boolean;
    avatar: string | null;
    body: string;
    created_at: string;
    reactions: Reaction[];
};
type Me = {
    id: number;
    username: string;
    root_admin: boolean;
    avatar: string | null;
    muted_until: string | null;
};
type ChatData = {
    messages: Message[];
    reactions: string[];
    online: number;
    me: Me;
};

function avatarUrl(user: { username: string; avatar: string | null }): string | null {
    if (!user.avatar) return null;
    if (user.avatar.startsWith('http://') || user.avatar.startsWith('https://') || user.avatar.startsWith('/')) {
        return user.avatar;
    }
    return `/extension-files/user-avatars/${user.avatar.replace(/^\/+/, '')}`;
}

function timeLabel(value: string): string {
    const date = new Date(value.replace(' ', 'T'));
    if (Number.isNaN(date.getTime())) return value;
    return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}

function beep() {
    try {
        const AudioCtx = window.AudioContext || (window as any).webkitAudioContext;
        if (!AudioCtx) return;
        const ctx = new AudioCtx();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.value = 660;
        gain.gain.value = 0.04;
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start();
        osc.stop(ctx.currentTime + 0.12);
    } catch {
        // audio optional
    }
}

export default function ChatScreen({ visible = true, onRead }: { visible?: boolean; onRead?: (id: number) => void } = {}) {
    const { poll_seconds, max_message_length } = getAlfaChatConfig();
    const [data, setData] = useState<ChatData | null>(null);
    const [input, setInput] = useState('');
    const [sending, setSending] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [muteTarget, setMuteTarget] = useState<number | null>(null);
    const [brokenAvatars, setBrokenAvatars] = useState<Record<string, boolean>>({});
    const [notify, setNotify] = useState(typeof Notification !== 'undefined' && Notification.permission === 'granted');
    const lastId = useRef<number>(0);
    const initial = useRef(true);
    const scrollRef = useRef<HTMLDivElement | null>(null);
    const dataRef = useRef<ChatData | null>(null);
    dataRef.current = data;

    const load = async (silent = false) => {
        try {
            const result = await chatApi<ChatData>('/messages');
            const newest = result.messages.length ? result.messages[result.messages.length - 1].id : 0;
            const prevNewest = lastId.current;
            lastId.current = newest;

            if (!initial.current && newest > prevNewest) {
                const fresh = result.messages.filter((message) => message.id > prevNewest && message.user_id !== result.me.id);
                if (fresh.length > 0) {
                    if (document.hidden) beep();
                    if (document.hidden && notify && typeof Notification !== 'undefined') {
                        const last = fresh[fresh.length - 1];
                        new Notification(`${last.username} di Chat Room`, { body: last.body.slice(0, 120) });
                    }
                }
            }
            initial.current = false;
            if (!silent) setError(null);
            setData(result);
        } catch (err) {
            if (!silent) setError((err as Error).message);
        }
    };

    useEffect(() => {
        if (!visible) return;
        load();
        const timer = window.setInterval(() => load(true), poll_seconds * 1000);
        return () => window.clearInterval(timer);
    }, [notify, visible, poll_seconds]);

    useEffect(() => {
        if (visible && data) onRead?.(data.messages.at(-1)?.id ?? 0);
    }, [visible, data, onRead]);

    useEffect(() => {
        const node = scrollRef.current;
        if (!node) return;
        const nearBottom = node.scrollHeight - node.scrollTop - node.clientHeight < 160;
        if (nearBottom || node.scrollTop === 0 && visible && onRead) node.scrollTop = node.scrollHeight;
    }, [data?.messages.at(-1)?.id, visible]);

    const send = async (event: FormEvent) => {
        event.preventDefault();
        const body = input.trim();
        if (!body || sending) return;
        setSending(true);
        setError(null);
        try {
            await chatApi('/messages', { method: 'POST', body: JSON.stringify({ body }) });
            setInput('');
            await load(true);
        } catch (err) {
            setError((err as Error).message);
        } finally {
            setSending(false);
        }
    };

    const remove = async (id: number) => {
        try {
            await chatApi(`/messages/${id}`, { method: 'DELETE' });
            await load(true);
        } catch (err) {
            setError((err as Error).message);
        }
    };

    const react = async (id: number, emoji: string) => {
        try {
            await chatApi(`/messages/${id}/reactions`, { method: 'POST', body: JSON.stringify({ emoji }) });
            await load(true);
        } catch (err) {
            setError((err as Error).message);
        }
    };

    const mute = async (userId: number, minutes: number) => {
        try {
            await chatApi('/mutes', { method: 'POST', body: JSON.stringify({ user_id: userId, minutes }) });
            setMuteTarget(null);
            await load(true);
        } catch (err) {
            setError((err as Error).message);
        }
    };

    const askNotify = async () => {
        if (typeof Notification === 'undefined') return;
        const permission = await Notification.requestPermission();
        setNotify(permission === 'granted');
    };

    if (!data) {
        return (
            <div className='alfa-c-shell'>
                <div className='alfa-c-card alfa-c-loading'>{error ?? 'Memuat chat room…'}</div>
            </div>
        );
    }

    const { me, messages, reactions, online } = data;
    const muted = !!me.muted_until && new Date(me.muted_until).getTime() > Date.now();

    return (
        <div className='alfa-c-shell'>
            <div className='alfa-c-card'>
                <div className='alfa-c-head'>
                    <div>
                        <h1>Chat Room</h1>
                        <span className='alfa-c-online'><span className='alfa-c-dot' /> {online} online</span>
                    </div>
                    {!notify && typeof Notification !== 'undefined' && (
                        <button type='button' className='alfa-c-ghost' onClick={askNotify}>Aktifkan notifikasi</button>
                    )}
                </div>

                {muted && (
                    <div className='alfa-c-banner'>
                        Kamu di-mute sampai {new Date(me.muted_until!).toLocaleString()}.
                    </div>
                )}

                <div className='alfa-c-list' ref={scrollRef}>
                    {messages.length === 0 && <div className='alfa-c-empty'>Belum ada pesan. Mulai ngobrol!</div>}
                    {messages.map((message) => {
                        const mine = message.user_id === me.id;
                        const canDelete = mine || me.root_admin;
                        const image = avatarUrl(message);
                        return (
                            <div key={message.id} className={`alfa-c-msg ${mine ? 'is-mine' : ''}`}>
                                <div className='alfa-c-avatar'>
                                    {image && !brokenAvatars[image] ? (
                                        <img
                                            src={image}
                                            alt=''
                                            onError={() => setBrokenAvatars((prev) => ({ ...prev, [image]: true }))}
                                        />
                                    ) : (
                                        <span>{message.username.slice(0, 1).toUpperCase()}</span>
                                    )}
                                </div>
                                <div className='alfa-c-body'>
                                    <div className='alfa-c-meta'>
                                        <b>{message.username}</b>
                                        {message.root_admin && <span className='alfa-c-badge'>ADMIN</span>}
                                        <time>{timeLabel(message.created_at)}</time>
                                        {canDelete && (
                                            <button type='button' className='alfa-c-link is-danger' onClick={() => remove(message.id)}>
                                                Hapus
                                            </button>
                                        )}
                                        {me.root_admin && !mine && (
                                            <button
                                                type='button'
                                                className='alfa-c-link'
                                                onClick={() => setMuteTarget(muteTarget === message.user_id ? null : message.user_id)}
                                            >
                                                Mute
                                            </button>
                                        )}
                                        {me.root_admin && !mine && muteTarget === message.user_id && (
                                            <span className='alfa-c-mute-opts'>
                                                {[10, 60, 1440].map((minutes) => (
                                                    <button key={minutes} type='button' onClick={() => mute(message.user_id, minutes)}>
                                                        {minutes === 10 ? '10m' : minutes === 60 ? '1j' : '24j'}
                                                    </button>
                                                ))}
                                            </span>
                                        )}
                                    </div>
                                    <p className='alfa-c-text'>{message.body}</p>
                                    <div className='alfa-c-reactions'>
                                        {reactions.map((emoji) => {
                                            const current = message.reactions.find((reaction) => reaction.emoji === emoji);
                                            if (!current && message.reactions.length >= 0) {
                                                return (
                                                    <button
                                                        key={emoji}
                                                        type='button'
                                                        className='alfa-c-react alfa-c-react-add'
                                                        onClick={() => react(message.id, emoji)}
                                                        title={`Reaksi ${emoji}`}
                                                    >
                                                        {emoji}
                                                    </button>
                                                );
                                            }
                                            return (
                                                <button
                                                    key={emoji}
                                                    type='button'
                                                    className={`alfa-c-react ${current?.mine ? 'is-mine' : ''}`}
                                                    onClick={() => react(message.id, emoji)}
                                                >
                                                    {emoji} {current?.count ?? 0}
                                                </button>
                                            );
                                        })}
                                    </div>
                                </div>
                            </div>
                        );
                    })}
                </div>

                {error && <div className='alfa-c-error'>{error}</div>}

                <form className='alfa-c-form' onSubmit={send}>
                    <textarea
                        value={input}
                        onChange={(event) => setInput(event.target.value)}
                        placeholder={muted ? 'Kamu sedang di-mute…' : 'Tulis pesan… (Enter kirim, Shift+Enter baris baru)'}
                        maxLength={max_message_length}
                        rows={2}
                        disabled={muted}
                        onKeyDown={(event) => {
                            if (event.key === 'Enter' && !event.shiftKey) {
                                event.preventDefault();
                                send(event as unknown as FormEvent);
                            }
                        }}
                    />
                    <button type='submit' disabled={muted || sending || input.trim().length === 0}>
                        {sending ? '…' : 'Kirim'}
                    </button>
                </form>
            </div>
        </div>
    );
}
