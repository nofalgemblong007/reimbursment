@extends('layouts.app')

@section('title', 'Konfigurasi Hari Libur Nasional')
@section('heading', 'Konfigurasi Hari Libur Nasional')
@section('subheading', 'Digunakan untuk perhitungan otomatis tarif Lembur hari libur (Rp80.000/hari)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-5">
        <form action="{{ route('pengelola.holidays.store') }}" method="POST"
              class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs space-y-4">
            @csrf
            <h3 class="font-bold text-slate-900">Tambah Tanggal Hari Libur</h3>
            <p class="text-xs text-slate-500">
                Sistem tidak menebak kalender libur nasional. Tanggal yang didaftarkan di sini (selain Sabtu &amp; Minggu) akan otomatis dikenakan tarif lembur hari libur Rp80.000/hari.
            </p>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Hari Libur *</label>
                <input type="date" name="holiday_date" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Hari Libur Nasional *</label>
                <input type="text" name="name" required placeholder="Masukkan keterangan hari libur" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer">
                + Simpan Hari Libur
            </button>
        </form>
    </div>

    <div class="lg:col-span-7">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h3 class="font-bold text-slate-900">Daftar Hari Libur Nasional Terkonfigurasi</h3>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($holidays as $h)
                    <div class="px-5 py-3.5 flex items-center justify-between gap-3">
                        <div>
                            <div class="font-bold text-sm text-slate-900">{{ $h->name }}</div>
                            <div class="text-xs text-blue-700 font-semibold">{{ $h->holiday_date->format('d/m/Y') }} ({{ \App\Services\ClaimCalculatorService::dayNameIndonesian($h->holiday_date->format('Y-m-d')) }})</div>
                        </div>
                        <form action="{{ route('pengelola.holidays.destroy', $h) }}" method="POST" onsubmit="return confirm('Hapus tanggal libur ini?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-xs font-bold cursor-pointer">Hapus</button>
                        </form>
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-slate-500">Belum ada tanggal hari libur nasional.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
