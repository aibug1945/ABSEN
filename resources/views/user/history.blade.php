{{-- // HALAMAN RIWAYAT ABSENSI PEGAWAI (DESAIN HP) // --}}
@extends('layouts.user')

@section('title', 'Riwayat Absensi')

@section('header-extra')
    {{-- // FILTER BULAN RIWAYAT // --}}
    <form method="GET" action="{{ route('user.history') }}" class="mt-4 flex items-center gap-2">
        <input type="month" name="month" value="{{ $month }}"
               onchange="this.form.submit()"
               class="flex-1 rounded-xl bg-white/10 border border-white/20 px-3 py-2 text-xs text-white focus:outline-none focus:border-emerald-400">
        <button type="submit"
                class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-xs font-semibold text-white cursor-pointer">
            Tampilkan
        </button>
    </form>
@endsection

@section('content')
    {{-- // RINGKASAN KEHADIRAN BULAN TERPILIH // --}}
    <div class="grid grid-cols-3 gap-2.5">
        <div class="bg-white rounded-2xl p-3 border border-slate-200 text-center">
            <div class="text-lg font-bold text-slate-900">{{ $summary['total'] }}</div>
            <div class="text-[11px] text-slate-500">Total Hadir</div>
        </div>
        <div class="bg-white rounded-2xl p-3 border border-slate-200 text-center">
            <div class="text-lg font-bold text-emerald-600">{{ $summary['on_time'] }}</div>
            <div class="text-[11px] text-slate-500">Tepat Waktu</div>
        </div>
        <div class="bg-white rounded-2xl p-3 border border-slate-200 text-center">
            <div class="text-lg font-bold text-amber-600">{{ $summary['late'] }}</div>
            <div class="text-[11px] text-slate-500">Terlambat</div>
        </div>
    </div>

    {{-- // DAFTAR RIWAYAT ABSENSI HARIAN // --}}
    <div class="space-y-3" x-data="{ previewImg: null }">
        <div class="text-xs font-semibold text-slate-500 px-1">Riwayat Bulan {{ $monthLabel }}</div>

        @forelse($attendances as $item)
            <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3 shadow-xs">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm font-bold text-slate-900">{{ $item->date->translatedFormat('l, d M Y') }}</div>
                        <div class="text-[11px] text-slate-500">{{ $item->location?->name ?? 'Lokasi Kantor' }}</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold {{ $item->check_in_status === 'terlambat' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                        {{ $item->checkInStatusLabel() }}
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-2 border-t border-slate-100 text-xs">
                    <div class="flex items-center gap-2.5">
                        @if($item->checkInPhotoUrl())
                            <img src="{{ $item->checkInPhotoUrl() }}" alt="Masuk"
                                 @click="previewImg = '{{ $item->checkInPhotoUrl() }}'"
                                 class="w-11 h-11 rounded-xl object-cover border border-slate-200 cursor-pointer shrink-0">
                        @endif
                        <div>
                            <div class="text-[10px] text-slate-400">Masuk</div>
                            <div class="font-bold text-slate-800">{{ $item->check_in_at?->format('H:i') ?? '-' }}</div>
                            @if($item->check_in_distance !== null)
                                <div class="text-[10px] text-slate-400">{{ $item->check_in_distance }} m</div>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5">
                        @if($item->checkOutPhotoUrl())
                            <img src="{{ $item->checkOutPhotoUrl() }}" alt="Pulang"
                                 @click="previewImg = '{{ $item->checkOutPhotoUrl() }}'"
                                 class="w-11 h-11 rounded-xl object-cover border border-slate-200 cursor-pointer shrink-0">
                        @endif
                        <div>
                            <div class="text-[10px] text-slate-400">Pulang</div>
                            <div class="font-bold text-slate-800">{{ $item->check_out_at?->format('H:i') ?? 'Belum' }}</div>
                            @if($item->check_out_distance !== null)
                                <div class="text-[10px] text-slate-400">{{ $item->check_out_distance }} m</div>
                            @endif
                        </div>
                    </div>
                </div>

                @if($item->notes)
                    <div class="text-[11px] text-slate-500 bg-slate-50 rounded-xl px-3 py-2">
                        Catatan: {{ $item->notes }}
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-xs text-slate-500">
                Belum ada riwayat absensi pada bulan {{ $monthLabel }}.
            </div>
        @endforelse

        {{-- // MODAL PREVIEW FOTO BESAR // --}}
        <div x-show="previewImg" x-cloak @click="previewImg = null"
             class="fixed inset-0 z-50 bg-slate-900/80 flex items-center justify-center p-4">
            <img :src="previewImg" alt="Preview Foto" class="max-w-full max-h-[85vh] rounded-2xl shadow-2xl">
        </div>
    </div>
@endsection
