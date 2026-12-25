<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/** "Top launches of the week" blog posts, built from real launches once a Monday-to-Sunday week is over. */
class WeeklyRecap
{
    public const TOP = 10;

    /** Quieter weeks don't get a post. */
    public const MIN_LAUNCHES = 3;

    /**
     * Every finished week with enough launches, newest first.
     *
     * @return Collection<int, array{monday: Carbon, total: int, votes: int, title: string, range: string, summary: string, url: string}>
     */
    public function weeks(): Collection
    {
        $weeks = Cache::remember('weekly-recaps:v2:'.today()->startOfWeek()->toDateString(), now()->addMinutes(30), fn (): array => $this->launches()
            ->whereDate('launch_date', '<', today()->startOfWeek())
            ->selectRaw('launch_date, COUNT(*) as launches, SUM(votes_count) as votes')->groupBy('launch_date')->toBase()->get()
            ->groupBy(fn ($row) => Carbon::parse($row->launch_date)->startOfWeek()->toDateString())
            ->map(fn (Collection $days) => ['total' => (int) $days->sum('launches'), 'votes' => (int) $days->sum('votes')])
            ->filter(fn (array $week) => $week['total'] >= self::MIN_LAUNCHES)
            ->sortKeysDesc()->all());

        return collect($weeks)->map(fn (array $week, string $monday) => $this->summary(Carbon::parse($monday), $week['total'], $week['votes']))->values();
    }

    /**
     * One week's recap, or null when the week isn't over or was too quiet.
     *
     * @return array{monday: Carbon, total: int, title: string, url: string, launches: Collection<int, Product>, more: Collection<int, Product>, votes: int, topCategories: Collection<string, int>}|null
     */
    public function find(Carbon $monday): ?array
    {
        if (! $monday->isMonday() || $monday->gte(today()->startOfWeek())) {
            return null;
        }

        $all = $this->launches()
            ->whereDate('launch_date', '>=', $monday)->whereDate('launch_date', '<=', $monday->copy()->addDays(6))
            ->with('category', 'user')->ranked()->get();

        if ($all->count() < self::MIN_LAUNCHES) {
            return null;
        }

        return $this->summary($monday, $all->count(), (int) $all->sum('votes_count')) + [
            'launches' => $all->take(self::TOP),
            'more' => $all->slice(self::TOP)->values(),
            'topCategories' => $all->countBy(fn (Product $product) => $product->category?->name)->forget('')->sortDesc()->take(3),
        ];
    }

    /**
     * Weeks where nobody voted are "new apps", never "top launches".
     *
     * @return array{monday: Carbon, total: int, votes: int, title: string, range: string, summary: string, url: string}
     */
    private function summary(Carbon $monday, int $total, int $votes): array
    {
        $sunday = $monday->copy()->addDays(6);
        $range = $monday->format('M j').' to '.$sunday->format($monday->isSameMonth($sunday) ? 'j, Y' : 'M j, Y');

        return [
            'monday' => $monday,
            'total' => $total,
            'votes' => $votes,
            'title' => ($votes ? 'Top launches of the week: ' : "{$total} new apps launched this week: ").$range,
            'range' => $range,
            'summary' => "{$total} new ".Str::plural('app', $total).' launched on RankedLaunch'.($votes ? ', starting with the most upvoted.' : '. See what makers shipped.'),
            'url' => route('blog.weekly', $monday->toDateString()),
        ];
    }

    private function launches(): Builder
    {
        return Product::launched()->whereHas('user', fn ($maker) => $maker->whereNull('banned_at'));
    }
}
