<?php

use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\LocationController as AdminLocationController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\User\AttendanceController as UserAttendanceController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// === HALAMAN UTAMA (ARAHKAN KE LOGIN / DASHBOARD / ABSENSI) === //
Route::get('/', function () {
    if (Auth::check()) {
        return Auth::user()->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('user.attendance.index');
    }

    return redirect()->route('login');
});

// === RUTE AUTENTIKASI (LOGIN, PENDAFTARAN & LUPA PASSWORD) === //
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');

    // Lupa Password (Tahap 1: Verifikasi Nama-Email-Kategori, Tahap 2: Buat Password Baru)
    Route::get('/lupa-password', [AuthController::class, 'showForgotPassword'])->name('password.forgot');
    Route::post('/lupa-password', [AuthController::class, 'verifyForgotPassword'])->middleware('throttle:10,1')->name('password.forgot.verify');
    Route::get('/lupa-password/reset', [AuthController::class, 'showResetPassword'])->name('password.reset.form');
    Route::post('/lupa-password/reset', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.reset.update');
});

// === RUTE KELUAR (LOGOUT) === //
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// === RUTE PEGAWAI (ISI ABSENSI, RIWAYAT, PROFIL - DESAIN HP) === //
Route::middleware(['auth', 'approved.user'])->group(function () {
    Route::get('/absensi', [UserAttendanceController::class, 'index'])->name('user.attendance.index');
    Route::post('/absensi', [UserAttendanceController::class, 'store'])->name('user.attendance.store');
    Route::get('/riwayat', [UserAttendanceController::class, 'history'])->name('user.history');
    Route::get('/profil', [UserAttendanceController::class, 'profile'])->name('user.profile');
});

// === RUTE ADMIN (KELOLA PEGAWAI, LOKASI, JADWAL, REKAP - DESAIN LAPTOP) === //
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Pegawai & Approval
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
    Route::post('/users/{user}/approve', [AdminUserController::class, 'approve'])->name('users.approve');
    Route::post('/users/{user}/reject', [AdminUserController::class, 'reject'])->name('users.reject');
    Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

    // Lokasi Absensi & Atur Radius
    Route::get('/locations', [AdminLocationController::class, 'index'])->name('locations.index');
    Route::post('/locations', [AdminLocationController::class, 'store'])->name('locations.store');
    Route::put('/locations/{location}', [AdminLocationController::class, 'update'])->name('locations.update');
    Route::patch('/locations/{location}/radius', [AdminLocationController::class, 'updateRadius'])->name('locations.radius');
    Route::delete('/locations/{location}', [AdminLocationController::class, 'destroy'])->name('locations.destroy');

    // Jadwal / Shift
    Route::get('/schedules', [AdminScheduleController::class, 'index'])->name('schedules.index');
    Route::post('/schedules', [AdminScheduleController::class, 'store'])->name('schedules.store');
    Route::put('/schedules/{schedule}', [AdminScheduleController::class, 'update'])->name('schedules.update');
    Route::delete('/schedules/{schedule}', [AdminScheduleController::class, 'destroy'])->name('schedules.destroy');

    // Rekap & Laporan Absensi
    Route::get('/attendances', [AdminAttendanceController::class, 'index'])->name('attendances.index');
    Route::get('/attendances/export', [AdminAttendanceController::class, 'export'])->name('attendances.export');
    Route::get('/attendances/print', [AdminAttendanceController::class, 'print'])->name('attendances.print');
    Route::delete('/attendances/{attendance}', [AdminAttendanceController::class, 'destroy'])->name('attendances.destroy');
});
