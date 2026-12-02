<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Vote;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** The Pro analytics panel for one launch: daily trends, traffic sources, devices and countries. */
class LaunchAnalytics
{
    /**
     * @return array{
     *     days: int,
     *     series: array{views: list<array{date: Carbon, value: int}>, clicks: list<array{date: Carbon, value: int}>, votes: list<array{date: Carbon, value: int}>},
     *     tiles: list<array{label: string, value: string, change: int|null}>,
     *     breakdowns: array<string, list<array{label: string, views: int, share: float}>>,
     *     bestDay: array{date: Carbon, views: int}|null
     * }
     */
    public function forProduct(Product $product, int $days = 30): array
    {
        $from = today()->subDays($days - 1);

        $daily = DB::table('product_daily_stats')->where('product_id', $product->id)->where('date', '>=', $from->toDateString())
            ->get()->keyBy(fn ($row) => substr($row->date, 0, 10));
        $votes = Vote::where('product_id', $product->id)->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as n')->groupBy('day')->pluck('n', 'day');

        $series = ['views' => [], 'clicks' => [], 'votes' => []];
        for ($i = 0; $i < $days; $i++) {
            $day = $from->copy()->addDays($i);
            $key = $day->toDateString();
            $series['views'][] = ['date' => $day, 'value' => (int) ($daily[$key]->views ?? 0)];
            $series['clicks'][] = ['date' => $day, 'value' => (int) ($daily[$key]->clicks ?? 0)];
            $series['votes'][] = ['date' => $day, 'value' => (int) ($votes[$key] ?? 0)];
        }

        $sum = fn (string $metric, int $offset, int $length) => array_sum(array_slice(array_column($series[$metric], 'value'), $offset, $length));
        $change = function (string $metric) use ($sum): ?int {
            $now = $sum($metric, -7, 7);
            $before = $sum($metric, -14, 7);

            return $before ? (int) round(($now - $before) / $before * 100) : null;
        };

        $views = $sum('views', 0, $days);
        $clicks = $sum('clicks', 0, $days);

        $bestIndex = $views ? array_search(max(array_column($series['views'], 'value')), array_column($series['views'], 'value')) : null;

        return [
            'days' => $days,
            'series' => $series,
            'tiles' => [
                ['label' => 'Page views', 'value' => number_format($views), 'change' => $change('views')],
                ['label' => 'Visits to your site', 'value' => number_format($clicks), 'change' => $change('clicks')],
                ['label' => 'Click-through rate', 'value' => $views ? round($clicks / $views * 100, 1).'%' : '—', 'change' => null],
                ['label' => 'Upvotes', 'value' => number_format($sum('votes', 0, $days)), 'change' => $change('votes')],
            ],
            'breakdowns' => [
                'Sources' => $this->breakdown($product, 'source', $from, 8),
                'Devices' => $this->breakdown($product, 'device', $from, 3),
                'Countries' => $this->breakdown($product, 'country', $from, 8),
            ],
            'bestDay' => $bestIndex === null ? null : ['date' => $series['views'][$bestIndex]['date'], 'views' => $series['views'][$bestIndex]['value']],
        ];
    }

    /**
     * @return list<array{label: string, views: int, share: float}>
     */
    private function breakdown(Product $product, string $dimension, Carbon $from, int $limit): array
    {
        $rows = DB::table('product_traffic')
            ->where('product_id', $product->id)->where('dimension', $dimension)->where('date', '>=', $from->toDateString())
            ->selectRaw('value, SUM(views) as views')->groupBy('value')->orderByDesc('views')->get();

        $total = max(1, (int) $rows->sum('views'));

        return $rows->take($limit)
            ->map(fn ($row) => ['label' => $row->value, 'views' => (int) $row->views, 'share' => round($row->views / $total * 100, 1)])
            ->values()
            ->all();
    }
}
