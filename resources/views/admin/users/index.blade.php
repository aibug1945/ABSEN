{{-- // HALAMAN KELOLA PEGAWAI & PERSETUJUAN (APPROVAL) AKUN // --}}
@extends('layouts.admin')

@section('title', 'Pegawai & Approval')
@section('page-title', 'Pegawai & Persetujuan Akun')

@section('content')
    <div x-data="{
            showAddModal: false,
            editUser: null,
            approveUser: null,
            rejectUser: null
        }" class="space-y-5">

        {{-- // TAB STATUS & TOMBOL TAMBAH PEGAWAI MANUAL // --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5 bg-white p-1.5 rounded-2xl border border-slate-200 text-xs">
                <a href="{{ route('admin.users.index', ['status' => 'all', 'category' => $category, 'q' => $search]) }}"
                   class="px-3.5 py-2 rounded-xl font-semibold transition {{ $status === 'all' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    Semua ({{ $counts['all'] }})
                </a>
                <a href="{{ route('admin.users.index', ['status' => 'pending', 'category' => $category, 'q' => $search]) }}"
                   class="px-3.5 py-2 rounded-xl font-semibold transition flex items-center gap-1.5 {{ $status === 'pending' ? 'bg-amber-500 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span>Menunggu Approval</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $status === 'pending' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800' }}">
                        {{ $counts['pending'] }}
                    </span>
                </a>
                <a href="{{ route('admin.users.index', ['status' => 'approved', 'category' => $category, 'q' => $search]) }}"
                   class="px-3.5 py-2 rounded-xl font-semibold transition {{ $status === 'approved' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    Aktif ({{ $counts['approved'] }})
                </a>
                <a href="{{ route('admin.users.index', ['status' => 'rejected', 'category' => $category, 'q' => $search]) }}"
                   class="px-3.5 py-2 rounded-xl font-semibold transition {{ $status === 'rejected' ? 'bg-rose-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    Ditolak ({{ $counts['rejected'] }})
                </a>
            </div>

            <button type="button" @click="showAddModal = true"
                    class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs cursor-pointer transition">
                + Tambah Pegawai
            </button>
        </div>

        {{-- // FILTER KATEGORI & PENCARIAN OTOMATIS (TANPA TOMBOL CARI) // --}}
        <form method="GET" action="{{ route('admin.users.index') }}"
              x-ref="filterForm"
              class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center gap-3 shadow-xs">
            <input type="hidden" name="status" value="{{ $status }}">

            <select name="category"
                    @change="$refs.filterForm.submit()"
                    class="rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-emerald-500 outline-none cursor-pointer">
                <option value="all" {{ $category === 'all' ? 'selected' : '' }}>Semua Kategori</option>
                <option value="pos_bakum" {{ $category === 'pos_bakum' ? 'selected' : '' }}>Pos Bakum</option>
                <option value="outsourcing" {{ $category === 'outsourcing' ? 'selected' : '' }}>Outsourcing</option>
            </select>

            <div class="relative flex-1 min-w-[200px]">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                </svg>
                <input type="text" name="q" value="{{ $search }}"
                       placeholder="Ketik nama atau email untuk mencari otomatis..."
                       @input.debounce.400ms="$refs.filterForm.submit()"
                       x-init="if ($el.value) { $el.focus(); $el.setSelectionRange($el.value.length, $el.value.length); }"
                       class="w-full rounded-xl border border-slate-300 pl-9 pr-3.5 py-2 text-xs focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
            </div>

            @if($search !== '' || $category !== 'all')
                <a href="{{ route('admin.users.index', ['status' => $status]) }}"
                   class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-600 hover:text-slate-900 transition">
                    Reset
                </a>
            @endif
        </form>

        {{-- // TABEL DAFTAR PEGAWAI // --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">Nama &amp; Email</th>
                            <th class="px-5 py-3">Kategori</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Jadwal / Lokasi Khusus</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($users as $u)
                            @php
                                $uPayload = [
                                    'id' => $u->id,
                                    'name' => $u->name,
                                    'email' => $u->email,
                                    'category' => $u->category,
                                    'status' => $u->status,
                                    'schedule_id' => $u->schedule_id ?? '',
                                    'location_id' => $u->location_id ?? '',
                                    'update_url' => route('admin.users.update', $u),
                                    'approve_url' => route('admin.users.approve', $u),
                                    'reject_url' => route('admin.users.reject', $u),
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-900">{{ $u->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $u->email }}</div>
                                    <div class="text-[11px] text-slate-400">Daftar: {{ $u->created_at->format('d/m/Y H:i') }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $u->category === 'pos_bakum' ? 'bg-indigo-100 text-indigo-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $u->categoryLabel() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    @if($u->isApproved())
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Aktif</span>
                                    @elseif($u->isPending())
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">Menunggu</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">Ditolak</span>
                                        @if($u->rejection_reason)
                                            <div class="text-[11px] text-rose-600 mt-0.5">{{ $u->rejection_reason }}</div>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-600">
                                    <div>Jadwal: <strong>{{ $u->schedule?->name ?? 'Default Kategori' }}</strong></div>
                                    <div>Lokasi: <strong>{{ $u->location?->name ?? 'Default Kategori' }}</strong></div>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-1.5 flex-wrap justify-end">
                                        @if($u->isPending() || $u->isRejected())
                                            <button type="button" @click="approveUser = @js($uPayload)"
                                                    class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer">
                                                Setujui
                                            </button>
                                        @endif
                                        @if($u->isPending())
                                            <button type="button" @click="rejectUser = @js($uPayload)"
                                                    class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold cursor-pointer">
                                                Tolak
                                            </button>
                                        @endif
                                        <button type="button" @click="editUser = @js($uPayload)"
                                                class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('admin.users.destroy', $u) }}"
                                              onsubmit="return confirm('Hapus akun {{ $u->name }} beserta riwayat absensinya?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-2.5 py-1.5 rounded-lg text-rose-600 hover:bg-rose-50 text-xs font-semibold cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">
                                    Belum ada data pegawai yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($users->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">
                    {{ $users->links() }}
                </div>
            @endif
        </div>

        {{-- // MODAL TAMBAH PEGAWAI MANUAL OLEH ADMIN // --}}
        <div x-show="showAddModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
            <div @click.away="showAddModal = false" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <h3 class="text-base font-bold text-slate-900">Tambah Pegawai Baru</h3>
                <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Nama Lengkap</label>
                        <input type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Email</label>
                        <input type="email" name="email" required class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Password Awal</label>
                        <input type="password" name="password" required minlength="6" class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Kategori</label>
                        <select name="category" required class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none focus:border-emerald-500">
                            <option value="pos_bakum">Pos Bakum</option>
                            <option value="outsourcing">Outsourcing</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Jadwal Khusus (Opsional)</label>
                            <select name="schedule_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none">
                                <option value="">Ikuti Default Kategori</option>
                                @foreach($schedules as $sch)
                                    <option value="{{ $sch->id }}">{{ $sch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Lokasi Khusus (Opsional)</label>
                            <select name="location_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none">
                                <option value="">Ikuti Default Kategori</option>
                                @foreach($locations as $loc)
                                    <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-3">
                        <button type="button" @click="showAddModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold cursor-pointer">Simpan &amp; Aktifkan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- // MODAL PERSETUJUAN (APPROVE) AKUN PEGAWAI // --}}
        <div x-show="approveUser" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
            <div @click.away="approveUser = null" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <h3 class="text-base font-bold text-slate-900">Setujui Pendaftaran Akun</h3>
                <p class="text-xs text-slate-600">
                    Setujui akun <strong x-text="approveUser?.name"></strong> (<span x-text="approveUser?.email"></span>). Anda dapat menyesuaikan kategori, jadwal, atau lokasi sebelum mengaktifkan.
                </p>
                <form method="POST" :action="approveUser?.approve_url" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Kategori Pegawai</label>
                        <select name="category" x-model="approveUser.category" class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none">
                            <option value="pos_bakum">Pos Bakum</option>
                            <option value="outsourcing">Outsourcing</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Jadwal Kerja</label>
                        <select name="schedule_id" x-model="approveUser.schedule_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none">
                            <option value="">Ikuti Default Kategori</option>
                            @foreach($schedules as $sch)
                                <option value="{{ $sch->id }}">{{ $sch->name }} ({{ $sch->check_in_time }}–{{ $sch->check_out_time }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Lokasi Absensi</label>
                        <select name="location_id" x-model="approveUser.location_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none">
                            <option value="">Ikuti Default Kategori</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }} (Radius {{ $loc->radius_meters }}m)</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-3">
                        <button type="button" @click="approveUser = null" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold cursor-pointer">Setujui &amp; Aktifkan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- // MODAL TOLAK PENDAFTARAN // --}}
        <div x-show="rejectUser" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
            <div @click.away="rejectUser = null" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <h3 class="text-base font-bold text-slate-900">Tolak Pendaftaran</h3>
                <p class="text-xs text-slate-600">
                    Tolak pendaftaran <strong x-text="rejectUser?.name"></strong>?
                </p>
                <form method="POST" :action="rejectUser?.reject_url" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Alasan Penolakan (Opsional)</label>
                        <input type="text" name="rejection_reason" placeholder="Contoh: Bukan pegawai terdaftar / salah email"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none focus:border-rose-500">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="rejectUser = null" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-semibold cursor-pointer">Tolak Akun</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- // MODAL EDIT DATA PEGAWAI // --}}
        <div x-show="editUser" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
            <div @click.away="editUser = null" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <h3 class="text-base font-bold text-slate-900">Edit Data Pegawai</h3>
                <form method="POST" :action="editUser?.update_url" class="space-y-3 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Nama Lengkap</label>
                        <input type="text" name="name" x-model="editUser.name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Email</label>
                        <input type="email" name="email" x-model="editUser.email" required class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Kategori</label>
                            <select name="category" x-model="editUser.category" class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none">
                                <option value="pos_bakum">Pos Bakum</option>
                                <option value="outsourcing">Outsourcing</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Status Akun</label>
                            <select name="status" x-model="editUser.status" class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none">
                                <option value="approved">Aktif</option>
                                <option value="pending">Menunggu</option>
                                <option value="rejected">Ditolak</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Jadwal Khusus</label>
                            <select name="schedule_id" x-model="editUser.schedule_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none">
                                <option value="">Default Kategori</option>
                                @foreach($schedules as $sch)
                                    <option value="{{ $sch->id }}">{{ $sch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Lokasi Khusus</label>
                            <select name="location_id" x-model="editUser.location_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none">
                                <option value="">Default Kategori</option>
                                @foreach($locations as $loc)
                                    <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Reset Password (Kosongkan jika tidak diubah)</label>
                        <input type="password" name="password" minlength="6" placeholder="Isi password baru..."
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 outline-none">
                    </div>
                    <div class="flex justify-end gap-2 pt-3">
                        <button type="button" @click="editUser = null" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
