<?php

namespace Tests\Unit;

use App\Services\Questionnaire\TemplateSelector;
use PHPUnit\Framework\TestCase;

/** Matching rules for automatic review-template selection (pure functions, no database). */
class TemplateSelectorTest extends TestCase
{
    private array $ctx = ['industry_id' => 3, 'categories' => ['dental clinic', 'healthcare'], 'services' => ['root canal', 'dental cleaning'], 'language' => 'en'];

    private function t(int $id, array $attrs = []): array
    {
        return $attrs + ['id' => $id, 'industry_id' => null, 'category' => null, 'services' => [], 'language' => 'en', 'version' => 1];
    }

    public function test_other_industry_never_matches(): void
    {
        $this->assertNull(TemplateSelector::score($this->t(1, ['industry_id' => 9]), $this->ctx));
    }

    public function test_category_and_service_filters_must_match(): void
    {
        $this->assertNull(TemplateSelector::score($this->t(1, ['category' => 'Restaurant']), $this->ctx));
        $this->assertNull(TemplateSelector::score($this->t(1, ['services' => ['Haircut']]), $this->ctx));
        $this->assertNotNull(TemplateSelector::score($this->t(1, ['category' => ' Healthcare ']), $this->ctx));
        $this->assertNotNull(TemplateSelector::score($this->t(1, ['services' => ['ROOT CANAL']]), $this->ctx));
    }

    public function test_most_specific_template_wins(): void
    {
        $rows = [
            $this->t(1),                                                    // generic
            $this->t(2, ['industry_id' => 3]),                              // industry
            $this->t(3, ['industry_id' => 3, 'category' => 'Dental clinic']), // industry + category
            $this->t(4, ['industry_id' => 3, 'services' => ['Root canal']]), // industry + service
        ];
        $this->assertSame(4, TemplateSelector::best($rows, $this->ctx, true));
        $this->assertSame(3, TemplateSelector::best(array_slice($rows, 0, 3), $this->ctx, true));
        $this->assertSame(2, TemplateSelector::best(array_slice($rows, 0, 2), $this->ctx, true));
        $this->assertSame(1, TemplateSelector::best(array_slice($rows, 0, 1), $this->ctx, true));
    }

    public function test_no_matching_template_returns_null(): void
    {
        $this->assertNull(TemplateSelector::best([$this->t(1, ['industry_id' => 7]), $this->t(2, ['services' => ['Spa']])], $this->ctx, true));
        $this->assertNull(TemplateSelector::best([], $this->ctx, true));
    }

    public function test_language_preference_and_english_fallback_for_automatic_selection(): void
    {
        $hi = ['language' => 'hi'] + $this->ctx;
        $rows = [$this->t(1, ['industry_id' => 3, 'language' => 'en']), $this->t(2, ['industry_id' => 3, 'language' => 'hi'])];
        $this->assertSame(2, TemplateSelector::best($rows, $hi, true));
        // No Hindi template: English is used. A Gujarati one is never applied automatically to a Hindi business.
        $this->assertSame(1, TemplateSelector::best([$rows[0]], $hi, true));
        $this->assertNull(TemplateSelector::best([$this->t(3, ['industry_id' => 3, 'language' => 'gu'])], $hi, true));
    }

    public function test_newest_version_breaks_ties(): void
    {
        $rows = [$this->t(1, ['industry_id' => 3, 'version' => 1]), $this->t(2, ['industry_id' => 3, 'version' => 3])];
        $this->assertSame(2, TemplateSelector::best($rows, $this->ctx, true));
    }
}
