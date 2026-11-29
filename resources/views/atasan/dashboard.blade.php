@extends('layouts.app')

@section('title', 'Ringkasan Pemeriksaan Atasan')
@section('heading', 'Ringkasan Pemeriksaan Atasan')
@section('subheading', 'Periksa pengajuan karyawan yang ditugaskan kepada Anda')

@section('content')
<div class="space-y-6 animate-slide-in">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs">
        <div>
            <div class="text-xs font-bold uppercase tracking-wider text-[#155EEF]">Portal Atasan Pemeriksa</div>
            <h2 class="text-xl font-extrabold text-[#151923] mt-0.5 mb-0">{{ $user->name }}</h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-1 mb-0">
                Divisi: <strong>{{ $user->division_code }} ({{ $user->division_name }})</strong> ·
                Bawahan Terhubung: <strong>{{ $counts['subordinates'] }} Karyawan Aktif</strong>
            </p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <a href="{{ route('atasan.claims.index', ['status' => 'submitted']) }}"
               class="btn-hover px-4 py-2.5 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs sm:text-sm font-bold shadow-xs no-underline">
                Periksa Antrian ({{ $counts['submitted'] }})
            </a>
            <a href="{{ route('profile.edit') }}"
               class="px-4 py-2.5 rounded-xl bg-[#F4F6FA] hover:bg-slate-200 text-[#151923] text-xs sm:text-sm font-semibold no-underline">
                Atur Tanda Tangan
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('atasan.claims.index', ['status' => 'submitted']) }}" class="bg-white rounded-2xl border border-blue-200 p-4 hover:border-[#155EEF] transition-ui shadow-xs no-underline">
            <div class="text-xs font-bold text-[#155EEF]">Menunggu Pemeriksaan</div>
            <div class="text-2xl font-extrabold text-[#155EEF] mt-1">{{ $counts['submitted'] }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">Perlu ACC / Revisi / Tolak</div>
        </a>
        <a href="{{ route('atasan.history.index', ['status' => 'revision_requested']) }}" class="bg-white rounded-2xl border border-amber-200 p-4 hover:border-amber-500 transition-ui shadow-xs no-underline">
            <div class="text-xs font-bold text-amber-700">Diminta Revisi</div>
            <div class="text-2xl font-extrabold text-amber-700 mt-1">{{ $counts['revision_requested'] }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">Menunggu perbaikan karyawan</div>
        </a>
        <a href="{{ route('atasan.history.index', ['status' => 'approved']) }}" class="bg-white rounded-2xl border border-emerald-200 p-4 hover:border-emerald-500 transition-ui shadow-xs no-underline">
            <div class="text-xs font-bold text-emerald-700">Disetujui (ACC)</div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $counts['approved'] }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">Dokumen PDF siap</div>
        </a>
        <a href="{{ route('atasan.history.index', ['status' => 'rejected']) }}" class="bg-white rounded-2xl border border-red-200 p-4 hover:border-red-500 transition-ui shadow-xs no-underline">
            <div class="text-xs font-bold text-red-700">Ditolak</div>
            <div class="text-2xl font-extrabold text-red-700 mt-1">{{ $counts['rejected'] }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">Disertai alasan penolakan</div>
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-base text-[#151923] m-0">Antrean Menunggu Pemeriksaan</h3>
                <p class="text-xs text-slate-500 mt-0.5 mb-0">Hanya menampilkan pengajuan karyawan yang ditugaskan kepada Anda</p>
            </div>
            <a href="{{ route('atasan.claims.index') }}" class="text-xs font-bold text-[#155EEF] hover:underline no-underline">Lihat Semua &rarr;</a>
        </div>

        @if($pendingClaims->isEmpty())
            <div class="p-8 text-center text-xs sm:text-sm text-slate-500">
                Tidak ada pengajuan berstatus Diajukan yang menunggu pemeriksaan saat ini.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F4F6FA] text-xs uppercase text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">No. Pengajuan</th>
                            <th class="px-5 py-3">Karyawan</th>
                            <th class="px-5 py-3">Tujuan &amp; Rincian</th>
                            <th class="px-5 py-3">Total</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($pendingClaims as $claim)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3.5 font-bold text-[#151923] whitespace-nowrap">
                                    {{ $claim->claim_number }}
                                    <div class="text-[11px] font-normal text-slate-500">{{ $claim->submitted_at?->format('d/m/Y H:i') }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-[#151923]">{{ $claim->user->name }}</div>
                                    <div class="text-xs text-slate-500">NIK {{ $claim->user->nik }} · {{ $claim->division_code }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-[#151923]">{{ $claim->title }}</div>
                                    <div class="text-xs text-slate-500">{{ $claim->items->count() }} rincian</div>
                                </td>
                                <td class="px-5 py-3.5 font-bold text-[#155EEF] whitespace-nowrap">
                                    Rp{{ number_format((float) $claim->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('atasan.claims.show', $claim) }}"
                                       class="inline-block px-3.5 py-1.5 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold no-underline">
                                        Periksa &amp; Putuskan
                                    </a>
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
