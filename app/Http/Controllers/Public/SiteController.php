<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\AiAllowancePackage;
use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\ContactEnquiry;
use App\Models\Faq;
use App\Models\Industry;
use App\Models\Page;
use App\Models\PhysicalProduct;
use App\Models\PolicyPage;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Models\Testimonial;
use App\Services\Billing\PricingService;
use Illuminate\Http\Request;

class SiteController extends Controller
{
    private function page(string $key): array
    {
        return Page::where('key', $key)->first()?->content ?? [];
    }

    private function common(): array
    {
        return [
            'trial' => ['days' => Setting::int('trial.days', 7), 'ai' => Setting::int('trial.ai_generations', 5), 'enabled' => Setting::bool('trial.enabled', true)],
            'footerPolicies' => PolicyPage::where('is_published', true)->where('show_in_footer', true)->orderBy('sort_order')->get(['title', 'slug']),
            'site' => $this->page('site'),
        ];
    }

    public function home(PricingService $pricing)
    {
        return view('public.home', $this->common() + [
            'content' => $this->page('home'),
            'plans' => $this->plans($pricing),
            'industries' => Industry::where('is_active', true)->orderBy('sort_order')->get(),
            'stand' => PhysicalProduct::where('is_available', true)->first(),
            'faqs' => Faq::where('is_active', true)->where('audience', 'general')->orderBy('sort_order')->take(6)->get(),
            'posts' => Blog::live()->latest('published_at')->latest('id')->take(3)->get(),
            // Only verified, genuine testimonials are ever displayed — none are seeded.
            'testimonials' => Testimonial::where('is_active', true)->where('is_verified', true)->latest()->take(6)->get(),
        ]);
    }

    private function plans(PricingService $pricing)
    {
        return SubscriptionPlan::where('is_active', true)->where('is_public', true)->where('kind', 'standard')->orderBy('sort_order')->get()
            ->filter(fn ($p) => $p->offer_customer_limit === null || $pricing->offerLive($p))
            ->map(fn ($p) => $p->setAttribute('display_price', $pricing->planPrice($p)));
    }

    public function features()
    {
        return view('public.page', $this->common() + ['content' => $this->page('features'), 'view' => 'features']);
    }

    public function how()
    {
        return view('public.page', $this->common() + ['content' => $this->page('how_it_works'), 'view' => 'how']);
    }

    public function pricing(PricingService $pricing)
    {
        return view('public.pricing', $this->common() + [
            'plans' => $this->plans($pricing),
            'qrPlans' => SubscriptionPlan::where('is_active', true)->where('is_public', true)->where('kind', 'additional_qr')->orderBy('sort_order')->get(),
            'aiPackages' => AiAllowancePackage::where('is_active', true)->orderBy('sort_order')->get(),
            'stand' => PhysicalProduct::where('is_available', true)->first(),
            'combos' => $pricing->combos(),
            'faqs' => Faq::where('is_active', true)->where('audience', 'pricing')->orderBy('sort_order')->get(),
        ]);
    }

    public function industries()
    {
        return view('public.industries', $this->common() + ['industries' => Industry::where('is_active', true)->orderBy('sort_order')->get()]);
    }

    public function industry(string $slug)
    {
        $industry = Industry::where('slug', $slug)->where('is_active', true)->firstOrFail();

        return view('public.industry', $this->common() + compact('industry'));
    }

    public function about()
    {
        return view('public.page', $this->common() + ['content' => $this->page('about'), 'view' => 'about']);
    }

    public function contact()
    {
        return view('public.contact', $this->common() + ['content' => $this->page('contact')]);
    }

    public function contactSubmit(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email', 'mobile' => 'nullable|string|max:20', 'subject' => 'nullable|string|max:160', 'message' => 'required|string|max:3000', 'website' => 'prohibited']);
        ContactEnquiry::create($data);

        return back()->with('status', 'Thank you — our team will get back to you shortly.');
    }

    public function faq()
    {
        return view('public.faq', $this->common() + ['faqs' => Faq::where('is_active', true)->orderBy('audience')->orderBy('sort_order')->get()->groupBy('audience')]);
    }

    public function reseller()
    {
        return view('public.reseller', $this->common() + [
            'content' => $this->page('reseller_program'),
            'faqs' => Faq::where('is_active', true)->where('audience', 'reseller')->orderBy('sort_order')->get(),
            'showRates' => Setting::bool('reseller.show_public_rates', false),
            'rates' => \App\Models\ResellerCommissionRule::whereNull('reseller_id')->where('is_active', true)->get(),
        ]);
    }

    public function stand()
    {
        return view('public.stand', $this->common() + ['stand' => PhysicalProduct::where('is_available', true)->firstOrFail()]);
    }

    public function blog(Request $request)
    {
        $q = Blog::live()->with('category')->latest('published_at')->latest('id');
        if ($cat = $request->query('category')) {
            $q->whereHas('category', fn ($c) => $c->where('slug', $cat));
        }
        if ($tag = $request->query('tag')) {
            $q->whereJsonContains('tags', $tag);
        }

        return view('public.blog', $this->common() + ['posts' => $q->paginate(9)->withQueryString(), 'categories' => BlogCategory::orderBy('name')->get()]);
    }

    public function post(string $slug)
    {
        $post = Blog::live()->where('slug', $slug)->with('category')->firstOrFail();
        // Same category first; if the post has no category (or no siblings), fall back to the latest posts.
        $related = Blog::live()->where('id', '!=', $post->id)
            ->when($post->blog_category_id, fn ($q) => $q->where('blog_category_id', $post->blog_category_id))
            ->latest('published_at')->latest('id')->take(3)->get();
        if ($related->isEmpty() && $post->blog_category_id) {
            $related = Blog::live()->where('id', '!=', $post->id)->latest('published_at')->latest('id')->take(3)->get();
        }

        return view('public.post', $this->common() + compact('post', 'related'));
    }

    public function policy(string $slug)
    {
        $policy = PolicyPage::where('slug', $slug)->where('is_published', true)->with('currentVersion')->firstOrFail();
        abort_unless($policy->currentVersion, 404);

        return view('public.policy', $this->common() + compact('policy'));
    }

    public function sitemap()
    {
        $urls = collect([route('home'), route('features'), route('how'), route('pricing'), route('industries'), route('about'), route('contact'), route('faq'), route('reseller.program'), route('blog')])
            ->merge(Industry::where('is_active', true)->pluck('slug')->map(fn ($s) => route('industries.show', $s)))
            ->merge(Blog::live()->pluck('slug')->map(fn ($s) => route('blog.show', $s)))
            ->merge(PolicyPage::where('is_published', true)->pluck('slug')->map(fn ($s) => route('policy', $s)));

        return response()->view('public.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml');
    }

    public function robots()
    {
        $lines = ['User-agent: *', 'Disallow: /dashboard', 'Disallow: /admin', 'Disallow: /reseller/', 'Disallow: /r/', 'Disallow: /billing',
            'Disallow: /downloads', 'Disallow: /campaigns', 'Disallow: /feedback', 'Disallow: /checkout', 'Disallow: /orders', 'Sitemap: '.route('sitemap')];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain');
    }
}
