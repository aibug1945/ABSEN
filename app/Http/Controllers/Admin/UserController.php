<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Schedule;
use App\Models\User;
use App\Rules\UniquePassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status', 'all')->toString();
        $category = $request->string('category', 'all')->toString();
        $search = trim($request->string('q')->toString());

        $query = User::with(['schedule', 'location'])
            ->where('role', User::ROLE_USER);

        if (in_array($status, [User::STATUS_PENDING, User::STATUS_APPROVED, User::STATUS_REJECTED], true)) {
            $query->where('status', $status);
        }

        if (in_array($category, [User::CATEGORY_POS_BAKUM, User::CATEGORY_OUTSOURCING], true)) {
            $query->where('category', $category);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'approved' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'all' => User::where('role', User::ROLE_USER)->count(),
            'pending' => User::where('role', User::ROLE_USER)->where('status', User::STATUS_PENDING)->count(),
            'approved' => User::where('role', User::ROLE_USER)->where('status', User::STATUS_APPROVED)->count(),
            'rejected' => User::where('role', User::ROLE_USER)->where('status', User::STATUS_REJECTED)->count(),
        ];

        return view('admin.users.index', [
            'users' => $users,
            'counts' => $counts,
            'status' => $status,
            'category' => $category,
            'search' => $search,
            'schedules' => Schedule::where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', new UniquePassword()],
            'category' => ['required', Rule::in([User::CATEGORY_POS_BAKUM, User::CATEGORY_OUTSOURCING])],
            'schedule_id' => ['nullable', 'exists:schedules,id'],
            'location_id' => ['nullable', 'exists:locations,id'],
        ]);

        User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => User::ROLE_USER,
            'category' => $validated['category'],
            'status' => User::STATUS_APPROVED,
            'schedule_id' => $validated['schedule_id'] ?: null,
            'location_id' => $validated['location_id'] ?: null,
            'approved_at' => now(),
            'approved_by' => $request->user()->id,
        ]);

        return back()->with('success', "Akun pegawai {$validated['name']} berhasil dibuat dan langsung aktif.");
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return back()->with('error', 'Akun Admin tidak dapat diubah di sini.');
        }

        $validated = $request->validate([
            'category' => ['nullable', Rule::in([User::CATEGORY_POS_BAKUM, User::CATEGORY_OUTSOURCING])],
            'schedule_id' => ['nullable', 'exists:schedules,id'],
            'location_id' => ['nullable', 'exists:locations,id'],
        ]);

        $user->update([
            'status' => User::STATUS_APPROVED,
            'category' => $validated['category'] ?? $user->category,
            'schedule_id' => array_key_exists('schedule_id', $validated) ? ($validated['schedule_id'] ?: null) : $user->schedule_id,
            'location_id' => array_key_exists('location_id', $validated) ? ($validated['location_id'] ?: null) : $user->location_id,
            'approved_at' => now(),
            'approved_by' => $request->user()->id,
            'rejection_reason' => null,
        ]);

        return back()->with('success', "Akun {$user->name} telah disetujui dan sekarang dapat melakukan absensi.");
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return back()->with('error', 'Akun Admin tidak dapat ditolak.');
        }

        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $user->update([
            'status' => User::STATUS_REJECTED,
            'rejection_reason' => $validated['rejection_reason'] ?? null,
        ]);

        return back()->with('warning', "Pendaftaran {$user->name} telah ditolak.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return back()->with('error', 'Akun Admin tidak dapat diubah dari halaman pegawai.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'category' => ['required', Rule::in([User::CATEGORY_POS_BAKUM, User::CATEGORY_OUTSOURCING])],
            'status' => ['required', Rule::in([User::STATUS_PENDING, User::STATUS_APPROVED, User::STATUS_REJECTED])],
            'schedule_id' => ['nullable', 'exists:schedules,id'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'password' => ['nullable', 'string', 'min:6', new UniquePassword($user->id)],
        ]);

        $data = [
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'category' => $validated['category'],
            'status' => $validated['status'],
            'schedule_id' => $validated['schedule_id'] ?: null,
            'location_id' => $validated['location_id'] ?: null,
        ];

        if ($validated['status'] === User::STATUS_APPROVED && ! $user->approved_at) {
            $data['approved_at'] = now();
            $data['approved_by'] = $request->user()->id;
            $data['rejection_reason'] = null;
        }

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return back()->with('success', "Data pegawai {$user->name} berhasil diperbarui.");
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return back()->with('error', 'Akun Admin tidak dapat dihapus.');
        }

        foreach ($user->attendances as $att) {
            if ($att->check_in_photo) {
                Storage::disk('public')->delete($att->check_in_photo);
            }
            if ($att->check_out_photo) {
                Storage::disk('public')->delete($att->check_out_photo);
            }
        }

        $name = $user->name;
        $user->delete();

        return back()->with('success', "Akun {$name} dan riwayat absensinya berhasil dihapus.");
    }
}
