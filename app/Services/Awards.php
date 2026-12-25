<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Winner awards: the top 5 launches of each finished day, week, month and year, with at least one upvote.
 * Each period's top 5 is loaded once (cached), so lists can show award ribbons cheaply.
 */
class Awards
{
    public const TOP = 5;

    /** Best first: a Product of the Year award outranks a Month award, and so on. */
    public const PERIODS = ['year', 'month', 'week', 'day'];

    /** @var array<string, array<int, int>> period key => [product id => rank] */
    private array $tops = [];

    /**
     * The best award a launch has earned, or null.
     *
     * @return array{label: string, short: string, period: string, rank: int}|null
     */
    public function best(Product $product): ?array
    {
        return $this->all($product)[0] ?? null;
    }

    /**
     * Every award a launch has earned, best first.
     *
     * @return list<array{label: string, short: string, period: string, rank: int}>
     */
    public function all(Product $product): array
    {
        if (! $product->isRankable()) {
            return [];
        }

        $awards = [];
        foreach (self::PERIODS as $period) {
            [$from, $to] = $this->bounds($period, $product->launch_date);
            if (! $to->isPast()) {
                continue;
            }

            $rank = $this->top($period, $from)[$product->id] ?? null;
            if ($rank) {
                $awards[] = $this->describe($period, $rank);
            }
        }

        return $awards;
    }

    /**
     * The top 5 of one finished period, in rank order.
     *
     * @return Collection<int, Product>
     */
    public function winners(string $period, Carbon $date): Collection
    {
        [$from] = $this->bounds($period, $date);
        $ranks = $this->top($period, $from);

        return Product::with('category', 'user')->whereIn('id', array_keys($ranks))->get()
            ->sortBy(fn (Product $product) => $ranks[$product->id])
            ->each(fn (Product $product) => $product->setAttribute('award_rank', $ranks[$product->id]))
            ->values();
    }

    /**
     * @return array{label: string, short: string, period: string, rank: int}
     */
    public function describe(string $period, int $rank): array
    {
        return [
            'label' => "#{$rank} Product of the ".ucfirst($period),
            'short' => "#{$rank} ".ucfirst($period),
            'period' => $period,
            'rank' => $rank,
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function bounds(string $period, Carbon $date): array
    {
        $date = $date->copy();

        return match ($period) {
            'year' => [$date->copy()->startOfYear(), $date->copy()->endOfYear()],
            'month' => [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()],
            'week' => [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()],
            default => [$date->copy()->startOfDay(), $date->copy()->endOfDay()],
        };
    }

    /**
     * [product id => rank] for the top 5 of the period starting at $from.
     * Same order as Product::rankBetween: votes, then the earlier submission.
     *
     * @return array<int, int>
     */
    private function top(string $period, Carbon $from): array
    {
        $key = $period.':'.$from->toDateString();

        return $this->tops[$key] ??= Cache::remember('awards:'.$key, now()->addMinutes(30), function () use ($period, $from): array {
            [$start, $end] = $this->bounds($period, $from);

            $ids = Product::launchedBetween($start, $end)
                ->where('votes_count', '>', 0)
                ->orderByDesc('votes_count')->orderBy('id')
                ->limit(self::TOP)->pluck('id')->all();

            return $ids ? array_combine($ids, range(1, count($ids))) : [];
        });
    }
}
