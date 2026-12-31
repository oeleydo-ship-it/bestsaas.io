<?php

namespace App\Domain\Catalog\Support;

/** The needs of config/needs.php: finder choices and comparison rows. */
final class Needs
{
    /** @return array<string, string> key => label */
    public static function labels(): array
    {
        return array_merge(...array_values(config('needs')));
    }

    /** @return list<array{group: string, needs: list<array{key: string, label: string}>}> */
    public static function groups(): array
    {
        $groups = [];
        foreach (config('needs') as $group => $needs) {
            $groups[] = ['group' => $group, 'needs' => array_map(fn ($key, $label) => compact('key', 'label'), array_keys($needs), $needs)];
        }

        return $groups;
    }
}
