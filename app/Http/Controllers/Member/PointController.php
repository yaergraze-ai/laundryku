<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\MemberLevel;
use App\Models\Voucher;
use Illuminate\Http\Request;

class PointController extends Controller
{
    public function index(Request $request)
    {
        $member = $request->user()->load('memberLevel');
        $transactions = $member->pointTransactions()->latest('id')->paginate(15);
        $vouchers = Voucher::active()->orderBy('min_spend')->get();
        $levels = MemberLevel::orderBy('sort_order')->get();

        return view('member.points', compact('member', 'transactions', 'vouchers', 'levels'));
    }
}
