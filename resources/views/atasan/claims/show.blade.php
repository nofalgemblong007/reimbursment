@extends('layouts.app')

@section('title', 'Pemeriksaan Pengajuan ' . $claim->claim_number)
@section('heading', 'Pemeriksaan Pengajuan ' . $claim->claim_number)
@section('subheading', 'Tinjau rincian, nominal, tanggal, dan seluruh foto bukti sebelum mengambil keputusan')

@section('content')
<div class="space-y-6 animate-slide-in">
    <div>
        <a href="{{ $backUrl ?? route('atasan.claims.index') }}" class="text-xs font-bold text-slate-600 hover:text-[#151923] no-underline">
            &larr; Kembali ke Daftar Pemeriksaan
        </a>
    </div>

    @include('partials.claim-detail-content', ['claim' => $claim])

    @if($claim->status === 'submitted')
        <div class="bg-white rounded-2xl border-2 border-[#155EEF] p-5 sm:p-6 shadow-md space-y-5">
            <div class="border-b border-slate-200 pb-4">
                <span class="text-xs font-extrabold uppercase tracking-wider text-[#155EEF]">Keputusan Pemeriksaan Atasan</span>
                <h3 class="text-lg font-extrabold text-[#151923] m-0">Setujui (ACC), Minta Revisi, atau Tolak</h3>
                <p class="text-xs text-slate-500 mt-1 mb-0">
                    Identitas pemeriksa diambil otomatis dari session akun Anda:
                    <strong class="text-[#151923]">{{ $user->name }} ({{ $user->division_code }})</strong>.
                </p>
            </div>

            <form action="{{ route('atasan.claims.decide', $claim) }}" method="POST" enctype="multipart/form-data" id="decision-form" class="space-y-4">
                @csrf
                <input type="hidden" name="signature_data" id="signature_data">
                <input type="hidden" name="decision" id="decision_input" value="">

                <div>
                    <label for="review_note" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Catatan Pemeriksaan / Alasan Revisi atau Penolakan
                        <span class="text-red-600 font-semibold">(Wajib diisi jika Minta Revisi atau Tolak)</span>
                    </label>
                    <textarea name="review_note" id="review_note" rows="3"
                              placeholder="Tulis catatan persetujuan (opsional untuk ACC) atau alasan jelas jika meminta revisi / menolak pengajuan..."
                              class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-[#151923] focus:border-[#155EEF] focus:outline-none">{{ old('review_note') }}</textarea>
                </div>

                <div class="rounded-2xl bg-[#F4F6FA] border border-slate-200 p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-xs font-bold text-[#151923]">Tanda Tangan Persetujuan Atasan (Opsional)</div>
                            <div class="text-[11px] text-slate-500">
                                Jika tidak menggambar di kanvas, sistem menggunakan tanda tangan tersimpan di profil Anda.
                            </div>
                        </div>
                        @if($user->signatureUrl())
                            <div class="flex items-center gap-2 bg-white px-3 py-1.5 rounded-xl border border-slate-200">
                                <span class="text-[11px] text-slate-500">Tersimpan:</span>
                                <img src="{{ $user->signatureUrl() }}" alt="Tanda Tangan" class="h-9 w-auto object-contain">
                            </div>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
                        <div class="lg:col-span-8">
                            <canvas id="sig-canvas" width="520" height="150"
                                    class="w-full max-w-[520px] h-36 bg-white rounded-xl border border-slate-300 touch-none cursor-crosshair"></canvas>
                            <div class="mt-1.5 flex items-center gap-2">
                                <button type="button" onclick="clearSigCanvas()" class="px-3 py-1 rounded-lg bg-slate-200 hover:bg-slate-300 text-xs font-semibold text-slate-800 border-0 cursor-pointer">
                                    Bersihkan Kanvas
                                </button>
                                <span class="text-[11px] text-slate-500">Atau unggah gambar tanda tangan (JPEG/PNG maks 5 MB)</span>
                            </div>
                        </div>
                        <div class="lg:col-span-4">
                            <input type="file" name="signature_file" accept="image/jpeg,image/png"
                                   class="block w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-[#123566] file:text-white file:font-semibold">
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#151923] cursor-pointer">
                        <input type="checkbox" id="confirm_check" class="rounded border-slate-300 text-[#155EEF]">
                        <span>Saya telah memeriksa seluruh rincian biaya &amp; bukti bon</span>
                    </label>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <button type="button" onclick="submitDecision('reject')" class="decision-btn px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs sm:text-sm font-bold border-0 cursor-pointer">
                            Tolak
                        </button>
                        <button type="button" onclick="submitDecision('revise')" class="decision-btn px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs sm:text-sm font-bold border-0 cursor-pointer">
                            Minta Revisi
                        </button>
                        <button type="button" onclick="submitDecision('approve')" class="decision-btn px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold shadow-xs border-0 cursor-pointer">
                            ACC &amp; Buat PDF Persetujuan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    const canvas = document.getElementById('sig-canvas');
    let sigDrawn = false;
    let decisionSubmitted = false;

    if (canvas) {
        const ctx = canvas.getContext('2d');
        ctx.strokeStyle = '#123566';
        ctx.lineWidth = 2.6;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        let drawing = false;

        function pos(e) {
            const r = canvas.getBoundingClientRect();
            return [(e.clientX - r.left) * (canvas.width / r.width), (e.clientY - r.top) * (canvas.height / r.height)];
        }

        canvas.addEventListener('pointerdown', e => {
            drawing = true;
            const [x, y] = pos(e);
            ctx.beginPath();
            ctx.moveTo(x, y);
        });
        canvas.addEventListener('pointermove', e => {
            if (!drawing) return;
            const [x, y] = pos(e);
            ctx.lineTo(x, y);
            ctx.stroke();
            sigDrawn = true;
        });
        window.addEventListener('pointerup', () => { drawing = false; });
    }

    window.clearSigCanvas = function() {
        if (!canvas) return;
        canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
        sigDrawn = false;
        document.getElementById('signature_data').value = '';
    };

    window.submitDecision = function(decision) {
        if (decisionSubmitted) return;
        const note = document.getElementById('review_note').value.trim();
        const confirmChk = document.getElementById('confirm_check');

        if ((decision === 'revise' || decision === 'reject') && !note) {
            alert(decision === 'revise' ? 'Alasan revisi wajib diisi.' : 'Alasan penolakan wajib diisi.');
            document.getElementById('review_note').focus();
            return;
        }
        if (decision === 'approve' && confirmChk && !confirmChk.checked) {
            alert('Centang konfirmasi pemeriksaan terlebih dahulu sebelum ACC.');
            confirmChk.focus();
            return;
        }
        if (decision === 'reject' && !confirm('Apakah Anda yakin ingin menolak pengajuan ini? Pengajuan akan ditutup.')) {
            return;
        }

        if (decision === 'approve' && canvas && sigDrawn) {
            document.getElementById('signature_data').value = canvas.toDataURL('image/png');
        }

        decisionSubmitted = true;
        document.getElementById('decision_input').value = decision;
        document.querySelectorAll('.decision-btn').forEach(b => { b.disabled = true; b.classList.add('opacity-60'); });
        document.getElementById('decision-form').submit();
    };
</script>
@endpush
