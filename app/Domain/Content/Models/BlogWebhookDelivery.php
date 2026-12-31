<?php

namespace App\Domain\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** What arrived and what became of it. Holds field names only, so a new sender's format can be recognised. */
class BlogWebhookDelivery extends Model
{
    public const UPDATED_AT = null;

    private const KEEP = 200;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['fields' => 'array'];
    }

    /** @param  array<mixed>  $payload */
    public static function log(string $result, array $payload, ?string $message = null, ?BlogPost $post = null, ?string $title = null): void
    {
        $delivery = static::query()->create([
            'result' => $result, 'title' => Str::limit((string) ($post?->title ?? $title), 230) ?: null, 'message' => $message === null ? null : Str::limit($message, 490),
            'fields' => self::names($payload), 'blog_post_id' => $post?->id,
        ]);
        static::query()->where('id', '<=', $delivery->id - self::KEEP)->delete();
    }

    /** @return list<string> */
    private static function names(array $payload): array
    {
        $names = [];
        foreach ($payload as $key => $value) {
            $names[] = $key;
            if (is_array($value) && ! array_is_list($value)) {
                array_push($names, ...array_map(fn ($k) => "{$key}.{$k}", array_keys($value)));
            }
        }

        return array_map(fn ($n) => Str::limit(mb_scrub((string) $n), 60), array_slice($names, 0, 60));
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(BlogPost::class, 'blog_post_id');
    }
}
