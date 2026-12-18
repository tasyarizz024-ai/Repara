<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_summaries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_request_id')
                ->constrained('service_requests')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->char('source_hash', 64);
            $table->mediumText('summary');
            $table->boolean('is_accurate')->nullable();
            $table->foreignId('feedback_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->timestamp('feedback_at')->nullable();
            $table->timestamps();

            $table->unique(['service_request_id', 'source_hash'], 'uq_ai_summary_request_hash');
            $table->index(['service_request_id', 'created_at'], 'idx_ai_summary_request_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_summaries');
    }
};
