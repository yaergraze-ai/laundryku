<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Outlet;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    use ScopesPanelOutlet;

    public function index(Request $request)
    {
        $outletId = $this->resolveOutletId($request);
        $outlet = Outlet::findOrFail($outletId);
        $actionFilter = trim((string) $request->query('aksi', ''));

        $query = AuditLog::latest('id');
        if ($request->user()->role !== 'super_admin') {
            $query->where('outlet_id', $outletId);
        }

        if ($actionFilter !== '') {
            $query->where('action', 'like', "%{$actionFilter}%");
        }

        $logs = $query->paginate(25)->withQueryString();

        return view('panel.admin.audit-logs', compact('outlet', 'logs', 'actionFilter'));
    }
}
