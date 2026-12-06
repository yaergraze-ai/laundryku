import React, { useEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';

function CourierRouteApp({ apiUrl, initialTab = 'active' }) {
    const normalizedInitial = ['pool', 'active', 'on_the_way', 'history'].includes(initialTab) ? initialTab : 'active';
    const [outlet, setOutlet] = useState(null);
    const [courier, setCourier] = useState(null);
    const [tasks, setTasks] = useState([]);
    const [tab, setTab] = useState(normalizedInitial);
    const [search, setSearch] = useState('');
    const [sortBy, setSortBy] = useState('schedule');
    const [selectedTaskId, setSelectedTaskId] = useState(null);
    const [loading, setLoading] = useState(true);
    const [busyTaskId, setBusyTaskId] = useState(null);
    const [banner, setBanner] = useState('');

    const mapContainerRef = useRef(null);
    const mapInstanceRef = useRef(null);
    const markersLayerRef = useRef(null);

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const loadTasks = async () => {
        try {
            const res = await fetch(apiUrl, { headers: { Accept: 'application/json' } });
            const json = await res.json();
            setOutlet(json.outlet || null);
            setCourier(json.courier || null);
            setTasks(json.tasks || []);
        } catch {
            setBanner('Gagal memuat data rute tugas kurir.');
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        loadTasks();
        const onOrderEvent = () => loadTasks();
        document.addEventListener('laundryku:socket-order', onOrderEvent);
        return () => document.removeEventListener('laundryku:socket-order', onOrderEvent);
    }, [apiUrl]);

    const poolCount = useMemo(() => tasks.filter((t) => t.is_pool).length, [tasks]);
    const myActiveCount = useMemo(
        () => tasks.filter((t) => !t.is_pool && ['assigned', 'on_the_way'].includes(t.status)).length,
        [tasks]
    );

    const filteredTasks = useMemo(() => {
        const q = search.trim().toLowerCase();
        const base = tasks.filter((t) => {
            if (tab === 'pool') return t.is_pool;
            if (tab === 'active') return !t.is_pool && ['assigned', 'on_the_way'].includes(t.status);
            if (tab === 'on_the_way') return t.status === 'on_the_way';
            if (tab === 'history') return ['completed', 'failed'].includes(t.status);
            return true;
        });

        const searched = !q
            ? base
            : base.filter((t) =>
                `${t.ticket_code} ${t.customer_name} ${t.address} ${t.time_range} ${t.courier_name || ''}`.toLowerCase().includes(q)
            );

        if (sortBy === 'distance') {
            return [...searched].sort((a, b) => Number(a.distance_km || 999) - Number(b.distance_km || 999));
        }
        return searched;
    }, [tasks, tab, search, sortBy]);

    useEffect(() => {
        if (!mapContainerRef.current || typeof window.L === 'undefined' || !outlet) return;
        const L = window.L;

        if (!mapInstanceRef.current) {
            mapInstanceRef.current = L.map(mapContainerRef.current).setView([outlet.lat || -6.7058, outlet.lng || 108.4744], 13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
            }).addTo(mapInstanceRef.current);
            markersLayerRef.current = L.layerGroup().addTo(mapInstanceRef.current);
        }

        const layer = markersLayerRef.current;
        layer.clearLayers();

        const bounds = [];
        if (outlet.lat && outlet.lng) {
            const outletLatLng = [Number(outlet.lat), Number(outlet.lng)];
            bounds.push(outletLatLng);
            L.circleMarker(outletLatLng, {
                radius: 9,
                color: '#FAF6F0',
                weight: 3,
                fillColor: '#2C2825',
                fillOpacity: 1,
            })
                .bindPopup(`<strong>${outlet.name}</strong><br>Titik Outlet`)
                .addTo(layer);
        }

        filteredTasks.forEach((task) => {
            if (!task.lat || !task.lng) return;
            const pos = [Number(task.lat), Number(task.lng)];
            bounds.push(pos);
            const isSelected = selectedTaskId === task.id;
            const color = task.is_pool
                ? '#C27D2C'
                : task.status === 'on_the_way'
                    ? '#B85D3B'
                    : task.status === 'completed'
                        ? '#3D6B59'
                        : '#2C2825';
            const marker = L.circleMarker(pos, {
                radius: isSelected ? 10 : 8,
                color: '#FAF6F0',
                weight: 2.5,
                fillColor: color,
                fillOpacity: 0.95,
            })
                .bindPopup(
                    `<strong>${task.ticket_code}</strong> (${task.type_label})<br>${task.customer_name}<br>${task.time_range}`
                )
                .addTo(layer);

            if (isSelected) {
                marker.openPopup();
                mapInstanceRef.current.panTo(pos);
            }
        });

        if (bounds.length > 1 && !selectedTaskId) {
            mapInstanceRef.current.fitBounds(bounds, { padding: [24, 24], maxZoom: 14 });
        }
    }, [outlet, filteredTasks, selectedTaskId]);

    const handleClaimTask = async (task) => {
        if (!task.claim_url) return;
        setBusyTaskId(task.id);
        try {
            const res = await fetch(task.claim_url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
            const json = await res.json().catch(() => ({}));
            if (!res.ok) {
                throw new Error(json.message || 'Gagal mengambil orderan dari bursa.');
            }
            setBanner(`Orderan ${task.ticket_code} berhasil Anda ambil! Siap dijalankan.`);
            await loadTasks();
            setTab('active');
            setSelectedTaskId(task.id);
        } catch (err) {
            setBanner(err.message || 'Orderan gagal diambil.');
            await loadTasks();
        } finally {
            setBusyTaskId(null);
        }
    };

    const handleReleaseTask = async (task) => {
        if (!task.release_url) return;
        setBusyTaskId(task.id);
        try {
            const res = await fetch(task.release_url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
            const json = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(json.message || 'Gagal melepaskan tugas ke bursa.');
            setBanner(`Orderan ${task.ticket_code} dikembalikan ke Bursa Orderan.`);
            await loadTasks();
        } catch (err) {
            setBanner(err.message || 'Gagal melepaskan tugas.');
        } finally {
            setBusyTaskId(null);
        }
    };

    const handleStartTrip = async (task) => {
        setBusyTaskId(task.id);
        try {
            const res = await fetch(task.start_url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
            const json = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(json.message || 'Gagal memperbarui status perjalanan.');
            setTasks((prev) =>
                prev.map((item) =>
                    item.id === task.id
                        ? { ...item, status: json.status || 'on_the_way', status_label: json.status_label || 'Dalam Perjalanan' }
                        : item
                )
            );
            setSelectedTaskId(task.id);
            setBanner(`Status ${task.ticket_code} diperbarui menjadi Dalam Perjalanan.`);
        } catch (err) {
            setBanner(err.message || 'Gagal memperbarui status tugas.');
        } finally {
            setBusyTaskId(null);
        }
    };

    const statusBadgeClass = (st, isPool = false) => {
        if (isPool) return 'neu-badge-ochre';
        if (st === 'completed') return 'neu-badge-sage';
        if (st === 'failed') return 'neu-badge-rust';
        if (st === 'on_the_way') return 'neu-badge-terracotta';
        return 'neu-badge-slate';
    };

    return (
        <div>
            <div className="neu-kanban-toolbar mb-3">
                <div className="neu-tab-bar" role="group" aria-label="Filter status tugas kurir">
                    {[
                        { key: 'pool', label: `Orderan tersedia (${poolCount})` },
                        { key: 'active', label: `Tugas saya (${myActiveCount})` },
                        { key: 'on_the_way', label: 'Dalam perjalanan' },
                        { key: 'history', label: 'Riwayat' },
                    ].map((opt) => (
                        <button
                            key={opt.key}
                            type="button"
                            onClick={() => {
                                setSelectedTaskId(null);
                                setTab(opt.key);
                            }}
                            className={`neu-btn neu-btn-sm ${tab === opt.key ? 'neu-btn-slate' : 'neu-btn-ghost'}`}
                        >
                            {opt.label}
                        </button>
                    ))}
                </div>

                <div className="flex-gap">
                    <input
                        id="courier-route-search"
                        type="search"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        className="neu-input neu-search-field"
                        placeholder="Cari tiket, pelanggan, alamat..."
                    />
                    <select
                        id="courier-route-sort"
                        value={sortBy}
                        onChange={(e) => setSortBy(e.target.value)}
                        className="neu-select"
                        style={{ width: 'auto' }}
                        aria-label="Urutkan rute"
                    >
                        <option value="schedule">Urutan jadwal</option>
                        <option value="distance">Jarak terdekat</option>
                    </select>
                </div>
            </div>

            {courier?.role === 'courier' && !courier.available && tab === 'pool' && (
                <div className="neu-alert neu-alert-warning mb-3">
                    Status Anda sedang <strong>Istirahat</strong>. Aktifkan tombol <strong>Status: Siap Tugas</strong> di kanan atas untuk mengambil orderan dari bursa.
                </div>
            )}

            {banner && <div className="neu-alert neu-alert-info mb-3">{banner}</div>}

            <div className="neu-split-7-5">
                <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
                    {loading ? (
                        <div className="neu-empty-bar">Memuat daftar tugas dan bursa kurir...</div>
                    ) : filteredTasks.length === 0 ? (
                        <div className="neu-empty-bar">
                            {tab === 'pool'
                                ? 'Saat ini belum ada orderan baru di Bursa Orderan outlet.'
                                : 'Tidak ada tugas kurir pada filter ini.'}
                        </div>
                    ) : (
                        filteredTasks.map((task) => {
                            const canStart = !task.is_pool && task.status === 'assigned' && Boolean(task.start_url);
                            const canRelease = !task.is_pool && task.status === 'assigned' && Boolean(task.release_url);
                            const isSelected = selectedTaskId === task.id;
                            return (
                                <article
                                    key={task.id}
                                    className="neu-card-compact"
                                    style={isSelected ? { borderColor: 'var(--accent-terracotta)', boxShadow: 'var(--neu-inset)' } : undefined}
                                >
                                    <div className="flex-between mb-1">
                                        <div>
                                            <strong className="font-mono" style={{ fontSize: '0.88rem' }}>{task.ticket_code}</strong>
                                            <span className="text-muted" style={{ fontSize: '0.78rem', marginLeft: 8 }}>
                                                {task.type_label} · {task.scheduled_date} ({task.time_range})
                                            </span>
                                        </div>
                                        <span className={`neu-badge ${statusBadgeClass(task.status, task.is_pool)}`}>
                                            {task.is_pool ? 'Bursa Tersedia' : task.status_label}
                                        </span>
                                    </div>

                                    <div className="flex-between" style={{ gap: 8 }}>
                                        <strong style={{ fontSize: '0.96rem' }}>{task.customer_name}</strong>
                                        <span className="font-mono text-muted" style={{ fontSize: '0.8rem' }}>
                                            {task.distance_km} km
                                            {task.cod_due > 0 ? ` · Tagih Rp${Number(task.cod_due).toLocaleString('id-ID')}` : ''}
                                        </span>
                                    </div>

                                    {courier?.role !== 'courier' && (
                                        <div className="text-muted" style={{ fontSize: '0.76rem', marginTop: 2 }}>
                                            Kurir: <strong>{task.courier_name}</strong> · Status cucian: {task.order_status_label}
                                        </div>
                                    )}

                                    <p className="text-secondary" style={{ margin: '4px 0', fontSize: '0.84rem' }}>
                                        {task.address || 'Alamat outlet'}
                                    </p>

                                    {task.pickup_note && (
                                        <div className="text-muted mb-2" style={{ fontSize: '0.78rem' }}>Patokan: {task.pickup_note}</div>
                                    )}

                                    <div className="flex-gap mt-2">
                                        {task.is_pool && task.claim_url && (
                                            <button
                                                type="button"
                                                disabled={!courier?.can_claim || busyTaskId === task.id}
                                                onClick={() => handleClaimTask(task)}
                                                className="neu-btn neu-btn-primary neu-btn-xs"
                                            >
                                                {busyTaskId === task.id ? 'Mengambil...' : 'Ambil orderan'}
                                            </button>
                                        )}
                                        {canStart && (
                                            <button
                                                type="button"
                                                disabled={busyTaskId === task.id}
                                                onClick={() => handleStartTrip(task)}
                                                className="neu-btn neu-btn-primary neu-btn-xs"
                                            >
                                                {busyTaskId === task.id ? 'Memproses...' : 'Mulai jalan'}
                                            </button>
                                        )}
                                        {task.show_url && (
                                            <a href={task.show_url} className="neu-btn neu-btn-slate neu-btn-xs">
                                                Detail &amp; bukti
                                            </a>
                                        )}
                                        {canRelease && (
                                            <button
                                                type="button"
                                                disabled={busyTaskId === task.id}
                                                onClick={() => handleReleaseTask(task)}
                                                className="neu-btn neu-btn-ghost neu-btn-xs"
                                            >
                                                Lepas ke bursa
                                            </button>
                                        )}
                                        {task.lat && task.lng && (
                                            <button
                                                type="button"
                                                onClick={() => setSelectedTaskId(task.id)}
                                                className="neu-btn neu-btn-ghost neu-btn-xs"
                                            >
                                                Fokus peta
                                            </button>
                                        )}
                                        <a href={task.wa_url} target="_blank" rel="noopener noreferrer" className="neu-btn neu-btn-sage neu-btn-xs">
                                            WhatsApp
                                        </a>
                                    </div>
                                </article>
                            );
                        })
                    )}
                </div>

                <div className="neu-card">
                    <div className="flex-between mb-2">
                        <h2 style={{ fontSize: '1.15rem', margin: 0 }}>Peta rute pengantaran</h2>
                        <span className="text-muted font-mono" style={{ fontSize: '0.78rem' }}>{filteredTasks.length} titik</span>
                    </div>
                    <div ref={mapContainerRef} className="neu-map-frame" style={{ height: 320 }} />
                    <div className="text-muted mt-2" style={{ fontSize: '0.78rem' }}>
                        Klik tombol "Fokus peta" pada kartu tugas untuk menyorot lokasi pelanggan.
                    </div>
                </div>
            </div>
        </div>
    );
}

const mountEl = document.getElementById('courier-route-root');
if (mountEl) {
    createRoot(mountEl).render(
        <CourierRouteApp
            apiUrl={mountEl.dataset.apiUrl || '/panel/api/kurir/tugas'}
            initialTab={mountEl.dataset.initialTab || 'active'}
        />
    );
}
