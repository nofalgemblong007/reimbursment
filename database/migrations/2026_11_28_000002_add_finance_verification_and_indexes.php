<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            if (!Schema::hasColumn('claims', 'verified_by')) {
                $table->foreignId('verified_by')->nullable()->after('review_note')->constrained('users')->nullOnDelete();
                $table->string('verifier_name_snapshot', 120)->nullable()->after('verified_by');
                $table->timestamp('verified_at')->nullable()->after('verifier_name_snapshot');
                $table->text('finance_note')->nullable()->after('verified_at');
            }

            $table->index('verified_by', 'claims_verified_by_idx');
            $table->index('created_at', 'claims_created_at_idx');
        });

        Schema::table('claim_attachments', function (Blueprint $table) {
            $table->index('claim_item_extra_id', 'claim_attachments_extra_idx');
        });

        // Normalize legacy 'approved' or 'disetujui_atasan' / 'dibayar' statuses
        DB::table('claims')->whereIn('status', ['approved', 'disetujui_atasan'])->update(['status' => 'approved_atasan']);
        DB::table('claims')->where('status', 'dibayar')->update(['status' => 'verified_finance']);
    }

    public function down(): void
    {
        Schema::table('claim_attachments', function (Blueprint $table) {
            $table->dropIndex('claim_attachments_extra_idx');
        });

        Schema::table('claims', function (Blueprint $table) {
            $table->dropIndex('claims_verified_by_idx');
            $table->dropIndex('claims_created_at_idx');
            if (Schema::hasColumn('claims', 'verified_by')) {
                $table->dropConstrainedForeignId('verified_by');
                $table->dropColumn(['verifier_name_snapshot', 'verified_at', 'finance_note']);
            }
        });
    }
};
