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
        Schema::create('ai_user_quotas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->date('quota_date');
            $table->unsignedInteger('daily_limit');
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'quota_date'], 'uq_ai_quota_user_date');
        });

        DB::statement('ALTER TABLE ai_user_quotas ADD CONSTRAINT chk_ai_user_quotas_limit CHECK (daily_limit >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_user_quotas');
    }
};
