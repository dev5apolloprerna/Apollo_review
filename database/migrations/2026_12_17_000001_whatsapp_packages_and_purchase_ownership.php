<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * 1. WhatsApp message packages (sold by Admin), purchases (each one is a balance with its own expiry) and the ledger.
 * 2. whatsapp_messages: which purchase paid for the message and whether its credit is reserved, used or released.
 * 3. orders.purchaser_id: who bought (business account or reseller). business_account_id stays the beneficiary.
 * 4. order_items.term_starts_at / term_ends_at: the period each subscription purchase paid for, so a reseller's and
 *    a customer's purchases stay separate although both extend the same QR subscription.
 * 5. reseller_users: Terms & Conditions acceptance, same columns as users.
 *
 * Safe to run again, and safe after database/sql/upgrade_2026_12_17_whatsapp_packages.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('whatsapp_packages')) {
            Schema::create('whatsapp_packages', function (Blueprint $t) {
                $t->id();
                $t->string('name', 120);
                $t->text('description')->nullable();
                $t->unsignedInteger('messages');
                $t->unsignedBigInteger('price'); // paise, GST-inclusive
                $t->unsignedInteger('validity_days');
                $t->boolean('is_active')->default(true);
                $t->boolean('reseller_eligible')->default(true);
                $t->unsignedInteger('sort_order')->default(0);
                $t->timestamps();
                $t->index(['is_active', 'sort_order'], 'wa_packages_active_index');
            });
            // Samples: switched off and without a price. Set a price, then activate.
            foreach ([['Starter', 1000], ['Growth', 2500], ['Professional', 5000], ['Enterprise', 10000]] as $i => [$name, $messages]) {
                DB::table('whatsapp_packages')->insert(['name' => $name, 'messages' => $messages, 'price' => 0,
                    'validity_days' => 365, 'is_active' => false, 'sort_order' => $i + 1, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        if (! Schema::hasTable('whatsapp_package_purchases')) {
            Schema::create('whatsapp_package_purchases', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('business_account_id'); // beneficiary: only this business can use the messages
                $t->unsignedBigInteger('whatsapp_package_id');
                $t->unsignedBigInteger('order_id');
                $t->unsignedBigInteger('order_item_id');
                $t->unsignedBigInteger('payment_id')->nullable(); // empty for reseller wallet purchases
                $t->string('purchaser_type', 10); // customer, reseller
                $t->unsignedBigInteger('purchaser_id'); // business account id or reseller id
                $t->unsignedBigInteger('reseller_id')->nullable(); // set only when a reseller bought it
                $t->string('package_name', 120);
                $t->unsignedInteger('messages_total');
                $t->unsignedInteger('messages_used')->default(0);
                $t->unsignedInteger('messages_reserved')->default(0); // being sent right now
                $t->unsignedBigInteger('amount_paid')->default(0); // paise
                $t->string('status', 10)->default('active'); // active, revoked (refunded)
                $t->timestamp('starts_at')->nullable();
                $t->timestamp('expires_at')->nullable();
                $t->timestamps();
                $t->unique('order_item_id', 'wa_purchases_order_item_unique'); // one paid item can never add credits twice
                $t->index(['business_account_id', 'status', 'expires_at'], 'wa_purchases_account_index');
                $t->index(['purchaser_type', 'purchaser_id'], 'wa_purchases_purchaser_index');
            });
        }

        if (! Schema::hasTable('whatsapp_credit_transactions')) {
            Schema::create('whatsapp_credit_transactions', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('business_account_id');
                $t->unsignedBigInteger('whatsapp_package_purchase_id');
                $t->unsignedBigInteger('whatsapp_message_id')->nullable(); // kept even if the message is deleted later
                $t->string('type', 10); // purchase, usage, return, refund
                $t->integer('credits'); // +1000, -1, +1
                $t->unsignedInteger('balance_after'); // messages left in this purchase
                $t->string('dedupe_key', 60);
                $t->string('note', 190)->nullable();
                $t->timestamp('created_at')->nullable();
                $t->unique('dedupe_key', 'wa_credit_tx_dedupe_unique'); // a message can never be charged twice
                $t->index(['business_account_id', 'id'], 'wa_credit_tx_account_index');
                $t->index('whatsapp_message_id', 'wa_credit_tx_message_index');
            });
        }

        $this->columns('whatsapp_messages', [
            'whatsapp_package_purchase_id' => fn (Blueprint $t) => $t->unsignedBigInteger('whatsapp_package_purchase_id')->nullable(),
            'credit_status' => fn (Blueprint $t) => $t->string('credit_status', 10)->nullable(), // reserved, used, released; empty = sent before packages existed
        ]);
        $this->columns('orders', ['purchaser_id' => fn (Blueprint $t) => $t->unsignedBigInteger('purchaser_id')->nullable()]);
        $this->columns('order_items', [
            'term_starts_at' => fn (Blueprint $t) => $t->timestamp('term_starts_at')->nullable(),
            'term_ends_at' => fn (Blueprint $t) => $t->timestamp('term_ends_at')->nullable(),
        ]);
        $this->columns('reseller_users', [
            'terms_accepted_at' => fn (Blueprint $t) => $t->timestamp('terms_accepted_at')->nullable(),
            'terms_accepted_ip' => fn (Blueprint $t) => $t->string('terms_accepted_ip', 45)->nullable(),
            'terms_accepted_user_agent' => fn (Blueprint $t) => $t->string('terms_accepted_user_agent', 500)->nullable(),
        ]);

        DB::table('orders')->whereNull('purchaser_id')->where('purchaser_type', 'reseller')->update(['purchaser_id' => DB::raw('reseller_id')]);
        DB::table('orders')->whereNull('purchaser_id')->where('purchaser_type', 'customer')->update(['purchaser_id' => DB::raw('business_account_id')]);

        // Resellers who already accepted on their first login keep that record and are not asked again.
        DB::table('policy_acceptances')->where('user_type', 'reseller')->orderBy('accepted_at')->orderBy('id')->get()->unique('user_id')->each(
            fn ($a) => DB::table('reseller_users')->where('id', $a->user_id)->whereNull('terms_accepted_at')->update([
                'terms_accepted_at' => $a->accepted_at, 'terms_accepted_ip' => $a->ip, 'terms_accepted_user_agent' => $a->user_agent ?? null,
            ]));

        if (! DB::table('tax_categories')->where('code', 'whatsapp_messages')->exists()) {
            DB::table('tax_categories')->insert(['code' => 'whatsapp_messages', 'name' => 'WhatsApp message package (SAC to be confirmed by CA)', 'hsn_sac' => '998314',
                'gst_rate' => '18.00', 'is_inclusive' => true, 'effective_from' => '2026-04-01', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        if (! DB::table('notification_templates')->where('key', 'whatsapp_package_purchased')->exists()) {
            DB::table('notification_templates')->insert(['key' => 'whatsapp_package_purchased', 'audience' => 'customer', 'subject' => 'Your WhatsApp message package is active',
                'body' => "Hi {{name}},\n\nWe received your payment of {{amount}} for order {{order}}. Your WhatsApp messages are ready to use.",
                'channels' => json_encode(['mail', 'database']), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        // Replaced by message packages.
        DB::table('settings')->where('key', 'whatsapp.monthly_limit')->delete();

        $this->foreignKeys();
    }

    private function columns(string $table, array $columns): void
    {
        foreach ($columns as $name => $add) {
            if (! Schema::hasColumn($table, $name)) {
                Schema::table($table, $add);
            }
        }
    }

    /**
     * Some servers refuse foreign keys because of how the older tables were imported (see the WhatsApp migration of
     * 16 Dec). The app enforces the same rules itself, so a refused key is logged and does not stop the upgrade.
     */
    private function foreignKeys(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        $keys = [
            ['whatsapp_package_purchases', 'business_account_id', 'business_accounts', 'wa_purchases_account_fk'],
            ['whatsapp_package_purchases', 'whatsapp_package_id', 'whatsapp_packages', 'wa_purchases_package_fk'],
            ['whatsapp_package_purchases', 'order_id', 'orders', 'wa_purchases_order_fk'],
            ['whatsapp_package_purchases', 'order_item_id', 'order_items', 'wa_purchases_item_fk'],
            ['whatsapp_package_purchases', 'payment_id', 'payments', 'wa_purchases_payment_fk'],
            ['whatsapp_package_purchases', 'reseller_id', 'resellers', 'wa_purchases_reseller_fk'],
            ['whatsapp_credit_transactions', 'business_account_id', 'business_accounts', 'wa_credit_tx_account_fk'],
            ['whatsapp_credit_transactions', 'whatsapp_package_purchase_id', 'whatsapp_package_purchases', 'wa_credit_tx_purchase_fk'],
            ['whatsapp_messages', 'whatsapp_package_purchase_id', 'whatsapp_package_purchases', 'wa_messages_purchase_fk'],
        ];
        foreach ($keys as [$table, $column, $on, $name]) {
            $exists = DB::table('information_schema.TABLE_CONSTRAINTS')->where('TABLE_SCHEMA', DB::getDatabaseName())->where('CONSTRAINT_NAME', $name)->exists();
            if ($exists) {
                continue;
            }
            try {
                Schema::table($table, fn (Blueprint $t) => $t->foreign($column, $name)->references('id')->on($on));
            } catch (\Illuminate\Database\QueryException $e) {
                Log::warning("Foreign key {$name} was not added", ['error' => $e->getMessage()]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('whatsapp_messages', 'whatsapp_package_purchase_id')) {
            try {
                Schema::table('whatsapp_messages', fn (Blueprint $t) => $t->dropForeign('wa_messages_purchase_fk'));
            } catch (\Throwable) {
                // the key was never added on this server
            }
            Schema::table('whatsapp_messages', fn (Blueprint $t) => $t->dropColumn(['whatsapp_package_purchase_id', 'credit_status']));
        }
        Schema::dropIfExists('whatsapp_credit_transactions');
        Schema::dropIfExists('whatsapp_package_purchases');
        Schema::dropIfExists('whatsapp_packages');
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('purchaser_id'));
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn(['term_starts_at', 'term_ends_at']));
        Schema::table('reseller_users', fn (Blueprint $t) => $t->dropColumn(['terms_accepted_at', 'terms_accepted_ip', 'terms_accepted_user_agent']));
        DB::table('tax_categories')->where('code', 'whatsapp_messages')->delete();
        DB::table('notification_templates')->where('key', 'whatsapp_package_purchased')->delete();
    }
};
