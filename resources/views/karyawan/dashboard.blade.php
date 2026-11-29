@extends('layouts.app')

@section('title', 'Ringkasan Reimburse Karyawan')
@section('heading', 'Ringkasan Reimburse')
@section('subheading', 'Pantau status pengajuan reimbursement dan buat pengajuan baru')

@section('content')
<div class="space-y-6 animate-slide-in">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs">
        <div>
            <div class="text-xs font-bold uppercase tracking-wider text-[#155EEF]">Portal Karyawan</div>
            <h2 class="text-xl font-extrabold text-[#151923] mt-0.5 mb-0">Halo, {{ $user->name }}</h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-1 mb-0">
                NIK: <strong>{{ $user->nik ?? '-' }}</strong> ·
                Divisi: <strong>{{ $user->division_code }} ({{ $user->division_name }})</strong> ·
                Atasan Pemeriksa: <strong>{{ $user->supervisor?->name ?? 'Belum diatur Pengelola Akun' }}</strong>
            </p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <a href="{{ route('karyawan.claims.create') }}"
               class="btn-hover px-4 py-2.5 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-sm font-bold shadow-xs no-underline inline-flex items-center gap-1.5">
                <i class="bi bi-plus-lg"></i> Buat Pengajuan Baru
            </a>
            <a href="{{ route('karyawan.claims.index') }}"
               class="px-4 py-2.5 rounded-xl bg-[#F4F6FA] hover:bg-slate-200 text-[#151923] text-sm font-semibold no-underline">
                Reimburse Saya
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
        <a href="{{ route('karyawan.claims.index', ['status' => 'draft']) }}" class="bg-white rounded-2xl border border-slate-200 p-4 hover:border-[#155EEF] transition-ui shadow-xs no-underline">
            <div class="text-xs font-semibold text-slate-500">Draft</div>
            <div class="text-2xl font-extrabold text-[#151923] mt-1">{{ $counts['draft'] }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Belum dikirim</div>
        </a>
        <a href="{{ route('karyawan.claims.index', ['status' => 'submitted']) }}" class="bg-white rounded-2xl border border-blue-200 p-4 hover:border-[#155EEF] transition-ui shadow-xs no-underline">
            <div class="text-xs font-semibold text-[#155EEF]">Diajukan</div>
            <div class="text-2xl font-extrabold text-[#155EEF] mt-1">{{ $counts['submitted'] }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Menunggu Atasan</div>
        </a>
        <a href="{{ route('karyawan.claims.index', ['status' => 'revision_requested']) }}" class="bg-white rounded-2xl border border-amber-200 p-4 hover:border-amber-400 transition-ui shadow-xs no-underline">
            <div class="text-xs font-semibold text-amber-700">Perlu Revisi</div>
            <div class="text-2xl font-extrabold text-amber-700 mt-1">{{ $counts['revision_requested'] }}</div>
            <div class="text-[11px] text-amber-600 mt-0.5">Perbaiki &amp; kirim ulang</div>
        </a>
        <a href="{{ route('karyawan.claims.index', ['status' => 'approved']) }}" class="bg-white rounded-2xl border border-emerald-200 p-4 hover:border-emerald-400 transition-ui shadow-xs no-underline">
            <div class="text-xs font-semibold text-emerald-700">Disetujui</div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $counts['approved'] }}</div>
            <div class="text-[11px] text-emerald-600 mt-0.5">Dokumen siap</div>
        </a>
        <a href="{{ route('karyawan.claims.index', ['status' => 'rejected']) }}" class="bg-white rounded-2xl border border-red-200 p-4 hover:border-red-400 transition-ui shadow-xs no-underline">
            <div class="text-xs font-semibold text-red-700">Ditolak</div>
            <div class="text-2xl font-extrabold text-red-700 mt-1">{{ $counts['rejected'] }}</div>
            <div class="text-[11px] text-red-500 mt-0.5">Lihat alasan</div>
        </a>
    </div>

    <!-- Recent Claims Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-2">
            <div>
                <h3 class="font-bold text-base text-[#151923] m-0">Pengajuan Terbaru</h3>
                <p class="text-xs text-slate-500 mt-0.5 mb-0">Total nilai disetujui: <strong>Rp{{ number_format($counts['total_nominal'], 0, ',', '.') }}</strong></p>
            </div>
            <a href="{{ route('karyawan.claims.index') }}" class="text-xs font-bold text-[#155EEF] hover:underline no-underline">Lihat Semua &rarr;</a>
        </div>

        @if($recentClaims->isEmpty())
            <div class="p-10 text-center">
                <div class="text-sm font-bold text-slate-700">Belum ada pengajuan reimbursement</div>
                <p class="text-xs text-slate-500 mt-1">Klik tombol Buat Pengajuan Baru untuk mulai mencatat pengeluaran Anda.</p>
                <a href="{{ route('karyawan.claims.create') }}" class="inline-block mt-4 px-4 py-2 rounded-xl bg-[#155EEF] text-white text-xs font-bold no-underline">
                    + Buat Pengajuan Pertama
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F4F6FA] text-xs uppercase text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">No. Pengajuan</th>
                            <th class="px-5 py-3">Tujuan &amp; Kategori</th>
                            <th class="px-5 py-3">Total Nominal</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($recentClaims as $claim)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3.5 font-bold text-[#151923] whitespace-nowrap">
                                    {{ $claim->claim_number }}
                                    <div class="text-[11px] font-normal text-slate-500">{{ $claim->updated_at->format('d/m/Y H:i') }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-[#151923]">{{ $claim->title }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5">
                                        {{ $claim->items->count() }} rincian ·
                                        {{ $claim->items->map(fn($i) => $i->categoryLabel())->unique()->implode(', ') }}
                                    </div>
                                    @if(in_array($claim->status, ['revision_requested', 'rejected']) && $claim->review_note)
                                        <div class="mt-1.5 text-xs px-2.5 py-1 rounded-lg {{ $claim->status === 'revision_requested' ? 'bg-amber-50 text-amber-900 border border-amber-200' : 'bg-red-50 text-red-900 border border-red-200' }}">
                                            <strong>Catatan Atasan:</strong> {{ $claim->review_note }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 font-bold text-[#151923] whitespace-nowrap">
                                    Rp{{ number_format((float) $claim->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @include('partials.status-badge', ['status' => $claim->status])
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                                    <a href="{{ route('karyawan.claims.show', $claim) }}" class="inline-block px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-800 no-underline">Detail</a>
                                    @if($claim->isEditableByEmployee())
                                        <a href="{{ route('karyawan.claims.edit', $claim) }}" class="inline-block px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-xs font-bold text-white no-underline">
                                            {{ $claim->status === 'revision_requested' ? 'Perbaiki' : 'Edit' }}
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
