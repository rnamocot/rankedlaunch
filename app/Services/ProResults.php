<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;

/**
 * A real Pro app's numbers for the homepage and pricing page. Only apps whose maker agreed to it,
 * and only once the numbers mean something. With nobody to show, the section simply isn't there.
 */
class ProResults
{
    public const MIN_VIEWS = 100;

    public const MIN_VISITS = 10;

    public function __construct(private LaunchAnalytics $analytics) {}

    /**
     * @return array{product: Product, sources: list<array{label: string, views: int, share: float}>}|null
     */
    public function best(): ?array
    {
        $id = Cache::remember('pro-results', now()->addMinutes(30), fn (): int => (int) $this->eligible()->orderByDesc('clicks_count')->value('id'));
        // Checked again outside the cache, so opting out takes effect right away.
        $product = $id ? $this->eligible()->with('user', 'category')->find($id) : null;

        return $product ? [
            'product' => $product,
            'sources' => array_slice($this->analytics->forProduct($product, 90)['breakdowns']['Sources'], 0, 4),
        ] : null;
    }

    public function ready(Product $product): bool
    {
        return $product->views_count >= self::MIN_VIEWS && $product->clicks_count >= self::MIN_VISITS;
    }

    private function eligible()
    {
        return Product::launched()->pro()->where('showcase_results', true)
            ->where('views_count', '>=', self::MIN_VIEWS)->where('clicks_count', '>=', self::MIN_VISITS)
            ->whereHas('user', fn ($maker) => $maker->whereNull('banned_at'));
    }
}
