<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\GlobalSetting;
use App\Models\Outlet;
use App\Models\TimeSlot;
use Illuminate\Http\Request;

class TimeSlotController extends Controller
{
    use ScopesPanelOutlet;

    public function index(Request $request)
    {
        $outletId = $this->resolveOutletId($request);
        $outlet = Outlet::findOrFail($outletId);
        $date = (string) $request->query('tanggal', now()->toDateString());

        $slots = TimeSlot::where('outlet_id', $outletId)
            ->whereDate('slot_date', $date)
            ->orderBy('slot_type')
            ->orderBy('time_range')
            ->get();

        $dates = collect(range(0, 6))->map(fn ($i) => now()->addDays($i)->toDateString());

        return view('panel.admin.slots', compact('outlet', 'date', 'slots', 'dates'));
    }

    public function generate7Days(Request $request)
    {
        $outletId = $this->resolveOutletId($request);
        $quota = max(1, (int) GlobalSetting::getValue('default_slot_quota', 5));
        $ranges = ['08.00 - 10.00', '10.00 - 12.00', '13.00 - 15.00', '15.00 - 17.00', '17.00 - 19.00'];

        for ($d = 0; $d < 7; $d++) {
            $slotDate = now()->addDays($d)->toDateString();
            foreach (['pickup', 'delivery'] as $type) {
                foreach ($ranges as $range) {
                    TimeSlot::firstOrCreate(
                        [
                            'outlet_id' => $outletId,
                            'slot_type' => $type,
                            'slot_date' => $slotDate,
                            'time_range' => $range,
                        ],
                        [
                            'quota' => $quota,
                            'booked_count' => 0,
                            'is_open' => true,
                        ]
                    );
                }
            }
        }

        return back()->with('success', 'Slot jemput & antar untuk 7 hari ke depan tersedia.');
    }

    public function update(Request $request, TimeSlot $slot)
    {
        $this->authorizeOrderOutlet($request, $slot->outlet_id);

        $validated = $request->validate([
            'quota' => ['required', 'integer', 'min:0', 'max:50'],
            'is_open' => ['required', 'boolean'],
        ]);

        $slot->update([
            'quota' => (int) $validated['quota'],
            'is_open' => $request->boolean('is_open'),
        ]);

        return back()->with('success', "Slot {$slot->time_range} diperbarui.");
    }
}
