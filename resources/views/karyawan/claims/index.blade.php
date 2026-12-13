@extends('layouts.app')

@section('title', 'Reimburse Saya')
@section('heading', 'Reimburse Saya')
@section('subheading', 'Daftar pengajuan reimbursement, pencarian, filter tanggal/status, dan dokumen persetujuan')

@section('content')
<div class="space-y-5 animate-slide-in">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3 shadow-xs">
        <form action="{{ route('karyawan.claims.index') }}" method="GET" class="flex flex-wrap items-center gap-2.5 flex-1">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nomor atau tujuan..."
                   class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-[#151923] focus:border-[#155EEF] focus:outline-none w-full sm:w-56">
            <select name="status" class="rounded-xl border border-slate-300 px-3 py-2 text-sm text-[#151923] focus:border-[#155EEF] focus:outline-none">
                <option value="">Semua Status</option>
                @foreach(\App\Models\Claim::STATUS_LABELS as $code => $label)
                    <option value="{{ $code }}" {{ $statusFilter === $code ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <input type="date" name="date_from" value="{{ $dateFrom }}" title="Dari tanggal"
                   class="rounded-xl border border-slate-300 px-3 py-2 text-xs text-[#151923] focus:border-[#155EEF] focus:outline-none">
            <input type="date" name="date_to" value="{{ $dateTo }}" title="Sampai tanggal"
                   class="rounded-xl border border-slate-300 px-3 py-2 text-xs text-[#151923] focus:border-[#155EEF] focus:outline-none">
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#123566] hover:bg-[#155EEF] text-white text-xs font-bold border-0 cursor-pointer">
                Filter
            </button>
            @if($statusFilter || $search || $dateFrom || $dateTo)
                <a href="{{ route('karyawan.claims.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold no-underline">Reset</a>
            @endif
        </form>
        <a href="{{ route('karyawan.claims.create') }}" class="px-4 py-2.5 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold text-center no-underline shrink-0">
            + Buat Pengajuan
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        @if($claims->isEmpty())
            <div class="p-10 text-center">
                <div class="text-sm font-bold text-slate-700">Belum ada pengajuan yang sesuai</div>
                <p class="text-xs text-slate-500 mt-1">Ubah filter pencarian atau buat pengajuan reimbursement baru.</p>
                <a href="{{ route('karyawan.claims.create') }}" class="inline-block mt-3 px-4 py-2 rounded-xl bg-[#155EEF] text-white text-xs font-bold no-underline">
                    + Buat Pengajuan
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F4F6FA] text-xs uppercase text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">Nomor</th>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3">Tujuan &amp; Rincian</th>
                            <th class="px-5 py-3">Atasan Pemeriksa</th>
                            <th class="px-5 py-3">Total</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($claims as $claim)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3.5 font-bold text-[#151923] whitespace-nowrap">
                                    {{ $claim->claim_number }}
                                    @if($claim->revision_number > 0)
                                        <span class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-semibold text-slate-700">Rev #{{ $claim->revision_number }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                                    {{ $claim->created_at->format('d/m/Y') }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-[#151923]">{{ $claim->title }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5">
                                        {{ $claim->items->count() }} rincian · {{ $claim->items->map(fn($i) => $i->categoryLabel())->unique()->implode(', ') }}
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-700">
                                    <div class="font-semibold">{{ $claim->supervisor?->name ?? '-' }}</div>
                                    <div class="text-slate-500">{{ $claim->division_code }}</div>
                                </td>
                                <td class="px-5 py-3.5 font-bold text-[#151923] whitespace-nowrap">
                                    Rp{{ number_format((float) $claim->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @include('partials.status-badge', ['status' => $claim->status])
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                                    <a href="{{ route('karyawan.claims.show', ['claim' => $claim, 'back' => request()->fullUrl()]) }}"
                                       class="inline-block px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-800 no-underline">
                                        Detail
                                    </a>
                                    @if($claim->isEditableByEmployee())
                                        <a href="{{ route('karyawan.claims.edit', $claim) }}"
                                           class="inline-block px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-xs font-bold text-white no-underline">
                                            {{ $claim->status === 'revision_requested' ? 'Perbaiki' : 'Edit' }}
                                        </a>
                                    @endif
                                    @if($claim->status === 'draft')
                                        <form action="{{ route('karyawan.claims.destroy', $claim) }}" method="POST"
                                              onsubmit="return confirm('Hapus draft pengajuan {{ $claim->claim_number }}?')"
                                              class="inline-block m-0">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="inline-block px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs font-bold cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                    @if($claim->isPdfReady())
                                        <a href="{{ route('documents.download', $claim) }}"
                                           class="inline-block px-3 py-1.5 rounded-lg bg-[#155EEF] hover:bg-[#123566] text-xs font-bold text-white no-underline">
                                            PDF
                                        </a>
                                    @endif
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
