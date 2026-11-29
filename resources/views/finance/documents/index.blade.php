@extends('layouts.app')

@section('title', 'Dokumen Disetujui — Finance')
@section('heading', 'Dokumen Persetujuan')
@section('subheading', 'Daftar dokumen pengajuan yang telah disetujui Atasan maupun terverifikasi Finance')

@section('content')
<div class="space-y-5 animate-slide-in">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <form action="{{ route('finance.documents.index') }}" method="GET" class="flex flex-wrap items-center gap-2.5">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nomor pengajuan atau judul..."
                   class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-[#151923] w-full sm:w-80">
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold cursor-pointer border-0">Cari</button>
            @if($search)
                <a href="{{ route('finance.documents.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 text-xs font-semibold text-slate-700 no-underline">Reset</a>
            @endif
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        @if($claims->isEmpty())
            <div class="p-10 text-center text-sm text-slate-500">Belum ada dokumen persetujuan yang tersedia.</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F4F6FA] text-xs uppercase text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">No. Pengajuan</th>
                            <th class="px-5 py-3">Karyawan</th>
                            <th class="px-5 py-3">Judul</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Total</th>
                            <th class="px-5 py-3 text-right">Dokumen PDF</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($claims as $claim)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3.5 font-bold text-[#123566]">{{ $claim->claim_number }}</td>
                                <td class="px-5 py-3.5">{{ $claim->employee_name_snapshot ?: $claim->user?->name }}</td>
                                <td class="px-5 py-3.5">{{ $claim->title }}</td>
                                <td class="px-5 py-3.5">@include('partials.status-badge', ['status' => $claim->status])</td>
                                <td class="px-5 py-3.5 font-extrabold">Rp{{ number_format((float) $claim->total_amount, 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1.5">
                                    @if($claim->isPdfReady())
                                        <a href="{{ route('documents.download', $claim) }}"
                                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold no-underline">
                                            <i class="bi bi-file-earmark-pdf"></i> Unduh PDF
                                        </a>
                                    @else
                                        <form action="{{ route('documents.retry-pdf', $claim) }}" method="POST" class="inline m-0">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-500 text-white text-xs font-bold border-0 cursor-pointer">
                                                Buat PDF
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('finance.claims.show', $claim) }}"
                                       class="inline-block px-3 py-1.5 rounded-lg bg-slate-100 text-xs font-semibold text-[#151923] no-underline">Detail</a>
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
