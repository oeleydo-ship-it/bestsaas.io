<?php

namespace App\Domain\Content\Automation;

/** Worn phrases that make a text read as machine-written. English only. */
final class StockPhrases
{
    public const LIMIT = 3;

    private const PATTERNS = [
        'delv(?:e|es|ing) into', 'in today\'s (?:fast-paced|digital|competitive|modern|ever-changing)[\w\s-]{0,20}(?:world|age|landscape|era|market)', 'ever-(?:evolving|changing) (?:landscape|world)',
        'game[- ]changer', 'unlock(?:ing)? the (?:full )?(?:power|potential)', 'unleash(?:ing)?', 'take (?:your|it|things)[\w\s]{0,20} to the next level', 'it\'s (?:important|worth) (?:to note|noting) that',
        'it is (?:important|worth) (?:to note|noting) that', 'navigat(?:e|ing) the (?:complexities|landscape|world)', 'look no further', 'seamless(?:ly)?', 'a testament to', 'rich tapestry', 'elevate your',
        'revolutioni[sz](?:e|es|ing)', 'cutting-edge', 'supercharge', 'in conclusion', 'when it comes to', 'embark on', 'treasure trove', 'furthermore', 'moreover', 'not just [\w\s-]{2,40}, (?:but|it\'s)',
    ];

    /** @return list<string> every use, as written */
    public static function in(string $text): array
    {
        preg_match_all('/\b(?:'.implode('|', self::PATTERNS).')\b/iu', str_replace('’', "'", $text), $m);

        return $m[0];
    }
}
