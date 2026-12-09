{{-- // HALAMAN KELOLA JADWAL & SHIFT KERJA (FLEKSIBEL BISA DIUBAH ADMIN) // --}}
@extends('layouts.admin')

@section('title', 'Jadwal & Shift')
@section('page-title', 'Pengaturan Jadwal & Shift Kerja')

@section('content')
    <div x-data="{
            editing: null,
            formAction: '{{ route('admin.schedules.store') }}',
            form: {
                name: '',
                target_category: 'all',
                check_in_time: '08:00',
                check_out_time: '16:00',
                late_tolerance_minutes: 15,
                work_days: [1, 2, 3, 4, 5],
                is_default: false,
                is_active: true
            },
            editSchedule(sch) {
                this.editing = sch.id;
                this.formAction = sch.update_url;
                this.form = {
                    name: sch.name,
                    target_category: sch.target_category,
                    check_in_time: sch.check_in_time,
                    check_out_time: sch.check_out_time,
                    late_tolerance_minutes: sch.late_tolerance_minutes,
                    work_days: sch.work_days.map(Number),
                    is_default: sch.is_default,
                    is_active: sch.is_active
                };
            },
            resetForm() {
                this.editing = null;
                this.formAction = '{{ route('admin.schedules.store') }}';
                this.form = {
                    name: '',
                    target_category: 'all',
                    check_in_time: '08:00',
                    check_out_time: '16:00',
                    late_tolerance_minutes: 15,
                    work_days: [1, 2, 3, 4, 5],
                    is_default: false,
                    is_active: true
                };
            },
            toggleDay(day) {
                if (this.form.work_days.includes(day)) {
                    this.form.work_days = this.form.work_days.filter(d => d !== day);
                } else {
                    this.form.work_days.push(day);
                }
            }
        }"
        class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        {{-- // KOLOM KIRI: FORM TAMBAH / EDIT JADWAL KERJA // --}}
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-xs p-5 h-fit">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-900" x-text="editing ? 'Edit Jadwal Kerja' : 'Buat Jadwal / Shift Baru'"></h2>
                    <p class="text-xs text-slate-500">Admin bebas menambah atau mengubah jam masuk &amp; pulang kapan saja.</p>
                </div>
                <button type="button" x-show="editing" @click="resetForm()"
                        class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700 cursor-pointer">
                    Batal Edit
                </button>
            </div>

            <form method="POST" :action="formAction" class="space-y-4 text-xs">
                @csrf
                <template x-if="editing">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div>
                    <label class="block font-medium text-slate-700 mb-1">Nama Jadwal / Shift</label>
                    <input type="text" name="name" x-model="form.name" required
                           placeholder="Contoh: Reguler Pos Bakum / Shift Pagi Satpam"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none focus:border-emerald-500">
                </div>

                <div>
                    <label class="block font-medium text-slate-700 mb-1">Berlaku Untuk Kategori</label>
                    <select name="target_category" x-model="form.target_category"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none focus:border-emerald-500">
                        <option value="all">Semua Kategori</option>
                        <option value="pos_bakum">Pos Bakum</option>
                        <option value="outsourcing">Outsourcing</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Jam Masuk</label>
                        <input type="time" name="check_in_time" x-model="form.check_in_time" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Jam Pulang</label>
                        <input type="time" name="check_out_time" x-model="form.check_out_time" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono outline-none focus:border-emerald-500">
                    </div>
                </div>

                <div>
                    <label class="block font-medium text-slate-700 mb-1">Toleransi Keterlambatan (Menit)</label>
                    <input type="number" min="0" max="240" name="late_tolerance_minutes" x-model.number="form.late_tolerance_minutes" required
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono outline-none focus:border-emerald-500">
                    <p class="text-[11px] text-slate-400 mt-1">Misal jam masuk 08:00 &amp; toleransi 15 menit, maka terlambat dihitung setelah 08:15.</p>
                </div>

                {{-- // PILIHAN HARI KERJA // --}}
                <div>
                    <label class="block font-medium text-slate-700 mb-1.5">Hari Kerja</label>
                    <div class="grid grid-cols-4 gap-2">
                        @foreach($dayNames as $num => $dayLabel)
                            <label class="cursor-pointer">
                                <input type="checkbox" name="work_days[]" value="{{ $num }}"
                                       :checked="form.work_days.includes({{ $num }})"
                                       @change="toggleDay({{ $num }})"
                                       class="peer sr-only">
                                <div class="text-center py-1.5 px-2 rounded-xl border border-slate-200 text-[11px] font-medium text-slate-600 peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:border-emerald-600 transition">
                                    {{ $dayLabel }}
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-2 pt-1">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_default" value="1" x-model="form.is_default"
                               class="rounded border-slate-300 text-emerald-600">
                        <span class="text-slate-700 font-medium">Jadikan jadwal default untuk kategori ini</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active"
                               class="rounded border-slate-300 text-emerald-600">
                        <span class="text-slate-700 font-medium">Jadwal Aktif</span>
                    </label>
                </div>

                <button type="submit"
                        class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold cursor-pointer shadow-xs transition"
                        x-text="editing ? 'Simpan Perubahan Jadwal' : 'Tambah Jadwal'">
                </button>
            </form>
        </div>

        {{-- // KOLOM KANAN: DAFTAR JADWAL TERSIMPAN // --}}
        <div class="lg:col-span-7 space-y-3">
            <h2 class="text-sm font-bold text-slate-900 px-1">Daftar Jadwal Kerja ({{ $schedules->count() }})</h2>

            @forelse($schedules as $sch)
                @php
                    $schData = [
                        'id' => $sch->id,
                        'name' => $sch->name,
                        'target_category' => $sch->target_category,
                        'check_in_time' => $sch->check_in_time,
                        'check_out_time' => $sch->check_out_time,
                        'late_tolerance_minutes' => (int) $sch->late_tolerance_minutes,
                        'work_days' => $sch->work_days ?? [1, 2, 3, 4, 5],
                        'is_default' => (bool) $sch->is_default,
                        'is_active' => (bool) $sch->is_active,
                        'update_url' => route('admin.schedules.update', $sch),
                    ];
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-wrap items-center justify-between gap-4"
                     :class="editing === {{ $sch->id }} ? 'ring-2 ring-emerald-500 border-emerald-500' : ''">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-sm text-slate-900">{{ $sch->name }}</span>
                            @if($sch->is_default)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-800">Default</span>
                            @endif
                            @if(! $sch->is_active)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-500">Nonaktif</span>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                            <span class="font-mono font-bold text-slate-900 bg-slate-100 px-2.5 py-0.5 rounded-lg">
                                {{ $sch->check_in_time }} – {{ $sch->check_out_time }}
                            </span>
                            <span>Toleransi: <strong>{{ $sch->late_tolerance_minutes }} mnt</strong></span>
                            <span>&bull;</span>
                            <span>{{ $sch->workDaysLabel() }}</span>
                        </div>

                        <div class="text-[11px] text-slate-500">
                            Kategori: <strong>{{ $sch->targetCategoryLabel() }}</strong> &bull;
                            Dipakai khusus oleh {{ $sch->users_count }} pegawai
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" @click="editSchedule(@js($schData))"
                                class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                            Edit
                        </button>
                        <form method="POST" action="{{ route('admin.schedules.destroy', $sch) }}"
                              onsubmit="return confirm('Hapus jadwal {{ $sch->name }}?')">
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
                <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-xs text-slate-500">
                    Belum ada jadwal yang dibuat.
                </div>
            @endforelse
        </div>
    </div>
@endsection
