{{-- // HALAMAN LUPA PASSWORD - TAHAP 1: VERIFIKASI NAMA, EMAIL & KATEGORI // --}}
@extends('layouts.guest')

@section('title', 'Lupa Password — Absensi Online')

@section('content')
    <div class="mb-5">
        <div class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-full mb-2">
            Langkah 1 dari 2
        </div>
        <h2 class="text-lg font-bold text-slate-900">Verifikasi Data Akun</h2>
        <p class="text-xs text-slate-500 mt-0.5">Masukkan Nama Lengkap, Email, dan Kategori yang sesuai dengan akun Anda untuk membuat password baru.</p>
    </div>

    {{-- // FORM VERIFIKASI LUPA PASSWORD // --}}
    <form method="POST" action="{{ route('password.forgot.verify') }}" class="space-y-4">
        @csrf

        {{-- // INPUT NAMA LENGKAP // --}}
        <div>
            <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus
                   placeholder="Masukkan nama sesuai akun"
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none transition">
            @error('name')
                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- // INPUT EMAIL // --}}
        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required
                   placeholder="nama@email.com"
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none transition">
            @error('email')
                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- // PILIHAN KATEGORI PEGAWAI // --}}
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Kategori Pegawai</label>
            <div class="grid grid-cols-2 gap-3">
                <label class="cursor-pointer">
                    <input type="radio" name="category" value="{{ \App\Models\User::CATEGORY_POS_BAKUM }}"
                           class="peer sr-only" {{ old('category') === \App\Models\User::CATEGORY_POS_BAKUM ? 'checked' : '' }} required>
                    <div class="rounded-xl border-2 border-slate-200 p-3 text-center transition peer-checked:border-indigo-600 peer-checked:bg-indigo-50/70 hover:border-slate-300">
                        <div class="text-sm font-bold text-slate-800">Pos Bakum</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Pos Bantuan Hukum</div>
                    </div>
                </label>

                <label class="cursor-pointer">
                    <input type="radio" name="category" value="{{ \App\Models\User::CATEGORY_OUTSOURCING }}"
                           class="peer sr-only" {{ old('category') === \App\Models\User::CATEGORY_OUTSOURCING ? 'checked' : '' }} required>
                    <div class="rounded-xl border-2 border-slate-200 p-3 text-center transition peer-checked:border-amber-500 peer-checked:bg-amber-50/70 hover:border-slate-300">
                        <div class="text-sm font-bold text-slate-800">Outsourcing</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Tenaga Alih Daya</div>
                    </div>
                </label>
            </div>
            @error('category')
                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- // TOMBOL LANJUT // --}}
        <button type="submit"
                class="w-full rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-[0.99] text-white font-semibold py-2.5 text-sm shadow-sm transition cursor-pointer">
            Lanjutkan Buat Password Baru
        </button>
    </form>

    {{-- // TAUTAN KEMBALI KE LOGIN // --}}
    <div class="mt-6 pt-5 border-t border-slate-100 text-center text-sm text-slate-600">
        Ingat password Anda?
        <a href="{{ route('login') }}" class="font-semibold text-emerald-600 hover:text-emerald-700">
            Kembali ke Login
        </a>
    </div>
@endsection
