{{-- Body of the "View full review" popup: business / campaign line, then the same detail as the full review page. --}}
<div class="mb-4">{{ \App\View\Cells::business($session->campaign->profile, ($account ?? null)?->name ?? $session->campaign->name, 60, ($account ?? null) ? $account->name.' · '.$session->campaign->name : $session->campaign->name) }}</div>
@include('shared.feedback-detail', ['session' => $session, 'popup' => true])
