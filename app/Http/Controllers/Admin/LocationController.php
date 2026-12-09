<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(): View
    {
        $locations = Location::withCount('attendances')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('admin.locations.index', [
            'locations' => $locations,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:5', 'max:5000'],
            'target_category' => ['required', Rule::in([
                Location::CATEGORY_ALL,
                Location::CATEGORY_POS_BAKUM,
                Location::CATEGORY_OUTSOURCING,
            ])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        Location::create([
            'name' => trim($validated['name']),
            'address' => $validated['address'] ?? null,
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
            'radius_meters' => (int) $validated['radius_meters'],
            'target_category' => $validated['target_category'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Lokasi absensi \"{$validated['name']}\" berhasil ditambahkan.");
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:5', 'max:5000'],
            'target_category' => ['required', Rule::in([
                Location::CATEGORY_ALL,
                Location::CATEGORY_POS_BAKUM,
                Location::CATEGORY_OUTSOURCING,
            ])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $location->update([
            'name' => trim($validated['name']),
            'address' => $validated['address'] ?? null,
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
            'radius_meters' => (int) $validated['radius_meters'],
            'target_category' => $validated['target_category'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Lokasi \"{$location->name}\" berhasil diperbarui.");
    }

    // === BAGIAN UBAH RADIUS CEPAT DARI DASHBOARD / MENU LOKASI === //
    public function updateRadius(Request $request, Location $location): RedirectResponse
    {
        $validated = $request->validate([
            'radius_meters' => ['required', 'integer', 'min:5', 'max:5000'],
        ], [
            'radius_meters.required' => 'Radius wajib diisi.',
            'radius_meters.min' => 'Radius minimal 5 meter.',
            'radius_meters.max' => 'Radius maksimal 5000 meter.',
        ]);

        $location->update([
            'radius_meters' => (int) $validated['radius_meters'],
        ]);

        return back()->with('success', "Radius lokasi \"{$location->name}\" berhasil diubah menjadi {$location->radius_meters} meter.");
    }

    public function destroy(Location $location): RedirectResponse
    {
        $name = $location->name;
        $location->delete();

        return back()->with('success', "Lokasi \"{$name}\" berhasil dihapus.");
    }
}
