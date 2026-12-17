{{-- The QR runs on a plan the reseller bought. Only that fact is shown: no plan name, price, dates or history. $c: campaign --}}
@if ($c->plan_managed)
    <p class="mt-3 rounded-lg bg-slate-50 p-3 text-sm text-slate-700 ring-1 ring-slate-200">{{ $c->plan_running
        ? 'This QR is active. Its plan is managed by your partner, so you do not need to pay for it.'
        : 'This QR has no active plan. Contact your partner, or buy a plan yourself.' }}</p>
@endif
