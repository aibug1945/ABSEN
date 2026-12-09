{{-- // HALAMAN KELOLA LOKASI & ATUR RADIUS ABSENSI (DENGAN PETA INTERAKTIF) // --}}
@extends('layouts.admin')

@section('title', 'Lokasi & Radius')
@section('page-title', 'Pengaturan Lokasi & Radius Absensi')

@section('content')
    @php
        $firstLocation = $locations->first();
        $initialLocation = $firstLocation ? [
            'id' => $firstLocation->id,
            'name' => $firstLocation->name,
            'address' => $firstLocation->address ?? '',
            'latitude' => (float) $firstLocation->latitude,
            'longitude' => (float) $firstLocation->longitude,
            'radius_meters' => (int) $firstLocation->radius_meters,
            'target_category' => $firstLocation->target_category,
            'is_active' => (bool) $firstLocation->is_active,
            'update_url' => route('admin.locations.update', $firstLocation),
        ] : null;
    @endphp

    <div x-data="locationManager({
            storeUrl: '{{ route('admin.locations.store') }}',
            initialLocation: @js($initialLocation),
            defaultOffice: {
                name: 'Pengadilan Agama Gunung Sugih',
                address: 'Jl. Negara No. 99, Gunung Sugih Raya, Kec. Gunung Sugih, Kab. Lampung Tengah, Lampung 34161',
                latitude: -4.9958059,
                longitude: 105.2117087,
                radius_meters: 150
            }
         })"
         x-init="initMap()"
         class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        {{-- // KOLOM KIRI: PETA INTERAKTIF, SLIDER ATUR RADIUS & FORM LOKASI // --}}
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            {{-- // HEADER PETA & TOMBOL AKSI CEPAT // --}}
            <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900" x-text="editingId ? 'Atur Lokasi & Radius: ' + form.name : 'Tambah Lokasi Absensi Baru'"></h2>
                    <p class="text-xs text-slate-500">Klik atau geser pin di peta, lalu atur jarak radius absensi di bawah.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="focusDefaultOffice()"
                            class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold cursor-pointer">
                        PA Gunung Sugih
                    </button>
                    <button type="button" @click="useMyLocation()"
                            class="px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold cursor-pointer">
                        Gunakan Lokasi Saya
                    </button>
                    <button type="button" x-show="editingId" @click="resetForm()"
                            class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer">
                        + Lokasi Baru
                    </button>
                </div>
            </div>

            {{-- // PETA INTERAKTIF LEAFLET (VISUALISASI LINGKARAN RADIUS) // --}}
            <div id="admin-location-map" class="w-full h-72 bg-slate-100 border-b border-slate-200"></div>

            {{-- // FORM PENGATURAN RADIUS & DATA LOKASI // --}}
            <form method="POST" :action="formAction" class="p-5 space-y-4 text-xs">
                @csrf
                <template x-if="editingId">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                {{-- // PANEL KHUSUS ATUR RADIUS (SLIDER + PRESET CEPAT + INPUT METER) // --}}
                <div class="rounded-2xl bg-emerald-50/60 border border-emerald-200 p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-xs font-bold text-slate-900">Atur Radius Area Absensi</div>
                            <div class="text-[11px] text-slate-600">Pegawai hanya dapat absen jika berada di dalam lingkaran hijau pada peta.</div>
                        </div>
                        <div class="px-3 py-1 rounded-full bg-emerald-600 text-white font-mono font-bold text-sm shadow-xs">
                            <span x-text="form.radius_meters"></span> meter
                        </div>
                    </div>

                    {{-- // SLIDER GESER RADIUS REAL-TIME // --}}
                    <div class="space-y-1">
                        <input type="range" min="5" max="1000" step="5"
                               x-model.number="form.radius_meters"
                               @input="syncMap(false)"
                               class="w-full accent-emerald-600 cursor-pointer">
                        <div class="flex justify-between text-[10px] text-slate-500 font-mono">
                            <span>5 m</span>
                            <span>250 m</span>
                            <span>500 m</span>
                            <span>750 m</span>
                            <span>1000 m</span>
                        </div>
                    </div>

                    {{-- // TOMBOL PRESET RADIUS CEPAT & INPUT ANGKA MANUAL // --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-[11px] text-slate-500 mr-1">Cepat:</span>
                            <template x-for="preset in [5, 10, 25, 50, 100, 150, 250, 500, 1000]" :key="preset">
                                <button type="button"
                                        @click="setRadius(preset)"
                                        :class="Number(form.radius_meters) === preset ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-700 border-slate-200 hover:border-emerald-400'"
                                        class="px-2.5 py-1 rounded-lg border text-[11px] font-semibold cursor-pointer transition"
                                        x-text="preset + 'm'">
                                </button>
                            </template>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <label class="text-[11px] font-medium text-slate-600">Custom (m):</label>
                            <input type="number" min="5" max="5000" name="radius_meters"
                                   x-model.number="form.radius_meters"
                                   @input="syncMap(false)" required
                                   class="w-24 rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 font-mono font-bold text-slate-900 outline-none focus:border-emerald-500">
                        </div>
                    </div>
                </div>

                {{-- // INPUT NAMA LOKASI & KATEGORI // --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Nama Lokasi</label>
                        <input type="text" name="name" x-model="form.name" required placeholder="Contoh: Pengadilan Agama Gunung Sugih"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Berlaku Untuk Kategori</label>
                        <select name="target_category" x-model="form.target_category"
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none focus:border-emerald-500">
                            <option value="all">Semua Kategori (Pos Bakum &amp; Outsourcing)</option>
                            <option value="pos_bakum">Khusus Pos Bakum</option>
                            <option value="outsourcing">Khusus Outsourcing</option>
                        </select>
                    </div>
                </div>

                {{-- // INPUT ALAMAT LENGKAP // --}}
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Alamat Lengkap</label>
                    <input type="text" name="address" x-model="form.address" placeholder="Jl. Negara No. 99, Gunung Sugih, Lampung Tengah"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none focus:border-emerald-500">
                </div>

                {{-- // INPUT KOORDINAT LATITUDE & LONGITUDE // --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Latitude</label>
                        <input type="number" step="0.0000001" name="latitude" x-model.number="form.latitude" @input="syncMap(true)" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Longitude</label>
                        <input type="number" step="0.0000001" name="longitude" x-model.number="form.longitude" @input="syncMap(true)" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono outline-none focus:border-emerald-500">
                    </div>
                </div>

                {{-- // STATUS AKTIF & TOMBOL SIMPAN // --}}
                <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active"
                               class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span class="font-medium text-slate-700">Lokasi Aktif Digunakan</span>
                    </label>

                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold cursor-pointer shadow-xs transition"
                            x-text="editingId ? 'Simpan Lokasi & Radius' : 'Simpan Lokasi Baru'">
                    </button>
                </div>
            </form>
        </div>

        {{-- // KOLOM KANAN: DAFTAR LOKASI TERSIMPAN // --}}
        <div class="lg:col-span-5 space-y-3">
            <div class="flex items-center justify-between px-1">
                <h2 class="text-sm font-bold text-slate-900">Daftar Titik Lokasi ({{ $locations->count() }})</h2>
                <button type="button" @click="resetForm()"
                        class="text-xs font-semibold text-emerald-700 hover:underline cursor-pointer">
                    + Tambah Titik Lain
                </button>
            </div>

            @forelse($locations as $loc)
                @php
                    $locData = [
                        'id' => $loc->id,
                        'name' => $loc->name,
                        'address' => $loc->address ?? '',
                        'latitude' => (float) $loc->latitude,
                        'longitude' => (float) $loc->longitude,
                        'radius_meters' => (int) $loc->radius_meters,
                        'target_category' => $loc->target_category,
                        'is_active' => (bool) $loc->is_active,
                        'update_url' => route('admin.locations.update', $loc),
                    ];
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-2.5"
                     :class="editingId === {{ $loc->id }} ? 'ring-2 ring-emerald-500 border-emerald-500' : ''">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="font-bold text-sm text-slate-900">{{ $loc->name }}</div>
                            @if($loc->address)
                                <div class="text-xs text-slate-500 mt-0.5">{{ $loc->address }}</div>
                            @endif
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold shrink-0 {{ $loc->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                            {{ $loc->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <div class="flex flex-wrap gap-2 text-[11px] text-slate-600">
                        <span class="px-2.5 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 font-mono font-semibold">Radius: {{ $loc->radius_meters }} m</span>
                        <span class="px-2.5 py-0.5 rounded-lg bg-slate-100">{{ $loc->targetCategoryLabel() }}</span>
                    </div>

                    <div class="text-[11px] text-slate-400 font-mono">
                        Koordinat: {{ number_format($loc->latitude, 6) }}, {{ number_format($loc->longitude, 6) }}
                    </div>

                    <div class="flex items-center gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="selectForEdit(@js($locData))"
                                class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                            Atur Lokasi &amp; Radius
                        </button>
                        <form method="POST" action="{{ route('admin.locations.destroy', $loc) }}"
                              onsubmit="return confirm('Hapus lokasi {{ $loc->name }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-lg text-rose-600 hover:bg-rose-50 text-xs font-semibold cursor-pointer">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-slate-200 p-6 text-center text-xs text-slate-500">
                    Belum ada lokasi tersimpan.
                </div>
            @endforelse
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // === LOGIKA PETA INTERAKTIF & SLIDER ATUR RADIUS ADMIN === //
    function locationManager(config) {
        const initLoc = config.initialLocation;
        const defOffice = config.defaultOffice;

        return {
            storeUrl: config.storeUrl,
            defaultOffice: defOffice,
            editingId: initLoc ? initLoc.id : null,
            formAction: initLoc ? initLoc.update_url : config.storeUrl,
            map: null,
            marker: null,
            circle: null,
            form: {
                name: initLoc ? initLoc.name : defOffice.name,
                address: initLoc ? initLoc.address : defOffice.address,
                latitude: initLoc ? initLoc.latitude : defOffice.latitude,
                longitude: initLoc ? initLoc.longitude : defOffice.longitude,
                radius_meters: initLoc ? initLoc.radius_meters : defOffice.radius_meters,
                target_category: initLoc ? initLoc.target_category : 'all',
                is_active: initLoc ? initLoc.is_active : true,
            },

            initMap() {
                this.$nextTick(() => {
                    if (!window.L) return;
                    this.map = L.map('admin-location-map').setView([this.form.latitude, this.form.longitude], 16);

                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap'
                    }).addTo(this.map);

                    const icon = L.divIcon({
                        className: '',
                        html: '<div class="office-marker"></div>',
                        iconSize: [22, 22],
                        iconAnchor: [11, 11],
                    });

                    this.marker = L.marker([this.form.latitude, this.form.longitude], { icon, draggable: true }).addTo(this.map);
                    this.circle = L.circle([this.form.latitude, this.form.longitude], {
                        radius: this.form.radius_meters,
                        color: '#059669',
                        fillColor: '#10b981',
                        fillOpacity: 0.2,
                        weight: 2,
                    }).addTo(this.map);

                    this.fitCircleBounds();

                    // Klik peta -> pindahkan pin & isi koordinat
                    this.map.on('click', (e) => {
                        this.form.latitude = Number(e.latlng.lat.toFixed(7));
                        this.form.longitude = Number(e.latlng.lng.toFixed(7));
                        this.syncMap(false);
                    });

                    // Geser pin -> perbarui koordinat
                    this.marker.on('dragend', (e) => {
                        const pos = e.target.getLatLng();
                        this.form.latitude = Number(pos.lat.toFixed(7));
                        this.form.longitude = Number(pos.lng.toFixed(7));
                        this.circle.setLatLng(pos);
                    });
                });
            },

            // === UBAH RADIUS DARI PRESET / SLIDER === //
            setRadius(meters) {
                this.form.radius_meters = meters;
                this.syncMap(false);
                this.fitCircleBounds();
            },

            fitCircleBounds() {
                if (!this.map || !this.circle) return;
                try {
                    this.map.fitBounds(this.circle.getBounds(), { padding: [24, 24], maxZoom: 17 });
                } catch (e) {}
            },

            syncMap(recenter = true) {
                if (!this.map || isNaN(this.form.latitude) || isNaN(this.form.longitude)) return;
                const latLng = [this.form.latitude, this.form.longitude];
                this.marker.setLatLng(latLng);
                this.circle.setLatLng(latLng);
                const rad = Math.max(5, Math.min(5000, Number(this.form.radius_meters) || 5));
                this.circle.setRadius(rad);
                if (recenter) {
                    this.fitCircleBounds();
                }
            },

            // === FOKUS KEMBALI KE PENGADILAN AGAMA GUNUNG SUGIH === //
            focusDefaultOffice() {
                this.form.latitude = this.defaultOffice.latitude;
                this.form.longitude = this.defaultOffice.longitude;
                if (!this.form.name) this.form.name = this.defaultOffice.name;
                if (!this.form.address) this.form.address = this.defaultOffice.address;
                this.syncMap(true);
            },

            selectForEdit(loc) {
                this.editingId = loc.id;
                this.formAction = loc.update_url;
                this.form = {
                    name: loc.name,
                    address: loc.address,
                    latitude: loc.latitude,
                    longitude: loc.longitude,
                    radius_meters: loc.radius_meters,
                    target_category: loc.target_category,
                    is_active: loc.is_active,
                };
                this.syncMap(true);
            },

            resetForm() {
                this.editingId = null;
                this.formAction = this.storeUrl;
                this.form = {
                    name: '',
                    address: '',
                    latitude: this.defaultOffice.latitude,
                    longitude: this.defaultOffice.longitude,
                    radius_meters: 150,
                    target_category: 'all',
                    is_active: true,
                };
                this.syncMap(true);
            },

            useMyLocation() {
                if (!navigator.geolocation) {
                    alert('Browser tidak mendukung GPS.');
                    return;
                }
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        this.form.latitude = Number(pos.coords.latitude.toFixed(7));
                        this.form.longitude = Number(pos.coords.longitude.toFixed(7));
                        this.syncMap(true);
                    },
                    () => alert('Gagal mengambil lokasi GPS saat ini. Pastikan izin lokasi diaktifkan.'),
                    { enableHighAccuracy: true, timeout: 10000 }
                );
            }
        };
    }
</script>
@endpush
