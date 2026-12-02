<?php

use App\Models\NotificationTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reseller changes (Dec 2026):
 *  1. Resellers are created by Admin only; first login forces a password change.
 *  2. Product-wise reseller discount (commission) per reseller.
 *  3. Customer mobile number unique across the whole system (DB-level, not only validation).
 *  4. Notification template for "your customer renewed".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reseller_users', function (Blueprint $t) {
            $t->boolean('must_change_password')->default(false)->after('password');
            $t->timestamp('credentials_sent_at')->nullable()->after('must_change_password');
        });

        Schema::create('reseller_product_discounts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reseller_id')->constrained()->cascadeOnDelete();
            $t->string('product_type', 30);            // plan | ai_package | physical_product
            $t->unsignedBigInteger('product_id');
            $t->string('discount_type', 10);           // percent | fixed (₹ per unit)
            $t->decimal('value', 10, 2);
            $t->boolean('applies_to_renewal')->default(true);
            $t->boolean('is_active')->default(true);
            $t->foreignId('updated_by')->nullable();   // admin id
            $t->timestamps();
            $t->unique(['reseller_id', 'product_type', 'product_id'], 'reseller_product_unique');
        });

        // Normalise existing numbers (+91 / spaces / leading 0) before adding the unique index.
        DB::table('users')->whereNotNull('mobile')->orderBy('id')->each(function ($u) {
            $clean = \App\Support\Mobile::normalize($u->mobile);
            if ($clean !== $u->mobile) {
                DB::table('users')->where('id', $u->id)->update(['mobile' => $clean]);
            }
        });
        $dupes = DB::table('users')->whereNotNull('mobile')->where('mobile', '!=', '')
            ->select('mobile')->groupBy('mobile')->havingRaw('COUNT(*) > 1')->pluck('mobile');
        if ($dupes->isNotEmpty()) {
            throw new RuntimeException('Cannot make users.mobile unique — duplicate numbers exist: '.$dupes->implode(', ')
                .'. Fix these customers in Admin (or set mobile = NULL on the duplicate) and run the migration again.');
        }
        DB::table('users')->where('mobile', '')->update(['mobile' => null]);
        Schema::table('users', function (Blueprint $t) {
            $t->unique('mobile', 'users_mobile_unique');
        });

        NotificationTemplate::firstOrCreate(['key' => 'reseller_customer_renewed'], [
            'audience' => 'reseller',
            'subject' => '{{customer}} renewed their Apollo Review subscription',
            'body' => "Hi {{name}},\n\nYour customer {{customer}} has paid {{amount}} to renew {{plan}} for QR \"{{campaign}}\" (order {{order}}). The subscription is now valid until {{expires_on}}.\n\nCommission on this renewal: {{commission}}.\n\nYou can see all renewals and the commission status in your partner portal.",
            'channels' => ['mail', 'database'],
            'is_active' => true,
        ]);
    }

    public function down(): void
    {
        NotificationTemplate::where('key', 'reseller_customer_renewed')->delete();
        Schema::table('users', fn (Blueprint $t) => $t->dropUnique('users_mobile_unique'));
        Schema::dropIfExists('reseller_product_discounts');
        Schema::table('reseller_users', fn (Blueprint $t) => $t->dropColumn(['must_change_password', 'credentials_sent_at']));
    }
};
