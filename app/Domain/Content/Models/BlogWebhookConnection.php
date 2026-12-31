<?php

namespace App\Domain\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** The single row that lets a writing tool send articles in. Only a hash of its token is stored. */
class BlogWebhookConnection extends Model
{
    protected $guarded = ['id', 'singleton'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'always_draft' => 'boolean', 'token_created_at' => 'datetime', 'last_rejected_at' => 'datetime'];
    }

    public static function current(): self
    {
        return static::query()->first() ?? static::query()->firstOrCreate(['singleton' => true])->refresh();
    }

    /** A new token replaces the old one, which stops working at once. */
    public function issueToken(): string
    {
        $token = 'bsw_'.Str::random(48);
        $this->update(['token_hash' => hash('sha256', $token), 'token_hint' => substr($token, -4), 'token_created_at' => now(), 'last_rejected_at' => null]);

        return $token;
    }

    public function accepts(?string $token): bool
    {
        return $this->enabled && $this->token_hash !== null && filled($token) && hash_equals($this->token_hash, hash('sha256', (string) $token));
    }
}
