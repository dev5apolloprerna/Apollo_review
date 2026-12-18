<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\FeedbackSession;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Models\WhatsappMessage;
use App\Models\WhatsappPackagePurchase;
use App\Services\Ai\AiException;
use App\Services\Ai\QuestionGenerator;
use App\Services\Billing\CheckoutService;
use App\Services\Billing\FulfilmentService;
use App\Services\CampaignService;
use App\Services\Questionnaire\QuestionnaireService;
use App\Services\Whatsapp\WhatsappCredits;
use App\View\Navigation;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** The 8 changes of 18 Dec 2026. */
class Updates20261218Test extends TestCase
{
    private const TEMPLATE = ['name' => 'alerts', 'language' => 'en_US', 'status' => 'APPROVED', 'components' => [
        ['type' => 'HEADER', 'format' => 'TEXT', 'text' => 'Hii {{1}}!'],
        ['type' => 'BUTTONS', 'buttons' => [['type' => 'URL', 'text' => 'Share Your Review', 'url' => 'http://localhost/w/{{1}}']]],
    ]];

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost', 'whatsapp.meta' => ['access_token' => 'T', 'phone_number_id' => '555', 'app_secret' => 'S', 'verify_token' => 'V', 'api_version' => 'v23.0', 'timeout' => 20]]);
    }

    private function fakeMeta(): void
    {
        $n = 0;
        Http::preventStrayRequests();
        Http::fake([
            'graph.facebook.com/v23.0/1906124394035266*' => Http::response(self::TEMPLATE),
            'graph.facebook.com/v23.0/555/messages' => function () use (&$n) {
                return Http::response(['messages' => [['id' => 'wamid.'.(++$n)]]]);
            },
        ]);
    }

    private function share(array $c, string $mobile, string $type = 'ai')
    {
        return $this->actingAs($c['user'])->from(route('whatsapp.clients'))->post(route('whatsapp.send', $c['profile']),
            ['share_profile' => $c['profile']->id, 'client_name' => 'Kush', 'mobile' => $mobile, 'review_type' => $type, 'consent' => 1]);
    }

    /** A customer whose first QR campaign starts the free trial (so it gets the free trial messages). */
    private function trialCustomer(): array
    {
        $c = $this->customer();
        $c['campaign']->forceFill(['status' => 'draft'])->save();
        $this->assertSame('trial_started', app(CampaignService::class)->activate($c['campaign']));

        return $c;
    }

    /* ------------------------------------------------------------------ 1. signup & business form */

    public function test_business_form_no_longer_needs_description_city_state_and_keeps_old_values(): void
    {
        $c = $this->customer(['ai_allowance' => 10]);
        $c['profile']->update(['description' => 'Old text']);
        $this->actingAs($c['user'])->get(route('business.setup.show', [$c['profile'], 1]))->assertOk()
            ->assertDontSee('name="city"', false)->assertDontSee('name="state"', false)->assertDontSee('name="description"', false)->assertDontSee('name="pin_code"', false);

        $this->get(route('business.setup.show', [$c['profile'], 1]))->assertDontSee('name="address"', false)->assertSee('value="English" readonly', false);
        $c['profile']->update(['address' => 'Old address']);
        $this->post(route('business.setup.store', [$c['profile'], 1]), ['name' => 'Smile Dental 2', 'custom_industry' => 'Dental', 'preferred_language' => 'hi'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['en', 'Old address'], [$c['profile']->fresh()->preferred_language, $c['profile']->fresh()->address]); // English only for now; address kept
        $p = $c['profile']->fresh();
        $this->assertSame(['Smile Dental 2', 'Ahmedabad', 'Gujarat', 'Old text'], [$p->name, $p->city, $p->state, $p->description]);

        // A new business without any of them.
        $this->post(route('business.setup.store-new'), ['name' => 'Branch', 'custom_industry' => 'Dental', 'country' => 'India', 'preferred_language' => 'en'])->assertSessionHasNoErrors();
        // No signup location on this account: the new business takes the first business's city.
        $this->assertSame('Ahmedabad', BusinessProfile::where('name', 'Branch')->sole()->city);

        $this->get(route('profiles.edit', $c['profile']))->assertOk()->assertDontSee('name="city"', false)->assertDontSee('name="description"', false);
    }

    /* ------------------------------------------------------------------ 2. AI questions 3–5 per rating */

    public function test_ai_questions_are_kept_between_three_and_five_per_rating(): void
    {
        $q = fn ($g, $i) => ['rating_group' => $g, 'question' => "{$g} {$i}?", 'type' => 'multi_select', 'options' => ['A', 'B'], 'required' => false, 'allow_other' => false];
        $seven = collect(['good', 'average', 'poor'])->flatMap(fn ($g) => collect(range(1, 7))->map(fn ($i) => $q($g, $i)))->all();
        $clean = QuestionGenerator::validate($seven);
        $this->assertSame(['good' => 5, 'average' => 5, 'poor' => 5], QuestionGenerator::countPerRating($clean)); // never more than 5

        $this->expectException(AiException::class);
        QuestionGenerator::assertPerRating(QuestionGenerator::validate([$q('good', 1), $q('good', 2), $q('good', 3), $q('average', 1), $q('average', 2), $q('average', 3), $q('poor', 1), $q('poor', 2)]));
    }

    public function test_generation_retries_once_and_never_saves_fewer_than_three(): void
    {
        config(['services.openai.key' => 'sk-test']);
        $q = fn ($g, $i) => ['rating_group' => $g, 'question' => "{$g} {$i}?", 'type' => 'multi_select', 'options' => ['A', 'B'], 'required' => false, 'allow_other' => false];
        $two = collect(['good', 'average', 'poor'])->flatMap(fn ($g) => [$q($g, 1), $q($g, 2)])->all();
        $four = collect(['good', 'average', 'poor'])->flatMap(fn ($g) => collect(range(1, 4))->map(fn ($i) => $q($g, $i)))->all();
        $answer = fn ($questions) => ['output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode(['industry' => 'Dental', 'questions' => $questions])]]]], 'usage' => ['input_tokens' => 1, 'output_tokens' => 1]];
        Http::fake(['api.openai.com/*' => Http::sequence()->push($answer($two))->push($answer($four))->push($answer($two))->push($answer($two))]);

        $c = $this->customer(['ai_allowance' => 10]);
        $route = route('questionnaire.generate', $c['campaign']);
        $this->actingAs($c['user'])->post($route, ['count' => 4])->assertSessionHasNoErrors();
        $draft = $c['campaign']->draftVersion();
        $this->assertSame(['good' => 4, 'average' => 4, 'poor' => 4], QuestionnaireService::perRatingCounts($draft->questions()->get()));
        Http::assertSentCount(2); // first answer had 2 per rating → asked again

        $this->post($route, ['count' => 4])->assertSessionHasErrors('ai'); // 2 per rating twice → nothing saved
        $this->assertSame(13, $draft->questions()->count());

        // Publishing an AI questionnaire with a rating group below 3 is refused.
        $draft->questions()->where('source', 'ai')->whereJsonContains('show_for', 'poor')->limit(2)->get()->each->delete();
        $this->expectException(ValidationException::class);
        app(QuestionnaireService::class)->publish($draft);
    }

    public function test_review_page_never_shows_more_than_five_ai_questions_per_rating(): void
    {
        $c = $this->customer(['ai_allowance' => 10]);
        $v = $c['campaign']->activeVersion;
        foreach (range(1, 7) as $i) {
            $v->questions()->create(['title' => "AI good {$i}", 'type' => 'yes_no', 'show_for' => ['good'], 'source' => 'ai', 'sort_order' => 10 + $i]);
        }
        $page = $this->get($c['campaign']->fresh()->publicUrl())->assertOk();
        $page->assertSee('AI good 5')->assertDontSee('AI good 6')->assertSee('Staff?');
    }

    /* ------------------------------------------------------------------ 3. trial & plan WhatsApp credits */

    public function test_free_trial_gives_five_whatsapp_messages_once(): void
    {
        $c = $this->trialCustomer();
        $this->assertSame(5, app(WhatsappCredits::class)->available($c['account']->id));
        $p = WhatsappPackagePurchase::where('business_account_id', $c['account']->id)->sole();
        $this->assertSame(['trial', 5, 'customer', 'trial:'.$c['account']->id], [$p->source, $p->messages_total, $p->purchaser_type, $p->grant_key]);

        app(WhatsappCredits::class)->grantTrial($c['account']->id); // e.g. activation ran twice
        $this->assertSame(1, WhatsappPackagePurchase::where('business_account_id', $c['account']->id)->count());
        $this->actingAs($c['user'])->get(route('profiles.index'))->assertOk()->assertSee('WhatsApp messages')->assertSee('Total allocated');
        // The QR page's "Send on WhatsApp" opens the share popup on the same page.
        $this->get(route('campaigns.show', $c['campaign']))->assertOk()->assertSee('Send on WhatsApp')->assertSee('action="'.route('whatsapp.send', $c['profile']).'"', false);
        $this->get(route('whatsapp.plans'))->assertOk()->assertSee('Free trial messages');
    }

    public function test_messages_are_deducted_and_sending_stops_at_zero(): void
    {
        $this->fakeMeta();
        $c = $this->trialCustomer();
        foreach (range(1, 5) as $i) {
            $this->share($c, '98765432'.str_pad((string) $i, 2, '0', STR_PAD_LEFT))->assertSessionHasNoErrors();
        }
        $this->assertSame(0, app(WhatsappCredits::class)->available($c['account']->id));
        $this->share($c, '9876543299')->assertSessionHasErrors(['whatsapp' => WhatsappCredits::EMPTY_MESSAGE], null, 'whatsapp');
        $this->assertSame(5, WhatsappMessage::count());
        $this->get(route('profiles.index'))->assertOk()->assertSee('disabled class="bp-btn-wa"', false);
    }

    public function test_plan_messages_are_added_once_when_the_plan_is_paid_and_removed_on_full_refund(): void
    {
        $this->actingAsAdmin();
        $plan = SubscriptionPlan::where('code', 'monthly')->firstOrFail();
        $this->get(route('admin.resources.edit', ['plans', $plan->id]))->assertOk()->assertSee('WhatsApp messages included');
        $this->get(route('admin.resources.create', 'plans'))->assertOk()->assertSee('name="whatsapp_messages"', false);
        $plan->update(['whatsapp_messages' => 250]);

        $c = $this->customer(['ai_allowance' => 10]);
        $order = app(CheckoutService::class)->build([['type' => 'plan', 'plan_id' => $plan->id, 'campaign_id' => $c['campaign']->id]],
            ['legal_name' => 'Test', 'state_code' => '24', 'gstin' => null], null,
            ['business_account_id' => $c['account']->id, 'reseller' => null, 'purchaser' => 'customer', 'channel' => 'direct', 'payment_method' => 'gateway']);
        $this->assertSame(250, $order->items->first()->meta['whatsapp_messages']);
        $plan->update(['whatsapp_messages' => 999]); // what was sold counts, not the plan as it is today
        $order->update(['status' => 'paid', 'paid_at' => now()]);
        app(FulfilmentService::class)->fulfil($order);
        app(FulfilmentService::class)->fulfil($order); // payment callback + webhook
        app(WhatsappCredits::class)->grantPlan($order->fresh(), $order->items->first()->fresh(), 250, now()->addMonth()); // duplicate event

        $p = WhatsappPackagePurchase::where('source', 'plan')->sole();
        $this->assertSame([250, $order->id], [$p->messages_total, $p->order_id]);
        $this->assertSame(250, app(WhatsappCredits::class)->available($c['account']->id));

        app(WhatsappCredits::class)->revoke($order->items->first());
        $this->assertSame(0, app(WhatsappCredits::class)->available($c['account']->id));
    }

    /* ------------------------------------------------------------------ 4. billing details filled in */

    public function test_checkout_billing_form_is_filled_from_the_account(): void
    {
        $c = $this->customer(['ai_allowance' => 10]);
        $c['profile']->update(['address' => '12 Ring Road', 'contact_number' => '9000000001']);
        $plan = SubscriptionPlan::where('code', 'monthly')->firstOrFail();
        $page = $this->actingAs($c['user'])->get(route('checkout', ['plan' => $plan->id, 'campaign' => $c['campaign']->id]))->assertOk();
        $page->assertSee('value="Smile Dental"', false)->assertSee('value="'.e($c['user']->name).'"', false)->assertSee('value="'.$c['user']->email.'"', false)
            ->assertSee('value="12 Ring Road"', false)->assertSee('value="Ahmedabad"', false)->assertSee('name="contact_name"', false);

        $this->post(route('billing-profiles.store'), ['legal_name' => 'Smile Dental LLP', 'contact_name' => 'Dr. Mehta', 'address' => '12 Ring Road', 'city' => 'Ahmedabad',
            'state_code' => '24', 'pin_code' => '380001', 'email' => 'bill@smile.test', 'mobile' => '9000000001', 'return_to' => '/checkout?plan='.$plan->id])
            ->assertRedirect('/checkout?plan='.$plan->id);
        $b = $c['account']->billingProfiles()->sole();
        $this->assertSame('Dr. Mehta', \App\Services\Tax\TaxService::billingSnapshot($b)['contact_name']);
        // Never back to another website.
        $this->put(route('billing-profiles.update', $b->id), ['legal_name' => 'Smile Dental LLP', 'address' => 'x', 'city' => 'y', 'state_code' => '24', 'pin_code' => '380001', 'email' => 'a@b.test', 'return_to' => 'https://evil.test/'])
            ->assertRedirect(route('billing-profiles.index'));
    }

    /* ------------------------------------------------------------------ 5. WhatsApp review tracking (GUID) */

    public function test_review_submitted_from_the_whatsapp_link_is_tracked_once_by_guid(): void
    {
        $this->fakeMeta();
        $c = $this->trialCustomer();
        $this->share($c, '9876543210')->assertSessionHasNoErrors();
        $m = WhatsappMessage::sole();
        $this->assertTrue(\Illuminate\Support\Str::isUuid($m->review_guid));
        $this->assertSame('pending', $m->review_status);

        $url = $c['campaign']->fresh()->publicUrl().'?wa='.$m->review_guid;
        $this->get('/w/'.$m->token)->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee($m->review_guid);
        $this->assertNotNull($m->fresh()->review_opened_at);
        $this->assertSame('pending', $m->fresh()->review_status); // opening is not submitting

        $pid = $c['campaign']->public_id;
        $uuid = $this->postJson(route('qr.start', $pid), ['language' => 'en', 'wa' => $m->review_guid])->assertOk()->json('session');
        $session = FeedbackSession::where('uuid', $uuid)->sole();
        $this->assertSame($m->id, (int) $session->whatsapp_message_id);
        $this->assertSame('pending', $m->fresh()->review_status);

        $q = $c['campaign']->activeVersion->questions;
        $this->postJson(route('qr.submit', [$pid, $uuid]), ['answers' => [$q[0]->id => 5, $q[1]->id => 'Helpful']])->assertOk();
        $m->refresh();
        $this->assertSame(['completed', $session->id], [$m->review_status, (int) $m->feedback_session_id]);
        $first = $m->review_submitted_at;

        // A second review from the same link does not change which review completed it.
        $uuid2 = $this->postJson(route('qr.start', $pid), ['language' => 'en', 'wa' => $m->review_guid])->json('session');
        $this->postJson(route('qr.submit', [$pid, $uuid2]), ['answers' => [$q[0]->id => 4, $q[1]->id => 'Helpful']])->assertOk();
        $this->assertSame([$session->id, $first->toDateTimeString()], [(int) $m->fresh()->feedback_session_id, $m->fresh()->review_submitted_at->toDateTimeString()]);

        $this->actingAs($c['user'])->get(route('whatsapp.clients'))->assertOk()->assertSee('Submitted');
        // The review shows the WhatsApp client's name in Feedback & Reviews, the popup and Admin.
        $this->get(route('feedback.index'))->assertOk()->assertSee('Kush')->assertSee('💬 WhatsApp');
        $this->get(route('feedback.show', $session), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('From WhatsApp review link')->assertSee('Kush');
        $this->actingAsAdmin()->get(route('admin.feedback.index'))->assertOk()->assertSee('Kush');
    }

    public function test_a_guid_of_another_business_or_a_made_up_guid_is_ignored(): void
    {
        $this->fakeMeta();
        $c = $this->trialCustomer();
        $this->share($c, '9876543210')->assertSessionHasNoErrors();
        $m = WhatsappMessage::sole();
        $other = $this->customer(['ai_allowance' => 10]);
        $pid = $other['campaign']->public_id;

        $this->get($other['campaign']->fresh()->publicUrl().'?wa='.$m->review_guid)->assertOk()->assertDontSee($m->review_guid);
        $uuid = $this->postJson(route('qr.start', $pid), ['language' => 'en', 'wa' => $m->review_guid])->json('session');
        $this->assertNull(FeedbackSession::where('uuid', $uuid)->value('whatsapp_message_id'));
        $uuid = $this->postJson(route('qr.start', $c['campaign']->public_id), ['language' => 'en', 'wa' => '00000000-0000-4000-8000-000000000000'])->json('session');
        $this->assertNull(FeedbackSession::where('uuid', $uuid)->value('whatsapp_message_id'));
        $this->assertNull($m->fresh()->review_opened_at);
    }

    /* ------------------------------------------------------------------ 6. share link popup on WhatsApp clients */

    public function test_whatsapp_clients_page_has_the_share_popup(): void
    {
        $this->fakeMeta();
        $c = $this->trialCustomer();
        $page = $this->actingAs($c['user'])->get(route('whatsapp.clients'))->assertOk();
        $page->assertSee('<dialog x-ref="share"', false)->assertSee('action="'.route('whatsapp.send', $c['profile']).'"', false)
            ->assertSee('Direct Google review')->assertDontSee('href="'.route('profiles.index').'" class="btn-primary"', false);

        // A failed send from this page comes back to this page with the popup open.
        $this->share($c, '123')->assertRedirect(route('whatsapp.clients'))->assertSessionHasErrors('mobile', null, 'whatsapp');
    }

    /* ------------------------------------------------------------------ 7. hidden business menu items */

    public function test_business_menu_hides_items_but_pages_and_admin_menu_still_work(): void
    {
        $labels = collect(Navigation::for('customer'))->flatten(1)->pluck(0)->all();
        foreach (Navigation::HIDDEN_FOR_BUSINESS as $hidden) {
            $this->assertNotContains($hidden, $labels);
        }
        $this->assertContains('WhatsApp Clients', $labels);
        $this->assertContains('Feedback & Reviews', $labels);

        $c = $this->customer(['ai_allowance' => 10]);
        $this->actingAs($c['user'])->get(route('dashboard'))->assertOk()->assertDontSee('AI Usage')->assertDontSee('API Access');
        // (Analytics uses MySQL date functions, so it is opened on MySQL only.)
        foreach (['ai-usage', 'feedback.drafts', 'campaigns.index', 'questionnaire.index', 'api-keys.index', 'whatsapp.usage'] as $route) {
            $this->assertLessThan(400, $this->get(route($route))->status(), $route); // some pages redirect to their first item
        }
        $this->assertNotEmpty(Navigation::for('admin'));
    }

    /* ------------------------------------------------------------------ 8. full review popup */

    public function test_full_review_opens_in_a_popup(): void
    {
        $c = $this->customer(['ai_allowance' => 10]);
        $svc = app(\App\Services\PublicReviewService::class);
        $s = $svc->start($c['campaign'], 'en', null, '1.2.3.4');
        $q = $c['campaign']->activeVersion->questions;
        $long = str_repeat('Very gentle and careful cleaning. ', 12);
        $svc->submit($s, [$q[0]->id => 5, $q[1]->id => 'Helpful'], $long, null, 'Asha');

        $this->actingAs($c['user'])->get(route('feedback.index'))->assertOk()->assertSee('View full review')->assertSee('open-review');
        $partial = $this->get(route('feedback.show', $s), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
        $partial->assertSee('Asha')->assertSee(trim($long))->assertDontSee('<html', false)
            ->assertDontSee('Review drafts')->assertDontSee('What the customer did'); // popup: no drafts / activity
        $this->get(route('feedback.show', $s))->assertOk()->assertSee('<html', false)->assertSee('Review drafts'); // the full page keeps them

        $this->actingAsAdmin()->get(route('admin.feedback.index'))->assertOk()->assertSee('View full review');
        $this->get(route('admin.feedback.show', $s), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('Asha')->assertDontSee('<html', false);
    }

    /* ------------------------------------------------------------------ follow-up: signup fields, business form, resend */

    private function signupForm(array $extra = []): array
    {
        return $extra + ['name' => 'Asha Patel', 'business_name' => 'Asha Salon', 'email' => uniqid().'@salon.test', 'mobile' => '9'.random_int(100000000, 999999999),
            'password' => 'Password1234', 'password_confirmation' => 'Password1234', 'accept_terms' => 1, 'accept_privacy' => 1];
    }

    public function test_signup_has_optional_city_state_country_and_gst(): void
    {
        Setting::put('google.customer_access', false);
        $this->get(route('register'))->assertOk()->assertSee('name="city"', false)->assertSee('name="state"', false)
            ->assertSee('name="country"', false)->assertSee('name="gstin"', false)
            ->assertSeeInOrder(['name="name"', 'name="business_name"', 'name="mobile"', 'name="email"', 'name="gstin"', 'name="city"', 'name="state"', 'name="country"', 'name="password"', 'name="password_confirmation"'], false);

        // Free trial signup without them.
        $this->post(route('register'), $this->signupForm())->assertSessionHasNoErrors();
        auth('web')->logout();

        // With them (GST number must be valid and match the state).
        $this->post(route('register'), $this->signupForm(['state' => 'Gujarat', 'gstin' => '24AAAAA0000A1Z5']))->assertSessionHasErrors('gstin');
        $gst = '24AAAAA0000A1Z'.\App\Support\Gstin::checksum('24AAAAA0000A1Z');
        $this->post(route('register'), $this->signupForm(['city' => 'Surat', 'state' => 'Gujarat', 'country' => 'India', 'gstin' => strtolower($gst), 'email' => 'gst@salon.test']))->assertSessionHasNoErrors();
        $account = \App\Models\User::where('email', 'gst@salon.test')->sole()->businessAccount;
        $this->assertSame(['Surat', 'Gujarat', 'India', $gst], [$account->city, $account->state, $account->country, $account->gstin]);

        // The business form no longer asks Country / Website; a new business gets the signup location.
        $user = $account->owner->forceFill(['email_verified_at' => now(), 'terms_accepted_at' => now()]);
        $user->save();
        $this->actingAs($user)->get(route('onboarding.show', 1))->assertOk()->assertDontSee('name="country"', false)->assertDontSee('name="website"', false);
        $this->post(route('onboarding.store', 1), ['name' => 'Asha Salon', 'custom_industry' => 'Salon', 'preferred_language' => 'en'])->assertSessionHasNoErrors();
        $p = $account->profiles()->sole();
        $this->assertSame(['Surat', 'Gujarat', 'India'], [$p->city, $p->state, $p->country]);

        // Billing details are filled with the GST number and state from signup.
        $prefill = \App\Http\Controllers\Customer\BillingProfileController::prefill($account->fresh());
        $this->assertSame([$gst, true, '24', 'Surat'], [$prefill->gstin, $prefill->is_registered, $prefill->state_code, $prefill->city]);
    }

    public function test_client_list_has_no_status_or_delete_and_resend_sends_again(): void
    {
        $this->fakeMeta();
        $c = $this->trialCustomer();
        $this->share($c, '9876543210')->assertSessionHasNoErrors();
        $client = \App\Models\WhatsappClient::sole();
        $page = $this->actingAs($c['user'])->get(route('whatsapp.clients'))->assertOk();
        $page->assertDontSee('<th>Status</th>', false)->assertDontSee('>Delete<', false)->assertSee('Resend WhatsApp');

        // Not twice within 24 hours (existing rule), shown on the list.
        $this->from(route('whatsapp.clients'))->post(route('whatsapp.clients.resend', $client))->assertRedirect(route('whatsapp.clients'))->assertSessionHasErrors('mobile', null, 'whatsapp');
        $this->travel(25)->hours();
        $this->from(route('whatsapp.clients'))->post(route('whatsapp.clients.resend', $client))->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertSame(2, $client->messages()->count());
        $this->assertSame(3, app(WhatsappCredits::class)->available($c['account']->id));
    }

    public function test_terms_acceptance_sends_a_confirmation_mail_with_cc(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        config(['apollo.terms_acceptance_cc' => 'owner@example.test, not-an-email']);
        Setting::put('google.customer_access', false);

        // Customer: signup.
        $this->post(route('register'), $this->signupForm(['email' => 'new@salon.test']))->assertSessionHasNoErrors();
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\TermsAcceptedMail::class, fn ($m) => $m->hasTo('new@salon.test') && $m->hasCc('owner@example.test')
            && count($m->cc) === 1 && $m->portal === 'Business' && $m->company === 'Asha Salon');
        auth('web')->logout();

        // Reseller: the terms page after the first login.
        [, $ru] = $this->reseller();
        $ru->forceFill(['terms_accepted_at' => null])->save();
        $this->actingAs($ru, 'reseller')->post(route('reseller.terms.accept'), ['accept_terms' => 1, 'accept_privacy' => 1]);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\TermsAcceptedMail::class, fn ($m) => $m->hasTo($ru->email) && $m->hasCc('owner@example.test') && $m->portal === 'Reseller');
        $this->assertNotNull($ru->fresh()->terms_accepted_at);

        // The email renders.
        $html = (new \App\Mail\TermsAcceptedMail('Asha', 'Business', 'Asha Salon', 'a@b.test', '18 Dec 2026, 03:10 PM IST', '1.2.3.4', [['title' => 'Terms', 'version' => '2', 'url' => 'https://x.test/terms']]))->render();
        $this->assertStringContainsString('Terms &amp; Conditions', $html);
    }
}
