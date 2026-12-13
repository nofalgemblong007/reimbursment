@extends('layouts.app')

@section('title', 'Pantau Pengajuan Reimbursement')
@section('heading', 'Pantau Pengajuan Lintas Divisi')
@section('subheading', 'Monitoring dan penyesuaian pengajuan reimbursement seluruh divisi')

@section('content')
<div class="space-y-5 animate-slide-in">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <form action="{{ route('admin.reports.index') }}" method="GET" class="flex flex-wrap items-center gap-2.5">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nomor, tujuan, nama..."
                   class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-[#151923] w-full sm:w-52">
            <select name="status" class="rounded-xl border border-slate-300 px-3 py-2 text-sm text-[#151923]">
                <option value="">Semua Status</option>
                @foreach(\App\Models\Claim::STATUS_LABELS as $code => $label)
                    @if($code !== 'draft')
                        <option value="{{ $code }}" {{ $statusFilter === $code ? 'selected' : '' }}>{{ $label }}</option>
                    @endif
                @endforeach
            </select>
            <select name="division" class="rounded-xl border border-slate-300 px-3 py-2 text-sm text-[#151923]">
                <option value="">Semua Divisi</option>
                @foreach($divisions as $div)
                    <option value="{{ $div }}" {{ $divisionFilter === $div ? 'selected' : '' }}>{{ $div }}</option>
                @endforeach
            </select>
            <input type="date" name="date_from" value="{{ $dateFrom }}" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
            <input type="date" name="date_to" value="{{ $dateTo }}" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#155EEF] text-white text-xs font-bold border-0 cursor-pointer">Terapkan</button>
            <a href="{{ route('admin.reports.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold no-underline">Reset</a>
        </form>
        <div class="mt-3 pt-3 border-t border-slate-100 text-xs text-slate-600">
            Total Nominal Sesuai Filter: <strong class="text-sm text-[#155EEF]">Rp{{ number_format((float) $totalNominal, 0, ',', '.') }}</strong>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F4F6FA] text-xs uppercase text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">Nomor</th>
                        <th class="px-5 py-3">Karyawan</th>
                        <th class="px-5 py-3">Tujuan</th>
                        <th class="px-5 py-3">Atasan</th>
                        <th class="px-5 py-3">Total</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($claims as $claim)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-5 py-3.5 font-bold text-[#151923]">{{ $claim->claim_number }}</td>
                            <td class="px-5 py-3.5 text-xs">
                                <div class="font-bold text-[#151923]">{{ $claim->user?->name }}</div>
                                <div class="text-slate-500">{{ $claim->division_code }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-xs font-semibold text-[#151923]">{{ $claim->title }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">{{ $claim->supervisor?->name ?? '-' }}</td>
                            <td class="px-5 py-3.5 font-bold text-[#151923]">Rp{{ number_format((float) $claim->total_amount, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5">@include('partials.status-badge', ['status' => $claim->status])</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('admin.claims.show', $claim) }}"
                                   class="inline-block px-3 py-1.5 rounded-lg bg-[#155EEF]/10 hover:bg-[#155EEF] text-[#155EEF] hover:text-white text-xs font-bold no-underline transition-ui">
                                    Pantau / Edit
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-8 text-center text-xs text-slate-500">Tidak ada data laporan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3.5 border-t border-slate-200">{{ $claims->links() }}</div>
    </div>
</div>
@endsection
