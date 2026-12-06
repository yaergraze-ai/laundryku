@extends('layouts.panel')
@section('title', 'Pengeluaran & Stok Bahan — LaundryKu')

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:clamp(1.4rem, 2.2vw, 1.7rem);">
            {{ $user->hasRole(['admin', 'super_admin']) ? 'Pengeluaran operasional & stok bahan' : 'Stok bahan cucian outlet' }}
        </h1>
        <p class="text-secondary" style="margin:2px 0 0;font-size:0.88rem;">
            {{ $user->hasRole(['admin', 'super_admin'])
                ? 'Kelola stok bahan 1-per-1 di ' . $outlet->name . ', tindak lanjuti laporan restok staf, dan catat biaya operasional.'
                : 'Kelola pemakaian bahan cucian 1-per-1 di ' . $outlet->name . ' dan laporkan stok menipis ke Admin.' }}
        </p>
    </div>
    <div class="flex-gap">
        @if(!$user->hasRole(['admin', 'super_admin']))
            <button type="button" class="neu-btn neu-btn-ochre neu-btn-sm" data-open-modal="modal-report-admin">Laporkan ke Admin</button>
        @else
            <a href="{{ route('panel.reports') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Laporan lengkap</a>
        @endif
    </div>
</div>

@if($user->hasRole(['admin', 'super_admin']))
    <div class="neu-grid-4 mb-4">
        <div class="neu-card-compact">
            <div class="text-muted" style="font-size:0.8rem;">Pendapatan masuk (bulan ini)</div>
            <div class="font-mono text-sage mt-1" style="font-size:1.38rem;font-weight:700;">Rp{{ number_format($monthRevenueTotal, 0, ',', '.') }}</div>
            <div class="text-secondary" style="font-size:0.78rem;">Pembayaran terverifikasi lunas</div>
        </div>
        <div class="neu-card-compact">
            <div class="text-muted" style="font-size:0.8rem;">Pengeluaran operasional</div>
            <div class="font-mono text-rust mt-1" style="font-size:1.38rem;font-weight:700;">Rp{{ number_format($monthExpensesTotal, 0, ',', '.') }}</div>
            <div class="text-secondary" style="font-size:0.78rem;">Belanja bahan, listrik &amp; perawatan</div>
        </div>
        <div class="neu-card-compact">
            <div class="text-muted" style="font-size:0.8rem;">Laba bersih (bulan ini)</div>
            <div class="font-mono {{ $netProfitMonth >= 0 ? 'text-terracotta' : 'text-rust' }} mt-1" style="font-size:1.38rem;font-weight:700;">
                Rp{{ number_format($netProfitMonth, 0, ',', '.') }}
            </div>
            <div class="text-secondary" style="font-size:0.78rem;">Pendapatan dikurangi pengeluaran</div>
        </div>
        <div class="neu-card-compact">
            <div class="text-muted" style="font-size:0.8rem;">Stok menipis &amp; nilai aset</div>
            <div class="font-mono {{ $lowStockCount > 0 ? 'text-ochre' : 'text-sage' }} mt-1" style="font-size:1.25rem;font-weight:700;">{{ $lowStockCount }} bahan</div>
            <div class="text-secondary font-mono" style="font-size:0.76rem;">Total aset: Rp{{ number_format($totalInventoryValue, 0, ',', '.') }}</div>
        </div>
    </div>

    @if($reportedItems->isNotEmpty())
        <div class="neu-alert neu-alert-warning mb-4">
            <strong style="display:block;margin-bottom:8px;">Permintaan Restok dari Staf ({{ $reportedItems->count() }} bahan)</strong>
            <div style="display:flex;flex-direction:column;gap:8px;">
                @foreach($reportedItems as $rep)
                    <div class="neu-well-sm flex-between" style="gap:10px;">
                        <div>
                            <strong>{{ $rep->name }}</strong>
                            <span class="font-mono text-rust" style="font-size:0.82rem;margin-left:6px;">
                                Sisa {{ $rep->formattedQty() }} {{ $rep->unit }} (Min {{ $rep->formattedQty($rep->min_stock_qty) }} {{ $rep->unit }})
                            </span>
                            <div class="text-secondary" style="font-size:0.8rem;">
                                Dilaporkan {{ $rep->restockReporter?->name ?? 'Staf' }} · {{ $rep->restock_report_note }}
                            </div>
                        </div>
                        <div class="flex-gap">
                            <form method="POST" action="{{ route('panel.inventory.adjust', $rep) }}" style="margin:0;">
                                @csrf
                                <input type="hidden" name="delta" value="5">
                                <button type="submit" class="neu-btn neu-btn-sage neu-btn-xs font-mono">+5 Restok</button>
                            </form>
                            <form method="POST" action="{{ route('panel.inventory.resolve-report', $rep) }}" style="margin:0;">
                                @csrf
                                <button type="submit" class="neu-btn neu-btn-ghost neu-btn-xs">Tandai Selesai</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@else
    <div class="neu-grid-3 mb-4">
        <div class="neu-card-compact">
            <div class="text-muted" style="font-size:0.8rem;">Total jenis bahan</div>
            <div class="font-mono mt-1" style="font-size:1.38rem;font-weight:700;">{{ $items->count() }} item</div>
            <div class="text-secondary" style="font-size:0.78rem;">Inventori {{ $outlet->name }}</div>
        </div>
        <div class="neu-card-compact">
            <div class="text-muted" style="font-size:0.8rem;">Stok aman</div>
            <div class="font-mono text-sage mt-1" style="font-size:1.38rem;font-weight:700;">{{ max(0, $items->count() - $lowStockCount) }} bahan</div>
            <div class="text-secondary" style="font-size:0.78rem;">Di atas batas minimum</div>
        </div>
        <div class="neu-card-compact">
            <div class="text-muted" style="font-size:0.8rem;">Stok menipis / dilaporkan</div>
            <div class="font-mono {{ $lowStockCount > 0 ? 'text-ochre' : 'text-sage' }} mt-1" style="font-size:1.38rem;font-weight:700;">
                {{ $lowStockCount }} menipis · {{ $reportedItems->count() }} dilapor
            </div>
            <div class="text-secondary" style="font-size:0.78rem;">Klik Laporkan ke Admin jika habis</div>
        </div>
    </div>
@endif

<div class="{{ $user->hasRole(['admin', 'super_admin']) ? 'neu-split-7-5' : '' }}">
    <div style="display:flex;flex-direction:column;gap:14px;">
        <div class="neu-card">
            <div class="flex-between mb-2">
                <h2 style="font-size:1.2rem;margin:0;">Inventori bahan laundry ({{ $items->count() }})</h2>
                <span class="text-muted" style="font-size:0.78rem;">Atur satuan atau jumlah kustom 1-per-1</span>
            </div>
            <div class="neu-table-flat">
                <table class="neu-table">
                    <thead>
                        <tr>
                            <th>Nama bahan &amp; status</th>
                            <th>Jumlah stok</th>
                            <th>Aksi 1-per-1</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            @php
                                $shortage = $item->shortageQty();
                                $stockVal = (int) round($item->stock_qty * $item->unit_cost);
                            @endphp
                            <tr>
                                <td>
                                    <div class="flex-gap" style="gap:6px;">
                                        <strong>{{ $item->name }}</strong>
                                        @if($item->stock_qty <= 0)
                                            <span class="neu-badge neu-badge-rust">Habis</span>
                                        @elseif($item->isLowStock())
                                            <span class="neu-badge neu-badge-rust">Stok Menipis</span>
                                        @else
                                            <span class="neu-badge neu-badge-sage">Aman</span>
                                        @endif
                                        @if($item->isRestockReported())
                                            <span class="neu-badge neu-badge-ochre">Dilaporkan ke Admin</span>
                                        @endif
                                    </div>
                                    <div class="text-muted font-mono mt-1" style="font-size:0.75rem;">
                                        Harga: Rp{{ number_format($item->unit_cost, 0, ',', '.') }}/{{ $item->unit }}
                                        @if($user->hasRole(['admin', 'super_admin']) && $stockVal > 0)
                                            · Nilai: Rp{{ number_format($stockVal, 0, ',', '.') }}
                                        @endif
                                    </div>
                                    @if($item->isRestockReported() && $item->restock_report_note)
                                        <div class="text-secondary mt-1" style="font-size:0.76rem;">
                                            Catatan ({{ $item->restockReporter?->name ?? 'Staf' }}): {{ $item->restock_report_note }}
                                        </div>
                                    @endif
                                </td>
                                <td class="font-mono" style="white-space:nowrap;">
                                    <strong style="font-size:1rem;">{{ $item->formattedQty() }} {{ $item->unit }}</strong>
                                    <div class="text-muted" style="font-size:0.74rem;">
                                        Min: {{ $item->formattedQty($item->min_stock_qty) }} {{ $item->unit }}
                                    </div>
                                    @if($shortage > 0)
                                        <div class="text-rust" style="font-size:0.72rem;font-weight:700;">
                                            Kurang {{ $item->formattedQty($shortage) }} {{ $item->unit }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <div style="display:flex;flex-direction:column;gap:6px;">
                                        <div class="flex-gap" style="gap:5px;">
                                            <form method="POST" action="{{ route('panel.inventory.adjust', $item) }}" style="margin:0;">
                                                @csrf
                                                <input type="hidden" name="delta" value="-1">
                                                <button type="submit" class="neu-btn neu-btn-ghost neu-btn-xs font-mono" {{ $item->stock_qty <= 0 ? 'disabled' : '' }} title="Kurangi 1">-1</button>
                                            </form>
                                            <form method="POST" action="{{ route('panel.inventory.adjust', $item) }}" style="margin:0;">
                                                @csrf
                                                <input type="hidden" name="delta" value="1">
                                                <button type="submit" class="neu-btn neu-btn-ghost neu-btn-xs font-mono" title="Tambah 1">+1</button>
                                            </form>
                                            <form method="POST" action="{{ route('panel.inventory.adjust', $item) }}" style="margin:0;">
                                                @csrf
                                                <input type="hidden" name="delta" value="5">
                                                <button type="submit" class="neu-btn neu-btn-sage neu-btn-xs font-mono" title="Tambah 5">+5</button>
                                            </form>

                                            <form method="POST" action="{{ route('panel.inventory.adjust', $item) }}" class="flex-gap" style="margin:0;gap:4px;">
                                                @csrf
                                                <input type="number" name="amount" step="0.5" min="0.5" max="10000" value="1" class="neu-input font-mono" style="width:62px;min-height:28px;padding:3px 6px;font-size:0.78rem;" aria-label="Jumlah kustom {{ $item->name }}" required>
                                                <button type="submit" name="mode" value="add" class="neu-btn neu-btn-slate neu-btn-xs">Tambah</button>
                                                <button type="submit" name="mode" value="subtract" class="neu-btn neu-btn-ghost neu-btn-xs">Kurangi</button>
                                            </form>
                                        </div>

                                        <div class="flex-gap" style="gap:6px;">
                                            @if(!$user->hasRole(['admin', 'super_admin']))
                                                @if(!$item->isRestockReported())
                                                    <form method="POST" action="{{ route('panel.inventory.report', $item) }}" class="flex-gap" style="margin:0;gap:5px;">
                                                        @csrf
                                                        <input type="text" name="note" class="neu-input" style="min-height:28px;padding:3px 8px;font-size:0.76rem;width:100%;max-width:170px;min-width:110px;" placeholder="Catatan restok (opsional)">
                                                        <button type="submit" class="neu-btn neu-btn-ochre neu-btn-xs">Laporkan ke Admin</button>
                                                    </form>
                                                @else
                                                    <span class="text-muted" style="font-size:0.76rem;">Menunggu restok Admin</span>
                                                @endif
                                            @endif

                                            @if($user->hasRole(['admin', 'super_admin']))
                                                <details style="display:inline-block;">
                                                    <summary class="neu-btn neu-btn-ghost neu-btn-xs" style="list-style:none;cursor:pointer;">Edit</summary>
                                                    <form method="POST" action="{{ route('panel.inventory.update', $item) }}" class="neu-well-sm mt-2" style="width:min(100%, 300px);">
                                                        @csrf @method('PUT')
                                                        <div class="neu-grid-2" style="gap:6px;">
                                                            <div class="neu-field" style="margin-bottom:6px;">
                                                                <label class="neu-label" style="font-size:0.74rem;">Nama</label>
                                                                <input type="text" name="name" value="{{ $item->name }}" class="neu-input" style="min-height:32px;padding:4px 8px;font-size:0.8rem;" required>
                                                            </div>
                                                            <div class="neu-field" style="margin-bottom:6px;">
                                                                <label class="neu-label" style="font-size:0.74rem;">Satuan</label>
                                                                <select name="unit" class="neu-select" style="min-height:32px;padding:4px 8px;font-size:0.8rem;">
                                                                    @foreach(['liter', 'kg', 'pcs', 'pack'] as $u)
                                                                        <option value="{{ $u }}" {{ $item->unit === $u ? 'selected' : '' }}>{{ $u }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="neu-grid-3" style="gap:6px;">
                                                            <div class="neu-field" style="margin-bottom:6px;">
                                                                <label class="neu-label" style="font-size:0.74rem;">Stok</label>
                                                                <input type="number" step="0.5" min="0" name="stock_qty" value="{{ $item->stock_qty }}" class="neu-input font-mono" style="min-height:32px;padding:4px 8px;font-size:0.8rem;" required>
                                                            </div>
                                                            <div class="neu-field" style="margin-bottom:6px;">
                                                                <label class="neu-label" style="font-size:0.74rem;">Min.</label>
                                                                <input type="number" step="0.5" min="0" name="min_stock_qty" value="{{ $item->min_stock_qty }}" class="neu-input font-mono" style="min-height:32px;padding:4px 8px;font-size:0.8rem;" required>
                                                            </div>
                                                            <div class="neu-field" style="margin-bottom:6px;">
                                                                <label class="neu-label" style="font-size:0.74rem;">Harga</label>
                                                                <input type="number" min="0" name="unit_cost" value="{{ $item->unit_cost }}" class="neu-input font-mono" style="min-height:32px;padding:4px 8px;font-size:0.8rem;">
                                                            </div>
                                                        </div>
                                                        <button type="submit" class="neu-btn neu-btn-primary neu-btn-xs">Simpan Perubahan</button>
                                                    </form>
                                                </details>
                                                <form method="POST" action="{{ route('panel.inventory.destroy', $item) }}" data-confirm="Hapus bahan {{ $item->name }}?" style="margin:0;">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="neu-btn neu-btn-danger neu-btn-xs">Hapus</button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-muted" style="text-align:center;">Belum ada daftar bahan di outlet ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($user->hasRole(['admin', 'super_admin']))
                <hr style="border:0;border-top:1px solid var(--border-hairline);margin:14px 0;">
                <strong style="display:block;margin-bottom:8px;font-size:0.9rem;">Tambah bahan baru</strong>
                <form method="POST" action="{{ route('panel.inventory.store') }}">
                    @csrf
                    <div class="neu-grid-2">
                        <div class="neu-field">
                            <label class="neu-label" for="inv-name">Nama bahan</label>
                            <input id="inv-name" type="text" name="name" class="neu-input" placeholder="Pewangi Sakura" required>
                        </div>
                        <div class="neu-field">
                            <label class="neu-label" for="inv-unit">Satuan</label>
                            <select id="inv-unit" name="unit" class="neu-select">
                                <option value="liter">liter</option>
                                <option value="kg">kg</option>
                                <option value="pcs">pcs</option>
                                <option value="pack">pack</option>
                            </select>
                        </div>
                    </div>
                    <div class="neu-grid-3">
                        <div class="neu-field"><label class="neu-label" for="inv-qty">Stok awal</label><input id="inv-qty" type="number" step="0.5" min="0" name="stock_qty" class="neu-input font-mono" value="10" required></div>
                        <div class="neu-field"><label class="neu-label" for="inv-min">Stok min.</label><input id="inv-min" type="number" step="0.5" min="0" name="min_stock_qty" class="neu-input font-mono" value="3" required></div>
                        <div class="neu-field"><label class="neu-label" for="inv-cost">Harga/unit</label><input id="inv-cost" type="number" min="0" name="unit_cost" class="neu-input font-mono" value="15000"></div>
                    </div>
                    <button type="submit" class="neu-btn neu-btn-slate neu-btn-sm">Tambah ke inventori</button>
                </form>
            @endif
        </div>
    </div>

    @if($user->hasRole(['admin', 'super_admin']))
        <div style="display:flex;flex-direction:column;gap:14px;">
            <div class="neu-card">
                <h2 style="font-size:1.2rem;margin-bottom:10px;">Catat pengeluaran operasional</h2>
                <form method="POST" action="{{ route('panel.expenses.store') }}">
                    @csrf
                    <div class="neu-grid-2">
                        <div class="neu-field">
                            <label class="neu-label" for="exp-date">Tanggal</label>
                            <input id="exp-date" type="date" name="expense_date" class="neu-input" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="neu-field">
                            <label class="neu-label" for="exp-cat">Kategori</label>
                            <select id="exp-cat" name="category" class="neu-select">
                                @foreach(\App\Models\OutletExpense::CATEGORIES as $k => $lbl)
                                    <option value="{{ $k }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="neu-field">
                        <label class="neu-label" for="exp-desc">Keterangan pengeluaran</label>
                        <input id="exp-desc" type="text" name="description" class="neu-input" placeholder="Contoh: Beli deterjen 20L" required>
                    </div>
                    <div class="neu-field">
                        <label class="neu-label" for="exp-amt">Nominal (Rp)</label>
                        <input id="exp-amt" type="number" min="500" step="500" name="amount" class="neu-input font-mono" placeholder="150000" required>
                    </div>
                    <button type="submit" class="neu-btn neu-btn-primary" style="width:100%;">Simpan Pengeluaran</button>
                </form>
            </div>

            <div class="neu-card">
                <h2 style="font-size:1.15rem;margin-bottom:10px;">Riwayat pengeluaran</h2>
                @forelse($expenses as $exp)
                    <div class="neu-well-sm mb-2">
                        <div class="flex-between">
                            <div>
                                <div class="flex-gap">
                                    <span class="neu-badge neu-badge-slate">{{ $exp->categoryLabel() }}</span>
                                    <span class="text-muted font-mono" style="font-size:0.76rem;">{{ $exp->expense_date->format('d/m/Y') }}</span>
                                </div>
                                <div style="font-weight:600;font-size:0.86rem;margin-top:3px;">{{ $exp->description }}</div>
                                @if($exp->recorder)
                                    <div class="text-muted" style="font-size:0.74rem;">Dicatat oleh {{ $exp->recorder->name }}</div>
                                @endif
                            </div>
                            <div style="text-align:right;">
                                <strong class="font-mono text-rust" style="display:block;">-Rp{{ number_format($exp->amount, 0, ',', '.') }}</strong>
                                <div class="flex-gap mt-1" style="justify-content:flex-end;gap:4px;">
                                    <details style="display:inline-block;">
                                        <summary class="neu-btn neu-btn-ghost neu-btn-xs" style="list-style:none;cursor:pointer;">Edit</summary>
                                        <form method="POST" action="{{ route('panel.expenses.update', $exp) }}" class="neu-well-sm mt-2" style="text-align:left;width:min(100%, 260px);">
                                            @csrf @method('PUT')
                                            <div class="neu-field" style="margin-bottom:6px;">
                                                <label class="neu-label" style="font-size:0.74rem;">Tanggal</label>
                                                <input type="date" name="expense_date" value="{{ $exp->expense_date->toDateString() }}" class="neu-input" style="min-height:32px;padding:4px 8px;font-size:0.8rem;" required>
                                            </div>
                                            <div class="neu-field" style="margin-bottom:6px;">
                                                <label class="neu-label" style="font-size:0.74rem;">Kategori</label>
                                                <select name="category" class="neu-select" style="min-height:32px;padding:4px 8px;font-size:0.8rem;">
                                                    @foreach(\App\Models\OutletExpense::CATEGORIES as $k => $lbl)
                                                        <option value="{{ $k }}" {{ $exp->category === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="neu-field" style="margin-bottom:6px;">
                                                <label class="neu-label" style="font-size:0.74rem;">Keterangan</label>
                                                <input type="text" name="description" value="{{ $exp->description }}" class="neu-input" style="min-height:32px;padding:4px 8px;font-size:0.8rem;" required>
                                            </div>
                                            <div class="neu-field" style="margin-bottom:6px;">
                                                <label class="neu-label" style="font-size:0.74rem;">Nominal (Rp)</label>
                                                <input type="number" min="500" step="500" name="amount" value="{{ $exp->amount }}" class="neu-input font-mono" style="min-height:32px;padding:4px 8px;font-size:0.8rem;" required>
                                            </div>
                                            <button type="submit" class="neu-btn neu-btn-primary neu-btn-xs">Simpan</button>
                                        </form>
                                    </details>
                                    <form method="POST" action="{{ route('panel.expenses.destroy', $exp) }}" data-confirm="Hapus catatan pengeluaran ini?" style="margin:0;">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="neu-btn neu-btn-danger neu-btn-xs">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="neu-empty-bar">Belum ada pengeluaran operasional tercatat.</div>
                @endforelse

                @if($expenses->hasPages())
                    <div class="mt-2">{{ $expenses->links() }}</div>
                @endif
            </div>
        </div>
    @endif
</div>

@if(!$user->hasRole(['admin', 'super_admin']))
    @include('partials.report-admin-modal')
@endif
@endsection
