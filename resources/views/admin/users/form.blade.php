@extends('layouts.app')

@section('title', $targetUser ? 'Edit Akun ' . $targetUser->username : 'Tambah Akun Pengguna')
@section('heading', $targetUser ? 'Edit Akun: ' . $targetUser->name : 'Tambah Akun Pengguna Baru')
@section('subheading', 'Atur username unik, NIK karyawan, role, kode divisi (khusus Atasan Pemeriksa), dan hubungan karyawan')

@section('content')
<div class="max-w-3xl animate-slide-in">
    <form action="{{ $targetUser ? route('admin.users.update', $targetUser) : route('admin.users.store') }}"
          method="POST" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-5">
        @csrf
        @if($targetUser)
            @method('PUT')
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Username Unik *</label>
                <input type="text" name="username" value="{{ old('username', $targetUser?->username) }}" required
                       placeholder="Masukkan username unik"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-[#151923]">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">NIK Karyawan (Wajib untuk Karyawan)</label>
                <input type="text" name="nik" value="{{ old('nik', $targetUser?->nik) }}"
                       placeholder="Masukkan NIK karyawan"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-[#151923]">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Nama Lengkap *</label>
                <input type="text" name="name" value="{{ old('name', $targetUser?->name) }}" required
                       placeholder="Masukkan nama lengkap pengguna"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-[#151923]">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email', $targetUser?->email) }}"
                       placeholder="Masukkan alamat email"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-[#151923]">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">No. Telepon</label>
                <input type="text" name="phone" value="{{ old('phone', $targetUser?->phone) }}"
                       placeholder="Masukkan nomor telepon"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-[#151923]">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Role Portal *</label>
                <select name="role" id="role-select" onchange="toggleRoleDependentFields()" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-[#151923]">
                    @foreach(['karyawan' => 'Karyawan', 'atasan' => 'Atasan Pemeriksa', 'finance' => 'Finance', 'admin' => 'Admin'] as $rKey => $rLabel)
                        <option value="{{ $rKey }}" {{ old('role', $targetUser?->role ?? 'karyawan') === $rKey ? 'selected' : '' }}>{{ $rLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div id="supervisor-field-wrap">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Atasan Pemeriksa (Untuk Karyawan) *</label>
                <select name="supervisor_id" id="supervisor-select" onchange="updateInheritedDivision()" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-[#151923]">
                    <option value="">-- Pilih Atasan Aktif --</option>
                    @foreach($supervisors as $sup)
                        <option value="{{ $sup->id }}" data-division-code="{{ $sup->division_code }}" data-division-name="{{ $sup->division_name }}"
                                {{ (int) old('supervisor_id', $targetUser?->supervisor_id) === $sup->id ? 'selected' : '' }}>
                            {{ $sup->name }} ({{ $sup->division_code }} · {{ $sup->username }})
                        </option>
                    @endforeach
                </select>
                <p id="karyawan-division-preview" class="text-[11px] text-[#155EEF] font-semibold mt-1 mb-0">
                    Kode Divisi karyawan otomatis mengikuti Atasan Pemeriksa yang dipilih.
                </p>
            </div>
            <div id="division-fields-wrap" class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Kode Divisi (Khusus Atasan Pemeriksa) *</label>
                    <input type="text" name="division_code" id="division_code_input" value="{{ old('division_code', $targetUser?->division_code ?? 'SALES-JKT') }}"
                           placeholder="Contoh: SALES-JKT, OPS-BDG"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase text-[#151923]">
                    <p class="text-[11px] text-slate-500 mt-1 mb-0">Hanya diisi untuk role Atasan Pemeriksa sebagai kode divisi tim yang dinaungi.</p>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Nama Divisi (Opsional)</label>
                    <input type="text" name="division_name" id="division_name_input" value="{{ old('division_name', $targetUser?->division_name ?? 'Sales & Operasional Jakarta') }}"
                           placeholder="Contoh: Sales & Operasional Jakarta"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-[#151923]">
                </div>
            </div>
        </div>

        @if(!$targetUser)
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-slate-100">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Password Awal *</label>
                    <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-[#151923]">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Konfirmasi Password Awal *</label>
                    <input type="password" name="password_confirmation" required minlength="8" placeholder="Ulangi password"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-[#151923]">
                </div>
            </div>
        @endif

        <div class="pt-2">
            <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-[#151923] cursor-pointer">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $targetUser ? $targetUser->is_active : true) ? 'checked' : '' }}
                       class="w-4 h-4 rounded border-slate-300 text-[#155EEF]">
                <span>Akun berstatus Aktif (dapat login ke portal)</span>
            </label>
        </div>

        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
            <a href="{{ route('admin.users.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs sm:text-sm font-semibold text-slate-700 no-underline">
                Batal
            </a>
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs sm:text-sm font-bold border-0 cursor-pointer">
                Simpan Akun Pengguna
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    function updateInheritedDivision() {
        const select = document.getElementById('supervisor-select');
        const preview = document.getElementById('karyawan-division-preview');
        if (!select || !preview) return;
        const opt = select.options[select.selectedIndex];
        const code = opt?.dataset?.divisionCode || '';
        const name = opt?.dataset?.divisionName || '';
        if (code) {
            preview.textContent = `Kode Divisi otomatis mengikuti Atasan: ${code}${name ? ' (' + name + ')' : ''}`;
        } else {
            preview.textContent = 'Kode Divisi karyawan otomatis mengikuti Atasan Pemeriksa yang dipilih.';
        }
    }

    function toggleRoleDependentFields() {
        const role = document.getElementById('role-select').value;
        const supWrap = document.getElementById('supervisor-field-wrap');
        const supSelect = document.getElementById('supervisor-select');
        const divWrap = document.getElementById('division-fields-wrap');
        const divCodeInput = document.getElementById('division_code_input');

        if (role === 'karyawan') {
            supWrap.classList.remove('hidden');
            supSelect.required = true;
            divWrap.classList.add('hidden');
            divCodeInput.required = false;
            updateInheritedDivision();
        } else if (role === 'atasan') {
            supWrap.classList.add('hidden');
            supSelect.required = false;
            divWrap.classList.remove('hidden');
            divCodeInput.required = true;
        } else {
            supWrap.classList.add('hidden');
            supSelect.required = false;
            divWrap.classList.add('hidden');
            divCodeInput.required = false;
        }
    }
    document.addEventListener('DOMContentLoaded', toggleRoleDependentFields);
</script>
@endpush
