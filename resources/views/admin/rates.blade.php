@extends('layouts.app')

@section('title', 'Master Tarif')
@section('heading', 'Master Tarif Reimbursement')
@section('subheading', 'Atur tarif standar UM dan Transportasi Pribadi (otomatis menyegarkan cache sistem)')

@section('content')
<div class="max-w-3xl bg-white rounded-2xl border border-slate-200 p-6 shadow-xs animate-slide-in">
    <form action="{{ route('admin.rates.update') }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tarif UM Jabodetabek (Rp)</label>
                <input type="number" name="um_jabodetabek" value="{{ $rates['um_jabodetabek'] }}" min="0" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-[#151923]">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tarif UM Luar Kota (Rp)</label>
                <input type="number" name="um_luar_kota" value="{{ $rates['um_luar_kota'] }}" min="0" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-[#151923]">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tarif Transportasi Pribadi Mobil (Rp / km)</label>
                <input type="number" name="mobil_per_km" value="{{ $rates['mobil_per_km'] }}" min="0" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-[#151923]">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tarif Transportasi Pribadi Motor (Rp / km)</label>
                <input type="number" name="motor_per_km" value="{{ $rates['motor_per_km'] }}" min="0" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-[#151923]">
            </div>
        </div>

        <div class="pt-4 border-t border-slate-200 flex justify-end">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold border-0 cursor-pointer">
                Simpan Tarif &amp; Segarkan Cache
            </button>
        </div>
    </form>
</div>
@endsection
