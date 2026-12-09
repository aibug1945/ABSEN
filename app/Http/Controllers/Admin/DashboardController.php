<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Location;
use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $today = Carbon::today();
        $category = $request->string('category')->toString();

        $activeUsersQuery = User::where('role', User::ROLE_USER)
            ->where('status', User::STATUS_APPROVED);

        $totalActiveUsers = (clone $activeUsersQuery)->count();
        $posBakumUsers = (clone $activeUsersQuery)->where('category', User::CATEGORY_POS_BAKUM)->count();
        $outsourcingUsers = (clone $activeUsersQuery)->where('category', User::CATEGORY_OUTSOURCING)->count();

        $pendingUsers = User::where('role', User::ROLE_USER)
            ->where('status', User::STATUS_PENDING)
            ->latest()
            ->take(5)
            ->get();

        $pendingTotal = User::where('role', User::ROLE_USER)
            ->where('status', User::STATUS_PENDING)
            ->count();

        $todayAttendancesQuery = Attendance::with(['user', 'location'])
            ->whereDate('date', $today)
            ->whereHas('user', function ($q) use ($category) {
                $q->where('role', User::ROLE_USER);
                if (in_array($category, [User::CATEGORY_POS_BAKUM, User::CATEGORY_OUTSOURCING], true)) {
                    $q->where('category', $category);
                }
            });

        $todayAttendances = (clone $todayAttendancesQuery)
            ->orderByDesc('check_in_at')
            ->get();

        $presentTodayAll = Attendance::whereDate('date', $today)->count();
        $lateTodayAll = Attendance::whereDate('date', $today)
            ->where('check_in_status', Attendance::STATUS_LATE)
            ->count();

        $presentPosBakum = Attendance::whereDate('date', $today)
            ->whereHas('user', fn ($q) => $q->where('category', User::CATEGORY_POS_BAKUM))
            ->count();

        $presentOutsourcing = Attendance::whereDate('date', $today)
            ->whereHas('user', fn ($q) => $q->where('category', User::CATEGORY_OUTSOURCING))
            ->count();

        return view('admin.dashboard', [
            'today' => $today,
            'selectedCategory' => $category,
            'stats' => [
                'total_users' => $totalActiveUsers,
                'pos_bakum_users' => $posBakumUsers,
                'outsourcing_users' => $outsourcingUsers,
                'pending_users' => $pendingTotal,
                'present_today' => $presentTodayAll,
                'late_today' => $lateTodayAll,
                'absent_today' => max(0, $totalActiveUsers - $presentTodayAll),
                'present_pos_bakum' => $presentPosBakum,
                'present_outsourcing' => $presentOutsourcing,
                'active_locations' => Location::where('is_active', true)->count(),
                'active_schedules' => Schedule::where('is_active', true)->count(),
            ],
            'todayAttendances' => $todayAttendances,
            'pendingUsers' => $pendingUsers,
        ]);
    }
}
