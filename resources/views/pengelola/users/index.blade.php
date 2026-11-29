@extends('layouts.app')

@section('title', 'Kelola Pengguna')
@section('heading', 'Kelola Akun Pengguna')
@section('subheading', 'Daftar, pencarian, filter, pagination, aktivasi akun, dan reset password')

@section('content')
<div class="space-y-5">
    <!-- Search & Filter Bar -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3 shadow-2xs">
        <form action="{{ route('pengelola.users.index') }}" method="GET" class="flex flex-wrap items-center gap-2.5 flex-1">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, username, NIK, divisi..."
                   class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 w-full sm:w-64">
            <select name="role" class="rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900">
                <option value="">Semua Role</option>
                <option value="karyawan" {{ $roleFilter === 'karyawan' ? 'selected' : '' }}>Karyawan</option>
                <option value="atasan" {{ $roleFilter === 'atasan' ? 'selected' : '' }}>Atasan</option>
                <option value="finance" {{ $roleFilter === 'finance' ? 'selected' : '' }}>Finance</option>
                <option value="admin" {{ $roleFilter === 'admin' ? 'selected' : '' }}>Admin</option>
                <option value="pengelola" {{ $roleFilter === 'pengelola' ? 'selected' : '' }}>Pengelola</option>
            </select>
            <select name="status" class="rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900">
                <option value="">Semua Status</option>
                <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>Aktif</option>
                <option value="inactive" {{ $statusFilter === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
            </select>
            <select name="division" class="rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900">
                <option value="">Semua Divisi</option>
                @foreach($divisions as $div)
                    <option value="{{ $div }}" {{ $divisionFilter === $div ? 'selected' : '' }}>{{ $div }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold cursor-pointer">Filter</button>
            @if($search || $roleFilter || $statusFilter || $divisionFilter)
                <a href="{{ route('pengelola.users.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 text-xs font-semibold text-slate-700">Reset</a>
            @endif
        </form>

        <a href="{{ route('pengelola.users.create') }}" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold text-center">
            + Buat Akun Baru
        </a>
    </div>

    <!-- Users Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        @if($users->isEmpty())
            <div class="p-10 text-center text-sm text-slate-500">Tidak ada pengguna yang sesuai kriteria pencarian.</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">Nama &amp; Username</th>
                            <th class="px-5 py-3">NIK</th>
                            <th class="px-5 py-3">Role</th>
                            <th class="px-5 py-3">Kode Divisi</th>
                            <th class="px-5 py-3">Atasan Terhubung</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($users as $u)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-slate-900">{{ $u->name }}</div>
                                    <div class="text-xs font-mono text-blue-700">{{ $u->username }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-xs font-semibold text-slate-700">{{ $u->nik ?? '-' }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-800 border border-slate-300">
                                        {{ $u->roleLabel() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-xs text-slate-900">{{ $u->division_code }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $u->division_name }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-700">
                                    {{ $u->supervisor?->name ?? '-' }}
                                </td>
                                <td class="px-5 py-3.5">
                                    @if($u->is_active)
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-50 text-red-700 border border-red-200">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                                    <a href="{{ route('pengelola.users.edit', $u) }}" class="inline-block px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-800">
                                        Edit
                                    </a>

                                    <button type="button"
                                            onclick="openResetPasswordModal('{{ route('pengelola.users.reset-password', $u) }}', '{{ e($u->name) }}', '{{ e($u->username) }}')"
                                            class="inline-block px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-xs font-bold text-blue-700 cursor-pointer border-0">
                                        Reset Password
                                    </button>

                                    @if($u->id !== auth()->id())
                                        <button type="button"
                                                onclick="openDeleteUserModal('{{ route('pengelola.users.destroy', $u) }}', '{{ e($u->name) }}', '{{ e($u->username) }}', '{{ e($u->roleLabel()) }}')"
                                                class="inline-block px-2.5 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-xs font-bold text-red-700 cursor-pointer border-0">
                                            Hapus
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3.5 border-t border-slate-200">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Reset Password Modal (Never displays old password) -->
<div id="reset-pw-modal" class="fixed inset-0 z-40 hidden bg-slate-950/75 backdrop-blur-xs items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="font-extrabold text-base text-slate-900">Reset Password Akun</h3>
            <button type="button" onclick="closeResetPasswordModal()" class="text-xs font-bold text-slate-500 cursor-pointer">Tutup</button>
        </div>
        <p class="text-xs text-slate-600">
            Mengatur password baru untuk <strong id="reset-pw-target-name"></strong>. Password lama tidak pernah ditampilkan demi keamanan.
        </p>
        <form id="reset-pw-form" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Password Baru (Min. 8 karakter) *</label>
                <input type="password" name="new_password" required minlength="8" placeholder="Masukkan password baru"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Konfirmasi Password Baru *</label>
                <input type="password" name="new_password_confirmation" required minlength="8" placeholder="Ulangi password baru"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeResetPasswordModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer">
                    Simpan Password Baru
                </button>
            </div>
        </form>
    </div>
</div>
<!-- Delete User Confirmation Modal (Bootstrap 5) -->
<div class="modal fade" id="deleteUserModal" tabindex="-1" aria-labelledby="deleteUserLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content rounded-2xl border-0 shadow-xl overflow-hidden">
            <div class="modal-header border-b border-slate-100 px-5 py-3.5 bg-red-50">
                <h5 class="modal-title text-sm font-extrabold text-red-800 m-0" id="deleteUserLabel">
                    <i class="bi bi-trash3-fill me-1"></i> Konfirmasi Hapus Akun
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="delete-user-form" method="POST">
                @csrf
                @method('DELETE')
                <div class="modal-body px-5 py-4 text-xs text-slate-700 leading-relaxed space-y-2">
                    <p class="m-0">
                        Anda yakin ingin menghapus akun <strong id="delete-user-target"></strong>?
                    </p>
                    <p class="m-0 text-slate-500">
                        Akun ini akan langsung kehilangan akses login (karyawan resign). Riwayat pengajuan &amp; dokumen PDF lama tetap aman dan tidak terhapus.
                    </p>
                </div>
                <div class="modal-footer border-t border-slate-100 px-5 py-3 flex justify-end gap-2">
                    <button type="button" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-700 cursor-pointer" data-bs-dismiss="modal">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold border-0 cursor-pointer">
                        Ya, Hapus Akun
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openResetPasswordModal(resetUrl, name, username) {
        document.getElementById('reset-pw-target-name').textContent = `${name} (${username})`;
        document.getElementById('reset-pw-form').action = resetUrl;
        const modal = document.getElementById('reset-pw-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }
    function closeResetPasswordModal() {
        const modal = document.getElementById('reset-pw-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
    function openDeleteUserModal(deleteUrl, name, username, roleLabel) {
        document.getElementById('delete-user-target').textContent = `${name} (${username} · ${roleLabel})`;
        document.getElementById('delete-user-form').action = deleteUrl;
        const el = document.getElementById('deleteUserModal');
        if (el && window.bootstrap) {
            window.bootstrap.Modal.getOrCreateInstance(el).show();
        }
    }
</script>
@endpush
