<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            if (!Schema::hasColumn('claims', 'employee_signature_snapshot')) {
                $table->string('employee_signature_snapshot')->nullable()->after('employee_nik_snapshot');
            }
        });
    }

    public function down(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            if (Schema::hasColumn('claims', 'employee_signature_snapshot')) {
                $table->dropColumn('employee_signature_snapshot');
            }
        });
    }
};
