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
        Schema::create('ai_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')
                ->nullable()
                ->constrained('service_requests')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('suggested_problem_type_id')
                ->constrained('problem_types')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('final_problem_type_id')
                ->constrained('problem_types')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('corrected_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->boolean('is_accepted');
            $table->string('note', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('ai_pending_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->string('action_type', 60);
            $table->json('payload');
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->string('review_reason', 255)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE ai_pending_actions ADD CONSTRAINT chk_apa_status CHECK (status IN ('pending', 'approved', 'rejected'))");

        Schema::create('ai_eval_cases', function (Blueprint $table) {
            $table->id();
            $table->string('question', 255);
            $table->string('expected_keyword', 80);
            $table->timestamps();
        });

        Schema::create('ai_eval_runs', function (Blueprint $table) {
            $table->id();
            $table->string('prompt_version', 40);
            $table->unsignedInteger('total_cases');
            $table->unsignedInteger('passed_cases');
            $table->decimal('score_percent', 5, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_eval_runs');
        Schema::dropIfExists('ai_eval_cases');
        Schema::dropIfExists('ai_pending_actions');
        Schema::dropIfExists('ai_feedback');
    }
};
