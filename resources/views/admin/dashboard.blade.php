@extends('layouts.app')

@section('title', 'Ringkasan Portal Admin')
@section('heading', 'Ringkasan Portal Admin')
@section('subheading', 'Monitoring pengajuan reimbursement, master kategori, tarif, dan laporan perusahaan')

@section('content')
<div class="space-y-6 animate-slide-in">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 flex flex-wrap items-center justify-between gap-4 shadow-xs">
        <div>
            <div class="text-xs font-bold uppercase tracking-wider text-[#155EEF]">Portal Admin</div>
            <h2 class="text-xl font-extrabold text-[#151923] mt-0.5 mb-0">Ringkasan Operasional Klaimku</h2>
            <p class="text-xs text-slate-500 mt-1 mb-0">Admin mengelola master kategori, tarif, laporan, dan pengaturan tanpa hak ACC atau kelola akun.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.categories.index') }}" class="px-4 py-2 rounded-xl bg-[#F4F6FA] hover:bg-slate-200 text-xs font-bold text-[#151923] no-underline">Kelola Kategori</a>
            <a href="{{ route('admin.rates.index') }}" class="px-4 py-2 rounded-xl bg-[#F4F6FA] hover:bg-slate-200 text-xs font-bold text-[#151923] no-underline">Kelola Tarif</a>
            <a href="{{ route('admin.reports.index') }}" class="px-4 py-2 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-xs font-bold text-white no-underline">Lihat Laporan</a>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-semibold text-[#155EEF]">Diajukan</div>
            <div class="text-2xl font-extrabold text-[#151923] mt-1">{{ (int) ($statusStats['submitted']->total_count ?? 0) }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">Menunggu pemeriksaan Atasan</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-semibold text-amber-700">Perlu Revisi</div>
            <div class="text-2xl font-extrabold text-amber-700 mt-1">{{ (int) ($statusStats['revision_requested']->total_count ?? 0) }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">Dalam perbaikan karyawan</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-semibold text-emerald-700">Disetujui / Terverifikasi</div>
            @php
                $approvedCount = (int) (($statusStats['approved_atasan']->total_count ?? 0) + ($statusStats['verified_finance']->total_count ?? 0) + ($statusStats['approved']->total_count ?? 0));
                $approvedSum = (float) (($statusStats['approved_atasan']->total_sum ?? 0) + ($statusStats['verified_finance']->total_sum ?? 0) + ($statusStats['approved']->total_sum ?? 0));
            @endphp
            <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $approvedCount }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">Rp{{ number_format($approvedSum, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-semibold text-red-700">Ditolak</div>
            <div class="text-2xl font-extrabold text-red-700 mt-1">{{ (int) ($statusStats['rejected']->total_count ?? 0) }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">Pengajuan ditutup</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
            <h3 class="font-bold text-sm text-[#151923] m-0">Ringkasan per Kategori</h3>
            <div class="divide-y divide-slate-100">
                @foreach($categories as $code => $cat)
                    @php $cs = $categoryStats[$code] ?? null; @endphp
                    <div class="py-2.5 flex items-center justify-between text-xs">
                        <div>
                            <div class="font-bold text-[#151923]">{{ $cat['name'] }}</div>
                            <div class="text-slate-500">{{ (int) ($cs->item_count ?? 0) }} rincian</div>
                        </div>
                        <div class="font-extrabold text-[#155EEF]">Rp{{ number_format((float) ($cs->total_sum ?? 0), 0, ',', '.') }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-bold text-sm text-[#151923] m-0">Aktivitas Pengajuan Terbaru</h3>
                <a href="{{ route('admin.reports.index') }}" class="text-xs font-bold text-[#155EEF] no-underline">Laporan Lengkap &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-[#F4F6FA] uppercase text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2.5">Nomor</th>
                            <th class="px-4 py-2.5">Karyawan</th>
                            <th class="px-4 py-2.5">Total</th>
                            <th class="px-4 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentClaims as $c)
                            <tr>
                                <td class="px-4 py-3 font-bold text-[#151923]">{{ $c->claim_number }}</td>
                                <td class="px-4 py-3">{{ $c->user?->name }} ({{ $c->division_code }})</td>
                                <td class="px-4 py-3 font-bold">Rp{{ number_format((float) $c->total_amount, 0, ',', '.') }}</td>
                                <td class="px-4 py-3">@include('partials.status-badge', ['status' => $c->status])</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Belum ada data pengajuan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
