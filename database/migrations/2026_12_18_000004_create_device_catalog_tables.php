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
        Schema::create('device_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('device_categories')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 120)->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('device_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('device_categories')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('brand_id')
                ->constrained('brands')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('name', 120);
            $table->string('model_code', 80)->nullable();
            $table->unsignedSmallInteger('release_year')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['brand_id', 'name']);
        });

        DB::statement(
            'ALTER TABLE device_models ADD CONSTRAINT chk_device_models_release_year CHECK (release_year IS NULL OR (release_year BETWEEN 1990 AND 2100))'
        );

        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('model_id')
                ->constrained('device_models')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('serial_number', 120)->nullable();
            $table->text('imei_encrypted')->nullable();
            $table->char('imei_hash', 64)->nullable()->index();
            $table->string('nickname', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
        Schema::dropIfExists('device_models');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('device_categories');
    }
};
