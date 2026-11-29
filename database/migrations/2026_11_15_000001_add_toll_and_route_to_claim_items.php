<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('claim_items', function (Blueprint $table) {
            $table->decimal('distance_km', 8, 2)->nullable()->change();
            $table->decimal('toll_amount', 15, 2)->default(0)->after('km_amount');
            $table->string('route_source', 40)->nullable()->after('toll_amount');
        });
    }

    public function down(): void
    {
        Schema::table('claim_items', function (Blueprint $table) {
            $table->dropColumn(['toll_amount', 'route_source']);
            $table->unsignedInteger('distance_km')->nullable()->change();
        });
    }
};
