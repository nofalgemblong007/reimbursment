@extends('layouts.app')

@section('title', 'Dokumen Disetujui')
@section('heading', 'Dokumen Disetujui')
@section('subheading', 'Daftar pengajuan yang telah disetujui Atasan beserta dokumen PDF persetujuan 1 halaman A4')

@section('content')
<div class="space-y-5 animate-slide-in">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3 shadow-xs">
        <form action="{{ route('karyawan.documents.index') }}" method="GET" class="flex flex-wrap items-center gap-2.5 flex-1">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nomor atau tujuan pengajuan..."
                   class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-[#151923] focus:border-[#155EEF] focus:outline-none w-full sm:w-64">
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#123566] text-white text-xs font-bold border-0 cursor-pointer">Cari</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        @if($claims->isEmpty())
            <div class="p-10 text-center text-xs sm:text-sm text-slate-500">
                Belum ada dokumen persetujuan yang tersedia.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F4F6FA] text-xs uppercase text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">Nomor</th>
                            <th class="px-5 py-3">Tujuan</th>
                            <th class="px-5 py-3">Disetujui Oleh</th>
                            <th class="px-5 py-3">Total Disetujui</th>
                            <th class="px-5 py-3">Status PDF</th>
                            <th class="px-5 py-3 text-right">Dokumen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($claims as $claim)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3.5 font-bold text-[#151923]">{{ $claim->claim_number }}</td>
                                <td class="px-5 py-3.5 font-semibold text-[#151923]">{{ $claim->title }}</td>
                                <td class="px-5 py-3.5 text-xs text-slate-600">
                                    {{ $claim->approver_name_snapshot ?: $claim->approver?->name }}<br>
                                    <span class="text-slate-400">{{ $claim->approved_at?->format('d/m/Y H:i') }}</span>
                                </td>
                                <td class="px-5 py-3.5 font-bold text-[#155EEF]">Rp{{ number_format((float) $claim->total_amount, 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5">
                                    @if($claim->isPdfReady())
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold">Ready</span>
                                    @elseif($claim->isPdfFailed())
                                        <span class="px-2 py-0.5 rounded-full bg-red-50 border border-red-200 text-red-700 text-[11px] font-bold">Failed</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[11px] font-bold">Pending</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                                    <a href="{{ route('karyawan.claims.show', $claim) }}" class="inline-block px-3 py-1.5 rounded-lg bg-slate-100 text-xs font-semibold text-slate-800 no-underline">Detail</a>
                                    @if($claim->isPdfReady())
                                        <a href="{{ route('documents.download', $claim) }}" class="inline-block px-3 py-1.5 rounded-lg bg-[#155EEF] text-white text-xs font-bold no-underline">Unduh PDF</a>
                                    @else
                                        <form action="{{ route('documents.retry-pdf', $claim) }}" method="POST" class="inline m-0">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-500 text-white text-xs font-bold border-0 cursor-pointer">Proses PDF</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3.5 border-t border-slate-200">{{ $claims->links() }}</div>
        @endif
    </div>
</div>
@endsection
