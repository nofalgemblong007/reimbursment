<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Users: support admin role, permissions, and concurrency indexes
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('karyawan')->change();
            if (!Schema::hasColumn('users', 'permissions')) {
                $table->json('permissions')->nullable()->after('role');
            }
            $table->index(['role', 'is_active'], 'users_role_active_idx');
            $table->index('supervisor_id', 'users_supervisor_idx');
        });

        // 2. Claims: standardized statuses, PDF generation status, employee snapshot, and indexes
        Schema::table('claims', function (Blueprint $table) {
            $table->string('status', 30)->default('draft')->change();
            if (!Schema::hasColumn('claims', 'pdf_status')) {
                $table->string('pdf_status', 20)->nullable()->after('review_note');
                $table->string('pdf_path')->nullable()->after('pdf_status');
                $table->text('pdf_error')->nullable()->after('pdf_path');
                $table->timestamp('pdf_generated_at')->nullable()->after('pdf_error');
                $table->string('employee_name_snapshot', 120)->nullable()->after('supervisor_id');
                $table->string('employee_nik_snapshot', 30)->nullable()->after('employee_name_snapshot');
                $table->text('no_receipt_reason')->nullable()->after('title');
            }

            $table->index('user_id', 'claims_user_idx');
            $table->index('supervisor_id', 'claims_supervisor_idx');
            $table->index('status', 'claims_status_idx');
            $table->index(['user_id', 'status'], 'claims_user_status_idx');
            $table->index(['supervisor_id', 'status'], 'claims_supervisor_status_idx');
            $table->index('submitted_at', 'claims_submitted_at_idx');
            $table->index('approved_at', 'claims_approved_at_idx');
            $table->index('updated_at', 'claims_updated_at_idx');
        });

        // Normalize legacy status values if any exist
        DB::table('claims')->where('status', 'diajukan')->update(['status' => 'submitted']);
        DB::table('claims')->where('status', 'perlu_revisi')->update(['status' => 'revision_requested']);
        DB::table('claims')->whereIn('status', ['disetujui_atasan', 'dibayar'])->update(['status' => 'approved']);
        DB::table('claims')->where('status', 'ditolak')->update(['status' => 'rejected']);

        // 3. Claim Items: string category & indexes
        Schema::table('claim_items', function (Blueprint $table) {
            $table->string('category', 30)->change();
            $table->index(['claim_id', 'expense_date'], 'claim_items_claim_date_idx');
            $table->index('category', 'claim_items_category_idx');
        });

        // 4. Attachments & Histories indexes
        Schema::table('claim_attachments', function (Blueprint $table) {
            $table->index(['claim_item_id', 'slot'], 'claim_attachments_item_slot_idx');
        });

        Schema::table('claim_histories', function (Blueprint $table) {
            $table->index(['claim_id', 'created_at'], 'claim_histories_claim_created_idx');
        });

        // 5. App Settings / Master Categories & Rates (cached by Admin)
        if (!Schema::hasTable('app_settings')) {
            Schema::create('app_settings', function (Blueprint $table) {
                $table->id();
                $table->string('group', 40)->index();
                $table->string('key', 80)->unique();
                $table->string('label', 120);
                $table->text('value')->nullable();
                $table->string('type', 30)->default('string');
                $table->timestamps();
            });
        }

        // 6. In-App Notifications
        if (!Schema::hasTable('app_notifications')) {
            Schema::create('app_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('claim_id')->nullable()->constrained('claims')->cascadeOnDelete();
                $table->string('title', 160);
                $table->text('message');
                $table->string('type', 30)->default('info');
                $table->string('url')->nullable();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'read_at', 'created_at'], 'app_notifications_user_read_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');
        Schema::dropIfExists('app_settings');
    }
};
