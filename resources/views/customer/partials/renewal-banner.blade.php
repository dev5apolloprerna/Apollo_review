{{-- Shown on every business-panel page (except checkout) until the plan is renewed. --}}
@unless (request()->routeIs('checkout', 'checkout.*', 'orders.pay', 'orders.callback', 'onboarding.*'))
    @foreach (\App\View\RenewalNotices::for(current_business()) as $n)
        @php $cls = ['danger' => 'bg-rose-50 text-rose-900 ring-rose-200', 'warning' => 'bg-amber-50 text-amber-900 ring-amber-200', 'info' => 'bg-sky-50 text-sky-900 ring-sky-200'][$n['level']]; @endphp
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3 rounded-xl p-4 text-sm ring-1 {{ $cls }}" role="alert">
            <span>{{ $n['level'] === 'danger' ? '⏰' : ($n['level'] === 'warning' ? '⚠️' : 'ℹ️') }} {{ $n['text'] }}</span>
            <a href="{{ $n['url'] }}" class="btn-primary btn-sm">{{ $n['action'] }}</a>
        </div>
    @endforeach
@endunless
