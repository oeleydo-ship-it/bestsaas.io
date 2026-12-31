<?php

namespace App\Domain\Content\Automation;

use App\Domain\Content\Models\BlogAutomationSettings;
use App\Domain\Content\Models\BlogGenerationSchedule;

/** What one article should be: the settings, with the choices made for this calendar entry and its topic on top. */
final class ArticleBrief
{
    /**
     * @param  list<string>  $secondaryKeywords
     * @param  list<string>  $targetKeywords
     * @param  list<string>  $categories
     * @param  list<string>  $avoid
     */
    public function __construct(
        public readonly string $topic,
        public readonly string $primaryKeyword,
        public readonly array $secondaryKeywords,
        public readonly string $format,
        public readonly string $angle,
        public readonly string $category,
        public readonly string $niche,
        public readonly string $audience,
        public readonly string $style,
        public readonly string $voice,
        public readonly string $language,
        public readonly int $minWords,
        public readonly int $maxWords,
        public readonly array $targetKeywords,
        public readonly array $categories,
        public readonly array $avoid,
        public readonly bool $seo,
        /** @var list<array{outlet: string, title: string, url: string, date: string, summary: string}> news reports the article rests on */
        public readonly array $sources = [],
        /** @var list<array{name: string, url: string, page: ?string, about: string}> the products of a list article (ListedProducts) */
        public readonly array $products = [],
    ) {}

    public static function for(BlogAutomationSettings $s, ?BlogGenerationSchedule $schedule = null): self
    {
        $topic = $schedule?->topic;
        $min = (int) ($schedule?->option('min_words') ?? $s->min_words);

        $format = (string) ($schedule?->option('format') ?? $topic?->format ?? 'guide');
        // A topic an admin typed without choosing a format: "best free CRM" asks for a list.
        if ($format === 'guide' && $schedule?->option('format') === null && $topic?->source === 'manual' && self::asksForList((string) $topic->title)) {
            $format = 'roundup';
        }
        $listed = $schedule?->option('products');

        return new self(
            (string) $topic?->title, (string) $topic?->primary_keyword, $topic?->secondary_keywords ?? [],
            $format, (string) $topic?->angle, (string) ($schedule?->option('category') ?? $topic?->category ?? ''),
            $s->niche ?: 'business software', $s->audience ?: 'Small and medium-sized teams choosing software',
            (string) ($schedule?->option('writing_style') ?? $s->writing_style), (string) $s->brand_voice, $s->language ?: 'English',
            $min, max($min, (int) ($schedule?->option('max_words') ?? $s->max_words)),
            $s->target_keywords ?? [], $s->categories ?? [], $s->topics_to_avoid ?? [], $s->seo_enabled, $topic?->sources ?? [],
            // Kept with the topic they were collected for: an entry can be given another one.
            isset($listed['items']) && $listed['topic_id'] === $topic?->id ? $listed['items'] : [],
        );
    }

    public static function asksForList(string $title): bool
    {
        if (preg_match('/^(?:how|why|what|when|should)\b|\b(?:practices?|ways?|times?|approach|methods?|tips|mistakes|reasons|habits|steps|ideas|lessons|questions|strategies|examples|trends|signs|myths|facts|books|skills)\b/i', trim($title))) {
            return false;
        }

        return preg_match('/^(?:(?:the|a|our|write|give me|make)\s+)*(?:top|best|list)\b|^(?:the\s+)?\d{1,2}\s|\blist of\b|\blist$|\balternatives\b/i', trim($title)) === 1;
    }

    /** News articles rest on their reports instead. */
    public function isList(): bool
    {
        return $this->format === 'roundup' && $this->sources === [];
    }

    /** How many products: the number in the topic ("top 7 ..."), else ten. */
    public function listLength(): int
    {
        return preg_match('/(?<![\p{L}\p{N}.])(\d{1,2})(?![\p{L}\p{N}.%])/u', $this->topic, $m) && $m[1] >= ListedProducts::MINIMUM && $m[1] <= 20 ? (int) $m[1] : 10;
    }

    /** @return list<string> links that need no check: out of the publisher's own feed (Hacker News lists other people's), or confirmed when the list was made */
    public function trustedLinks(): array
    {
        return [...array_column(array_filter($this->sources, fn ($s) => $s['outlet'] !== 'Hacker News'), 'url'), ...array_column($this->products, 'url')];
    }

    public function targetWords(): int
    {
        return intdiv($this->minWords + $this->maxWords, 2);
    }

    /** The first topic to avoid that the text mentions, if any. */
    public function avoided(string $text): ?string
    {
        foreach ($this->avoid as $term) {
            $term = trim((string) $term);
            if ($term !== '' && self::occurrences($term, $text) > 0) {
                return $term;
            }
        }

        return null;
    }

    /** Whole-word, case-insensitive count in any script. */
    public static function occurrences(string $phrase, string $text): int
    {
        return (int) preg_match_all('/(?<![\p{L}\p{N}])'.preg_quote(mb_strtolower(trim($phrase)), '/').'(?![\p{L}\p{N}])/u', mb_strtolower($text));
    }
}
