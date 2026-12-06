<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecureFileController extends Controller
{
    public function show(Request $request, string $folder, string $filename): StreamedResponse
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $safeFolder = preg_replace('/[^a-z0-9_-]/i', '', $folder);
        $safeName = basename($filename);
        if (! in_array($safeFolder, ['payments', 'courier_proofs', 'reviews', 'complaints', 'avatars', 'chat_attachments'], true)) {
            abort(404);
        }

        $dbPath = "{$safeFolder}/{$safeName}";
        $storagePath = "private/{$dbPath}";

        if (! Storage::disk('local')->exists($storagePath)) {
            abort(404);
        }

        // Strict RBAC & IDOR authorization
        if ($safeFolder === 'avatars') {
            $canViewAvatar = $user->avatar_url === $dbPath
                || $user->role === 'super_admin'
                || ($user->hasRole(['admin', 'staff', 'courier']) && User::where('avatar_url', $dbPath)->where('outlet_id', $user->outlet_id)->exists());

            if (! $canViewAvatar) {
                abort(403);
            }
        } elseif ($user->role === 'member') {
            $ownsFile = match ($safeFolder) {
                'payments' => Order::where('user_id', $user->id)
                    ->whereHas('payments', fn ($q) => $q->where('proof_photo_path', $dbPath))
                    ->exists(),
                'courier_proofs' => Order::where('user_id', $user->id)
                    ->whereHas('courierTasks', fn ($q) => $q->where('proof_photo_path', $dbPath))
                    ->exists(),
                'reviews' => $user->orders()
                    ->whereHas('review', fn ($q) => $q->where('photo_path', $dbPath))
                    ->exists(),
                'complaints' => $user->orders()
                    ->whereHas('complaints', fn ($q) => $q->where('photo_path', $dbPath))
                    ->exists(),
                'chat_attachments' => ChatMessage::where('attachment_path', $dbPath)
                    ->whereHas('conversation', fn ($q) => $q->where('member_id', $user->id))
                    ->exists(),
                default => false,
            };

            if (! $ownsFile) {
                abort(403);
            }
        } elseif (in_array($user->role, ['staff', 'courier', 'admin'], true)) {
            $inOutlet = match ($safeFolder) {
                'payments' => Order::where('outlet_id', $user->outlet_id)
                    ->whereHas('payments', fn ($q) => $q->where('proof_photo_path', $dbPath))
                    ->exists(),
                'courier_proofs' => Order::where('outlet_id', $user->outlet_id)
                    ->whereHas('courierTasks', fn ($q) => $q->where('proof_photo_path', $dbPath))
                    ->exists(),
                'reviews' => Order::where('outlet_id', $user->outlet_id)
                    ->whereHas('review', fn ($q) => $q->where('photo_path', $dbPath))
                    ->exists(),
                'complaints' => Order::where('outlet_id', $user->outlet_id)
                    ->whereHas('complaints', fn ($q) => $q->where('photo_path', $dbPath))
                    ->exists(),
                'chat_attachments' => ChatMessage::where('attachment_path', $dbPath)
                    ->whereHas('conversation', fn ($q) => $q->where('outlet_id', $user->outlet_id))
                    ->exists(),
                default => false,
            };

            if (! $inOutlet) {
                abort(403);
            }
        } elseif ($user->role !== 'super_admin') {
            abort(403);
        }

        return response()->stream(function () use ($storagePath) {
            echo Storage::disk('local')->get($storagePath);
        }, 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
