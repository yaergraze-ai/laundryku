@extends('layouts.panel')
@section('title', 'Pengaturan Global & Integrasi Real — Superadmin LaundryKu')

@section('content')
<div class="mb-3">
    <h1 style="font-size:clamp(1.65rem, 3vw, 2rem);">Pengaturan global sistem</h1>
    <p class="text-secondary" style="margin:4px 0 0;">Batas diskon, kecepatan kurir, tarif jarak, kebijakan usaha, serta status integrasi SMTP, Google OAuth, dan Midtrans.</p>
</div>

<div class="neu-split-7-5">
    <div class="neu-card">
        <h2 style="font-size:1.35rem;margin-bottom:14px;">Kebijakan &amp; Tarif Global</h2>
        <form method="POST" action="{{ route('panel.superadmin.settings.update') }}">
            @csrf
            <div class="neu-grid-2">
                <div class="neu-field">
                    <label class="neu-label" for="gs-bname">Nama usaha</label>
                    <input id="gs-bname" type="text" name="business_name" class="neu-input" value="{{ $settings['business_name'] ?? 'LaundryKu' }}" required>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="gs-quota">Kuota default per slot</label>
                    <input id="gs-quota" type="number" name="default_slot_quota" class="neu-input font-mono" value="{{ $settings['default_slot_quota'] ?? 5 }}" required>
                </div>
            </div>

            <div class="neu-field">
                <label class="neu-label" for="gs-footer">Ringkasan layanan di footer</label>
                <input id="gs-footer" type="text" name="footer_summary" class="neu-input" value="{{ $settings['footer_summary'] ?? '' }}" required>
            </div>

            <div class="neu-grid-4">
                <div class="neu-field"><label class="neu-label" for="gs-spd">Kurir (km/j)</label><input id="gs-spd" type="number" name="courier_speed_kmh" class="neu-input font-mono" value="{{ $settings['courier_speed_kmh'] ?? 25 }}" required></div>
                <div class="neu-field"><label class="neu-label" for="gs-eta">Buffer ETA (mnt)</label><input id="gs-eta" type="number" name="eta_buffer_minutes" class="neu-input font-mono" value="{{ $settings['eta_buffer_minutes'] ?? 5 }}" required></div>
                <div class="neu-field"><label class="neu-label" for="gs-disc">Maks. diskon (%)</label><input id="gs-disc" type="number" name="max_discount_percent" class="neu-input font-mono" value="{{ $settings['max_discount_percent'] ?? 30 }}" required></div>
                <div class="neu-field"><label class="neu-label" for="gs-pts">Maks. poin (%)</label><input id="gs-pts" type="number" name="max_points_percent" class="neu-input font-mono" value="{{ $settings['max_points_percent'] ?? 50 }}" required></div>
            </div>

            <div class="neu-grid-3">
                <div class="neu-field"><label class="neu-label" for="gs-dp">Batas wajib DP baru (Rp)</label><input id="gs-dp" type="number" name="new_member_dp_threshold" class="neu-input font-mono" value="{{ $settings['new_member_dp_threshold'] ?? 150000 }}" required></div>
                <div class="neu-field"><label class="neu-label" for="gs-frmin">Min. gratis ongkir (Rp)</label><input id="gs-frmin" type="number" name="free_shipping_min_spend" class="neu-input font-mono" value="{{ $settings['free_shipping_min_spend'] ?? 75000 }}" required></div>
                <div class="neu-field"><label class="neu-label" for="gs-frkm">Jarak gratis ongkir (km)</label><input id="gs-frkm" type="number" name="free_shipping_max_km" class="neu-input font-mono" value="{{ $settings['free_shipping_max_km'] ?? 5 }}" required></div>
            </div>

            <div class="neu-grid-3">
                <div class="neu-field"><label class="neu-label" for="gs-t2">Ongkir 0-2 km (Rp)</label><input id="gs-t2" type="number" name="shipping_tier_2km" class="neu-input font-mono" value="{{ $settings['shipping_tier_2km'] ?? 3000 }}" required></div>
                <div class="neu-field"><label class="neu-label" for="gs-t5">Ongkir 2-5 km (Rp)</label><input id="gs-t5" type="number" name="shipping_tier_5km" class="neu-input font-mono" value="{{ $settings['shipping_tier_5km'] ?? 7000 }}" required></div>
                <div class="neu-field"><label class="neu-label" for="gs-t8">Ongkir 5-8 km (Rp)</label><input id="gs-t8" type="number" name="shipping_tier_8km" class="neu-input font-mono" value="{{ $settings['shipping_tier_8km'] ?? 12000 }}" required></div>
            </div>

            <div class="neu-field">
                <label class="neu-label" for="gs-pol">Kebijakan ganti rugi (tampil di FAQ)</label>
                <textarea id="gs-pol" name="compensation_policy" class="neu-textarea" required>{{ $settings['compensation_policy'] ?? '' }}</textarea>
            </div>

            <button type="submit" class="neu-btn neu-btn-primary">Simpan pengaturan</button>
        </form>
    </div>

    <div style="display:flex;flex-direction:column;gap:20px;">
        <div class="neu-card">
            <div class="flex-between mb-2">
                <h2 style="font-size:1.3rem;">Status Integrasi Real</h2>
                <span class="neu-badge neu-badge-slate">Status Layanan</span>
            </div>

            <div class="neu-row-list mb-3">
                <div class="neu-row-item">
                    <div>
                        <strong>SMTP Email OTP</strong>
                        <div class="text-muted font-mono" style="font-size:0.76rem;">{{ config('mail.mailers.smtp.host') }}:{{ config('mail.mailers.smtp.port') }}</div>
                    </div>
                    <span class="neu-badge {{ $smtpConfigured ? 'neu-badge-sage' : 'neu-badge-rust' }}">
                        {{ $smtpConfigured ? 'Siap' : 'Belum Diisi (.env)' }}
                    </span>
                </div>

                <div class="neu-row-item">
                    <div>
                        <strong>Google OAuth 2.0</strong>
                        <div class="text-muted font-mono" style="font-size:0.76rem;">{{ config('services.google.redirect') }}</div>
                    </div>
                    <span class="neu-badge {{ $googleConfigured ? 'neu-badge-sage' : 'neu-badge-rust' }}">
                        {{ $googleConfigured ? 'Siap' : 'Belum Diisi (.env)' }}
                    </span>
                </div>

                <div class="neu-row-item">
                    <div>
                        <strong>Midtrans Core API v2</strong>
                        <div class="text-muted font-mono" style="font-size:0.76rem;">{{ config('services.midtrans.is_production') ? 'Production' : 'Sandbox' }} · /api/midtrans/notification</div>
                    </div>
                    <span class="neu-badge {{ $midtransConfigured ? 'neu-badge-sage' : 'neu-badge-rust' }}">
                        {{ $midtransConfigured ? 'Siap' : 'Belum Diisi (.env)' }}
                    </span>
                </div>

                <div class="neu-row-item">
                    <div>
                        <strong>Socket.IO Server</strong>
                        <div class="text-muted font-mono" style="font-size:0.76rem;">{{ $socketStatus['url'] }}</div>
                    </div>
                    <span class="neu-badge {{ $socketStatus['online'] ? 'neu-badge-sage' : 'neu-badge-ochre' }}">
                        {{ $socketStatus['online'] ? 'Online' : 'Offline' }}
                    </span>
                </div>

                <div class="neu-row-item">
                    <div>
                        <strong>Rust Pricing &amp; Geo Engine</strong>
                        <div class="text-muted font-mono" style="font-size:0.76rem;">{{ $rustStatus['url'] }} ({{ $rustStatus['mode'] }})</div>
                    </div>
                    <span class="neu-badge {{ $rustStatus['online'] ? 'neu-badge-sage' : 'neu-badge-slate' }}">
                        {{ $rustStatus['online'] ? 'Rust Native' : 'PHP Fallback' }}
                    </span>
                </div>

                <div class="neu-row-item">
                    <div>
                        <strong>WhatsApp Gateway API</strong>
                        <div class="text-muted font-mono" style="font-size:0.76rem;">{{ config('services.whatsapp.api_url') }}</div>
                    </div>
                    <span class="neu-badge {{ $whatsappConfigured && $whatsappEnabled ? 'neu-badge-sage' : 'neu-badge-rust' }}">
                        {{ $whatsappConfigured ? ($whatsappEnabled ? 'Aktif' : 'Token Ada (Off)') : 'Belum Diisi (.env)' }}
                    </span>
                </div>
            </div>

            <div class="neu-well-sm mb-3" style="font-size:0.8rem;overflow-x:auto;">
                <strong>Panduan isi di file <code>.env</code>:</strong>
                <pre class="font-mono" style="white-space:pre-wrap;word-break:break-all;margin:8px 0 0;font-size:0.74rem;color:var(--ink-secondary);">MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=emailanda@gmail.com
MAIL_PASSWORD=app-password-16-digit
MAIL_ENCRYPTION=tls

GOOGLE_CLIENT_ID=xxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=GOCSPX-xxx
GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/auth/google/callback

MIDTRANS_SERVER_KEY=SB-Mid-server-xxx
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxx
MIDTRANS_IS_PRODUCTION=false

WHATSAPP_ENABLED=true
WHATSAPP_API_URL=https://api.fonnte.com/send
WHATSAPP_API_TOKEN=token-gateway-anda</pre>
            </div>

            <form method="POST" action="{{ route('panel.superadmin.settings.test-smtp') }}" class="mb-3">
                @csrf
                <div class="neu-field">
                    <label class="neu-label" for="smtp-test-email">Uji kirim email SMTP real</label>
                    <input id="smtp-test-email" type="email" name="test_email" class="neu-input" placeholder="tujuan@gmail.com" required>
                </div>
                <button type="submit" class="neu-btn neu-btn-slate" style="width:100%;">Kirim Email Tes SMTP Real</button>
            </form>

            <form method="POST" action="{{ route('panel.superadmin.settings.test-wa') }}">
                @csrf
                <div class="neu-field">
                    <label class="neu-label" for="wa-test-phone">Uji kirim pesan WhatsApp Gateway real</label>
                    <input id="wa-test-phone" type="text" name="test_phone" class="neu-input font-mono" placeholder="081234567890" required>
                </div>
                <button type="submit" class="neu-btn neu-btn-sage" style="width:100%;">Kirim Pesan Tes WhatsApp</button>
            </form>
        </div>
    </div>
</div>
@endsection
