<?php

namespace Database\Seeders;

use App\Domain\Catalog\Enums\PricingModel;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Enums\ProductType;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductFeature;
use App\Domain\Catalog\Models\Tag;
use App\Domain\Catalog\Support\Needs;
use App\Domain\Content\Models\BlogPost;
use App\Domain\Discovery\Models\Comparison;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Local development sample catalog: clearly fictional products on .example domains.
 * Refuses to run outside the local environment. Deterministic and idempotent.
 */
class DevCatalogSeeder extends Seeder
{
    private const PREFIXES = ['Nova', 'Lumen', 'Quanta', 'Pixel', 'Orbit', 'Zephyr', 'Cobalt', 'Mosaic', 'Ember', 'Vertex'];

    private const SUFFIXES = ['Flow', 'Forge', 'Pilot', 'Desk', 'Base', 'Loop', 'Works'];

    private const TAGS = ['ai', 'api', 'no-code', 'open-source', 'collaboration', 'automation', 'analytics', 'mobile', 'enterprise', 'startup', 'chatbot', 'integrations'];

    /** Made-up prices covering every estimator case; every sixth product has none. */
    private static function samplePricing(int $i, string $slug): array
    {
        $sourced = ['source_url' => "https://{$slug}.example/pricing", 'checked_at' => now()->subDays(12)->toDateString()];
        $price = fn (string $plan, string $kind, string $interval, int $minor, array $more = []) => $more + ['plan' => $plan, 'kind' => $kind, 'interval' => $interval, 'amount_minor' => $minor, 'currency' => 'USD'] + $sourced;

        return match ($i % 6) {
            0 => [$price('Team', 'per_seat', 'month', 1200), $price('Team', 'per_seat', 'year', 12000), ['plan' => 'Enterprise', 'kind' => 'custom'] + $sourced],
            1 => [$price('Company', 'flat', 'month', 4900, ['max_seats' => 50])],
            2 => [['plan' => 'Free', 'kind' => 'free', 'max_seats' => 5] + $sourced, $price('Pro', 'per_seat', 'month', 900, ['min_seats' => 3, 'currency' => 'EUR'])],
            3 => [$price('Business', 'per_seat', 'month', 1500, ['checked_at' => now()->subDays(200)->toDateString()])],
            4 => [['plan' => 'Starter', 'kind' => 'flat', 'interval' => 'month', 'amount_minor' => 1900, 'currency' => 'USD']],
            default => [],
        };
    }

    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $this->call(CategorySeeder::class);

        $categories = Category::query()->orderBy('sort_order')->get();
        $tags = collect(self::TAGS)->map(fn ($t) => Tag::query()->firstOrCreate(['slug' => $t], ['name' => $t]));
        // Agrees with samplePricing().
        $pricing = [PricingModel::Paid, PricingModel::Paid, PricingModel::Freemium, PricingModel::Paid, PricingModel::Paid, PricingModel::Unknown];
        $types = array_column(ProductType::cases(), 'value');
        // Mostly published, with enough other states to demonstrate that they stay hidden.
        $statuses = [...array_fill(0, 38, ProductStatus::Published), ...array_fill(0, 4, ProductStatus::Draft), ...array_fill(0, 4, ProductStatus::Pending), ...array_fill(0, 2, ProductStatus::Rejected), ...array_fill(0, 2, ProductStatus::Suspended)];

        // Seed a local generator, not the global RNG.
        $rng = new Randomizer(new Mt19937(1234));
        for ($i = 0; $i < 50; $i++) {
            $name = self::PREFIXES[$i % 10].self::SUFFIXES[intdiv($i, 10) + ($i % 2)];
            $slug = Str::slug($name);
            $status = $statuses[$i];
            $published = $status === ProductStatus::Published;
            $category = $categories[$i % $categories->count()];

            $product = Product::query()->updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'tagline' => "{$name}: a fictional {$category->name} product for demos.",
                'description' => "{$name} is sample data for local development. It does not exist.\n\nUse it to try filtering, sorting and the detail page.",
                'website_url' => 'https://'.$slug.'.example',
                'status' => $status,
                'pricing_model' => $pricing[$i % 6],
                'product_type' => $types[$rng->getInt(0, count($types) - 1)],
                'is_featured' => $published && $i % 9 === 0,
                'featured_at' => $published && $i % 9 === 0 ? now() : null,
                'reviews_count' => 0,
                'rating_avg' => null,
                'weighted_rating' => null,
                'published_at' => $published ? now()->subDays($rng->getInt(0, 90)) : null,
            ]);

            $product->syncCategories(array_values(array_unique([$category->id, $categories[($i + 3) % $categories->count()]->id])));
            $product->tags()->sync(array_slice($rng->shuffleArray($tags->pluck('id')->all()), 0, 3));

            if ($product->pricingRules()->doesntExist()) {
                $product->pricingRules()->createMany(self::samplePricing($i, $slug));
            }

            // Every third need stays unknown, and some answers are "no".
            foreach (array_keys(Needs::labels()) as $n => $key) {
                if (($i + $n) % 3 !== 0) {
                    $product->facts()->firstOrCreate(['key' => $key], ['supported' => ($i + $n) % 5 !== 0, 'source_url' => "https://{$slug}.example/docs/{$key}", 'checked_at' => now()->subDays(20 + $i * 3)->toDateString()]);
                }
            }

            if ($product->features()->doesntExist()) {
                foreach (['Fast setup', 'Team sharing', 'Usage insights'] as $n => $title) {
                    ProductFeature::query()->create(['product_id' => $product->id, 'title' => $title, 'description' => "Sample feature for {$name}.", 'sort_order' => $n]);
                }
            }
        }

        $this->editorialSamples();
    }

    /** A few examples of what editors write: views, comparisons, picks and guides. */
    private function editorialSamples(): void
    {
        $products = Product::query()->where('status', ProductStatus::Published->value)->orderBy('id')->limit(12)->get();
        foreach ($products->take(6) as $p) {
            $p->update(['editorial' => [
                'best_for' => 'Sample text: small teams that want to try the layout of this page.',
                'pros' => ['Sample pro: short setup', 'Sample pro: clear plans'],
                'cons' => ['Sample con: does not exist'],
                'faq' => [['question' => "Is {$p->name} a real product?", 'answer' => 'No. It is sample data for local development.']],
                'reviewed_at' => now()->subDays(9)->toDateString(),
            ]]);
        }
        foreach ($products->chunk(2) as $pair) {
            [$a, $b] = [$pair->first(), $pair->last()];
            Comparison::query()->firstOrCreate(['product_a_id' => $a->id, 'product_b_id' => $b->id], [
                'summary' => "Sample comparison of two fictional products, {$a->name} and {$b->name}. A real one says who each product suits and why.",
                'published_at' => now(),
            ]);
            DB::table('product_alternatives')->insertOrIgnore([
                'product_id' => $a->id, 'alternative_product_id' => $b->id, 'position' => 0,
                'reason' => 'Sample reason: covers the same job with a different price.', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        foreach (['How to choose a CRM', 'What to ask before you buy per-person software', 'Moving your data to a new tool'] as $n => $title) {
            BlogPost::query()->firstOrCreate(['slug' => Str::slug($title)], [
                'title' => $title, 'excerpt' => 'Sample guide for local development.', 'content' => '<p>Sample guide for local development.</p>',
                'status' => 'published', 'published_at' => now()->subDays($n + 1),
            ]);
        }
    }
}
