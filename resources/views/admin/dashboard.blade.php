{{-- // HALAMAN DASHBOARD ADMIN (DESAIN LAPTOP / DESKTOP) // --}}
@extends('layouts.admin')

@section('title', 'Dashboard Admin')
@section('page-title', 'Dashboard Ringkasan')

@section('content')
    {{-- // KARTU STATISTIK RINGKAS HARI INI // --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Pegawai Aktif</div>
            <div class="text-3xl font-bold text-slate-900 mt-2">{{ $stats['total_users'] }}</div>
            <div class="mt-2 flex items-center gap-2 text-xs">
                <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 font-medium">Pos Bakum: {{ $stats['pos_bakum_users'] }}</span>
                <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-medium">Outsourcing: {{ $stats['outsourcing_users'] }}</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Hadir Hari Ini</div>
            <div class="text-3xl font-bold text-emerald-600 mt-2">{{ $stats['present_today'] }}</div>
            <div class="mt-2 text-xs text-slate-500">
                Pos Bakum: <strong>{{ $stats['present_pos_bakum'] }}</strong> &bull;
                Outsourcing: <strong>{{ $stats['present_outsourcing'] }}</strong>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Terlambat / Belum Absen</div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-bold text-amber-600">{{ $stats['late_today'] }}</span>
                <span class="text-slate-300">/</span>
                <span class="text-2xl font-bold text-slate-500">{{ $stats['absent_today'] }}</span>
            </div>
            <div class="mt-2 text-xs text-slate-500">Terlambat &bull; Belum absen masuk</div>
        </div>

        <a href="{{ route('admin.users.index', ['status' => 'pending']) }}"
           class="bg-white rounded-2xl border {{ $stats['pending_users'] > 0 ? 'border-amber-300 bg-amber-50/40' : 'border-slate-200' }} p-5 shadow-xs hover:border-emerald-400 transition block">
            <div class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Menunggu Approval</div>
            <div class="text-3xl font-bold {{ $stats['pending_users'] > 0 ? 'text-amber-600' : 'text-slate-900' }} mt-2">
                {{ $stats['pending_users'] }}
            </div>
            <div class="mt-2 text-xs text-emerald-700 font-medium">Klik untuk verifikasi akun &rarr;</div>
        </a>
    </div>

    {{-- // BAGIAN PENDAFTAR BARU YANG MENUNGGU PERSETUJUAN // --}}
    @if($pendingUsers->isNotEmpty())
        <div class="bg-white rounded-2xl border border-amber-200 shadow-xs overflow-hidden">
            <div class="px-5 py-4 bg-amber-50/60 border-b border-amber-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Pendaftar Menunggu Persetujuan</h2>
                    <p class="text-xs text-slate-600">Verifikasi kategori dan aktifkan akun agar pegawai bisa absen.</p>
                </div>
                <a href="{{ route('admin.users.index', ['status' => 'pending']) }}"
                   class="text-xs font-semibold text-emerald-700 hover:underline">Lihat Semua</a>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach($pendingUsers as $pUser)
                    <div class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="font-semibold text-sm text-slate-900">{{ $pUser->name }}</div>
                            <div class="text-xs text-slate-500">{{ $pUser->email }} &bull; Daftar {{ $pUser->created_at->diffForHumans() }}</div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $pUser->category === 'pos_bakum' ? 'bg-indigo-100 text-indigo-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $pUser->categoryLabel() }}
                            </span>
                            <form method="POST" action="{{ route('admin.users.approve', $pUser) }}">
                                @csrf
                                <button type="submit"
                                        class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer transition">
                                    Setujui
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.users.reject', $pUser) }}"
                                  onsubmit="return confirm('Tolak pendaftaran {{ $pUser->name }}?')">
                                @csrf
                                <button type="submit"
                                        class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold cursor-pointer transition">
                                    Tolak
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- // TABEL AKTIVITAS ABSENSI HARI INI // --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">Absensi Hari Ini</h2>
                <p class="text-xs text-slate-500">{{ $today->translatedFormat('l, d F Y') }}</p>
            </div>

            {{-- // FILTER KATEGORI CEPAT // --}}
            <div class="flex items-center gap-1.5 bg-slate-100 p-1 rounded-xl text-xs">
                <a href="{{ route('admin.dashboard') }}"
                   class="px-3 py-1.5 rounded-lg font-medium transition {{ $selectedCategory === '' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Semua
                </a>
                <a href="{{ route('admin.dashboard', ['category' => 'pos_bakum']) }}"
                   class="px-3 py-1.5 rounded-lg font-medium transition {{ $selectedCategory === 'pos_bakum' ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Pos Bakum
                </a>
                <a href="{{ route('admin.dashboard', ['category' => 'outsourcing']) }}"
                   class="px-3 py-1.5 rounded-lg font-medium transition {{ $selectedCategory === 'outsourcing' ? 'bg-white text-amber-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Outsourcing
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">Pegawai</th>
                        <th class="px-5 py-3">Kategori</th>
                        <th class="px-5 py-3">Lokasi</th>
                        <th class="px-5 py-3">Jam Masuk</th>
                        <th class="px-5 py-3">Jam Pulang</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($todayAttendances as $att)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if($att->checkInPhotoUrl())
                                        <img src="{{ $att->checkInPhotoUrl() }}" alt="Foto"
                                             class="w-9 h-9 rounded-full object-cover border border-slate-200 shrink-0">
                                    @endif
                                    <div>
                                        <div class="font-semibold text-slate-900">{{ $att->user?->name }}</div>
                                        <div class="text-xs text-slate-500">{{ $att->user?->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $att->user?->category === 'pos_bakum' ? 'bg-indigo-100 text-indigo-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $att->user?->categoryLabel() }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">
                                <div>{{ $att->location?->name ?? '-' }}</div>
                                @if($att->check_in_distance !== null)
                                    <div class="text-slate-400">Jarak: {{ $att->check_in_distance }} m</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-900">
                                {{ $att->check_in_at?->format('H:i:s') ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-700">
                                {{ $att->check_out_at?->format('H:i:s') ?? 'Belum pulang' }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $att->check_in_status === 'terlambat' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                    {{ $att->checkInStatusLabel() }}
                                    @if($att->late_minutes > 0) ({{ $att->late_minutes }}m) @endif
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">
                                Belum ada pegawai yang absen hari ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
