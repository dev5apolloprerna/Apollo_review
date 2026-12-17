<?php

namespace Tests\Feature;

use App\Models\GoogleAccount;
use App\Models\GoogleLocation;
use App\Models\GoogleReview;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleLoginAndReviewsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \App\Models\Setting::put('google.customer_access', true);
        config(['services.google.client_id' => 'cid', 'services.google.client_secret' => 'secret', 'services.openai.key' => 'sk-test']);
    }

    private function fakeGoogle(string $sub = 'g-123', string $email = 'owner@gmail.com', string $scope = 'openid email profile https://www.googleapis.com/auth/business.manage'): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory); // drop stubs from an earlier fake in the same test
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'at', 'refresh_token' => 'rt', 'expires_in' => 3600, 'scope' => $scope]),
            'openidconnect.googleapis.com/*' => Http::response(['sub' => $sub, 'email' => $email, 'email_verified' => true, 'name' => 'Riya Shah', 'picture' => 'https://lh3.googleusercontent.com/a/x']),
            'mybusinessaccountmanagement.googleapis.com/*' => Http::response(['accounts' => [['name' => 'accounts/1', 'accountName' => 'Riya']]]),
            'mybusinessbusinessinformation.googleapis.com/*' => Http::response(['locations' => [
                ['name' => 'locations/10', 'title' => 'Smile Dental', 'storefrontAddress' => ['addressLines' => ['CG Road'], 'locality' => 'Ahmedabad'], 'metadata' => ['placeId' => 'p1']],
                ['name' => 'locations/11', 'title' => 'Smile Dental Bopal', 'storefrontAddress' => ['locality' => 'Ahmedabad']],
            ]]),
            'mybusiness.googleapis.com/v4/accounts/1/locations/*/reviews*' => Http::response(['averageRating' => 4.5, 'totalReviewCount' => 2, 'reviews' => [
                ['name' => 'accounts/1/locations/10/reviews/r1', 'reviewId' => 'r1', 'reviewer' => ['displayName' => 'Amit Patel'], 'starRating' => 'FIVE',
                    'comment' => 'Painless root canal, very caring doctor.', 'createTime' => '2026-12-01T10:00:00Z', 'updateTime' => '2026-12-01T10:00:00Z'],
                ['name' => 'accounts/1/locations/10/reviews/r2', 'reviewId' => 'r2', 'reviewer' => ['displayName' => 'Neha'], 'starRating' => 'FOUR',
                    'createTime' => '2026-11-01T10:00:00Z', 'updateTime' => '2026-11-02T10:00:00Z', 'reviewReply' => ['comment' => 'Thanks!', 'updateTime' => '2026-11-02T10:00:00Z']],
            ]]),
        ]);
    }

    private function googleCallback(): \Illuminate\Testing\TestResponse
    {
        return $this->withSession(['google_oauth' => ['state' => 'st', 'mode' => 'login', 'user_id' => null, 'remember' => true]])
            ->get('/auth/google/callback?state=st&code=abc');
    }

    public function test_signup_form_is_replaced_by_google(): void
    {
        $this->get('/signup')->assertRedirect(route('login'));
        $this->post('/signup', ['email' => 'x@y.z'])->assertStatus(405);
        $this->get('/login')->assertOk()->assertSee('Continue with Google');
        $this->get('/auth/google')->assertRedirectContains('accounts.google.com/o/oauth2/v2/auth');
    }

    public function test_first_google_login_creates_account_and_syncs_profiles_and_reviews(): void
    {
        $this->fakeGoogle();
        $this->googleCallback()->assertRedirect(route('google.reviews.index'));

        $user = User::where('email', 'owner@gmail.com')->firstOrFail();
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertSame('g-123', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->password);
        $this->assertSame('owner', $user->role);

        $ga = GoogleAccount::firstOrFail();
        $this->assertSame('rt', $ga->refresh_token);
        $this->assertNotSame('rt', \DB::table('google_accounts')->value('refresh_token'), 'tokens are encrypted at rest');
        $this->assertSame(2, GoogleLocation::count());
        // The fake returns the same two reviews for both locations: one unreplied, one replied on Google, per location.
        $this->assertSame(1, GoogleReview::where('google_location_id', GoogleLocation::firstWhere('location_name', 'locations/10')->id)->where('has_reply', false)->count());
        $this->assertSame(4.5, (float) GoogleLocation::firstWhere('location_name', 'locations/10')->average_rating);
        $this->assertSame('google', GoogleReview::where('review_id', 'r2')->value('replied_via'));
    }

    public function test_google_login_links_existing_email_account(): void
    {
        $c = $this->customer();
        $this->fakeGoogle('g-999', $c['user']->email);
        $this->googleCallback()->assertRedirect();
        $this->assertAuthenticatedAs($c['user']->fresh(), 'web');
        $this->assertSame('g-999', $c['user']->fresh()->google_id);
        $this->assertSame(1, User::count());
    }

    public function test_referral_cookie_is_attributed_on_google_signup(): void
    {
        [$r] = $this->reseller();
        $this->fakeGoogle();
        $this->withCookie('apollo_ref', $r->code)->googleCallback()->assertRedirect();
        $this->assertSame($r->id, User::where('email', 'owner@gmail.com')->first()->businessAccount->currentReseller()->id);
    }

    public function test_popup_sign_in_posts_code_without_callback_url(): void
    {
        $this->fakeGoogle();
        $this->postJson('/auth/google/popup', ['code' => '4/0abc'], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJson(['redirect' => route('google.reviews.index')]);
        $this->assertAuthenticated('web');
        Http::assertSent(fn ($r) => str_contains($r->url(), 'oauth2.googleapis.com/token') && $r['redirect_uri'] === 'postmessage');
        $this->assertSame(1, GoogleAccount::count());
    }

    public function test_popup_without_refresh_token_asks_to_connect_again(): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'at', 'expires_in' => 3600, 'scope' => 'openid email https://www.googleapis.com/auth/business.manage']),
            'oauth2.googleapis.com/revoke' => Http::response([]),
            'openidconnect.googleapis.com/*' => Http::response(['sub' => 'g-1', 'email' => 'a@gmail.com', 'email_verified' => true, 'name' => 'A']),
        ]);
        $this->postJson('/auth/google/popup', ['code' => 'x'], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJson(['redirect' => route('google.connect')]);
        $this->assertAuthenticated('web');
        $this->assertSame(0, GoogleAccount::count());
        Http::assertSent(fn ($r) => str_contains($r->url(), '/revoke'));
    }

    public function test_connect_page_shows_popup_button(): void
    {
        [$user] = $this->signedInWithReview();
        $this->actingAs($user, 'web')->get(route('google.connect'))->assertOk()
            ->assertSee('Connect with Google')->assertSee('accounts.google.com/gsi/client', false)->assertSee(route('google.connect.popup'), false);
        $this->actingAs($user, 'web')->get(route('google.connect', ['redirect' => 1]))->assertRedirectContains('accounts.google.com');
    }

    public function test_invalid_state_is_rejected(): void
    {
        $this->withSession(['google_oauth' => ['state' => 'st', 'mode' => 'login']])->get('/auth/google/callback?state=other&code=abc')
            ->assertRedirect(route('login'))->assertSessionHasErrors('google');
        $this->assertGuest('web');
    }

    public function test_connecting_a_second_google_account_adds_more_profiles(): void
    {
        $this->fakeGoogle();
        $this->googleCallback();
        $user = User::firstWhere('email', 'owner@gmail.com');
        $this->fakeGoogle('g-456', 'branch@gmail.com');
        $this->actingAs($user, 'web')
            ->withSession(['google_oauth' => ['state' => 's2', 'mode' => 'connect', 'user_id' => $user->id]])
            ->get('/auth/google/callback?state=s2&code=xyz')->assertRedirect(route('google.locations.index'));
        $this->assertSame(2, GoogleAccount::where('business_account_id', $user->business_account_id)->count());
        $this->assertSame('g-123', $user->fresh()->google_id); // login identity unchanged
    }

    private function signedInWithReview(): array
    {
        $this->fakeGoogle();
        $this->googleCallback();
        $user = User::firstWhere('email', 'owner@gmail.com');
        $user->forceFill(['terms_accepted_at' => now()])->save();

        return [$user, GoogleReview::where('review_id', 'r1')->whereHas('location', fn ($q) => $q->where('location_name', 'locations/10'))->first()];
    }

    public function test_review_list_and_ai_reply_then_post_to_google(): void
    {
        [$user, $review] = $this->signedInWithReview();
        $this->actingAs($user, 'web')->get(route('google.reviews.index'))->assertOk()->assertSee('Amit Patel')->assertSee('Reply with AI');

        Http::fake([
            'api.openai.com/*' => Http::response(['status' => 'completed', 'usage' => ['input_tokens' => 10, 'output_tokens' => 20],
                'output_text' => json_encode(['reply' => 'Thank you, Amit, for choosing Smile Dental for your root canal. — Team Smile Dental'])]),
            'mybusiness.googleapis.com/v4/*/reply' => Http::response(['comment' => 'Posted reply', 'updateTime' => '2026-12-14T10:00:00Z']),
        ]);
        $this->actingAs($user, 'web')->post(route('google.reviews.ai', $review))->assertRedirect();
        $this->assertStringContainsString('Smile Dental', $review->fresh()->ai_reply_draft);
        $this->assertDatabaseHas('ai_usage_logs', ['request_type' => 'review_reply', 'status' => 'success', 'business_account_id' => $user->business_account_id]);

        $this->actingAs($user, 'web')->put(route('google.reviews.reply', $review), ['reply' => 'Posted reply'])->assertRedirect();
        $review->refresh();
        $this->assertTrue($review->has_reply);
        $this->assertSame('app', $review->replied_via);
        $this->assertNull($review->ai_reply_draft);
        Http::assertSent(fn ($r) => $r->method() === 'PUT' && str_ends_with($r->url(), 'accounts/1/locations/10/reviews/r1/reply') && $r['comment'] === 'Posted reply');
    }

    public function test_free_ai_reply_quota_then_no_credits(): void
    {
        [$user, $review] = $this->signedInWithReview();
        \App\Models\Setting::updateOrCreate(['key' => 'google.free_ai_replies_per_month'], ['value' => 0]);
        \Illuminate\Support\Facades\Cache::forget('apollo.settings');
        $this->actingAs($user, 'web')->post(route('google.reviews.ai', $review))->assertSessionHasErrors('ai');
        $this->assertNull($review->fresh()->ai_reply_draft);
    }

    public function test_other_business_cannot_touch_my_reviews(): void
    {
        [, $review] = $this->signedInWithReview();
        $other = $this->customer();
        $other['user']->forceFill(['terms_accepted_at' => now()])->save();
        $this->actingAs($other['user'], 'web')->post(route('google.reviews.ai', $review))->assertForbidden();
        $this->actingAs($other['user'], 'web')->put(route('google.reviews.reply', $review), ['reply' => 'x y'])->assertForbidden();
        $this->actingAs($other['user'], 'web')->get(route('google.reviews.index'))->assertOk()->assertDontSee('Amit Patel');
    }

    public function test_hidden_google_login_shows_the_email_signup_instead(): void
    {
        \App\Models\Setting::put('google.customer_access', false);
        $this->get('/login')->assertOk()->assertDontSee('Continue with Google')->assertDontSee('accounts.google.com')->assertSee('Create your account');
        $this->get('/signup')->assertOk()->assertSee('name="business_name"', false);

        [$r] = $this->reseller();
        $data = ['name' => 'Riya', 'business_name' => 'Riya Salon', 'email' => 'Riya@Example.com', 'mobile' => '+91 98765 43210', 'password' => 'Password1234', 'password_confirmation' => 'Password1234', 'referral_code' => $r->code];
        $this->post('/signup', $data)->assertSessionHasErrors(['accept_terms', 'accept_privacy']);
        $this->post('/signup', $data + ['accept_terms' => 1, 'accept_privacy' => 1])->assertSessionHasNoErrors()->assertRedirect(route('verification.notice'));
        $user = User::where('email', 'riya@example.com')->sole();
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertTrue($r->fresh()->ownsCustomer($user->business_account_id));
        \Illuminate\Support\Facades\Notification::assertSentToTimes($user, \App\Notifications\VerifyEmailAddress::class, 1);

        $c = $this->customer([]);
        $this->actingAs($c['user'], 'web')->get(route('settings'))->assertOk()->assertDontSee('Google Profiles')->assertDontSee('Unreplied Reviews')->assertDontSee('Manage Google accounts');
    }
}
