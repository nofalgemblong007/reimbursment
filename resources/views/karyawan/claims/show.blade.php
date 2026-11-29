@extends('layouts.app')

@section('title', 'Detail Pengajuan ' . $claim->claim_number)
@section('heading', 'Detail Pengajuan ' . $claim->claim_number)
@section('subheading', 'Rincian pengeluaran, foto bukti bon, status pemeriksaan, dan riwayat aktivitas')

@section('content')
<div class="space-y-6 animate-slide-in">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ $backUrl ?? route('karyawan.claims.index') }}" class="text-xs font-bold text-slate-600 hover:text-[#151923] no-underline">
            &larr; Kembali ke Daftar Pengajuan
        </a>

        @if($claim->isEditableByEmployee())
            <div class="flex items-center gap-2">
                <a href="{{ route('karyawan.claims.edit', $claim) }}"
                   class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold no-underline">
                    {{ $claim->status === 'revision_requested' ? 'Perbaiki & Kirim Ulang' : 'Edit Draft Pengajuan' }}
                </a>
                @if($claim->status === 'draft')
                    <form action="{{ route('karyawan.claims.destroy', $claim) }}" method="POST" onsubmit="return confirm('Hapus draft pengajuan ini?')" class="m-0">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs font-bold cursor-pointer">
                            Hapus Draft
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    @include('partials.claim-detail-content', ['claim' => $claim])
</div>
@endsection
