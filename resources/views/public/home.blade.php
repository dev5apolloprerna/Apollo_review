{{--
    Apollo Review — public homepage (new design).

    Standalone page: it does not extend layouts.public because the design ships its own
    header, footer, fonts and stylesheet, which would clash with the Tailwind layout.
    All data still comes from SiteController@home:
      $content (Page "home"), $plans, $industries, $stand, $faqs, $posts, $testimonials,
      $trial, $site, $footerPolicies.
    Design assets live in public/assets/home/{css,js}.
--}}
@php
    $home = fn (string $path) => asset('assets/home/'.$path);

    /** Wrap the last $n words of a heading in the design's italic accent (<span class="s">). Escapes everything. */
    $accent = function (?string $text, int $n = 2): \Illuminate\Support\HtmlString {
        $words = preg_split('/\s+/', trim((string) $text), -1, PREG_SPLIT_NO_EMPTY);
        if (count($words) <= $n) {
            return new \Illuminate\Support\HtmlString('<span class="s">'.e(implode(' ', $words)).'</span>');
        }
        $tail = array_splice($words, -$n);

        return new \Illuminate\Support\HtmlString(e(implode(' ', $words)).' <span class="s">'.e(implode(' ', $tail)).'</span>');
    };

    /** ₹ amount without the trailing ".00" for whole rupees. */
    $money = function (?int $paise, bool $symbol = true): string {
        $s = inr((int) $paise, $symbol);

        return str_ends_with($s, '.00') ? substr($s, 0, -3) : $s;
    };

    /* Hero title → 3 animated lines, last two words in italic (matches the design's "With AI."). */
    $heroTitle = trim($content['hero_title'] ?? '') ?: 'Turn Real Customer Experiences Into Meaningful Reviews With AI.';
    $heroWords = preg_split('/\s+/', $heroTitle, -1, PREG_SPLIT_NO_EMPTY);
    $emFrom = count($heroWords) > 3 ? count($heroWords) - 2 : count($heroWords);
    $target = mb_strlen($heroTitle) / 3;
    $heroLines = [[]];
    $len = 0;
    foreach ($heroWords as $i => $w) {
        $line = count($heroLines) - 1;
        if ($line < 2 && $heroLines[$line] && $len + mb_strlen($w) + 1 > $target) {
            $heroLines[] = [];
            $line++;
            $len = 0;
        }
        $heroLines[$line][] = [$w, $i >= $emFrom];
        $len += mb_strlen($w) + 1;
    }
    $renderLine = function (array $words): \Illuminate\Support\HtmlString {
        $plain = [];
        $em = [];
        foreach ($words as [$w, $isEm]) {
            $isEm ? $em[] = e($w) : $plain[] = e($w);
        }
        $html = implode(' ', $plain);
        if ($em) {
            $html .= ($html !== '' ? ' ' : '').'<em>'.implode(' ', $em).'</em>';
        }

        return new \Illuminate\Support\HtmlString($html);
    };

    $heroText = trim($content['hero_text'] ?? '') ?: 'Create intelligent customer questionnaires, generate AI-assisted review drafts and help customers share their genuine experiences using a simple QR code.';

    /* How it works — CMS steps (strings), each paired with a postcard illustration. */
    $howSteps = $content['how'] ?? [];
    $howNotes = [
        'register your business' => 'Name, logo and your Google review link.',
        'add products and services' => 'So every answer lands on the right thing.',
        'generate questions using ai' => 'Industry-aware starters. Edit any of them.',
        'download and display your qr code' => 'Print it, frame it, or use our desk stand.',
        'customers answer simple questions' => 'A few taps on their own phone. No app.',
        'ai helps customers write their reviews' => 'A draft built from their answers only.',
        'customers choose whether to publish on google' => 'Always their decision. Never ours.',
    ];
    $howArt = [
        '<path d="M8 26h48l-4-12H12z"/><path d="M12 26v28h40V26"/><path d="M26 54V40h12v14"/><path d="M8 26c0 4 3 6 6.7 6S21 30 21 26c0 4 3 6 6.7 6s6.6-2 6.6-6c0 4 3 6 6.7 6S47.7 30 47.7 26c0 4 2.6 6 6.3 6"/>',
        '<path d="M10 34 32 12h20v20L30 54z"/><circle cx="44" cy="20" r="3.5"/><path d="M22 34l8 8"/>',
        '<rect x="10" y="12" width="44" height="32" rx="8"/><path d="M22 44l-6 10 14-10"/><path d="M27 24c0-3 2.4-5 5-5s5 2 5 4.6c0 4-5 4-5 8"/><circle cx="32" cy="36" r=".6"/><path d="M50 6l1.4 4 4 1.4-4 1.4L50 17l-1.4-4.2-4-1.4 4-1.4z"/>',
        '<rect x="8" y="8" width="18" height="18" rx="3"/><rect x="38" y="8" width="18" height="18" rx="3"/><rect x="8" y="38" width="18" height="18" rx="3"/><rect x="14" y="14" width="6" height="6"/><rect x="44" y="14" width="6" height="6"/><rect x="14" y="44" width="6" height="6"/><path d="M38 38h6v6h-6zM50 38h6M38 50h6v6M50 50h6v6h-6"/>',
        '<rect x="18" y="6" width="28" height="52" rx="6"/><path d="M28 12h8"/><path d="M24 26h16M24 32h10"/><path d="M25 42l3 3 6-6"/>',
        '<path d="M14 50l4-14L44 10l10 10-26 26z"/><path d="M38 16l10 10"/><path d="M8 58h22"/><path d="M50 40l1.2 3.4 3.4 1.2-3.4 1.2L50 49l-1.2-3.2-3.4-1.2 3.4-1.2z"/>',
    ];
    $howLastArt = '<circle cx="32" cy="32" r="22"/><path d="M22 33l7 7 14-15"/>';

    $features = $content['features'] ?? [];

    /* Footer: split long policy lists across "Legal" and "More policies", like the design. */
    $policies = collect($footerPolicies ?? []);
    [$legalA, $legalB] = $policies->count() > 9
        ? [$policies->take((int) ceil($policies->count() / 2)), $policies->slice((int) ceil($policies->count() / 2))]
        : [$policies, collect()];
    $footCols = 3 + ($legalA->isNotEmpty() ? 1 : 0) + ($legalB->isNotEmpty() ? 1 : 0);

    $company = $site['company'] ?? 'Apollo Infotech';
    $address = $site['address'] ?? 'Gujarat, India';

    $star = '<svg class="tag__star" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1c.6 6.2 4.8 10.4 11 11-6.2.6-10.4 4.8-11 11-.6-6.2-4.8-10.4-11-11 6.2-.6 10.4-4.8 11-11z"/></svg>';

    $marquee = $industries->isNotEmpty()
        ? $industries->pluck('name')->all()
        : ['Dental clinics', 'Restaurants', 'Salons', 'Hotels', 'Auto service', 'Real estate', 'Cafés', 'Hospitals', 'Retail', 'Institutes'];

    $isCustomer = auth('web')->check();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>AI-powered review &amp; reputation management · Apollo Review</title>
    <meta name="description" content="Apollo Review helps businesses collect genuine customer feedback and assists customers in writing honest Google reviews with AI.">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="AI-powered review &amp; reputation management">
    <meta property="og:description" content="AI-assisted customer feedback and review drafting for businesses.">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="theme-color" content="#682D43">
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'SoftwareApplication', 'name' => 'Apollo Review', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web', 'publisher' => ['@type' => 'Organization', 'name' => 'Apollo Infotech']], JSON_UNESCAPED_SLASHES) !!}</script>
    @if ($faqs->isNotEmpty())
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $faqs->map(fn ($f) => ['@type' => 'Question', 'name' => $f->question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f->answer]])->values()], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endif
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght,SOFT@0,9..144,300..800,50..100;1,9..144,300..800,50..100&family=Hanken+Grotesk:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap">

    <link rel="stylesheet" href="{{ $home('css/style.css') }}">
    <link rel="stylesheet" href="{{ $home('css/depth.css') }}">
    <link rel="stylesheet" href="{{ $home('css/sections.css') }}">
    <link rel="stylesheet" href="{{ $home('css/v8.css') }}">
    <link rel="stylesheet" href="{{ $home('css/header.css') }}">
    <link rel="stylesheet" href="{{ $home('css/marquee.css') }}">
    <link rel="stylesheet" href="{{ $home('css/home.css') }}">
    <noscript><style>.loader{display:none}.reveal{opacity:1;transform:none}.hero__title .line>span{transform:none}.split .w{opacity:1}</style></noscript>

    <script type="importmap">
    { "imports": { "three": "https://unpkg.com/three@0.160.0/build/three.module.js", "three/addons/": "https://unpkg.com/three@0.160.0/examples/jsm/" } }
    </script>
</head>
<body>
<a class="skip-link" href="#top">Skip to content</a>

{{-- Loader --}}
<div class="loader" id="loader" aria-hidden="true">
    <div class="loader__mark">
        <svg viewBox="0 0 100 100"><path class="loader__star" d="M50 6 L61 38 L95 38 L67 58 L78 92 L50 71 L22 92 L33 58 L5 38 L39 38 Z"/></svg>
    </div>
    <p class="loader__word"><span>Apollo</span><em>Review</em></p>
</div>

{{-- Custom cursor --}}
<div class="cursor" id="cursor" aria-hidden="true"><span></span></div>

{{-- Header --}}
<header class="nav" id="nav">
    <a class="nav__logo" href="{{ route('home') }}" aria-label="Apollo Review home">
        <svg viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="18"/><path d="M20 8 L23 17 L32 17 L25 23 L28 32 L20 26 L12 32 L15 23 L8 17 L17 17 Z"/></svg>
        <span>Apollo<em>Review</em></span>
    </a>
    <nav class="nav__links" id="navLinks" aria-label="Primary">
        <a href="#top">Home</a>
        <a href="#how">How it works</a>
        <a href="#features">Features</a>
        <a href="#pricing">Pricing</a>
        <a href="{{ route('blog') }}">Blog</a>
        <a href="#reseller">Become a Reseller</a>
        @if ($isCustomer)
            <a class="btn btn--small" href="{{ route('dashboard') }}">Go to dashboard</a>
        @else
            <a class="nav__login" href="{{ route('login') }}">Login</a>
            <a class="btn btn--small" href="{{ route('register') }}">Start free trial</a>
        @endif
    </nav>
    <button class="nav__burger" id="burger" type="button" aria-label="Open menu" aria-controls="navLinks"><span></span><span></span></button>
</header>

<main id="top">
    {{-- ================= HERO ================= --}}
    <section class="hero">
        <div class="hero__grain"></div>
        <div class="hero__inner">
            <p class="eyebrow reveal"><span class="dot"></span> Review &amp; reputation tool · Made in Gujarat</p>
            <h1 class="hero__title">
                @foreach ($heroLines as $line)
                    <span class="line"><span>{{ $renderLine($line) }}</span></span>
                @endforeach
            </h1>
            <div class="hero__foot">
                <p class="hero__lede reveal">{{ $heroText }}</p>
                <div class="hero__cta reveal">
                    <a class="btn btn--magnet" href="{{ route('register') }}"><span>Start free trial</span><i aria-hidden="true">→</i></a>
                    <a class="link-u" href="{{ route('how') }}">See how it works</a>
                </div>
                @if ($trial['enabled'])
                    <p class="hero__note reveal">Free for {{ $trial['days'] }} days or {{ $trial['ai'] }} AI review drafts, whichever comes first. No credit card required.</p>
                @endif
            </div>
        </div>
        <div class="hero-stage" aria-hidden="true">
            <div class="stage-orbit orbit-one"></div>
            <div class="stage-orbit orbit-two"></div>
            <div class="stage-world" id="stageWorld">
                <div class="stage-platform"></div>
                <div class="stage-phone">
                    <div class="phone-screen">
                        <div class="phone-notch"></div>
                        <div class="phone-logo">✦ Apollo<em>Review</em></div>
                        <div class="phone-label">CUSTOMER EXPERIENCE</div>
                        <div class="phone-question">How was your overall experience?</div>
                        <div class="phone-stars">★★★★★</div>
                        <div class="phone-line"></div>
                        <div class="phone-line short"></div>
                        <div class="phone-action">Generate My Review with AI</div>
                    </div>
                </div>
                <div class="stage-card stage-review"><span>✦ AI draft</span><div>★★★★★</div><i></i><i></i><i></i></div>
                <div class="stage-card stage-qr"><div class="mini-qr"></div><span>Scan QR code</span></div>
                <div class="stage-spark spark-one">✦</div>
                <div class="stage-spark spark-two">★</div>
            </div>
            <canvas class="hero__canvas" id="webgl"></canvas>
        </div>
    </section>

    {{-- ================= MARQUEE (industries) ================= --}}
    <div class="marquee" aria-hidden="true">
        <div class="marquee__track">
            @for ($r = 0; $r < 2; $r++)
                @foreach ($marquee as $name)<span>{{ $name }}</span><b>✦</b>@endforeach
            @endfor
        </div>
    </div>

    {{-- ================= SEE IT IN ACTION (example illustration) ================= --}}
    <section class="manifesto act" id="demo">
        <div class="act__left">
            <p class="tag">{!! $star !!}See it in action</p>
            <h2 class="hd">A few taps in.<br><span class="s">A genuine review</span> out.</h2>
            <p class="act__lede">Customers don't start from a blank box. They answer simple questions, and their own answers become a draft they can edit. Try it on the card.</p>
            <div class="slips" aria-live="polite">
                <div class="slip slip--a"><small>They rated</small><b id="slipStars">★★★★★</b></div>
                <div class="slip slip--b"><small>They visited for</small><b id="slipService">Dental Cleaning</b></div>
                <div class="slip slip--c"><small>They said</small><b id="slipWord">Loved it</b></div>
                <svg class="slips__thread" viewBox="0 0 400 300" preserveAspectRatio="none" aria-hidden="true"><path d="M20 40 C 140 10, 120 140, 230 120 S 360 200, 395 280"/></svg>
            </div>
            <p class="act__note">Example illustration · The customer always decides what gets posted.</p>
        </div>
        <div class="ticket" data-tilt>
            <div class="ticket__top">
                <span class="ticket__logo">S</span>
                <div>
                    <p class="demo-card__biz">Smile Dental Clinic</p>
                    <p class="ticket__sub">Feedback · Table-top QR</p>
                </div>
                <span class="ticket__stamp">Example</span>
            </div>
            <p class="demo-card__q">How was your overall experience?</p>
            <div class="stars" id="demoStars">
                @for ($i = 1; $i <= 5; $i++)<button type="button" aria-label="{{ $i }} {{ \Illuminate\Support\Str::plural('star', $i) }}">★</button>@endfor
            </div>
            <p class="demo-card__q">Which service did you receive?</p>
            <div class="chips"><span class="chip is-on">Dental Cleaning</span><span class="chip">Root Canal Treatment</span></div>
            <div class="ticket__perf" aria-hidden="true"></div>
            <div class="ticket__draft">
                <span class="ticket__label">Your draft — edit anything</span>
                <p id="typeTarget"></p>
            </div>
            <button class="btn btn--block" id="regen" type="button">Generate My Review with AI ✦</button>
        </div>
    </section>

    {{-- ================= HOW IT WORKS (CMS: home.how) ================= --}}
    @if (! empty($howSteps))
    <section class="trail" id="how">
        <div class="trail__pin">
            <header class="trail__head">
                <div>
                    <p class="tag tag--light">{!! $star !!}How it works</p>
                    <h2 class="hd hd--light">From your counter<br>to <span class="s">their own words.</span></h2>
                </div>
                <div class="trail__meter"><i id="howBar"></i></div>
            </header>
            <div class="trail__track" id="howTrack">
                <svg class="trail__path" id="trailPath" aria-hidden="true" preserveAspectRatio="none"><path class="base"/><path class="ink"/></svg>
                @foreach ($howSteps as $i => $step)
                    @php
                        $title = is_array($step) ? ($step['title'] ?? '') : (string) $step;
                        $note = is_array($step) ? ($step['text'] ?? null) : ($howNotes[\Illuminate\Support\Str::lower(trim($title, " .\t"))] ?? null);
                        $isLast = $loop->last;
                    @endphp
                    <article class="pc{{ $isLast ? ' pc--last' : '' }}">
                        <span class="pc__tape"></span>
                        <div class="pc__art"><svg viewBox="0 0 64 64" aria-hidden="true">{!! $isLast ? $howLastArt : $howArt[$i % count($howArt)] !!}</svg></div>
                        <h3>{{ $title }}</h3>
                        @if ($note)<p>{{ $note }}</p>@endif
                    </article>
                @endforeach
            </div>
            <p class="trail__hint">Keep scrolling — the trail follows you</p>
        </div>
    </section>
    @endif

    {{-- ================= FEATURES (CMS: home.features) — rebuilt into 3D blocks by sections.js ================= --}}
    @if (! empty($features))
    <section class="features" id="features">
        <div class="sec-head">
            <h2 class="h2 split">Everything you need to collect genuine feedback</h2>
        </div>
        <div class="bento">
            @foreach ($features as $f)
                <article class="tile tilt{{ $loop->first ? ' tile--xl' : '' }}" data-tilt><span class="tile__icon">✦</span><h3>{{ $f }}</h3></article>
            @endforeach
        </div>
    </section>
    @endif

    {{-- ================= INDUSTRIES (DB) — rebuilt into a 3D sphere by sections.js ================= --}}
    @if ($industries->isNotEmpty())
    <section class="industries" id="industries" data-all-url="{{ route('industries') }}">
        <h2 class="kicker">Built for every kind of business</h2>
        <ul class="ind-list" id="indList">
            @foreach ($industries as $ind)
                <li><a href="{{ route('industries.show', $ind->slug) }}" data-icon="{{ $ind->icon }}"><span>{{ $ind->name }}</span><em aria-hidden="true">↗</em></a></li>
            @endforeach
        </ul>
    </section>
    @endif

    {{-- ================= PRICING (DB plans) — hanging price tags ================= --}}
    <section class="pricing" id="pricing">
        <div class="sec-head sec-head--center">
            <p class="tag tag--center">{!! $star !!}Pricing</p>
            <h2 class="hd">Simple, <span class="s">honest</span> pricing.</h2>
            <p class="sub">All prices are in INR{{ gst_enabled() ? ' and include GST' : '' }}. Each plan includes one QR campaign.</p>
        </div>
        @if ($plans->isNotEmpty())
        <div class="rack">
            <div class="rack__rail" aria-hidden="true"></div>
            <div class="plans" style="--n:{{ min($plans->count(), 6) }}">
                @foreach ($plans as $plan)
                    @php $price = (int) $plan->display_price; $whole = $price % 100 === 0; @endphp
                    <article class="plan{{ $plan->is_featured ? ' plan--hero' : '' }}">
                        <span class="plan__hole" aria-hidden="true"></span>
                        @if ($plan->offer_customer_limit)<span class="plan__ribbon">Limited offer</span>@endif
                        <h3 class="plan__name">{{ $plan->name }}</h3>
                        @if ($plan->description)<p class="plan__desc">{{ $plan->description }}</p>@endif
                        <p class="plan__price">
                            @if ($price < (int) $plan->regular_price)<s>{{ $money((int) $plan->regular_price) }}</s>@endif
                            @if ($whole)
                                <sup>₹</sup><span data-count="{{ intdiv($price, 100) }}">{{ $money($price, false) }}</span>
                            @else
                                <span class="plan__amt">{{ inr($price) }}</span>
                            @endif
                            <small>/ {{ $plan->duration }} {{ \Illuminate\Support\Str::plural($plan->duration_unit, $plan->duration) }}{{ gst_enabled() ? ' · incl. GST' : '' }}</small>
                        </p>
                        <ul class="plan-features">
                            <li>{{ number_format($plan->ai_allowance) }} AI review drafts per term</li>
                            @foreach ($plan->features ?? [] as $f)<li>{{ $f }}</li>@endforeach
                        </ul>
                        <a class="btn btn--block{{ $plan->is_featured ? '' : ' btn--ghost' }}" href="{{ route('register') }}">Start free trial</a>
                    </article>
                @endforeach
            </div>
        </div>
        @endif
        <p class="pricing__more"><a href="{{ route('pricing') }}">Compare plans, extra QR codes &amp; AI packs →</a></p>
    </section>

    {{-- ================= DESK STAND (DB product) ================= --}}
    @if ($stand)
    <section class="stand" id="stand">
        <div class="stand__visual" aria-hidden="true">
            <div class="acrylic" id="acrylic">
                <div class="holder">
                    <div class="holder__shadow"></div>
                    <div class="holder__foot"></div>
                    <div class="holder__panel">
                        <span class="holder__strip"></span>
                        <span class="holder__edge"></span>
                        <span class="holder__shine"></span>
                        <div class="sticker">
                            <div class="sticker__in">
                                <p class="acrylic__logo">Your Logo</p>
                                <p class="acrylic__title">Share your<br><em>experience</em></p>
                                <div class="qr" id="qr"></div>
                                <p class="acrylic__by">powered by Apollo Review</p>
                            </div>
                        </div>
                        <span class="holder__bend"></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="stand__text">
            <p class="tag">{!! $star !!}Desk stand</p>
            <h2 class="hd">{{ $accent($stand->name) }}</h2>
            @if ($stand->description)<p>{{ $stand->description }}</p>@endif
            @if (! empty($stand->specifications))
                <ul class="plan-features">@foreach ($stand->specifications as $s)<li>{{ $s }}</li>@endforeach</ul>
            @endif
            <p class="stand__price">{{ $money((int) ($stand->offer_price ?? $stand->regular_price)) }} <small>incl. GST + delivery</small></p>
            <a class="btn btn--magnet" href="{{ route('stand') }}"><span>Order a stand</span><i aria-hidden="true">→</i></a>
        </div>
    </section>
    @endif

    {{-- ================= RESELLER / PARTNER PROGRAM (CMS) ================= --}}
    <section class="reseller" id="reseller">
        <div class="partner">
            <div class="partner__text">
                <p class="tag tag--light">{!! $star !!}Partner program</p>
                <h2 class="hd hd--light">{{ $accent($content['reseller_title'] ?? 'Grow Your Business With the Apollo Review Partner Program.') }}</h2>
                @if (! empty($content['reseller_points']))
                    <ul class="partner__steps">
                        @foreach ($content['reseller_points'] as $p)
                            @php $first = \Illuminate\Support\Str::before(trim($p), ' '); $rest = \Illuminate\Support\Str::after(trim($p), ' '); @endphp
                            <li>@if ($first !== trim($p))<b>{{ $first }}</b> {{ $rest }} @else {{ $p }} @endif</li>
                        @endforeach
                    </ul>
                @endif
                <p class="partner__fine">Earnings are not guaranteed and depend entirely on your own sales.</p>
                <div class="reseller__cta">
                    <a class="btn btn--magnet" href="{{ route('reseller.program') }}"><span>Become a reseller</span><i aria-hidden="true">→</i></a>
                    <a class="link-u" href="{{ route('reseller.login') }}">Already a partner? Log in</a>
                </div>
            </div>
            <div class="deck" aria-hidden="true">
                <div class="bcard" style="--r:-10deg;--x:-110px;--y:-105px"><span class="bcard__ini">G</span><b>Green Leaf Café</b><small>Café · Ahmedabad</small><em>Onboarded</em></div>
                <div class="bcard" style="--r:4deg;--x:-30px;--y:-35px"><span class="bcard__ini">S</span><b>Studio Nine Salon</b><small>Salon · Surat</small><em>Onboarded</em></div>
                <div class="bcard" style="--r:-5deg;--x:40px;--y:35px"><span class="bcard__ini">P</span><b>Patel Auto Care</b><small>Service centre · Vadodara</small><em>Onboarded</em></div>
                <div class="bcard bcard--you" style="--r:7deg;--x:110px;--y:105px"><span class="bcard__ini">✦</span><b>Your next client</b><small>Any business, anywhere</small><em>Waiting</em></div>
                <p class="deck__note">Sample businesses, for illustration</p>
            </div>
        </div>
    </section>

    {{-- ================= TESTIMONIALS — only verified, genuine testimonials are ever displayed ================= --}}
    @if ($testimonials->isNotEmpty())
    <section class="voices" id="testimonials">
        <div class="sec-head sec-head--center">
            <p class="tag tag--center">{!! $star !!}Customers</p>
            <h2 class="hd">What our <span class="s">customers say.</span></h2>
        </div>
        <div class="voices__grid">
            @foreach ($testimonials as $t)
                <figure class="voice">
                    <blockquote>{{ $t->quote }}</blockquote>
                    <figcaption>{{ $t->name }}@if ($t->business)<span>{{ $t->business }}</span>@endif</figcaption>
                </figure>
            @endforeach
        </div>
    </section>
    @endif

    {{-- ================= FAQ (DB, general audience) ================= --}}
    @if ($faqs->isNotEmpty())
    <section class="faq" id="faq">
        <div class="faq__left">
            <p class="tag">{!! $star !!}FAQs</p>
            <h2 class="hd">Questions,<br><span class="s">answered plainly.</span></h2>
            <a class="faq__all" href="{{ route('faq') }}">See all FAQs <span aria-hidden="true">→</span></a>
        </div>
        <div class="faq__list">
            @foreach ($faqs as $f)
                <details @if ($loop->first) open @endif>
                    <summary>{{ $f->question }}<i></i></summary>
                    <p>{{ $f->answer }}</p>
                </details>
            @endforeach
        </div>
    </section>
    @endif

    {{-- ================= BLOG (latest 3 published posts) ================= --}}
    @if ($posts->isNotEmpty())
    <section class="journal" id="blog">
        <div class="journal__head">
            <div>
                <p class="tag">{!! $star !!}Blog</p>
                <h2 class="hd">Latest from <span class="s">the blog.</span></h2>
            </div>
            <a class="journal__all" href="{{ route('blog') }}">All articles →</a>
        </div>
        <div class="journal__grid">
            @foreach ($posts as $post)
                <a class="post" href="{{ route('blog.show', $post->slug) }}">
                    @if ($post->featured_image)
                        <img class="post__img" src="{{ asset('storage/'.$post->featured_image) }}" alt="" loading="lazy">
                    @else
                        <div class="post__img post__img--empty" aria-hidden="true">✦</div>
                    @endif
                    <div class="post__body">
                        @if ($post->published_at)<time class="post__date" datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('d M Y') }}</time>@endif
                        <h3 class="post__title">{{ $post->title }}</h3>
                        @if ($post->excerpt)<p class="post__excerpt">{{ $post->excerpt }}</p>@endif
                    </div>
                </a>
            @endforeach
        </div>
    </section>
    @endif
</main>

{{-- ================= CONTACT ================= --}}
<section class="contact-strip ask" id="contact">
    <div class="ask__bubbles" aria-hidden="true">
        <span style="--x:6%;--y:18%;--d:0s">Which plan suits me?</span>
        <span style="--x:72%;--y:12%;--d:-2s">How does the QR work?</span>
        <span style="--x:14%;--y:70%;--d:-4s">Can I try it first?</span>
        <span style="--x:76%;--y:68%;--d:-1s">Hindi questions too?</span>
        <span style="--x:40%;--y:84%;--d:-3s">Need a desk stand?</span>
    </div>
    <div class="ask__inner">
        <h2 class="hd">Have a <span class="s">question?</span></h2>
        <p>Our team is happy to help you get started.</p>
        <a class="ask__btn" href="{{ route('contact') }}"><span>Contact us</span><i aria-hidden="true">→</i></a>
    </div>
</section>

{{-- ================= FOOTER ================= --}}
<footer class="footer foot">
    <div class="foot__top">
        <a class="foot__brand" href="{{ route('home') }}" aria-label="Apollo Review home">
            <span class="foot__seal" aria-hidden="true">
                <svg viewBox="0 0 120 120"><defs><path id="sealPath" d="M60 60 m-46 0 a46 46 0 1 1 92 0 a46 46 0 1 1 -92 0"/></defs><text><textPath href="#sealPath">HONEST REVIEWS · REAL CUSTOMERS · APOLLO ·</textPath></text></svg>
                <b>✦</b>
            </span>
            <span class="foot__word">Apollo<em>Review</em></span>
        </a>
        <p class="foot__line">Helping real customers find the words.<br>A product of {{ $company }}, {{ $address }}.</p>
    </div>

    <div class="foot__cols" style="--cols:{{ $footCols }}">
        <div>
            <h4>Product</h4>
            <a href="{{ route('features') }}">Features</a>
            <a href="{{ route('how') }}">How it works</a>
            <a href="{{ route('pricing') }}">Pricing</a>
            <a href="{{ route('industries') }}">Industries</a>
            <a href="{{ route('stand') }}">Acrylic Desk Stand</a>
            <a href="{{ route('faq') }}">FAQ</a>
        </div>
        <div>
            <h4>Company</h4>
            <a href="{{ route('about') }}">About us</a>
            <a href="{{ route('contact') }}">Contact us</a>
            <a href="{{ route('blog') }}">Blog</a>
            <a href="{{ route('reseller.program') }}">Reseller program</a>
            <a href="{{ route('reseller.login') }}">Reseller login</a>
        </div>
        @if ($legalA->isNotEmpty())
        <div>
            <h4>Legal</h4>
            @foreach ($legalA as $p)<a href="{{ route('policy', $p->slug) }}">{{ $p->title }}</a>@endforeach
        </div>
        @endif
        @if ($legalB->isNotEmpty())
        <div>
            <h4>More policies</h4>
            @foreach ($legalB as $p)<a href="{{ route('policy', $p->slug) }}">{{ $p->title }}</a>@endforeach
        </div>
        @endif
        <div class="foot__support">
            <h4>Support</h4>
            @if (! empty($site['support_email']))<a class="foot__mail" href="mailto:{{ $site['support_email'] }}">{{ $site['support_email'] }}</a>@endif
            @if (! empty($site['support_phone']))<a class="foot__phone" href="tel:{{ preg_replace('/[^\d+]/', '', $site['support_phone']) }}">{{ $site['support_phone'] }}</a>@endif
            @if ($isCustomer)
                <a class="foot__cta" href="{{ route('dashboard') }}">Go to dashboard →</a>
            @else
                <a class="foot__cta" href="{{ route('register') }}">Start free trial →</a>
            @endif
        </div>
    </div>

    <div class="foot__base">
        <p>© {{ date('Y') }} {{ $company }} · {{ $address }}</p>
        <p>Apollo Review does not publish reviews on behalf of customers and does not guarantee search rankings.</p>
    </div>
</footer>

<script type="module" src="{{ $home('js/scene.js') }}"></script>
<script src="{{ $home('js/main.js') }}"></script>
<script src="{{ $home('js/creative.js') }}"></script>
<script src="{{ $home('js/sections.js') }}"></script>
<script src="{{ $home('js/v8.js') }}"></script>
<script src="{{ $home('js/header.js') }}"></script>
<script src="{{ $home('js/marquee.js') }}"></script>
</body>
</html>
