import { KeyboardEvent, useState } from 'react';
import {
    Check,
    MessageSquarePlus,
    Pencil,
    Trash2,
    X,
} from 'lucide-react';
import { formatTime, type Conversation } from './api';

type Props = {
    conversations: Conversation[];
    activeId: number | null;
    isOpen: boolean;
    isCollapsed: boolean;
    loading: boolean;
    onSelect: (id: number) => void;
    onCreate: () => void;
    onRename: (id: number, title: string) => Promise<void>;
    onDelete: (id: number) => Promise<void>;
    onClose: () => void;
};

export default function ConversationSidebar({
    conversations,
    activeId,
    isOpen,
    isCollapsed,
    loading,
    onSelect,
    onCreate,
    onRename,
    onDelete,
    onClose,
}: Props) {
    const [editingId, setEditingId] = useState<number | null>(null);
    const [draft, setDraft] = useState('');
    const [busyId, setBusyId] = useState<number | null>(null);

    const startRename = (conversation: Conversation) => {
        setEditingId(conversation.id);
        setDraft(conversation.title);
    };

    const commitRename = async (id: number) => {
        const title = draft.trim();
        if (!title) {
            setEditingId(null);
            return;
        }
        setBusyId(id);
        try {
            await onRename(id, title);
            setEditingId(null);
        } finally {
            setBusyId(null);
        }
    };

    const handleRenameKey = (event: KeyboardEvent<HTMLInputElement>, id: number) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            void commitRename(id);
        }
        if (event.key === 'Escape') {
            setEditingId(null);
        }
    };

    const handleDelete = async (conversation: Conversation) => {
        if (!window.confirm(`Hapus percakapan "${conversation.title}"?`)) return;
        setBusyId(conversation.id);
        try {
            await onDelete(conversation.id);
        } finally {
            setBusyId(null);
        }
    };

    return (
        <>
            <div
                className={`aa-scrim ${isOpen ? 'is-open' : ''}`}
                onClick={onClose}
                aria-hidden="true"
            />
            <aside
                className={`aa-card aa-sidebar ${isOpen ? 'is-open' : ''} ${
                    isCollapsed ? 'is-desktop-hidden' : ''
                }`}
                aria-label="Riwayat percakapan"
            >
                <div className="aa-sidebar-head">
                    <strong>Riwayat</strong>
                    <button
                        type="button"
                        className="aa-icon-btn aa-only-mobile"
                        onClick={onClose}
                        aria-label="Tutup riwayat"
                    >
                        <X size={16} aria-hidden />
                    </button>
                </div>

                <button type="button" className="aa-btn is-primary aa-new-chat" onClick={onCreate}>
                    <MessageSquarePlus size={15} aria-hidden />
                    Percakapan Baru
                </button>

                <div className="aa-conv-list">
                    {loading ? (
                        <p className="aa-empty">Memuat riwayat...</p>
                    ) : conversations.length === 0 ? (
                        <p className="aa-empty">Belum ada percakapan. Mulai chat baru.</p>
                    ) : (
                        conversations.map((conversation) => {
                            const active = conversation.id === activeId;
                            const editing = editingId === conversation.id;
                            return (
                                <div
                                    key={conversation.id}
                                    className={`aa-conv-item ${active ? 'is-active' : ''}`}
                                >
                                    {editing ? (
                                        <div className="aa-conv-edit">
                                            <input
                                                autoFocus
                                                value={draft}
                                                maxLength={160}
                                                onChange={(event) => setDraft(event.target.value)}
                                                onKeyDown={(event) =>
                                                    handleRenameKey(event, conversation.id)
                                                }
                                                disabled={busyId === conversation.id}
                                            />
                                            <button
                                                type="button"
                                                className="aa-icon-btn"
                                                onClick={() => void commitRename(conversation.id)}
                                                disabled={busyId === conversation.id}
                                                aria-label="Simpan judul"
                                            >
                                                <Check size={14} aria-hidden />
                                            </button>
                                            <button
                                                type="button"
                                                className="aa-icon-btn"
                                                onClick={() => setEditingId(null)}
                                                aria-label="Batal ubah judul"
                                            >
                                                <X size={14} aria-hidden />
                                            </button>
                                        </div>
                                    ) : (
                                        <>
                                            <button
                                                type="button"
                                                className="aa-conv-select"
                                                onClick={() => onSelect(conversation.id)}
                                                title={conversation.title}
                                            >
                                                <span className="aa-conv-title">
                                                    {conversation.title}
                                                </span>
                                                <span className="aa-conv-sub">
                                                    {conversation.last_message
                                                        ? conversation.last_message
                                                        : formatTime(conversation.updated_at)}
                                                </span>
                                            </button>
                                            <div className="aa-conv-actions">
                                                <button
                                                    type="button"
                                                    className="aa-icon-btn"
                                                    onClick={() => startRename(conversation)}
                                                    disabled={busyId === conversation.id}
                                                    aria-label={`Ubah judul ${conversation.title}`}
                                                >
                                                    <Pencil size={13} aria-hidden />
                                                </button>
                                                <button
                                                    type="button"
                                                    className="aa-icon-btn is-danger"
                                                    onClick={() => void handleDelete(conversation)}
                                                    disabled={busyId === conversation.id}
                                                    aria-label={`Hapus ${conversation.title}`}
                                                >
                                                    <Trash2 size={13} aria-hidden />
                                                </button>
                                            </div>
                                        </>
                                    )}
                                </div>
                            );
                        })
                    )}
                </div>
            </aside>
        </>
    );
}
