{{--
    Tab bar of a hub: Admin (Subscription Management, Customer Management, Billing & Invoices, Reseller Management) and
    Reseller portal (My Customers, Subscriptions & Renewals, Orders & Sales, Payouts).
    Included by layouts/panel.blade.php above the page content. $hubNav comes from App\View\Navigation::currentHub().
    Each tab is an existing page with its own URL and permission; only tabs that may be opened are listed.
    A tab's options ($tab[6]): compact (tab bar only), links (extra pages of that tab, shown in the help line).
--}}
@php
    $hub = $hubNav['hub'];
    $tabs = $hubNav['tabs'];
    $activeTab = $tabs[$hubNav['active']];
    $compact = ! empty($activeTab[6]['compact']); // only the tab bar, no intro / help text
    $admin = auth('admin')->user();
    $extraLinks = collect($activeTab[6]['links'] ?? [])->filter(fn ($l) => empty($l[3]) || ($admin && $admin->hasPermission($l[3])));
@endphp
<style>
    .mr-hub { margin-bottom: 20px; }
    .mr-hub-head { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 6px 16px; margin-bottom: 10px; }
    .mr-hub-title { display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--plum-deep, #4A1D2F); }
    .mr-hub-intro { font-size: 13px; line-height: 1.5; color: #64748b; max-width: 72rem; }
    .mr-hub-tabs { display: flex; flex-wrap: wrap; gap: 4px; padding: 4px; border-radius: 14px; background: #fff; box-shadow: 0 1px 2px rgba(15, 23, 42, .06); border: 1px solid var(--mr-border, #e2e8f0); scrollbar-width: thin; }
    @media (max-width: 640px) { .mr-hub-tabs { flex-wrap: nowrap; overflow-x: auto; } }
    .mr-hub-tab { flex: 0 0 auto; white-space: nowrap; padding: 8px 14px; border-radius: 10px; font-size: 13.5px; font-weight: 600; color: #475569; text-decoration: none; transition: background .15s, color .15s; }
    .mr-hub-tab:hover { background: #F3E8DC; color: var(--plum-deep, #4A1D2F); }
    .mr-hub-tab[aria-current="page"] { background: linear-gradient(110deg, #7E3A55, #4A1D2F); color: #FFFDFC; box-shadow: 0 2px 6px rgba(74, 29, 47, .25); }
    .mr-hub-help { display: flex; gap: 8px; margin-top: 10px; padding: 10px 14px; border-radius: 12px; background: #FFFDFC; border: 1px dashed #E0B9BE; font-size: 13px; line-height: 1.5; color: #475569; }
    .mr-hub-help b { color: var(--plum-deep, #4A1D2F); }
    .mr-hub-link { font-weight: 600; color: var(--plum, #7E3A55); text-decoration: underline; }
    .mr-hub-link[aria-current="page"] { text-decoration: none; color: var(--plum-deep, #4A1D2F); }
</style>
<section class="mr-hub" aria-label="{{ $hub['title'] }}">
    @unless ($compact)
    <div class="mr-hub-head">
        <div class="mr-hub-title"><span aria-hidden="true">{{ $hub['icon'] }}</span>{{ $hub['title'] }}</div>
        <div class="mr-hub-intro">{{ $hub['intro'] }}</div>
    </div>
    @endunless
    <nav class="mr-hub-tabs" aria-label="{{ $hub['title'] }} sections">
        @foreach ($tabs as $i => $tab)
            <a href="{{ route($tab[1], $tab[2]) }}" class="mr-hub-tab" @if ($i === $hubNav['active']) aria-current="page" @endif>{{ $tab[0] }}</a>
        @endforeach
    </nav>
    @unless ($compact)<p class="mr-hub-help"><span aria-hidden="true">ℹ️</span><span><b>{{ $activeTab[0] }}:</b> {{ $activeTab[4] }}@foreach ($extraLinks as $l) · <a href="{{ route($l[1], $l[2]) }}" class="mr-hub-link" @if (url()->current() === strtok(route($l[1], $l[2]), '?') && request()->route('resource') === ($l[2]['resource'] ?? null)) aria-current="page" @endif>{{ $l[0] }} →</a>@endforeach</span></p>@endunless
</section>
