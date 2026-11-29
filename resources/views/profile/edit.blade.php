@extends('layouts.app')

@section('title', 'Profil Saya')
@section('heading', 'Profil Saya')
@section('subheading', 'Ubah nama lengkap, foto profil, dan informasi kontak Anda')

@section('content')
<div class="max-w-3xl space-y-6">
    <!-- Locked Account Identity Box -->
    <div class="bg-blue-50/70 rounded-2xl border border-blue-200 p-5 text-xs sm:text-sm text-blue-950">
        <div class="font-extrabold text-blue-900 mb-1">Identitas Organisasi (Diatur oleh Pengelola Akun)</div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-2">
            <div class="bg-white rounded-xl p-3 border border-blue-100">
                <div class="text-[11px] text-slate-500">Username</div>
                <div class="font-bold text-slate-900">{{ $user->username }}</div>
            </div>
            <div class="bg-white rounded-xl p-3 border border-blue-100">
                <div class="text-[11px] text-slate-500">NIK Karyawan</div>
                <div class="font-bold text-slate-900">{{ $user->nik ?? '-' }}</div>
            </div>
            <div class="bg-white rounded-xl p-3 border border-blue-100">
                <div class="text-[11px] text-slate-500">Role Portal</div>
                <div class="font-bold text-slate-900">{{ $user->roleLabel() }}</div>
            </div>
            <div class="bg-white rounded-xl p-3 border border-blue-100">
                <div class="text-[11px] text-slate-500">Kode Divisi</div>
                <div class="font-bold text-slate-900">{{ $user->division_code }}</div>
            </div>
        </div>
        @if($user->role === 'karyawan')
            <div class="mt-2.5 text-xs text-blue-800">
                Atasan Pemeriksa Anda: <strong>{{ $user->supervisor?->name ?? 'Belum dihubungkan' }}</strong>.
                Role, kode divisi, dan atasan tidak dapat diubah sendiri oleh pengguna.
            </div>
        @endif
    </div>

    <!-- Editable Profile Form -->
    <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data"
          class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-5">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Nama Lengkap *</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Alamat Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}"
                       placeholder="Masukkan alamat email"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Nomor Telepon / WhatsApp</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                       placeholder="Masukkan nomor telepon"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
        </div>

        <!-- Profile Photo -->
        <div class="pt-4 border-t border-slate-100 space-y-2">
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Foto Profil (JPEG/PNG ≤ 5 MB)</label>
            <div class="flex flex-wrap items-center gap-4">
                <div class="relative shrink-0">
                    @if($user->avatarUrl())
                        <img id="avatar-preview-img" src="{{ $user->avatarUrl() }}" alt="Foto Profil" class="w-16 h-16 rounded-full object-cover border border-slate-300">
                    @else
                        <img id="avatar-preview-img" src="" alt="Foto Profil" class="hidden w-16 h-16 rounded-full object-cover border border-slate-300">
                        <span id="avatar-initials-fallback" class="w-16 h-16 rounded-full bg-[#155EEF] text-white text-lg font-extrabold flex items-center justify-center border border-slate-200">
                            {{ strtoupper(substr($user->name ?? 'U', 0, 2)) }}
                        </span>
                    @endif
                </div>
                <div class="space-y-2">
                    <input type="file" name="avatar" id="avatar-file-input" accept="image/jpeg,image/png"
                           class="block text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-blue-600 file:text-white file:font-semibold cursor-pointer">
                    @if($user->avatarUrl())
                        <label class="inline-flex items-center gap-1.5 text-xs text-red-600 font-semibold cursor-pointer">
                            <input type="checkbox" name="remove_avatar" value="1" class="rounded border-slate-300">
                            <span>Hapus foto profil saat ini</span>
                        </label>
                    @endif
                </div>
            </div>
        </div>

        @if($user->role === 'atasan')
            <div class="pt-4 border-t border-slate-100 space-y-3">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                    Tanda Tangan Default Atasan (Proporsi Asli Dipertahankan)
                </label>
                @if($user->signatureUrl())
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 inline-flex items-center gap-4">
                        <img src="{{ $user->signatureUrl() }}" alt="Tanda Tangan Atasan" class="max-h-16 w-auto object-contain">
                        <label class="inline-flex items-center gap-1.5 text-xs text-red-600 font-semibold cursor-pointer">
                            <input type="checkbox" name="remove_signature" value="1" class="rounded border-slate-300">
                            <span>Hapus tanda tangan</span>
                        </label>
                    </div>
                @endif
                <div>
                    <input type="file" name="signature" accept="image/jpeg,image/png"
                           class="block text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-slate-800 file:text-white file:font-semibold">
                    <p class="text-[11px] text-slate-500 mt-1">
                        Upload file PNG/JPEG tanda tangan Anda. Tanda tangan akan ditampilkan secara proporsional di atas nama Anda pada dokumen persetujuan A4.
                    </p>
                </div>
            </div>
        @endif

        <div class="flex justify-end pt-4 border-t border-slate-100">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold shadow-xs cursor-pointer">
                Simpan Perubahan Profil
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const input = document.getElementById('avatar-file-input');
        const img = document.getElementById('avatar-preview-img');
        const fallback = document.getElementById('avatar-initials-fallback');
        if (!input || !img) return;
        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (e) => {
                img.src = e.target.result;
                img.classList.remove('hidden');
                if (fallback) fallback.classList.add('hidden');
            };
            reader.readAsDataURL(file);
        });
    });
</script>
@endpush
