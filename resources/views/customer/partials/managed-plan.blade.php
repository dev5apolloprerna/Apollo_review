{{-- The current or last term of this QR was bought for the business by its reseller (partner). The plan details are
     shown as usual and the business can renew it; only the reseller's invoice and price are not shown. $c: campaign --}}
@if ($c->partner_bought ?? false)
    <p class="mt-3 rounded-lg bg-slate-50 p-3 text-sm text-slate-700 ring-1 ring-slate-200">{{ $c->plan_running
        ? 'This plan was bought for you by your partner. You can renew it yourself at any time.'
        : 'This plan was bought for you by your partner and has ended. Renew it yourself, or contact your partner.' }}</p>
@endif
