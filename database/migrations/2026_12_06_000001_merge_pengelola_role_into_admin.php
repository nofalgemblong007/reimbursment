<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Merge any legacy 'pengelola' accounts into 'admin'
        DB::table('users')
            ->where('role', 'pengelola')
            ->update([
                'role' => 'admin',
                'permissions' => json_encode([
                    'manage_accounts',
                    'manage_categories',
                    'manage_rates',
                    'view_reports',
                    'manage_settings',
                    'manage_holidays',
                    'view_audit_logs',
                    'manage_claims',
                ]),
            ]);

        Schema::table('user_audit_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('user_audit_logs', 'module')) {
                $table->string('module', 30)->default('user')->after('actor_name')->index('audit_module_idx');
            }
            if (!Schema::hasColumn('user_audit_logs', 'actor_role')) {
                $table->string('actor_role', 30)->nullable()->after('actor_name');
            }
            if (!Schema::hasColumn('user_audit_logs', 'ip_address')) {
                $table->string('ip_address', 45)->nullable()->after('detail');
            }
        });
    }

    public function down(): void
    {
        Schema::table('user_audit_logs', function (Blueprint $table) {
            if (Schema::hasColumn('user_audit_logs', 'module')) {
                $table->dropIndex('audit_module_idx');
                $table->dropColumn('module');
            }
            if (Schema::hasColumn('user_audit_logs', 'actor_role')) {
                $table->dropColumn('actor_role');
            }
            if (Schema::hasColumn('user_audit_logs', 'ip_address')) {
                $table->dropColumn('ip_address');
            }
        });
    }
};
