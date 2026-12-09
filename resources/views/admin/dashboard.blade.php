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
            <div class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Sudah Pulang / Belum Absen</div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-bold text-indigo-600">{{ $stats['checked_out_today'] }}</span>
                <span class="text-slate-300">/</span>
                <span class="text-2xl font-bold text-slate-500">{{ $stats['absent_today'] }}</span>
            </div>
            <div class="mt-2 text-xs text-slate-500">Sudah pulang &bull; Belum absen masuk</div>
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

    {{-- // PANEL LINK AKSES HP OTOMATIS (TANPA PERLU CEK IPCONFIG MANUAL) // --}}
    @if(!empty($accessUrls))
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4"
             x-data="mobileAccessCard(@js($accessUrls))"
             x-init="renderQr()">
            <div class="space-y-2.5 flex-1 min-w-0">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 text-[10px] font-bold uppercase tracking-wide">Akses HP Pegawai</span>
                    <h2 class="text-sm font-bold text-slate-900">Link Jaringan Wi-Fi / LAN Otomatis</h2>
                </div>
                <p class="text-xs text-slate-500">
                    Bagikan link di bawah atau scan QR dari HP pegawai yang terhubung ke jaringan Wi-Fi/kantor yang sama (otomatis berubah mengikuti IP laptop ini).
                </p>

                {{-- // PILIHAN LINK JIKA ADA LEBIH DARI 1 JARINGAN // --}}
                @if(count($accessUrls) > 1)
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="(item, idx) in urls" :key="item.url">
                            <button type="button" @click="selectUrl(idx)"
                                    :class="selectedIndex === idx ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-600 border-slate-200 hover:border-slate-400'"
                                    class="px-2.5 py-1 rounded-lg border text-[11px] font-semibold cursor-pointer transition"
                                    x-text="item.label">
                            </button>
                        </template>
                    </div>
                @endif

                {{-- // KOTAK LINK & TOMBOL SALIN // --}}
                <div class="flex flex-wrap items-center gap-2">
                    <a :href="activeUrl" target="_blank"
                       class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200/80 border border-slate-200 font-mono text-xs sm:text-sm font-bold text-emerald-700 break-all"
                       x-text="activeUrl"></a>

                    <button type="button" @click="copyUrl()"
                            class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer transition shrink-0"
                            x-text="copied ? 'Link Tersalin!' : 'Salin Link'">
                    </button>
                </div>
            </div>

            {{-- // QR CODE OFFLINE UNTUK SCAN LANGSUNG DARI HP // --}}
            <div class="shrink-0 flex flex-col items-center bg-slate-50 border border-slate-200 rounded-2xl p-2.5">
                <canvas x-ref="qrCanvas" class="rounded-lg"></canvas>
                <span class="text-[10px] font-semibold text-slate-500 mt-1">Scan dari HP</span>
            </div>
        </div>
    @endif

    {{-- // PANEL ATUR RADIUS CEPAT LOKASI KANTOR AKTIF // --}}
    @if($primaryLocation)
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs flex flex-wrap items-center justify-between gap-4"
             x-data="{ radius: {{ (int) $primaryLocation->radius_meters }} }">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                    <h2 class="text-sm font-bold text-slate-900">Lokasi Absensi Aktif: {{ $primaryLocation->name }}</h2>
                </div>
                <p class="text-xs text-slate-500">{{ $primaryLocation->address ?: 'Koordinat: ' . $primaryLocation->latitude . ', ' . $primaryLocation->longitude }}</p>
            </div>

            <form method="POST" action="{{ route('admin.locations.radius', $primaryLocation) }}"
                  class="flex flex-wrap items-center gap-2 text-xs">
                @csrf
                @method('PATCH')
                <span class="font-medium text-slate-600">Atur Radius:</span>
                @foreach([5, 25, 50, 100, 150, 250] as $preset)
                    <button type="button" @click="radius = {{ $preset }}"
                            :class="Number(radius) === {{ $preset }} ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-700 border-slate-200 hover:border-emerald-400'"
                            class="px-2.5 py-1.5 rounded-lg border font-semibold cursor-pointer transition">
                        {{ $preset }}m
                    </button>
                @endforeach
                <div class="flex items-center gap-1">
                    <input type="number" name="radius_meters" min="5" max="5000" x-model.number="radius" required
                           class="w-20 rounded-xl border border-slate-300 px-2.5 py-1.5 font-mono font-bold text-slate-900 outline-none focus:border-emerald-500">
                    <span class="text-slate-500">m</span>
                </div>
                <button type="submit"
                        class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold cursor-pointer transition">
                    Simpan Radius
                </button>
                <a href="{{ route('admin.locations.index') }}"
                   class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">
                    Buka Peta
                </a>
            </form>
        </div>
    @endif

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
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                    {{ $att->check_out_at ? 'Hadir (Selesai)' : 'Hadir' }}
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

@push('scripts')
<script>
    // === LOGIKA SALIN LINK & GENERATE QR CODE AKSES HP === //
    function mobileAccessCard(urls) {
        return {
            urls: urls || [],
            selectedIndex: 0,
            copied: false,
            get activeUrl() {
                return this.urls[this.selectedIndex]?.url || window.location.origin;
            },
            selectUrl(idx) {
                this.selectedIndex = idx;
                this.copied = false;
                this.renderQr();
            },
            renderQr() {
                this.$nextTick(() => {
                    if (!window.QRCode || !this.$refs.qrCanvas) return;
                    window.QRCode.toCanvas(this.$refs.qrCanvas, this.activeUrl, {
                        width: 108,
                        margin: 1,
                        color: { dark: '#0f172a', light: '#ffffff' }
                    });
                });
            },
            async copyUrl() {
                try {
                    await navigator.clipboard.writeText(this.activeUrl);
                } catch (e) {
                    const el = document.createElement('textarea');
                    el.value = this.activeUrl;
                    document.body.appendChild(el);
                    el.select();
                    document.execCommand('copy');
                    document.body.removeChild(el);
                }
                this.copied = true;
                setTimeout(() => { this.copied = false; }, 2000);
            }
        };
    }
</script>
@endpush
