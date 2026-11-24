<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('group', 60)->index();
            $t->string('key', 120)->unique();
            $t->json('value')->nullable();
            $t->string('type', 20)->default('string'); // string,int,money,bool,json,decimal
            $t->boolean('is_restricted')->default(false); // statutory/accounting settings need tax.settings permission
            $t->boolean('is_encrypted')->default(false);
            $t->string('label')->nullable();
            $t->timestamps();
        });

        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80)->unique();
            $t->string('label');
            $t->boolean('is_super')->default(false);
            $t->timestamps();
        });
        Schema::create('permissions', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80)->unique();
            $t->timestamps();
        });
        Schema::create('permission_role', function (Blueprint $t) {
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $t->primary(['role_id', 'permission_id']);
        });

        Schema::create('admins', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->foreignId('role_id')->constrained();
            $t->text('two_factor_secret')->nullable();
            $t->timestamp('two_factor_confirmed_at')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamp('last_login_at')->nullable();
            $t->string('last_login_ip', 45)->nullable();
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('business_accounts', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('status', 20)->default('active'); // active, suspended, deletion_requested, deleted
            $t->timestamp('onboarded_at')->nullable();
            $t->boolean('trial_used')->default(false);
            $t->boolean('reseller_access_allowed')->default(true);
            $t->text('admin_notes')->nullable();
            $t->timestamp('deletion_requested_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_account_id')->constrained();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('mobile', 20)->nullable()->index();
            $t->string('role', 20)->default('owner'); // owner, staff
            $t->timestamp('email_verified_at')->nullable();
            $t->timestamp('mobile_verified_at')->nullable();
            $t->string('password')->nullable(); // null until a reseller-invited customer activates
            $t->string('activation_token', 100)->nullable()->unique();
            $t->timestamp('activation_expires_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });

        foreach (['password_reset_tokens', 'reseller_password_reset_tokens', 'admin_password_reset_tokens'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->string('email')->primary();
                $t->string('token');
                $t->timestamp('created_at')->nullable();
            });
        }

        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->string('actor_type', 20)->nullable(); // admin, reseller, customer, system
            $t->unsignedBigInteger('actor_id')->nullable();
            $t->string('action', 100)->index();
            $t->nullableMorphs('subject');
            $t->json('before')->nullable();
            $t->json('after')->nullable();
            $t->text('reason')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
        });

        // Laravel infrastructure
        Schema::create('cache', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->mediumText('value');
            $t->integer('expiration');
        });
        Schema::create('cache_locks', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->string('owner');
            $t->integer('expiration');
        });
        Schema::create('jobs', function (Blueprint $t) {
            $t->id();
            $t->string('queue')->index();
            $t->longText('payload');
            $t->unsignedTinyInteger('attempts');
            $t->unsignedInteger('reserved_at')->nullable();
            $t->unsignedInteger('available_at');
            $t->unsignedInteger('created_at');
        });
        Schema::create('failed_jobs', function (Blueprint $t) {
            $t->id();
            $t->string('uuid')->unique();
            $t->text('connection');
            $t->text('queue');
            $t->longText('payload');
            $t->longText('exception');
            $t->timestamp('failed_at')->useCurrent();
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['notifications', 'failed_jobs', 'jobs', 'cache_locks', 'cache', 'audit_logs', 'sessions',
            'admin_password_reset_tokens', 'reseller_password_reset_tokens', 'password_reset_tokens', 'users',
            'business_accounts', 'admins', 'permission_role', 'permissions', 'roles', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
