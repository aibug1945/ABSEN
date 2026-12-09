<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->resolveFilters($request);
        $query = $this->buildQuery($filters);

        $summary = [
            'total' => (clone $query)->count(),
            'on_time' => (clone $query)->where('check_in_status', Attendance::STATUS_ON_TIME)->count(),
            'late' => (clone $query)->where('check_in_status', Attendance::STATUS_LATE)->count(),
            'checked_out' => (clone $query)->whereNotNull('check_out_at')->count(),
        ];

        $attendances = $query
            ->orderByDesc('date')
            ->orderByDesc('check_in_at')
            ->paginate(20)
            ->withQueryString();

        $users = User::where('role', User::ROLE_USER)
            ->where('status', User::STATUS_APPROVED)
            ->orderBy('name')
            ->get(['id', 'name', 'category']);

        return view('admin.attendances.index', [
            'attendances' => $attendances,
            'filters' => $filters,
            'summary' => $summary,
            'users' => $users,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->resolveFilters($request);
        $records = $this->buildQuery($filters)
            ->orderBy('date')
            ->orderBy('check_in_at')
            ->get();

        $catSlug = $filters['category'] === 'all' ? 'semua' : $filters['category'];
        $filename = sprintf('rekap-absensi-%s-%s-sd-%s.csv', $catSlug, $filters['start_date'], $filters['end_date']);

        return response()->streamDownload(function () use ($records) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel langsung membaca karakter dengan benar
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Tanggal',
                'Nama Pegawai',
                'Email',
                'Kategori',
                'Lokasi Absen',
                'Jadwal',
                'Jam Masuk',
                'Status Masuk',
                'Terlambat (Menit)',
                'Jarak Masuk (m)',
                'Jam Pulang',
                'Status Pulang',
                'Jarak Pulang (m)',
                'Catatan',
            ]);

            foreach ($records as $row) {
                fputcsv($out, [
                    $row->date?->format('Y-m-d') ?? '-',
                    $row->user?->name ?? '-',
                    $row->user?->email ?? '-',
                    $row->user?->categoryLabel() ?? '-',
                    $row->location?->name ?? '-',
                    $row->schedule?->name ?? '-',
                    $row->check_in_at?->format('H:i:s') ?? '-',
                    $row->checkInStatusLabel(),
                    $row->late_minutes ?? 0,
                    $row->check_in_distance ?? '-',
                    $row->check_out_at?->format('H:i:s') ?? '-',
                    $row->checkOutStatusLabel(),
                    $row->check_out_distance ?? '-',
                    $row->notes ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function print(Request $request): View
    {
        $filters = $this->resolveFilters($request);
        $records = $this->buildQuery($filters)
            ->orderBy('date')
            ->orderBy('check_in_at')
            ->get();

        $categoryLabel = match ($filters['category']) {
            User::CATEGORY_POS_BAKUM => 'Pos Bakum',
            User::CATEGORY_OUTSOURCING => 'Outsourcing',
            default => 'Semua Kategori (Pos Bakum & Outsourcing)',
        };

        return view('admin.attendances.print', [
            'attendances' => $records,
            'filters' => $filters,
            'categoryLabel' => $categoryLabel,
            'summary' => [
                'total' => $records->count(),
                'on_time' => $records->where('check_in_status', Attendance::STATUS_ON_TIME)->count(),
                'late' => $records->where('check_in_status', Attendance::STATUS_LATE)->count(),
            ],
        ]);
    }

    public function destroy(Attendance $attendance): RedirectResponse
    {
        if ($attendance->check_in_photo) {
            Storage::disk('public')->delete($attendance->check_in_photo);
        }
        if ($attendance->check_out_photo) {
            Storage::disk('public')->delete($attendance->check_out_photo);
        }

        $attendance->delete();

        return back()->with('success', 'Data absensi berhasil dihapus.');
    }

    private function resolveFilters(Request $request): array
    {
        $startDate = $request->string('start_date')->toString();
        $endDate = $request->string('end_date')->toString();

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $startDate = Carbon::now()->startOfMonth()->toDateString();
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            $endDate = Carbon::now()->toDateString();
        }

        $category = $request->string('category', 'all')->toString();
        if (! in_array($category, ['all', User::CATEGORY_POS_BAKUM, User::CATEGORY_OUTSOURCING], true)) {
            $category = 'all';
        }

        $status = $request->string('status', 'all')->toString();
        if (! in_array($status, ['all', Attendance::STATUS_ON_TIME, Attendance::STATUS_LATE], true)) {
            $status = 'all';
        }

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'category' => $category,
            'status' => $status,
            'user_id' => $request->integer('user_id') ?: null,
        ];
    }

    private function buildQuery(array $filters): Builder
    {
        $query = Attendance::with(['user', 'location', 'schedule'])
            ->whereDate('date', '>=', $filters['start_date'])
            ->whereDate('date', '<=', $filters['end_date']);

        if ($filters['category'] !== 'all') {
            $query->whereHas('user', fn ($q) => $q->where('category', $filters['category']));
        }

        if ($filters['user_id']) {
            $query->where('user_id', $filters['user_id']);
        }

        if ($filters['status'] !== 'all') {
            $query->where('check_in_status', $filters['status']);
        }

        return $query;
    }
}
