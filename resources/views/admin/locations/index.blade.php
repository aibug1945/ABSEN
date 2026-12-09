{{-- // HALAMAN KELOLA LOKASI & RADIUS ABSENSI (DENGAN PETA INTERAKTIF) // --}}
@extends('layouts.admin')

@section('title', 'Lokasi & Radius')
@section('page-title', 'Pengaturan Lokasi & Radius Absensi')

@section('content')
    <div x-data="locationManager({
            storeUrl: '{{ route('admin.locations.store') }}',
            firstLat: {{ $locations->first()?->latitude ?? -6.2000000 }},
            firstLng: {{ $locations->first()?->longitude ?? 106.8166667 }},
            firstRadius: {{ $locations->first()?->radius_meters ?? 150 }}
         })"
         x-init="initMap()"
         class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        {{-- // KOLOM KIRI: PETA PICKER & FORM TAMBAH / EDIT LOKASI // --}}
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900" x-text="editingId ? 'Edit Lokasi Absensi' : 'Tambah Lokasi Absensi Baru'"></h2>
                    <p class="text-xs text-slate-500">Klik pada peta untuk memilih titik koordinat kantor.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="useMyLocation()"
                            class="px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold cursor-pointer">
                        Gunakan Lokasi Saya
                    </button>
                    <button type="button" x-show="editingId" @click="resetForm()"
                            class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer">
                        Mode Tambah
                    </button>
                </div>
            </div>

            {{-- // PETA INTERAKTIF LEAFLET // --}}
            <div id="admin-location-map" class="w-full h-72 bg-slate-100 border-b border-slate-200"></div>

            {{-- // FORM INPUT LOKASI // --}}
            <form method="POST" :action="formAction" class="p-5 space-y-4 text-xs">
                @csrf
                <template x-if="editingId">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Nama Lokasi</label>
                        <input type="text" name="name" x-model="form.name" required placeholder="Contoh: Kantor Pengadilan / Gedung A"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Berlaku Untuk Kategori</label>
                        <select name="target_category" x-model="form.target_category"
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none focus:border-emerald-500">
                            <option value="all">Semua Kategori</option>
                            <option value="pos_bakum">Khusus Pos Bakum</option>
                            <option value="outsourcing">Khusus Outsourcing</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-medium text-slate-700 mb-1">Alamat (Opsional)</label>
                    <input type="text" name="address" x-model="form.address" placeholder="Alamat lengkap lokasi kantor"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none focus:border-emerald-500">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Latitude</label>
                        <input type="number" step="0.0000001" name="latitude" x-model.number="form.latitude" @input="syncMap()" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Longitude</label>
                        <input type="number" step="0.0000001" name="longitude" x-model.number="form.longitude" @input="syncMap()" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Radius (Meter)</label>
                        <input type="number" min="10" max="5000" name="radius_meters" x-model.number="form.radius_meters" @input="syncMap()" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono outline-none focus:border-emerald-500">
                    </div>
                </div>

                <div class="flex items-center justify-between pt-2">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active"
                               class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span class="font-medium text-slate-700">Lokasi Aktif Digunakan</span>
                    </label>

                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold cursor-pointer shadow-xs transition"
                            x-text="editingId ? 'Simpan Perubahan' : 'Simpan Lokasi'">
                    </button>
                </div>
            </form>
        </div>

        {{-- // KOLOM KANAN: DAFTAR LOKASI TERSIMPAN // --}}
        <div class="lg:col-span-5 space-y-3">
            <h2 class="text-sm font-bold text-slate-900 px-1">Daftar Titik Lokasi ({{ $locations->count() }})</h2>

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
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $loc->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                            {{ $loc->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <div class="flex flex-wrap gap-2 text-[11px] text-slate-600">
                        <span class="px-2 py-0.5 rounded-lg bg-slate-100 font-mono">Radius: {{ $loc->radius_meters }} m</span>
                        <span class="px-2 py-0.5 rounded-lg bg-slate-100">{{ $loc->targetCategoryLabel() }}</span>
                    </div>

                    <div class="text-[11px] text-slate-400 font-mono">
                        {{ number_format($loc->latitude, 6) }}, {{ number_format($loc->longitude, 6) }}
                    </div>

                    <div class="flex items-center gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="selectForEdit(@js($locData))"
                                class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                            Edit / Lihat di Peta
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
    // === LOGIKA PETA INTERAKTIF ADMIN UNTUK PILIH TITIK LOKASI & RADIUS === //
    function locationManager(config) {
        return {
            storeUrl: config.storeUrl,
            editingId: null,
            formAction: config.storeUrl,
            map: null,
            marker: null,
            circle: null,
            form: {
                name: '',
                address: '',
                latitude: config.firstLat,
                longitude: config.firstLng,
                radius_meters: config.firstRadius,
                target_category: 'all',
                is_active: true,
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

            syncMap(recenter = true) {
                if (!this.map || isNaN(this.form.latitude) || isNaN(this.form.longitude)) return;
                const latLng = [this.form.latitude, this.form.longitude];
                this.marker.setLatLng(latLng);
                this.circle.setLatLng(latLng);
                this.circle.setRadius(Number(this.form.radius_meters) || 50);
                if (recenter) {
                    this.map.setView(latLng, 16);
                }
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
                this.form.name = '';
                this.form.address = '';
                this.form.target_category = 'all';
                this.form.is_active = true;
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
