@extends('layouts.app')

@section('title', $claim ? 'Edit Pengajuan ' . $claim->claim_number : 'Buat Pengajuan Reimbursement')
@section('heading', $claim ? ($claim->status === 'revision_requested' ? 'Perbaiki Pengajuan (Perlu Revisi)' : 'Edit Draft Pengajuan') : 'Buat Pengajuan Reimbursement')
@section('subheading', 'Pilih salah satu dari 5 kategori, lengkapi rincian dan foto bon, lalu simpan draft atau kirim ke Atasan')

@php
    $initialItems = [];
    if (old('items')) {
        foreach (old('items') as $oldItem) {
            $initialItems[] = [
                'id' => $oldItem['id'] ?? null,
                'category' => $oldItem['category'] ?? 'um',
                'expense_date' => $oldItem['expense_date'] ?? date('Y-m-d'),
                'description' => $oldItem['description'] ?? '',
                'um_zone' => $oldItem['um_zone'] ?? 'jabodetabek',
                'customer_name' => $oldItem['customer_name'] ?? '',
                'destination_city' => $oldItem['destination_city'] ?? '',
                'custom_amount_reason' => $oldItem['custom_amount_reason'] ?? '',
                'vehicle_type' => $oldItem['vehicle_type'] ?? '',
                'origin' => $oldItem['origin'] ?? '',
                'destination' => $oldItem['destination'] ?? '',
                'odo_start' => $oldItem['odo_start'] ?? '',
                'odo_end' => $oldItem['odo_end'] ?? '',
                'distance_km' => (float) ($oldItem['distance_km'] ?? 0),
                'toll_amount' => (float) ($oldItem['toll_amount'] ?? 0),
                'route_source' => $oldItem['route_source'] ?? 'manual',
                'base_amount' => (float) ($oldItem['base_amount'] ?? 0),
                'bon_attachments' => [],
                'extras' => array_values($oldItem['extras'] ?? []),
            ];
        }
    } elseif ($claim) {
        foreach ($claim->items as $item) {
            $bonAttachments = $item->attachments->where('slot', 'bon')->map(fn($a) => [
                'id' => $a->id,
                'name' => $a->original_name,
                'url' => route('attachments.view', $a),
            ])->values()->all();

            $extras = $item->extras->map(fn($ex) => [
                'id' => $ex->id,
                'description' => $ex->description,
                'amount' => (float) $ex->amount,
                'attachments' => $ex->attachments->map(fn($ea) => [
                    'id' => $ea->id,
                    'name' => $ea->original_name,
                    'url' => route('attachments.view', $ea),
                ])->values()->all(),
            ])->values()->all();

            $initialItems[] = [
                'id' => $item->id,
                'category' => $item->category,
                'expense_date' => $item->expense_date->format('Y-m-d'),
                'description' => $item->description ?? '',
                'um_zone' => $item->um_zone ?? 'jabodetabek',
                'customer_name' => $item->customer_name ?? '',
                'destination_city' => $item->destination_city ?? '',
                'custom_amount_reason' => $item->custom_amount_reason ?? '',
                'vehicle_type' => $item->vehicle_type ?? '',
                'origin' => $item->origin ?? '',
                'destination' => $item->destination ?? '',
                'odo_start' => $item->odo_start,
                'odo_end' => $item->odo_end,
                'distance_km' => (float) ($item->distance_km ?? 0),
                'toll_amount' => (float) ($item->toll_amount ?? 0),
                'route_source' => $item->route_source ?? 'manual',
                'base_amount' => (float) $item->base_amount,
                'bon_attachments' => $bonAttachments,
                'extras' => $extras,
            ];
        }
    }
@endphp

@section('content')
<div class="space-y-6 animate-slide-in">
    @if($claim && $claim->status === 'revision_requested')
        <div class="rounded-2xl bg-amber-50 border border-amber-300 p-4 sm:p-5 text-sm text-amber-950">
            <div class="font-extrabold text-amber-900">Catatan Revisi dari Atasan ({{ $claim->supervisor?->name }}):</div>
            <p class="mt-1 mb-0">{{ $claim->review_note }}</p>
        </div>
    @endif

    @if($errors->any() && old('items'))
        <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-900 flex items-center gap-2">
            <i class="bi bi-info-circle-fill text-amber-600"></i>
            <span>Data isian Anda tetap dipertahankan. Jika sebelumnya memilih file foto bon baru, silakan pilih ulang file fotonya sebelum mengirim.</span>
        </div>
    @endif

    <form action="{{ $claim ? route('karyawan.claims.update', $claim) : route('karyawan.claims.store') }}"
          method="POST" enctype="multipart/form-data" id="claim-form" class="space-y-6">
        @csrf
        @if($claim)
            @method('PUT')
        @endif
        <input type="hidden" name="submit_action" id="submit_action" value="draft">
        <input type="hidden" name="employee_signature_data" id="employee_signature_data" value="">

        <!-- Identitas Otomatis & Tujuan -->
        <section class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-5 sm:px-6 py-4 bg-[#F4F6FA]/70 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#155EEF]">Informasi Pengajuan</div>
                    <h2 class="text-base font-extrabold text-[#151923] m-0">Identitas Pemohon &amp; Tujuan</h2>
                </div>
                <span class="text-[11px] font-semibold text-slate-500">Data identitas terisi otomatis dari akun Anda</span>
            </div>

            <div class="p-5 sm:p-6 space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 rounded-xl bg-[#F4F6FA] border border-slate-200/80 p-3.5">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Nama Pemohon</div>
                        <div class="text-sm font-bold text-[#151923] mt-0.5">{{ $user->name }}</div>
                    </div>
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">NIK · Divisi</div>
                        <div class="text-sm font-bold text-[#151923] mt-0.5">{{ $user->nik ?? '-' }} · {{ $user->division_code }}</div>
                    </div>
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Atasan Pemeriksa</div>
                        <div class="text-sm font-bold text-[#123566] mt-0.5">{{ $user->supervisor?->name ?? 'Belum Ditugaskan' }}</div>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label for="title" class="block text-xs font-bold uppercase tracking-wider text-slate-700 m-0">
                            Tujuan / Keperluan Pengajuan <span class="text-red-600">*</span>
                        </label>
                        <span id="title-char-count" class="text-[11px] font-semibold text-slate-400">0 / 180</span>
                    </div>
                    <input type="text" name="title" id="title" required maxlength="180"
                           value="{{ old('title', $claim?->title ?? '') }}"
                           placeholder="Contoh: Uang Makan Mingguan Periode 24–28 November 2026"
                           class="w-full h-11 rounded-xl border border-slate-300 bg-white px-4 text-sm font-medium text-[#151923] placeholder:text-slate-400 focus:border-[#155EEF] focus:outline-none focus:ring-3 focus:ring-[#155EEF]/15 transition-ui">
                    <p class="text-[11px] text-slate-500 mt-1.5 mb-0">
                        Tuliskan ringkasan keperluan klaim agar mudah ditinjau oleh Atasan dan Finance.
                    </p>
                </div>
            </div>
        </section>

        <!-- Step 1: 5 Interactive Category Cards with Cute Flat SVG Illustrations -->
        <section class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs space-y-4">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#155EEF]">Langkah 1 · Pilih Kategori</span>
                <h2 class="text-base font-extrabold text-[#151923] m-0">5 Kategori Pengajuan Reimbursement</h2>
                <p class="text-xs text-slate-500 mt-0.5 mb-0">Pilih kategori di bawah untuk mengisi rincian biaya.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3" id="category-nav" role="tablist">
                <!-- 1. UM (Tanpa menampilkan nominal tarif) -->
                <button type="button" data-cat="um" role="tab" aria-selected="false" onclick="selectCategory('um')"
                        class="cat-tab group text-left p-4 rounded-2xl border-2 border-slate-200 bg-white hover:border-[#155EEF] hover:shadow-sm transition-ui cursor-pointer flex flex-col justify-between gap-3">
                    <div class="w-14 h-14 rounded-2xl bg-blue-50 flex items-center justify-center p-2">
                        <svg viewBox="0 0 64 64" class="w-full h-full" fill="none" aria-hidden="true">
                            <circle cx="32" cy="34" r="20" fill="#DBEAFE" stroke="#155EEF" stroke-width="2.5"/>
                            <circle cx="32" cy="34" r="13" fill="#FFFFFF" stroke="#123566" stroke-width="2"/>
                            <path d="M26 28c0-3 2-5 6-5s6 2 6 5" stroke="#155EEF" stroke-width="2.5" stroke-linecap="round"/>
                            <circle cx="28" cy="33" r="1.5" fill="#123566"/><circle cx="36" cy="33" r="1.5" fill="#123566"/>
                            <path d="M29 37c1.5 1.5 4.5 1.5 6 0" stroke="#155EEF" stroke-width="2" stroke-linecap="round"/>
                            <path d="M23 15c0-2 2-3 2-5M32 13c0-2 2-3 2-5M41 15c0-2 2-3 2-5" stroke="#155EEF" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div>
                        <div class="text-sm font-extrabold text-[#151923]">UM (Uang Makan)</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Klaim makan dinas &amp; kunjungan</div>
                    </div>
                </button>

                <!-- 2. Biaya Transportasi Pribadi -->
                <button type="button" data-cat="transport_pribadi" role="tab" aria-selected="false" onclick="selectCategory('transport_pribadi')"
                        class="cat-tab group text-left p-4 rounded-2xl border-2 border-slate-200 bg-white hover:border-[#155EEF] hover:shadow-sm transition-ui cursor-pointer flex flex-col justify-between gap-3">
                    <div class="w-14 h-14 rounded-2xl bg-blue-50 flex items-center justify-center p-2">
                        <svg viewBox="0 0 64 64" class="w-full h-full" fill="none" aria-hidden="true">
                            <rect x="10" y="28" width="44" height="16" rx="6" fill="#155EEF"/>
                            <path d="M18 28l6-10h16l6 10" fill="#DBEAFE" stroke="#123566" stroke-width="2.5" stroke-linejoin="round"/>
                            <circle cx="20" cy="44" r="6" fill="#FFFFFF" stroke="#123566" stroke-width="2.5"/>
                            <circle cx="44" cy="44" r="6" fill="#FFFFFF" stroke="#123566" stroke-width="2.5"/>
                            <circle cx="20" cy="44" r="2" fill="#155EEF"/><circle cx="44" cy="44" r="2" fill="#155EEF"/>
                            <path d="M29 22h6" stroke="#155EEF" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div>
                        <div class="text-sm font-extrabold text-[#151923]">Transportasi Pribadi</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Pilih Motor atau Mobil</div>
                    </div>
                </button>

                <!-- 3. Transportasi Umum -->
                <button type="button" data-cat="transport_umum" role="tab" aria-selected="false" onclick="selectCategory('transport_umum')"
                        class="cat-tab group text-left p-4 rounded-2xl border-2 border-slate-200 bg-white hover:border-[#155EEF] hover:shadow-sm transition-ui cursor-pointer flex flex-col justify-between gap-3">
                    <div class="w-14 h-14 rounded-2xl bg-blue-50 flex items-center justify-center p-2">
                        <svg viewBox="0 0 64 64" class="w-full h-full" fill="none" aria-hidden="true">
                            <rect x="14" y="14" width="36" height="32" rx="8" fill="#FFFFFF" stroke="#155EEF" stroke-width="2.5"/>
                            <rect x="19" y="20" width="26" height="12" rx="3" fill="#DBEAFE" stroke="#123566" stroke-width="2"/>
                            <circle cx="22" cy="39" r="2.5" fill="#155EEF"/><circle cx="42" cy="39" r="2.5" fill="#155EEF"/>
                            <path d="M22 46l-4 6M42 46l4 6" stroke="#123566" stroke-width="2.5" stroke-linecap="round"/>
                            <path d="M28 14v-4h8v4" stroke="#123566" stroke-width="2"/>
                        </svg>
                    </div>
                    <div>
                        <div class="text-sm font-extrabold text-[#151923]">Transportasi Umum</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Ojol, taksi, KRL, bus, dll.</div>
                    </div>
                </button>

                <!-- 4. Lembur (Tanpa tarif baku) -->
                <button type="button" data-cat="lembur" role="tab" aria-selected="false" onclick="selectCategory('lembur')"
                        class="cat-tab group text-left p-4 rounded-2xl border-2 border-slate-200 bg-white hover:border-[#155EEF] hover:shadow-sm transition-ui cursor-pointer flex flex-col justify-between gap-3">
                    <div class="w-14 h-14 rounded-2xl bg-blue-50 flex items-center justify-center p-2">
                        <svg viewBox="0 0 64 64" class="w-full h-full" fill="none" aria-hidden="true">
                            <circle cx="32" cy="32" r="20" fill="#FFFFFF" stroke="#155EEF" stroke-width="2.5"/>
                            <path d="M32 20v12l8 5" stroke="#123566" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="32" cy="32" r="2.5" fill="#155EEF"/>
                            <path d="M46 14l4-4M18 14l-4-4" stroke="#155EEF" stroke-width="2.5" stroke-linecap="round"/>
                            <circle cx="49" cy="46" r="6" fill="#DBEAFE" stroke="#155EEF" stroke-width="2"/>
                            <path d="M47 46l2 2 3-4" stroke="#123566" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div>
                        <div class="text-sm font-extrabold text-[#151923]">Lembur</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Input nominal lembur manual</div>
                    </div>
                </button>

                <!-- 5. Other -->
                <button type="button" data-cat="other" role="tab" aria-selected="false" onclick="selectCategory('other')"
                        class="cat-tab group text-left p-4 rounded-2xl border-2 border-slate-200 bg-white hover:border-[#155EEF] hover:shadow-sm transition-ui cursor-pointer flex flex-col justify-between gap-3">
                    <div class="w-14 h-14 rounded-2xl bg-blue-50 flex items-center justify-center p-2">
                        <svg viewBox="0 0 64 64" class="w-full h-full" fill="none" aria-hidden="true">
                            <rect x="14" y="12" width="36" height="40" rx="6" fill="#FFFFFF" stroke="#155EEF" stroke-width="2.5"/>
                            <path d="M22 24h20M22 32h14M22 40h10" stroke="#123566" stroke-width="2.5" stroke-linecap="round"/>
                            <circle cx="44" cy="42" r="8" fill="#DBEAFE" stroke="#155EEF" stroke-width="2"/>
                            <path d="M44 38v8M40 42h8" stroke="#123566" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div>
                        <div class="text-sm font-extrabold text-[#151923]">Other</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Keperluan lain-lain</div>
                    </div>
                </button>
            </div>
        </section>

        <!-- Step 2: Active Category Editor -->
        <section id="category-editor-panel" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs">
            <div id="no-category-placeholder" class="text-center py-8">
                <div class="text-sm font-bold text-[#151923]">Pilih salah satu dari 5 kategori di atas untuk mulai mengisi rincian</div>
                <p class="text-xs text-slate-500 mt-1 mb-0">Rincian yang ditambahkan akan muncul di daftar ringkasan di bawah.</p>
            </div>
            <div id="category-editor-body" class="hidden space-y-5"></div>
        </section>

        <!-- Step 3: Summary List -->
        <section id="summary-section" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs space-y-4 {{ count($initialItems) ? '' : 'hidden' }}">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#155EEF]">Ringkasan Rincian</span>
                    <h3 class="text-base font-extrabold text-[#151923] m-0">Daftar Pengeluaran</h3>
                </div>
                <div class="text-right">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Pengajuan</div>
                    <div class="text-xl font-extrabold text-[#155EEF]" id="grand-total-display">Rp0</div>
                </div>
            </div>

            <div id="summary-groups" class="space-y-3"></div>
            <div id="committed-inputs-store" class="hidden"></div>
        </section>

        <!-- Sticky Action Bar -->
        <div class="sticky bottom-3 z-20 bg-white/95 backdrop-blur-xs rounded-2xl border border-slate-200 shadow-sm px-4 sm:px-6 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 text-xs text-slate-600">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#F4F6FA] border border-slate-200 font-bold text-[#151923]">
                    <i class="bi bi-list-check text-[#155EEF]"></i>
                    <span id="summary-count-badge">0 rincian</span>
                </span>
                <span class="text-slate-500">tersimpan di ringkasan</span>
                <span class="hidden md:inline text-slate-300">·</span>
                <span class="hidden md:inline font-extrabold text-[#155EEF]" id="footer-total-display">Rp0</span>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2.5 w-full sm:w-auto">
                <a href="{{ route('karyawan.claims.index') }}"
                   class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 no-underline inline-flex items-center justify-center gap-1.5 transition-ui">
                    <span>Batal</span>
                </a>
                <button type="button" id="btn-save-draft" onclick="handleFormSubmit('draft')"
                        class="btn-hover px-4 py-2.5 rounded-xl border border-[#155EEF] text-[#155EEF] hover:bg-blue-50 text-xs font-bold bg-white cursor-pointer inline-flex items-center justify-center gap-1.5">
                    <i class="bi bi-bookmark"></i>
                    <span>Simpan Draft</span>
                </button>
                <button type="button" id="btn-open-review" onclick="openReviewModal()"
                        class="btn-hover px-5 py-2.5 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold shadow-xs cursor-pointer border-0 inline-flex items-center justify-center gap-1.5">
                    <i class="bi bi-send-check-fill"></i>
                    <span>Tinjau &amp; Kirim ke Atasan</span>
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Bootstrap 5 Review Modal -->
<div class="modal fade" id="reviewSubmitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-2xl border-0 shadow-xl">
            <div class="modal-header border-b border-slate-200 px-6 py-4">
                <h5 class="modal-title text-base font-extrabold text-[#151923]">Konfirmasi Pengiriman ke Atasan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-6 space-y-4 text-sm">
                <div id="review-modal-body" class="space-y-3"></div>

                <!-- Tanda Tangan Pemohon (Karyawan) -->
                <div class="pt-3 border-t border-slate-200 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 m-0">
                                Tanda Tangan Pemohon (Opsional)
                            </label>
                            <span class="text-[11px] text-slate-500">Bubuhkan tanda tangan Anda sebelum mengirim pengajuan ke Atasan</span>
                        </div>
                        <button type="button" onclick="clearEmployeeSignature()"
                                class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-[11px] font-bold text-slate-700 cursor-pointer">
                            Ulangi Tanda Tangan
                        </button>
                    </div>
                    <div class="rounded-xl border border-slate-300 bg-white overflow-hidden">
                        <canvas id="emp-sig-canvas" width="520" height="140" class="w-full h-[140px] touch-none cursor-crosshair block bg-white"></canvas>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-[#F4F6FA] border-t border-slate-200 px-6 py-3.5">
                <button type="button" class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-700 cursor-pointer" data-bs-dismiss="modal">Periksa Lagi</button>
                <button type="button" id="btn-confirm-submit" onclick="handleFormSubmit('submit')"
                        class="px-5 py-2 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold border-0 cursor-pointer">
                    Ya, Kirim ke Atasan
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const RATES = @json($rates);
    const INITIAL_ITEMS = @json($initialItems);
    const TODAY = new Date().toISOString().slice(0, 10);

    const CAT_META = {
        um: { label: 'UM (Uang Makan)', hint: 'Pilih wilayah Jabodetabek, Luar Kota, atau Nominal Khusus.' },
        transport_pribadi: { label: 'Biaya Transportasi Pribadi', hint: 'Pilih jenis kendaraan (Motor atau Mobil) terlebih dahulu untuk menampilkan skema perhitungan.' },
        transport_umum: { label: 'Transportasi Umum', hint: 'Isi rute perjalanan, nominal biaya, dan lampirkan foto bon.' },
        lembur: { label: 'Lembur', hint: 'Masukkan tanggal lembur, keterangan pekerjaan, dan nominal biaya lembur.' },
        other: { label: 'Other', hint: 'Isi keterangan pengeluaran lainnya, nominal, dan lampirkan foto bon.' }
    };

    let activeCategory = null;
    let pendingRow = null;
    let committedItems = [];
    let editingIndex = null;
    let isSubmitting = false;

    const $ = (sel, root = document) => root.querySelector(sel);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const money = (n) => 'Rp' + Math.round(Number(n) || 0).toLocaleString('id-ID');

    function blankRow(cat) {
        return {
            id: null,
            category: cat,
            expense_date: TODAY,
            um_entries: [{
                expense_date: TODAY,
                um_zone: 'jabodetabek',
                customer_name: '',
                destination_city: '',
                base_amount: '',
                custom_amount_reason: '',
                description: ''
            }],
            description: '',
            um_zone: 'jabodetabek',
            customer_name: '',
            destination_city: '',
            custom_amount_reason: '',
            vehicle_type: '',
            origin: '',
            destination: '',
            distance_km: '',
            toll_amount: 0,
            route_source: 'manual',
            base_amount: '',
            bon_files: [],
            bon_previews: [],
            bon_attachments: [],
            delete_attachments: [],
            extras: []
        };
    }

    function computeUmEntryAmount(entry) {
        if (entry.um_zone === 'jabodetabek') return RATES.um_jabodetabek;
        if (entry.um_zone === 'luar_kota') return RATES.um_luar_kota;
        return Math.max(0, Number(entry.base_amount) || 0);
    }

    function computeRowAmount(r) {
        if (r.category === 'um') {
            if (editingIndex === null && Array.isArray(r.um_entries) && r.um_entries.length > 0) {
                return r.um_entries.reduce((sum, entry) => sum + computeUmEntryAmount(entry), 0);
            }
            return computeUmEntryAmount(r);
        }
        if (r.category === 'transport_pribadi') {
            if (!r.vehicle_type) return 0;
            const dist = Math.max(0, Number(r.distance_km) || 0);
            const rate = r.vehicle_type === 'mobil' ? RATES.mobil_per_km : RATES.motor_per_km;
            const kmCost = Math.round(dist * rate);
            const toll = r.vehicle_type === 'mobil' ? Math.max(0, Number(r.toll_amount) || 0) : 0;
            const exSum = (r.extras || []).reduce((s, ex) => s + Math.max(0, Number(ex.amount) || 0), 0);
            return kmCost + toll + exSum;
        }
        return Math.max(0, Number(r.base_amount) || 0);
    }

    window.setClaimTitle = function(text) {
        const titleInput = document.getElementById('title');
        if (!titleInput) return;
        titleInput.value = text;
        titleInput.dispatchEvent(new Event('input'));
        titleInput.focus();
    };

    document.addEventListener('DOMContentLoaded', () => {
        const titleInput = document.getElementById('title');
        const counter = document.getElementById('title-char-count');
        if (titleInput && counter) {
            const syncCount = () => { counter.textContent = `${titleInput.value.length} / 180`; };
            titleInput.addEventListener('input', syncCount);
            syncCount();
        }
    });

    window.selectCategory = function(cat) {
        editingIndex = null;
        activeCategory = cat;
        pendingRow = blankRow(cat);

        document.querySelectorAll('.cat-tab').forEach(btn => {
            const isAct = btn.dataset.cat === cat;
            btn.setAttribute('aria-selected', isAct ? 'true' : 'false');
            btn.classList.toggle('border-[#155EEF]', isAct);
            btn.classList.toggle('bg-blue-50/50', isAct);
            btn.classList.toggle('shadow-sm', isAct);
            btn.classList.toggle('border-slate-200', !isAct);
            btn.classList.toggle('bg-white', !isAct);
        });

        renderCategoryEditor();
    };

    function renderCategoryEditor() {
        const placeholder = $('#no-category-placeholder');
        const body = $('#category-editor-body');
        if (!activeCategory || !pendingRow) {
            placeholder.classList.remove('hidden');
            body.classList.add('hidden');
            return;
        }
        placeholder.classList.add('hidden');
        body.classList.remove('hidden');
        body.classList.remove('animate-fade-up');
        void body.offsetWidth;
        body.classList.add('animate-fade-up');

        const meta = CAT_META[activeCategory];
        const r = pendingRow;

        let fieldsHtml = '';
        if (activeCategory === 'um') {
            const entries = (editingIndex === null && Array.isArray(r.um_entries) && r.um_entries.length > 0)
                ? r.um_entries
                : [{
                    expense_date: r.expense_date || TODAY,
                    um_zone: r.um_zone || 'jabodetabek',
                    customer_name: r.customer_name || '',
                    destination_city: r.destination_city || '',
                    base_amount: r.base_amount || '',
                    custom_amount_reason: r.custom_amount_reason || '',
                    description: r.description || ''
                }];
            fieldsHtml = `
                <div id="um-blocks-container" class="space-y-3">
                    ${entries.map((entry, eIdx) => `
                        <div class="rounded-xl bg-[#F4F6FA]/70 border border-slate-200 p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold uppercase tracking-wider text-[#123566]">Uang Makan #${eIdx + 1}</span>
                                ${editingIndex === null && entries.length > 1 ? `
                                    <button type="button" onclick="removeUmBlock(${eIdx})"
                                            class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-[11px] font-bold border-0 cursor-pointer">
                                        Hapus
                                    </button>
                                ` : ''}
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal *</label>
                                    <input type="date" value="${esc(entry.expense_date)}"
                                           oninput="updateUmBlockField(${eIdx}, 'expense_date', this.value)"
                                           class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Wilayah / Jenis UM *</label>
                                    <select onchange="changeUmBlockZone(${eIdx}, this.value)"
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                        <option value="jabodetabek" ${entry.um_zone === 'jabodetabek' ? 'selected' : ''}>Jabodetabek</option>
                                        <option value="luar_kota" ${entry.um_zone === 'luar_kota' ? 'selected' : ''}>Luar Kota</option>
                                        <option value="other" ${entry.um_zone === 'other' ? 'selected' : ''}>Nominal Khusus</option>
                                    </select>
                                </div>
                            </div>
                            ${entry.um_zone === 'luar_kota' ? `
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Kota Tujuan *</label>
                                        <input type="text" value="${esc(entry.destination_city)}" placeholder="Contoh: Bandung / Surabaya"
                                               oninput="updateUmBlockField(${eIdx}, 'destination_city', this.value)"
                                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Customer *</label>
                                        <input type="text" value="${esc(entry.customer_name)}" placeholder="Contoh: PT Maju Bersama"
                                               oninput="updateUmBlockField(${eIdx}, 'customer_name', this.value)"
                                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                    </div>
                                </div>
                            ` : (entry.um_zone === 'other' ? `
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Nominal Khusus (Rp) *</label>
                                        <input type="number" min="1" step="100" value="${esc(entry.base_amount)}" placeholder="Nominal UM"
                                               oninput="updateUmBlockField(${eIdx}, 'base_amount', this.value, true)"
                                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Nominal Khusus *</label>
                                        <input type="text" value="${esc(entry.custom_amount_reason)}" placeholder="Jelaskan alasan"
                                               oninput="updateUmBlockField(${eIdx}, 'custom_amount_reason', this.value)"
                                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Customer (Opsional)</label>
                                        <input type="text" value="${esc(entry.destination_city)}" placeholder="Kota tujuan"
                                               oninput="updateUmBlockField(${eIdx}, 'destination_city', this.value)"
                                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                                    </div>
                                </div>
                            ` : '')}
                        </div>
                    `).join('')}
                </div>
                ${editingIndex === null ? `
                    <div class="pt-1">
                        <button type="button" onclick="addUmBlock()"
                                class="w-full py-2.5 px-4 rounded-xl border-2 border-dashed border-[#155EEF] bg-blue-50/40 hover:bg-blue-50 text-[#155EEF] text-xs font-extrabold flex items-center justify-center gap-1.5 cursor-pointer transition-ui">
                            <i class="bi bi-plus-circle-fill text-sm"></i>
                            <span>Tambah Uang Makan</span>
                        </button>
                    </div>
                ` : ''}
            `;
        } else if (activeCategory === 'transport_pribadi') {
            fieldsHtml = `
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">1. Pilih Jenis Kendaraan Terlebih Dahulu *</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <button type="button" onclick="selectVehicle('motor')"
                                    class="p-4 rounded-2xl border-2 text-left flex items-center gap-3.5 transition-ui cursor-pointer ${r.vehicle_type === 'motor' ? 'border-[#155EEF] bg-blue-50/60 shadow-xs' : 'border-slate-200 bg-white hover:border-[#155EEF]'}">
                                <div class="w-12 h-12 rounded-xl bg-blue-100/70 flex items-center justify-center p-1.5 shrink-0">
                                    <svg viewBox="0 0 64 64" class="w-full h-full" fill="none">
                                        <circle cx="16" cy="44" r="8" fill="#FFFFFF" stroke="#123566" stroke-width="3"/>
                                        <circle cx="48" cy="44" r="8" fill="#FFFFFF" stroke="#123566" stroke-width="3"/>
                                        <path d="M16 44l10-16h12l10 16M24 28h12l6-8h6" stroke="#155EEF" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                                        <circle cx="32" cy="34" r="3" fill="#155EEF"/>
                                    </svg>
                                </div>
                                <div>
                                    <div class="text-sm font-extrabold text-[#151923]">Motor</div>
                                    <div class="text-xs text-slate-500">Perhitungan jarak tempuh (km) kendaraan roda dua</div>
                                </div>
                            </button>
                            <button type="button" onclick="selectVehicle('mobil')"
                                    class="p-4 rounded-2xl border-2 text-left flex items-center gap-3.5 transition-ui cursor-pointer ${r.vehicle_type === 'mobil' ? 'border-[#155EEF] bg-blue-50/60 shadow-xs' : 'border-slate-200 bg-white hover:border-[#155EEF]'}">
                                <div class="w-12 h-12 rounded-xl bg-blue-100/70 flex items-center justify-center p-1.5 shrink-0">
                                    <svg viewBox="0 0 64 64" class="w-full h-full" fill="none">
                                        <rect x="8" y="28" width="48" height="16" rx="6" fill="#155EEF"/>
                                        <path d="M16 28l6-11h20l6 11" fill="#DBEAFE" stroke="#123566" stroke-width="2.5" stroke-linejoin="round"/>
                                        <circle cx="19" cy="44" r="6" fill="#FFFFFF" stroke="#123566" stroke-width="2.5"/>
                                        <circle cx="45" cy="44" r="6" fill="#FFFFFF" stroke="#123566" stroke-width="2.5"/>
                                    </svg>
                                </div>
                                <div>
                                    <div class="text-sm font-extrabold text-[#151923]">Mobil</div>
                                    <div class="text-xs text-slate-500">Perhitungan jarak tempuh (km) + Tol &amp; Parkir</div>
                                </div>
                            </button>
                        </div>
                    </div>
                    <div id="vehicle-schema-fields"></div>
                </div>
            `;
        } else if (activeCategory === 'transport_umum') {
            fieldsHtml = `
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal *</label>
                        <input type="date" id="f-expense-date" value="${esc(r.expense_date)}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nominal Biaya (Rp) *</label>
                        <input type="number" id="f-base-amount" min="1" step="100" value="${esc(r.base_amount)}" placeholder="Contoh: 45000" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Lokasi Keberangkatan *</label>
                        <input type="text" id="f-origin" value="${esc(r.origin)}" placeholder="Contoh: Stasiun Gambir" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Lokasi Tujuan *</label>
                        <input type="text" id="f-destination" value="${esc(r.destination)}" placeholder="Contoh: Kantor Klien Sudirman" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Moda / Keterangan</label>
                    <input type="text" id="f-description" value="${esc(r.description)}" placeholder="Contoh: Gojek / KRL / Taksi" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            `;
        } else if (activeCategory === 'lembur') {
            fieldsHtml = `
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Lembur *</label>
                        <input type="date" id="f-expense-date" value="${esc(r.expense_date)}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nominal Biaya Lembur (Rp) *</label>
                        <input type="number" id="f-base-amount" min="1" step="100" value="${esc(r.base_amount)}" placeholder="Masukkan nominal biaya lembur" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan Aktivitas Lembur</label>
                    <input type="text" id="f-description" value="${esc(r.description)}" placeholder="Contoh: Penyelesaian laporan bulanan / maintenance server" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            `;
        } else if (activeCategory === 'other') {
            fieldsHtml = `
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal *</label>
                        <input type="date" id="f-expense-date" value="${esc(r.expense_date)}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nominal Biaya (Rp) *</label>
                        <input type="number" id="f-base-amount" min="1" step="100" value="${esc(r.base_amount)}" placeholder="Contoh: 150000" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan Pengeluaran *</label>
                    <input type="text" id="f-description" value="${esc(r.description)}" placeholder="Contoh: Pembelian materai & perlengkapan dokumen" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            `;
        }

        const needsBonUpload = ['transport_umum', 'other', 'transport_pribadi'].includes(activeCategory);

        body.innerHTML = `
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-extrabold text-[#151923] m-0">${esc(meta.label)}</h3>
                    <p class="text-xs text-slate-500 mt-0.5 mb-0">${esc(meta.hint)}</p>
                </div>
                <span class="text-xs font-semibold text-[#155EEF] bg-blue-50 px-3 py-1 rounded-lg">
                    ${editingIndex !== null ? 'Mode Edit Rincian' : 'Rincian Baru'}
                </span>
            </div>

            ${fieldsHtml}

            ${needsBonUpload ? `
                <div class="rounded-xl bg-[#F4F6FA] border border-slate-200 p-4 space-y-2">
                    <label class="block text-xs font-bold text-slate-700">Unggah Foto Bon / Bukti (JPEG/PNG/WebP maks 15 MB)</label>
                    <input type="file" id="f-bon-files" multiple accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-[#155EEF] file:text-white file:font-semibold">
                    <div id="f-bon-preview" class="flex flex-wrap gap-2 pt-1"></div>
                </div>
            ` : ''}

            <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-slate-100">
                <div class="text-xs text-slate-500">
                    Estimasi Subtotal Rincian: <strong class="text-base text-[#155EEF] ml-1" id="pending-row-total">${money(computeRowAmount(r))}</strong>
                </div>
                <button type="button" id="btn-commit-row" class="btn-hover px-5 py-2.5 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold border-0 cursor-pointer">
                    ${editingIndex !== null ? 'Simpan Perubahan Rincian' : 'Tambahkan ke Ringkasan'}
                </button>
            </div>
        `;

        bindDynamicEvents();
    }

    window.selectVehicle = function(vType) {
        if (!pendingRow) return;
        pendingRow.vehicle_type = vType;
        renderCategoryEditor();
    };

    function renderUmDynamic() {
        const dyn = $('#um-dynamic-col');
        const ext = $('#um-extra-col');
        if (!dyn || !ext || !pendingRow) return;

        if (pendingRow.um_zone === 'jabodetabek') {
            dyn.innerHTML = `
                <div class="rounded-xl bg-blue-50/70 border border-blue-200 px-3.5 py-2.5 text-xs text-[#123566] mt-5 sm:mt-5">
                    <strong>UM Jabodetabek:</strong> Tidak perlu mengisi nama customer.
                </div>
            `;
            ext.innerHTML = '';
        } else if (pendingRow.um_zone === 'luar_kota') {
            dyn.innerHTML = `
                <label class="block text-xs font-bold text-slate-700 mb-1">Kota Tujuan *</label>
                <input type="text" id="f-destination-city" value="${esc(pendingRow.destination_city)}" placeholder="Contoh: Bandung / Surabaya" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            `;
            ext.innerHTML = `
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Customer (Khusus UM Luar Kota) *</label>
                    <input type="text" id="f-customer-name" value="${esc(pendingRow.customer_name)}" placeholder="Contoh: PT Maju Bersama" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            `;
        } else {
            dyn.innerHTML = `
                <label class="block text-xs font-bold text-slate-700 mb-1">Nominal Khusus (Rp) *</label>
                <input type="number" id="f-base-amount" min="1" step="100" value="${esc(pendingRow.base_amount)}" placeholder="Nominal UM" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            `;
            ext.innerHTML = `
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Nominal Khusus *</label>
                    <input type="text" id="f-custom-reason" value="${esc(pendingRow.custom_amount_reason)}" placeholder="Jelaskan alasan" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Customer (Opsional)</label>
                    <input type="text" id="f-destination-city" value="${esc(pendingRow.destination_city)}" placeholder="Kota tujuan" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            `;
        }

        $('#f-customer-name')?.addEventListener('input', e => { pendingRow.customer_name = e.target.value; });
        $('#f-destination-city')?.addEventListener('input', e => { pendingRow.destination_city = e.target.value; });
        $('#f-custom-reason')?.addEventListener('input', e => { pendingRow.custom_amount_reason = e.target.value; });
        $('#f-base-amount')?.addEventListener('input', e => {
            pendingRow.base_amount = e.target.value;
            updatePendingTotal();
        });
    }

    function renderVehicleSchema() {
        const container = $('#vehicle-schema-fields');
        if (!container || !pendingRow) return;

        if (!pendingRow.vehicle_type) {
            container.innerHTML = `
                <div class="rounded-xl bg-[#F4F6FA] border border-dashed border-slate-300 p-4 text-center text-xs text-slate-500">
                    Pilih <strong>Motor</strong> atau <strong>Mobil</strong> di atas untuk menampilkan form perhitungan rute &amp; jarak.
                </div>
            `;
            return;
        }

        const isMobil = pendingRow.vehicle_type === 'mobil';
        const rate = isMobil ? RATES.mobil_per_km : RATES.motor_per_km;

        container.innerHTML = `
            <div class="rounded-2xl bg-[#F4F6FA] border border-slate-200 p-4 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-extrabold text-[#123566]">
                        Skema ${isMobil ? 'Mobil' : 'Motor'} (${money(rate)} / km)
                    </span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal *</label>
                        <input type="date" id="f-expense-date" value="${esc(pendingRow.expense_date)}" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Lokasi Berangkat *</label>
                        <input type="text" id="f-origin" value="${esc(pendingRow.origin)}" placeholder="Contoh: Kantor Pukka" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Lokasi Tujuan *</label>
                        <input type="text" id="f-destination" value="${esc(pendingRow.destination)}" placeholder="Contoh: Cikarang" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white border border-slate-200 px-3.5 py-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" id="btn-calc-maps"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold border-0 cursor-pointer transition-ui">
                            <i class="bi bi-geo-alt-fill"></i>
                            <span>Hitung Jarak Google Maps</span>
                        </button>
                        <button type="button" id="btn-open-gmaps"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold border-0 cursor-pointer transition-ui">
                            <i class="bi bi-map"></i>
                            <span>Lihat Rute di Maps</span>
                        </button>
                    </div>
                    <span id="maps-status-text" class="text-[11px] text-slate-500">
                        ${pendingRow.route_source === 'google_maps' ? 'Sumber jarak: Google Maps' : 'Isi jarak manual atau hitung otomatis via Google Maps'}
                    </span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jarak Perjalanan (km) *</label>
                        <input type="number" id="f-distance-km" min="0.1" step="0.1" value="${esc(pendingRow.distance_km)}" placeholder="Contoh: 25" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                    ${isMobil ? `
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Biaya Tol (Rp, Opsional)</label>
                            <input type="number" id="f-toll-amount" min="0" step="500" value="${esc(pendingRow.toll_amount)}" placeholder="0" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        </div>
                    ` : ''}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Rute (Opsional)</label>
                        <input type="text" id="f-description" value="${esc(pendingRow.description)}" placeholder="Keterangan tambahan" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                </div>
            </div>
        `;

        $('#f-expense-date')?.addEventListener('change', e => { pendingRow.expense_date = e.target.value; });
        $('#f-origin')?.addEventListener('input', e => { pendingRow.origin = e.target.value; });
        $('#f-destination')?.addEventListener('input', e => { pendingRow.destination = e.target.value; });
        $('#f-distance-km')?.addEventListener('input', e => {
            pendingRow.distance_km = e.target.value;
            pendingRow.route_source = 'manual';
            updatePendingTotal();
        });
        $('#f-toll-amount')?.addEventListener('input', e => {
            pendingRow.toll_amount = e.target.value;
            updatePendingTotal();
        });
        $('#f-description')?.addEventListener('input', e => { pendingRow.description = e.target.value; });

        $('#btn-open-gmaps')?.addEventListener('click', () => {
            const o = encodeURIComponent((pendingRow.origin || '').trim());
            const d = encodeURIComponent((pendingRow.destination || '').trim());
            if (!o || !d) {
                alert('Isi Lokasi Berangkat dan Lokasi Tujuan terlebih dahulu.');
                return;
            }
            window.open(`https://www.google.com/maps/dir/?api=1&origin=${o}&destination=${d}&travelmode=driving`, '_blank', 'noopener');
        });

        $('#btn-calc-maps')?.addEventListener('click', async () => {
            const origin = (pendingRow.origin || '').trim();
            const destination = (pendingRow.destination || '').trim();
            const statusEl = $('#maps-status-text');
            const btn = $('#btn-calc-maps');

            if (!origin || !destination) {
                alert('Isi Lokasi Berangkat dan Lokasi Tujuan terlebih dahulu.');
                return;
            }

            const origHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = 'Menghitung...';
            if (statusEl) statusEl.textContent = 'Menghubungi Google Maps...';

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch('{{ route("karyawan.maps.distance") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        origin,
                        destination,
                        vehicle_type: pendingRow.vehicle_type || 'mobil'
                    })
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    throw new Error(data.message || 'Gagal menghitung jarak Google Maps.');
                }

                pendingRow.distance_km = data.distance_km;
                pendingRow.route_source = 'google_maps';
                const distInput = $('#f-distance-km');
                if (distInput) distInput.value = data.distance_km;
                if (statusEl) {
                    statusEl.textContent = `Google Maps: ${data.distance_text} (estimasi ${data.duration_text})`;
                    statusEl.className = 'text-[11px] font-semibold text-emerald-700';
                }
                updatePendingTotal();
            } catch (err) {
                if (statusEl) {
                    statusEl.textContent = err.message || 'Gagal menghitung jarak.';
                    statusEl.className = 'text-[11px] font-semibold text-amber-700';
                }
            } finally {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        });
    }

    function updatePendingTotal() {
        const el = $('#pending-row-total');
        if (el && pendingRow) {
            el.textContent = money(computeRowAmount(pendingRow));
        }
    }

    function renderBonPreviews() {
        const box = $('#f-bon-preview');
        if (!box || !pendingRow) return;
        const previews = [];
        (pendingRow.bon_attachments || []).forEach(att => {
            previews.push(`<div class="p-1.5 rounded-lg bg-white border border-slate-200 text-[11px] flex items-center gap-1.5"><img src="${esc(att.url)}" class="w-8 h-8 rounded object-cover"><span>${esc(att.name)}</span></div>`);
        });
        (pendingRow.bon_previews || []).forEach(pv => {
            previews.push(`<div class="p-1.5 rounded-lg bg-white border border-blue-200 text-[11px] flex items-center gap-1.5"><img src="${pv.url}" class="w-8 h-8 rounded object-cover"><span>${esc(pv.name)}</span></div>`);
        });
        box.innerHTML = previews.join('');
    }

    function bindDynamicEvents() {
        $('#f-expense-date')?.addEventListener('change', e => { pendingRow.expense_date = e.target.value; });
        $('#f-base-amount')?.addEventListener('input', e => { pendingRow.base_amount = e.target.value; updatePendingTotal(); });
        $('#f-origin')?.addEventListener('input', e => { pendingRow.origin = e.target.value; });
        $('#f-destination')?.addEventListener('input', e => { pendingRow.destination = e.target.value; });
        $('#f-description')?.addEventListener('input', e => { pendingRow.description = e.target.value; });

        $('#f-um-zone')?.addEventListener('change', e => {
            pendingRow.um_zone = e.target.value;
            renderUmDynamic();
            updatePendingTotal();
        });

        if (activeCategory === 'transport_pribadi') renderVehicleSchema();

        $('#f-bon-files')?.addEventListener('change', e => {
            const files = Array.from(e.target.files || []);
            pendingRow.bon_files = files;
            pendingRow.bon_previews = files.map(f => ({ name: f.name, url: URL.createObjectURL(f) }));
            renderBonPreviews();
        });
        renderBonPreviews();

        $('#btn-commit-row')?.addEventListener('click', commitPendingRow);
    }

    window.addUmBlock = function() {
        if (!pendingRow) return;
        if (!Array.isArray(pendingRow.um_entries) || pendingRow.um_entries.length === 0) {
            pendingRow.um_entries = [{
                expense_date: pendingRow.expense_date || TODAY,
                um_zone: pendingRow.um_zone || 'jabodetabek',
                customer_name: '',
                destination_city: '',
                base_amount: '',
                custom_amount_reason: '',
                description: ''
            }];
        }
        const last = pendingRow.um_entries[pendingRow.um_entries.length - 1];
        const nextDt = new Date((last?.expense_date || TODAY) + 'T00:00:00');
        nextDt.setDate(nextDt.getDate() + 1);
        pendingRow.um_entries.push({
            expense_date: nextDt.toISOString().slice(0, 10),
            um_zone: last?.um_zone || 'jabodetabek',
            customer_name: '',
            destination_city: '',
            base_amount: '',
            custom_amount_reason: '',
            description: ''
        });
        renderCategoryEditor();
    };

    window.removeUmBlock = function(idx) {
        if (!pendingRow || !Array.isArray(pendingRow.um_entries) || pendingRow.um_entries.length <= 1) return;
        pendingRow.um_entries.splice(idx, 1);
        renderCategoryEditor();
    };

    window.updateUmBlockField = function(idx, field, val, refreshTotal = false) {
        if (!pendingRow) return;
        if (editingIndex !== null) {
            pendingRow[field] = val;
        } else {
            if (!Array.isArray(pendingRow.um_entries) || !pendingRow.um_entries[idx]) return;
            pendingRow.um_entries[idx][field] = val;
        }
        if (refreshTotal) updatePendingTotal();
    };

    window.changeUmBlockZone = function(idx, zone) {
        if (!pendingRow) return;
        if (editingIndex !== null) {
            pendingRow.um_zone = zone;
        } else {
            if (!Array.isArray(pendingRow.um_entries) || !pendingRow.um_entries[idx]) return;
            pendingRow.um_entries[idx].um_zone = zone;
        }
        renderCategoryEditor();
    };

    function commitPendingRow() {
        const r = pendingRow;
        if (!r) return;

        if (r.category === 'um') {
            const entries = (editingIndex === null && Array.isArray(r.um_entries) && r.um_entries.length > 0)
                ? r.um_entries
                : [r];

            for (let i = 0; i < entries.length; i++) {
                const e = entries[i];
                const num = i + 1;
                if (!e.expense_date) { alert(`Uang Makan #${num}: Tanggal wajib diisi.`); return; }
                if (e.um_zone === 'luar_kota') {
                    if (!(e.destination_city || '').trim()) { alert(`Uang Makan #${num}: Kota tujuan wajib diisi untuk UM Luar Kota.`); return; }
                    if (!(e.customer_name || '').trim()) { alert(`Uang Makan #${num}: Nama customer wajib diisi untuk UM Luar Kota.`); return; }
                }
                if (e.um_zone === 'other' && ((Number(e.base_amount) || 0) <= 0 || !(e.custom_amount_reason || '').trim())) {
                    alert(`Uang Makan #${num}: Nominal khusus dan alasan wajib diisi.`); return;
                }
            }

            if (editingIndex !== null) {
                const e = entries[0];
                const updated = { ...r, ...e, computed_amount: computeUmEntryAmount(e) };
                committedItems[editingIndex] = updated;
            } else {
                entries.forEach((e, idx) => {
                    const itemRow = {
                        ...blankRow('um'),
                        expense_date: e.expense_date,
                        um_zone: e.um_zone,
                        customer_name: e.um_zone === 'luar_kota' ? e.customer_name : '',
                        destination_city: e.destination_city || '',
                        base_amount: e.um_zone === 'other' ? e.base_amount : '',
                        custom_amount_reason: e.um_zone === 'other' ? e.custom_amount_reason : '',
                        description: r.description || '',
                        bon_files: idx === 0 ? (r.bon_files || []) : [],
                        bon_previews: idx === 0 ? (r.bon_previews || []) : [],
                    };
                    itemRow.computed_amount = computeUmEntryAmount(itemRow);
                    committedItems.push(itemRow);
                });
            }

            editingIndex = null;
            pendingRow = blankRow(activeCategory);
            renderCategoryEditor();
            renderSummary();
            return;
        }

        if (!r.expense_date) { alert('Tanggal wajib diisi.'); return; }
        if (r.category === 'transport_pribadi') {
            if (!r.vehicle_type) { alert('Pilih kendaraan Motor atau Mobil terlebih dahulu.'); return; }
            if (!r.origin.trim() || !r.destination.trim() || (Number(r.distance_km) || 0) <= 0) {
                alert('Lokasi berangkat, tujuan, dan jarak (km) wajib diisi.'); return;
            }
        }
        if (r.category === 'transport_umum') {
            if (!r.origin.trim() || !r.destination.trim() || (Number(r.base_amount) || 0) <= 0) {
                alert('Lokasi berangkat, tujuan, dan nominal wajib diisi.'); return;
            }
        }
        if (r.category === 'lembur' && (Number(r.base_amount) || 0) <= 0) {
            alert('Nominal biaya lembur wajib diisi.'); return;
        }
        if (r.category === 'other' && (!r.description.trim() || (Number(r.base_amount) || 0) <= 0)) {
            alert('Keterangan dan nominal wajib diisi.'); return;
        }

        const copy = { ...r, computed_amount: computeRowAmount(r) };
        if (editingIndex !== null) {
            committedItems[editingIndex] = copy;
        } else {
            committedItems.push(copy);
        }

        editingIndex = null;
        pendingRow = blankRow(activeCategory);
        renderCategoryEditor();
        renderSummary();
    }

    function renderSummary() {
        const section = $('#summary-section');
        const groupsEl = $('#summary-groups');
        const store = $('#committed-inputs-store');
        const badge = $('#summary-count-badge');
        const totalEl = $('#grand-total-display');

        badge.textContent = committedItems.length + ' rincian';

        if (committedItems.length === 0) {
            section.classList.add('hidden');
            groupsEl.innerHTML = '';
            store.innerHTML = '';
            totalEl.textContent = 'Rp0';
            if ($('#footer-total-display')) $('#footer-total-display').textContent = 'Rp0';
            return;
        }

        section.classList.remove('hidden');
        let grandTotal = 0;

        groupsEl.innerHTML = committedItems.map((item, idx) => {
            const amt = computeRowAmount(item);
            grandTotal += amt;
            const label = CAT_META[item.category]?.label || item.category;
            const photoCount = (item.bon_attachments?.length || 0) + (item.bon_files?.length || 0);
            return `
                <div class="rounded-xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3 bg-[#F4F6FA]/50">
                    <div>
                        <div class="text-xs font-bold text-[#155EEF]">${esc(label)} · ${esc(item.expense_date)}</div>
                        <div class="text-sm font-bold text-[#151923]">
                            ${esc(item.description || item.customer_name || item.destination_city || (item.origin ? item.origin + ' → ' + item.destination : 'Rincian #' + (idx + 1)))}
                        </div>
                        <div class="text-[11px] text-slate-500 mt-0.5">
                            ${item.vehicle_type ? 'Kendaraan: ' + esc(item.vehicle_type.toUpperCase()) + ' (' + item.distance_km + ' km) · ' : ''}
                            Lampiran foto: ${photoCount} file
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="text-sm font-extrabold text-[#151923]">${money(amt)}</div>
                        <button type="button" onclick="editCommittedItem(${idx})" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">Edit</button>
                        <button type="button" onclick="removeCommittedItem(${idx})" class="px-2.5 py-1 rounded-lg bg-red-50 border border-red-200 text-xs font-bold text-red-700 hover:bg-red-100 cursor-pointer">Hapus</button>
                    </div>
                </div>
            `;
        }).join('');

        groupsEl.innerHTML += `
            <div class="pt-2 flex justify-center">
                <button type="button" onclick="document.getElementById('category-editor-panel')?.scrollIntoView({ behavior: 'smooth', block: 'start' })"
                        class="px-4 py-2 rounded-xl border border-dashed border-[#155EEF] text-[#155EEF] hover:bg-blue-50 text-xs font-bold bg-transparent cursor-pointer transition-ui">
                    + Tambah Rincian / Tanggal Lainnya
                </button>
            </div>
        `;

        totalEl.textContent = money(grandTotal);
        if ($('#footer-total-display')) $('#footer-total-display').textContent = money(grandTotal);

        // Rebuild hidden inputs + file inputs for Laravel submission
        store.innerHTML = '';
        committedItems.forEach((item, idx) => {
            const fields = {
                id: item.id || '',
                category: item.category,
                expense_date: item.expense_date,
                description: item.description || '',
                um_zone: item.um_zone || '',
                customer_name: item.customer_name || '',
                destination_city: item.destination_city || '',
                custom_amount_reason: item.custom_amount_reason || '',
                vehicle_type: item.vehicle_type || '',
                origin: item.origin || '',
                destination: item.destination || '',
                distance_km: item.distance_km || '',
                toll_amount: item.toll_amount || 0,
                route_source: item.route_source || 'manual',
                base_amount: item.base_amount || ''
            };
            Object.entries(fields).forEach(([k, v]) => {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = `items[${idx}][${k}]`;
                inp.value = v;
                store.appendChild(inp);
            });

            if (item.bon_files && item.bon_files.length) {
                const fileInp = document.createElement('input');
                fileInp.type = 'file';
                fileInp.name = `items[${idx}][bon_files][]`;
                fileInp.multiple = true;
                const dt = new DataTransfer();
                item.bon_files.forEach(f => dt.items.add(f));
                fileInp.files = dt.files;
                store.appendChild(fileInp);
            }
        });
    }

    window.editCommittedItem = function(idx) {
        const item = committedItems[idx];
        if (!item) return;
        editingIndex = idx;
        activeCategory = item.category;
        pendingRow = { ...item };
        document.querySelectorAll('.cat-tab').forEach(btn => {
            const isAct = btn.dataset.cat === activeCategory;
            btn.classList.toggle('border-[#155EEF]', isAct);
            btn.classList.toggle('bg-blue-50/50', isAct);
            btn.classList.toggle('border-slate-200', !isAct);
            btn.classList.toggle('bg-white', !isAct);
        });
        renderCategoryEditor();
    };

    window.removeCommittedItem = function(idx) {
        committedItems.splice(idx, 1);
        renderSummary();
    };

    // Employee signature canvas pad inside #reviewSubmitModal
    let empSigHasStroke = false;
    let empSigDrawing = false;

    function initEmployeeSignaturePad() {
        const canvas = document.getElementById('emp-sig-canvas');
        if (!canvas || canvas.dataset.bound === '1') return;
        canvas.dataset.bound = '1';
        const ctx = canvas.getContext('2d');
        ctx.lineWidth = 2.2;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.strokeStyle = '#123566';

        const getPos = (e) => {
            const rect = canvas.getBoundingClientRect();
            const scaleX = canvas.width / rect.width;
            const scaleY = canvas.height / rect.height;
            const clientX = e.touches ? e.touches[0].clientX : e.clientX;
            const clientY = e.touches ? e.touches[0].clientY : e.clientY;
            return {
                x: (clientX - rect.left) * scaleX,
                y: (clientY - rect.top) * scaleY
            };
        };

        const startDraw = (e) => {
            empSigDrawing = true;
            const p = getPos(e);
            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
            empSigHasStroke = true;
        };

        const moveDraw = (e) => {
            if (!empSigDrawing) return;
            if (e.cancelable) e.preventDefault();
            const p = getPos(e);
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
        };

        const endDraw = () => {
            empSigDrawing = false;
        };

        canvas.addEventListener('pointerdown', startDraw);
        canvas.addEventListener('pointermove', moveDraw);
        window.addEventListener('pointerup', endDraw);
    }

    window.clearEmployeeSignature = function() {
        const canvas = document.getElementById('emp-sig-canvas');
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        empSigHasStroke = false;
        const hidden = document.getElementById('employee_signature_data');
        if (hidden) hidden.value = '';
    };

    window.openReviewModal = function() {
        initEmployeeSignaturePad();
        const title = $('#title').value.trim();
        if (!title) { alert('Tujuan / keperluan pengajuan wajib diisi.'); $('#title').focus(); return; }
        if (committedItems.length === 0) { alert('Tambahkan minimal 1 rincian ke ringkasan terlebih dahulu.'); return; }

        let total = 0;
        const rowsHtml = committedItems.map((it, i) => {
            const amt = computeRowAmount(it);
            total += amt;
            return `<div class="flex justify-between py-2 border-b border-slate-100 text-xs"><span>${i + 1}. ${esc(CAT_META[it.category]?.label)} (${esc(it.expense_date)})</span><strong>${money(amt)}</strong></div>`;
        }).join('');

        $('#review-modal-body').innerHTML = `
            <div class="p-3.5 rounded-xl bg-[#F4F6FA] border border-slate-200">
                <div class="text-xs text-slate-500">Tujuan Pengajuan</div>
                <div class="font-bold text-[#151923]">${esc(title)}</div>
            </div>
            <div>${rowsHtml}</div>
            <div class="flex justify-between pt-2 text-sm font-extrabold text-[#155EEF]">
                <span>Total Diajukan</span>
                <span>${money(total)}</span>
            </div>
        `;

        const modalEl = document.getElementById('reviewSubmitModal');
        if (window.bootstrap && modalEl) {
            window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    };

    window.handleFormSubmit = function(action) {
        if (isSubmitting) return;
        const title = $('#title').value.trim();
        if (!title) { alert('Tujuan / keperluan pengajuan wajib diisi.'); $('#title').focus(); return; }
        if (committedItems.length === 0) { alert('Tambahkan minimal 1 rincian ke ringkasan terlebih dahulu.'); return; }

        if (action === 'submit' && empSigHasStroke) {
            const canvas = document.getElementById('emp-sig-canvas');
            const hiddenSig = document.getElementById('employee_signature_data');
            if (canvas && hiddenSig) {
                hiddenSig.value = canvas.toDataURL('image/png');
            }
        }

        isSubmitting = true;
        $('#submit_action').value = action;
        const draftBtn = $('#btn-save-draft');
        const reviewBtn = $('#btn-open-review');
        const confirmBtn = $('#btn-confirm-submit');
        if (draftBtn) draftBtn.disabled = true;
        if (reviewBtn) reviewBtn.disabled = true;
        if (confirmBtn) { confirmBtn.disabled = true; confirmBtn.textContent = 'Mengirim...'; }

        $('#claim-form').submit();
    };

    if (INITIAL_ITEMS.length > 0) {
        committedItems = INITIAL_ITEMS.map(it => ({ ...blankRow(it.category), ...it }));
        renderSummary();
    }
})();
</script>
@endpush
