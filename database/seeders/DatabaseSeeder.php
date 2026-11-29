<?php

namespace Database\Seeders;

use App\Models\AppNotification;
use App\Models\Claim;
use App\Models\ClaimAttachment;
use App\Models\ClaimHistory;
use App\Models\ClaimItem;
use App\Models\ClaimItemExtra;
use App\Models\Holiday;
use App\Models\User;
use App\Models\UserAuditLog;
use App\Services\ApprovalPdfService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('Demo@12345');

        // 1. Pengelola Akun (wajib permission manage_accounts)
        $pengelola = User::updateOrCreate(
            ['username' => 'pengelola.demo'],
            [
                'nik' => 'PKK-MGT01',
                'name' => 'Hendra Wijaya',
                'email' => 'hendra.wijaya@pukka.co.id',
                'phone' => '08111000100',
                'password' => $password,
                'role' => 'pengelola',
                'permissions' => ['manage_accounts'],
                'division_code' => 'IT-MGT',
                'division_name' => 'Manajemen Sistem & Akun',
                'supervisor_id' => null,
                'is_active' => true,
            ]
        );

        // 2. Admin (Master Data & Laporan — tidak bisa ACC atau kelola akun)
        $admin = User::updateOrCreate(
            ['username' => 'admin.demo'],
            [
                'nik' => 'PKK-ADM01',
                'name' => 'Rina Wulandari',
                'email' => 'rina.wulandari@pukka.co.id',
                'phone' => '08113000300',
                'password' => $password,
                'role' => 'admin',
                'permissions' => ['manage_categories', 'manage_rates', 'view_reports', 'manage_settings'],
                'division_code' => 'ADM-HO',
                'division_name' => 'Administrasi & Operasional Pusat',
                'supervisor_id' => null,
                'is_active' => true,
            ]
        );

        // 3. Finance
        $finance = User::updateOrCreate(
            ['username' => 'finance.demo'],
            [
                'nik' => 'PKK-FIN01',
                'name' => 'Siti Rahmawati',
                'email' => 'siti.rahmawati@pukka.co.id',
                'phone' => '08114000400',
                'password' => $password,
                'role' => 'finance',
                'permissions' => [],
                'division_code' => 'FIN-HO',
                'division_name' => 'Finance & Accounting Pusat',
                'supervisor_id' => null,
                'is_active' => true,
            ]
        );

        // 4. Atasan (Utama & Cabang)
        $atasan = User::updateOrCreate(
            ['username' => 'atasan.demo'],
            [
                'nik' => 'PKK-SPV01',
                'name' => 'Budi Santoso',
                'email' => 'budi.santoso@pukka.co.id',
                'phone' => '08112000200',
                'password' => $password,
                'role' => 'atasan',
                'permissions' => [],
                'division_code' => 'SALES-JKT',
                'division_name' => 'Sales & Operasional Jakarta',
                'supervisor_id' => null,
                'is_active' => true,
                'signature_path' => 'images/demo/ttd-budi.png',
            ]
        );

        $atasanCabang = User::updateOrCreate(
            ['username' => 'budi.cabang'],
            [
                'nik' => 'PKK-SPV02',
                'name' => 'Doni Kusuma',
                'email' => 'doni.kusuma@pukka.co.id',
                'phone' => '08112000201',
                'password' => $password,
                'role' => 'atasan',
                'permissions' => [],
                'division_code' => 'OPS-BDG',
                'division_name' => 'Operasional Cabang Bandung',
                'supervisor_id' => null,
                'is_active' => true,
                'signature_path' => 'images/demo/ttd-budi.png',
            ]
        );

        // 4. Karyawan
        $andi = User::updateOrCreate(
            ['username' => 'andi.demo'],
            [
                'nik' => 'PKK001',
                'name' => 'Andi Pratama',
                'email' => 'andi.pratama@pukka.co.id',
                'phone' => '081288881001',
                'password' => $password,
                'role' => 'karyawan',
                'permissions' => [],
                'division_code' => 'SALES-JKT',
                'division_name' => 'Sales & Operasional Jakarta',
                'supervisor_id' => $atasan->id,
                'is_active' => true,
            ]
        );

        $dina = User::updateOrCreate(
            ['username' => 'dina.demo'],
            [
                'nik' => 'PKK002',
                'name' => 'Dina Lestari',
                'email' => 'dina.lestari@pukka.co.id',
                'phone' => '081288881002',
                'password' => $password,
                'role' => 'karyawan',
                'permissions' => [],
                'division_code' => 'SALES-JKT',
                'division_name' => 'Sales & Operasional Jakarta',
                'supervisor_id' => $atasan->id,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['username' => 'sari.demo'],
            [
                'nik' => 'PKK003',
                'name' => 'Sari Utami',
                'email' => 'sari.utami@pukka.co.id',
                'phone' => '081288881003',
                'password' => $password,
                'role' => 'karyawan',
                'permissions' => [],
                'division_code' => 'OPS-BDG',
                'division_name' => 'Operasional Cabang Bandung',
                'supervisor_id' => $atasanCabang->id,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['username' => 'rudi.demo'],
            [
                'nik' => 'PKK004',
                'name' => 'Rudi Hartono',
                'email' => 'rudi.hartono@pukka.co.id',
                'phone' => '081288881004',
                'password' => $password,
                'role' => 'karyawan',
                'permissions' => [],
                'division_code' => 'SALES-JKT',
                'division_name' => 'Sales & Operasional Jakarta',
                'supervisor_id' => $atasan->id,
                'is_active' => false,
            ]
        );

        // Configurable National Holidays
        $holidays = [
            ['2026-01-01', 'Tahun Baru Masehi'],
            ['2026-03-20', 'Hari Raya Idul Fitri 1447 H'],
            ['2026-03-21', 'Cuti Bersama Idul Fitri'],
            ['2026-05-01', 'Hari Buruh Internasional'],
            ['2026-05-14', 'Kenaikan Yesus Kristus'],
            ['2026-08-17', 'Hari Kemerdekaan Republik Indonesia'],
            ['2026-12-25', 'Hari Raya Natal'],
        ];
        foreach ($holidays as [$dt, $nm]) {
            Holiday::updateOrCreate(['holiday_date' => $dt], ['name' => $nm]);
        }

        if (Claim::count() > 0) {
            return;
        }

        // CLAIM 1: Disetujui (Approved + PDF Ready)
        $claim1 = Claim::create([
            'claim_number' => 'KLM-202611-0001',
            'user_id' => $andi->id,
            'supervisor_id' => $atasan->id,
            'employee_name_snapshot' => $andi->name,
            'employee_nik_snapshot' => $andi->nik,
            'division_code' => $andi->division_code,
            'division_name' => $andi->division_name,
            'title' => 'Kunjungan Klien Jabodetabek & Dinas Jogja (Minggu 1)',
            'total_amount' => 755000,
            'status' => 'verified_finance',
            'revision_number' => 0,
            'submitted_at' => now()->subDays(3),
            'approved_by' => $atasan->id,
            'approver_name_snapshot' => $atasan->name,
            'approver_division_snapshot' => $atasan->division_code,
            'approver_signature_snapshot' => 'images/demo/ttd-budi.png',
            'approved_at' => now()->subDays(2),
            'review_note' => 'Rincian UM 2 hari Jabodetabek + 3 hari Jogja serta transport dan perlengkapan presentasi telah sesuai.',
            'verified_by' => $finance->id,
            'verifier_name_snapshot' => $finance->name,
            'verified_at' => now()->subDay(),
            'finance_note' => 'Seluruh foto bon telah diperiksa dan terverifikasi Finance.',
            'pdf_status' => 'pending',
        ]);

        $umRows = [
            ['2026-10-26', 'Senin', 'jabodetabek', 'PT Maju Bersama', null, 'UM Jabodetabek', 40000],
            ['2026-10-27', 'Selasa', 'jabodetabek', 'CV Sinar Abadi', null, 'UM Jabodetabek', 40000],
            ['2026-10-28', 'Rabu', 'luar_kota', null, 'Jogja', 'UM Luar Kota (Jogja)', 100000],
            ['2026-10-29', 'Kamis', 'luar_kota', null, 'Jogja', 'UM Luar Kota (Jogja)', 100000],
            ['2026-10-30', 'Jumat', 'luar_kota', null, 'Jogja', 'UM Luar Kota (Jogja)', 100000],
        ];
        foreach ($umRows as [$date, $day, $zone, $cust, $city, $title, $amt]) {
            ClaimItem::create([
                'claim_id' => $claim1->id,
                'category' => 'um',
                'expense_date' => $date,
                'day_name' => $day,
                'title' => $title,
                'description' => $zone === 'jabodetabek' ? "Customer: $cust" : "Dinas luar kota tujuan $city",
                'um_zone' => $zone,
                'customer_name' => $cust,
                'destination_city' => $city,
                'base_amount' => $amt,
                'extras_amount' => 0,
                'amount' => $amt,
            ]);
        }

        $tpItem = ClaimItem::create([
            'claim_id' => $claim1->id,
            'category' => 'transport_pribadi',
            'expense_date' => '2026-10-27',
            'day_name' => 'Selasa',
            'title' => 'Biaya Transportasi Pribadi (Mobil) · Kantor Pukka → Kawasan Industri Cikarang',
            'description' => 'Odometer 45100 - 45220 (120 km)',
            'vehicle_type' => 'mobil',
            'origin' => 'Kantor Pukka',
            'destination' => 'Kawasan Industri Cikarang',
            'odo_start' => 45100,
            'odo_end' => 45220,
            'distance_km' => 120,
            'rate_per_km' => 1500,
            'km_amount' => 180000,
            'base_amount' => 180000,
            'extras_amount' => 20000,
            'amount' => 200000,
        ]);
        ClaimAttachment::create([
            'claim_item_id' => $tpItem->id,
            'slot' => 'odo_start',
            'file_path' => 'images/demo/bon-transport.png',
            'original_name' => 'odo-awal-45100.png',
            'mime_type' => 'image/png',
            'file_size' => 28246,
        ]);
        ClaimAttachment::create([
            'claim_item_id' => $tpItem->id,
            'slot' => 'odo_end',
            'file_path' => 'images/demo/bon-transport.png',
            'original_name' => 'odo-akhir-45220.png',
            'mime_type' => 'image/png',
            'file_size' => 28246,
        ]);
        $extra = ClaimItemExtra::create([
            'claim_item_id' => $tpItem->id,
            'description' => 'Parkir gedung kawasan industri',
            'amount' => 20000,
        ]);
        ClaimAttachment::create([
            'claim_item_id' => $tpItem->id,
            'claim_item_extra_id' => $extra->id,
            'slot' => 'extra_bon',
            'file_path' => 'images/demo/bon-transport.png',
            'original_name' => 'bon-parkir-cikarang.png',
            'mime_type' => 'image/png',
            'file_size' => 28246,
        ]);

        $otherItem = ClaimItem::create([
            'claim_id' => $claim1->id,
            'category' => 'other',
            'expense_date' => '2026-10-29',
            'day_name' => 'Kamis',
            'title' => 'Other · Penggantian duplikat kunci ruang sampel & perlengkapan presentasi',
            'description' => 'Penggantian duplikat kunci ruang sampel & perlengkapan presentasi',
            'base_amount' => 175000,
            'extras_amount' => 0,
            'amount' => 175000,
        ]);
        ClaimAttachment::create([
            'claim_item_id' => $otherItem->id,
            'slot' => 'bon',
            'file_path' => 'images/demo/bon-atk.png',
            'original_name' => 'bon-duplikat-kunci.png',
            'mime_type' => 'image/png',
            'file_size' => 28346,
        ]);

        ClaimHistory::create([
            'claim_id' => $claim1->id,
            'actor_id' => $andi->id,
            'actor_name' => $andi->name,
            'actor_role' => 'Karyawan',
            'from_status' => 'draft',
            'to_status' => 'submitted',
            'action' => 'Mengirim pengajuan ke Atasan',
            'note' => 'Total pengajuan: Rp755.000',
        ]);
        ClaimHistory::create([
            'claim_id' => $claim1->id,
            'actor_id' => $atasan->id,
            'actor_name' => $atasan->name,
            'actor_role' => 'Atasan',
            'from_status' => 'submitted',
            'to_status' => 'approved_atasan',
            'action' => 'Menyetujui pengajuan (ACC Atasan)',
            'note' => $claim1->review_note,
        ]);
        ClaimHistory::create([
            'claim_id' => $claim1->id,
            'actor_id' => $finance->id,
            'actor_name' => $finance->name,
            'actor_role' => 'Finance',
            'from_status' => 'approved_atasan',
            'to_status' => 'verified_finance',
            'action' => 'Memverifikasi & menyetujui pengajuan (Finance)',
            'note' => $claim1->finance_note,
        ]);

        // Generate real 1-page PDF for claim1
        if (class_exists(ApprovalPdfService::class)) {
            app(ApprovalPdfService::class)->generate($claim1);
        }

        // CLAIM 2: Submitted (Menunggu pemeriksaan Atasan Budi Santoso)
        $claim2 = Claim::create([
            'claim_number' => 'KLM-202611-0002',
            'user_id' => $andi->id,
            'supervisor_id' => $atasan->id,
            'employee_name_snapshot' => $andi->name,
            'employee_nik_snapshot' => $andi->nik,
            'division_code' => $andi->division_code,
            'division_name' => $andi->division_name,
            'title' => 'Transportasi Umum & Lembur Akhir Pekan',
            'total_amount' => 240000,
            'status' => 'submitted',
            'revision_number' => 0,
            'submitted_at' => now()->subDay(),
        ]);

        $tu = ClaimItem::create([
            'claim_id' => $claim2->id,
            'category' => 'transport_umum',
            'expense_date' => '2026-10-31',
            'day_name' => 'Sabtu',
            'title' => 'Transportasi Umum · Stasiun Gambir → Kantor Klien Sudirman',
            'description' => 'KRL & ojek online menuju lokasi meeting',
            'origin' => 'Stasiun Gambir',
            'destination' => 'Kantor Klien Sudirman',
            'base_amount' => 115000,
            'extras_amount' => 0,
            'amount' => 115000,
        ]);
        ClaimAttachment::create([
            'claim_item_id' => $tu->id,
            'slot' => 'bon',
            'file_path' => 'images/demo/bon-transport.png',
            'original_name' => 'bon-transport-umum.png',
            'mime_type' => 'image/png',
            'file_size' => 28246,
        ]);

        ClaimItem::create([
            'claim_id' => $claim2->id,
            'category' => 'lembur',
            'expense_date' => '2026-11-01',
            'day_name' => 'Minggu',
            'title' => 'Lembur · Akhir Pekan (Minggu)',
            'description' => 'Persiapan dokumen tender klien korporat',
            'is_holiday_overtime' => true,
            'overtime_basis' => 'Akhir Pekan (Minggu)',
            'base_amount' => 125000,
            'extras_amount' => 0,
            'amount' => 125000,
        ]);

        ClaimHistory::create([
            'claim_id' => $claim2->id,
            'actor_id' => $andi->id,
            'actor_name' => $andi->name,
            'actor_role' => 'Karyawan',
            'from_status' => 'draft',
            'to_status' => 'submitted',
            'action' => 'Mengirim pengajuan ke Atasan',
            'note' => 'Total pengajuan: Rp240.000',
        ]);

        // CLAIM 3: Perlu Revisi (revision_requested)
        $claim3 = Claim::create([
            'claim_number' => 'KLM-202611-0003',
            'user_id' => $andi->id,
            'supervisor_id' => $atasan->id,
            'employee_name_snapshot' => $andi->name,
            'employee_nik_snapshot' => $andi->nik,
            'division_code' => $andi->division_code,
            'division_name' => $andi->division_name,
            'title' => 'Keperluan Operasional Pertemuan Tim Teknis',
            'total_amount' => 280000,
            'status' => 'revision_requested',
            'revision_number' => 0,
            'submitted_at' => now()->subDays(4),
            'review_note' => 'Mohon cantumkan jumlah peserta rapat pada keterangan rincian serta pastikan foto bon terlihat jelas.',
        ]);

        $otherRev = ClaimItem::create([
            'claim_id' => $claim3->id,
            'category' => 'other',
            'expense_date' => '2026-10-25',
            'day_name' => 'Minggu',
            'title' => 'Other · Jamuan makan siang tim teknis',
            'description' => 'Jamuan makan siang tim teknis',
            'base_amount' => 280000,
            'extras_amount' => 0,
            'amount' => 280000,
        ]);
        ClaimAttachment::create([
            'claim_item_id' => $otherRev->id,
            'slot' => 'bon',
            'file_path' => 'images/demo/bon-konsumsi.png',
            'original_name' => 'bon-jamuan-tim.png',
            'mime_type' => 'image/png',
            'file_size' => 28933,
        ]);

        ClaimHistory::create([
            'claim_id' => $claim3->id,
            'actor_id' => $andi->id,
            'actor_name' => $andi->name,
            'actor_role' => 'Karyawan',
            'from_status' => 'draft',
            'to_status' => 'submitted',
            'action' => 'Mengirim pengajuan ke Atasan',
            'note' => 'Total pengajuan: Rp280.000',
        ]);
        ClaimHistory::create([
            'claim_id' => $claim3->id,
            'actor_id' => $atasan->id,
            'actor_name' => $atasan->name,
            'actor_role' => 'Atasan',
            'from_status' => 'submitted',
            'to_status' => 'revision_requested',
            'action' => 'Meminta revisi pengajuan',
            'note' => $claim3->review_note,
        ]);

        // CLAIM 4: Sudah ACC Atasan, Menunggu Verifikasi Finance & ELA
        $claim4 = Claim::create([
            'claim_number' => 'KLM-202611-0004',
            'user_id' => $dina->id,
            'supervisor_id' => $atasan->id,
            'employee_name_snapshot' => $dina->name,
            'employee_nik_snapshot' => $dina->nik,
            'division_code' => $dina->division_code,
            'division_name' => $dina->division_name,
            'title' => 'Pembelian Perlengkapan Presentasi & Transportasi Klien',
            'total_amount' => 195000,
            'status' => 'approved_atasan',
            'revision_number' => 0,
            'submitted_at' => now()->subDays(2),
            'approved_by' => $atasan->id,
            'approver_name_snapshot' => $atasan->name,
            'approver_division_snapshot' => $atasan->division_code,
            'approver_signature_snapshot' => 'images/demo/ttd-budi.png',
            'approved_at' => now()->subHours(10),
            'review_note' => 'Disetujui Atasan, silakan tim Finance verifikasi bukti transaksi.',
            'pdf_status' => 'pending',
        ]);

        $c4Item = ClaimItem::create([
            'claim_id' => $claim4->id,
            'category' => 'other',
            'expense_date' => '2026-11-05',
            'day_name' => 'Kamis',
            'title' => 'Other · Perlengkapan presentasi & ATK meeting klien',
            'description' => 'Cetak proposal & alat tulis presentasi klien',
            'base_amount' => 195000,
            'extras_amount' => 0,
            'amount' => 195000,
        ]);
        ClaimAttachment::create([
            'claim_item_id' => $c4Item->id,
            'slot' => 'bon',
            'file_path' => 'images/demo/bon-atk.png',
            'original_name' => 'bon-perlengkapan-presentasi.png',
            'mime_type' => 'image/png',
            'file_size' => 28346,
        ]);
        ClaimHistory::create([
            'claim_id' => $claim4->id,
            'actor_id' => $dina->id,
            'actor_name' => $dina->name,
            'actor_role' => 'Karyawan',
            'from_status' => 'draft',
            'to_status' => 'submitted',
            'action' => 'Mengirim pengajuan ke Atasan',
            'note' => 'Total pengajuan: Rp195.000',
        ]);
        ClaimHistory::create([
            'claim_id' => $claim4->id,
            'actor_id' => $atasan->id,
            'actor_name' => $atasan->name,
            'actor_role' => 'Atasan',
            'from_status' => 'submitted',
            'to_status' => 'approved_atasan',
            'action' => 'Menyetujui pengajuan (ACC Atasan)',
            'note' => $claim4->review_note,
        ]);

        if (class_exists(ApprovalPdfService::class)) {
            app(ApprovalPdfService::class)->generate($claim4);
        }

        // Initial notifications
        AppNotification::create([
            'user_id' => $finance->id,
            'claim_id' => $claim4->id,
            'title' => 'Pengajuan Siap Verifikasi Finance',
            'message' => $claim4->claim_number . ' (' . $dina->name . ') telah di-ACC Atasan dan menunggu verifikasi Finance.',
            'type' => 'info',
            'url' => route('finance.claims.show', $claim4),
        ]);
        AppNotification::create([
            'user_id' => $atasan->id,
            'claim_id' => $claim2->id,
            'title' => 'Pengajuan Baru Menunggu Pemeriksaan',
            'message' => $andi->name . ' mengirim pengajuan ' . $claim2->claim_number . ' senilai Rp240.000.',
            'type' => 'info',
            'url' => route('atasan.claims.show', $claim2),
        ]);
        AppNotification::create([
            'user_id' => $andi->id,
            'claim_id' => $claim3->id,
            'title' => 'Pengajuan Perlu Revisi',
            'message' => 'Pengajuan ' . $claim3->claim_number . ' dikembalikan untuk revisi.',
            'type' => 'warning',
            'url' => route('karyawan.claims.show', $claim3),
        ]);

        // Initial audit log entry
        UserAuditLog::create([
            'actor_id' => $pengelola->id,
            'actor_name' => $pengelola->name,
            'target_user_id' => $andi->id,
            'target_username' => $andi->username,
            'action' => 'Inisialisasi Akun Demo',
            'detail' => 'Penugasan awal Karyawan SALES-JKT ke Atasan Budi Santoso (atasan.demo).',
        ]);
    }
}
