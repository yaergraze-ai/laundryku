<?php

namespace App\Http\Controllers\Panel\Superadmin;

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Controller;
use App\Models\GlobalSetting;
use App\Services\AuditLogService;
use App\Services\MidtransCoreService;
use App\Services\OtpService;
use App\Services\RealtimeBroadcaster;
use App\Services\RustEngineClient;
use App\Services\WhatsAppGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class GlobalSettingController extends Controller
{
    public function __construct(
        private readonly OtpService $otpService,
        private readonly AuditLogService $auditLog,
        private readonly MidtransCoreService $midtrans,
        private readonly RealtimeBroadcaster $realtime,
        private readonly RustEngineClient $rustEngine,
        private readonly WhatsAppGatewayService $waGateway,
    ) {
    }

    public function index()
    {
        $settings = GlobalSetting::allSettings();
        $smtpConfigured = $this->otpService->isSmtpConfigured();
        $googleConfigured = GoogleAuthController::isConfigured();
        $midtransConfigured = $this->midtrans->isConfigured();
        $socketStatus = $this->realtime->healthStatus();
        $rustStatus = $this->rustEngine->healthStatus();
        $whatsappConfigured = $this->waGateway->isConfigured();
        $whatsappEnabled = $this->waGateway->isEnabled();

        return view('panel.superadmin.settings', compact(
            'settings',
            'smtpConfigured',
            'googleConfigured',
            'midtransConfigured',
            'socketStatus',
            'rustStatus',
            'whatsappConfigured',
            'whatsappEnabled'
        ));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:80'],
            'default_slot_quota' => ['required', 'integer', 'min:1', 'max:50'],
            'footer_summary' => ['required', 'string', 'max:255'],
            'courier_speed_kmh' => ['required', 'integer', 'min:5', 'max:120'],
            'eta_buffer_minutes' => ['required', 'integer', 'min:0', 'max:60'],
            'max_discount_percent' => ['required', 'integer', 'min:0', 'max:80'],
            'max_points_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'new_member_dp_threshold' => ['required', 'integer', 'min:0'],
            'free_shipping_min_spend' => ['required', 'integer', 'min:0'],
            'free_shipping_max_km' => ['required', 'numeric', 'min:0', 'max:30'],
            'shipping_tier_2km' => ['required', 'integer', 'min:0'],
            'shipping_tier_5km' => ['required', 'integer', 'min:0'],
            'shipping_tier_8km' => ['required', 'integer', 'min:0'],
            'compensation_policy' => ['required', 'string', 'max:1000'],
        ]);

        foreach ($validated as $key => $value) {
            GlobalSetting::setValue($key, $value);
        }

        $this->auditLog->record('global_settings_updated', 'GlobalSetting', 1, newValues: $validated, actor: $request->user(), request: $request);

        return back()->with('success', 'Pengaturan global sistem berhasil disimpan.');
    }

    public function testSmtp(Request $request)
    {
        $validated = $request->validate([
            'test_email' => ['required', 'email:rfc', 'max:160'],
        ]);

        if (! $this->otpService->isSmtpConfigured()) {
            return back()->withErrors([
                'smtp_test' => 'Kredensial SMTP belum lengkap di file .env (MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD masih kosong atau default).',
            ]);
        }

        try {
            Mail::raw(
                "Halo,\n\nIni adalah email uji coba koneksi SMTP real dari LaundryKu.\nWaktu server: " . now()->format('d M Y H:i:s T'),
                function ($message) use ($validated) {
                    $message->to($validated['test_email'])
                        ->subject('[LaundryKu] Uji Koneksi SMTP Real Berhasil');
                }
            );
        } catch (\Throwable $e) {
            return back()->withErrors([
                'smtp_test' => 'Pengiriman SMTP gagal: ' . $e->getMessage(),
            ]);
        }

        $this->auditLog->record('smtp_test_sent', 'GlobalSetting', 1, newValues: ['to' => $validated['test_email']], actor: $request->user(), request: $request);

        return back()->with('success', "Email tes SMTP real berhasil dikirim ke {$validated['test_email']}!");
    }

    public function testWhatsApp(Request $request)
    {
        $validated = $request->validate([
            'test_phone' => ['required', 'string', 'min:9', 'max:25'],
        ]);

        $res = $this->waGateway->send(
            $validated['test_phone'],
            '[LaundryKu] Uji koneksi WhatsApp Gateway berhasil pada ' . now()->format('d/m/Y H.i') . ' WIB.'
        );

        if (! ($res['sent'] ?? false)) {
            return back()->withErrors([
                'wa_test' => $res['reason'] ?? 'Pengiriman WhatsApp gagal.',
            ]);
        }

        $this->auditLog->record('whatsapp_test_sent', 'GlobalSetting', 1, newValues: ['to' => $res['target']], actor: $request->user(), request: $request);

        return back()->with('success', "Pesan tes WhatsApp real berhasil dikirim ke {$res['target']}!");
    }
}
