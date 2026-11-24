<?php

namespace App\Http\Middleware;

use App\Models\ResellerReferralEvent;
use App\Models\Setting;
use App\Services\Reseller\ResellerService;
use Closure;
use Illuminate\Http\Request;

/** ?ref=CODE on any public page sets a first-touch referral cookie (does not overwrite an existing one). */
class CaptureResellerReferral
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $code = $request->query('ref');
        if ($code && ! $request->cookie('apollo_ref') && ! $request->is('admin*', 'reseller*', 'r/*')) {
            $reseller = app(ResellerService::class)->validCode($code);
            if ($reseller) {
                $days = Setting::int('reseller.referral_cookie_days', 30);
                $response->headers->setCookie(cookie('apollo_ref', $reseller->code, $days * 1440, null, null, null, true, false, 'lax'));
                ResellerReferralEvent::create(['reseller_id' => $reseller->id, 'type' => 'click', 'ip_hash' => hash('sha256', $request->ip().config('app.key'))]);
            }
        }

        return $response;
    }
}
