<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** API keys a business creates in its panel to read its own feedback & reviews through /api/v1/business/*. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_api_keys', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_account_id')->constrained()->cascadeOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('name', 100);
            $t->string('prefix', 16);               // shown in the panel, e.g. "ar_live_8fK2"
            $t->char('token_hash', 64)->unique();   // sha256 of the full key; the key itself is never stored
            $t->timestamp('last_used_at')->nullable();
            $t->string('last_used_ip', 45)->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_api_keys');
    }
};
