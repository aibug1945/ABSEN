{{-- // HALAMAN LOGIN PENGGUNA & ADMIN // --}}
@extends('layouts.guest')

@section('title', 'Masuk — Absensi Online')

@section('content')
    <div class="mb-5">
        <h2 class="text-lg font-bold text-slate-900">Masuk ke Akun</h2>
        <p class="text-xs text-slate-500 mt-0.5">Gunakan email dan password yang sudah terdaftar.</p>
    </div>

    {{-- // FORM LOGIN // --}}
    <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
        @csrf

        {{-- // INPUT EMAIL // --}}
        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                   placeholder="nama@email.com"
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none transition">
            @error('email')
                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- // INPUT PASSWORD // --}}
        <div>
            <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
            <input id="password" type="password" name="password" required
                   placeholder="Masukkan password"
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none transition">
            @error('password')
                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- // INGAT SAYA & TAUTAN LUPA PASSWORD // --}}
        <div class="flex items-center justify-between gap-2">
            <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                <input type="checkbox" name="remember" value="1"
                       class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span>Ingat saya di perangkat ini</span>
            </label>
            <a href="{{ route('password.forgot') }}" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700">
                Lupa password?
            </a>
        </div>

        {{-- // TOMBOL MASUK // --}}
        <button type="submit"
                class="w-full rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-[0.99] text-white font-semibold py-2.5 text-sm shadow-sm transition cursor-pointer">
            Masuk
        </button>
    </form>

    {{-- // TAUTAN PENDAFTARAN AKUN BARU // --}}
    <div class="mt-6 pt-5 border-t border-slate-100 text-center text-sm text-slate-600">
        Belum punya akun pegawai?
        <a href="{{ route('register') }}" class="font-semibold text-emerald-600 hover:text-emerald-700">
            Daftar Sekarang
        </a>
    </div>
@endsection
