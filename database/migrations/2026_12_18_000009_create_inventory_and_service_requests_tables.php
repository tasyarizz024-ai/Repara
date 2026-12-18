<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spare_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('sku', 60);
            $table->string('name', 150);
            $table->string('unit', 30)->default('pcs');
            $table->integer('stock_qty')->default(0);
            $table->integer('reserved_qty')->default(0);
            $table->unsignedInteger('min_stock')->default(2);
            $table->decimal('unit_price', 14, 2);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'sku']);
        });

        DB::statement('ALTER TABLE spare_parts ADD CONSTRAINT chk_spare_parts_stock CHECK (stock_qty >= 0)');
        DB::statement('ALTER TABLE spare_parts ADD CONSTRAINT chk_spare_parts_reserved CHECK (reserved_qty >= 0)');
        DB::statement('ALTER TABLE spare_parts ADD CONSTRAINT chk_spare_parts_price CHECK (unit_price >= 0)');

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('spare_part_id')
                ->constrained('spare_parts')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->integer('qty_change');
            $table->string('movement_type', 30);
            $table->string('ref_type', 50)->nullable();
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        DB::statement(
            "ALTER TABLE stock_movements ADD CONSTRAINT chk_stock_movements_type CHECK (movement_type IN ('in', 'out', 'reserve', 'release', 'adjustment', 'return'))"
        );

        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('doc_type', 30);
            $table->char('period_ym', 6);
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['organization_id', 'doc_type', 'period_ym'], 'uq_doc_seq_org_type_ym');
        });

        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->string('doc_no', 30)->unique();
            $table->foreignId('customer_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('device_id')
                ->constrained('devices')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('problem_type_id')
                ->nullable()
                ->constrained('problem_types')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('status', 40)->default('diajukan');
            $table->text('complaint');
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'created_at'], 'idx_sr_org_status_created');
        });

        Schema::create('service_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')
                ->constrained('service_requests')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->string('item_type', 20);
            $table->foreignId('service_id')
                ->nullable()
                ->constrained('services')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('spare_part_id')
                ->nullable()
                ->constrained('spare_parts')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('description', 200);
            $table->unsignedInteger('qty')->default(1);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('subtotal', 14, 2);
            $table->timestamps();
        });

        DB::statement("ALTER TABLE service_request_items ADD CONSTRAINT chk_sri_type CHECK (item_type IN ('service', 'part'))");
        DB::statement('ALTER TABLE service_request_items ADD CONSTRAINT chk_sri_qty CHECK (qty > 0)');
        DB::statement('ALTER TABLE service_request_items ADD CONSTRAINT chk_sri_price CHECK (unit_price >= 0 AND subtotal >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('service_request_items');
        Schema::dropIfExists('service_requests');
        Schema::dropIfExists('document_sequences');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('spare_parts');
    }
};
