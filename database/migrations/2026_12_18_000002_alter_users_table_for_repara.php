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
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('organization_id')
                ->nullable()
                ->after('id')
                ->constrained('organizations')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('username', 60)->nullable()->unique()->after('name');
            $table->string('password')->nullable()->change();
            $table->text('phone')->nullable()->after('password');
            $table->string('status', 30)->default('active')->after('phone');
            $table->string('deactivation_reason', 255)->nullable()->after('status');
            $table->foreignId('deactivated_by')
                ->nullable()
                ->after('deactivation_reason')
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->timestamp('deactivated_at')->nullable()->after('deactivated_by');
            $table->unsignedTinyInteger('failed_attempts')->default(0)->after('deactivated_at');
            $table->timestamp('locked_until')->nullable()->after('failed_attempts');
            $table->softDeletes();
        });

        DB::statement(
            "ALTER TABLE users ADD CONSTRAINT chk_users_status CHECK (status IN ('active', 'inactive', 'locked'))"
        );
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP CHECK chk_users_status');

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['organization_id']);
            $table->dropForeign(['deactivated_by']);
            $table->dropColumn([
                'organization_id',
                'username',
                'phone',
                'status',
                'deactivation_reason',
                'deactivated_by',
                'deactivated_at',
                'failed_attempts',
                'locked_until',
                'deleted_at',
            ]);
            $table->string('password')->nullable(false)->change();
        });
    }
};
