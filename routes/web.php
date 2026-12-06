<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\OtpVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Member\AddressController;
use App\Http\Controllers\Member\ChatController as MemberChatController;
use App\Http\Controllers\Member\ComplaintController;
use App\Http\Controllers\Member\DashboardController as MemberDashboardController;
use App\Http\Controllers\Member\NotificationController as MemberNotificationController;
use App\Http\Controllers\Member\OrderController as MemberOrderController;
use App\Http\Controllers\Member\OrderWizardController;
use App\Http\Controllers\Member\PaymentController;
use App\Http\Controllers\Member\PointController;
use App\Http\Controllers\Member\ProfileController;
use App\Http\Controllers\Member\ReviewController;
use App\Http\Controllers\Panel\AdminDashboardController;
use App\Http\Controllers\Panel\AuditLogController;
use App\Http\Controllers\Panel\AutoPromoController;
use App\Http\Controllers\Panel\CashRecapController;
use App\Http\Controllers\Panel\ChatManagementController;
use App\Http\Controllers\Panel\ComplaintManagementController;
use App\Http\Controllers\Panel\CourierTaskController;
use App\Http\Controllers\Panel\EmployeeController;
use App\Http\Controllers\Panel\ExpenseInventoryController;
use App\Http\Controllers\Panel\HandoverController;
use App\Http\Controllers\Panel\KanbanController;
use App\Http\Controllers\Panel\LabelController;
use App\Http\Controllers\Panel\MemberLevelController;
use App\Http\Controllers\Panel\OrderManagementController;
use App\Http\Controllers\Panel\PanelApiController;
use App\Http\Controllers\Panel\PanelNotificationController;
use App\Http\Controllers\Panel\ProfileController as PanelProfileController;
use App\Http\Controllers\Panel\QrScannerController;
use App\Http\Controllers\Panel\ReportController;
use App\Http\Controllers\Panel\ReviewModerationController;
use App\Http\Controllers\Panel\ServiceController;
use App\Http\Controllers\Panel\StaffWorkspaceController;
use App\Http\Controllers\Panel\Superadmin\AccountController as SuperadminAccountController;
use App\Http\Controllers\Panel\Superadmin\CombinedReportController;
use App\Http\Controllers\Panel\Superadmin\ComplaintMonitoringController;
use App\Http\Controllers\Panel\Superadmin\GlobalSettingController;
use App\Http\Controllers\Panel\Superadmin\OutletController as SuperadminOutletController;
use App\Http\Controllers\Panel\TimeSlotController;
use App\Http\Controllers\Panel\VoucherController;
use App\Http\Controllers\Panel\WalkInController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\SecureFileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes (Pre-login Portal)
|--------------------------------------------------------------------------
*/
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/layanan', [PublicController::class, 'services'])->name('public.services');
Route::get('/area-layanan', [PublicController::class, 'serviceArea'])->name('public.area');
Route::get('/cek-status', [PublicController::class, 'trackOrder'])->middleware('throttle:30,1')->name('public.track');
Route::get('/ulasan', [PublicController::class, 'reviews'])->name('public.reviews');
Route::get('/faq', [PublicController::class, 'faq'])->name('public.faq');

// Public AJAX endpoints (CSRF protected on POST)
Route::post('/api/estimasi-harga', [PublicController::class, 'estimatePrice'])->middleware('throttle:40,1')->name('api.estimate');
Route::get('/api/geocode', [PublicController::class, 'geocode'])->middleware('throttle:30,1')->name('api.geocode');
Route::get('/api/reverse-geocode', [PublicController::class, 'reverseGeocode'])->middleware('throttle:40,1')->name('api.reverse-geocode');
Route::post('/api/cek-ongkir', [PublicController::class, 'checkShipping'])->middleware('throttle:40,1')->name('api.shipping');

/*
|--------------------------------------------------------------------------
| Authentication, Real Email OTP, TOTP & Real Google OAuth Routes
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showMemberLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'memberLogin'])->middleware('throttle:20,1')->name('login.post');

    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:12,1')->name('register.post');

    Route::get('/panel/masuk', [AuthController::class, 'showPanelLogin'])->name('panel.login');
    Route::post('/panel/masuk', [AuthController::class, 'panelLogin'])->middleware('throttle:20,1')->name('panel.login.post');

    Route::get('/lupa-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetController::class, 'sendResetOtp'])->middleware('throttle:10,1')->name('password.email');
    Route::get('/reset-password', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.update');

    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
});

Route::get('/verifikasi-otp', [OtpVerificationController::class, 'show'])->name('otp.show');
Route::post('/verifikasi-otp', [OtpVerificationController::class, 'verify'])->middleware('throttle:15,1')->name('otp.verify');
Route::post('/verifikasi-otp/kirim-ulang', [OtpVerificationController::class, 'resend'])->middleware('throttle:6,1')->name('otp.resend');

Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| Authorized Private File Serving (Anti-IDOR / Anti-Traversal)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->get('/file-aman/{folder}/{filename}', [SecureFileController::class, 'show'])
    ->where(['folder' => '[a-z_]+', 'filename' => '[A-Za-z0-9\-_.]+'])
    ->name('secure.file');

/*
|--------------------------------------------------------------------------
| Member Portal (/member/*)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:member'])->prefix('member')->name('member.')->group(function () {
    Route::get('/', [MemberDashboardController::class, 'index'])->name('dashboard');

    Route::get('/pesan', [OrderWizardController::class, 'create'])->name('wizard');
    Route::get('/pesan/slots', [OrderWizardController::class, 'slots'])->name('wizard.slots');
    Route::post('/pesan/preview', [OrderWizardController::class, 'preview'])->name('wizard.preview');
    Route::post('/pesan', [OrderWizardController::class, 'store'])->name('wizard.store');

    Route::get('/pesanan', [MemberOrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order}', [MemberOrderController::class, 'show'])->name('orders.show');
    Route::get('/pesanan/{order}/konfirmasi-berat', [MemberOrderController::class, 'weightConfirm'])->name('orders.weight-confirm');
    Route::post('/pesanan/{order}/setujui-berat', [MemberOrderController::class, 'approveWeight'])->name('orders.approve-weight');
    Route::post('/pesanan/{order}/pesan-ulang', [MemberOrderController::class, 'reorder'])->name('orders.reorder');
    Route::post('/pesanan/{order}/batalkan', [MemberOrderController::class, 'cancel'])->name('orders.cancel');
    Route::get('/pesanan/{order}/struk-pdf', [MemberOrderController::class, 'downloadPdf'])->name('orders.pdf');

    Route::get('/pesanan/{order}/bayar', [PaymentController::class, 'show'])->name('orders.pay');
    Route::post('/pesanan/{order}/bayar/midtrans', [PaymentController::class, 'chargeMidtrans'])->name('orders.pay.midtrans');
    Route::post('/pesanan/{order}/bayar/cek-status', [PaymentController::class, 'checkMidtransStatus'])->name('orders.pay.status');
    Route::post('/pesanan/{order}/bayar', [PaymentController::class, 'store'])->name('orders.pay.store');

    Route::get('/ulasan', [ReviewController::class, 'index'])->name('reviews.index');
    Route::get('/pesanan/{order}/ulasan', [ReviewController::class, 'create'])->name('orders.review');
    Route::post('/pesanan/{order}/ulasan', [ReviewController::class, 'store'])->name('orders.review.store');

    Route::get('/komplain', [ComplaintController::class, 'index'])->name('complaints.index');
    Route::post('/komplain/{complaint}/balas', [ComplaintController::class, 'reply'])->name('complaints.reply');
    Route::get('/pesanan/{order}/komplain', [ComplaintController::class, 'create'])->name('orders.complaint');
    Route::post('/pesanan/{order}/komplain', [ComplaintController::class, 'store'])->name('orders.complaint.store');

    Route::get('/poin', [PointController::class, 'index'])->name('points');

    Route::get('/alamat', [AddressController::class, 'index'])->name('addresses');
    Route::post('/alamat', [AddressController::class, 'store'])->name('addresses.store');
    Route::put('/alamat/{address}', [AddressController::class, 'update'])->name('addresses.update');
    Route::post('/alamat/{address}/utama', [AddressController::class, 'setPrimary'])->name('addresses.primary');
    Route::delete('/alamat/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');

    Route::get('/profil', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/preferensi', [ProfileController::class, 'updatePreferences'])->name('profile.preferences');
    Route::post('/profil/2fa/email', [ProfileController::class, 'enableEmailOtp'])->name('profile.2fa.email');
    Route::post('/profil/2fa/totp', [ProfileController::class, 'enableTotp'])->name('profile.2fa.totp');
    Route::post('/profil/2fa/nonaktifkan', [ProfileController::class, 'disableTwoFactor'])->name('profile.2fa.disable');
    Route::post('/profil/keluar-perangkat-lain', [ProfileController::class, 'logoutOtherSessions'])->name('profile.logout-others');

    Route::get('/notifikasi', [MemberNotificationController::class, 'index'])->name('notifications');
    Route::post('/notifikasi/baca-semua', [MemberNotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('/notifikasi/{notification}', [MemberNotificationController::class, 'read'])->name('notifications.read');

    Route::get('/chat', [MemberChatController::class, 'index'])->name('chat');
    Route::get('/pesanan/{order}/chat', [MemberChatController::class, 'startFromOrder'])->name('orders.chat');
    Route::get('/api/chat/conversations', [MemberChatController::class, 'apiList'])->name('api.chat.list');
    Route::post('/api/chat/conversations', [MemberChatController::class, 'apiStart'])->name('api.chat.start');
    Route::get('/api/chat/conversations/{conversation}', [MemberChatController::class, 'apiShow'])->name('api.chat.show');
    Route::post('/api/chat/conversations/{conversation}/messages', [MemberChatController::class, 'apiSendMessage'])->name('api.chat.send');
});

/*
|--------------------------------------------------------------------------
| Operational Panel (/panel/*) — Staff, Courier, Admin, Superadmin
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:staff,courier,admin,super_admin'])->prefix('panel')->name('panel.')->group(function () {
    Route::get('/notifikasi', [PanelNotificationController::class, 'index'])->name('notifications');
    Route::post('/notifikasi/baca-semua', [PanelNotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('/notifikasi/{notification}', [PanelNotificationController::class, 'read'])->name('notifications.read');

    Route::get('/profil', [PanelProfileController::class, 'show'])->name('profile');
    Route::put('/profil', [PanelProfileController::class, 'update'])->name('profile.update');
    Route::post('/profil/2fa/email', [PanelProfileController::class, 'enableEmailOtp'])->name('profile.2fa.email');
    Route::post('/profil/2fa/totp', [PanelProfileController::class, 'enableTotp'])->name('profile.2fa.totp');
    Route::post('/profil/2fa/nonaktifkan', [PanelProfileController::class, 'disableTwoFactor'])->name('profile.2fa.disable');
    Route::post('/profil/keluar-perangkat-lain', [PanelProfileController::class, 'logoutOtherSessions'])->name('profile.logout-others');

    Route::get('/scan-qr', [QrScannerController::class, 'index'])->name('scan');
    Route::get('/api/scan/{ticket}', [QrScannerController::class, 'lookup'])->name('api.scan');
    Route::post('/laporkan-admin', [ExpenseInventoryController::class, 'reportIssueToAdmin'])->name('report-admin');

    // Courier + Admin + Superadmin tasks
    Route::middleware('role:courier,admin,super_admin')->group(function () {
        Route::get('/api/kurir/tugas', [CourierTaskController::class, 'apiTasks'])->name('api.kurir.tugas');
        Route::post('/kurir/ketersediaan', [CourierTaskController::class, 'toggleAvailability'])->name('kurir.availability');
        Route::get('/kurir/setoran-cod', [CourierTaskController::class, 'codRecap'])->name('kurir.cod');

        Route::get('/kurir/tugas', [CourierTaskController::class, 'index'])->name('kurir.tugas');
        Route::get('/kurir/tugas/{task}', [CourierTaskController::class, 'show'])->name('kurir.tugas.show');
        Route::post('/kurir/tugas/{task}/ambil', [CourierTaskController::class, 'claim'])->name('kurir.tugas.claim');
        Route::post('/kurir/tugas/{task}/lepas', [CourierTaskController::class, 'release'])->name('kurir.tugas.release');
        Route::post('/kurir/tugas/{task}/mulai', [CourierTaskController::class, 'start'])->name('kurir.tugas.start');
        Route::post('/kurir/tugas/{task}/selesai', [CourierTaskController::class, 'complete'])->name('kurir.tugas.complete');
        Route::post('/kurir/tugas/{task}/gagal', [CourierTaskController::class, 'fail'])->name('kurir.tugas.fail');
    });

    // Staff + Admin + Superadmin outlet operations
    Route::middleware('role:staff,admin,super_admin')->group(function () {
        Route::get('/staf/ringkasan', [StaffWorkspaceController::class, 'index'])->name('staff.overview');
        Route::post('/staf/pesanan/{order}/catatan', [StaffWorkspaceController::class, 'updateNote'])->name('staff.orders.note');

        Route::get('/api/kanban', [PanelApiController::class, 'kanban'])->name('api.kanban');
        Route::post('/api/kanban/{order}/move', [PanelApiController::class, 'moveKanban'])->name('api.kanban.move');
        Route::get('/api/orders', [PanelApiController::class, 'orders'])->name('api.orders');

        Route::get('/kanban', [KanbanController::class, 'index'])->name('kanban');
        Route::post('/kanban/{order}/pindah', [KanbanController::class, 'transition'])->name('kanban.transition');
        Route::post('/kanban/{order}/timbang', [KanbanController::class, 'weigh'])->name('kanban.weigh');

        Route::get('/terima-cucian', [WalkInController::class, 'create'])->name('walkin');
        Route::get('/terima-cucian/cari-member', [WalkInController::class, 'searchMembers'])->name('walkin.members');
        Route::post('/terima-cucian', [WalkInController::class, 'store'])->name('walkin.store');

        Route::get('/label/{order}', [LabelController::class, 'show'])->name('label');

        Route::get('/serah-terima', [HandoverController::class, 'index'])->name('handover');
        Route::post('/serah-terima/verifikasi/{payment}', [HandoverController::class, 'verifyPayment'])->name('handover.verify');
        Route::post('/serah-terima/tunai/{order}', [HandoverController::class, 'settleCash'])->name('handover.cash');
        Route::post('/serah-terima/selesai/{order}', [HandoverController::class, 'completeHandover'])->name('handover.complete');

        Route::get('/rekap-kas', [CashRecapController::class, 'index'])->name('cash-recap');
        Route::get('/pengeluaran-stok', [ExpenseInventoryController::class, 'index'])->name('expenses');
        Route::post('/inventori/{item}/stok', [ExpenseInventoryController::class, 'adjustStock'])->name('inventory.adjust');
        Route::post('/inventori/{item}/laporkan', [ExpenseInventoryController::class, 'reportLowStock'])->name('inventory.report');

        Route::get('/chat', [ChatManagementController::class, 'index'])->name('chat');
        Route::get('/api/chat/conversations', [ChatManagementController::class, 'apiList'])->name('api.chat.list');
        Route::get('/api/chat/conversations/{conversation}', [ChatManagementController::class, 'apiShow'])->name('api.chat.show');
        Route::post('/api/chat/conversations/{conversation}/messages', [ChatManagementController::class, 'apiSendMessage'])->name('api.chat.send');
        Route::post('/api/chat/conversations/{conversation}/status', [ChatManagementController::class, 'apiUpdateStatus'])->name('api.chat.status');
        Route::delete('/api/chat/messages/{message}', [ChatManagementController::class, 'apiDeleteMessage'])->name('api.chat.delete-message');
    });

    // Admin Outlet + Superadmin management
    Route::middleware('role:admin,super_admin')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::post('/pengeluaran', [ExpenseInventoryController::class, 'storeExpense'])->name('expenses.store');
        Route::put('/pengeluaran/{expense}', [ExpenseInventoryController::class, 'updateExpense'])->name('expenses.update');
        Route::delete('/pengeluaran/{expense}', [ExpenseInventoryController::class, 'destroyExpense'])->name('expenses.destroy');
        Route::post('/inventori', [ExpenseInventoryController::class, 'storeItem'])->name('inventory.store');
        Route::put('/inventori/{item}', [ExpenseInventoryController::class, 'updateItem'])->name('inventory.update');
        Route::post('/inventori/{item}/selesai-lapor', [ExpenseInventoryController::class, 'resolveRestockReport'])->name('inventory.resolve-report');
        Route::delete('/inventori/{item}', [ExpenseInventoryController::class, 'destroyItem'])->name('inventory.destroy');
        Route::delete('/api/chat/conversations/{conversation}', [ChatManagementController::class, 'apiDeleteConversation'])->name('api.chat.delete-conversation');
        Route::get('/komplain/{complaint}/chat', [ChatManagementController::class, 'openFromComplaint'])->name('complaints.chat');

        Route::get('/pesanan', [OrderManagementController::class, 'index'])->name('orders');
        Route::post('/pesanan/{order}/tugaskan-kurir', [OrderManagementController::class, 'assignCourier'])->name('orders.assign-courier');
        Route::post('/pesanan/tugas-kurir/{task}/jadwalkan-ulang', [OrderManagementController::class, 'rescheduleTask'])->name('orders.reschedule-task');
        Route::post('/pesanan/{order}/batalkan', [OrderManagementController::class, 'cancel'])->name('orders.cancel');

        Route::get('/layanan', [ServiceController::class, 'index'])->name('services');
        Route::post('/layanan', [ServiceController::class, 'storeService'])->name('services.store');
        Route::put('/layanan/{service}', [ServiceController::class, 'updateService'])->name('services.update');
        Route::post('/addon', [ServiceController::class, 'storeAddon'])->name('addons.store');
        Route::post('/addon/{addon}/toggle', [ServiceController::class, 'toggleAddon'])->name('addons.toggle');

        Route::get('/voucher', [VoucherController::class, 'index'])->name('vouchers');
        Route::post('/voucher', [VoucherController::class, 'store'])->name('vouchers.store');
        Route::post('/voucher/{voucher}/toggle', [VoucherController::class, 'toggle'])->name('vouchers.toggle');

        Route::get('/promo-otomatis', [AutoPromoController::class, 'index'])->name('auto-promos');
        Route::post('/promo-otomatis', [AutoPromoController::class, 'store'])->name('auto-promos.store');
        Route::post('/promo-otomatis/{promo}/toggle', [AutoPromoController::class, 'toggle'])->name('auto-promos.toggle');

        Route::get('/member-level', [MemberLevelController::class, 'index'])->name('member-levels');
        Route::middleware('role:super_admin')->put('/member-level/{level}', [MemberLevelController::class, 'updateLevel'])->name('member-levels.update');
        Route::post('/member-level/{member}/poin', [MemberLevelController::class, 'adjustPoints'])->name('member-levels.points');

        Route::get('/pegawai', [EmployeeController::class, 'index'])->name('employees');
        Route::post('/pegawai', [EmployeeController::class, 'store'])->name('employees.store');
        Route::post('/pegawai/{user}/toggle', [EmployeeController::class, 'toggleActive'])->name('employees.toggle');

        Route::get('/slot', [TimeSlotController::class, 'index'])->name('slots');
        Route::post('/slot/buat-7-hari', [TimeSlotController::class, 'generate7Days'])->name('slots.generate');
        Route::put('/slot/{slot}', [TimeSlotController::class, 'update'])->name('slots.update');

        Route::get('/laporan', [ReportController::class, 'index'])->name('reports');
        Route::get('/laporan/csv', [ReportController::class, 'exportCsv'])->name('reports.csv');
        Route::get('/laporan/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');

        Route::get('/ulasan', [ReviewModerationController::class, 'index'])->name('reviews');
        Route::post('/ulasan/{review}/balas', [ReviewModerationController::class, 'reply'])->name('reviews.reply');
        Route::post('/ulasan/{review}/visibilitas', [ReviewModerationController::class, 'togglePublish'])->name('reviews.toggle');

        Route::get('/komplain', [ComplaintManagementController::class, 'index'])->name('complaints');
        Route::post('/komplain/{complaint}/tindak', [ComplaintManagementController::class, 'resolve'])->name('complaints.resolve');

        Route::get('/log-audit', [AuditLogController::class, 'index'])->name('audit-logs');
    });

    // Superadmin Only
    Route::middleware('role:super_admin')->prefix('superadmin')->name('superadmin.')->group(function () {
        Route::get('/outlet', [SuperadminOutletController::class, 'index'])->name('outlets');
        Route::post('/outlet', [SuperadminOutletController::class, 'store'])->name('outlets.store');
        Route::put('/outlet/{outlet}', [SuperadminOutletController::class, 'update'])->name('outlets.update');

        Route::get('/akun', [SuperadminAccountController::class, 'index'])->name('accounts');
        Route::post('/akun', [SuperadminAccountController::class, 'storeAdmin'])->name('accounts.store');
        Route::post('/akun/{user}/toggle', [SuperadminAccountController::class, 'toggleActive'])->name('accounts.toggle');
        Route::post('/akun/{user}/unlock', [SuperadminAccountController::class, 'unlock'])->name('accounts.unlock');

        Route::get('/pengaturan', [GlobalSettingController::class, 'index'])->name('settings');
        Route::post('/pengaturan', [GlobalSettingController::class, 'update'])->name('settings.update');
        Route::post('/pengaturan/test-smtp', [GlobalSettingController::class, 'testSmtp'])->name('settings.test-smtp');
        Route::post('/pengaturan/test-whatsapp', [GlobalSettingController::class, 'testWhatsApp'])->name('settings.test-wa');

        Route::get('/monitoring-komplain', [ComplaintMonitoringController::class, 'index'])->name('complaints');
        Route::post('/monitoring-komplain/{complaint}/eskalasi', [ComplaintMonitoringController::class, 'decideEscalation'])->name('complaints.escalation');

        Route::get('/laporan-gabungan', [CombinedReportController::class, 'index'])->name('combined-reports');
        Route::get('/laporan-gabungan/pdf', [CombinedReportController::class, 'exportPdf'])->name('combined-reports.pdf');
        Route::get('/laporan-gabungan/csv', [CombinedReportController::class, 'exportCsv'])->name('combined-reports.csv');
    });
});
