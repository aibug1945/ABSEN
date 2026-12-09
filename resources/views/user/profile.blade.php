{{-- // HALAMAN PROFIL PEGAWAI & GANTI PASSWORD (DESAIN HP) // --}}
@extends('layouts.user')

@section('title', 'Profil Pegawai')

@section('content')
    {{-- // INFORMASI AKUN PEGAWAI // --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3 shadow-xs">
        <h2 class="text-sm font-bold text-slate-900">Informasi Akun</h2>
        <div class="divide-y divide-slate-100 text-xs">
            <div class="py-2.5 flex justify-between gap-4">
                <span class="text-slate-500">Nama Lengkap</span>
                <span class="font-semibold text-slate-900 text-right">{{ $user->name }}</span>
            </div>
            <div class="py-2.5 flex justify-between gap-4">
                <span class="text-slate-500">Email</span>
                <span class="font-semibold text-slate-900 text-right">{{ $user->email }}</span>
            </div>
            <div class="py-2.5 flex justify-between gap-4">
                <span class="text-slate-500">Kategori</span>
                <span class="font-semibold text-slate-900">{{ $user->categoryLabel() }}</span>
            </div>
            <div class="py-2.5 flex justify-between gap-4">
                <span class="text-slate-500">Jadwal Aktif</span>
                <span class="font-semibold text-slate-900 text-right">
                    @if($schedule)
                        {{ $schedule->name }} ({{ $schedule->check_in_time }}–{{ $schedule->check_out_time }})
                    @else
                        Belum diatur
                    @endif
                </span>
            </div>
            <div class="py-2.5 flex justify-between gap-4">
                <span class="text-slate-500">Lokasi Absen</span>
                <span class="font-semibold text-slate-900 text-right">
                    {{ $locations->pluck('name')->implode(', ') ?: 'Belum diatur' }}
                </span>
            </div>
        </div>
    </div>

    {{-- // FORM UBAH PASSWORD // --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3 shadow-xs">
        <h2 class="text-sm font-bold text-slate-900">Ubah Password</h2>

        <form method="POST" action="{{ route('user.profile.password') }}" class="space-y-3">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Password Lama</label>
                <input type="password" name="current_password" required
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                @error('current_password')
                    <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Password Baru</label>
                <input type="password" name="password" required
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                @error('password')
                    <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Ulangi Password Baru</label>
                <input type="password" name="password_confirmation" required
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
            </div>

            <button type="submit"
                    class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer transition">
                Simpan Password Baru
            </button>
        </form>
    </div>

    {{-- // TOMBOL KELUAR (LOGOUT) // --}}
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit"
                class="w-full py-3 rounded-2xl bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 font-semibold text-xs transition cursor-pointer">
            Keluar dari Akun
        </button>
    </form>
@endsection
