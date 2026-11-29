@extends('layouts.app')

@section('title', ($pageMode ?? 'queue') === 'history' ? 'Riwayat Pemeriksaan' : 'Antrean Pemeriksaan')
@section('heading', ($pageMode ?? 'queue') === 'history' ? 'Riwayat Pemeriksaan' : 'Antrean Pemeriksaan')
@section('subheading', 'Daftar pengajuan reimbursement karyawan yang menjadi tanggung jawab Anda')

@section('content')
<div class="space-y-5 animate-slide-in">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3 shadow-xs">
        <form action="{{ ($pageMode ?? 'queue') === 'history' ? route('atasan.history.index') : route('atasan.claims.index') }}" method="GET" class="flex flex-wrap items-center gap-2.5 flex-1">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nomor, nama karyawan, atau NIK..."
                   class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-[#151923] focus:border-[#155EEF] focus:outline-none w-full sm:w-64">
            <select name="status" class="rounded-xl border border-slate-300 px-3 py-2 text-sm text-[#151923] focus:border-[#155EEF] focus:outline-none">
                @if(($pageMode ?? 'queue') === 'history')
                    <option value="">Semua Riwayat</option>
                    <option value="approved_atasan" {{ $statusFilter === 'approved_atasan' ? 'selected' : '' }}>Disetujui Atasan</option>
                    <option value="verified_finance" {{ $statusFilter === 'verified_finance' ? 'selected' : '' }}>Terverifikasi Finance</option>
                    <option value="revision_requested" {{ $statusFilter === 'revision_requested' ? 'selected' : '' }}>Perlu Revisi</option>
                    <option value="rejected" {{ $statusFilter === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                @else
                    <option value="submitted" {{ $statusFilter === 'submitted' ? 'selected' : '' }}>Menunggu Pemeriksaan (Diajukan)</option>
                    <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Status</option>
                    <option value="revision_requested" {{ $statusFilter === 'revision_requested' ? 'selected' : '' }}>Perlu Revisi</option>
                    <option value="approved_atasan" {{ $statusFilter === 'approved_atasan' ? 'selected' : '' }}>Disetujui Atasan</option>
                    <option value="verified_finance" {{ $statusFilter === 'verified_finance' ? 'selected' : '' }}>Terverifikasi Finance</option>
                    <option value="rejected" {{ $statusFilter === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                @endif
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#123566] hover:bg-[#155EEF] text-white text-xs font-bold border-0 cursor-pointer">Filter</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        @if($claims->isEmpty())
            <div class="p-10 text-center text-xs sm:text-sm text-slate-500">
                Tidak ada pengajuan yang sesuai filter.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F4F6FA] text-xs uppercase text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">Nomor</th>
                            <th class="px-5 py-3">Karyawan</th>
                            <th class="px-5 py-3">Tujuan</th>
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
                                <td class="px-5 py-3.5 font-bold text-[#151923] whitespace-nowrap">
                                    Rp{{ number_format((float) $claim->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @include('partials.status-badge', ['status' => $claim->status])
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('atasan.claims.show', ['claim' => $claim, 'back' => request()->fullUrl()]) }}"
                                       class="inline-block px-3.5 py-1.5 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold no-underline">
                                        {{ $claim->status === 'submitted' ? 'Periksa' : 'Detail' }}
                                    </a>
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
