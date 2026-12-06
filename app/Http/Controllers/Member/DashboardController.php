<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\AutoPromo;
use App\Models\MemberLevel;
use App\Models\Service;
use App\Models\Voucher;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $member = $request->user()->load('memberLevel');

        $activeOrders = $member->orders()
            ->with(['outlet', 'items'])
            ->whereNotIn('status', ['selesai', 'dibatalkan'])
            ->latest('id')
            ->get();

        $nextLevel = MemberLevel::where('min_cumulative_spend', '>', $member->cumulative_spend)
            ->orderBy('min_cumulative_spend')
            ->first();

        $allLevels = MemberLevel::orderBy('sort_order')->get();
        $activeVouchers = Voucher::active()->orderByDesc('discount_value')->take(3)->get();
        $autoPromos = AutoPromo::where('is_active', true)->get();
        $recommendedServices = Service::with('outlet')->active()->where('is_recommended', true)->take(3)->get();

        $activeCount = $activeOrders->count();
        $complaintsCount = $member->complaints()->count();
        $reviewsCount = $member->reviews()->count();
        $pendingWeightOrder = $activeOrders->first(fn ($o) => $o->needsWeightConfirmation());
        $addressCount = $member->addresses()->count();

        return view('member.dashboard', compact(
            'member',
            'activeOrders',
            'activeCount',
            'complaintsCount',
            'reviewsCount',
            'pendingWeightOrder',
            'addressCount',
            'nextLevel',
            'allLevels',
            'activeVouchers',
            'autoPromos',
            'recommendedServices'
        ));
    }
}
