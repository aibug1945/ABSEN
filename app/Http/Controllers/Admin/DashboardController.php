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
        $checkedOutTodayAll = Attendance::whereDate('date', $today)
            ->whereNotNull('check_out_at')
            ->count();

        $presentPosBakum = Attendance::whereDate('date', $today)
            ->whereHas('user', fn ($q) => $q->where('category', User::CATEGORY_POS_BAKUM))
            ->count();

        $presentOutsourcing = Attendance::whereDate('date', $today)
            ->whereHas('user', fn ($q) => $q->where('category', User::CATEGORY_OUTSOURCING))
            ->count();

        $accessUrls = $this->resolveMobileAccessUrls($request);

        return view('admin.dashboard', [
            'today' => $today,
            'selectedCategory' => $category,
            'primaryLocation' => Location::where('is_active', true)->orderBy('id')->first(),
            'accessUrls' => $accessUrls,
            'stats' => [
                'total_users' => $totalActiveUsers,
                'pos_bakum_users' => $posBakumUsers,
                'outsourcing_users' => $outsourcingUsers,
                'pending_users' => $pendingTotal,
                'present_today' => $presentTodayAll,
                'checked_out_today' => $checkedOutTodayAll,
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

    // === DETEKSI OTOMATIS LINK AKSES HP (IP JARINGAN KANTOR / HOSTING) === //
    private function resolveMobileAccessUrls(Request $request): array
    {
        $scheme = $request->getScheme();
        $port = $request->getPort();
        $portSuffix = (($scheme === 'http' && $port == 80) || ($scheme === 'https' && $port == 443))
            ? ''
            : ':' . $port;

        $urls = [];
        $currentHost = $request->getHost();

        // Jika sudah diakses lewat domain publik / hosting / Cloudflare Tunnel
        if (! in_array($currentHost, ['localhost', '127.0.0.1', '::1'], true)) {
            $urls[] = [
                'label' => str_starts_with($scheme, 'https') ? 'Link Publik (HTTPS)' : 'Link Aktif Saat Ini',
                'url' => $scheme . '://' . $currentHost . $portSuffix,
            ];
        }

        // Deteksi otomatis semua IPv4 jaringan lokal (Wi-Fi / LAN) tanpa perlu ipconfig manual
        $hostname = gethostname() ?: '';
        $ips = $hostname !== '' ? (gethostbynamel($hostname) ?: []) : [];
        foreach ($ips as $ip) {
            if (str_starts_with($ip, '127.') || str_starts_with($ip, '169.254.')) {
                continue;
            }
            $candidate = 'http://' . $ip . $portSuffix;
            if (! collect($urls)->contains('url', $candidate)) {
                $urls[] = [
                    'label' => 'Jaringan Lokal / Wi-Fi',
                    'url' => $candidate,
                ];
            }
        }

        // Fallback hostname lokal (.local) yang tetap berlaku meski IP berubah
        if ($hostname !== '') {
            $localHostUrl = 'http://' . strtolower($hostname) . '.local' . $portSuffix;
            if (! collect($urls)->contains('url', $localHostUrl)) {
                $urls[] = [
                    'label' => 'Alamat Hostname (mDNS)',
                    'url' => $localHostUrl,
                ];
            }
        }

        if (empty($urls)) {
            $urls[] = [
                'label' => 'Lokal',
                'url' => $request->getSchemeAndHttpHost(),
            ];
        }

        return $urls;
    }
}
