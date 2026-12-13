<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KlaimkuSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_all_four_portals_and_invalid_and_inactive_login(): void
    {
        // 1. Karyawan via NIK -> /karyawan/reimburse
        $this->post('/login', ['portal' => 'karyawan', 'identity' => 'PKK001', 'password' => 'Demo@12345'])
            ->assertRedirect('/karyawan/reimburse');
        $this->assertAuthenticated();
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        // Guest cannot access protected routes after logout
        $this->get('/karyawan/reimburse')->assertRedirect('/login');

        // 2. Atasan via username -> /atasan/pemeriksaan
        $this->post('/login', ['portal' => 'atasan', 'identity' => 'atasan.demo', 'password' => 'Demo@12345'])
            ->assertRedirect('/atasan/pemeriksaan');
        $this->post('/logout');

        // 3. Finance via username -> /finance/pemeriksaan
        $this->post('/login', ['portal' => 'finance', 'identity' => 'finance.demo', 'password' => 'Demo@12345'])
            ->assertRedirect('/finance/pemeriksaan');
        $this->get('/atasan/pemeriksaan')->assertStatus(403);
        $this->get('/admin/dashboard')->assertStatus(403);
        $this->post('/logout');

        // 4. Admin via username -> /admin/dashboard (centralized portal, cannot access Atasan or Finance)
        $this->post('/login', ['portal' => 'admin', 'identity' => 'admin.demo', 'password' => 'Demo@12345'])
            ->assertRedirect('/admin/dashboard');
        $this->get('/admin/dashboard')->assertOk();
        $this->get('/admin/pengguna')->assertOk();
        $this->get('/admin/tarif')->assertOk();
        $this->get('/admin/kategori')->assertOk();
        $this->get('/admin/aktivitas')->assertOk();
        $this->get('/admin/pengaturan')->assertOk();
        $this->get('/admin/hari-libur')->assertOk();
        $this->get('/admin/laporan')->assertOk();
        $this->get('/atasan/pemeriksaan')->assertStatus(403);
        $this->get('/finance/pemeriksaan')->assertStatus(403);
        $this->get('/manajemen-akun/dashboard')->assertStatus(404);
        $this->post('/logout');

        // Legacy portal 'pengelola' is no longer accepted
        $this->post('/login', ['portal' => 'pengelola', 'identity' => 'admin.demo', 'password' => 'Demo@12345'])
            ->assertSessionHasErrors('portal');

        // 5. Wrong password rejected
        $this->post('/login', ['portal' => 'karyawan', 'identity' => 'PKK001', 'password' => 'Salah@123'])
            ->assertSessionHasErrors('identity');
        $this->assertGuest();

        // 6. Inactive account rejected
        $this->post('/login', ['portal' => 'karyawan', 'identity' => 'PKK004', 'password' => 'Demo@12345'])
            ->assertSessionHasErrors('identity');
        $this->assertGuest();
    }

    public function test_five_categories_only_and_manual_lembur_and_two_receipts_workflow(): void
    {
        Storage::fake('public');

        $andi = User::where('nik', 'PKK001')->firstOrFail();
        $atasan = User::where('username', 'atasan.demo')->firstOrFail();

        // Rejected old category (e.g. pulsa)
        $this->actingAs($andi)->post('/karyawan/pengajuan', [
            'title' => 'Test Invalid Category',
            'submit_action' => 'draft',
            'items' => [
                ['category' => 'pulsa', 'expense_date' => '2026-11-10', 'description' => 'Pulsa', 'base_amount' => 50000],
            ],
        ])->assertSessionHasErrors('items.0.category');

        // Valid submission with 5-category items including manual Lembur and 2 receipt photos
        $bon1 = UploadedFile::fake()->image('bon-transport-umum.jpg', 600, 400);
        $bon2 = UploadedFile::fake()->image('bon-other.png', 600, 400);

        $response = $this->actingAs($andi)->post('/karyawan/pengajuan', [
            'title' => 'Pengajuan Uji 2 Bon & 5 Kategori',
            'submit_action' => 'submit',
            'employee_signature_data' => 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('images/demo/ttd-budi.png'))),
            'items' => [
                [
                    'category' => 'um',
                    'expense_date' => '2026-11-10',
                    'um_zone' => 'jabodetabek',
                    'customer_name' => 'PT Uji Karya',
                ],
                [
                    'category' => 'transport_pribadi',
                    'expense_date' => '2026-11-10',
                    'vehicle_type' => 'motor',
                    'origin' => 'Kantor',
                    'destination' => 'Bekasi',
                    'distance_km' => 20,
                ],
                [
                    'category' => 'transport_umum',
                    'expense_date' => '2026-11-10',
                    'origin' => 'Gambir',
                    'destination' => 'Sudirman',
                    'base_amount' => 45000,
                    'bon_files' => [$bon1],
                ],
                [
                    'category' => 'lembur',
                    'expense_date' => '2026-11-10',
                    'description' => 'Lembur rilis sistem',
                    'base_amount' => 135000,
                ],
                [
                    'category' => 'other',
                    'expense_date' => '2026-11-10',
                    'description' => 'Materai & jilid dokumen',
                    'base_amount' => 30000,
                    'bon_files' => [$bon2],
                ],
            ],
        ]);

        $claim = Claim::latest('id')->firstOrFail();
        $response->assertRedirect(route('karyawan.claims.show', $claim));
        $this->assertEquals('submitted', $claim->status);
        // 40000 + (20*1200=24000) + 45000 + 135000 + 30000 = 274000
        $this->assertEquals(274000.0, (float) $claim->total_amount);

        // Another supervisor cannot access
        $otherSup = User::where('username', 'budi.cabang')->firstOrFail();
        $this->actingAs($otherSup)->get(route('atasan.claims.show', $claim))->assertStatus(403);

        // Atasan requests revision
        $this->actingAs($atasan)->post(route('atasan.claims.decide', $claim), [
            'decision' => 'revise',
            'review_note' => 'Mohon lengkapi catatan lembur.',
        ])->assertRedirect(route('atasan.claims.show', $claim));

        $claim->refresh();
        $this->assertEquals('revision_requested', $claim->status);

        // Karyawan edits and resubmits
        $this->actingAs($andi)->put(route('karyawan.claims.update', $claim), [
            'title' => 'Pengajuan Uji 2 Bon & 5 Kategori (Revisi)',
            'submit_action' => 'submit',
            'items' => $claim->items->map(fn ($it) => [
                'id' => $it->id,
                'category' => $it->category,
                'expense_date' => $it->expense_date->format('Y-m-d'),
                'description' => $it->description,
                'um_zone' => $it->um_zone,
                'customer_name' => $it->customer_name,
                'vehicle_type' => $it->vehicle_type,
                'origin' => $it->origin,
                'destination' => $it->destination,
                'distance_km' => $it->distance_km,
                'base_amount' => $it->base_amount,
            ])->all(),
        ])->assertRedirect(route('karyawan.claims.show', $claim));

        $claim->refresh();
        $this->assertEquals('submitted', $claim->status);
        $this->assertEquals(1, $claim->revision_number);

        // Atasan ACCs -> status approved_atasan, PDF ready, and second ACC attempt is rejected
        $this->actingAs($atasan)->post(route('atasan.claims.decide', $claim), [
            'decision' => 'approve',
            'review_note' => 'Sudah lengkap dan sesuai.',
        ])->assertRedirect(route('atasan.claims.show', $claim));

        $claim->refresh();
        $this->assertEquals('approved_atasan', $claim->status);
        $this->assertEquals('ready', $claim->pdf_status);
        $this->assertTrue(Storage::disk('public')->exists($claim->pdf_path));

        // Double ACC attempt must be rejected
        $this->actingAs($atasan)->post(route('atasan.claims.decide', $claim), [
            'decision' => 'approve',
        ])->assertSessionHasErrors('decision');

        // Finance Portal & ELA Analysis workflow
        $finance = User::where('username', 'finance.demo')->firstOrFail();
        $this->actingAs($finance)->get('/finance/pemeriksaan')->assertOk();
        $this->actingAs($finance)->get(route('finance.ela.scanner'))->assertOk();
        $this->actingAs($finance)->get(route('finance.claims.show', $claim))->assertOk();

        // Trigger ELA on attachment
        $att = $claim->items()->with('attachments')->get()->pluck('attachments')->flatten()->firstOrFail();
        $elaRes = $this->actingAs($finance)->postJson(route('finance.ela.analyze', $att));
        $elaRes->assertOk()->assertJson(['ok' => true, 'attachment_id' => $att->id]);
        $this->assertStringContainsString('alat bantu informasi pendukung', $elaRes->json('disclaimer'));

        $this->actingAs($finance)->get(route('finance.ela.image', $att))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');

        // Finance revise without note must fail validation
        $this->actingAs($finance)->post(route('finance.claims.decide', $claim), [
            'decision' => 'revise',
            'finance_note' => '',
        ])->assertSessionHasErrors('finance_note');

        // Finance verifies claim -> verified_finance & double verify rejected
        $this->actingAs($finance)->post(route('finance.claims.decide', $claim), [
            'decision' => 'verify',
            'confirm_verify' => '1',
            'finance_note' => 'Bukti bon & ELA terverifikasi.',
        ])->assertRedirect(route('finance.claims.show', $claim));

        $claim->refresh();
        $this->assertEquals('verified_finance', $claim->status);
        $this->assertEquals('ready', $claim->pdf_status);

        $this->actingAs($finance)->post(route('finance.claims.decide', $claim), [
            'decision' => 'verify',
        ])->assertSessionHasErrors('decision');

        // Download PDF works
        $this->actingAs($andi)->get(route('documents.download', $claim))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_ela_detects_compression_difference_on_modified_jpeg(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        // Create an authentic baseline JPEG (compressed at Q75)
        $orig = imagecreatetruecolor(200, 120);
        $bg = imagecolorallocate($orig, 245, 245, 245);
        $ink = imagecolorallocate($orig, 25, 45, 90);
        imagefill($orig, 0, 0, $bg);
        imagestring($orig, 5, 20, 40, 'TOTAL Rp 100.000', $ink);

        $origPath = Storage::disk('public')->path('receipts/test-orig.jpg');
        @mkdir(dirname($origPath), 0777, true);
        imagejpeg($orig, $origPath, 75);
        imagedestroy($orig);

        // Create a modified version (re-opened from Q75 and patched with a sharp Q99 edit, simulating tampering)
        $tampered = imagecreatefromjpeg($origPath);
        $white = imagecolorallocate($tampered, 255, 255, 255);
        $red = imagecolorallocate($tampered, 220, 20, 20);
        imagefilledrectangle($tampered, 75, 35, 185, 65, $white);
        imagestring($tampered, 5, 80, 42, 'Rp 950.000', $red);

        $tamperedPath = Storage::disk('public')->path('receipts/test-tampered.jpg');
        imagejpeg($tampered, $tamperedPath, 99);
        imagedestroy($tampered);

        $ela = app(\App\Services\ElaAnalysisService::class);

        $attOrig = new \App\Models\ClaimAttachment(['file_path' => 'receipts/test-orig.jpg']);
        $attOrig->id = 9001;
        $resOrig = $ela->analyze($attOrig, 92, 18);

        $attTampered = new \App\Models\ClaimAttachment(['file_path' => 'receipts/test-tampered.jpg']);
        $attTampered->id = 9002;
        $resTampered = $ela->analyze($attTampered, 92, 18);

        $this->assertTrue(Storage::disk('local')->exists($resOrig['cache_path']));
        $this->assertTrue(Storage::disk('local')->exists($resTampered['cache_path']));
        $this->assertNotEquals($resOrig['mean_diff'], $resTampered['mean_diff']);
    }

    public function test_no_n_plus_one_queries_on_main_dashboards(): void
    {
        $andi = User::where('nik', 'PKK001')->firstOrFail();
        $atasan = User::where('username', 'atasan.demo')->firstOrFail();
        $finance = User::where('username', 'finance.demo')->firstOrFail();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($andi)->get('/karyawan/reimburse')->assertOk();
        $karyawanQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($atasan)->get('/atasan/pemeriksaan')->assertOk();
        $atasanQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($finance)->get('/finance/pemeriksaan')->assertOk();
        $financeQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThan(15, $karyawanQueries, "Terlalu banyak query pada dashboard Karyawan: $karyawanQueries");
        $this->assertLessThan(15, $atasanQueries, "Terlalu banyak query pada dashboard Atasan: $atasanQueries");
        $this->assertLessThan(15, $financeQueries, "Terlalu banyak query pada dashboard Finance: $financeQueries");
    }

    public function test_security_headers_and_login_rate_limiting_and_fake_image_rejected(): void
    {
        $andi = User::where('nik', 'PKK001')->firstOrFail();

        // 1. Security headers on login & authenticated pages
        $loginRes = $this->get('/login');
        $loginRes->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("frame-ancestors 'self'", (string) $loginRes->headers->get('Content-Security-Policy'));

        $authRes = $this->actingAs($andi)->get('/karyawan/reimburse');
        $authRes->assertOk();
        $this->assertStringContainsString('no-store', (string) $authRes->headers->get('Cache-Control'));
        $this->post('/logout');

        // 2. Brute-force protection: 5 failed attempts lock out the 6th attempt
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['identity' => 'PKK001', 'password' => 'WrongPass!' . $i])
                ->assertSessionHasErrors('identity');
        }
        $lockedRes = $this->post('/login', ['identity' => 'PKK001', 'password' => 'Demo@12345']);
        $lockedRes->assertSessionHasErrors('identity');
        $this->assertGuest();

        // 3. Disguised non-image file (e.g. PHP payload renamed to .jpg) must be rejected
        $fakePhpImage = UploadedFile::fake()->createWithContent('payload.jpg', '<?php echo "hacked"; ?>');
        $this->actingAs($andi)->post('/karyawan/pengajuan', [
            'title' => 'Uji File Berbahaya',
            'submit_action' => 'submit',
            'items' => [
                [
                    'category' => 'other',
                    'expense_date' => '2026-11-10',
                    'description' => 'Test payload',
                    'base_amount' => 10000,
                    'bon_files' => [$fakePhpImage],
                ],
            ],
        ])->assertSessionHasErrors('photo');
    }

    public function test_google_maps_distance_endpoint(): void
    {
        $andi = User::where('nik', 'PKK001')->firstOrFail();

        // Without API key -> 422 with clear message
        config(['klaimku.google_maps.api_key' => '']);
        $this->actingAs($andi)->postJson(route('karyawan.maps.distance'), [
            'origin' => 'Jakarta',
            'destination' => 'Cikarang',
            'vehicle_type' => 'mobil',
        ])->assertStatus(422)->assertJson(['ok' => false, 'missing_key' => true]);

        // With API key & mocked Google Maps response -> 200 with distance_km
        config(['klaimku.google_maps.api_key' => 'test-gmaps-key']);
        \Illuminate\Support\Facades\Http::fake([
            'maps.googleapis.com/*' => \Illuminate\Support\Facades\Http::response([
                'status' => 'OK',
                'origin_addresses' => ['Jakarta, Indonesia'],
                'destination_addresses' => ['Cikarang, Bekasi, Indonesia'],
                'rows' => [[
                    'elements' => [[
                        'status' => 'OK',
                        'distance' => ['text' => '24,5 km', 'value' => 24500],
                        'duration' => ['text' => '45 mnt', 'value' => 2700],
                    ]],
                ]],
            ], 200),
        ]);

        $this->actingAs($andi)->postJson(route('karyawan.maps.distance'), [
            'origin' => 'Jakarta',
            'destination' => 'Cikarang',
            'vehicle_type' => 'mobil',
        ])->assertOk()->assertJson([
            'ok' => true,
            'distance_km' => 24.5,
        ]);
    }

    public function test_admin_division_code_rules_and_permanent_delete_user(): void
    {
        $admin = User::where('username', 'admin.demo')->firstOrFail();

        // 1. Atasan requires division_code
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'username' => 'atasan.new',
            'name' => 'Atasan Baru',
            'role' => 'atasan',
            'division_code' => '',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
            'is_active' => 1,
        ])->assertSessionHasErrors('division_code');

        // Create Atasan with division_code MKT-SBY
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'username' => 'atasan.mkt',
            'name' => 'Atasan Marketing',
            'role' => 'atasan',
            'division_code' => 'MKT-SBY',
            'division_name' => 'Marketing Surabaya',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
            'is_active' => 1,
        ])->assertRedirect(route('admin.users.index'));

        $atasanMkt = User::where('username', 'atasan.mkt')->firstOrFail();
        $this->assertSame('MKT-SBY', $atasanMkt->division_code);

        // 2. Karyawan created WITHOUT division_code automatically inherits from Atasan
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'username' => 'karyawan.mkt',
            'nik' => 'PKK999',
            'name' => 'Karyawan Permanent Delete Test',
            'role' => 'karyawan',
            'supervisor_id' => $atasanMkt->id,
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
            'is_active' => 1,
        ])->assertRedirect(route('admin.users.index'));

        $karyawanMkt = User::where('username', 'karyawan.mkt')->firstOrFail();
        $this->assertSame('MKT-SBY', $karyawanMkt->division_code);
        $this->assertSame('Marketing Surabaya', $karyawanMkt->division_name);

        // 3. Cannot delete Atasan who still has subordinates
        $this->actingAs($admin)->delete(route('admin.users.destroy', $atasanMkt))
            ->assertSessionHasErrors('user');

        // 4. Permanently delete karyawanMkt
        $this->actingAs($admin)->delete(route('admin.users.destroy', $karyawanMkt))
            ->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $karyawanMkt->id]);

        // 5. Permanently deleted user cannot login (logout Admin first)
        $this->post('/logout');
        $this->assertGuest();

        $this->post('/login', [
            'portal' => 'karyawan',
            'identity' => 'PKK999',
            'password' => 'Password@123',
        ])->assertSessionHasErrors('identity');
        $this->assertGuest();
    }

    public function test_admin_rates_settings_claim_adjustment_and_audit_logs(): void
    {
        $admin = User::where('username', 'admin.demo')->firstOrFail();

        // 1. Update rates & settings
        $this->actingAs($admin)->put(route('admin.rates.update'), [
            'um_jabodetabek' => 45000,
            'um_luar_kota' => 110000,
            'mobil_per_km' => 1800,
            'motor_per_km' => 1300,
        ])->assertRedirect();

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'company_name' => 'PT Pukka Indonusa',
            'max_upload_mb' => 10,
            'max_items_per_claim' => 25,
            'require_receipt_note' => 1,
        ])->assertRedirect();

        // 2. View and adjust an existing claim across divisions
        $claim = Claim::with('items')->where('status', '!=', 'draft')->firstOrFail();
        $firstItem = $claim->items->firstOrFail();

        $this->actingAs($admin)->get(route('admin.claims.show', $claim))->assertOk();
        $this->actingAs($admin)->put(route('admin.claims.update', $claim), [
            'title' => $claim->title . ' (Disesuaikan Admin)',
            'status' => $claim->status,
            'items' => [
                ['id' => $firstItem->id, 'amount' => 75000],
            ],
        ])->assertRedirect(route('admin.claims.show', $claim));

        $firstItem->refresh();
        $this->assertEquals(75000.0, (float) $firstItem->amount);

        // 3. Audit log page displays config & claim adjustment logs and supports filtering
        $this->actingAs($admin)->get(route('admin.audit.index'))
            ->assertOk()
            ->assertSee('Ubah Tarif Sistem')
            ->assertSee('Ubah Pengaturan Sistem')
            ->assertSee('Penyesuaian Klaim oleh Admin');

        $this->actingAs($admin)->get(route('admin.audit.index', ['module' => 'config', 'q' => 'Tarif']))
            ->assertOk()
            ->assertSee('Ubah Tarif Sistem');

        // 4. Categories, holidays, toggle-active, edit, reset-password, and permanent delete for Finance & Admin roles
        $this->actingAs($admin)->put(route('admin.categories.update'), [
            'categories' => [
                'um' => ['name' => 'UM (Uang Makan)', 'description' => 'Uang makan dinas', 'active' => 1],
            ],
        ])->assertRedirect();

        // Duplicate holiday date must fail validation cleanly (no 500)
        $this->actingAs($admin)->post(route('admin.holidays.store'), [
            'holiday_date' => '2026-12-25',
            'name' => 'Hari Raya Natal',
        ])->assertSessionHasErrors('holiday_date');

        // New holiday date succeeds and can be deleted
        $this->actingAs($admin)->post(route('admin.holidays.store'), [
            'holiday_date' => '2026-12-31',
            'name' => 'Cuti Bersama Akhir Tahun',
        ])->assertRedirect();

        $holiday = \App\Models\Holiday::whereDate('holiday_date', '2026-12-31')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.holidays.destroy', $holiday))->assertRedirect();

        // Create, edit, reset password, toggle active, and permanently delete a Finance account
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'username' => 'finance.temp',
            'name' => 'Finance Sementara',
            'role' => 'finance',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
            'is_active' => 1,
        ])->assertRedirect(route('admin.users.index'));

        $tempFin = User::where('username', 'finance.temp')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.users.edit', $tempFin))->assertOk();
        $this->actingAs($admin)->put(route('admin.users.update', $tempFin), [
            'username' => 'finance.temp',
            'name' => 'Finance Sementara Updated',
            'role' => 'finance',
            'is_active' => 1,
        ])->assertRedirect(route('admin.users.index'));

        $this->actingAs($admin)->patch(route('admin.users.toggle-active', $tempFin))->assertRedirect();
        $this->assertFalse($tempFin->fresh()->is_active);

        $this->actingAs($admin)->post(route('admin.users.reset-password', $tempFin), [
            'new_password' => 'NewPass@123',
            'new_password_confirmation' => 'NewPass@123',
        ])->assertRedirect();

        $this->actingAs($admin)->delete(route('admin.users.destroy', $tempFin))->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $tempFin->id]);
    }
}
