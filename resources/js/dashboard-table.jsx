import React, { useEffect, useMemo, useState } from 'react';
import { createRoot } from 'react-dom/client';
import {
    useReactTable,
    getCoreRowModel,
    getSortedRowModel,
    getFilteredRowModel,
    getPaginationRowModel,
    flexRender,
} from '@tanstack/react-table';

function OrdersTanStackTable({ apiUrl, ordersUrl = '/panel/pesanan', title = 'Pesanan Terbaru' }) {
    const [data, setData] = useState([]);
    const [loading, setLoading] = useState(true);
    const [globalFilter, setGlobalFilter] = useState('');
    const [statusFilter, setStatusFilter] = useState('all');
    const [sorting, setSorting] = useState([]);

    const fetchOrders = async () => {
        try {
            const res = await fetch(apiUrl, { headers: { Accept: 'application/json' } });
            const json = await res.json();
            setData(json.orders || []);
        } catch {
            // keep existing
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchOrders();
        const onSocket = () => fetchOrders();
        document.addEventListener('laundryku:socket-order', onSocket);
        document.addEventListener('laundryku:socket-payment', onSocket);
        return () => {
            document.removeEventListener('laundryku:socket-order', onSocket);
            document.removeEventListener('laundryku:socket-payment', onSocket);
        };
    }, [apiUrl]);

    const statusFilteredData = useMemo(() => {
        if (statusFilter === 'all') return data;
        if (statusFilter === 'active') return data.filter((r) => !['selesai', 'dibatalkan'].includes(r.status));
        if (statusFilter === 'unpaid') return data.filter((r) => r.payment_status !== 'paid' && r.status !== 'dibatalkan');
        return data.filter((r) => r.status === statusFilter);
    }, [data, statusFilter]);

    const columns = useMemo(
        () => [
            {
                accessorKey: 'ticket_code',
                header: 'Tiket',
                cell: ({ row }) => (
                    <div>
                        <a href={row.original.manage_url || ordersUrl} className="font-mono" style={{ fontWeight: 700, textDecoration: 'underline' }}>
                            {row.original.ticket_code}
                        </a>
                        <div className="text-muted" style={{ fontSize: '0.76rem' }}>{row.original.created_at}</div>
                    </div>
                ),
            },
            {
                accessorKey: 'customer_name',
                header: 'Pelanggan',
                cell: ({ row }) => (
                    <div>
                        <strong>{row.original.customer_name}</strong>
                        <div className="text-muted font-mono" style={{ fontSize: '0.76rem' }}>{row.original.customer_phone}</div>
                    </div>
                ),
            },
            {
                accessorKey: 'service_summary',
                header: 'Layanan',
            },
            {
                accessorKey: 'status_label',
                header: 'Tahap & Bayar',
                cell: ({ row }) => (
                    <div className="flex-gap">
                        <span className="neu-badge neu-badge-slate">{row.original.status_label}</span>
                        <span className={`neu-badge ${row.original.payment_status === 'paid' ? 'neu-badge-sage' : 'neu-badge-ochre'}`}>
                            {row.original.payment_label}
                        </span>
                    </div>
                ),
            },
            {
                accessorKey: 'courier_name',
                header: 'Kurir',
            },
            {
                accessorKey: 'total_amount',
                header: 'Total',
                cell: ({ row }) => (
                    <strong className="font-mono text-terracotta">
                        Rp{Number(row.original.total_amount || 0).toLocaleString('id-ID')}
                    </strong>
                ),
            },
            {
                id: 'actions',
                header: 'Aksi',
                enableSorting: false,
                cell: ({ row }) => (
                    <div className="flex-gap">
                        <a href={row.original.manage_url || ordersUrl} className="neu-btn neu-btn-primary neu-btn-sm">
                            Kelola
                        </a>
                        <a href={row.original.label_url} className="neu-btn neu-btn-ghost neu-btn-sm">
                            Label QR
                        </a>
                    </div>
                ),
            },
        ],
        []
    );

    const table = useReactTable({
        data: statusFilteredData,
        columns,
        state: {
            globalFilter,
            sorting,
        },
        onGlobalFilterChange: setGlobalFilter,
        onSortingChange: setSorting,
        getCoreRowModel: getCoreRowModel(),
        getSortedRowModel: getSortedRowModel(),
        getFilteredRowModel: getFilteredRowModel(),
        getPaginationRowModel: getPaginationRowModel(),
        initialState: {
            pagination: { pageSize: 6 },
        },
    });

    return (
        <div className="neu-card">
            <div className="flex-between mb-3">
                <div>
                    <h2 style={{ fontSize: '1.3rem' }}>{title}</h2>
                    <span className="text-muted" style={{ fontSize: '0.8rem' }}>
                        Klik judul kolom untuk mengurutkan.
                    </span>
                </div>
                <div className="flex-gap">
                    <input
                        id="tanstack-orders-search"
                        name="orders_search"
                        type="search"
                        value={globalFilter ?? ''}
                        onChange={(e) => setGlobalFilter(e.target.value)}
                        placeholder="Cari tiket, nama, layanan, kurir..."
                        className="neu-input neu-search-field"
                    />
                    <a href={ordersUrl} className="neu-btn neu-btn-ghost neu-btn-sm">
                        Semua Pesanan
                    </a>
                </div>
            </div>

            <div className="neu-filter-strip mb-3">
                {[
                    { key: 'all', label: `Semua (${data.length})` },
                    { key: 'active', label: 'Sedang Diproses' },
                    { key: 'unpaid', label: 'Belum Lunas' },
                    { key: 'selesai', label: 'Selesai' },
                ].map((chip) => (
                    <button
                        key={chip.key}
                        type="button"
                        onClick={() => setStatusFilter(chip.key)}
                        className={`neu-filter-chip ${statusFilter === chip.key ? 'is-active' : ''}`}
                    >
                        {chip.label}
                    </button>
                ))}
            </div>

            {loading ? (
                <p className="text-secondary">Memuat data pesanan...</p>
            ) : (
                <>
                    <div className="neu-table-flat">
                        <table className="neu-table">
                            <thead>
                                {table.getHeaderGroups().map((hg) => (
                                    <tr key={hg.id}>
                                        {hg.headers.map((header) => (
                                            <th
                                                key={header.id}
                                                onClick={header.column.getToggleSortingHandler()}
                                                style={{ cursor: header.column.getCanSort() ? 'pointer' : 'default', userSelect: 'none' }}
                                            >
                                                {flexRender(header.column.columnDef.header, header.getContext())}
                                                {header.column.getIsSorted() === 'asc' ? ' (A-Z)' : header.column.getIsSorted() === 'desc' ? ' (Z-A)' : ''}
                                            </th>
                                        ))}
                                    </tr>
                                ))}
                            </thead>
                            <tbody>
                                {table.getRowModel().rows.length === 0 ? (
                                    <tr>
                                        <td colSpan={columns.length} className="text-muted" style={{ textAlign: 'center' }}>
                                            Tidak ada data yang cocok.
                                        </td>
                                    </tr>
                                ) : (
                                    table.getRowModel().rows.map((row) => (
                                        <tr key={row.id}>
                                            {row.getVisibleCells().map((cell) => (
                                                <td
                                                    key={cell.id}
                                                    data-label={typeof cell.column.columnDef.header === 'string' ? cell.column.columnDef.header : ''}
                                                    className={cell.column.id === 'actions' ? 'neu-td-stack' : ''}
                                                >
                                                    {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                                </td>
                                            ))}
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    <div className="flex-between mt-3">
                        <span className="text-muted" style={{ fontSize: '0.82rem' }}>
                            Halaman {table.getState().pagination.pageIndex + 1} dari {Math.max(1, table.getPageCount())} · {table.getFilteredRowModel().rows.length} baris
                        </span>
                        <div className="flex-gap">
                            <button
                                type="button"
                                className="neu-btn neu-btn-ghost neu-btn-sm"
                                onClick={() => table.previousPage()}
                                disabled={!table.getCanPreviousPage()}
                            >
                                Sebelumnya
                            </button>
                            <button
                                type="button"
                                className="neu-btn neu-btn-ghost neu-btn-sm"
                                onClick={() => table.nextPage()}
                                disabled={!table.getCanNextPage()}
                            >
                                Berikutnya
                            </button>
                        </div>
                    </div>
                </>
            )}
        </div>
    );
}

const mountEl = document.getElementById('orders-tanstack-root');
if (mountEl) {
    createRoot(mountEl).render(
        <OrdersTanStackTable
            apiUrl={mountEl.dataset.apiUrl || '/panel/api/orders'}
            ordersUrl={mountEl.dataset.ordersUrl || '/panel/pesanan'}
            title={mountEl.dataset.title || 'Pesanan Terbaru'}
        />
    );
}
