<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dokumen Persetujuan {{ $claim->claim_number }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 11mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.5px;
            line-height: 1.35;
            color: #151923;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #123566;
            padding-bottom: 8px;
            margin-bottom: 10px;
            border-collapse: collapse;
        }
        .logo-box img {
            height: 44px;
            width: auto;
            max-width: 130px;
        }
        .company-name {
            font-size: 10px;
            font-weight: bold;
            color: #155EEF;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }
        .doc-title {
            font-size: 14px;
            font-weight: bold;
            color: #123566;
            margin: 2px 0;
        }
        .doc-sub {
            font-size: 8.5px;
            color: #526075;
        }
        .meta-right {
            text-align: right;
            vertical-align: top;
        }
        .claim-num {
            font-size: 12px;
            font-weight: bold;
            color: #123566;
        }
        .badge-approved {
            display: inline-block;
            background: #e6f4ea;
            color: #137333;
            border: 1px solid #b7dfc2;
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 8.5px;
            font-weight: bold;
            margin-top: 3px;
        }
        .info-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            background: #F4F6FA;
            border: 1px solid #dce3ee;
        }
        .info-grid td {
            padding: 5px 8px;
            vertical-align: top;
            font-size: 9px;
            border: 1px solid #dce3ee;
        }
        .info-label {
            font-size: 7.5px;
            text-transform: uppercase;
            color: #5b687c;
            font-weight: bold;
            display: block;
            margin-bottom: 1px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .items-table th {
            background: #123566;
            color: #ffffff;
            font-size: 8.5px;
            font-weight: bold;
            text-align: left;
            padding: 5px 6px;
            border: 1px solid #123566;
        }
        .items-table td {
            padding: 4.5px 6px;
            border: 1px solid #d8e0ec;
            vertical-align: top;
            font-size: 8.5px;
        }
        .items-table tr:nth-child(even) td {
            background: #fafbfd;
        }
        .text-right {
            text-align: right;
        }
        .total-row td {
            background: #eef4ff !important;
            font-weight: bold;
            font-size: 9.5px;
            color: #123566;
            border-top: 1.5px solid #155EEF;
        }
        .reason-box {
            background: #fffbeb;
            border: 1px solid #fde68a;
            padding: 5px 8px;
            margin-bottom: 8px;
            font-size: 8.5px;
            color: #78350f;
        }
        .section-heading {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            color: #123566;
            border-bottom: 1px solid #dce3ee;
            padding-bottom: 2px;
            margin: 8px 0 6px;
        }
        .receipt-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .receipt-grid td {
            width: 25%;
            padding: 4px;
            border: 1px solid #dce3ee;
            text-align: center;
            vertical-align: top;
            background: #ffffff;
        }
        .receipt-img {
            max-width: 100%;
            width: auto;
            object-fit: contain;
        }
        .receipt-caption {
            font-size: 7px;
            color: #526075;
            margin-top: 2px;
            word-break: break-word;
        }
        .approval-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            border: 1px solid #dce3ee;
        }
        .approval-table td {
            padding: 7px 9px;
            vertical-align: top;
            border: 1px solid #dce3ee;
            font-size: 8.5px;
        }
        .sig-img {
            max-height: 44px;
            width: auto;
            max-width: 150px;
            margin: 3px 0;
        }
        .footer-note {
            margin-top: 6px;
            font-size: 7.5px;
            color: #6a788d;
            text-align: center;
        }
    </style>
</head>
<body>
    @php
        $empName = $claim->employee_name_snapshot ?: ($claim->user?->name ?? '-');
        $empNik = $claim->employee_nik_snapshot ?: ($claim->user?->nik ?? '-');
        $imgCount = count($receiptImages);
        $imgMaxHeight = $imgCount > 8 ? '56px' : ($imgCount > 4 ? '72px' : '92px');
    @endphp

    <table class="header-table">
        <tr>
            <td class="logo-box" style="width: 65%; vertical-align: middle;">
                <table style="border-collapse: collapse;">
                    <tr>
                        @if($logoDataUri)
                            <td style="padding-right: 10px; vertical-align: middle;">
                                <img src="{{ $logoDataUri }}" alt="PT Pukka Indonusa">
                            </td>
                        @endif
                        <td style="vertical-align: middle;">
                            <div class="company-name">PT Pukka Indonusa</div>
                            <div class="doc-title">DOKUMEN PERSETUJUAN REIMBURSEMENT</div>
                            <div class="doc-sub">Klaimku · Sistem Pengajuan &amp; Persetujuan Biaya Operasional</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td class="meta-right" style="width: 35%;">
                <div class="claim-num">{{ $claim->claim_number }}</div>
                <div class="badge-approved">{{ $claim->isVerifiedByFinance() ? 'TERVERIFIKASI FINANCE' : 'DISETUJUI ATASAN (ACC)' }}</div>
                <div class="doc-sub" style="margin-top: 3px;">
                    Diajukan: {{ $claim->submitted_at?->format('d/m/Y H:i') ?? '-' }}<br>
                    Disetujui: {{ $claim->approved_at?->format('d/m/Y H:i') ?? '-' }}
                    @if($claim->verified_at)
                        <br>Verifikasi Finance: {{ $claim->verified_at->format('d/m/Y H:i') }}
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <table class="info-grid">
        <tr>
            <td style="width: 34%;">
                <span class="info-label">Nama Karyawan</span>
                <strong>{{ $empName }}</strong> (NIK: {{ $empNik }})
            </td>
            <td style="width: 24%;">
                <span class="info-label">Divisi</span>
                <strong>{{ $claim->division_code }}</strong> {{ $claim->division_name ? '· ' . $claim->division_name : '' }}
            </td>
            <td style="width: 42%;">
                <span class="info-label">Tujuan / Keperluan Pengajuan</span>
                <strong>{{ $claim->title }}</strong>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 14%;">Tanggal</th>
                <th style="width: 22%;">Kategori</th>
                <th style="width: 43%;">Rincian &amp; Keterangan</th>
                <th style="width: 16%;" class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($claim->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $item->expense_date->format('d/m/Y') }}<br><span style="color:#6a788d;">{{ $item->day_name }}</span></td>
                    <td><strong>{{ $item->categoryLabel() }}</strong></td>
                    <td>
                        <strong>{{ $item->title }}</strong>
                        @if($item->description)
                            <div style="color:#475569;">{{ $item->description }}</div>
                        @endif
                        @if($item->category === 'transport_pribadi' && $item->distance_km)
                            <div style="color:#475569;">
                                Jarak: {{ number_format((float)$item->distance_km, 2, ',', '.') }} km
                                @if($item->toll_amount > 0) · Tol: Rp{{ number_format((float)$item->toll_amount, 0, ',', '.') }} @endif
                            </div>
                        @endif
                        @if($item->extras->count() > 0)
                            <div style="color:#475569;">
                                Biaya tambahan:
                                @foreach($item->extras as $ex)
                                    {{ $ex->description }} (Rp{{ number_format((float)$ex->amount, 0, ',', '.') }})@if(!$loop->last), @endif
                                @endforeach
                            </div>
                        @endif
                    </td>
                    <td class="text-right"><strong>Rp{{ number_format((float)$item->amount, 0, ',', '.') }}</strong></td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="4" class="text-right">TOTAL DISETUJUI</td>
                <td class="text-right">Rp{{ number_format((float)$claim->total_amount, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    @if($claim->no_receipt_reason)
        <div class="reason-box">
            <strong>Alasan Tanpa Bon:</strong> {{ $claim->no_receipt_reason }}
        </div>
    @endif

    @if($imgCount > 0)
        <div class="section-heading">Lampiran Bukti / Foto Bon ({{ $imgCount }} file)</div>
        <table class="receipt-grid">
            @foreach(array_chunk($receiptImages, 4) as $rowChunk)
                <tr>
                    @foreach($rowChunk as $img)
                        <td>
                            <img src="{{ $img['uri'] }}" alt="{{ $img['name'] }}" class="receipt-img" style="max-height: {{ $imgMaxHeight }};">
                            <div class="receipt-caption">{{ $img['label'] }}</div>
                        </td>
                    @endforeach
                    @for($empty = count($rowChunk); $empty < 4; $empty++)
                        <td style="border: none; background: transparent;"></td>
                    @endfor
                </tr>
            @endforeach
        </table>
    @endif

    <table class="approval-table">
        <tr>
            <td style="width: 60%;">
                <span class="info-label">Catatan Pemeriksa (Atasan)</span>
                <div>{{ $claim->review_note ?: 'Disetujui sesuai rincian dan bukti transaksi.' }}</div>
                @if($claim->verified_at || $claim->finance_note)
                    <div style="margin-top: 6px; padding-top: 5px; border-top: 1px solid #dce3ee;">
                        <span class="info-label">Catatan Verifikasi Finance</span>
                        <div>{{ $claim->finance_note ?: 'Terverifikasi oleh Finance.' }}</div>
                        @if($claim->verifier_name_snapshot || $claim->verified_at)
                            <div style="color:#526075; font-size: 7.5px; margin-top: 2px;">
                                Pemeriksa: {{ $claim->verifier_name_snapshot ?: '-' }} · {{ $claim->verified_at?->format('d/m/Y H:i') ?? '-' }}
                            </div>
                        @endif
                    </div>
                @endif
                @if(!empty($employeeSignatureDataUri))
                    <div style="margin-top: 6px; padding-top: 5px; border-top: 1px solid #dce3ee;">
                        <span class="info-label">Tanda Tangan Pemohon</span>
                        <div><img src="{{ $employeeSignatureDataUri }}" alt="Tanda Tangan Pemohon" class="sig-img"></div>
                        <div style="color:#526075; font-size: 7.5px;">{{ $empName }}</div>
                    </div>
                @endif
            </td>
            <td style="width: 40%; text-align: center;">
                <span class="info-label">Disetujui Oleh Atasan</span>
                @if($signatureDataUri)
                    <div><img src="{{ $signatureDataUri }}" alt="Tanda Tangan Atasan" class="sig-img"></div>
                @else
                    <div style="height: 28px;"></div>
                @endif
                <div><strong>{{ $claim->approver_name_snapshot ?: ($claim->approver?->name ?? '-') }}</strong></div>
                <div style="color:#526075;">Divisi {{ $claim->approver_division_snapshot ?: '-' }} · {{ $claim->approved_at?->format('d/m/Y H:i') }}</div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dokumen ini dihasilkan secara otomatis oleh sistem Klaimku PT Pukka Indonusa menggunakan data snapshot saat persetujuan Atasan.
    </div>
</body>
</html>
