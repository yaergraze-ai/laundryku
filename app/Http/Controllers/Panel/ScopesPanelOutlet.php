<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use Illuminate\Http\Request;

trait ScopesPanelOutlet
{
    protected function resolveOutletId(Request $request): int
    {
        $user = $request->user();
        if ($user->role === 'super_admin') {
            $requested = $request->query('outlet_id') ?: $request->session()->get('panel_outlet_id');
            if ($requested && Outlet::where('id', $requested)->exists()) {
                $request->session()->put('panel_outlet_id', (int) $requested);

                return (int) $requested;
            }

            $firstId = (int) (Outlet::active()->value('id') ?? 1);
            $request->session()->put('panel_outlet_id', $firstId);

            return $firstId;
        }

        return (int) ($user->outlet_id ?: Outlet::active()->value('id'));
    }

    protected function authorizeOrderOutlet(Request $request, int $orderOutletId): void
    {
        $user = $request->user();
        if ($user->role !== 'super_admin' && (int) $user->outlet_id !== $orderOutletId) {
            abort(403, 'Pesanan ini berada di outlet lain.');
        }
    }
}
