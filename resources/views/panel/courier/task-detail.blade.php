@extends('layouts.panel')
@section('title', 'Detail Tugas Kurir ' . $task->order->ticket_code . ' — LaundryKu')

@section('content')
<a href="{{ route('panel.kurir.tugas') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Kembali ke daftar tugas</a>

<div class="neu-grid-2 mt-3">
    <div class="neu-card">
        <div class="flex-between mb-2">
            <h1 class="font-mono" style="font-size:1.65rem;">{{ $task->order->ticket_code }}</h1>
            <span class="neu-badge {{ $task->status === 'completed' ? 'neu-badge-sage' : ($task->status === 'failed' ? 'neu-badge-rust' : 'neu-badge-ochre') }}">
                {{ $task->statusLabel() }}
            </span>
        </div>
        <div class="text-muted mb-1" style="font-size:0.85rem;">{{ $task->typeLabel() }} · {{ $task->scheduled_date->format('d/m/Y') }} ({{ $task->time_range }})</div>
        <h2 style="font-size:1.3rem;">{{ $task->order->customer_name }}</h2>
        <p class="text-secondary">{{ $task->order->pickup_address }}</p>

        @if($task->order->pickup_note)
            <div class="neu-alert neu-alert-warning">
                Patokan: {{ $task->order->pickup_note }}
            </div>
        @endif

        <div class="neu-grid-2 mb-3">
            @if($task->order->pickup_lat && $task->order->pickup_lng)
                <a href="https://www.openstreetmap.org/?mlat={{ $task->order->pickup_lat }}&mlon={{ $task->order->pickup_lng }}#map=16/{{ $task->order->pickup_lat }}/{{ $task->order->pickup_lng }}" target="_blank" rel="noopener noreferrer" class="neu-btn neu-btn-ghost">
                    @include('partials.icon', ['name' => 'map-pin', 'size' => 17]) Buka di peta
                </a>
            @endif
            @php $waNum = preg_replace('/^0/', '62', preg_replace('/\D/', '', $task->order->customer_phone)); @endphp
            <a href="https://wa.me/{{ $waNum }}" target="_blank" rel="noopener noreferrer" class="neu-btn neu-btn-sage">
                @include('partials.icon', ['name' => 'message', 'size' => 17]) WhatsApp
            </a>
        </div>

        @if($task->status === 'assigned')
            <div class="flex-gap">
                <form method="POST" action="{{ route('panel.kurir.tugas.start', $task) }}" style="flex:1;margin:0;">
                    @csrf
                    <button type="submit" class="neu-btn neu-btn-primary" style="width:100%;">Mulai Perjalanan (Menuju Lokasi)</button>
                </form>
                @if($task->courier_id === auth()->id() || auth()->user()->hasRole(['admin', 'super_admin']))
                    <form method="POST" action="{{ route('panel.kurir.tugas.release', $task) }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="neu-btn neu-btn-ghost">Lepas ke Bursa Kurir</button>
                    </form>
                @endif
            </div>
        @endif

        @if($task->proof_photo_path)
            <div class="mt-3">
                <strong>Bukti serah terima tersimpan:</strong>
                <img src="{{ route('secure.file', ['folder' => 'courier_proofs', 'filename' => basename($task->proof_photo_path)]) }}" alt="Bukti serah terima" style="width:100%;border-radius:14px;margin-top:8px;">
            </div>
        @endif
    </div>

    <div class="neu-card">
        <h2 style="font-size:1.35rem;margin-bottom:12px;">
            {{ $task->task_type === 'pickup' ? 'Konfirmasi Penjemputan Cucian' : 'Upload Bukti Serah Terima' }} #{{ $task->order->ticket_code }}
        </h2>

        @if(!in_array($task->status, ['completed', 'failed'], true) && $task->courier_id !== null)
            <form method="POST" action="{{ route('panel.kurir.tugas.complete', $task) }}" enctype="multipart/form-data">
                @csrf
                <div class="neu-field">
                    <label class="neu-label" for="cour-rec">
                        {{ $task->task_type === 'pickup' ? 'Nama pelanggan / yang menyerahkan cucian' : 'Nama penerima cucian' }}
                    </label>
                    <input id="cour-rec" type="text" name="receiver_name" class="neu-input" value="{{ old('receiver_name', $task->order->customer_name) }}" required>
                </div>

                @if($task->task_type === 'delivery')
                    <div class="neu-field">
                        <label class="neu-label" for="cour-cod">Setoran COD diterima (Rp, jika ada)</label>
                        @if($task->order->payment_status !== 'paid')
                            <div class="neu-alert neu-alert-info mb-2" style="padding:8px 12px;font-size:0.82rem;">
                                Sisa tagihan pelanggan: <strong class="font-mono">Rp{{ number_format($task->order->remainingAmount() ?: $task->order->total_amount, 0, ',', '.') }}</strong>
                            </div>
                        @endif
                        <input id="cour-cod" type="number" name="cod_collected_amount" min="0" class="neu-input font-mono" value="{{ old('cod_collected_amount', $task->order->payment_method === 'cod' && $task->order->payment_status !== 'paid' ? ($task->order->remainingAmount() ?: $task->order->total_amount) : 0) }}">
                    </div>
                @else
                    <input type="hidden" name="cod_collected_amount" value="0">
                @endif

                <div class="neu-field">
                    <label class="neu-label" for="cour-note">Catatan serah terima</label>
                    <input id="cour-note" type="text" name="note" class="neu-input" value="{{ old('note') }}" placeholder="Contoh: Diterima langsung oleh pemilik rumah">
                </div>

                <div class="neu-field">
                    <label class="neu-label" for="cour-photo">Foto bukti serah terima (opsional)</label>
                    <input id="cour-photo" type="file" name="proof_photo" accept="image/jpeg,image/png,image/webp" class="neu-input">
                </div>

                <button type="submit" class="neu-btn neu-btn-sage" style="width:100%;">Konfirmasi Selesai</button>
            </form>

            <hr style="border:0;border-top:1px solid var(--border-hairline);margin:18px 0;">

            <form method="POST" action="{{ route('panel.kurir.tugas.fail', $task) }}">
                @csrf
                <div class="neu-field">
                    <label class="neu-label" for="cour-fail">Laporkan kendala / rumah kosong</label>
                    <input id="cour-fail" type="text" name="failure_reason" class="neu-input" placeholder="Contoh: Rumah kosong, perlu reschedule" required>
                </div>
                <button type="submit" class="neu-btn neu-btn-danger neu-btn-sm">Tandai Gagal / Perlu Reschedule</button>
            </form>
        @else
            <div class="neu-well-sm">
                <strong>Tugas sudah berstatus: {{ $task->statusLabel() }}</strong>
                <div class="text-secondary mt-1">Penerima: {{ $task->receiver_name ?? '-' }}</div>
                <div class="text-secondary">Catatan: {{ $task->note ?? '-' }}</div>
                @if($task->cod_collected_amount > 0)
                    <div class="text-sage font-mono mt-1">COD diterima: Rp{{ number_format($task->cod_collected_amount, 0, ',', '.') }}</div>
                @endif
            </div>
        @endif
    </div>
</div>

<div class="neu-card mt-4">
    <div class="flex-between mb-3">
        <div>
            <h2 style="font-size:1.3rem;margin-bottom:2px;">Riwayat tugas selesai hari ini ({{ $todayCompletedTasks->count() }})</h2>
            <p class="text-secondary" style="margin:0;font-size:0.86rem;">Rekap penjemputan dan pengantaran yang sudah Anda konfirmasi hari ini.</p>
        </div>
        <div style="text-align:right;">
            <span class="text-muted" style="font-size:0.78rem;display:block;">Total setoran COD hari ini</span>
            <strong class="font-mono text-sage" style="font-size:1.25rem;">Rp{{ number_format($todayCodTotal, 0, ',', '.') }}</strong>
        </div>
    </div>

    @if($todayCompletedTasks->isEmpty())
        <p class="text-secondary" style="margin:0;">Belum ada tugas yang selesai hari ini.</p>
    @else
        <div style="display:flex;flex-direction:column;gap:10px;">
            @foreach($todayCompletedTasks as $doneTask)
                <a href="{{ route('panel.kurir.tugas.show', $doneTask) }}" class="neu-well-sm flex-between" style="color:inherit;text-decoration:none;">
                    <div>
                        <strong class="font-mono">{{ $doneTask->order?->ticket_code }}</strong> · {{ $doneTask->order?->customer_name }}
                        <div class="text-muted" style="font-size:0.8rem;">
                            {{ $doneTask->typeLabel() }} · Penerima: {{ $doneTask->receiver_name ?? '-' }} · {{ $doneTask->completed_at?->format('H.i') }} WIB
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <span class="neu-badge neu-badge-sage">Selesai</span>
                        @if($doneTask->cod_collected_amount > 0)
                            <div class="font-mono text-sage mt-1" style="font-size:0.82rem;">COD Rp{{ number_format($doneTask->cod_collected_amount, 0, ',', '.') }}</div>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
