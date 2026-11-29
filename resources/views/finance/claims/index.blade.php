@extends('layouts.app')

@section('title', $pageMode === 'history' ? 'Riwayat Verifikasi Finance' : 'Antrean Verifikasi Finance')
@section('heading', $pageMode === 'history' ? 'Riwayat Verifikasi Finance' : 'Antrean Verifikasi Finance')
@section('subheading', $pageMode === 'history' ? 'Daftar pengajuan yang telah selesai diperiksa oleh tim Finance' : 'Pengajuan yang telah disetujui Atasan dan menunggu verifikasi bukti transaksi & ELA')

@section('content')
<div class="space-y-5 animate-slide-in">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <form action="{{ $pageMode === 'history' ? route('finance.history.index') : route('finance.claims.index') }}" method="GET" class="flex flex-wrap items-center gap-2.5">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari no pengajuan, judul, nama karyawan, atau NIK..."
                   class="rounded-xl border border-slate-300 bg-[#F4F6FA]/50 focus:bg-white px-3.5 py-2 text-sm text-[#151923] w-full sm:w-80 focus:border-[#155EEF] focus:outline-none">
            <select name="status" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-[#151923]">
                @if($pageMode === 'queue')
                    <option value="approved_atasan" {{ $statusFilter === 'approved_atasan' ? 'selected' : '' }}>Menunggu Verifikasi Finance</option>
                    <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Status</option>
                    <option value="verified_finance" {{ $statusFilter === 'verified_finance' ? 'selected' : '' }}>Terverifikasi Finance</option>
                    <option value="revision_requested" {{ $statusFilter === 'revision_requested' ? 'selected' : '' }}>Perlu Revisi</option>
                    <option value="rejected" {{ $statusFilter === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                @else
                    <option value="">Semua Riwayat</option>
                    <option value="verified_finance" {{ $statusFilter === 'verified_finance' ? 'selected' : '' }}>Terverifikasi Finance</option>
                    <option value="revision_requested" {{ $statusFilter === 'revision_requested' ? 'selected' : '' }}>Perlu Revisi</option>
                    <option value="rejected" {{ $statusFilter === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                @endif
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold cursor-pointer border-0 transition-ui">Filter</button>
            @if($search || ($statusFilter && $statusFilter !== 'approved_atasan'))
                <a href="{{ $pageMode === 'history' ? route('finance.history.index') : route('finance.claims.index') }}"
                   class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700 no-underline">Reset</a>
            @endif
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        @if($claims->isEmpty())
            <div class="p-10 text-center text-sm text-slate-500">
                Tidak ada data pengajuan yang sesuai filter.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F4F6FA] text-xs uppercase text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">No. Pengajuan</th>
                            <th class="px-5 py-3">Karyawan</th>
                            <th class="px-5 py-3">Tujuan</th>
                            <th class="px-5 py-3">ACC Atasan</th>
                            <th class="px-5 py-3">Total</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($claims as $claim)
                            <tr class="hover:bg-slate-50/80 transition-ui">
                                <td class="px-5 py-3.5 font-bold whitespace-nowrap text-[#123566]">{{ $claim->claim_number }}</td>
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-[#151923]">{{ $claim->employee_name_snapshot ?: $claim->user?->name }}</div>
                                    <div class="text-xs text-slate-500">NIK {{ $claim->employee_nik_snapshot ?: $claim->user?->nik }} · {{ $claim->division_code }}</div>
                                </td>
                                <td class="px-5 py-3.5">{{ $claim->title }}</td>
                                <td class="px-5 py-3.5 text-xs">
                                    <div class="font-semibold text-slate-800">{{ $claim->approver_name_snapshot ?: '-' }}</div>
                                    <div class="text-slate-500">{{ $claim->approved_at?->format('d/m/Y H:i') }}</div>
                                </td>
                                <td class="px-5 py-3.5 font-extrabold whitespace-nowrap text-[#151923]">
                                    Rp{{ number_format((float) $claim->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5">@include('partials.status-badge', ['status' => $claim->status])</td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('finance.claims.show', ['claim' => $claim, 'back' => request()->fullUrl()]) }}"
                                       class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold no-underline transition-ui">
                                        <span>{{ $claim->status === 'approved_atasan' ? 'Periksa & ELA' : 'Detail' }}</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3.5 border-t border-slate-200">
                {{ $claims->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
