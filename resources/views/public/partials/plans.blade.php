<section class="mx-auto max-w-7xl px-4 py-16" id="pricing">
    <h2 class="text-center text-3xl font-bold">Simple, transparent pricing</h2>
    <p class="mt-2 text-center text-slate-500">All prices are in INR{{ gst_enabled() ? ' and include GST' : '' }}. Each plan includes one QR campaign.</p>
    <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-4">
        @foreach ($plans as $plan)
            <div class="card flex flex-col {{ $plan->is_featured ? 'ring-2 ring-brand-500' : '' }}">
                <div class="flex items-center justify-between"><h3 class="text-lg font-bold">{{ $plan->name }}</h3>@if ($plan->offer_customer_limit)<span class="badge-amber">Limited offer</span>@endif</div>
                <p class="mt-1 text-sm text-slate-500">{{ $plan->description }}</p>
                <div class="mt-4">
                    @if ($plan->display_price < $plan->regular_price)<span class="mr-2 text-slate-400 line-through">{{ inr($plan->regular_price) }}</span>@endif
                    <span class="text-3xl font-extrabold">{{ inr($plan->display_price) }}</span>
                    <span class="text-sm text-slate-500">/ {{ $plan->duration }} {{ \Illuminate\Support\Str::plural($plan->duration_unit, $plan->duration) }}</span>
                </div>
                @if (gst_enabled())<div class="text-xs text-slate-500">incl. GST</div>@endif
                <ul class="mt-4 flex-1 space-y-1 text-sm">
                    <li>✓ {{ number_format($plan->ai_allowance) }} AI review drafts per term</li>
                    @if ($plan->whatsapp_messages)<li>✓ {{ number_format($plan->whatsapp_messages) }} WhatsApp review messages</li>@endif
                    @foreach ($plan->features ?? [] as $f)<li>✓ {{ $f }}</li>@endforeach
                </ul>
                <a href="{{ route('register') }}" class="btn-primary mt-6">Start Free Trial</a>
            </div>
        @endforeach
    </div>
</section>
