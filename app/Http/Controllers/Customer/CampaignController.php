<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\ReviewCampaign;
use App\Services\CampaignService;
use App\Services\Qr\QrCodeService;
use App\Services\Questionnaire\TemplateSelector;
use App\Services\Subscription\CustomerPlanVisibility;
use App\Services\Subscription\EntitlementService;
use App\Support\SafeRedirect;
use Illuminate\Http\Request;

class CampaignController extends Controller
{
    public function __construct(private CampaignService $service, private EntitlementService $entitlements, private CustomerPlanVisibility $plans) {}

    public function index()
    {
        $campaigns = current_business()->campaigns()->with('profile')->latest()->get()
            ->each(fn ($c) => $this->plans->apply($c));

        return view('customer.campaigns.index', compact('campaigns'));
    }

    public function create(TemplateSelector $templates)
    {
        $profiles = current_business()->profiles()->with('industry')->get();

        return view('customer.campaigns.form', [
            'campaign' => new ReviewCampaign(['brand_color' => '#4f46e5']), 'profiles' => $profiles,
            // Which questions each business will start with (shown live when the business is picked).
            'defaults' => $profiles->mapWithKeys(fn ($p) => [$p->id => ($t = $templates->defaultFor($p)) ? ['name' => $t->name, 'scope' => $t->targetLabel()] : null]),
        ]);
    }

    private function rules(): array
    {
        return [
            'name' => 'required|string|max:120', 'welcome_message' => 'nullable|string|max:500', 'thank_you_message' => 'nullable|string|max:500',
            'brand_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'], 'languages' => 'nullable|array', 'languages.*' => 'in:'.implode(',', array_keys(config('apollo.supported_languages'))),
            'ai_settings.review_length' => 'nullable|in:short,medium,long',
            'google_review_url' => ['nullable', 'string', fn ($a, $v, $f) => $v && ! SafeRedirect::isAllowedGoogleReviewUrl($v) ? $f('Enter a valid https Google review link.') : null],
            'items' => 'nullable|array', 'items.*' => 'integer',
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules() + ['business_profile_id' => 'required|integer']);
        $profile = current_business()->profiles()->findOrFail($data['business_profile_id']);
        $campaign = $this->service->create(current_business(), $profile, collect($data)->except(['business_profile_id', 'items'])->all());
        $draft = $campaign->draftVersion();

        return redirect()->route('questionnaire.edit', $campaign)->with('status', $draft->isAutoTemplate()
            ? "Campaign created with the default “{$draft->template?->name}” questions for this business. Review them, then click Publish."
            : 'Campaign created. Now set up its questions.');
    }

    public function show(ReviewCampaign $campaign, \App\Services\Whatsapp\ReviewRequestService $requests, \App\Services\Whatsapp\WhatsappCredits $credits)
    {
        $this->own($campaign);
        $campaign->load('profile.campaigns', 'activeVersion.questions');
        // "Send on WhatsApp" opens the same Share review link popup as Business Profiles.
        $shareCampaign = $requests->campaignFor($campaign->profile);

        return view('customer.campaigns.show', [
            'campaign' => $campaign,
            'subscription' => $this->plans->apply($campaign)->subscription,
            'current' => $this->entitlements->currentFor($campaign),
            'qr' => app(QrCodeService::class)->dataUri($campaign, 400),
            'share' => ['campaign' => $shareCampaign, 'google' => \App\Services\Whatsapp\ReviewRequestService::googleUrl($campaign->profile, $shareCampaign) !== null],
            'credits' => $credits->customerSummary($campaign->business_account_id),
        ]);
    }

    public function edit(ReviewCampaign $campaign)
    {
        $this->own($campaign);

        return view('customer.campaigns.form', ['campaign' => $campaign->load('productsServices'), 'profiles' => current_business()->profiles, 'items' => $campaign->profile->productsServices]);
    }

    public function update(Request $request, ReviewCampaign $campaign)
    {
        $this->own($campaign);
        $data = $request->validate($this->rules());
        $campaign->update(collect($data)->except('items')->all());
        if (isset($data['items'])) {
            $campaign->productsServices()->sync($campaign->profile->productsServices()->whereIn('id', $data['items'])->pluck('id'));
        }

        return back()->with('status', 'Campaign updated. The printed QR keeps working.');
    }

    public function status(ReviewCampaign $campaign, string $status)
    {
        $this->own($campaign);
        if ($status === 'activate') {
            $result = $this->service->activate($campaign);
            if ($result === 'needs_purchase') {
                return redirect()->route('checkout', ['plan' => 'pick', 'campaign' => $campaign->id])->with('status', 'Choose a plan for this QR campaign to activate it.');
            }

            return back()->with('status', $result === 'trial_started' ? 'Activated — your free trial has started.' : 'Campaign activated.');
        }
        try {
            $this->service->setStatus($campaign, $status === 'pause' ? 'paused' : 'archived');
        } catch (\DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('status', 'Campaign '.($status === 'pause' ? 'paused' : 'archived').'.');
    }

    public function qr(ReviewCampaign $campaign, string $format, QrCodeService $qr)
    {
        $this->own($campaign);
        $name = 'apollo-review-qr-'.$campaign->public_id;

        return match ($format) {
            'png' => response($qr->png($campaign), 200, ['Content-Type' => 'image/png', 'Content-Disposition' => "attachment; filename={$name}.png"]),
            'svg' => response($qr->svg($campaign), 200, ['Content-Type' => 'image/svg+xml', 'Content-Disposition' => "attachment; filename={$name}.svg"]),
            'pdf' => response($qr->posterPdf($campaign), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "attachment; filename={$name}.pdf"]),
        };
    }

    public function artwork(ReviewCampaign $campaign, QrCodeService $qr)
    {
        $this->own($campaign);

        return response($qr->printArtworkPdf($campaign, ['business_name' => $campaign->profile->name, 'logo_path' => $campaign->profile->logo_path, 'headline' => 'Share Your Experience', 'subline' => 'Scan to tell us how we did']), 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename=print-artwork-'.$campaign->public_id.'.pdf',
        ]);
    }
}
