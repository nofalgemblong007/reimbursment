@extends('layouts.app')

@section('title', 'Pengaturan Sistem')
@section('heading', 'Pengaturan Sistem')
@section('subheading', 'Konfigurasi umum aplikasi Klaimku PT Pukka Indonusa')

@section('content')
<div class="max-w-2xl bg-white rounded-2xl border border-slate-200 p-6 shadow-xs animate-slide-in">
    <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Perusahaan</label>
            <input type="text" name="company_name" value="{{ $settings['company_name'] }}" required
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-[#151923]">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Maksimal Ukuran Upload Bon (MB)</label>
                <input type="number" name="max_upload_mb" value="{{ $settings['max_upload_mb'] }}" min="1" max="20" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-[#151923]">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Maksimal Rincian per Pengajuan</label>
                <input type="number" name="max_items_per_claim" value="{{ $settings['max_items_per_claim'] }}" min="1" max="50" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-[#151923]">
            </div>
        </div>
        <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#151923] cursor-pointer">
            <input type="hidden" name="require_receipt_note" value="0">
            <input type="checkbox" name="require_receipt_note" value="1" {{ $settings['require_receipt_note'] === '1' ? 'checked' : '' }} class="rounded border-slate-300 text-[#155EEF]">
            <span>Izinkan pengajuan tanpa bon jika menyertakan alasan tanpa bon</span>
        </label>

        <div class="pt-4 border-t border-slate-200 flex justify-end">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold border-0 cursor-pointer">
                Simpan Pengaturan
            </button>
        </div>
    </form>
</div>
@endsection
