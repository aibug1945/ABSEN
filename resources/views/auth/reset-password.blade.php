{{-- // HALAMAN LUPA PASSWORD - TAHAP 2: BUAT PASSWORD BARU // --}}
@extends('layouts.guest')

@section('title', 'Buat Password Baru — Absensi Online')

@section('content')
    <div class="mb-5">
        <div class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-full mb-2">
            Langkah 2 dari 2
        </div>
        <h2 class="text-lg font-bold text-slate-900">Buat Password Baru</h2>
        <p class="text-xs text-slate-500 mt-0.5">Akun Anda sudah terverifikasi. Silakan masukkan password baru.</p>
    </div>

    {{-- // INFO AKUN YANG TERVERIFIKASI // --}}
    <div class="mb-4 rounded-xl bg-slate-50 border border-slate-200 p-3.5 text-xs space-y-1">
        <div class="font-bold text-slate-900">{{ $user->name }}</div>
        <div class="text-slate-600">{{ $user->email }} &bull; <span class="font-semibold">{{ $user->categoryLabel() }}</span></div>
    </div>

    {{-- // FORM INPUT PASSWORD BARU // --}}
    <form method="POST" action="{{ route('password.reset.update') }}" class="space-y-4">
        @csrf

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password Baru</label>
            <input id="password" type="password" name="password" required autofocus
                   placeholder="Minimal 6 karakter"
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none transition">
            @error('password')
                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Ulangi Password Baru</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required
                   placeholder="Ketik ulang password baru"
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none transition">
        </div>

        <button type="submit"
                class="w-full rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-[0.99] text-white font-semibold py-2.5 text-sm shadow-sm transition cursor-pointer">
            Simpan Password Baru
        </button>
    </form>

    {{-- // TAUTAN BATAL // --}}
    <div class="mt-6 pt-5 border-t border-slate-100 text-center text-sm text-slate-600">
        <a href="{{ route('login') }}" class="font-semibold text-slate-500 hover:text-slate-800">
            Batal &amp; Kembali ke Login
        </a>
    </div>
@endsection
