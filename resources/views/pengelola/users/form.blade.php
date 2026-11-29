@extends('layouts.app')

@section('title', $targetUser ? 'Edit Akun ' . $targetUser->username : 'Tambah Akun Pengguna')
@section('heading', $targetUser ? 'Edit Akun: ' . $targetUser->name : 'Tambah Akun Pengguna Baru')
@section('subheading', 'Atur username unik, NIK karyawan, role, kode divisi, dan hubungan karyawan dengan atasan')

@section('content')
<div class="max-w-3xl">
    <form action="{{ $targetUser ? route('pengelola.users.update', $targetUser) : route('pengelola.users.store') }}"
          method="POST" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-5">
        @csrf
        @if($targetUser)
            @method('PUT')
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Username Unik *</label>
                <input type="text" name="username" value="{{ old('username', $targetUser?->username) }}" required
                       placeholder="Masukkan username unik"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">NIK Karyawan (Wajib untuk Karyawan)</label>
                <input type="text" name="nik" value="{{ old('nik', $targetUser?->nik) }}"
                       placeholder="Masukkan NIK karyawan"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Nama Lengkap *</label>
                <input type="text" name="name" value="{{ old('name', $targetUser?->name) }}" required
                       placeholder="Masukkan nama lengkap pengguna"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email', $targetUser?->email) }}"
                       placeholder="Masukkan alamat email"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">No. Telepon</label>
                <input type="text" name="phone" value="{{ old('phone', $targetUser?->phone) }}"
                       placeholder="Masukkan nomor telepon"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Role Portal *</label>
                <select name="role" id="role-select" onchange="toggleSupervisorSelect()" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    @foreach(['karyawan' => 'Karyawan', 'atasan' => 'Atasan', 'finance' => 'Finance', 'admin' => 'Admin', 'pengelola' => 'Pengelola Akun'] as $rKey => $rLabel)
                        <option value="{{ $rKey }}" {{ old('role', $targetUser?->role ?? 'karyawan') === $rKey ? 'selected' : '' }}>{{ $rLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div id="supervisor-field-wrap">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Atasan Pemeriksa (Untuk Karyawan) *</label>
                <select name="supervisor_id" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    <option value="">-- Pilih Atasan Aktif --</option>
                    @foreach($supervisors as $sup)
                        <option value="{{ $sup->id }}" {{ (int) old('supervisor_id', $targetUser?->supervisor_id) === $sup->id ? 'selected' : '' }}>
                            {{ $sup->name }} ({{ $sup->division_code }} · {{ $sup->username }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Kode Divisi *</label>
                <input type="text" name="division_code" value="{{ old('division_code', $targetUser?->division_code ?? 'SALES-JKT') }}" required
                       placeholder="Masukkan kode divisi"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Nama Divisi *</label>
                <input type="text" name="division_name" value="{{ old('division_name', $targetUser?->division_name ?? 'Sales & Operasional Jakarta') }}" required
                       placeholder="Masukkan nama divisi"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
        </div>

        @if(!$targetUser)
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-slate-100">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Password Awal *</label>
                    <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Konfirmasi Password Awal *</label>
                    <input type="password" name="password_confirmation" required minlength="8" placeholder="Ulangi password"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>
        @endif

        <div class="pt-2">
            <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-slate-800 cursor-pointer">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $targetUser ? $targetUser->is_active : true) ? 'checked' : '' }}
                       class="w-4 h-4 rounded border-slate-300 text-blue-600">
                <span>Akun berstatus Aktif (dapat login ke portal)</span>
            </label>
        </div>

        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
            <a href="{{ route('pengelola.users.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm font-semibold text-slate-700">
                Batal
            </a>
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold cursor-pointer">
                Simpan Akun Pengguna
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    function toggleSupervisorSelect() {
        const role = document.getElementById('role-select').value;
        const wrap = document.getElementById('supervisor-field-wrap');
        wrap.style.opacity = role === 'karyawan' ? '1' : '0.45';
    }
    document.addEventListener('DOMContentLoaded', toggleSupervisorSelect);
</script>
@endpush
