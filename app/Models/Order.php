<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const STATUS_LABELS = [
        'menunggu_jemput' => 'Menunggu Dijemput',
        'dijemput_kurir' => 'Dijemput Kurir',
        'baru_masuk' => 'Baru Masuk',
        'ditimbang' => 'Ditimbang',
        'dicuci' => 'Sedang Dicuci',
        'dikeringkan' => 'Sedang Dikeringkan',
        'disetrika' => 'Sedang Disetrika',
        'siap_ambil' => 'Siap Diambil / Diantar',
        'diantar_kurir' => 'Sedang Diantar Kurir',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    public const KANBAN_STATUSES = [
        'baru_masuk' => 'Baru masuk',
        'ditimbang' => 'Ditimbang',
        'dicuci' => 'Dicuci',
        'dikeringkan' => 'Dikeringkan',
        'disetrika' => 'Disetrika',
        'siap_ambil' => 'Siap ambil / antar',
        'selesai' => 'Selesai',
    ];

    public const PAYMENT_STATUS_LABELS = [
        'unpaid' => 'Belum Lunas',
        'pending_verification' => 'Menunggu Verifikasi',
        'dp_paid' => 'DP Terbayar',
        'paid' => 'Lunas',
    ];

    public const PAYMENT_METHOD_LABELS = [
        'cash' => 'Tunai di Outlet',
        'bank_transfer' => 'Transfer Bank',
        'qris' => 'QRIS',
        'va_bca' => 'Virtual Account BCA',
        'ewallet' => 'GoPay / OVO / DANA',
        'cod' => 'COD Kurir',
    ];

    protected $fillable = [
        'ticket_code',
        'outlet_id',
        'user_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'order_source',
        'pickup_method',
        'return_method',
        'pickup_address',
        'pickup_note',
        'pickup_lat',
        'pickup_lng',
        'distance_km',
        'pickup_slot_id',
        'delivery_slot_id',
        'status',
        'payment_status',
        'payment_method',
        'subtotal_services',
        'subtotal_addons',
        'pickup_fee',
        'delivery_fee',
        'member_discount_amount',
        'auto_promo_amount',
        'auto_promo_id',
        'voucher_discount_amount',
        'voucher_id',
        'points_redeemed',
        'points_discount_amount',
        'manual_discount_amount',
        'total_amount',
        'paid_amount',
        'dp_required',
        'weight_diff_alert',
        'weight_confirmed_at',
        'weighing_note',
        'points_earned',
        'estimated_finish_at',
        'completed_at',
        'cancelled_at',
        'cancellation_reason',
        'notes',
    ];

    protected $casts = [
        'pickup_lat' => 'float',
        'pickup_lng' => 'float',
        'distance_km' => 'float',
        'subtotal_services' => 'integer',
        'subtotal_addons' => 'integer',
        'pickup_fee' => 'integer',
        'delivery_fee' => 'integer',
        'member_discount_amount' => 'integer',
        'auto_promo_amount' => 'integer',
        'voucher_discount_amount' => 'integer',
        'points_redeemed' => 'integer',
        'points_discount_amount' => 'integer',
        'manual_discount_amount' => 'integer',
        'total_amount' => 'integer',
        'paid_amount' => 'integer',
        'dp_required' => 'boolean',
        'weight_diff_alert' => 'boolean',
        'weight_confirmed_at' => 'datetime',
        'points_earned' => 'integer',
        'estimated_finish_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pickupSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class, 'pickup_slot_id');
    }

    public function deliverySlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class, 'delivery_slot_id');
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function autoPromo(): BelongsTo
    {
        return $this->belongsTo(AutoPromo::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function addons(): HasMany
    {
        return $this->hasMany(OrderAddon::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function courierTasks(): HasMany
    {
        return $this->hasMany(CourierTask::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function paymentStatusLabel(): string
    {
        return self::PAYMENT_STATUS_LABELS[$this->payment_status] ?? ucfirst($this->payment_status);
    }

    public function paymentMethodLabel(): string
    {
        return self::PAYMENT_METHOD_LABELS[$this->payment_method] ?? ucfirst($this->payment_method);
    }

    public function needsWeightConfirmation(): bool
    {
        return $this->weight_diff_alert
            && ! $this->weight_confirmed_at
            && ! in_array($this->status, ['selesai', 'dibatalkan'], true);
    }

    public function canBeCancelledByMember(): bool
    {
        return in_array($this->status, ['menunggu_jemput', 'baru_masuk'], true)
            || ($this->status === 'ditimbang' && $this->needsWeightConfirmation());
    }

    public function currentProgressStep(): int
    {
        return match ($this->status) {
            'menunggu_jemput', 'dijemput_kurir' => 1,
            'baru_masuk', 'ditimbang' => 2,
            'dicuci', 'dikeringkan' => 3,
            'disetrika' => 4,
            'siap_ambil', 'diantar_kurir', 'selesai' => 5,
            default => 0,
        };
    }

    public function maskedCustomerName(): string
    {
        $parts = preg_split('/\s+/', trim($this->customer_name));
        $masked = [];
        foreach ($parts as $part) {
            $len = mb_strlen($part);
            if ($len <= 2) {
                $masked[] = $part . '**';
            } else {
                $masked[] = mb_substr($part, 0, 2) . str_repeat('*', min(5, $len - 2));
            }
        }

        return implode(' ', $masked);
    }

    public function primaryItemSummary(): string
    {
        $first = $this->items->first();
        if (! $first) {
            return 'Layanan Laundry';
        }
        $qty = $first->final_qty ?? $first->estimated_qty;
        $qtyFormatted = rtrim(rtrim(number_format((float) $qty, 1, ',', '.'), '0'), ',');

        return "{$first->service_name} · {$qtyFormatted} {$first->unit}";
    }

    public function remainingAmount(): int
    {
        return max(0, $this->total_amount - $this->paid_amount);
    }

    public function isLateRisk(): bool
    {
        if (in_array($this->status, ['selesai', 'dibatalkan'], true) || ! $this->estimated_finish_at) {
            return false;
        }

        return $this->estimated_finish_at->lessThanOrEqualTo(now()->addHours(4));
    }
}
