<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('holiday_date')->unique();
            $table->string('name', 150);
            $table->timestamps();
        });

        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            $table->string('claim_number', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('division_code', 30);
            $table->string('division_name', 100)->nullable();
            $table->string('title', 180);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->enum('status', [
                'draft',
                'diajukan',
                'perlu_revisi',
                'disetujui_atasan',
                'ditolak',
                'dibayar',
            ])->default('draft');
            $table->unsignedInteger('revision_number')->default(0);
            $table->timestamp('submitted_at')->nullable();

            // Approval snapshot (reset when revised & resubmitted)
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('approver_name_snapshot', 120)->nullable();
            $table->string('approver_division_snapshot', 50)->nullable();
            $table->string('approver_signature_snapshot')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('review_note')->nullable();

            // Finance payment record
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('payer_name_snapshot', 120)->nullable();
            $table->date('paid_at')->nullable();
            $table->string('payment_method', 60)->nullable();
            $table->string('payment_reference', 100)->nullable();
            $table->text('payment_note')->nullable();

            $table->timestamps();
        });

        Schema::create('claim_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained('claims')->cascadeOnDelete();
            $table->enum('category', [
                'um',
                'transport_pribadi',
                'transport_umum',
                'lembur',
                'pulsa',
                'other',
                'atk',
                'konsumsi',
            ]);
            $table->date('expense_date');
            $table->string('day_name', 25);
            $table->string('title', 200);
            $table->text('description')->nullable();

            // UM fields
            $table->enum('um_zone', ['jabodetabek', 'luar_kota', 'other'])->nullable();
            $table->string('customer_name', 150)->nullable();
            $table->string('destination_city', 120)->nullable();
            $table->text('custom_amount_reason')->nullable();

            // Transportasi Pribadi & Umum fields
            $table->enum('vehicle_type', ['mobil', 'motor'])->nullable();
            $table->string('origin', 150)->nullable();
            $table->string('destination', 150)->nullable();
            $table->unsignedInteger('odo_start')->nullable();
            $table->unsignedInteger('odo_end')->nullable();
            $table->unsignedInteger('distance_km')->nullable();
            $table->decimal('rate_per_km', 15, 2)->nullable();
            $table->decimal('km_amount', 15, 2)->nullable();

            // Lembur fields
            $table->boolean('is_holiday_overtime')->default(false);
            $table->string('overtime_basis', 120)->nullable();

            // Totals
            $table->decimal('base_amount', 15, 2)->default(0);
            $table->decimal('extras_amount', 15, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('claim_item_extras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_item_id')->constrained('claim_items')->cascadeOnDelete();
            $table->string('description', 180);
            $table->decimal('amount', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('claim_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_item_id')->constrained('claim_items')->cascadeOnDelete();
            $table->foreignId('claim_item_extra_id')->nullable()->constrained('claim_item_extras')->cascadeOnDelete();
            $table->enum('slot', ['bon', 'odo_start', 'odo_end', 'extra_bon'])->default('bon');
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 60)->default('image/png');
            $table->unsignedInteger('file_size')->default(0);
            $table->timestamps();
        });

        Schema::create('claim_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained('claims')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name', 120);
            $table->string('actor_role', 40)->nullable();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->string('action', 120);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('user_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name', 120);
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('target_username', 80);
            $table->string('action', 80);
            $table->text('detail')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_audit_logs');
        Schema::dropIfExists('claim_histories');
        Schema::dropIfExists('claim_attachments');
        Schema::dropIfExists('claim_item_extras');
        Schema::dropIfExists('claim_items');
        Schema::dropIfExists('claims');
        Schema::dropIfExists('holidays');
    }
};
