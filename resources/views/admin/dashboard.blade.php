@extends('layouts.app')

@section('title', 'Ringkasan Portal Admin')
@section('heading', 'Ringkasan Portal Admin')
@section('subheading', 'Pusat manajemen akun, pantau pengajuan lintas divisi, tarif, kategori, dan audit log sistem')

@section('content')
<div class="space-y-6 animate-slide-in">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 flex flex-wrap items-center justify-between gap-4 shadow-xs">
        <div>
            <div class="text-xs font-bold uppercase tracking-wider text-[#155EEF]">Portal Admin Terpusat</div>
            <h2 class="text-xl font-extrabold text-[#151923] mt-0.5 mb-0">Ringkasan Operasional &amp; Manajemen Sistem</h2>
            <p class="text-xs text-slate-500 mt-1 mb-0">Admin mengelola akun pengguna seluruh role, memantau &amp; menyesuaikan pengajuan lintas divisi, tarif acuan, kategori, hari libur, serta log aktivitas sistem.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.users.create') }}" class="px-4 py-2 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-xs font-bold text-white no-underline">+ Tambah Akun</a>
            <a href="{{ route('admin.users.index') }}" class="px-4 py-2 rounded-xl bg-[#F4F6FA] hover:bg-slate-200 text-xs font-bold text-[#151923] no-underline">Kelola Akun</a>
            <a href="{{ route('admin.rates.index') }}" class="px-4 py-2 rounded-xl bg-[#F4F6FA] hover:bg-slate-200 text-xs font-bold text-[#151923] no-underline">Ubah Tarif</a>
            <a href="{{ route('admin.reports.index') }}" class="px-4 py-2 rounded-xl bg-[#F4F6FA] hover:bg-slate-200 text-xs font-bold text-[#151923] no-underline">Pantau Pengajuan</a>
            <a href="{{ route('admin.audit.index') }}" class="px-4 py-2 rounded-xl bg-[#F4F6FA] hover:bg-slate-200 text-xs font-bold text-[#151923] no-underline">Log Aktivitas</a>
        </div>
    </div>

    <!-- User Summary Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
        <a href="{{ route('admin.users.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 hover:border-[#155EEF] transition-ui shadow-xs no-underline">
            <div class="text-xs font-semibold text-slate-500">Total Akun</div>
            <div class="text-2xl font-extrabold text-[#151923] mt-1">{{ $userCounts['total'] }}</div>
            <div class="text-[11px] text-emerald-700 font-semibold mt-0.5">{{ $userCounts['active'] }} Aktif</div>
        </a>
        <a href="{{ route('admin.users.index', ['role' => 'karyawan']) }}" class="bg-white rounded-2xl border border-slate-200 p-4 hover:border-[#155EEF] transition-ui shadow-xs no-underline">
            <div class="text-xs font-semibold text-[#155EEF]">Karyawan</div>
            <div class="text-2xl font-extrabold text-[#155EEF] mt-1">{{ $userCounts['karyawan'] }}</div>
        </a>
        <a href="{{ route('admin.users.index', ['role' => 'atasan']) }}" class="bg-white rounded-2xl border border-slate-200 p-4 hover:border-[#155EEF] transition-ui shadow-xs no-underline">
            <div class="text-xs font-semibold text-indigo-700">Atasan</div>
            <div class="text-2xl font-extrabold text-indigo-700 mt-1">{{ $userCounts['atasan'] }}</div>
        </a>
        <a href="{{ route('admin.users.index', ['role' => 'finance']) }}" class="bg-white rounded-2xl border border-slate-200 p-4 hover:border-[#155EEF] transition-ui shadow-xs no-underline">
            <div class="text-xs font-semibold text-emerald-700">Finance</div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $userCounts['finance'] }}</div>
        </a>
        <a href="{{ route('admin.users.index', ['role' => 'admin']) }}" class="bg-white rounded-2xl border border-slate-200 p-4 hover:border-[#155EEF] transition-ui shadow-xs no-underline">
            <div class="text-xs font-semibold text-[#123566]">Admin</div>
            <div class="text-2xl font-extrabold text-[#123566] mt-1">{{ $userCounts['admin'] }}</div>
        </a>
        <a href="{{ route('admin.holidays.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 hover:border-[#155EEF] transition-ui shadow-xs no-underline">
            <div class="text-xs font-semibold text-amber-700">Hari Libur</div>
            <div class="text-2xl font-extrabold text-amber-700 mt-1">{{ $holidaysCount }}</div>
        </a>
    </div>

    <!-- Claim Summary Cards -->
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
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-sm text-[#151923] m-0">Ringkasan per Kategori</h3>
                <a href="{{ route('admin.categories.index') }}" class="text-xs font-bold text-[#155EEF] no-underline">Atur Kategori &rarr;</a>
            </div>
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
                <a href="{{ route('admin.reports.index') }}" class="text-xs font-bold text-[#155EEF] no-underline">Pantau Semua &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-[#F4F6FA] uppercase text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2.5">Nomor</th>
                            <th class="px-4 py-2.5">Karyawan</th>
                            <th class="px-4 py-2.5">Total</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentClaims as $c)
                            <tr>
                                <td class="px-4 py-3 font-bold text-[#151923]">{{ $c->claim_number }}</td>
                                <td class="px-4 py-3">{{ $c->user?->name }} ({{ $c->division_code }})</td>
                                <td class="px-4 py-3 font-bold">Rp{{ number_format((float) $c->total_amount, 0, ',', '.') }}</td>
                                <td class="px-4 py-3">@include('partials.status-badge', ['status' => $c->status])</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.claims.show', $c) }}" class="text-[#155EEF] font-bold no-underline hover:underline">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada data pengajuan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Recent System Audit Logs -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-bold text-sm text-[#151923] m-0">Log Aktivitas Sistem Terbaru</h3>
            <a href="{{ route('admin.audit.index') }}" class="text-xs font-bold text-[#155EEF] no-underline">Semua Log Aktivitas &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-[#F4F6FA] uppercase text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-2.5">Waktu</th>
                        <th class="px-5 py-2.5">Aktor</th>
                        <th class="px-5 py-2.5">Modul</th>
                        <th class="px-5 py-2.5">Target</th>
                        <th class="px-5 py-2.5">Tindakan</th>
                        <th class="px-5 py-2.5">Rincian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentLogs as $log)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3 text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td class="px-5 py-3 font-semibold text-[#151923]">{{ $log->actor_name }}</td>
                            <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-md bg-[#F4F6FA] text-[#123566] font-semibold">{{ $log->moduleLabel() }}</span></td>
                            <td class="px-5 py-3 font-mono text-[#155EEF]">{{ $log->target_username }}</td>
                            <td class="px-5 py-3 font-bold text-[#151923]">{{ $log->action }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $log->detail }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-6 text-center text-slate-500">Belum ada aktivitas tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
