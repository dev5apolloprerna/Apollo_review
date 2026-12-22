<?php

namespace Tests\Feature;

use App\Models\BillingProfile;
use App\Models\Invoice;
use App\Services\Billing\CheckoutService;
use App\Services\Billing\InvoiceService;
use App\View\Navigation;
use Tests\TestCase;

/** 21 Dec 2026, second request: one Subscription Management menu, Business Profiles in Customer Management, no QR Campaign menu, GSTIN only when given, WhatsApp Clients list only. */
class Updates20261221bTest extends TestCase
{
    private function tabs(string $hub): array
    {
        return collect(Navigation::visibleHubTabs($hub))->pluck(0)->all();
    }

    public function test_every_subscription_type_is_under_subscription_management_only(): void
    {
        $this->actingAsAdmin();
        $sidebar = collect(Navigation::for('admin'))->flatten(1)->pluck(0)->all();
        $this->assertSame(1, collect($sidebar)->filter(fn ($l) => str_contains(strtolower($l), 'subscription'))->count(), implode(', ', $sidebar));
        $tabs = $this->tabs('subscriptions');
        foreach (['Customer Subscriptions', 'Subscription Plans', 'Free Trial & Renewals', 'Free Subscriptions', 'Extensions', 'WhatsApp Packages', 'WhatsApp Subscriptions'] as $t) {
            $this->assertContains($t, $tabs);
        }
        $this->assertNotContains('Customer Subscriptions', $this->tabs('billing'));
        $this->get(route('admin.subscriptions.index'))->assertOk()->assertSee('Subscription Management')
            ->assertSee('Free trial')->assertSee('Free (complimentary)')->assertSee('Paid (online)')->assertSee('Paid from reseller wallet');
    }

    public function test_subscription_type_buttons_filter_the_list(): void
    {
        $trial = $this->customer(['is_trial' => true, 'status' => 'trial', 'source' => 'trial']);
        $paid = $this->customer(['ai_allowance' => 10]);
        $trial['account']->update(['name' => 'Trial Salon']);
        $paid['account']->update(['name' => 'Paid Clinic']);
        $this->actingAsAdmin();
        $this->get(route('admin.subscriptions.index', ['trial' => 1]))->assertOk()->assertSee('Trial Salon')->assertDontSee('Paid Clinic');
        $this->get(route('admin.subscriptions.index', ['source' => 'direct', 'trial' => 0]))->assertOk()->assertSee('Paid Clinic')->assertDontSee('Trial Salon');
    }

    public function test_business_profiles_are_in_customer_management_and_qr_campaign_menu_is_gone(): void
    {
        $c = $this->customer();
        $this->actingAsAdmin();
        $this->assertSame(['Customers', 'Business Profiles', 'WhatsApp Clients'], $this->tabs('customers'));
        $sidebar = collect(Navigation::for('admin'))->flatten(1)->pluck(0)->all();
        $this->assertNotContains('Business Profiles', $sidebar);
        $this->assertNotContains('QR Campaigns', $sidebar);

        $list = $this->get(route('admin.customers.index'))->assertOk()->assertSee('Smile Dental')->assertDontSee('href="'.route('admin.campaigns.index').'"', false);
        $this->get(route('admin.profiles.index'))->assertOk()->assertSee('Customer Management')->assertDontSee('href="'.route('admin.campaigns.index').'"', false);
        // The customer page still shows and manages the customer's business profiles and QR codes.
        $this->get(route('admin.customers.show', $c['account']))->assertOk()->assertSee('Smile Dental')->assertSee(route('admin.profiles.destroy', $c['profile']), false)
            ->assertDontSee('href="'.route('admin.campaigns.index').'"', false);
    }

    private function paidInvoice(?string $gstin): Invoice
    {
        $c = $this->customer();
        $billing = $c['account']->billingProfiles()->create(['legal_name' => 'Smile Dental LLP', 'gstin' => $gstin, 'is_registered' => (bool) $gstin,
            'address' => '1 Main Road', 'city' => 'Ahmedabad', 'state' => 'Gujarat', 'state_code' => '24', 'pin_code' => '380001', 'country' => 'India', 'email' => 'bill@smile.test', 'mobile' => '9876543210', 'is_default' => true]);
        $order = app(CheckoutService::class)->build([['type' => 'whatsapp_package', 'whatsapp_package_id' => $this->whatsappPackage()->id]],
            \App\Services\Tax\TaxService::billingSnapshot($billing), null,
            ['business_account_id' => $c['account']->id, 'reseller' => null, 'purchaser' => 'customer', 'channel' => 'direct', 'payment_method' => 'gateway']);
        $order->update(['status' => 'paid', 'paid_at' => now()]);

        return app(InvoiceService::class)->issueForOrder($order->fresh());
    }

    private function invoiceHtml(Invoice $invoice): string
    {
        $invoice = $invoice->fresh()->load('items');

        return view('pdf.invoice', ['invoice' => $invoice, 'words' => \App\Support\AmountInWords::inr($invoice->total_amount + $invoice->round_off), 'title' => InvoiceService::title($invoice), 'screen' => true])->render();
    }

    public function test_invoice_shows_gstin_only_when_the_customer_gave_one(): void
    {
        $without = $this->paidInvoice(null);
        $this->assertStringNotContainsString('Unregistered', $this->invoiceHtml($without));
        $this->assertStringNotContainsString('<br>GSTIN:', $this->invoiceHtml($without));

        $gst = '24AAAAA0000A1Z'.\App\Support\Gstin::checksum('24AAAAA0000A1Z');
        $with = $this->paidInvoice($gst);
        $this->assertStringContainsString('GSTIN: '.$gst, $this->invoiceHtml($with));
    }

    public function test_gst_added_later_appears_only_on_new_invoices_and_old_invoices_are_unchanged(): void
    {
        $first = $this->paidInvoice(null);
        $before = $first->recipient_snapshot;
        // The customer adds a GST number to the same billing details afterwards.
        $gst = '24AAAAA0000A1Z'.\App\Support\Gstin::checksum('24AAAAA0000A1Z');
        $billing = BillingProfile::where('owner_type', 'business_account')->where('owner_id', $first->business_account_id)->sole();
        $billing->update(['gstin' => $gst, 'is_registered' => true]);
        $this->assertSame($before, $first->fresh()->recipient_snapshot);
        $this->assertStringNotContainsString($gst, $this->invoiceHtml($first));

        // A renewal / new order reads the saved billing details again.
        $order = app(CheckoutService::class)->build([['type' => 'whatsapp_package', 'whatsapp_package_id' => $this->whatsappPackage()->id]],
            \App\Services\Tax\TaxService::billingSnapshot($billing->fresh()), null,
            ['business_account_id' => $first->business_account_id, 'reseller' => null, 'purchaser' => 'customer', 'channel' => 'direct', 'payment_method' => 'gateway']);
        $order->update(['status' => 'paid', 'paid_at' => now()]);
        $second = app(InvoiceService::class)->issueForOrder($order->fresh());
        $this->assertStringContainsString('GSTIN: '.$gst, $this->invoiceHtml($second));
    }

    public function test_invoices_issued_before_this_update_keep_their_layout(): void
    {
        $old = $this->paidInvoice(null);
        $supplier = $old->supplier_snapshot;
        unset($supplier['customer_gstin_only_if_given']); // what an invoice issued before this update looks like
        $old->forceFill(['supplier_snapshot' => $supplier])->saveQuietly();
        $html = $this->invoiceHtml($old);
        if ($supplier['gst_enabled'] ?? true) {
            $this->assertStringContainsString('GSTIN: Unregistered', $html);
        } else {
            $this->assertStringNotContainsString('Unregistered', $html);
        }
    }

    public function test_whatsapp_clients_pages_show_only_the_list(): void
    {
        $c = $this->customer(['ai_allowance' => 10]);
        $this->giveWhatsappCredits($c['account'], 5);
        $page = $this->actingAs($c['user'])->get(route('whatsapp.clients'))->assertOk();
        $page->assertDontSee('<h1 class="h1">WhatsApp clients</h1>', false)->assertDontSee('Clients you sent a review link to')->assertDontSee('messages available')
            ->assertSee('Share review link')->assertSee('name="q"', false)->assertSee('No clients yet');

        $this->actingAsAdmin()->get(route('admin.whatsapp.index'))->assertOk()->assertDontSee('Clients and messages')->assertDontSee('Ready to send')
            ->assertSee('WhatsApp connection check')->assertSee('No WhatsApp messages yet');
    }

    /* ------------------------------------------------------------------ third request (14:43): signup 10 digits, footer, refund policy */

    private function signupForm(array $extra = []): array
    {
        return $extra + ['name' => 'Asha Patel', 'business_name' => 'Asha Salon', 'email' => uniqid().'@salon.test', 'mobile' => '9'.random_int(100000000, 999999999),
            'password' => 'Password1234', 'password_confirmation' => 'Password1234', 'accept_terms' => 1, 'accept_privacy' => 1];
    }

    public function test_signup_mobile_must_be_10_digits_and_footer_text(): void
    {
        \App\Models\Setting::put('google.customer_access', false);
        $this->get(route('register'))->assertOk()->assertSee('pattern="[0-9]{10}"', false)
            ->assertSee('Powered By Apollo Infotech')->assertSee('AI review generation will not be fetched by Google.');
        $this->post(route('register'), $this->signupForm(['mobile' => '98765']))->assertSessionHasErrors('mobile');
        $this->post(route('register'), $this->signupForm(['country_code' => '971', 'mobile' => '501234567']))->assertSessionHasErrors('mobile'); // 9 digits
        $this->post(route('register'), $this->signupForm(['country_code' => '971', 'mobile' => '5012345678', 'email' => 'ten@salon.test']))->assertSessionHasNoErrors();
        auth('web')->logout();
        $this->post(route('register'), $this->signupForm(['mobile' => '9876543210', 'email' => 'in@salon.test']))->assertSessionHasNoErrors();
        auth('web')->logout();

        $this->get(route('home'))->assertOk()->assertSee('Powered By Apollo Infotech')->assertSee('AI review generation will not be fetched by Google.');
        $c = $this->customer();
        $this->actingAs($c['user'])->get(route('dashboard'))->assertOk()->assertSee('Powered By Apollo Infotech');
    }

    public function test_revised_refund_policy_is_published_as_a_new_version(): void
    {
        $page = \App\Models\PolicyPage::where('slug', 'refund-and-cancellation-policy')->sole();
        $before = $page->versions()->count();
        $update = require database_path('migrations/2026_12_21_000002_publish_revised_refund_policy.php');
        $update->up();
        $update->up(); // only once
        $this->assertSame($before + 1, $page->versions()->count());
        $this->get(route('policy', 'refund-and-cancellation-policy'))->assertOk()->assertSee('No refund')->assertSee('Because of this free trial')
            ->assertDontSee('[ADD')->assertDontSee('{{');
        $this->assertFalse((bool) $page->fresh()->currentVersion->requires_reacceptance);
    }

    /* ------------------------------------------------------------------ fifth request: all footer legal pages, dynamic */

    public function test_every_footer_legal_page_has_full_dynamic_content(): void
    {
        $update = require database_path('migrations/2026_12_21_000003_publish_dynamic_legal_policies.php');
        $update->up();
        $update->up(); // only once
        $pages = \App\Models\PolicyPage::with('currentVersion', 'versions')->get();
        $this->assertGreaterThanOrEqual(17, $pages->count());
        foreach ($pages as $page) {
            $this->assertTrue(\App\Support\PolicyDrafts::exists($page->slug), $page->slug.' has no text');
            $this->assertStringContainsString('{{', $page->currentVersion->content, $page->slug.' is not dynamic');
            $this->assertSame(1, $page->versions->where('content', $page->currentVersion->content)->count());
            $html = $this->get(route('policy', $page->slug))->assertOk()->getContent();
            $this->assertStringNotContainsString('Draft template', $html, $page->slug);
            $this->assertStringNotContainsString('[ADD', $html, $page->slug);
            $this->assertDoesNotMatchRegularExpression('/\{\{[a-z_]+\}\}/', $html, $page->slug);
            $this->assertGreaterThan(900, strlen(strip_tags($page->currentVersion->content)), $page->slug.' is too short');
        }
        // Only the reseller agreement and reseller terms ask for acceptance again.
        $this->assertEqualsCanonicalizing(['reseller-agreement', 'reseller-terms-and-conditions'],
            $pages->filter(fn ($p) => $p->fresh()->currentVersion->requires_reacceptance)->pluck('slug')->all());
    }

    public function test_policy_details_follow_the_settings(): void
    {
        (require database_path('migrations/2026_12_21_000003_publish_dynamic_legal_policies.php'))->up();
        \App\Models\Setting::put('trial.days', 10);
        \App\Models\Setting::put('reseller.min_payout', 75000);
        \App\Models\Setting::put('reseller.commission_hold_days', 20);
        $site = \App\Models\Page::where('key', 'site')->first();
        $site->update(['content' => ['company' => 'Apollo Infotech Pvt Ltd', 'support_email' => 'care@myaireviews.test', 'grievance_officer' => 'Ravi Shah, Grievance Officer'] + $site->content]);
        \Illuminate\Support\Once::flush();
        $this->get(route('policy', 'subscription-policy'))->assertSee('10 days')->assertSee('Apollo Infotech Pvt Ltd')->assertSee('care@myaireviews.test');
        $this->get(route('policy', 'reseller-payout-policy'))->assertSee('₹750');
        $this->get(route('policy', 'reseller-commission-policy'))->assertSee('20 days');
        $this->get(route('policy', 'contact-and-grievance-information'))->assertSee('Ravi Shah, Grievance Officer');
        // The footer never shows the demo email.
        $site->update(['content' => ['support_email' => 'support@example.com'] + $site->content]);
        $this->get(route('home'))->assertDontSee('support@example.com');
    }

    /* ------------------------------------------------------------------ seventh request: reseller business form, invoice numbers per year */

    public function test_reseller_business_form_has_no_address_or_website_and_keeps_saved_values(): void
    {
        [$r, $u] = $this->reseller();
        $this->actingAs($u, 'reseller')->post(route('reseller.customers.store'), ['business_name' => 'Gulf Cafe', 'owner_name' => 'Omar', 'email' => 'omar@cafe.test', 'mobile' => '9876501234'])->assertSessionHasNoErrors();
        $account = \App\Models\User::where('email', 'omar@cafe.test')->sole()->businessAccount;
        $account->forceFill(['reseller_access_allowed' => true])->save();
        $page = $this->get(route('reseller.customers.setup', $account->id))->assertOk();
        $page->assertDontSee('name="address"', false)->assertDontSee('name="website"', false)->assertSee('name="google_review_url"', false);

        $form = ['name' => 'Gulf Cafe', 'custom_industry' => 'Cafe', 'preferred_language' => 'en', 'google_review_url' => 'https://g.page/r/test/review'];
        $this->post(route('reseller.customers.setup.profile', $account->id), $form + ['address' => 'Ignored road', 'website' => 'https://ignored.test'])->assertSessionHasNoErrors();
        $profile = $account->profiles()->sole();
        $this->assertNull($profile->address);
        $this->assertNull($profile->website);
        // A value saved earlier is kept when the form is saved again.
        $profile->forceFill(['address' => 'Old road', 'website' => 'https://old.test'])->save();
        $this->post(route('reseller.customers.setup.profile', $account->id), ['profile_id' => $profile->id, 'name' => 'Gulf Cafe 2'] + $form)->assertSessionHasNoErrors();
        $this->assertSame(['Gulf Cafe 2', 'Old road', 'https://old.test'], [$profile->fresh()->name, $profile->fresh()->address, $profile->fresh()->website]);
    }

    public function test_invoice_numbers_start_again_from_1_in_each_financial_year(): void
    {
        $c = $this->customer();
        $issue = function (string $paidAt) use ($c) {
            $order = app(CheckoutService::class)->build([['type' => 'whatsapp_package', 'whatsapp_package_id' => $this->whatsappPackage()->id]],
                ['legal_name' => 'Test', 'state_code' => '24', 'gstin' => null], null,
                ['business_account_id' => $c['account']->id, 'reseller' => null, 'purchaser' => 'customer', 'channel' => 'direct', 'payment_method' => 'gateway']);
            $order->update(['status' => 'paid', 'paid_at' => \Illuminate\Support\Carbon::parse($paidAt, 'Asia/Kolkata')->setTimezone(config('app.timezone'))]);

            return app(InvoiceService::class)->issueForOrder($order->fresh())->number;
        };
        $prefix = (app(\App\Services\Tax\TaxService::class)->supplierSnapshot(now())['invoice_prefix'] ?? null) ?: 'AR';
        $this->assertSame(
            ["{$prefix}/2627/000001", "{$prefix}/2627/000002", "{$prefix}/2728/000001", "{$prefix}/2728/000002"],
            [$issue('2027-03-30 10:00'), $issue('2027-03-31 23:30'), $issue('2027-04-01 00:15'), $issue('2027-05-10 12:00')]
        );
    }

    public function test_reseller_business_form_language_is_english_only(): void
    {
        [$r, $u] = $this->reseller();
        $c = $this->customer();
        \App\Models\ResellerCustomerAssignment::create(['reseller_id' => $r->id, 'business_account_id' => $c['account']->id, 'source' => 'reseller_onboarding', 'attributed_at' => now(), 'is_current' => true]);
        $this->actingAs($u, 'reseller');
        $this->get(route('reseller.customers.setup', $c['account']->id))->assertOk()
            ->assertSee('value="English" readonly disabled', false)->assertDontSee('<select name="preferred_language"', false);
        $c['profile']->update(['preferred_language' => 'hi']);
        $this->post(route('reseller.customers.setup.profile', $c['account']->id), ['profile_id' => $c['profile']->id, 'name' => 'Smile Dental', 'custom_industry' => 'Dental',
            'preferred_language' => 'hi', 'google_review_url' => 'https://g.page/r/test/review'])->assertSessionHasNoErrors();
        $this->assertSame('en', $c['profile']->fresh()->preferred_language);
    }

    public function test_whatsapp_package_without_expiry(): void
    {
        $c = $this->customer();
        $credits = app(\App\Services\Whatsapp\WhatsappCredits::class);
        $forever = $this->giveWhatsappCredits($c['account'], 1000, null, 0);   // validity 0 = no expiry
        $expiring = $this->giveWhatsappCredits($c['account'], 10, null, 30);
        $this->assertNull($forever->expires_at);
        $this->assertSame('No expiry', $forever->expiryLabel());
        $this->assertSame('active', $forever->displayStatus());
        $this->assertSame('no expiry', \App\Models\WhatsappPackage::find($forever->whatsapp_package_id)->validityLabel());
        $this->assertStringContainsString('no expiry', $forever->orderItem?->description ?? \App\Models\OrderItem::find($forever->order_item_id)->description);
        $this->assertSame(1010, $credits->available($c['account']->id));

        // The balance that expires is used first; the one without expiry is kept for later.
        $this->assertSame($expiring->id, $credits->reserve($c['account']->id)->id);

        // Years later the no-expiry messages still count.
        $this->travel(5)->years();
        $this->assertSame(1000, $credits->available($c['account']->id));
        $this->assertSame($forever->id, $credits->reserve($c['account']->id)->id);

        // Screens show "No expiry".
        $this->travelBack();
        $this->actingAs($c['user'])->get(route('whatsapp.plans'))->assertOk()->assertSee('No expiry');
        $this->actingAsAdmin()->get(route('admin.whatsapp.purchases'))->assertOk()->assertSee('No expiry');

        // Admin can save validity 0.
        $pkg = $this->whatsappPackage(['name' => 'Forever 1000']);
        $this->put(route('admin.resources.update', ['resource' => 'whatsapp_packages', 'id' => $pkg->id]), ['name' => 'Forever 1000', 'messages' => 1000, 'price' => 500, 'validity_days' => 0, 'is_active' => 1, 'reseller_eligible' => 1, 'sort_order' => 9])
            ->assertSessionHasNoErrors();
        $this->assertSame(0, $pkg->fresh()->validity_days);
    }

    public function test_resource_delete_button_and_extension_entry_point(): void
    {
        $this->actingAsAdmin();
        // Not yet ordered: a real Delete button in the Save row, which posts the separate delete form.
        $pkg = $this->whatsappPackage(['name' => 'Spare pack']);
        $this->get(route('admin.resources.edit', ['resource' => 'whatsapp_packages', 'id' => $pkg->id]))->assertOk()
            ->assertSee('class="mr-form-actions"', false)->assertSee('form="delete-record"', false)->assertSee('id="delete-record"', false);
        $this->delete(route('admin.resources.destroy', ['resource' => 'whatsapp_packages', 'id' => $pkg->id]))->assertRedirect(route('admin.resources.index', 'whatsapp_packages'));
        $this->assertNull($pkg->fresh());

        // Already ordered: the button is disabled and the reason is shown before clicking.
        $c = $this->customer();
        $bought = $this->giveWhatsappCredits($c['account'], 100);
        $this->get(route('admin.resources.edit', ['resource' => 'whatsapp_packages', 'id' => $bought->whatsapp_package_id]))->assertOk()
            ->assertSee('already been ordered')->assertDontSee('id="delete-record"', false);

        // Extensions tab shows where extensions are added.
        $this->get(route('admin.extensions.index'))->assertOk()->assertSee('+ Extend a subscription')->assertSee(route('admin.subscriptions.index'), false)
            ->assertSee('No extensions yet');
    }

    public function test_reseller_add_customer_asks_the_same_details_as_signup(): void
    {
        [, $u] = $this->reseller();
        $this->actingAs($u, 'reseller');
        $this->get(route('reseller.customers.create'))->assertOk()
            ->assertSeeInOrder(['name="owner_name"', 'name="business_name"', 'name="country_code"', 'name="mobile"', 'name="email"', 'name="gstin"', 'name="city"', 'name="state"', 'name="country"'], false)
            ->assertSee('<option value="Gujarat"', false)->assertSee('value="India"', false);

        $gst = '24AAAAA0000A1Z'.\App\Support\Gstin::checksum('24AAAAA0000A1Z');
        $form = ['business_name' => 'Smile Cafe', 'owner_name' => 'Asha', 'email' => 'asha@cafe.test', 'mobile' => '+91 98765 01234'];
        $this->post(route('reseller.customers.store'), ['mobile' => '98765'] + $form)->assertSessionHasErrors('mobile');            // 10 digits
        $this->post(route('reseller.customers.store'), $form + ['gstin' => $gst, 'state' => 'Maharashtra'])->assertSessionHasErrors('gstin'); // GST of Gujarat
        $this->post(route('reseller.customers.store'), $form + ['state' => 'Nowhere'])->assertSessionHasErrors('state');
        $this->post(route('reseller.customers.store'), $form + ['gstin' => strtolower($gst), 'city' => 'Ahmedabad', 'state' => 'Gujarat', 'country' => 'India'])->assertSessionHasNoErrors();

        $user = \App\Models\User::where('email', 'asha@cafe.test')->sole();
        $account = $user->businessAccount;
        $this->assertSame(['9876501234', 'Ahmedabad', 'Gujarat', 'India', $gst], [$user->mobile, $account->city, $account->state, $account->country, $account->gstin]);

        // All optional, like signup.
        $this->post(route('reseller.customers.store'), ['business_name' => 'Plain Shop', 'owner_name' => 'Ravi', 'email' => 'ravi@shop.test', 'mobile' => '9123456789'])->assertSessionHasNoErrors();
        $this->assertSame('India', \App\Models\User::where('email', 'ravi@shop.test')->sole()->businessAccount->country);

        // The first business profile takes City / State / Country from the account.
        $account->forceFill(['reseller_access_allowed' => true])->save();
        $this->post(route('reseller.customers.setup.profile', $account->id), ['name' => 'Smile Cafe', 'custom_industry' => 'Cafe', 'google_review_url' => 'https://g.page/r/test/review'])->assertSessionHasNoErrors();
        $profile = $account->profiles()->sole();
        $this->assertSame(['Ahmedabad', 'Gujarat', 'India'], [$profile->city, $profile->state, $profile->country]);
    }

    /* ------------------------------------------------------------------ customers outside India; GST by place of supply */

    private function signupData(array $extra = []): array
    {
        return $extra + ['name' => 'Omar', 'business_name' => 'Gulf Cafe', 'email' => uniqid().'@cafe.test', 'mobile' => '9'.random_int(100000000, 999999999),
            'password' => 'Password1234', 'password_confirmation' => 'Password1234', 'accept_terms' => 1, 'accept_privacy' => 1];
    }

    public function test_signup_and_reseller_form_take_a_typed_state_outside_india(): void
    {
        \App\Models\Setting::put('google.customer_access', false);
        $page = $this->get(route('register'))->assertOk();
        $page->assertSee('id="state_text"', false)->assertSee('data-gst-field', false)->assertSee('State / region');

        // Outside India: any state, no GST number.
        $this->post(route('register'), $this->signupData(['country' => 'united arab emirates', 'state' => 'Dubai', 'city' => 'Deira', 'gstin' => '24AAAAA0000A1Z5']))->assertSessionHasErrors('gstin');
        $this->post(route('register'), $this->signupData(['email' => 'gulf@cafe.test', 'country' => 'united arab emirates', 'state' => 'Dubai', 'city' => 'Deira', 'country_code' => '971', 'mobile' => '5012345678']))
            ->assertSessionHasNoErrors();
        $acc = \App\Models\User::where('email', 'gulf@cafe.test')->sole()->businessAccount;
        $this->assertSame(['Deira', 'Dubai', 'United Arab Emirates'], [$acc->city, $acc->state, $acc->country]);
        auth('web')->logout();

        // India: the state must still come from the list.
        $this->post(route('register'), $this->signupData(['country' => 'India', 'state' => 'Dubai']))->assertSessionHasErrors('state');

        // Reseller "Add customer": same rules.
        [, $u] = $this->reseller();
        $this->actingAs($u, 'reseller')->get(route('reseller.customers.create'))->assertOk()->assertSee('id="state_text"', false)->assertSee('data-gst-field', false);
        $this->post(route('reseller.customers.store'), ['business_name' => 'London Dental', 'owner_name' => 'Sam', 'email' => 'sam@dental.test', 'country_code' => '44', 'mobile' => '7911123456',
            'country' => 'United Kingdom', 'state' => 'Greater London', 'city' => 'London'])->assertSessionHasNoErrors();
        $acc = \App\Models\User::where('email', 'sam@dental.test')->sole()->businessAccount;
        $this->assertSame(['London', 'Greater London', 'United Kingdom'], [$acc->city, $acc->state, $acc->country]);
    }

    private function orderFor(array $c, array $billing): \App\Models\Order
    {
        $b = $c['account']->billingProfiles()->create($billing + ['legal_name' => 'Test Co', 'address' => '1 Road', 'city' => 'City', 'pin_code' => '380009', 'email' => 'b@x.test', 'is_default' => true]);

        return app(CheckoutService::class)->build([['type' => 'plan', 'plan_id' => \App\Models\SubscriptionPlan::where('code', 'annual')->value('id'), 'campaign_id' => $c['campaign']->id]],
            \App\Services\Tax\TaxService::billingSnapshot($b), null, ['business_account_id' => $c['account']->id, 'reseller' => null, 'purchaser' => 'customer', 'channel' => 'direct', 'payment_method' => 'gateway']);
    }

    public function test_gst_follows_the_place_of_supply(): void
    {
        // Gujarat (same state as the company): CGST + SGST.
        $guj = $this->orderFor($this->customer(), ['state' => 'Gujarat', 'state_code' => '24', 'country' => 'India']);
        $this->assertGreaterThan(0, $guj->cgst_amount);
        $this->assertSame([$guj->cgst_amount, 0], [$guj->sgst_amount, $guj->igst_amount]);
        // Another Indian state: IGST.
        $mh = $this->orderFor($this->customer(), ['state' => 'Maharashtra', 'state_code' => '27', 'country' => 'India']);
        $this->assertSame([0, 0], [$mh->cgst_amount, $mh->sgst_amount]);
        $this->assertGreaterThan(0, $mh->igst_amount);
        // Outside India: place of supply 96 "Other Country", IGST.
        $c = $this->customer();
        $this->actingAs($c['user'])->post(route('billing-profiles.store'), ['legal_name' => 'Gulf Cafe LLC', 'address' => 'Sheikh Zayed Rd', 'city' => 'Dubai', 'country' => 'United Arab Emirates',
            'state' => 'Dubai', 'pin_code' => '00000', 'email' => 'b@gulf.test', 'gstin' => '', 'is_registered' => 0, 'is_default' => 1])->assertSessionHasNoErrors();
        $bp = $c['account']->billingProfiles()->sole();
        $this->assertSame(['96', 'Dubai', 'United Arab Emirates', null], [$bp->state_code, $bp->state, $bp->country, $bp->gstin]);
        $order = app(CheckoutService::class)->build([['type' => 'plan', 'plan_id' => \App\Models\SubscriptionPlan::where('code', 'annual')->value('id'), 'campaign_id' => $c['campaign']->id]],
            \App\Services\Tax\TaxService::billingSnapshot($bp), null, ['business_account_id' => $c['account']->id, 'reseller' => null, 'purchaser' => 'customer', 'channel' => 'direct', 'payment_method' => 'gateway']);
        $this->assertSame(['96', true, 0, 0], [$order->place_of_supply, (bool) $order->is_interstate, $order->cgst_amount, $order->sgst_amount]);
        $this->assertSame($mh->igst_amount, $order->igst_amount);
        $order->update(['status' => 'paid', 'paid_at' => now()]);
        $invoice = app(InvoiceService::class)->issueForOrder($order->fresh());
        $html = $this->invoiceHtml($invoice);
        $this->assertStringContainsString('Other Country (96)', $html);
        $this->assertStringContainsString('United Arab Emirates', $html);
        // A GSTIN is refused outside India.
        $this->post(route('billing-profiles.store'), ['legal_name' => 'X', 'address' => 'Y', 'city' => 'Dubai', 'country' => 'UAE', 'state' => 'Dubai', 'pin_code' => '00000',
            'email' => 'b@gulf.test', 'gstin' => '24AAAAA0000A1Z5', 'is_registered' => 1])->assertSessionHasErrors('gstin');
        // India still needs a 6-digit PIN and a listed state.
        $this->post(route('billing-profiles.store'), ['legal_name' => 'X', 'address' => 'Y', 'city' => 'Pune', 'country' => 'India', 'state_code' => '27', 'pin_code' => 'AB1', 'email' => 'b@x.test'])
            ->assertSessionHasErrors('pin_code');
    }
}
