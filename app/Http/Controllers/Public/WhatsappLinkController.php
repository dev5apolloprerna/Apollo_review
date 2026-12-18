<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\WhatsappMessage;
use App\Services\PublicReviewService;
use App\Services\Whatsapp\ReviewRequestService;

/** Button in the WhatsApp message: /w/<token> → AI review page (QR link) or the profile's Google review page. */
class WhatsappLinkController extends Controller
{
    public function __invoke(string $token, PublicReviewService $events)
    {
        $message = WhatsappMessage::where('token', $token)->with('profile', 'campaign')->first();
        $google = $message?->profile ? ReviewRequestService::googleUrl($message->profile, $message->campaign) : null;
        $review = $message?->campaign?->publicUrl();
        // AI review page: the message's unique GUID goes along, so a submitted review can be linked to this WhatsApp link.
        if ($review && $message->review_guid) {
            $review .= (str_contains($review, '?') ? '&' : '?').'wa='.$message->review_guid;
        }
        $target = $message?->review_type === 'direct' ? $google : ($review ?? $google);
        if (! $target) {
            return response()->view('qr.removed', [], 404);
        }
        if (! $message->opened_at) {
            $message->update(['opened_at' => now()]);
        }
        if ($target === $google && $message->campaign) {
            $events->event($message->campaign, 'direct_google_click');
        }

        return redirect()->away($target)->header('Cache-Control', 'no-store');
    }
}
