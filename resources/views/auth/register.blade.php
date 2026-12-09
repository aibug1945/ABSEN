{{-- // HALAMAN PENDAFTARAN AKUN PEGAWAI (NAMA, EMAIL, PASSWORD, KATEGORI) // --}}
@extends('layouts.guest')

@section('title', 'Daftar Akun — Absensi Online')

@section('content')
    <div class="mb-5">
        <h2 class="text-lg font-bold text-slate-900">Pendaftaran Akun Pegawai</h2>
        <p class="text-xs text-slate-500 mt-0.5">Setelah mendaftar, akun akan diverifikasi terlebih dahulu oleh Admin.</p>
    </div>

    {{-- // FORM PENDAFTARAN MANDIRI // --}}
    <form method="POST" action="{{ route('register.post') }}" class="space-y-4">
        @csrf

        {{-- // INPUT NAMA LENGKAP // --}}
        <div>
            <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus
                   placeholder="Contoh: Budi Santoso"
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

        {{-- // PILIHAN KATEGORI PEGAWAI: POS BAKUM ATAU OUTSOURCING // --}}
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

        {{-- // INPUT PASSWORD & KONFIRMASI // --}}
        <div>
            <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
            <input id="password" type="password" name="password" required
                   placeholder="Minimal 6 karakter"
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none transition">
            @error('password')
                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Ulangi Password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required
                   placeholder="Ketik ulang password"
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none transition">
        </div>

        {{-- // TOMBOL DAFTAR // --}}
        <button type="submit"
                class="w-full rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-[0.99] text-white font-semibold py-2.5 text-sm shadow-sm transition cursor-pointer">
            Daftar Akun
        </button>
    </form>

    {{-- // TAUTAN KEMBALI KE LOGIN // --}}
    <div class="mt-6 pt-5 border-t border-slate-100 text-center text-sm text-slate-600">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-emerald-600 hover:text-emerald-700">
            Masuk di sini
        </a>
    </div>
@endsection
