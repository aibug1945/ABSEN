{{-- // HALAMAN REKAP & LAPORAN ABSENSI ADMIN (FILTER, FOTO, PETA, EXPORT EXCEL & CETAK) // --}}
@extends('layouts.admin')

@section('title', 'Rekap Absensi')
@section('page-title', 'Rekap & Monitoring Absensi')

@section('content')
    <div x-data="attendanceReportModal()" class="space-y-5">

        {{-- // PANEL FILTER LAPORAN ABSENSI // --}}
        <form method="GET" action="{{ route('admin.attendances.index') }}"
              class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
                <div>
                    <label class="block font-medium text-slate-600 mb-1">Dari Tanggal</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none focus:border-emerald-500">
                </div>
                <div>
                    <label class="block font-medium text-slate-600 mb-1">Sampai Tanggal</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none focus:border-emerald-500">
                </div>
                <div>
                    <label class="block font-medium text-slate-600 mb-1">Kategori Pegawai</label>
                    <select name="category" class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none focus:border-emerald-500">
                        <option value="all" {{ $filters['category'] === 'all' ? 'selected' : '' }}>Semua Kategori</option>
                        <option value="pos_bakum" {{ $filters['category'] === 'pos_bakum' ? 'selected' : '' }}>Pos Bakum</option>
                        <option value="outsourcing" {{ $filters['category'] === 'outsourcing' ? 'selected' : '' }}>Outsourcing</option>
                    </select>
                </div>
                <div>
                    <label class="block font-medium text-slate-600 mb-1">Pegawai</label>
                    <select name="user_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none focus:border-emerald-500">
                        <option value="">Semua Pegawai</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" {{ $filters['user_id'] == $u->id ? 'selected' : '' }}>
                                {{ $u->name }} ({{ $u->categoryLabel() }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-medium text-slate-600 mb-1">Status Masuk</label>
                    <select name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none focus:border-emerald-500">
                        <option value="all" {{ $filters['status'] === 'all' ? 'selected' : '' }}>Semua Status</option>
                        <option value="tepat_waktu" {{ $filters['status'] === 'tepat_waktu' ? 'selected' : '' }}>Tepat Waktu</option>
                        <option value="terlambat" {{ $filters['status'] === 'terlambat' ? 'selected' : '' }}>Terlambat</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                        Terapkan Filter
                    </button>
                    <a href="{{ route('admin.attendances.index') }}"
                       class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                        Reset
                    </a>
                </div>

                {{-- // TOMBOL EXPORT EXCEL (CSV) & CETAK PDF // --}}
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.attendances.export', request()->query()) }}"
                       class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs">
                        Export Excel (.csv)
                    </a>
                    <a href="{{ route('admin.attendances.print', request()->query()) }}" target="_blank"
                       class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs">
                        Cetak / Simpan PDF
                    </a>
                </div>
            </div>
        </form>

        {{-- // RINGKASAN HASIL FILTER // --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-semibold text-slate-500">Total Data Absensi</div>
                <div class="text-2xl font-bold text-slate-900 mt-1">{{ $summary['total'] }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-semibold text-slate-500">Tepat Waktu</div>
                <div class="text-2xl font-bold text-emerald-600 mt-1">{{ $summary['on_time'] }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-semibold text-slate-500">Terlambat</div>
                <div class="text-2xl font-bold text-amber-600 mt-1">{{ $summary['late'] }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-semibold text-slate-500">Sudah Absen Pulang</div>
                <div class="text-2xl font-bold text-indigo-600 mt-1">{{ $summary['checked_out'] }}</div>
            </div>
        </div>

        {{-- // TABEL DATA REKAP ABSENSI // --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Pegawai</th>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3">Masuk &amp; Foto</th>
                            <th class="px-4 py-3">Pulang &amp; Foto</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($attendances as $att)
                            @php
                                $detailData = [
                                    'name' => $att->user?->name ?? '-',
                                    'category' => $att->user?->categoryLabel() ?? '-',
                                    'date' => $att->date->translatedFormat('l, d F Y'),
                                    'location_name' => $att->location?->name ?? '-',
                                    'check_in_time' => $att->check_in_at?->format('H:i:s') ?? '-',
                                    'check_in_photo' => $att->checkInPhotoUrl(),
                                    'check_in_lat' => $att->check_in_lat,
                                    'check_in_lng' => $att->check_in_lng,
                                    'check_in_distance' => $att->check_in_distance,
                                    'check_out_time' => $att->check_out_at?->format('H:i:s') ?? 'Belum pulang',
                                    'check_out_photo' => $att->checkOutPhotoUrl(),
                                    'check_out_lat' => $att->check_out_lat,
                                    'check_out_lng' => $att->check_out_lng,
                                    'check_out_distance' => $att->check_out_distance,
                                    'notes' => $att->notes ?? '',
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3.5 text-xs font-medium text-slate-700 whitespace-nowrap">
                                    {{ $att->date->format('d/m/Y') }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-slate-900">{{ $att->user?->name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $att->location?->name ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $att->user?->category === 'pos_bakum' ? 'bg-indigo-100 text-indigo-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $att->user?->categoryLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-2">
                                        @if($att->checkInPhotoUrl())
                                            <img src="{{ $att->checkInPhotoUrl() }}" alt="Masuk"
                                                 @click="openDetail(@js($detailData))"
                                                 class="w-9 h-9 rounded-lg object-cover border border-slate-200 cursor-pointer shrink-0">
                                        @endif
                                        <div class="text-xs">
                                            <div class="font-mono font-bold text-slate-900">{{ $att->check_in_at?->format('H:i') ?? '-' }}</div>
                                            @if($att->check_in_distance !== null)
                                                <div class="text-[10px] text-slate-400">{{ $att->check_in_distance }} m</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-2">
                                        @if($att->checkOutPhotoUrl())
                                            <img src="{{ $att->checkOutPhotoUrl() }}" alt="Pulang"
                                                 @click="openDetail(@js($detailData))"
                                                 class="w-9 h-9 rounded-lg object-cover border border-slate-200 cursor-pointer shrink-0">
                                        @endif
                                        <div class="text-xs">
                                            <div class="font-mono font-semibold text-slate-700">{{ $att->check_out_at?->format('H:i') ?? '-' }}</div>
                                            @if($att->check_out_distance !== null)
                                                <div class="text-[10px] text-slate-400">{{ $att->check_out_distance }} m</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $att->check_in_status === 'terlambat' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $att->checkInStatusLabel() }}
                                        @if($att->late_minutes > 0) ({{ $att->late_minutes }}m) @endif
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <button type="button" @click="openDetail(@js($detailData))"
                                            class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer">
                                        Detail
                                    </button>
                                    <form method="POST" action="{{ route('admin.attendances.destroy', $att) }}" class="inline"
                                          onsubmit="return confirm('Hapus data absensi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-2 py-1.5 rounded-lg text-rose-600 hover:bg-rose-50 text-xs font-semibold cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-sm text-slate-500">
                                    Tidak ada data absensi pada rentang filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($attendances->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">
                    {{ $attendances->links() }}
                </div>
            @endif
        </div>

        {{-- // MODAL DETAIL FOTO SELFIE & KOORDINAT ABSENSI // --}}
        <div x-show="detail" x-cloak class="fixed inset-0 z-50 bg-slate-900/70 flex items-center justify-center p-4">
            <div @click.away="closeDetail()" class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900" x-text="detail?.name"></h3>
                        <p class="text-xs text-slate-500">
                            <span x-text="detail?.category"></span> &bull;
                            <span x-text="detail?.date"></span> &bull;
                            <span x-text="detail?.location_name"></span>
                        </p>
                    </div>
                    <button type="button" @click="closeDetail()" class="text-slate-400 hover:text-slate-700 cursor-pointer text-lg font-bold">&times;</button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div class="space-y-2">
                        <div class="font-bold text-slate-800">Absen Masuk (<span x-text="detail?.check_in_time"></span>)</div>
                        <template x-if="detail?.check_in_photo">
                            <img :src="detail.check_in_photo" alt="Foto Masuk" class="w-full h-48 object-cover rounded-xl border border-slate-200">
                        </template>
                        <div class="text-slate-500 font-mono text-[11px]" x-show="detail?.check_in_lat">
                            Koordinat: <span x-text="detail?.check_in_lat"></span>, <span x-text="detail?.check_in_lng"></span>
                            (<span x-text="detail?.check_in_distance"></span> m)
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div class="font-bold text-slate-800">Absen Pulang (<span x-text="detail?.check_out_time"></span>)</div>
                        <template x-if="detail?.check_out_photo">
                            <img :src="detail.check_out_photo" alt="Foto Pulang" class="w-full h-48 object-cover rounded-xl border border-slate-200">
                        </template>
                        <template x-if="!detail?.check_out_photo">
                            <div class="w-full h-48 rounded-xl border border-dashed border-slate-200 flex items-center justify-center text-slate-400">
                                Belum ada foto pulang
                            </div>
                        </template>
                        <div class="text-slate-500 font-mono text-[11px]" x-show="detail?.check_out_lat">
                            Koordinat: <span x-text="detail?.check_out_lat"></span>, <span x-text="detail?.check_out_lng"></span>
                            (<span x-text="detail?.check_out_distance"></span> m)
                        </div>
                    </div>
                </div>

                <div x-show="detail?.notes" class="bg-slate-50 rounded-xl p-3 text-xs text-slate-600">
                    <strong>Catatan:</strong> <span x-text="detail?.notes"></span>
                </div>

                <div id="detail-map" class="w-full h-48 rounded-xl overflow-hidden border border-slate-200"></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // === MODAL DETAIL FOTO & PETA TITIK ABSENSI === //
    function attendanceReportModal() {
        return {
            detail: null,
            map: null,
            openDetail(data) {
                this.detail = data;
                this.$nextTick(() => {
                    if (!window.L || !data.check_in_lat) return;
                    if (this.map) {
                        this.map.remove();
                        this.map = null;
                    }
                    this.map = L.map('detail-map').setView([data.check_in_lat, data.check_in_lng], 17);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap'
                    }).addTo(this.map);

                    const inIcon = L.divIcon({ className: '', html: '<div class="office-marker"></div>', iconSize: [22, 22], iconAnchor: [11, 11] });
                    L.marker([data.check_in_lat, data.check_in_lng], { icon: inIcon })
                        .addTo(this.map)
                        .bindPopup(`Absen Masuk (${data.check_in_time})`).openPopup();

                    if (data.check_out_lat && data.check_out_lng) {
                        const outIcon = L.divIcon({ className: '', html: '<div class="pulse-marker"></div>', iconSize: [18, 18], iconAnchor: [9, 9] });
                        L.marker([data.check_out_lat, data.check_out_lng], { icon: outIcon })
                            .addTo(this.map)
                            .bindPopup(`Absen Pulang (${data.check_out_time})`);
                    }
                });
            },
            closeDetail() {
                this.detail = null;
                if (this.map) {
                    this.map.remove();
                    this.map = null;
                }
            }
        };
    }
</script>
@endpush
