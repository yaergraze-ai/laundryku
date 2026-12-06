<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\Outlet;
use App\Models\OutletExpense;
use App\Models\Payment;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class ExpenseInventoryController extends Controller
{
    use ScopesPanelOutlet;

    public function __construct(
        private readonly AuditLogService $auditLog,
        private readonly NotificationService $notifier,
    ) {
    }

    public function index(Request $request)
    {
        $outletId = $this->resolveOutletId($request);
        $outlet = Outlet::findOrFail($outletId);
        $user = $request->user();
        $monthStart = now()->startOfMonth()->toDateString();

        $monthRevenueTotal = (int) Payment::where('outlet_id', $outletId)
            ->where('status', 'verified')
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('amount');

        $monthExpensesTotal = (int) OutletExpense::where('outlet_id', $outletId)
            ->whereDate('expense_date', '>=', $monthStart)
            ->sum('amount');

        $netProfitMonth = $monthRevenueTotal - $monthExpensesTotal;

        $items = InventoryItem::with('restockReporter')
            ->where('outlet_id', $outletId)
            ->orderByRaw('CASE WHEN restock_reported_at IS NOT NULL THEN 0 WHEN stock_qty <= min_stock_qty THEN 1 ELSE 2 END')
            ->orderBy('name')
            ->get();

        $lowStockCount = $items->filter(fn (InventoryItem $i) => $i->isLowStock())->count();
        $reportedItems = $items->filter(fn (InventoryItem $i) => $i->isRestockReported());
        $totalInventoryValue = (int) $items->sum(fn (InventoryItem $i) => (int) round($i->stock_qty * $i->unit_cost));

        $expenses = OutletExpense::with('recorder')
            ->where('outlet_id', $outletId)
            ->orderByDesc('expense_date')
            ->latest('id')
            ->paginate(10);

        return view('panel.expenses-inventory', compact(
            'outlet',
            'user',
            'monthRevenueTotal',
            'monthExpensesTotal',
            'netProfitMonth',
            'lowStockCount',
            'reportedItems',
            'totalInventoryValue',
            'items',
            'expenses'
        ));
    }

    public function storeExpense(Request $request)
    {
        $outletId = $this->resolveOutletId($request);

        $validated = $request->validate([
            'expense_date' => ['required', 'date'],
            'category' => ['required', 'in:' . implode(',', array_keys(OutletExpense::CATEGORIES))],
            'description' => ['required', 'string', 'min:3', 'max:255'],
            'amount' => ['required', 'integer', 'min:500', 'max:100000000'],
        ]);

        $expense = OutletExpense::create([
            'outlet_id' => $outletId,
            'recorded_by_user_id' => $request->user()->id,
            'expense_date' => $validated['expense_date'],
            'category' => $validated['category'],
            'description' => trim($validated['description']),
            'amount' => (int) $validated['amount'],
        ]);

        $this->auditLog->record('expense_recorded', 'OutletExpense', $expense->id, newValues: $validated, actor: $request->user(), outletId: $outletId, request: $request);

        return back()->with('success', 'Pengeluaran operasional berhasil dicatat.');
    }

    public function updateExpense(Request $request, OutletExpense $expense)
    {
        $this->authorizeOrderOutlet($request, $expense->outlet_id);

        $validated = $request->validate([
            'expense_date' => ['required', 'date'],
            'category' => ['required', 'in:' . implode(',', array_keys(OutletExpense::CATEGORIES))],
            'description' => ['required', 'string', 'min:3', 'max:255'],
            'amount' => ['required', 'integer', 'min:500', 'max:100000000'],
        ]);

        $old = $expense->only(['expense_date', 'category', 'description', 'amount']);
        $expense->update([
            'expense_date' => $validated['expense_date'],
            'category' => $validated['category'],
            'description' => trim($validated['description']),
            'amount' => (int) $validated['amount'],
        ]);

        $this->auditLog->record('expense_updated', 'OutletExpense', $expense->id, oldValues: $old, newValues: $validated, actor: $request->user(), outletId: $expense->outlet_id, request: $request);

        return back()->with('success', 'Catatan pengeluaran berhasil diperbarui.');
    }

    public function destroyExpense(Request $request, OutletExpense $expense)
    {
        $this->authorizeOrderOutlet($request, $expense->outlet_id);
        $expense->delete();

        $this->auditLog->record('expense_deleted', 'OutletExpense', $expense->id, actor: $request->user(), outletId: $expense->outlet_id, request: $request);

        return back()->with('success', 'Catatan pengeluaran dihapus.');
    }

    public function storeItem(Request $request)
    {
        $outletId = $this->resolveOutletId($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'unit' => ['required', 'in:liter,kg,pcs,pack'],
            'stock_qty' => ['required', 'numeric', 'min:0', 'max:100000'],
            'min_stock_qty' => ['required', 'numeric', 'min:0', 'max:10000'],
            'unit_cost' => ['nullable', 'integer', 'min:0', 'max:10000000'],
        ]);

        $item = InventoryItem::create([
            'outlet_id' => $outletId,
            'name' => trim($validated['name']),
            'unit' => $validated['unit'],
            'stock_qty' => (float) $validated['stock_qty'],
            'min_stock_qty' => (float) $validated['min_stock_qty'],
            'unit_cost' => (int) ($validated['unit_cost'] ?? 0),
        ]);

        $this->auditLog->record('inventory_item_created', 'InventoryItem', $item->id, newValues: $validated, actor: $request->user(), outletId: $outletId, request: $request);

        return back()->with('success', "Bahan \"{$item->name}\" ditambahkan ke stok outlet.");
    }

    public function updateItem(Request $request, InventoryItem $item)
    {
        $this->authorizeOrderOutlet($request, $item->outlet_id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'unit' => ['required', 'in:liter,kg,pcs,pack'],
            'stock_qty' => ['required', 'numeric', 'min:0', 'max:100000'],
            'min_stock_qty' => ['required', 'numeric', 'min:0', 'max:10000'],
            'unit_cost' => ['nullable', 'integer', 'min:0', 'max:10000000'],
        ]);

        $old = $item->only(['name', 'unit', 'stock_qty', 'min_stock_qty', 'unit_cost']);
        $newQty = (float) $validated['stock_qty'];
        $newMin = (float) $validated['min_stock_qty'];
        $reporter = $item->restockReporter;

        $updates = [
            'name' => trim($validated['name']),
            'unit' => $validated['unit'],
            'stock_qty' => $newQty,
            'min_stock_qty' => $newMin,
            'unit_cost' => (int) ($validated['unit_cost'] ?? 0),
        ];

        $clearedReport = false;
        if ($item->isRestockReported() && $newQty > $newMin) {
            $updates['restock_reported_at'] = null;
            $updates['restock_reported_by_user_id'] = null;
            $updates['restock_report_note'] = null;
            $clearedReport = true;
        }

        $item->update($updates);

        if ($clearedReport && $reporter) {
            $this->notifier->notify(
                user: $reporter,
                category: 'sistem',
                title: "Stok {$item->name} telah diisi ulang",
                message: "Admin {$request->user()->name} memperbarui stok {$item->name} menjadi {$item->formattedQty()} {$item->unit}.",
                linkUrl: route('panel.expenses')
            );
        }

        $this->auditLog->record('inventory_item_updated', 'InventoryItem', $item->id, oldValues: $old, newValues: $validated, actor: $request->user(), outletId: $item->outlet_id, request: $request);

        return back()->with('success', "Data bahan \"{$item->name}\" berhasil diperbarui.");
    }

    public function adjustStock(Request $request, InventoryItem $item)
    {
        $this->authorizeOrderOutlet($request, $item->outlet_id);

        $validated = $request->validate([
            'delta' => ['nullable', 'numeric', 'min:-10000', 'max:10000'],
            'mode' => ['nullable', 'in:add,subtract,set'],
            'amount' => ['nullable', 'numeric', 'min:0.1', 'max:10000'],
        ]);

        $oldQty = (float) $item->stock_qty;
        if (! empty($validated['mode']) && isset($validated['amount'])) {
            $amt = (float) $validated['amount'];
            $newQty = match ($validated['mode']) {
                'add' => round($oldQty + $amt, 2),
                'subtract' => max(0.0, round($oldQty - $amt, 2)),
                'set' => max(0.0, round($amt, 2)),
            };
        } elseif (isset($validated['delta'])) {
            $newQty = max(0.0, round($oldQty + (float) $validated['delta'], 2));
        } else {
            return back()->withErrors(['inventory' => 'Masukkan jumlah penyesuaian stok yang valid.']);
        }

        $reporter = $item->restockReporter;
        $updates = ['stock_qty' => $newQty];
        $clearedReport = false;

        if ($item->isRestockReported() && $newQty > $item->min_stock_qty) {
            $updates['restock_reported_at'] = null;
            $updates['restock_reported_by_user_id'] = null;
            $updates['restock_report_note'] = null;
            $clearedReport = true;
        }

        $item->update($updates);

        if ($clearedReport && $reporter && $reporter->id !== $request->user()->id) {
            $this->notifier->notify(
                user: $reporter,
                category: 'sistem',
                title: "Stok {$item->name} telah diisi ulang",
                message: "{$request->user()->name} memperbarui stok {$item->name} menjadi {$item->formattedQty()} {$item->unit}.",
                linkUrl: route('panel.expenses')
            );
        }

        $this->auditLog->record(
            'inventory_stock_adjusted',
            'InventoryItem',
            $item->id,
            oldValues: ['stock_qty' => $oldQty],
            newValues: ['stock_qty' => $newQty],
            actor: $request->user(),
            outletId: $item->outlet_id,
            request: $request
        );

        return back()->with('success', "Stok {$item->name} diperbarui menjadi {$item->formattedQty()} {$item->unit}.");
    }

    public function reportLowStock(Request $request, InventoryItem $item)
    {
        $this->authorizeOrderOutlet($request, $item->outlet_id);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $note = ! empty($validated['note'])
            ? trim($validated['note'])
            : "Stok tersisa {$item->formattedQty()} {$item->unit} (batas min. {$item->formattedQty($item->min_stock_qty)} {$item->unit}), mohon segera restok.";

        $item->update([
            'restock_reported_at' => now(),
            'restock_reported_by_user_id' => $request->user()->id,
            'restock_report_note' => $note,
        ]);

        $this->notifier->notifyRoles(
            roles: User::ROLE_ADMIN,
            outletId: $item->outlet_id,
            category: 'sistem',
            title: "Laporan stok {$item->name} dari {$request->user()->name}",
            message: $note,
            linkUrl: route('panel.expenses')
        );

        $this->auditLog->record(
            'inventory_low_stock_reported',
            'InventoryItem',
            $item->id,
            newValues: ['stock_qty' => $item->stock_qty, 'note' => $note],
            actor: $request->user(),
            outletId: $item->outlet_id,
            request: $request
        );

        return back()->with('success', "Laporan stok {$item->name} berhasil dikirim ke Admin Outlet.");
    }

    public function resolveRestockReport(Request $request, InventoryItem $item)
    {
        $this->authorizeOrderOutlet($request, $item->outlet_id);
        $reporter = $item->restockReporter;

        $item->update([
            'restock_reported_at' => null,
            'restock_reported_by_user_id' => null,
            'restock_report_note' => null,
        ]);

        if ($reporter && $reporter->id !== $request->user()->id) {
            $this->notifier->notify(
                user: $reporter,
                category: 'sistem',
                title: "Laporan restok {$item->name} ditindaklanjuti",
                message: "Admin telah menandai laporan stok {$item->name} selesai ditangani.",
                linkUrl: route('panel.expenses')
            );
        }

        $this->auditLog->record('inventory_report_resolved', 'InventoryItem', $item->id, actor: $request->user(), outletId: $item->outlet_id, request: $request);

        return back()->with('success', "Laporan stok {$item->name} ditandai selesai.");
    }

    public function reportIssueToAdmin(Request $request)
    {
        $outletId = $this->resolveOutletId($request);
        $user = $request->user();

        $validated = $request->validate([
            'topic' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $topic = trim($validated['topic']);
        $msg = trim($validated['message']);
        $roleLabel = strtoupper($user->role);

        $this->notifier->notifyRoles(
            roles: User::ROLE_ADMIN,
            outletId: $outletId,
            category: 'sistem',
            title: "Laporan {$roleLabel} ({$topic}) dari {$user->name}",
            message: $msg,
            linkUrl: route('panel.notifications')
        );

        $this->auditLog->record(
            'staff_reported_issue_to_admin',
            'Outlet',
            $outletId,
            newValues: ['topic' => $topic, 'message' => $msg],
            actor: $user,
            outletId: $outletId,
            request: $request
        );

        return back()->with('success', 'Laporan kendala berhasil dikirim ke Admin Outlet.');
    }

    public function destroyItem(Request $request, InventoryItem $item)
    {
        $this->authorizeOrderOutlet($request, $item->outlet_id);
        $name = $item->name;
        $item->delete();

        $this->auditLog->record('inventory_item_deleted', 'InventoryItem', $item->id, oldValues: ['name' => $name], actor: $request->user(), outletId: $item->outlet_id, request: $request);

        return back()->with('success', "Bahan \"{$name}\" dihapus dari daftar stok.");
    }
}
