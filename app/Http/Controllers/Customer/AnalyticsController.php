<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\AiUsageLog;
use App\Models\FeedbackAnswer;
use App\Models\FeedbackSession;
use App\Models\ReviewEvent;
use App\Models\Subscription;
use App\Support\SpreadsheetSafe;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    private function scope(Request $request): array
    {
        $ids = current_business()->campaigns()->pluck('id');
        if ($c = $request->integer('campaign')) {
            $ids = $ids->intersect([$c])->values();
        }
        $from = $request->date('from') ?? now()->subDays(29)->startOfDay();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfDay();

        return [$ids, $from, $to];
    }

    public function index(Request $request)
    {
        [$ids, $from, $to] = $this->scope($request);
        $group = $request->query('group', 'day');
        $fmt = ['day' => '%Y-%m-%d', 'week' => '%x-W%v', 'month' => '%Y-%m'][$group] ?? '%Y-%m-%d';
        $events = ReviewEvent::whereIn('review_campaign_id', $ids)->whereBetween('event_date', [$from->toDateString(), $to->toDateString()]);
        $totals = (clone $events)->selectRaw('type, COUNT(*) c')->groupBy('type')->pluck('c', 'type');
        $series = (clone $events)->selectRaw("DATE_FORMAT(event_date, '{$fmt}') p, type, COUNT(*) c")->groupBy('p', 'type')->orderBy('p')->get()->groupBy('p')
            ->map(fn ($g) => $g->pluck('c', 'type'));
        $sessions = FeedbackSession::whereIn('review_campaign_id', $ids)->whereBetween('created_at', [$from, $to]);
        $sentiment = (clone $sessions)->whereNotNull('sentiment')->selectRaw('sentiment, COUNT(*) c')->groupBy('sentiment')->pluck('c', 'sentiment');
        $ratings = FeedbackAnswer::whereHas('session', fn ($q) => $q->whereIn('review_campaign_id', $ids)->whereBetween('created_at', [$from, $to]))
            ->whereHas('question', fn ($q) => $q->where('type', 'star_rating'))->get()->countBy(fn ($a) => (int) $a->value)->sortKeys();
        $byItem = (clone $sessions)->whereNotNull('business_products_service_id')->with('productService')->get()
            ->groupBy(fn ($s) => $s->productService?->name ?? '—')->map(fn ($g) => ['count' => $g->count(), 'avg' => round($g->avg('sentiment_score') * 4 + 1, 1)]);
        $questionStats = FeedbackAnswer::whereHas('session', fn ($q) => $q->whereIn('review_campaign_id', $ids)->whereBetween('created_at', [$from, $to]))
            ->with('question')->get()->groupBy('question_id')->map(function ($answers) {
                $q = $answers->first()->question;
                $counts = [];
                foreach ($answers as $a) {
                    foreach ((array) $a->value as $v) {
                        if (! in_array($q->type, ['short_text', 'long_text'], true)) {
                            $counts[(string) $v] = ($counts[(string) $v] ?? 0) + 1;
                        }
                    }
                }
                arsort($counts);

                return ['title' => $q->title, 'type' => $q->type, 'responses' => $answers->count(), 'counts' => $counts];
            })->values();

        $visits = (int) ($totals['visit'] ?? 0);

        return view('customer.analytics', [
            'campaigns' => current_business()->campaigns, 'from' => $from, 'to' => $to, 'group' => $group,
            'totals' => $totals, 'series' => $series, 'sentiment' => $sentiment, 'ratings' => $ratings, 'byItem' => $byItem, 'questionStats' => $questionStats,
            'completionRate' => $visits ? round(100 * ($totals['completed'] ?? 0) / $visits, 1) : 0,
            'ctr' => $visits ? round(100 * (($totals['google_click'] ?? 0) + ($totals['direct_google_click'] ?? 0)) / $visits, 1) : 0,
        ]);
    }

    public function export(Request $request)
    {
        [$ids, $from, $to] = $this->scope($request);
        $rows = FeedbackSession::whereIn('review_campaign_id', $ids)->whereNotNull('completed_at')->whereBetween('completed_at', [$from, $to])
            ->with('campaign', 'productService', 'answers.question')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Completed at', 'Campaign', 'Product/Service', 'Language', 'Sentiment', 'Question', 'Answer', 'Other', 'Comments']);
            foreach ($rows as $s) {
                foreach ($s->answers as $a) {
                    fputcsv($out, SpreadsheetSafe::row([$s->completed_at->format('Y-m-d H:i'), $s->campaign->name, $s->productService?->name, $s->language, $s->sentiment,
                        $a->question->title, is_array($a->value) ? implode('; ', $a->value) : (string) $a->value, $a->other_text, $s->additional_comments]));
                }
            }
            fclose($out);
        }, 'feedback-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function aiUsage(Request $request, \App\Services\Subscription\CustomerPlanVisibility $plans)
    {
        $account = current_business();

        return view('customer.ai-usage', [
            'subscriptions' => Subscription::where('business_account_id', $account->id)->whereNotIn('status', ['pending_payment', 'cancelled'])->with('campaign', 'purchases.order')->latest('expires_at')->get()
                ->map(fn ($s) => $plans->visible($s))->filter()->values(),
            'daily' => AiUsageLog::where('business_account_id', $account->id)->where('request_type', 'review_generation')->where('created_at', '>=', now()->subDays(30))
                ->selectRaw("DATE(created_at) d, SUM(status = 'success') ok, SUM(status = 'failed') failed")->groupBy('d')->orderBy('d')->get(),
        ]);
    }
}
