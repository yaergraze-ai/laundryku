import React, { useEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import '../css/chat-center.css';

function getInitials(name) {
    const parts = String(name || 'L').trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) return 'L';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return (parts[0][0] + parts[1][0]).toUpperCase();
}

function getAvatarTone(seed) {
    const tones = ['tone-terracotta', 'tone-sage', 'tone-ochre', 'tone-slate'];
    const num = Math.abs(Number(seed) || 0);
    return tones[num % tones.length];
}

function ChatCenterApp({ apiBase, mode = 'member', initialId = 0, outletList = [], orderList = [] }) {
    const isPanel = mode === 'panel';
    const [conversations, setConversations] = useState([]);
    const [counts, setCounts] = useState({ all: 0, unread: 0, open: 0, resolved: 0 });
    const [quickReplies, setQuickReplies] = useState([]);
    const [canDeleteConv, setCanDeleteConv] = useState(false);

    const [filter, setFilter] = useState('all');
    const [search, setSearch] = useState('');
    const [activeId, setActiveId] = useState(initialId > 0 ? initialId : 0);
    const [activeConv, setActiveConv] = useState(null);
    const [messages, setMessages] = useState([]);
    const [mobileShowRoom, setMobileShowRoom] = useState(initialId > 0);

    const [draft, setDraft] = useState('');
    const [attachmentFile, setAttachmentFile] = useState(null);
    const [sending, setSending] = useState(false);
    const [loadingList, setLoadingList] = useState(true);
    const [loadingRoom, setLoadingRoom] = useState(false);
    const [banner, setBanner] = useState('');

    // New chat modal (member mode)
    const [showNewModal, setShowNewModal] = useState(false);
    const [newOutletId, setNewOutletId] = useState(outletList[0]?.id ? String(outletList[0].id) : '1');
    const [newCategory, setNewCategory] = useState('umum');
    const [newOrderId, setNewOrderId] = useState('');
    const [newSubject, setNewSubject] = useState('');
    const [newBody, setNewBody] = useState('');

    // Inline delete confirmations (zero blocking browser popups)
    const [confirmMsgId, setConfirmMsgId] = useState(null);
    const [confirmDelConv, setConfirmDelConv] = useState(false);

    const messagesEndRef = useRef(null);
    const fileInputRef = useRef(null);
    const isStoppedRef = useRef(false);
    const listAbortRef = useRef(null);
    const roomAbortRef = useRef(null);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    useEffect(() => {
        const stopPolling = () => {
            isStoppedRef.current = true;
            listAbortRef.current?.abort();
            roomAbortRef.current?.abort();
        };
        const onLogoutSubmit = (e) => {
            const form = e.target?.closest?.('form') || e.target;
            const action = form?.getAttribute?.('action') || form?.action || '';
            if (typeof action === 'string' && action.includes('/keluar')) {
                stopPolling();
            }
        };
        const onLogoutClick = (e) => {
            if (e.target?.closest?.('form[action*="/keluar"] button[type="submit"], form[action*="/keluar"] [type="submit"]')) {
                stopPolling();
            }
        };

        window.addEventListener('beforeunload', stopPolling);
        window.addEventListener('pagehide', stopPolling);
        document.addEventListener('submit', onLogoutSubmit, true);
        document.addEventListener('click', onLogoutClick, true);
        return () => {
            window.removeEventListener('beforeunload', stopPolling);
            window.removeEventListener('pagehide', stopPolling);
            document.removeEventListener('submit', onLogoutSubmit, true);
            document.removeEventListener('click', onLogoutClick, true);
            stopPolling();
        };
    }, []);

    const loadList = async (preserveSelection = true) => {
        if (isStoppedRef.current) return;
        listAbortRef.current?.abort();
        const controller = new AbortController();
        listAbortRef.current = controller;

        try {
            const params = new URLSearchParams();
            if (filter && filter !== 'all') params.set('filter', filter);
            if (search.trim()) params.set('q', search.trim());
            const url = `${apiBase}/conversations${params.toString() ? `?${params.toString()}` : ''}`;

            const res = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            if (res.status === 401 || res.status === 419) {
                isStoppedRef.current = true;
                return;
            }
            if (!res.ok) return;
            const json = await res.json();
            if (isStoppedRef.current) return;

            const list = json.conversations || [];
            setConversations(list);

            if (json.counts) setCounts(json.counts);
            if (Array.isArray(json.quick_replies)) setQuickReplies(json.quick_replies);
            if (typeof json.can_delete_conversation === 'boolean') {
                setCanDeleteConv(json.can_delete_conversation);
            }

            if (!preserveSelection || !activeId) {
                if (list.length > 0 && !activeId) {
                    setActiveId(list[0].id);
                }
            }
        } catch {
            // ignore aborted / transient poll retries
        } finally {
            if (!isStoppedRef.current) {
                setLoadingList(false);
            }
        }
    };

    const loadConversation = async (convId) => {
        if (isStoppedRef.current) return;
        if (!convId) {
            setActiveConv(null);
            setMessages([]);
            return;
        }
        roomAbortRef.current?.abort();
        const controller = new AbortController();
        roomAbortRef.current = controller;

        setLoadingRoom(true);
        try {
            const res = await fetch(`${apiBase}/conversations/${convId}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            if (res.status === 401 || res.status === 419) {
                isStoppedRef.current = true;
                return;
            }
            if (!res.ok) return;
            const json = await res.json();
            if (isStoppedRef.current) return;

            setActiveConv(json.conversation || null);
            setMessages(json.messages || []);
            setConversations((prev) => prev.map((c) => (c.id === convId ? { ...c, unread_count: 0 } : c)));
        } catch (err) {
            if (err?.name !== 'AbortError' && !isStoppedRef.current) {
                setBanner('Gagal memuat isi percakapan.');
            }
        } finally {
            if (!isStoppedRef.current) {
                setLoadingRoom(false);
            }
        }
    };

    useEffect(() => {
        loadList(true);
    }, [filter, search]);

    useEffect(() => {
        if (activeId > 0) {
            loadConversation(activeId);
        } else {
            setActiveConv(null);
            setMessages([]);
        }
    }, [activeId]);

    useEffect(() => {
        const refreshAll = () => {
            if (document.hidden || isStoppedRef.current) return;
            loadList(true);
            if (activeId > 0) loadConversation(activeId);
        };
        const timer = setInterval(refreshAll, 8000);
        document.addEventListener('laundryku:socket-chat', refreshAll);
        return () => {
            clearInterval(timer);
            document.removeEventListener('laundryku:socket-chat', refreshAll);
        };
    }, [activeId, filter, search]);

    useEffect(() => {
        messagesEndRef.current?.scrollIntoView({ behavior: 'smooth', block: 'end' });
    }, [messages.length, activeId]);

    const selectConversation = (id) => {
        setActiveId(id);
        setConfirmMsgId(null);
        setConfirmDelConv(false);
        setMobileShowRoom(true);
        setBanner('');
    };

    const handleSend = async (e) => {
        e?.preventDefault?.();
        if (!activeId || sending || isStoppedRef.current) return;
        const text = draft.trim();
        if (!text && !attachmentFile) return;

        setSending(true);
        setBanner('');
        try {
            const formData = new FormData();
            if (text) formData.append('body', text);
            if (attachmentFile) formData.append('attachment', attachmentFile);

            const res = await fetch(`${apiBase}/conversations/${activeId}/messages`, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: formData,
            });
            const json = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(json.message || 'Gagal mengirim pesan.');

            setDraft('');
            setAttachmentFile(null);
            if (fileInputRef.current) fileInputRef.current.value = '';
            if (json.message) {
                setMessages((prev) => [...prev, json.message]);
            }
            loadList(true);
        } catch (err) {
            setBanner(err.message || 'Gagal mengirim pesan.');
        } finally {
            setSending(false);
        }
    };

    const handleCreateConversation = async (e) => {
        e.preventDefault();
        if (sending || isStoppedRef.current) return;
        setSending(true);
        setBanner('');
        try {
            const res = await fetch(`${apiBase}/conversations`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    outlet_id: Number(newOutletId || 1),
                    category: newCategory,
                    order_id: newOrderId ? Number(newOrderId) : null,
                    subject: newSubject.trim() || null,
                    body: newBody.trim() || null,
                }),
            });
            const json = await res.json().catch(() => ({}));
            if (!res.ok || !json.conversation) throw new Error(json.message || 'Gagal memulai percakapan.');

            setShowNewModal(false);
            setNewSubject('');
            setNewBody('');
            setNewOrderId('');
            await loadList(false);
            selectConversation(json.conversation.id);
        } catch (err) {
            setBanner(err.message || 'Gagal memulai percakapan.');
        } finally {
            setSending(false);
        }
    };

    const handleStatusAction = async (payload) => {
        if (!isPanel || !activeId || isStoppedRef.current) return;
        try {
            const res = await fetch(`${apiBase}/conversations/${activeId}/status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });
            if (!res.ok) throw new Error('Gagal memperbarui status chat.');
            await loadConversation(activeId);
            await loadList(true);
        } catch (err) {
            setBanner(err.message || 'Gagal memperbarui status.');
        }
    };

    const handleDeleteMessage = async (msgId) => {
        if (!isPanel || isStoppedRef.current) return;
        try {
            const res = await fetch(`${apiBase}/messages/${msgId}`, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
            if (!res.ok) throw new Error('Tidak dapat menghapus pesan.');
            setMessages((prev) => prev.filter((m) => m.id !== msgId));
            setConfirmMsgId(null);
            loadList(true);
        } catch (err) {
            setBanner(err.message || 'Gagal menghapus pesan.');
        }
    };

    const handleDeleteConversation = async () => {
        if (!isPanel || !canDeleteConv || !activeId || isStoppedRef.current) return;
        try {
            const res = await fetch(`${apiBase}/conversations/${activeId}`, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
            if (!res.ok) throw new Error('Gagal menghapus percakapan.');
            setConfirmDelConv(false);
            const remaining = conversations.filter((c) => c.id !== activeId);
            setConversations(remaining);
            setActiveId(remaining[0]?.id || 0);
            setMobileShowRoom(false);
            setBanner('Percakapan berhasil dihapus.');
            loadList(true);
        } catch (err) {
            setBanner(err.message || 'Gagal menghapus percakapan.');
        }
    };

    const filterTabs = useMemo(() => {
        if (isPanel) {
            return [
                { key: 'all', label: `Semua (${counts.all || 0})` },
                { key: 'unread', label: `Belum dibaca (${counts.unread || 0})` },
                { key: 'open', label: `Aktif (${counts.open || 0})` },
                { key: 'resolved', label: `Selesai (${counts.resolved || 0})` },
            ];
        }
        return [
            { key: 'all', label: 'Semua' },
            { key: 'unread', label: 'Belum dibaca' },
            { key: 'open', label: 'Aktif' },
            { key: 'resolved', label: 'Selesai' },
        ];
    }, [isPanel, counts]);

    const statusBadgeClass = (st) => (st === 'resolved' ? 'neu-badge-sage' : st === 'archived' ? 'neu-badge-slate' : 'neu-badge-ochre');
    const roomTitle = activeConv ? (isPanel ? activeConv.member_name : activeConv.outlet_name) : '';

    return (
        <div>
            {banner && <div className="neu-alert neu-alert-info mb-3">{banner}</div>}

            <div className="neu-chat-shell">
                {/* Left Inbox Pane */}
                <div className={`neu-chat-inbox ${mobileShowRoom ? 'neu-chat-pane-hidden-mobile' : ''}`}>
                    <div className="neu-chat-inbox-top">
                        <div className="neu-chat-inbox-head">
                            <span className="neu-chat-inbox-title">
                                <span>{isPanel ? 'Kotak Masuk Pelanggan' : 'Percakapan Outlet'}</span>
                                {counts.unread > 0 && (
                                    <span className="neu-chat-unread" title="Belum dibaca">{counts.unread}</span>
                                )}
                            </span>
                            {!isPanel && (
                                <button
                                    type="button"
                                    className="neu-btn neu-btn-primary neu-btn-xs"
                                    onClick={() => setShowNewModal(true)}
                                >
                                    + Chat Baru
                                </button>
                            )}
                        </div>

                        <div className="neu-chat-search">
                            <span className="neu-chat-search-icon" aria-hidden="true">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round">
                                    <circle cx="11" cy="11" r="8" />
                                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                                </svg>
                            </span>
                            <input
                                id="chat-search-input"
                                type="search"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                className="neu-chat-search-input"
                                placeholder={isPanel ? 'Cari nama, WA, tiket...' : 'Cari outlet, tiket, pesan...'}
                            />
                        </div>

                        <div className="neu-chat-tabs" role="tablist" aria-label="Filter percakapan">
                            {filterTabs.map((t) => (
                                <button
                                    key={t.key}
                                    type="button"
                                    role="tab"
                                    aria-selected={filter === t.key}
                                    onClick={() => setFilter(t.key)}
                                    className={`neu-chat-tab ${filter === t.key ? 'is-active' : ''}`}
                                >
                                    {t.label}
                                </button>
                            ))}
                        </div>
                    </div>

                    <div className="neu-chat-inbox-list">
                        {loadingList ? (
                            <div className="neu-empty-bar">Memuat daftar percakapan...</div>
                        ) : conversations.length === 0 ? (
                            <div className="neu-empty-bar">
                                {isPanel
                                    ? 'Belum ada pesan pelanggan pada filter ini.'
                                    : 'Belum ada chat. Klik "+ Chat Baru" untuk bertanya ke outlet.'}
                            </div>
                        ) : (
                            conversations.map((c) => {
                                const isSel = c.id === activeId;
                                const title = isPanel ? c.member_name : c.outlet_name;
                                const tagText = c.ticket_code ? `${c.ticket_code} · ${c.category_label}` : c.category_label;
                                return (
                                    <button
                                        key={c.id}
                                        type="button"
                                        onClick={() => selectConversation(c.id)}
                                        className={`neu-chat-item ${isSel ? 'is-active' : ''}`}
                                    >
                                        <span className={`neu-chat-avatar ${getAvatarTone(c.id)}`} aria-hidden="true">
                                            {getInitials(title)}
                                            <span className={`neu-chat-avatar-dot ${c.status === 'open' ? 'is-open' : ''}`} />
                                        </span>

                                        <span className="neu-chat-item-body">
                                            <span className="neu-chat-item-row">
                                                <span className="neu-chat-item-name">{title}</span>
                                                <span className="neu-chat-item-time">
                                                    {c.last_message_time || c.last_message_date || ''}
                                                </span>
                                            </span>
                                            <span className="neu-chat-item-tags">
                                                <span className="neu-chat-tag">{tagText}</span>
                                                {c.unread_count > 0 && (
                                                    <span className="neu-chat-unread">{c.unread_count}</span>
                                                )}
                                            </span>
                                            <span className="neu-chat-item-preview">
                                                {c.last_message_preview}
                                            </span>
                                        </span>
                                    </button>
                                );
                            })
                        )}
                    </div>
                </div>

                {/* Right Conversation Room Pane */}
                <div className={`neu-chat-room ${!mobileShowRoom && activeId > 0 ? 'neu-chat-pane-hidden-mobile' : ''}`}>
                    {!activeConv ? (
                        <div className="neu-chat-empty-room">
                            {loadingRoom
                                ? 'Memuat percakapan...'
                                : 'Pilih percakapan di sebelah kiri untuk mulai membalas pesan.'}
                        </div>
                    ) : (
                        <>
                            <div className="neu-chat-room-head">
                                <div className="neu-chat-room-ident">
                                    <button
                                        type="button"
                                        className="neu-btn neu-btn-ghost neu-btn-xs neu-chat-mobile-back"
                                        onClick={() => setMobileShowRoom(false)}
                                    >
                                        Daftar
                                    </button>
                                    <span className={`neu-chat-avatar neu-chat-avatar-sm ${getAvatarTone(activeConv.id)}`} aria-hidden="true">
                                        {getInitials(roomTitle)}
                                        <span className={`neu-chat-avatar-dot ${activeConv.status === 'open' ? 'is-open' : ''}`} />
                                    </span>
                                    <div style={{ minWidth: 0 }}>
                                        <div className="flex-gap" style={{ gap: 6 }}>
                                            <strong style={{ fontSize: '0.96rem' }}>{roomTitle}</strong>
                                            <span className={`neu-badge ${statusBadgeClass(activeConv.status)}`} style={{ fontSize: '0.68rem' }}>
                                                {activeConv.status_label}
                                            </span>
                                            {activeConv.ticket_code && (
                                                <span className="neu-badge neu-badge-slate font-mono" style={{ fontSize: '0.68rem' }}>
                                                    {activeConv.ticket_code}
                                                </span>
                                            )}
                                        </div>
                                        <div className="neu-chat-room-sub">
                                            {isPanel
                                                ? `${activeConv.member_phone} · ${activeConv.member_level || 'Member'} · ${activeConv.subject}`
                                                : `${activeConv.subject}${activeConv.assignee_name ? ` · Dilayani ${activeConv.assignee_name}` : ''}`}
                                        </div>
                                    </div>
                                </div>

                                <div className="flex-gap" style={{ gap: 6 }}>
                                    {activeConv.order_detail_url && (
                                        <a href={activeConv.order_detail_url} className="neu-btn neu-btn-ghost neu-btn-xs">Detail Pesanan</a>
                                    )}
                                    {isPanel && activeConv.orders_url && (
                                        <a href={activeConv.orders_url} className="neu-btn neu-btn-ghost neu-btn-xs">Kelola Tiket</a>
                                    )}
                                    {isPanel && activeConv.status === 'open' ? (
                                        <button
                                            type="button"
                                            className="neu-btn neu-btn-sage neu-btn-xs"
                                            onClick={() => handleStatusAction({ status: 'resolved' })}
                                        >
                                            Tandai Selesai
                                        </button>
                                    ) : isPanel ? (
                                        <button
                                            type="button"
                                            className="neu-btn neu-btn-slate neu-btn-xs"
                                            onClick={() => handleStatusAction({ status: 'open' })}
                                        >
                                            Buka Kembali
                                        </button>
                                    ) : null}

                                    {isPanel && canDeleteConv && !confirmDelConv && (
                                        <button
                                            type="button"
                                            className="neu-btn neu-btn-danger neu-btn-xs"
                                            onClick={() => setConfirmDelConv(true)}
                                        >
                                            Hapus Chat
                                        </button>
                                    )}
                                    {isPanel && canDeleteConv && confirmDelConv && (
                                        <>
                                            <button type="button" className="neu-btn neu-btn-danger neu-btn-xs" onClick={handleDeleteConversation}>Ya, Hapus</button>
                                            <button type="button" className="neu-btn neu-btn-ghost neu-btn-xs" onClick={() => setConfirmDelConv(false)}>Batal</button>
                                        </>
                                    )}
                                </div>
                            </div>

                            {activeConv.order_summary && (
                                <div className="neu-chat-order-strip">
                                    <span>Tiket <strong className="font-mono">{activeConv.ticket_code}</strong> · {activeConv.order_summary} ({activeConv.order_status_label})</span>
                                    <strong className="font-mono text-terracotta">
                                        Rp{Number(activeConv.order_total || 0).toLocaleString('id-ID')}
                                    </strong>
                                </div>
                            )}

                            <div className="neu-chat-messages">
                                {messages.length === 0 ? (
                                    <div className="neu-empty-bar" style={{ textAlign: 'center' }}>
                                        Belum ada pesan. Kirim pesan pertama Anda di bawah.
                                    </div>
                                ) : (
                                    messages.map((m) => {
                                        if (m.is_system) {
                                            return (
                                                <div key={m.id} className="neu-chat-system">
                                                    {m.body} · {m.time_label}
                                                </div>
                                            );
                                        }
                                        const isMine = isPanel ? m.sender_role !== 'member' : m.sender_role === 'member';
                                        return (
                                            <div key={m.id} className={`neu-chat-msg ${isMine ? 'is-mine' : ''}`}>
                                                <div className="neu-chat-msg-head">
                                                    <strong>{m.sender_name}</strong>
                                                    <div className="neu-chat-msg-meta">
                                                        <span>
                                                            {m.time_label}{isMine && m.read_at ? ' · Dibaca' : ''}
                                                        </span>
                                                        {m.can_delete && (
                                                            confirmMsgId === m.id ? (
                                                                <span className="flex-gap" style={{ gap: 4 }}>
                                                                    <button
                                                                        type="button"
                                                                        className="neu-btn neu-btn-danger neu-btn-xs"
                                                                        style={{ minHeight: 22, padding: '1px 7px', fontSize: '0.68rem' }}
                                                                        onClick={() => handleDeleteMessage(m.id)}
                                                                    >
                                                                        Ya, Hapus
                                                                    </button>
                                                                    <button
                                                                        type="button"
                                                                        className="neu-btn neu-btn-ghost neu-btn-xs"
                                                                        style={{ minHeight: 22, padding: '1px 7px', fontSize: '0.68rem' }}
                                                                        onClick={() => setConfirmMsgId(null)}
                                                                    >
                                                                        Batal
                                                                    </button>
                                                                </span>
                                                            ) : (
                                                                <button
                                                                    type="button"
                                                                    className="neu-btn neu-btn-ghost neu-btn-xs"
                                                                    style={{ minHeight: 22, padding: '1px 7px', fontSize: '0.68rem' }}
                                                                    onClick={() => setConfirmMsgId(m.id)}
                                                                >
                                                                    Hapus
                                                                </button>
                                                            )
                                                        )}
                                                    </div>
                                                </div>
                                                {m.body && <p className="neu-chat-msg-body">{m.body}</p>}
                                                {m.attachment_url && (
                                                    <a href={m.attachment_url} target="_blank" rel="noopener noreferrer">
                                                        <img src={m.attachment_url} alt="Lampiran chat" className="neu-chat-attach-img" />
                                                    </a>
                                                )}
                                            </div>
                                        );
                                    })
                                )}
                                <div ref={messagesEndRef} />
                            </div>

                            {isPanel && quickReplies.length > 0 && (
                                <div className="neu-chat-quick-replies" aria-label="Template balasan cepat">
                                    {quickReplies.map((tpl, idx) => (
                                        <button
                                            key={idx}
                                            type="button"
                                            className="neu-btn neu-btn-ghost neu-btn-xs"
                                            onClick={() => setDraft((prev) => (prev ? `${prev} ${tpl}` : tpl))}
                                        >
                                            {tpl.length > 42 ? `${tpl.slice(0, 40)}...` : tpl}
                                        </button>
                                    ))}
                                </div>
                            )}

                            <form onSubmit={handleSend} className="neu-chat-composer">
                                {attachmentFile && (
                                    <div className="neu-well-sm flex-between" style={{ padding: '5px 10px', fontSize: '0.78rem' }}>
                                        <span>Lampiran: <strong>{attachmentFile.name}</strong></span>
                                        <button
                                            type="button"
                                            className="neu-btn neu-btn-ghost neu-btn-xs"
                                            onClick={() => {
                                                setAttachmentFile(null);
                                                if (fileInputRef.current) fileInputRef.current.value = '';
                                            }}
                                        >
                                            Hapus foto
                                        </button>
                                    </div>
                                )}
                                <div className="neu-chat-composer-row">
                                    <input
                                        ref={fileInputRef}
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        className="is-hidden"
                                        id="chat-file-picker"
                                        onChange={(e) => setAttachmentFile(e.target.files?.[0] || null)}
                                    />
                                    <button
                                        type="button"
                                        className="neu-btn neu-btn-ghost neu-btn-sm"
                                        onClick={() => fileInputRef.current?.click()}
                                        title="Lampirkan foto (JPG/PNG/WebP)"
                                    >
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2" />
                                            <circle cx="8.5" cy="8.5" r="1.5" />
                                            <polyline points="21 15 16 10 5 21" />
                                        </svg>
                                        <span>Foto</span>
                                    </button>
                                    <input
                                        id="chat-composer-input"
                                        type="text"
                                        value={draft}
                                        onChange={(e) => setDraft(e.target.value)}
                                        className="neu-input"
                                        style={{ flex: 1, borderRadius: 999 }}
                                        placeholder={isPanel ? 'Balas pesan pelanggan...' : 'Tulis pertanyaan ke outlet...'}
                                    />
                                    <button
                                        type="submit"
                                        disabled={sending || (!draft.trim() && !attachmentFile)}
                                        className="neu-btn neu-btn-primary neu-btn-sm"
                                    >
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                                            <line x1="22" y1="2" x2="11" y2="13" />
                                            <polygon points="22 2 15 22 11 13 2 9 22 2" />
                                        </svg>
                                        <span>{sending ? 'Mengirim...' : 'Kirim'}</span>
                                    </button>
                                </div>
                            </form>
                        </>
                    )}
                </div>
            </div>

            {!isPanel && showNewModal && (
                <div className="neu-modal-backdrop is-open" role="dialog" aria-modal="true" aria-labelledby="new-chat-title">
                    <div className="neu-modal-dialog">
                        <div className="flex-between mb-2">
                            <h2 id="new-chat-title" style={{ fontSize: '1.35rem', margin: 0 }}>Mulai Percakapan Baru</h2>
                            <button type="button" className="neu-btn-icon" onClick={() => setShowNewModal(false)}>&times;</button>
                        </div>
                        <form onSubmit={handleCreateConversation}>
                            <div className="neu-field">
                                <label className="neu-label" htmlFor="new-chat-outlet">Outlet tujuan</label>
                                <select id="new-chat-outlet" className="neu-select" value={newOutletId} onChange={(e) => setNewOutletId(e.target.value)}>
                                    {outletList.map((o) => (
                                        <option key={o.id} value={o.id}>{o.name}</option>
                                    ))}
                                </select>
                            </div>
                            <div className="neu-grid-2">
                                <div className="neu-field">
                                    <label className="neu-label" htmlFor="new-chat-cat">Topik</label>
                                    <select id="new-chat-cat" className="neu-select" value={newCategory} onChange={(e) => setNewCategory(e.target.value)}>
                                        <option value="umum">Tanya Umum</option>
                                        <option value="pesanan">Tanya Pesanan</option>
                                        <option value="komplain">Kendala / Komplain</option>
                                    </select>
                                </div>
                                <div className="neu-field">
                                    <label className="neu-label" htmlFor="new-chat-order">Tiket terkait (opsional)</label>
                                    <select id="new-chat-order" className="neu-select" value={newOrderId} onChange={(e) => setNewOrderId(e.target.value)}>
                                        <option value="">-- Tidak terkait tiket --</option>
                                        {orderList.map((ord) => (
                                            <option key={ord.id} value={ord.id}>{ord.ticket_code}</option>
                                        ))}
                                    </select>
                                </div>
                            </div>
                            <div className="neu-field">
                                <label className="neu-label" htmlFor="new-chat-subject">Judul singkat (opsional)</label>
                                <input id="new-chat-subject" type="text" className="neu-input" value={newSubject} onChange={(e) => setNewSubject(e.target.value)} placeholder="Contoh: Tanya jadwal antar sore" />
                            </div>
                            <div className="neu-field">
                                <label className="neu-label" htmlFor="new-chat-body">Pesan pertama</label>
                                <textarea id="new-chat-body" rows="3" className="neu-textarea" value={newBody} onChange={(e) => setNewBody(e.target.value)} placeholder="Tulis pesan untuk admin / staf outlet..." required />
                            </div>
                            <div className="flex-gap mt-3">
                                <button type="submit" disabled={sending} className="neu-btn neu-btn-primary">Mulai Chat</button>
                                <button type="button" className="neu-btn neu-btn-ghost" onClick={() => setShowNewModal(false)}>Batal</button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </div>
    );
}

const mountEl = document.getElementById('chat-center-root');
if (mountEl) {
    let outlets = [];
    let orders = [];
    try { outlets = JSON.parse(mountEl.dataset.outlets || '[]'); } catch {}
    try { orders = JSON.parse(mountEl.dataset.orders || '[]'); } catch {}

    createRoot(mountEl).render(
        <ChatCenterApp
            apiBase={mountEl.dataset.apiBase || '/member/api/chat'}
            mode={mountEl.dataset.mode || 'member'}
            initialId={Number(mountEl.dataset.initialId || 0)}
            outletList={outlets}
            orderList={orders}
        />
    );
}
