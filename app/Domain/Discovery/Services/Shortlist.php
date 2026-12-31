<?php

namespace App\Domain\Discovery\Services;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Services\HomeFeed;
use App\Domain\Community\Actions\SetBookmark;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/** Saved products: bookmarks for signed-in people, a session list for guests that moves to their account at sign-in. */
final class Shortlist
{
    public const GUEST_MAX = 20;

    private const KEY = 'shortlist';

    public function __construct(private readonly SetBookmark $bookmark) {}

    /** @return list<int> newest first */
    public static function guestIds(Session $session): array
    {
        return array_values(array_filter((array) $session->get(self::KEY, []), 'is_int'));
    }

    /** False when a guest's list is full. */
    public function add(Product $product, ?User $user, Session $session): bool
    {
        if ($user) {
            $this->bookmark->handle($user, $product, true);

            return true;
        }
        $ids = self::guestIds($session);
        if (in_array($product->id, $ids, true)) {
            return true;
        }
        if (count($ids) >= self::GUEST_MAX) {
            return false;
        }
        $session->put(self::KEY, [$product->id, ...$ids]);

        return true;
    }

    public function remove(Product $product, ?User $user, Session $session): void
    {
        if ($user) {
            $this->bookmark->handle($user, $product, false);

            return;
        }
        $session->put(self::KEY, array_values(array_diff(self::guestIds($session), [$product->id])));
    }

    /** @return Collection<int, Product> published products only, newest first */
    public function products(?User $user, Session $session): Collection
    {
        $ids = $user
            ? DB::table('bookmarks')->where('user_id', $user->id)->orderByDesc('created_at')->orderByDesc('id')->limit(100)->pluck('product_id')->all()
            : self::guestIds($session);
        $order = array_flip($ids);

        return HomeFeed::published()->whereIn('id', $ids)->with('categories:id,name,slug')->get()->sortBy(fn (Product $p) => $order[$p->id])->values();
    }

    /** Runs at sign-in: the guest list becomes bookmarks. */
    public function moveToAccount(User $user, Session $session): void
    {
        foreach (HomeFeed::published()->whereIn('id', self::guestIds($session))->get() as $product) {
            $this->bookmark->handle($user, $product, true);
        }
        $session->forget(self::KEY);
    }
}
