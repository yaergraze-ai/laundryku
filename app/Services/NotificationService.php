<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    public function __construct(
        private readonly ?WhatsAppGatewayService $waGateway = null,
    ) {
    }

    public function notify(
        User|int $user,
        string $category,
        string $title,
        string $message,
        ?string $linkUrl = null,
        bool $sendWhatsApp = true,
    ): AppNotification {
        $userModel = $user instanceof User ? $user : User::find($user);
        $userId = $user instanceof User ? $user->id : $user;

        $notification = AppNotification::create([
            'user_id' => $userId,
            'category' => $category,
            'title' => $title,
            'message' => $message,
            'link_url' => $linkUrl,
        ]);

        if (
            $sendWhatsApp
            && $this->waGateway
            && $category === 'pesanan'
            && $userModel
            && $userModel->role === User::ROLE_MEMBER
            && $userModel->phone
            && $userModel->notify_order_updates
            && $this->waGateway->isEnabled()
            && $this->waGateway->isConfigured()
        ) {
            $gateway = $this->waGateway;
            $phone = $userModel->phone;
            $waText = "[LaundryKu] {$title}\n{$message}";

            DB::afterCommit(static function () use ($gateway, $phone, $waText) {
                try {
                    $gateway->send($phone, $waText);
                } catch (\Throwable) {
                    // Silent fallback so WhatsApp gateway issues never interrupt orders
                }
            });
        }

        return $notification;
    }

    public function notifyRoles(
        string|array $roles,
        ?int $outletId,
        string $category,
        string $title,
        string $message,
        ?string $linkUrl = null,
        bool $onlyAvailableCouriers = false,
    ): void {
        $roles = array_values((array) $roles);
        if ($roles === []) {
            return;
        }

        $recipients = User::where('is_active', true)
            ->where(function ($outer) use ($roles, $outletId, $onlyAvailableCouriers) {
                foreach ($roles as $role) {
                    $outer->orWhere(function ($sub) use ($role, $outletId, $onlyAvailableCouriers) {
                        $sub->where('role', $role);
                        if ($outletId !== null && $role !== User::ROLE_SUPER_ADMIN) {
                            $sub->where('outlet_id', $outletId);
                        }
                        if ($onlyAvailableCouriers && $role === User::ROLE_COURIER) {
                            $sub->where('courier_available', true);
                        }
                    });
                }
            })
            ->get();

        foreach ($recipients as $recipient) {
            $this->notify($recipient, $category, $title, $message, $linkUrl);
        }
    }
}
