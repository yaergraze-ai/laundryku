<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\UserAddress;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    public function index(Request $request)
    {
        $member = $request->user();
        $addresses = $member->addresses()->orderByDesc('is_primary')->latest('id')->get();
        $outlet = Outlet::active()->first();
        $editId = (int) $request->query('edit');
        $editingAddress = $editId ? $addresses->firstWhere('id', $editId) : null;

        return view('member.addresses', compact('member', 'addresses', 'outlet', 'editingAddress'));
    }

    public function store(Request $request)
    {
        $member = $request->user();
        if ($member->addresses()->count() >= 5) {
            return back()->withErrors(['address' => 'Maksimal 5 alamat tersimpan per akun member.']);
        }

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'recipient_phone' => ['required', 'string', 'max:25'],
            'full_address' => ['required', 'string', 'max:500'],
            'courier_note' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        $makePrimary = $request->boolean('is_primary') || $member->addresses()->count() === 0;
        if ($makePrimary) {
            $member->addresses()->update(['is_primary' => false]);
        }

        UserAddress::create([
            'user_id' => $member->id,
            'label' => trim($validated['label']),
            'recipient_name' => trim($validated['recipient_name']),
            'recipient_phone' => trim($validated['recipient_phone']),
            'full_address' => trim($validated['full_address']),
            'courier_note' => ! empty($validated['courier_note']) ? trim($validated['courier_note']) : null,
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
            'is_primary' => $makePrimary,
        ]);

        return redirect()->route('member.addresses')->with('success', 'Alamat baru berhasil disimpan.');
    }

    public function update(Request $request, UserAddress $address)
    {
        if ($address->user_id !== $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'recipient_phone' => ['required', 'string', 'max:25'],
            'full_address' => ['required', 'string', 'max:500'],
            'courier_note' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        $member = $request->user();
        $makePrimary = $request->boolean('is_primary') || $address->is_primary;
        if ($makePrimary) {
            $member->addresses()->where('id', '!=', $address->id)->update(['is_primary' => false]);
        }

        $address->update([
            'label' => trim($validated['label']),
            'recipient_name' => trim($validated['recipient_name']),
            'recipient_phone' => trim($validated['recipient_phone']),
            'full_address' => trim($validated['full_address']),
            'courier_note' => ! empty($validated['courier_note']) ? trim($validated['courier_note']) : null,
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
            'is_primary' => $makePrimary,
        ]);

        return redirect()->route('member.addresses')->with('success', "Alamat \"{$address->label}\" berhasil diperbarui.");
    }

    public function setPrimary(Request $request, UserAddress $address)
    {
        if ($address->user_id !== $request->user()->id) {
            abort(403);
        }

        $request->user()->addresses()->update(['is_primary' => false]);
        $address->update(['is_primary' => true]);

        return redirect()->route('member.addresses')->with('success', "Alamat \"{$address->label}\" dijadikan alamat utama.");
    }

    public function destroy(Request $request, UserAddress $address)
    {
        if ($address->user_id !== $request->user()->id) {
            abort(403);
        }

        $address->delete();

        return redirect()->route('member.addresses')->with('success', 'Alamat dihapus dari buku alamat.');
    }
}
