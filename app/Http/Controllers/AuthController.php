<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\UniquePassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    // === BAGIAN HALAMAN & PROSES LOGIN === //
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()->isAdmin()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('user.attendance.index');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau password salah.']);
        }

        $request->session()->regenerate();
        $user = Auth::user();

        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        if ($user->isPending()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->with('warning', 'Akun Anda sedang menunggu persetujuan Admin. Silakan hubungi Admin atau coba lagi nanti.');
        }

        if ($user->isRejected()) {
            $reason = $user->rejection_reason;
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Pendaftaran akun Anda ditolak oleh Admin.' . ($reason ? ' Alasan: ' . $reason : ''));
        }

        return redirect()->intended(route('user.attendance.index'));
    }

    // === BAGIAN HALAMAN & PROSES PENDAFTARAN AKUN MANDIRI === //
    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()->isAdmin()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('user.attendance.index');
        }

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed', new UniquePassword()],
            'category' => ['required', Rule::in([User::CATEGORY_POS_BAKUM, User::CATEGORY_OUTSOURCING])],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'category.required' => 'Kategori pegawai wajib dipilih.',
            'category.in' => 'Kategori harus Pos Bakum atau Outsourcing.',
        ]);

        User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => User::ROLE_USER,
            'category' => $validated['category'],
            'status' => User::STATUS_PENDING,
        ]);

        return redirect()->route('login')
            ->with('success', 'Pendaftaran berhasil! Akun Anda sedang menunggu persetujuan Admin sebelum dapat digunakan untuk absensi.');
    }

    // === BAGIAN LUPA PASSWORD (VERIFIKASI NAMA, EMAIL, KATEGORI -> BUAT PASSWORD BARU) === //
    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function verifyForgotPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'category' => ['required', Rule::in([User::CATEGORY_POS_BAKUM, User::CATEGORY_OUTSOURCING])],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'category.required' => 'Kategori pegawai wajib dipilih.',
        ]);

        $email = strtolower(trim($validated['email']));
        $name = mb_strtolower(trim($validated['name']));

        $user = User::where('role', User::ROLE_USER)
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('category', $validated['category'])
            ->first();

        if (! $user || mb_strtolower(trim($user->name)) !== $name) {
            return back()
                ->withInput($request->only('name', 'email', 'category'))
                ->with('error', 'Data tidak cocok. Pastikan Nama Lengkap, Email, dan Kategori sesuai dengan akun yang terdaftar.');
        }

        $request->session()->put('password_reset_user_id', $user->id);
        $request->session()->put('password_reset_expires_at', now()->addMinutes(10)->timestamp);

        return redirect()->route('password.reset.form')
            ->with('success', 'Data akun terverifikasi! Silakan buat password baru Anda.');
    }

    public function showResetPassword(Request $request): View|RedirectResponse
    {
        $user = $this->resolveResetSessionUser($request);
        if (! $user) {
            return redirect()->route('password.forgot')
                ->with('warning', 'Sesi verifikasi tidak ditemukan atau sudah habis. Silakan isi data akun kembali.');
        }

        return view('auth.reset-password', [
            'user' => $user,
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $user = $this->resolveResetSessionUser($request);
        if (! $user) {
            return redirect()->route('password.forgot')
                ->with('warning', 'Sesi verifikasi sudah habis. Silakan verifikasi ulang data akun Anda.');
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed', new UniquePassword($user->id)],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        if (Hash::check($validated['password'], $user->password)) {
            return back()->withErrors([
                'password' => 'Password baru tidak boleh sama dengan password lama.',
            ]);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        $request->session()->forget(['password_reset_user_id', 'password_reset_expires_at']);

        return redirect()->route('login')
            ->with('success', 'Password berhasil diperbarui! Silakan masuk menggunakan password baru Anda.');
    }

    private function resolveResetSessionUser(Request $request): ?User
    {
        $userId = $request->session()->get('password_reset_user_id');
        $expiresAt = $request->session()->get('password_reset_expires_at');

        if (! $userId || ! $expiresAt || now()->timestamp > (int) $expiresAt) {
            $request->session()->forget(['password_reset_user_id', 'password_reset_expires_at']);
            return null;
        }

        return User::where('id', $userId)
            ->where('role', User::ROLE_USER)
            ->first();
    }

    // === BAGIAN PROSES KELUAR (LOGOUT) === //
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar.');
    }
}
