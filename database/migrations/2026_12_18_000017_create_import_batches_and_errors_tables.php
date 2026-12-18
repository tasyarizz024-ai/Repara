<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('imported_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->string('file_name', 180);
            $table->char('file_hash', 64)->index();
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('imported_rows')->default(0);
            $table->unsignedInteger('failed_rows')->default(0);
            $table->timestamps();

            $table->index(['organization_id', 'created_at'], 'idx_import_batches_org_created');
        });

        Schema::create('import_errors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('import_batch_id')
                ->constrained('import_batches')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->unsignedInteger('row_number');
            $table->string('sku', 60)->nullable();
            $table->string('reason', 255);
            $table->json('row_data')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['import_batch_id', 'row_number'], 'uq_import_error_batch_row');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_errors');
        Schema::dropIfExists('import_batches');
    }
};
