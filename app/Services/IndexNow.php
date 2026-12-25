<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Tells Bing and other IndexNow search engines about new app pages the hour they go live.
 * AI assistants lean on those indexes, so new launches can show up in answers sooner. Sends public page addresses only.
 */
class IndexNow
{
    private const ENDPOINT = 'https://api.indexnow.org/indexnow';

    /** Not a secret: search engines read it from /indexnow.txt to check the site is ours. */
    public function key(): string
    {
        return substr(hash('sha256', 'indexnow'.config('app.key')), 0, 32);
    }

    /** Submit launches from today and yesterday that haven't been sent yet. */
    public function submitNewLaunches(): int
    {
        if (! config('rankedlaunch.indexnow')) {
            return 0;
        }

        $products = Product::live()->whereDate('launch_date', '>=', today()->subDay())->get()
            ->reject(fn (Product $product) => Cache::has("indexnow:{$product->id}"));

        if ($products->isEmpty()) {
            return 0;
        }

        try {
            Http::timeout(10)->post(self::ENDPOINT, [
                'host' => parse_url(route('home'), PHP_URL_HOST),
                'key' => $this->key(),
                'keyLocation' => route('indexnow.key'),
                'urlList' => $products->map(fn (Product $product) => route('product', $product))->values()->all(),
            ])->throw();
        } catch (Throwable $e) {
            Log::warning('IndexNow submission failed', ['error' => $e->getMessage()]);

            return 0;
        }

        $products->each(fn (Product $product) => Cache::put("indexnow:{$product->id}", true, now()->addDays(3)));

        return $products->count();
    }
}
