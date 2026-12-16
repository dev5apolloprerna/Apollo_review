<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Clients a business registers for a WhatsApp review request, and every message sent to them.
 * Safe to run again after a failed attempt. No database foreign keys: some servers refuse them because of how the
 * older tables were imported. The app removes related rows itself (WhatsappClient, BusinessDeletionService).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Left over from an attempt that stopped halfway: rebuild it, unless it already holds clients.
        if (Schema::hasTable('whatsapp_clients') && ! Schema::hasTable('whatsapp_messages') && ! DB::table('whatsapp_clients')->exists()) {
            Schema::drop('whatsapp_clients');
        }

        if (! Schema::hasTable('whatsapp_clients')) {
            Schema::create('whatsapp_clients', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_account_id');
                $table->string('name', 60);
                $table->string('mobile', 10);
                $table->timestamp('consent_at')->nullable();
                $table->timestamp('opted_out_at')->nullable();
                $table->timestamps();
                $table->unique(['business_account_id', 'mobile'], 'wa_clients_account_mobile_unique');
                $table->index('mobile', 'wa_clients_mobile_index');
            });
        }

        if (! Schema::hasTable('whatsapp_messages')) {
            Schema::create('whatsapp_messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_account_id');
                $table->unsignedBigInteger('whatsapp_client_id');
                $table->unsignedBigInteger('business_profile_id');
                $table->unsignedBigInteger('review_campaign_id')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('token', 16); // public part of the link: /w/<token>
                $table->string('review_type', 10); // ai, direct
                $table->string('status', 12)->default('queued'); // queued, sent, delivered, read, failed
                $table->string('wa_message_id', 191)->nullable();
                $table->string('error_code', 20)->nullable();
                $table->string('error', 500)->nullable();
                $table->timestamp('opened_at')->nullable();
                $table->timestamps();
                $table->unique('token', 'wa_messages_token_unique');
                $table->index('wa_message_id', 'wa_messages_wa_id_index');
                $table->index('whatsapp_client_id', 'wa_messages_client_index');
                $table->index('business_profile_id', 'wa_messages_profile_index');
                $table->index(['business_account_id', 'created_at'], 'wa_messages_account_created_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
        Schema::dropIfExists('whatsapp_clients');
    }
};
