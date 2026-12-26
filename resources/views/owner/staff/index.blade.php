@extends('layouts.panel')

@section('title', 'Kelola Akun Staff - Camank Laundry')
@section('page_title', 'Kelola Akun Staff')

@section('topbar_actions')
    <button type="button" onclick="openCreateStaffModal()"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer">
        <span>+ Tambah Akun Staff</span>
    </button>
@endsection

@section('content')
<div class="space-y-5">
    {{-- Filter Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
        <form method="GET" action="{{ route('owner.staff.index') }}" class="flex flex-col sm:flex-row gap-3">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, email, atau no. HP staff..."
                   class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
            <select name="status" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                <option value="">Semua Status</option>
                <option value="active" @selected($status === 'active')>Aktif</option>
                <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                Filter
            </button>
            @if($search !== '' || $status !== '')
                <a href="{{ route('owner.staff.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold inline-flex items-center justify-center">
                    Reset
                </a>
            @endif
        </form>
    </div>

    {{-- Staff Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5">Nama Staff</th>
                        <th class="px-5 py-3.5">Email Login</th>
                        <th class="px-5 py-3.5">No. HP</th>
                        <th class="px-5 py-3.5">Transaksi Dicatat</th>
                        <th class="px-5 py-3.5">Status Akun</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($staffMembers as $member)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $member->name }}</td>
                            <td class="px-5 py-3.5 text-slate-600 font-mono text-xs">{{ $member->email }}</td>
                            <td class="px-5 py-3.5 text-slate-600 text-xs">{{ $member->phone ?: '-' }}</td>
                            <td class="px-5 py-3.5 text-xs font-semibold text-blue-600">{{ $member->transactions_count }} order</td>
                            <td class="px-5 py-3.5">
                                @if($member->is_active)
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif</span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                <button type="button"
                                        data-member="{{ json_encode($member) }}"
                                        onclick="openEditStaffModal(JSON.parse(this.dataset.member))"
                                        class="px-3 py-1.5 rounded-lg border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-semibold cursor-pointer">
                                    Edit / Password
                                </button>
                                <form method="POST" action="{{ route('owner.staff.destroy', $member) }}" class="inline"
                                      onsubmit="return confirm('Hapus akun staff {{ $member->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-semibold cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-500 text-sm">Belum ada akun staff ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($staffMembers->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $staffMembers->links() }}</div>
        @endif
    </div>
</div>

{{-- Create Modal --}}
<div id="create-staff-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Tambah Akun Staff Baru</h3>
            <button type="button" onclick="closeModal('create-staff-modal')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
        </div>
        <form method="POST" action="{{ route('owner.staff.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                <input type="text" name="name" required pattern="[A-Za-z\s]+"
                       title="Nama hanya boleh berisi huruf dan spasi (tanpa angka atau simbol)"
                       oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')"
                       placeholder="Contoh: Budi Santoso"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
                <p class="text-[11px] text-slate-500 mt-1">Hanya huruf dan spasi (tanpa angka atau simbol).</p>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Email Login *</label>
                <input type="email" name="email" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor HP</label>
                <input type="tel" name="phone" inputmode="numeric"
                       pattern="(08|62)[0-9]{7,13}" minlength="9" maxlength="15"
                       title="Nomor telepon harus diawali 08 atau 62 dan hanya berisi angka (9–15 digit)"
                       oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                       placeholder="Contoh: 081234567890 atau 6281234567890"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
                <p class="text-[11px] text-slate-500 mt-1">Diawali 08 atau 62 (hanya angka, 9–15 digit).</p>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Password Akun *</label>
                <div class="relative">
                    <input id="create-staff-password" type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 pr-16 text-sm focus:border-blue-500 outline-none">
                    <button type="button" onclick="togglePassField('create-staff-password')"
                            class="absolute inset-y-0 right-0 px-3 text-xs font-semibold text-blue-600 cursor-pointer">Lihat</button>
                </div>
            </div>
            <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-blue-600">
                <span>Akun langsung aktif</span>
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('create-staff-modal')" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">Simpan Staff</button>
            </div>
        </form>
    </div>
</div>

{{-- Edit Modal --}}
<div id="edit-staff-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Edit Akun & Password Staff</h3>
            <button type="button" onclick="closeModal('edit-staff-modal')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
        </div>
        <form id="edit-staff-form" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                <input id="edit-staff-name" type="text" name="name" required pattern="[A-Za-z\s]+"
                       title="Nama hanya boleh berisi huruf dan spasi (tanpa angka atau simbol)"
                       oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
                <p class="text-[11px] text-slate-500 mt-1">Hanya huruf dan spasi (tanpa angka atau simbol).</p>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Email Login *</label>
                <input id="edit-staff-email" type="email" name="email" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor HP</label>
                <input id="edit-staff-phone" type="tel" name="phone" inputmode="numeric"
                       pattern="(08|62)[0-9]{7,13}" minlength="9" maxlength="15"
                       title="Nomor telepon harus diawali 08 atau 62 dan hanya berisi angka (9–15 digit)"
                       oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                       placeholder="Contoh: 081234567890 atau 6281234567890"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
                <p class="text-[11px] text-slate-500 mt-1">Diawali 08 atau 62 (hanya angka, 9–15 digit).</p>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Reset / Ganti Password (Opsional)</label>
                <div class="relative">
                    <input id="edit-staff-password" type="password" name="password" minlength="6" placeholder="Kosongkan jika tidak mengubah password"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 pr-16 text-sm focus:border-blue-500 outline-none">
                    <button type="button" onclick="togglePassField('edit-staff-password')"
                            class="absolute inset-y-0 right-0 px-3 text-xs font-semibold text-blue-600 cursor-pointer">Lihat</button>
                </div>
            </div>
            <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                <input id="edit-staff-active" type="checkbox" name="is_active" value="1" class="rounded border-slate-300 text-blue-600">
                <span>Akun aktif</span>
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('edit-staff-modal')" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">Perbarui Akun</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openCreateStaffModal() {
        const m = document.getElementById('create-staff-modal');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }
    function openEditStaffModal(member) {
        document.getElementById('edit-staff-form').action = `{{ url('/owner/staff') }}/${member.id}`;
        document.getElementById('edit-staff-name').value = member.name || '';
        document.getElementById('edit-staff-email').value = member.email || '';
        document.getElementById('edit-staff-phone').value = member.phone || '';
        document.getElementById('edit-staff-password').value = '';
        document.getElementById('edit-staff-active').checked = !!member.is_active;
        const m = document.getElementById('edit-staff-modal');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }
    function closeModal(id) {
        const m = document.getElementById(id);
        m.classList.add('hidden');
        m.classList.remove('flex');
    }
    function togglePassField(id) {
        const el = document.getElementById(id);
        el.type = el.type === 'password' ? 'text' : 'password';
    }
</script>
@endpush
@endsection
