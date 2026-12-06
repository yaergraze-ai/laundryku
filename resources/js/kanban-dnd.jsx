import React, { useEffect, useMemo, useState } from 'react';
import { createRoot } from 'react-dom/client';
import {
    DndContext,
    DragOverlay,
    PointerSensor,
    KeyboardSensor,
    useDraggable,
    useDroppable,
    useSensor,
    useSensors,
} from '@dnd-kit/core';
import { CSS } from '@dnd-kit/utilities';

function StageDockPill({ col, hasOrders, isSelected, onSelect }) {
    const { isOver, setNodeRef } = useDroppable({
        id: `dock-${col.key}`,
        data: { status: col.key },
    });

    return (
        <button
            ref={setNodeRef}
            type="button"
            onClick={() => onSelect(col.key)}
            className={`neu-kanban-stage-pill ${isSelected ? 'is-active' : ''} ${isOver ? 'is-drag-over' : ''}`}
            data-dock-status={col.key}
        >
            <span className={`neu-stage-dot ${hasOrders ? 'has-items' : ''}`} aria-hidden="true" />
            <span>{col.label}</span>
        </button>
    );
}

function KanbanCard({ order, nextStatus, onMove, onOpenWeigh, isOverlay = false }) {
    const { attributes, listeners, setNodeRef, transform, isDragging } = useDraggable({
        id: `order-${order.id}`,
        data: { order },
    });

    const style = {
        transform: transform ? CSS.Translate.toString(transform) : undefined,
        opacity: isDragging && !isOverlay ? 0.35 : 1,
    };

    return (
        <div
            ref={isOverlay ? undefined : setNodeRef}
            style={style}
            className={`neu-kanban-card ${isOverlay ? 'is-drag-overlay' : ''}`}
        >
            <div className="flex-between mb-1" {...(isOverlay ? {} : { ...listeners, ...attributes })} style={{ cursor: 'grab', gap: 6 }}>
                <strong className="font-mono" style={{ fontSize: '0.82rem' }}>{order.ticket_code}</strong>
                <span
                    className={`neu-badge ${order.payment_status === 'paid' ? 'neu-badge-sage' : 'neu-badge-ochre'}`}
                    style={{ fontSize: '0.68rem', padding: '2px 8px' }}
                >
                    {order.payment_label}
                </span>
            </div>
            <div className="flex-between" style={{ gap: 6 }}>
                <span style={{ fontWeight: 700, fontSize: '0.85rem' }}>{order.customer_name}</span>
                <span className="font-mono text-terracotta" style={{ fontWeight: 700, fontSize: '0.82rem', whiteSpace: 'nowrap' }}>
                    Rp{Number(order.total_amount || 0).toLocaleString('id-ID')}
                </span>
            </div>
            <div className="text-secondary" style={{ fontSize: '0.76rem', marginTop: 2 }}>{order.summary}</div>

            {order.needs_weight_confirmation && order.status === 'ditimbang' && (
                <div className="mt-1">
                    <span className="neu-badge neu-badge-ochre" style={{ fontSize: '0.68rem', padding: '2px 8px' }}>
                        Menunggu konfirmasi berat member
                    </span>
                </div>
            )}

            {!isOverlay && (() => {
                const blockedForDelivery = order.status === 'siap_ambil' && order.return_method === 'delivery_courier';
                const needsHandoverPayment = order.status === 'siap_ambil' && order.return_method === 'self_pickup' && order.payment_status !== 'paid';

                return (
                    <div className="neu-kanban-card-actions mt-2">
                        {(order.status === 'baru_masuk' || order.status === 'ditimbang') && (
                            <button
                                type="button"
                                className="neu-btn neu-btn-ghost neu-btn-xs"
                                onClick={() => onOpenWeigh(order)}
                            >
                                Timbang
                            </button>
                        )}
                        {blockedForDelivery ? (
                            <span className="neu-badge neu-badge-slate" style={{ fontSize: '0.68rem', padding: '4px 8px' }}>
                                {order.delivery_courier_name ? `Diantar: ${order.delivery_courier_name}` : 'Di bursa kurir antar'}
                            </span>
                        ) : needsHandoverPayment ? (
                            <a href={order.handover_url} className="neu-btn neu-btn-sage neu-btn-xs">
                                Serah terima
                            </a>
                        ) : (
                            nextStatus && (
                                <button
                                    type="button"
                                    className="neu-btn neu-btn-primary neu-btn-xs"
                                    onClick={() => onMove(order, nextStatus)}
                                >
                                    Lanjut
                                </button>
                            )
                        )}
                        <a href={order.label_url} className="neu-btn neu-btn-ghost neu-btn-xs">QR</a>
                    </div>
                );
            })()}
        </div>
    );
}

function KanbanColumn({ col, orders, nextStatus, onMove, onOpenWeigh }) {
    const { isOver, setNodeRef } = useDroppable({
        id: `col-${col.key}`,
        data: { status: col.key },
    });

    return (
        <div
            ref={setNodeRef}
            className={`neu-kanban-col ${isOver ? 'is-drag-over' : ''}`}
            data-status={col.key}
        >
            <div className="neu-kanban-col-head">
                <strong style={{ fontSize: '0.88rem' }}>{col.label}</strong>
                <span className={`neu-stage-dot ${orders.length > 0 ? 'has-items' : ''}`} aria-hidden="true" />
            </div>

            {orders.length === 0 ? (
                <div className="text-muted" style={{ textAlign: 'center', padding: '14px 8px', fontSize: '0.8rem' }}>
                    Belum ada tiket di tahap ini
                </div>
            ) : (
                orders.map((order) => (
                    <KanbanCard
                        key={order.id}
                        order={order}
                        nextStatus={nextStatus}
                        onMove={onMove}
                        onOpenWeigh={onOpenWeigh}
                    />
                ))
            )}
        </div>
    );
}

function KanbanBoardApp({ apiUrl, csrfToken }) {
    const [columns, setColumns] = useState([]);
    const [orders, setOrders] = useState([]);
    const [search, setSearch] = useState('');
    const [selectedStage, setSelectedStage] = useState('active');
    const [loading, setLoading] = useState(true);
    const [activeOrder, setActiveOrder] = useState(null);
    const [weighOrder, setWeighOrder] = useState(null);
    const [weighQty, setWeighQty] = useState('3');
    const [banner, setBanner] = useState('');

    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 6 } }),
        useSensor(KeyboardSensor)
    );

    const loadBoard = async () => {
        try {
            const res = await fetch(apiUrl, { headers: { Accept: 'application/json' } });
            const data = await res.json();
            setColumns(data.columns || []);
            setOrders(data.orders || []);
        } catch {
            setBanner('Gagal memuat antrean kanban.');
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        loadBoard();
        const refreshHandler = () => loadBoard();
        document.addEventListener('laundryku:socket-order', refreshHandler);
        return () => document.removeEventListener('laundryku:socket-order', refreshHandler);
    }, [apiUrl]);

    const filteredOrders = useMemo(() => {
        const q = search.trim().toLowerCase();
        if (!q) return orders;
        return orders.filter((o) =>
            `${o.ticket_code} ${o.customer_name} ${o.customer_phone}`.toLowerCase().includes(q)
        );
    }, [orders, search]);

    const visibleColumns = useMemo(() => {
        if (selectedStage === 'active') {
            return columns.filter((col) => filteredOrders.some((o) => o.status === col.key));
        }
        return columns.filter((col) => col.key === selectedStage);
    }, [columns, filteredOrders, selectedStage]);

    const moveOrder = async (order, targetStatus) => {
        if (targetStatus === 'ditimbang') {
            setWeighOrder(order);
            setWeighQty(String(order.qty || 3));
            return;
        }

        setOrders((prev) => prev.map((o) => (o.id === order.id ? { ...o, status: targetStatus } : o)));
        try {
            const res = await fetch(`/panel/api/kanban/${order.id}/move`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ status: targetStatus }),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(data.message || 'Gagal memindahkan tahap');
            setBanner(`Tiket ${data.ticket_code} dipindahkan ke ${data.status_label}.`);
            loadBoard();
        } catch (err) {
            setBanner(err.message || 'Gagal memindahkan tahap.');
            loadBoard();
        }
    };

    const handleDragEnd = (event) => {
        setActiveOrder(null);
        const { active, over } = event;
        if (!over) return;
        const order = active.data.current?.order;
        const targetStatus = over.data.current?.status;
        if (!order || !targetStatus || order.status === targetStatus) return;
        moveOrder(order, targetStatus);
    };

    return (
        <div>
            <div className="neu-kanban-toolbar mb-3">
                <input
                    id="kanban-dnd-search"
                    name="kanban_search"
                    type="search"
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    className="neu-input neu-search-field"
                    placeholder="Cari tiket, nama, atau WA..."
                />
                {banner && <div className="neu-badge neu-badge-ochre">{banner}</div>}
            </div>

            {loading ? (
                <div className="neu-empty-bar">Memuat antrean cucian...</div>
            ) : (
                <DndContext
                    sensors={sensors}
                    onDragStart={(e) => setActiveOrder(e.active.data.current?.order || null)}
                    onDragEnd={handleDragEnd}
                >
                    <div className="neu-kanban-stage-dock mb-3" role="group" aria-label="Filter & drop target tahap">
                        <button
                            type="button"
                            onClick={() => setSelectedStage('active')}
                            className={`neu-kanban-stage-pill ${selectedStage === 'active' ? 'is-active' : ''}`}
                        >
                            Semua aktif
                        </button>
                        {columns.map((col) => {
                            const hasOrders = filteredOrders.some((o) => o.status === col.key);
                            return (
                                <StageDockPill
                                    key={col.key}
                                    col={col}
                                    hasOrders={hasOrders}
                                    isSelected={selectedStage === col.key}
                                    onSelect={(key) => setSelectedStage((prev) => (prev === key ? 'active' : key))}
                                />
                            );
                        })}
                    </div>

                    {visibleColumns.length === 0 ? (
                        <div className="neu-empty-bar">
                            Tidak ada tiket yang cocok di antrean aktif saat ini.
                        </div>
                    ) : (
                        <div className="neu-kanban-board">
                            {visibleColumns.map((col) => {
                                const colIdx = columns.findIndex((c) => c.key === col.key);
                                const nextStatus = colIdx >= 0 ? (columns[colIdx + 1]?.key || null) : null;
                                const colOrders = filteredOrders.filter((o) => o.status === col.key);
                                return (
                                    <KanbanColumn
                                        key={col.key}
                                        col={col}
                                        orders={colOrders}
                                        nextStatus={nextStatus}
                                        onMove={moveOrder}
                                        onOpenWeigh={(o) => {
                                            setWeighOrder(o);
                                            setWeighQty(String(o.qty || 3));
                                        }}
                                    />
                                );
                            })}
                        </div>
                    )}

                    <DragOverlay>
                        {activeOrder ? <KanbanCard order={activeOrder} isOverlay /> : null}
                    </DragOverlay>
                </DndContext>
            )}

            {weighOrder && (
                <div className="neu-modal-backdrop is-open" role="dialog" aria-modal="true">
                    <div className="neu-modal-dialog">
                        <div className="flex-between mb-2">
                            <h2 style={{ fontSize: '1.35rem' }}>Input Timbangan Final</h2>
                            <button type="button" className="neu-btn-icon" onClick={() => setWeighOrder(null)}>&times;</button>
                        </div>
                        <p className="text-secondary mb-3" style={{ fontSize: '0.88rem' }}>
                            Tiket: <strong className="font-mono">{weighOrder.ticket_code}</strong>. Harga final dihitung otomatis dengan pembulatan 0,5 kg.
                        </p>
                        <form method="POST" action={weighOrder.weigh_url}>
                            <input type="hidden" name="_token" value={csrfToken} />
                            <div className="neu-field">
                                <label className="neu-label" htmlFor="dnd-weigh-qty">Berat / jumlah aktual (kg / pcs)</label>
                                <input
                                    id="dnd-weigh-qty"
                                    type="number"
                                    name="final_qty"
                                    step="0.5"
                                    min="0.5"
                                    className="neu-input font-mono"
                                    value={weighQty}
                                    onChange={(e) => setWeighQty(e.target.value)}
                                    required
                                />
                            </div>
                            <div className="flex-gap mt-3">
                                <button type="submit" className="neu-btn neu-btn-primary">Simpan &amp; Hitung Ulang</button>
                                <button type="button" className="neu-btn neu-btn-ghost" onClick={() => setWeighOrder(null)}>Batal</button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </div>
    );
}

const mountEl = document.getElementById('kanban-dnd-root');
if (mountEl) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    createRoot(mountEl).render(
        <KanbanBoardApp apiUrl={mountEl.dataset.apiUrl || '/panel/api/kanban'} csrfToken={csrf} />
    );
}
