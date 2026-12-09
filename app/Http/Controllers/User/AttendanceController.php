<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Location;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    // === BAGIAN TAMPILAN HALAMAN ISI ABSENSI PEGAWAI === //
    public function index(Request $request): View
    {
        $user = $request->user();
        $today = Carbon::today();

        $todayAttendance = Attendance::with('location')
            ->where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        $schedule = $user->effectiveSchedule();
        $locations = $user->effectiveLocations();

        $locationsJson = $locations->map(fn (Location $loc) => [
            'id' => $loc->id,
            'name' => $loc->name,
            'address' => $loc->address,
            'latitude' => (float) $loc->latitude,
            'longitude' => (float) $loc->longitude,
            'radius_meters' => (int) $loc->radius_meters,
        ])->values();

        return view('user.attendance', [
            'user' => $user,
            'todayAttendance' => $todayAttendance,
            'schedule' => $schedule,
            'locations' => $locations,
            'locationsJson' => $locationsJson,
            'serverTimestamp' => now()->timestamp * 1000,
        ]);
    }

    // === BAGIAN PROSES SIMPAN ABSENSI MASUK & PULANG (CEK LOKASI + FOTO) === //
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:in,out'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'photo' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'latitude.required' => 'Lokasi GPS belum terdeteksi. Pastikan izin lokasi aktif.',
            'longitude.required' => 'Lokasi GPS belum terdeteksi. Pastikan izin lokasi aktif.',
            'photo.required' => 'Foto selfie wajib diambil dari kamera sebelum absen.',
        ]);

        $user = $request->user();
        $now = now();
        $today = $now->toDateString();
        $lat = (float) $validated['latitude'];
        $lng = (float) $validated['longitude'];

        // 1. Validasi Lokasi (Geofencing Server-Side)
        $locations = $user->effectiveLocations();
        if ($locations->isEmpty()) {
            return response()->json([
                'ok' => false,
                'message' => 'Belum ada lokasi absensi aktif yang diatur Admin. Silakan hubungi Admin.',
            ], 422);
        }

        $nearestLocation = null;
        $nearestDistance = PHP_INT_MAX;

        foreach ($locations as $loc) {
            $distance = $loc->distanceTo($lat, $lng);
            if ($distance < $nearestDistance) {
                $nearestDistance = $distance;
                $nearestLocation = $loc;
            }
        }

        if ($nearestDistance > $nearestLocation->radius_meters) {
            return response()->json([
                'ok' => false,
                'message' => "Anda berada di luar area absensi {$nearestLocation->name}. Jarak Anda saat ini {$nearestDistance} meter (maksimal {$nearestLocation->radius_meters} meter).",
                'distance' => $nearestDistance,
                'max_radius' => $nearestLocation->radius_meters,
            ], 422);
        }

        // 2. Cek kondisi absen hari ini
        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        if ($validated['type'] === 'in' && $attendance && $attendance->check_in_at) {
            return response()->json([
                'ok' => false,
                'message' => 'Anda sudah melakukan absen masuk hari ini pada pukul ' . $attendance->check_in_at->format('H:i') . '.',
            ], 422);
        }

        if ($validated['type'] === 'out') {
            if (! $attendance || ! $attendance->check_in_at) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Anda belum melakukan absen masuk hari ini.',
                ], 422);
            }
            if ($attendance->check_out_at) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Anda sudah melakukan absen pulang hari ini pada pukul ' . $attendance->check_out_at->format('H:i') . '.',
                ], 422);
            }
        }

        // 3. Simpan Foto Selfie dari Base64
        $photoPath = $this->storeBase64Photo($validated['photo'], $user->id, $validated['type']);
        if (! $photoPath) {
            return response()->json([
                'ok' => false,
                'message' => 'Format foto tidak valid atau ukuran terlalu besar (maksimal 5 MB). Silakan ambil ulang foto.',
            ], 422);
        }

        $schedule = $user->effectiveSchedule();

        // 4. Simpan Absen Masuk atau Pulang
        if ($validated['type'] === 'in') {
            $checkInStatus = Attendance::STATUS_ON_TIME;
            $lateMinutes = 0;

            if ($schedule && $schedule->check_in_time) {
                $scheduledIn = Carbon::parse($today . ' ' . $schedule->check_in_time);
                $deadline = $scheduledIn->copy()->addMinutes((int) $schedule->late_tolerance_minutes);

                if ($now->greaterThan($deadline)) {
                    $checkInStatus = Attendance::STATUS_LATE;
                    $lateMinutes = (int) $scheduledIn->diffInMinutes($now);
                }
            }

            $attendance = Attendance::create([
                'user_id' => $user->id,
                'location_id' => $nearestLocation->id,
                'schedule_id' => $schedule?->id,
                'date' => $today,
                'check_in_at' => $now,
                'check_in_lat' => $lat,
                'check_in_lng' => $lng,
                'check_in_distance' => $nearestDistance,
                'check_in_photo' => $photoPath,
                'check_in_status' => $checkInStatus,
                'late_minutes' => $lateMinutes,
                'notes' => $validated['notes'] ?? null,
            ]);

            $statusText = $checkInStatus === Attendance::STATUS_LATE
                ? "Terlambat {$lateMinutes} menit"
                : 'Tepat Waktu';

            return response()->json([
                'ok' => true,
                'message' => "Absen masuk berhasil pada {$now->format('H:i')} ({$statusText}) di {$nearestLocation->name} ({$nearestDistance}m).",
            ]);
        }

        // Check-out
        $checkOutStatus = Attendance::CHECKOUT_NORMAL;
        if ($schedule && $schedule->check_out_time) {
            $scheduledOut = Carbon::parse($today . ' ' . $schedule->check_out_time);
            if ($now->lessThan($scheduledOut)) {
                $checkOutStatus = Attendance::CHECKOUT_EARLY;
            }
        }

        $attendance->update([
            'check_out_at' => $now,
            'check_out_lat' => $lat,
            'check_out_lng' => $lng,
            'check_out_distance' => $nearestDistance,
            'check_out_photo' => $photoPath,
            'check_out_status' => $checkOutStatus,
            'notes' => ($validated['notes'] ?? null) ?: $attendance->notes,
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Absen pulang berhasil pada {$now->format('H:i')} di {$nearestLocation->name} ({$nearestDistance}m).",
        ]);
    }

    // === BAGIAN RIWAYAT ABSENSI BULANAN PEGAWAI === //
    public function history(Request $request): View
    {
        $user = $request->user();
        $month = $request->string('month')->toString();

        if (! preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = now()->format('Y-m');
        }

        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $attendances = Attendance::with(['location', 'schedule'])
            ->where('user_id', $user->id)
            ->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->orderByDesc('date')
            ->get();

        $summary = [
            'total' => $attendances->count(),
            'on_time' => $attendances->where('check_in_status', Attendance::STATUS_ON_TIME)->count(),
            'late' => $attendances->where('check_in_status', Attendance::STATUS_LATE)->count(),
            'completed' => $attendances->whereNotNull('check_out_at')->count(),
        ];

        return view('user.history', [
            'user' => $user,
            'month' => $month,
            'monthLabel' => $start->translatedFormat('F Y'),
            'attendances' => $attendances,
            'summary' => $summary,
        ]);
    }

    // === BAGIAN PROFIL PEGAWAI === //
    public function profile(Request $request): View
    {
        $user = $request->user();

        return view('user.profile', [
            'user' => $user,
            'schedule' => $user->effectiveSchedule(),
            'locations' => $user->effectiveLocations(),
        ]);
    }

    // === BAGIAN UBAH PASSWORD PEGAWAI === //
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user = $request->user();
        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Password lama tidak sesuai.']);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Password berhasil diperbarui.');
    }

    private function storeBase64Photo(string $dataUrl, int $userId, string $type): ?string
    {
        if (! preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $dataUrl, $matches)) {
            return null;
        }

        $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
        $binary = base64_decode($matches[2], true);

        if ($binary === false || strlen($binary) > 5 * 1024 * 1024 || strlen($binary) < 500) {
            return null;
        }

        $directory = 'attendances/' . now()->format('Y/m');
        $filename = sprintf('%d_%s_%s_%s.%s', $userId, $type, now()->format('Ymd_His'), Str::random(6), $ext);
        $path = $directory . '/' . $filename;

        Storage::disk('public')->put($path, $binary);

        return $path;
    }
}
