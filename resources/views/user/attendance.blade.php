{{-- // HALAMAN UTAMA ABSENSI PEGAWAI (DESAIN KHUSUS HP) // --}}
@extends('layouts.user')

@section('title', 'Absensi Hari Ini')

{{-- // BAGIAN JAM & JADWAL DI HEADER ATAS // --}}
@section('header-extra')
    <div class="mt-4 bg-white/10 border border-white/10 rounded-2xl p-3.5 flex items-center justify-between"
         x-data="liveClock({{ $serverTimestamp }})" x-init="start()">
        <div>
            <div class="text-[11px] text-slate-300">{{ now()->translatedFormat('l, d F Y') }}</div>
            <div class="text-2xl font-bold tracking-wider font-mono text-white mt-0.5" x-text="timeText">--:--:--</div>
        </div>
        <div class="text-right">
            <div class="text-[11px] text-slate-300">Jadwal Kerja</div>
            @if($schedule)
                <div class="text-sm font-semibold text-emerald-300">{{ $schedule->check_in_time }} – {{ $schedule->check_out_time }}</div>
                <div class="text-[10px] text-slate-400">{{ $schedule->name }}</div>
            @else
                <div class="text-xs text-amber-300">Belum diatur</div>
            @endif
        </div>
    </div>
@endsection

@section('content')
    @php
        $hasCheckedIn = $todayAttendance && $todayAttendance->check_in_at;
        $hasCheckedOut = $todayAttendance && $todayAttendance->check_out_at;
        $nextType = ! $hasCheckedIn ? 'in' : (! $hasCheckedOut ? 'out' : 'done');
    @endphp

    {{-- // RINGKASAN STATUS ABSENSI HARI INI // --}}
    <div class="grid grid-cols-2 gap-3">
        <div class="bg-white rounded-2xl p-3.5 border border-slate-200 shadow-xs">
            <div class="text-[11px] font-medium text-slate-500">Absen Masuk</div>
            @if($hasCheckedIn)
                <div class="text-lg font-bold text-slate-900 mt-1">{{ $todayAttendance->check_in_at->format('H:i') }}</div>
                <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $todayAttendance->check_in_status === 'terlambat' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                    {{ $todayAttendance->checkInStatusLabel() }}
                    @if($todayAttendance->late_minutes > 0)
                        ({{ $todayAttendance->late_minutes }}m)
                    @endif
                </span>
            @else
                <div class="text-base font-semibold text-slate-400 mt-1">Belum Absen</div>
                <div class="text-[10px] text-slate-400 mt-1">Silakan absen masuk</div>
            @endif
        </div>

        <div class="bg-white rounded-2xl p-3.5 border border-slate-200 shadow-xs">
            <div class="text-[11px] font-medium text-slate-500">Absen Pulang</div>
            @if($hasCheckedOut)
                <div class="text-lg font-bold text-slate-900 mt-1">{{ $todayAttendance->check_out_at->format('H:i') }}</div>
                <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $todayAttendance->check_out_status === 'pulang_awal' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                    {{ $todayAttendance->checkOutStatusLabel() }}
                </span>
            @else
                <div class="text-base font-semibold text-slate-400 mt-1">Belum Absen</div>
                <div class="text-[10px] text-slate-400 mt-1">{{ $hasCheckedIn ? 'Siap absen pulang' : 'Menunggu absen masuk' }}</div>
            @endif
        </div>
    </div>

    {{-- // JIKA ABSENSI HARI INI SUDAH SELESAI (MASUK & PULANG) // --}}
    @if($nextType === 'done')
        <div class="bg-white rounded-2xl p-6 border border-emerald-200 text-center space-y-3 shadow-xs">
            <div class="w-14 h-14 mx-auto rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                </svg>
            </div>
            <h2 class="text-base font-bold text-slate-900">Absensi Hari Ini Selesai</h2>
            <p class="text-xs text-slate-500">
                Terima kasih! Anda telah menyelesaikan absen masuk ({{ $todayAttendance->check_in_at->format('H:i') }})
                dan absen pulang ({{ $todayAttendance->check_out_at->format('H:i') }}).
            </p>
            <div class="grid grid-cols-2 gap-3 pt-2">
                @if($todayAttendance->checkInPhotoUrl())
                    <div class="text-left">
                        <div class="text-[11px] font-medium text-slate-500 mb-1">Foto Masuk</div>
                        <img src="{{ $todayAttendance->checkInPhotoUrl() }}" alt="Foto Masuk"
                             class="w-full h-28 object-cover rounded-xl border border-slate-200">
                    </div>
                @endif
                @if($todayAttendance->checkOutPhotoUrl())
                    <div class="text-left">
                        <div class="text-[11px] font-medium text-slate-500 mb-1">Foto Pulang</div>
                        <img src="{{ $todayAttendance->checkOutPhotoUrl() }}" alt="Foto Pulang"
                             class="w-full h-28 object-cover rounded-xl border border-slate-200">
                    </div>
                @endif
            </div>
        </div>
    @else
        {{-- // BAGIAN FORM ISI ABSENSI (CEK LOKASI GPS + FOTO SELFIE) // --}}
        <div x-data="attendanceApp({
                locations: @js($locationsJson),
                submitUrl: '{{ route('user.attendance.store') }}',
                csrfToken: '{{ csrf_token() }}',
                attendanceType: '{{ $nextType }}'
             })"
             x-init="init()"
             class="space-y-4">

            {{-- // PERINGATAN JIKA AKSES NON-HTTPS DI JARINGAN LOKAL // --}}
            <template x-if="!isSecureContext">
                <div class="rounded-2xl bg-amber-50 border border-amber-300 p-3.5 text-xs text-amber-900">
                    <div class="font-bold mb-0.5">Perhatian: Koneksi Belum HTTPS</div>
                    Browser HP memerlukan <strong>HTTPS</strong> agar GPS dan Kamera dapat diakses. Jika testing di laptop, buka lewat <code>http://localhost:8000</code>.
                </div>
            </template>

            {{-- // NOTIFIKASI HASIL / ERROR SUBMIT ABSENSI // --}}
            <template x-if="feedback.message">
                <div :class="feedback.ok ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800'"
                     class="rounded-2xl border p-3.5 text-xs font-medium">
                    <span x-text="feedback.message"></span>
                </div>
            </template>

            {{-- // STEP 1: CEK LOKASI GPS & PETA // --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-slate-900 text-white text-xs font-bold flex items-center justify-center">1</span>
                        <h2 class="text-sm font-bold text-slate-900">Cek Lokasi GPS</h2>
                    </div>
                    <button type="button" @click="detectLocation()"
                            class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 cursor-pointer flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" :class="gpsLoading ? 'animate-spin' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                        Perbarui
                    </button>
                </div>

                {{-- // PETA LEAFLET LOKASI KANTOR & POSISI USER // --}}
                <div id="user-map" class="w-full h-48 bg-slate-100"></div>

                {{-- // INDIKATOR STATUS RADIUS LOKASI // --}}
                <div class="p-3.5 text-xs space-y-1.5">
                    <template x-if="gpsLoading">
                        <div class="flex items-center gap-2 text-slate-600">
                            <span class="w-2.5 h-2.5 rounded-full bg-blue-500 animate-ping"></span>
                            <span>Sedang mendeteksi koordinat GPS Anda...</span>
                        </div>
                    </template>

                    <template x-if="!gpsLoading && gpsError">
                        <div class="text-rose-600 font-medium" x-text="gpsError"></div>
                    </template>

                    <template x-if="!gpsLoading && !gpsError && nearestLocation">
                        <div>
                            <div class="flex items-center gap-2 font-semibold"
                                 :class="isInsideRadius ? 'text-emerald-700' : 'text-rose-600'">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0"
                                      :class="isInsideRadius ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                                <span x-text="isInsideRadius ? 'Berada di dalam area absensi' : 'Di luar area absensi!'"></span>
                            </div>
                            <div class="text-slate-600 mt-1">
                                Lokasi terdekat: <strong x-text="nearestLocation.name"></strong> &bull;
                                Jarak: <strong x-text="distanceMeters + ' m'"></strong>
                                (maks <span x-text="nearestLocation.radius_meters"></span> m)
                            </div>
                            <div class="text-[11px] text-slate-400 font-mono">
                                Lat: <span x-text="userLat?.toFixed(6)"></span>, Lng: <span x-text="userLng?.toFixed(6)"></span>
                                <span x-show="gpsAccuracy"> (&plusmn;<span x-text="Math.round(gpsAccuracy)"></span>m)</span>
                            </div>
                        </div>
                    </template>

                    <template x-if="locations.length === 0">
                        <div class="text-rose-600 font-medium">
                            Belum ada lokasi absensi aktif yang diatur oleh Admin.
                        </div>
                    </template>
                </div>
            </div>

            {{-- // STEP 2: AMBIL FOTO SELFIE LANGSUNG DARI KAMERA // --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-slate-900 text-white text-xs font-bold flex items-center justify-center">2</span>
                        <h2 class="text-sm font-bold text-slate-900">Foto Selfie Langsung</h2>
                    </div>
                    <span class="text-[11px] text-slate-400" x-text="photoData ? 'Foto siap dikirim' : 'Wajib ambil foto'"></span>
                </div>

                <div class="p-3.5 space-y-3">
                    {{-- // AREA KAMERA / PREVIEW HASIL FOTO // --}}
                    <div class="relative w-full aspect-[4/3] rounded-xl overflow-hidden bg-slate-900 flex items-center justify-center">
                        <video x-ref="video" autoplay playsinline muted
                               x-show="cameraActive && !photoData"
                               class="w-full h-full object-cover -scale-x-100"></video>

                        <img x-show="photoData" :src="photoData" alt="Preview Selfie"
                             class="w-full h-full object-cover">

                        <div x-show="!cameraActive && !photoData" class="text-center px-5 text-slate-300 space-y-2">
                            <svg class="w-10 h-10 mx-auto text-slate-500" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM18.75 10.5h.008v.008h-.008V10.5z" />
                            </svg>
                            <p class="text-xs" x-text="cameraError || 'Klik tombol di bawah untuk mengaktifkan kamera depan'"></p>
                        </div>
                    </div>

                    <canvas x-ref="canvas" class="hidden"></canvas>

                    {{-- // TOMBOL KONTROL KAMERA // --}}
                    <div class="flex gap-2">
                        <template x-if="!cameraActive && !photoData">
                            <button type="button" @click="startCamera()"
                                    class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition cursor-pointer">
                                Aktifkan Kamera
                            </button>
                        </template>

                        <template x-if="cameraActive && !photoData">
                            <button type="button" @click="capturePhoto()"
                                    class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition cursor-pointer">
                                Ambil Foto Selfie
                            </button>
                        </template>

                        <template x-if="photoData">
                            <button type="button" @click="retakePhoto()"
                                    class="w-full py-2.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-semibold transition cursor-pointer">
                                Ulangi Foto
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            {{-- // STEP 3: CATATAN OPSIONAL & TOMBOL KIRIM ABSENSI // --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-4 space-y-3">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Catatan (Opsional)</label>
                    <input type="text" x-model="notes" maxlength="200"
                           placeholder="Contoh: Dinas pagi / tugas piket"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                </div>

                <button type="button"
                        @click="submitAttendance()"
                        :disabled="!canSubmit || submitting"
                        :class="canSubmit && !submitting
                            ? (attendanceType === 'in' ? 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-md cursor-pointer' : 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-md cursor-pointer')
                            : 'bg-slate-200 text-slate-400 cursor-not-allowed'"
                        class="w-full py-3.5 rounded-xl font-bold text-sm transition flex items-center justify-center gap-2">
                    <svg x-show="submitting" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                    </svg>
                    <span x-text="submitting ? 'Mengirim Absensi...' : (attendanceType === 'in' ? 'Kirim Absen Masuk' : 'Kirim Absen Pulang')"></span>
                </button>

                <p class="text-[11px] text-center text-slate-500" x-show="!canSubmit">
                    <span x-show="!isInsideRadius">Pastikan posisi GPS Anda berada di dalam radius kantor. </span>
                    <span x-show="!photoData">Ambil foto selfie terlebih dahulu.</span>
                </p>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    // === JAM REAL-TIME SINKRON WAKTU SERVER === //
    function liveClock(serverMs) {
        return {
            offset: serverMs - Date.now(),
            timeText: '--:--:--',
            start() {
                this.tick();
                setInterval(() => this.tick(), 1000);
            },
            tick() {
                const now = new Date(Date.now() + this.offset);
                const pad = n => String(n).padStart(2, '0');
                this.timeText = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
            }
        };
    }

    // === LOGIKA GPS, PETA LEAFLET, KAMERA SELFIE & SUBMIT ABSENSI === //
    function attendanceApp(config) {
        return {
            locations: config.locations || [],
            submitUrl: config.submitUrl,
            csrfToken: config.csrfToken,
            attendanceType: config.attendanceType,

            isSecureContext: window.isSecureContext || location.hostname === 'localhost' || location.hostname === '127.0.0.1',
            map: null,
            userMarker: null,

            gpsLoading: false,
            gpsError: null,
            userLat: null,
            userLng: null,
            gpsAccuracy: null,
            nearestLocation: null,
            distanceMeters: null,
            isInsideRadius: false,

            stream: null,
            cameraActive: false,
            cameraError: null,
            photoData: null,

            notes: '',
            submitting: false,
            feedback: { ok: false, message: '' },

            get canSubmit() {
                return this.userLat !== null
                    && this.userLng !== null
                    && this.isInsideRadius
                    && !!this.photoData;
            },

            init() {
                this.$nextTick(() => {
                    this.initMap();
                    this.detectLocation();
                });
            },

            // === INISIALISASI PETA LEAFLET === //
            initMap() {
                if (!window.L) return;
                const first = this.locations[0] || { latitude: -6.2, longitude: 106.816667 };
                this.map = L.map('user-map', { zoomControl: true }).setView([first.latitude, first.longitude], 16);

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap'
                }).addTo(this.map);

                const officeIcon = L.divIcon({
                    className: '',
                    html: '<div class="office-marker"></div>',
                    iconSize: [22, 22],
                    iconAnchor: [11, 11],
                });

                this.locations.forEach(loc => {
                    L.marker([loc.latitude, loc.longitude], { icon: officeIcon })
                        .addTo(this.map)
                        .bindPopup(`<strong>${loc.name}</strong><br>Radius: ${loc.radius_meters} m`);

                    L.circle([loc.latitude, loc.longitude], {
                        radius: loc.radius_meters,
                        color: '#059669',
                        fillColor: '#10b981',
                        fillOpacity: 0.18,
                        weight: 2,
                    }).addTo(this.map);
                });
            },

            // === RUMUS HAVERSINE HITUNG JARAK (METER) === //
            haversine(lat1, lon1, lat2, lon2) {
                const R = 6371000;
                const toRad = v => v * Math.PI / 180;
                const dLat = toRad(lat2 - lat1);
                const dLon = toRad(lon2 - lon1);
                const a = Math.sin(dLat / 2) ** 2 +
                          Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
                return Math.round(2 * R * Math.asin(Math.sqrt(a)));
            },

            // === DETEKSI LOKASI GPS PENGGUNA === //
            detectLocation() {
                if (!navigator.geolocation) {
                    this.gpsError = 'Perangkat/browser Anda tidak mendukung fitur GPS.';
                    return;
                }

                this.gpsLoading = true;
                this.gpsError = null;

                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        this.gpsLoading = false;
                        this.userLat = pos.coords.latitude;
                        this.userLng = pos.coords.longitude;
                        this.gpsAccuracy = pos.coords.accuracy;
                        this.evaluateNearestLocation();
                        this.updateUserMarker();
                    },
                    (err) => {
                        this.gpsLoading = false;
                        if (err.code === 1) {
                            this.gpsError = 'Izin lokasi ditolak. Aktifkan izin lokasi di browser HP Anda lalu klik Perbarui.';
                        } else if (err.code === 2) {
                            this.gpsError = 'Sinyal GPS tidak tersedia. Pastikan GPS/Lokasi HP dalam keadaan aktif.';
                        } else {
                            this.gpsError = 'Waktu pencarian GPS habis. Coba klik Perbarui lagi.';
                        }
                    },
                    { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
                );
            },

            evaluateNearestLocation() {
                if (this.locations.length === 0) return;

                let best = null;
                let bestDist = Infinity;

                for (const loc of this.locations) {
                    const d = this.haversine(this.userLat, this.userLng, loc.latitude, loc.longitude);
                    if (d < bestDist) {
                        bestDist = d;
                        best = loc;
                    }
                }

                this.nearestLocation = best;
                this.distanceMeters = bestDist;
                this.isInsideRadius = bestDist <= best.radius_meters;
            },

            updateUserMarker() {
                if (!this.map || this.userLat === null) return;
                const userIcon = L.divIcon({
                    className: '',
                    html: '<div class="pulse-marker"></div>',
                    iconSize: [18, 18],
                    iconAnchor: [9, 9],
                });

                if (this.userMarker) {
                    this.userMarker.setLatLng([this.userLat, this.userLng]);
                } else {
                    this.userMarker = L.marker([this.userLat, this.userLng], { icon: userIcon })
                        .addTo(this.map)
                        .bindPopup('Posisi Anda Sekarang');
                }

                if (this.nearestLocation) {
                    const bounds = L.latLngBounds([
                        [this.userLat, this.userLng],
                        [this.nearestLocation.latitude, this.nearestLocation.longitude]
                    ]);
                    this.map.fitBounds(bounds, { padding: [35, 35], maxZoom: 17 });
                } else {
                    this.map.setView([this.userLat, this.userLng], 17);
                }
            },

            // === AKTIFKAN KAMERA DEPAN LANGSUNG === //
            async startCamera() {
                this.cameraError = null;
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    this.cameraError = 'Kamera tidak tersedia di browser ini (pastikan situs diakses via HTTPS atau localhost).';
                    return;
                }

                try {
                    this.stream = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: 'user', width: { ideal: 800 }, height: { ideal: 600 } },
                        audio: false,
                    });
                    this.$refs.video.srcObject = this.stream;
                    this.cameraActive = true;
                } catch (e) {
                    this.cameraError = 'Gagal membuka kamera. Pastikan izin kamera sudah diaktifkan di browser.';
                }
            },

            stopCamera() {
                if (this.stream) {
                    this.stream.getTracks().forEach(track => track.stop());
                    this.stream = null;
                }
                this.cameraActive = false;
            },

            // === AMBIL & KOMPRES FOTO SELFIE === //
            capturePhoto() {
                const video = this.$refs.video;
                const canvas = this.$refs.canvas;
                if (!video.videoWidth) return;

                const maxW = 800;
                const scale = Math.min(1, maxW / video.videoWidth);
                canvas.width = Math.round(video.videoWidth * scale);
                canvas.height = Math.round(video.videoHeight * scale);

                const ctx = canvas.getContext('2d');
                // Mirror agar sesuai preview selfie
                ctx.translate(canvas.width, 0);
                ctx.scale(-1, 1);
                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

                this.photoData = canvas.toDataURL('image/jpeg', 0.78);
                this.stopCamera();
            },

            retakePhoto() {
                this.photoData = null;
                this.startCamera();
            },

            // === KIRIM DATA ABSENSI KE SERVER === //
            async submitAttendance() {
                if (!this.canSubmit || this.submitting) return;

                this.submitting = true;
                this.feedback = { ok: false, message: '' };

                try {
                    const res = await fetch(this.submitUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({
                            type: this.attendanceType,
                            latitude: this.userLat,
                            longitude: this.userLng,
                            photo: this.photoData,
                            notes: this.notes,
                        }),
                    });

                    const data = await res.json();
                    this.feedback = {
                        ok: !!data.ok,
                        message: data.message || (res.ok ? 'Absensi berhasil!' : 'Gagal menyimpan absensi.'),
                    };

                    if (res.ok && data.ok) {
                        setTimeout(() => window.location.reload(), 1200);
                    }
                } catch (e) {
                    this.feedback = {
                        ok: false,
                        message: 'Terjadi gangguan jaringan. Silakan coba kirim ulang.',
                    };
                } finally {
                    this.submitting = false;
                }
            },
        };
    }
</script>
@endpush
