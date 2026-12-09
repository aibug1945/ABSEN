{{-- // HALAMAN PROFIL PEGAWAI (DESAIN HP) // --}}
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

    {{-- // TOMBOL KELUAR (LOGOUT) // --}}
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit"
                class="w-full py-3 rounded-2xl bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 font-semibold text-xs transition cursor-pointer">
            Keluar dari Akun
        </button>
    </form>
@endsection
