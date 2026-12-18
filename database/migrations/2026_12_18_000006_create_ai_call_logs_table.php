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
        Schema::create('ai_call_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->string('feature_code', 50)->index();
            $table->string('provider', 40);
            $table->string('model', 80);
            $table->mediumText('masked_prompt');
            $table->mediumText('response_text')->nullable();
            $table->string('status', 20)->default('success');
            $table->text('error_message')->nullable();
            $table->unsignedInteger('prompt_tokens')->default(0);
            $table->unsignedInteger('completion_tokens')->default(0);
            $table->decimal('estimated_cost_usd', 12, 6)->default(0);
            $table->unsignedInteger('latency_ms')->default(0);
            $table->timestamp('created_at')->useCurrent()->index();
        });

        DB::statement(
            "ALTER TABLE ai_call_logs ADD CONSTRAINT chk_ai_call_logs_status CHECK (status IN ('success', 'failed', 'quota_exceeded'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_call_logs');
    }
};
