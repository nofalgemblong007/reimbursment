@extends('layouts.app')

@section('title', 'Detail & Penyesuaian ' . $claim->claim_number)
@section('heading', 'Pantau & Sesuaikan Pengajuan: ' . $claim->claim_number)
@section('subheading', $claim->user?->name . ' (' . ($claim->user?->nik ?? '-') . ') · Divisi ' . $claim->division_code)

@section('content')
<div class="space-y-6 animate-slide-in">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.reports.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-[#151923] no-underline">
            &larr; Kembali ke Pantau Pengajuan
        </a>

        @if($claim->isApproved())
            <div class="flex flex-wrap items-center gap-2">
                @if($claim->isPdfReady())
                    <a href="{{ route('documents.download', $claim) }}"
                       class="px-4 py-2 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold shadow-xs no-underline">
                        Unduh Dokumen PDF
                    </a>
                @endif
                <a href="{{ route('documents.print', $claim) }}" target="_blank"
                   class="px-4 py-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-50 text-[#151923] text-xs font-bold no-underline">
                    Pratinjau Cetak
                </a>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <div class="xl:col-span-8">
            @include('partials.claim-detail-content', ['claim' => $claim])
        </div>

        <div class="xl:col-span-4 space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#155EEF]">Penyesuaian Admin</span>
                    <h3 class="font-extrabold text-base text-[#151923] mt-0.5 mb-0">Edit &amp; Penyesuaian Data Klaim</h3>
                    <p class="text-xs text-slate-500 mt-1 mb-0">Setiap penyesuaian akan menghitung ulang total klaim dan tercatat otomatis di Audit Log.</p>
                </div>

                <form action="{{ route('admin.claims.update', $claim) }}" method="POST" class="space-y-3.5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Judul / Keperluan Klaim</label>
                        <input type="text" name="title" value="{{ old('title', $claim->title) }}" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-[#151923]">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-1 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Status Pengajuan</label>
                            <select name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-[#151923]">
                                @foreach(\App\Models\Claim::STATUS_LABELS as $sCode => $sLabel)
                                    <option value="{{ $sCode }}" {{ old('status', $claim->status) === $sCode ? 'selected' : '' }}>{{ $sLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Atasan Pemeriksa</label>
                            <select name="supervisor_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-[#151923]">
                                <option value="">-- Tidak Diubah --</option>
                                @foreach($supervisors as $sup)
                                    <option value="{{ $sup->id }}" {{ (int) old('supervisor_id', $claim->supervisor_id) === $sup->id ? 'selected' : '' }}>
                                        {{ $sup->name }} ({{ $sup->division_code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    @if($claim->items->isNotEmpty())
                        <div class="pt-2 border-t border-slate-100 space-y-2">
                            <div class="text-xs font-bold text-[#151923]">Penyesuaian Nominal per Rincian</div>
                            @foreach($claim->items as $idx => $item)
                                <div class="p-2.5 rounded-xl bg-[#F4F6FA] border border-slate-200 space-y-1">
                                    <div class="text-[11px] font-bold text-[#151923] truncate">
                                        {{ $item->categoryLabel() }} · {{ $item->expense_date?->format('d/m/Y') }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 truncate">{{ $item->title }}</div>
                                    <input type="hidden" name="items[{{ $idx }}][id]" value="{{ $item->id }}">
                                    <input type="number" name="items[{{ $idx }}][amount]" value="{{ old("items.$idx.amount", (int) $item->amount) }}" min="0" step="1" required
                                           class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-bold text-[#151923]">
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Pemeriksaan Atasan</label>
                        <textarea name="review_note" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-[#151923]">{{ old('review_note', $claim->review_note) }}</textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Verifikasi Finance</label>
                        <textarea name="finance_note" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-[#151923]">{{ old('finance_note', $claim->finance_note) }}</textarea>
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold border-0 cursor-pointer">
                        Simpan Penyesuaian Klaim
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
