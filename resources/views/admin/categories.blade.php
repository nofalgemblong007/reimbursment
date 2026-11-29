@extends('layouts.app')

@section('title', 'Master Kategori')
@section('heading', 'Master Kategori Reimbursement')
@section('subheading', 'Kelola label dan deskripsi 5 kategori resmi yang tersedia pada portal karyawan')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs animate-slide-in">
    <form action="{{ route('admin.categories.update') }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="divide-y divide-slate-100">
            @foreach($categories as $code => $cat)
                <div class="py-4 grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
                    <div class="md:col-span-2">
                        <span class="px-2.5 py-1 rounded-lg bg-[#F4F6FA] border border-slate-200 text-xs font-extrabold text-[#123566]">{{ strtoupper($code) }}</span>
                    </div>
                    <div class="md:col-span-4">
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Nama Kategori</label>
                        <input type="text" name="categories[{{ $code }}][name]" value="{{ $cat['name'] }}" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-[#151923]">
                    </div>
                    <div class="md:col-span-4">
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Deskripsi</label>
                        <input type="text" name="categories[{{ $code }}][description]" value="{{ $cat['description'] }}"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-[#151923]">
                    </div>
                    <div class="md:col-span-2 flex items-center gap-2 pt-4 md:pt-0">
                        <input type="hidden" name="categories[{{ $code }}][active]" value="0">
                        <input type="checkbox" name="categories[{{ $code }}][active]" value="1" {{ $cat['active'] ? 'checked' : '' }} class="rounded border-slate-300 text-[#155EEF]">
                        <span class="text-xs font-semibold text-[#151923]">Aktif</span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="pt-4 border-t border-slate-200 flex justify-end">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold border-0 cursor-pointer">
                Simpan Master Kategori
            </button>
        </div>
    </form>
</div>
@endsection
