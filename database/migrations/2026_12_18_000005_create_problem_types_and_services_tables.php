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
        Schema::create('problem_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('device_categories')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('severity_level')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement(
            'ALTER TABLE problem_types ADD CONSTRAINT chk_problem_types_severity CHECK (severity_level BETWEEN 1 AND 5)'
        );

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('problem_type_id')
                ->constrained('problem_types')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->decimal('base_price', 14, 2);
            $table->unsignedSmallInteger('estimated_duration_hours')->default(24);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement(
            'ALTER TABLE services ADD CONSTRAINT chk_services_base_price CHECK (base_price >= 0)'
        );
        DB::statement(
            'ALTER TABLE services ADD CONSTRAINT chk_services_duration CHECK (estimated_duration_hours > 0)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
        Schema::dropIfExists('problem_types');
    }
};
