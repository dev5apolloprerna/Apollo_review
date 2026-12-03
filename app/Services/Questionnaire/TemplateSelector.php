<?php

namespace App\Services\Questionnaire;

use App\Models\BusinessProfile;
use App\Models\QuestionTemplate;
use Illuminate\Support\Collection;

/**
 * Picks review (question) templates for a business profile from its industry, category and services.
 *
 * A template can be narrowed by (all optional, Admin → Question Templates):
 *   industry_id – only that industry (null = any industry)
 *   category    – only businesses whose category / industry category / industry name matches (case-insensitive)
 *   services    – only businesses offering at least one of these services or products
 * The most specific match wins: services > category > industry > generic. Ties: preferred language, newest version.
 */
class TemplateSelector
{
    /** The default template that should be applied automatically, or null when none is configured for this business. */
    public function defaultFor(BusinessProfile $profile): ?QuestionTemplate
    {
        $ctx = self::context($profile);
        $templates = $this->applicable($ctx)->where('is_default', true)->with('industry')->get();
        $id = self::best($templates->map(fn (QuestionTemplate $t) => self::row($t))->all(), $ctx, true);

        return $id ? $templates->firstWhere('id', $id) : null;
    }

    /** Templates the user may pick by hand: its industry's and generic ones, best match for this business first. */
    public function candidates(BusinessProfile $profile): Collection
    {
        $ctx = self::context($profile);

        return $this->applicable($ctx)->with('industry')->get()
            ->sortBy([
                fn ($a, $b) => (self::score(self::row($b), $ctx) ?? -1) <=> (self::score(self::row($a), $ctx) ?? -1),
                fn ($a, $b) => strcmp((string) $a->name, (string) $b->name),
            ])->values();
    }

    /** Find a template the user picked, but only among the ones allowed for this business. */
    public function findForProfile(BusinessProfile $profile, int $templateId): QuestionTemplate
    {
        $ctx = self::context($profile);

        return $this->applicable($ctx)->findOrFail($templateId);
    }

    private function applicable(array $ctx)
    {
        return QuestionTemplate::query()->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('industry_id')->when($ctx['industry_id'], fn ($q) => $q->orWhere('industry_id', $ctx['industry_id'])));
    }

    /**
     * Everything about the business that template matching looks at (lower-cased).
     *
     * @return array{industry_id:?int,categories:list<string>,services:list<string>,language:string}
     */
    public static function context(BusinessProfile $profile): array
    {
        $industry = $profile->industry;

        return [
            'industry_id' => $profile->industry_id ? (int) $profile->industry_id : null,
            'categories' => self::norm([$profile->category, $industry?->category, $industry?->name, $profile->custom_industry]),
            'services' => $profile->exists
                ? self::norm($profile->productsServices()->where('is_active', true)->pluck('name')->all())
                : [],
            'language' => (string) ($profile->preferred_language ?: 'en'),
        ];
    }

    /** @return array{id:int,industry_id:?int,category:?string,services:array,language:?string,version:int} */
    private static function row(QuestionTemplate $t): array
    {
        return ['id' => (int) $t->id, 'industry_id' => $t->industry_id ? (int) $t->industry_id : null, 'category' => $t->category,
            'services' => (array) $t->services, 'language' => $t->language, 'version' => (int) $t->version];
    }

    /**
     * How well a template fits the business; null = it does not apply.
     * Pure function (no database) so the matching rules are easy to test.
     */
    public static function score(array $t, array $ctx): ?int
    {
        if (! empty($t['industry_id']) && (int) $t['industry_id'] !== (int) $ctx['industry_id']) {
            return null;
        }
        $score = empty($t['industry_id']) ? 0 : 10;

        $category = self::norm([$t['category'] ?? null]);
        if ($category) {
            if (! array_intersect($category, $ctx['categories'])) {
                return null;
            }
            $score += 20;
        }

        $services = self::norm((array) ($t['services'] ?? []));
        if ($services) {
            $hits = count(array_intersect($services, $ctx['services']));
            if (! $hits) {
                return null;
            }
            $score += 40 + min($hits, 9);
        }

        return $score;
    }

    /**
     * Id of the best template among $rows, or null. For automatic selection ($auto) a template must be in the
     * business's language, or — when none is — in English; a Hindi business never silently gets a Gujarati template.
     */
    public static function best(array $rows, array $ctx, bool $auto = false): ?int
    {
        $scored = [];
        foreach ($rows as $r) {
            if (($s = self::score($r, $ctx)) !== null) {
                $scored[] = $r + ['score' => $s, 'lang_match' => ($r['language'] ?? 'en') === $ctx['language']];
            }
        }
        if ($auto) {
            $same = array_filter($scored, fn ($r) => $r['lang_match']);
            $scored = $same ?: array_filter($scored, fn ($r) => ($r['language'] ?? 'en') === 'en');
        }
        if (! $scored) {
            return null;
        }
        usort($scored, fn ($a, $b) => [$b['score'], $b['lang_match'], $b['version'], $b['id']] <=> [$a['score'], $a['lang_match'], $a['version'], $a['id']]);

        return $scored[0]['id'];
    }

    /** @return list<string> */
    private static function norm(array $values): array
    {
        return array_values(array_unique(array_filter(array_map(
            fn ($v) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $v))), $values
        ), fn ($v) => $v !== '')));
    }
}
