<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\PolicyPage;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\WhatsappClient;
use App\Models\WhatsappMessage;
use App\Services\BusinessDeletionService;
use App\Services\Whatsapp\WhatsappCloud;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsappAndPolicyDraftTest extends TestCase
{
    /** The approved Meta template 1906124394035266, with the dynamic button this feature needs. */
    private const TEMPLATE = ['name' => 'alerts', 'language' => 'en_US', 'status' => 'APPROVED', 'components' => [
        ['type' => 'HEADER', 'format' => 'TEXT', 'text' => 'Hii {{1}}!'],
        ['type' => 'BODY', 'text' => "We would love to hear about your experience with us.\n\nMyAi Review\nHave A Nice Day"],
        ['type' => 'BUTTONS', 'buttons' => [['type' => 'URL', 'text' => 'Share Your Review', 'url' => 'http://localhost/w/{{1}}']]],
    ]];

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost', 'whatsapp.meta' => ['access_token' => 'T', 'phone_number_id' => '555', 'app_secret' => 'S', 'verify_token' => 'V', 'api_version' => 'v23.0', 'timeout' => 20]]);
    }

    private function fakeMeta(array $template = self::TEMPLATE, ?array $error = null): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'graph.facebook.com/v23.0/1906124394035266*' => Http::response($template),
            'graph.facebook.com/v23.0/555?*' => Http::response(['display_phone_number' => '+91 90000 00000', 'verified_name' => 'Apollo', 'quality_rating' => 'GREEN', 'health_status' => ['can_send_message' => 'BLOCKED', 'entities' => [
                ['entity_type' => 'PHONE_NUMBER', 'can_send_message' => 'AVAILABLE'],
                ['entity_type' => 'WABA', 'can_send_message' => 'BLOCKED', 'errors' => [['error_code' => 141006, 'error_description' => 'There is an error with the payment method.', 'possible_solution' => 'Add a new payment method.']]],
            ]]]),
            'graph.facebook.com/v23.0/555/messages' => $error ? Http::response(['error' => $error], 400) : Http::sequence()->push(['messages' => [['id' => 'wamid.1']]])->push(['messages' => [['id' => 'wamid.2']]]),
        ]);
    }

    /** A customer with a WhatsApp message package. */
    private function business(): array
    {
        $c = $this->customer(['ai_allowance' => 5]);
        $this->giveWhatsappCredits($c['account']);

        return $c;
    }

    private function share(array $c, array $data = [])
    {
        return $this->actingAs($c['user'])->from(route('profiles.index'))->post(route('whatsapp.send', $c['profile']),
            $data + ['share_profile' => $c['profile']->id, 'client_name' => 'Kush', 'mobile' => '+91 98765 43210', 'review_type' => 'ai', 'consent' => 1]);
    }

    public function test_ai_review_message_is_sent_recorded_and_opens_the_qr_page(): void
    {
        $this->fakeMeta();
        $c = $this->business();
        $this->actingAs($c['user'])->get(route('profiles.index'))->assertOk()->assertSee('Share review link')->assertSee('Direct Google review');
        $this->share($c)->assertRedirect(route('profiles.index'))->assertSessionHasNoErrors()->assertSessionHas('status');

        $m = WhatsappMessage::with('client')->sole();
        $this->assertSame(['Kush', '9876543210', 'sent', 'wamid.1'], [$m->client->name, $m->client->mobile, $m->status, $m->wa_message_id]);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/555/messages') && $r['to'] === '+919876543210' && $r['template'] === [
            'name' => 'alerts', 'language' => ['code' => 'en_US'], 'components' => [
                ['type' => 'header', 'parameters' => [['type' => 'text', 'text' => 'Kush']]],
                ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [['type' => 'text', 'text' => $m->token]]],
            ]]);
        // The review page gets the message's unique tracking GUID (WhatsApp review tracking, 18 Dec 2026).
        $this->get('/w/'.$m->token)->assertRedirect($c['campaign']->fresh()->publicUrl().'?wa='.$m->review_guid);
        $this->assertNotNull($m->fresh()->opened_at);
        $this->get(route('whatsapp.clients'))->assertOk()->assertSee('Kush')->assertSee('+919876543210');
        $this->actingAsAdmin()->get(route('admin.whatsapp.index', ['check' => 1]))->assertOk()->assertSee('Ready to send')->assertSee('Kush')
            ->assertSee('+91 90000 00000')->assertSee('WhatsApp account: There is an error with the payment method.')->assertSee('No delivery report received yet')->assertSee('Awaiting Delivery');
    }

    public function test_sends_by_name_when_the_token_cannot_read_templates(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'graph.facebook.com/v23.0/1906124394035266*' => Http::response(['error' => ['code' => 100, 'message' => 'Unsupported get request']], 400),
            'graph.facebook.com/v23.0/555?*' => Http::response(['error' => ['code' => 10, 'message' => 'No permission']], 400),
            'graph.facebook.com/v23.0/555/messages' => Http::response(['messages' => [['id' => 'wamid.9']]]),
        ]);
        // Unreadable template: the button might open another website, so nothing goes out.
        $c = $this->business();
        $this->share($c)->assertSessionHasErrorsIn('whatsapp', 'whatsapp');
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/messages'));
        $this->actingAsAdmin()->get(route('admin.whatsapp.index', ['check' => 1]))->assertOk()->assertSee('cannot check which website the button opens');

        config(['whatsapp.templates.review_request.button_confirmed' => true]);
        $this->actingAs($c['user'], 'web');
        $this->share($c)->assertSessionHasNoErrors();
        $token = WhatsappMessage::where('status', 'sent')->sole()->token;
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/messages') && $r['template'] === ['name' => 'alerts', 'language' => ['code' => 'en_US'], 'components' => [
            ['type' => 'header', 'parameters' => [['type' => 'text', 'text' => 'Kush']]],
            ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [['type' => 'text', 'text' => $token]]],
        ]]);
        $this->actingAsAdmin()->get(route('admin.whatsapp.index', ['check' => 1]))->assertOk()->assertSee('alerts')->assertSee('could not be checked');
    }

    public function test_direct_review_opens_this_profiles_google_page(): void
    {
        $this->fakeMeta();
        $c = $this->business();
        $this->share($c, ['review_type' => 'direct'])->assertSessionHasNoErrors();
        $this->get('/w/'.WhatsappMessage::sole()->token)->assertRedirect('https://g.page/r/test/review');
        $this->get('/w/aaaaaaaaaaaaaa')->assertNotFound();

        $c['profile']->update(['google_review_url' => null]);
        $this->share($c, ['review_type' => 'direct', 'mobile' => '9876500001'])->assertSessionHasErrorsIn('whatsapp', 'review_type');
    }

    public function test_invalid_input_and_other_businesses_are_refused(): void
    {
        $this->fakeMeta();
        $c = $this->business();
        $this->share($c, ['mobile' => '12345'])->assertSessionHasErrorsIn('whatsapp', 'mobile');
        $this->get(route('profiles.index'))->assertSee('Enter a valid 10-digit Indian mobile number.');
        $this->share($c, ['consent' => 0])->assertSessionHasErrorsIn('whatsapp', 'consent');
        $other = $this->business();
        $this->actingAs($other['user'])->post(route('whatsapp.send', $c['profile']), [])->assertNotFound();
        Subscription::whereKey($c['subscription']->id)->update(['expires_at' => now()->subDay(), 'status' => 'expired']);
        $this->share($c)->assertSessionHasErrorsIn('whatsapp', 'whatsapp');
        $this->assertSame(0, WhatsappMessage::count());
    }

    public function test_no_double_send_and_no_send_without_credits(): void
    {
        $this->fakeMeta();
        $c = $this->customer(['ai_allowance' => 5]);
        $this->giveWhatsappCredits($c['account'], 1);
        $this->share($c)->assertSessionHasNoErrors();
        $this->share($c)->assertSessionHasErrorsIn('whatsapp', 'mobile');
        $this->share($c, ['mobile' => '9876500001'])->assertSessionHasErrorsIn('whatsapp', 'whatsapp');
        $this->assertSame(1, WhatsappMessage::count());
    }

    public function test_failed_send_keeps_the_client_and_can_be_retried(): void
    {
        $this->fakeMeta(error: ['code' => 190, 'message' => 'Access token expired']);
        $c = $this->business();
        $this->share($c)->assertSessionHasErrorsIn('whatsapp', 'whatsapp');
        $this->assertSame(1, WhatsappClient::count());
        $this->assertSame(['failed', '190'], [WhatsappMessage::sole()->status, WhatsappMessage::sole()->error_code]);
        $this->get(route('profiles.index'))->assertSee('The client is saved, but the message was not sent')->assertSee('Access token expired (code 190)')->assertSee('update WHATSAPP_TOKEN');
        // The WhatsApp status column was removed from the business's client list (18 Dec 2026); Admin still sees the error.
        $this->get(route('whatsapp.clients'))->assertOk()->assertDontSee('Access token expired');
        $this->share($c)->assertSessionHasErrorsIn('whatsapp', 'whatsapp'); // not blocked as "already sent"
        $this->assertSame(2, WhatsappMessage::count());
    }

    public function test_missing_settings_are_named_and_details_can_be_hidden(): void
    {
        config(['whatsapp.meta.phone_number_id' => '']);
        $c = $this->business();
        $this->share($c);
        $this->get(route('profiles.index'))->assertSee('Missing in .env: WHATSAPP_PHONE_NUMBER_ID.');

        config(['whatsapp.meta.phone_number_id' => '555']);
        $this->fakeMeta(error: ['code' => 190, 'message' => 'Access token expired']);
        Setting::put('whatsapp.show_error_details', false);
        $this->share($c);
        $this->get(route('profiles.index'))->assertSee('contact support')->assertDontSee('Access token expired');
    }

    public function test_fixed_button_is_reported_instead_of_sending_a_wrong_link(): void
    {
        $t = self::TEMPLATE;
        $t['components'][2]['buttons'][0]['url'] = 'https://myaireviews.in/';
        $this->fakeMeta($t);
        $this->share($this->business())->assertSessionHasErrorsIn('whatsapp', 'whatsapp');
        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/messages'));
        $this->actingAsAdmin()->get(route('admin.whatsapp.index', ['check' => 1]))->assertOk()->assertSee('change the button URL type to Dynamic');
    }

    public function test_named_variables_and_root_button_address(): void
    {
        $out = WhatsappCloud::components(['components' => [
            ['type' => 'HEADER', 'format' => 'TEXT', 'text' => 'Hii {{customer_name}}!'], ['type' => 'BODY', 'text' => 'From {{business_name}}'],
            ['type' => 'BUTTONS', 'buttons' => [['type' => 'URL', 'url' => 'https://www.myaireviews.in/{{1}}']]],
        ]], ['customer_name' => "Kush\n Shah", 'business_name' => 'Smile', 'review_link' => 'https://myaireviews.in/w/abc']);
        $this->assertSame(['type' => 'text', 'parameter_name' => 'customer_name', 'text' => 'Kush Shah'], $out[0]['parameters'][0]);
        $this->assertSame('business_name', $out[1]['parameters'][0]['parameter_name']);
        $this->assertSame('w/abc', $out[2]['parameters'][0]['text']);
    }

    public function test_webhook_updates_delivery_and_stop_applies_everywhere(): void
    {
        $this->fakeMeta();
        $c = $this->business();
        $this->share($c);
        $this->get('/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=V&hub.challenge=42')->assertOk()->assertSee('42');
        $this->get('/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=bad&hub.challenge=42')->assertForbidden();

        $hook = function (array $value, string $secret = 'S') {
            $body = json_encode(['entry' => [['changes' => [['value' => $value]]]]]);

            return $this->call('POST', '/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, $secret)], $body);
        };
        $hook(['statuses' => [['id' => 'wamid.1', 'status' => 'read']]], 'wrong')->assertForbidden();
        $hook(['statuses' => [['id' => 'wamid.1', 'status' => 'read']]])->assertOk();
        $hook(['statuses' => [['id' => 'wamid.1', 'status' => 'delivered']]])->assertOk();
        $this->assertSame('read', WhatsappMessage::sole()->status);

        $hook(['messages' => [['from' => '919876543210', 'text' => ['body' => 'Stop']]]])->assertOk();
        $this->share($this->business())->assertSessionHasErrorsIn('whatsapp', 'mobile');
        $this->actingAsAdmin()->get(route('admin.whatsapp.index', ['check' => 1]))->assertSee('Delivery reports are arriving');
    }

    public function test_business_cannot_delete_a_client_but_can_resend(): void
    {
        $this->fakeMeta();
        $c = $this->business();
        $this->share($c);
        $client = WhatsappClient::sole();
        // Deleting from the list was removed (18 Dec 2026).
        $this->actingAs($c['user'])->delete('/whatsapp-clients/'.$client->id)->assertStatus(404); // no such route any more
        $this->get(route('whatsapp.clients'))->assertOk()->assertDontSee('>Delete<', false)->assertSee('Resend WhatsApp');
        $this->assertSame([1, 1], [WhatsappClient::count(), WhatsappMessage::count()]);
        $this->actingAs($this->business()['user'])->post(route('whatsapp.clients.resend', $client))->assertNotFound();
    }

    public function test_marketing_limit_is_explained_and_not_retried_within_a_day(): void
    {
        $this->fakeMeta();
        $c = $this->business();
        $this->share($c);
        $m = WhatsappMessage::sole();
        $body = json_encode(['entry' => [['changes' => [['value' => ['statuses' => [['id' => 'wamid.1', 'status' => 'failed', 'errors' => [['code' => 131049, 'title' => 'Not delivered to maintain healthy ecosystem engagement.']]]]]]]]]]);
        $this->call('POST', '/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'S')], $body)->assertOk();
        $this->assertSame(['failed', '131049'], [$m->fresh()->status, $m->fresh()->error_code]);
        $this->actingAs($c['user'])->get(route('whatsapp.clients'))->assertOk()->assertDontSee('healthy ecosystem engagement'); // no status column any more

        $this->share($c)->assertSessionHasErrorsIn('whatsapp', 'mobile');
        $this->travel(25)->hours();
        $this->share($c)->assertSessionHasNoErrors();
    }

    public function test_message_held_by_meta_is_shown_until_delivered(): void
    {
        Http::preventStrayRequests();
        Http::fake(['graph.facebook.com/v23.0/1906124394035266*' => Http::response(self::TEMPLATE), 'graph.facebook.com/v23.0/555/messages' => Http::response(['messages' => [['id' => 'wamid.5', 'message_status' => 'held_for_quality_assessment']]])]);
        $c = $this->business();
        $this->share($c)->assertSessionHasNoErrors();
        $this->assertSame(WhatsappMessage::HELD, WhatsappMessage::sole()->error);
        WhatsappMessage::sole()->applyStatus('delivered');
        $this->assertNull(WhatsappMessage::sole()->error);
        $this->get(route('whatsapp.clients'))->assertOk()->assertDontSee('Meta is holding this message'); // no status column any more
    }

    public function test_number_formats(): void
    {
        $this->fakeMeta();
        $c = $this->business();
        foreach (['09876543210', '91 98765-43210', '+919876543210'] as $ok) {
            $this->assertSame('+919876543210', WhatsappCloud::international(\App\Support\Mobile::normalize($ok)));
        }
        foreach (['1234567890', '+14155550123', '98765', '+44 7911 123456', 'abc'] as $bad) {
            $this->share($c, ['mobile' => $bad])->assertSessionHasErrorsIn('whatsapp', 'mobile');
        }
        $this->assertSame(0, WhatsappMessage::count());
    }

    public function test_deleting_the_profile_removes_its_clients(): void
    {
        $this->fakeMeta();
        $c = $this->business();
        $this->share($c);
        app(BusinessDeletionService::class)->deleteProfile($c['profile']);
        $this->assertSame([0, 0], [WhatsappClient::count(), WhatsappMessage::count()]);
    }

    public function test_policy_draft_is_loaded_completed_and_published(): void
    {
        $this->actingAsAdmin();
        $terms = PolicyPage::where('slug', 'terms-and-conditions')->first();
        $this->get(route('termscondition'))->assertOk();
        $this->get(route('admin.policies.edit', $terms))->assertOk()->assertSee('Load ready draft');

        // From 21 Dec 2026 the draft is dynamic: {{placeholders}} are filled in on the website from the site settings.
        $draft = $this->get(route('admin.policies.edit', ['policy' => $terms, 'draft' => 1]))->assertOk()->viewData('draft');
        $this->assertStringContainsString('{{email_link}}', $draft);
        $this->assertStringNotContainsString('[ADD', $draft);
        $this->post(route('admin.policies.publish', $terms), ['content' => '<p>[ADD SUPPORT EMAIL]</p>', 'effective_date' => '2026-12-16'])->assertSessionHasErrors('content');

        foreach (['terms-and-conditions' => 'AI-generated replies', 'privacy-policy' => 'WhatsApp review requests', 'refund-and-cancellation-policy' => 'no payment is refunded'] as $slug => $text) {
            $policy = PolicyPage::where('slug', $slug)->first();
            $draft = $this->get(route('admin.policies.edit', ['policy' => $policy, 'draft' => 1]))->viewData('draft');
            $this->post(route('admin.policies.publish', $policy), ['content' => $draft, 'effective_date' => '2026-12-16'])->assertSessionHasNoErrors();
            $this->get(route('policy', $slug))->assertOk()->assertSee($text)->assertSee('Contact us page')->assertDontSee('{{')->assertDontSee('Draft template');
        }
        // The support email is set later: every published policy shows it at once, without a new version.
        $site = Page::where('key', 'site')->first();
        $site->update(['content' => ['address' => '1 Test Road, Ahmedabad 380001', 'support_email' => 'help@apollo.test', 'support_phone' => '9876543210'] + $site->content]);
        \Illuminate\Support\Once::flush();
        foreach (['terms-and-conditions', 'privacy-policy', 'refund-and-cancellation-policy'] as $slug) {
            $this->get(route('policy', $slug))->assertOk()->assertSee('help@apollo.test');
        }
        $this->get(route('termscondition'))->assertRedirect(route('policy', 'terms-and-conditions'));
        $this->get(route('privacypolicy'))->assertOk()->assertSee('help@apollo.test');
    }

    public function test_update_publishes_the_three_website_policies_without_missing_details(): void
    {
        $update = require database_path('migrations/2026_12_17_000002_publish_website_policies.php');
        $update->up();
        foreach (['terms-and-conditions' => 'not refundable', 'privacy-policy' => 'WhatsApp review requests', 'refund-and-cancellation-policy' => 'free trial'] as $slug => $text) {
            $this->get(route('policy', $slug))->assertOk()->assertSee($text)->assertSee('Version 2')->assertSee('/contact')
                ->assertDontSee('[ADD')->assertDontSee('{{')->assertDontSee('Draft template');
        }
        $this->get(route('home'))->assertOk()->assertSee(route('policy', 'refund-and-cancellation-policy'));
    }
}
