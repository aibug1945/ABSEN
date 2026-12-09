<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Schedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(): View
    {
        $schedules = Schedule::withCount('users')
            ->orderByDesc('is_active')
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        return view('admin.schedules.index', [
            'schedules' => $schedules,
            'dayNames' => Schedule::DAY_NAMES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'target_category' => ['required', Rule::in([
                Location::CATEGORY_ALL,
                Location::CATEGORY_POS_BAKUM,
                Location::CATEGORY_OUTSOURCING,
            ])],
            'check_in_time' => ['required', 'date_format:H:i'],
            'check_out_time' => ['required', 'date_format:H:i'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'work_days' => ['required', 'array', 'min:1'],
            'work_days.*' => ['integer', 'between:1,7'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isDefault = $request->boolean('is_default');

        if ($isDefault) {
            Schedule::where('target_category', $validated['target_category'])
                ->update(['is_default' => false]);
        }

        Schedule::create([
            'name' => trim($validated['name']),
            'target_category' => $validated['target_category'],
            'check_in_time' => $validated['check_in_time'],
            'check_out_time' => $validated['check_out_time'],
            'late_tolerance_minutes' => (int) $validated['late_tolerance_minutes'],
            'work_days' => array_values(array_map('intval', $validated['work_days'])),
            'is_default' => $isDefault,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Jadwal \"{$validated['name']}\" berhasil ditambahkan.");
    }

    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'target_category' => ['required', Rule::in([
                Location::CATEGORY_ALL,
                Location::CATEGORY_POS_BAKUM,
                Location::CATEGORY_OUTSOURCING,
            ])],
            'check_in_time' => ['required', 'date_format:H:i'],
            'check_out_time' => ['required', 'date_format:H:i'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'work_days' => ['required', 'array', 'min:1'],
            'work_days.*' => ['integer', 'between:1,7'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isDefault = $request->boolean('is_default');

        if ($isDefault) {
            Schedule::where('target_category', $validated['target_category'])
                ->where('id', '!=', $schedule->id)
                ->update(['is_default' => false]);
        }

        $schedule->update([
            'name' => trim($validated['name']),
            'target_category' => $validated['target_category'],
            'check_in_time' => $validated['check_in_time'],
            'check_out_time' => $validated['check_out_time'],
            'late_tolerance_minutes' => (int) $validated['late_tolerance_minutes'],
            'work_days' => array_values(array_map('intval', $validated['work_days'])),
            'is_default' => $isDefault,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Jadwal \"{$schedule->name}\" berhasil diperbarui.");
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        $name = $schedule->name;
        $schedule->delete();

        return back()->with('success', "Jadwal \"{$name}\" berhasil dihapus.");
    }
}
