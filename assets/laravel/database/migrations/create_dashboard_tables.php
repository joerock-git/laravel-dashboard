<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('departments')->nullOnDelete();
            $t->string('code', 30)->nullable();
            $t->string('name');
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->string('username', 100)->nullable()->unique()->after('name');
            $t->foreignId('department_id')->nullable()->after('username')->constrained('departments')->nullOnDelete();
            $t->string('theme', 10)->nullable()->after('department_id');
        });

        Schema::table('roles', function (Blueprint $t) {
            $t->string('display_name')->nullable()->after('name');
            $t->string('description', 255)->nullable()->after('display_name');
            $t->boolean('is_system')->default(false)->after('description');
        });
        Schema::table('permissions', function (Blueprint $t) {
            $t->string('module', 50)->nullable()->after('name');
            $t->string('action', 50)->nullable()->after('module');
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('action', 60);
            $t->string('subject_type')->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->json('old_values')->nullable();
            $t->json('new_values')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('type', 60)->nullable();
            $t->string('title');
            $t->text('body')->nullable();
            $t->string('url')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });

        Schema::create('purchase_orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $t->string('title');
            $t->decimal('amount', 14, 2)->default(0);
            $t->string('status', 20)->default('draft');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('audit_logs');
        Schema::table('permissions', fn (Blueprint $t) => $t->dropColumn(['module', 'action']));
        Schema::table('roles', fn (Blueprint $t) => $t->dropColumn(['display_name', 'description', 'is_system']));
        Schema::table('users', fn (Blueprint $t) => $t->dropConstrainedForeignId('department_id'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['username', 'theme']));
        Schema::dropIfExists('departments');
    }
};
