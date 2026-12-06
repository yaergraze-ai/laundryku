<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Review;
use App\Services\SecureUploadService;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __construct(
        private readonly SecureUploadService $uploader,
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $pendingReviewOrders = $user->orders()
            ->with(['outlet', 'items'])
            ->where('status', 'selesai')
            ->whereDoesntHave('review')
            ->latest('completed_at')
            ->get();

        $reviews = Review::with(['order.items', 'outlet'])
            ->where('user_id', $user->id)
            ->latest('id')
            ->get();

        $complaintsCount = $user->complaints()->count();
        $reviewsCount = $reviews->count();

        return view('member.reviews.index', compact('pendingReviewOrders', 'reviews', 'complaintsCount', 'reviewsCount'));
    }

    public function create(Request $request, Order $order)
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }
        if ($order->status !== 'selesai') {
            return redirect()->route('member.orders.show', $order)
                ->withErrors(['order' => 'Ulasan hanya dapat dikirim setelah pesanan berstatus Selesai.']);
        }
        if ($order->review) {
            return redirect()->route('member.orders.show', $order)
                ->with('info', 'Anda sudah mengirimkan ulasan untuk pesanan ini.');
        }

        $order->load(['outlet', 'items']);

        return view('member.orders.review', compact('order'));
    }

    public function store(Request $request, Order $order)
    {
        if ($order->user_id !== $request->user()->id || $order->status !== 'selesai') {
            abort(403);
        }
        if ($order->review) {
            return redirect()->route('member.orders.show', $order);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:40'],
            'comment' => ['required', 'string', 'min:5', 'max:800'],
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            try {
                $photoPath = $this->uploader->storeSafeImage($request->file('photo'), 'reviews');
            } catch (\Throwable $e) {
                return back()->withInput()->withErrors(['photo' => $e->getMessage()]);
            }
        }

        Review::create([
            'order_id' => $order->id,
            'user_id' => $request->user()->id,
            'outlet_id' => $order->outlet_id,
            'rating' => (int) $validated['rating'],
            'tags' => $validated['tags'] ?? [],
            'comment' => trim($validated['comment']),
            'photo_path' => $photoPath,
            'is_published' => true,
        ]);

        return redirect()->route('member.orders.show', $order)
            ->with('success', 'Terima kasih! Ulasan Anda berhasil disimpan.');
    }
}
