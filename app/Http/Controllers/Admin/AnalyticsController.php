<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\Vote;
use App\Services\SiteTraffic;
use App\Services\VisitorTracker;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    /** Period key in the URL => label. */
    public const PERIODS = [
        'today' => 'Today', 'yesterday' => 'Yesterday', '7' => '7 days', '30' => '30 days', '90' => '90 days', 'all' => 'All time',
    ];

    /** Charts stay readable: at least a week of bars, at most a quarter. */
    private const MIN_CHART_DAYS = 7;

    private const MAX_CHART_DAYS = 90;

    public function __invoke(Request $request, VisitorTracker $visitors, SiteTraffic $traffic): View
    {
        $requested = $request->query('period', $request->query('days'));
        $period = is_string($requested) && isset(self::PERIODS[$requested]) ? $requested : '30';

        // First and last day of the period, both included.
        $to = $period === 'yesterday' ? today()->subDay() : today();
        $from = match ($period) {
            'today', 'yesterday' => $to->copy(),
            'all' => $this->firstDay(),
            default => today()->subDays((int) $period - 1),
        };
        $days = (int) $from->diffInDays($to) + 1;
        $chartDays = min(self::MAX_CHART_DAYS, max(self::MIN_CHART_DAYS, $days));
        $chartFrom = $to->copy()->subDays($chartDays - 1);

        $stats = $this->within(DB::table('product_daily_stats'), 'date', $from, $to);
        $views = (int) (clone $stats)->sum('views');
        $clicks = (int) (clone $stats)->sum('clicks');

        $kpis = [
            $this->kpi('New visitors', DB::table('visitors'), 'first_seen_at', $from, $to, $period),
            ['label' => 'Visitors right now', 'value' => $visitors->stats()['live'], 'sub' => number_format($visitors->stats()['today']).' today'],
            $this->kpi('App page views', DB::table('product_daily_stats'), 'date', $from, $to, $period, 'views'),
            ['label' => 'Website clicks', 'value' => $clicks, 'sub' => ($views ? round($clicks / $views * 100, 1) : 0).'% of views click through'],
            $this->kpi('Sign-ups', User::query(), 'created_at', $from, $to, $period),
            $this->kpi('Apps submitted', Product::where('status', '!=', 'draft'), 'created_at', $from, $to, $period),
            $this->kpi('Votes', Vote::query(), 'created_at', $from, $to, $period),
            $this->kpi('Subscribers', Subscriber::whereNull('unsubscribed_at'), 'created_at', $from, $to, $period),
        ];

        $charts = [
            'New visitors' => [$this->daily(DB::table('visitors'), 'first_seen_at', 'COUNT(*)', $chartFrom, $to), 'int'],
            'App page views' => [$this->daily(DB::table('product_daily_stats'), 'date', 'SUM(views)', $chartFrom, $to), 'int'],
            'Website clicks' => [$this->daily(DB::table('product_daily_stats'), 'date', 'SUM(clicks)', $chartFrom, $to), 'int'],
            'Sign-ups' => [$this->daily(User::query(), 'created_at', 'COUNT(*)', $chartFrom, $to), 'int'],
            'Apps submitted' => [$this->daily(Product::where('status', '!=', 'draft'), 'created_at', 'COUNT(*)', $chartFrom, $to), 'int'],
            'Revenue' => [$this->daily(Payment::where('status', 'paid'), 'created_at', 'SUM(amount)', $chartFrom, $to), 'money'],
        ];

        $topProducts = Product::query()
            ->joinSub(
                $this->within(DB::table('product_daily_stats'), 'date', $from, $to)
                    ->selectRaw('product_id, SUM(views) as period_views, SUM(clicks) as period_clicks')->groupBy('product_id'),
                'period', 'period.product_id', '=', 'products.id'
            )
            ->select('products.*', 'period.period_views', 'period.period_clicks')
            ->orderByDesc('period.period_views')
            ->limit(10)
            ->get();

        $statuses = Product::selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
        $plans = $this->within(Product::where('status', '!=', 'draft'), 'created_at', $from, $to)
            ->selectRaw('plan, COUNT(*) as n')->groupBy('plan')->pluck('n', 'plan');
        $sources = $this->within(Subscriber::query(), 'created_at', $from, $to)
            ->selectRaw("COALESCE(source, 'unknown') as source, COUNT(*) as n")->groupBy('source')->orderByDesc('n')->pluck('n', 'source');

        return view('admin.analytics', [
            'period' => $period,
            'chartPeriod' => $period === 'yesterday' ? 'Week to yesterday' : "Last {$chartDays} days",
            'kpis' => $kpis,
            'charts' => $charts,
            'topProducts' => $topProducts,
            'statuses' => $statuses,
            'plans' => $plans,
            'sources' => $sources,
            'traffic' => $traffic->report($from, $to),
            'appSources' => $traffic->appSources($from, $to, $topProducts->modelKeys()),
        ]);
    }

    /** The first day with any data, for "All time". */
    private function firstDay(): Carbon
    {
        $first = collect([DB::table('visitors')->min('first_seen_at'), User::min('created_at'), Product::min('created_at'), DB::table('product_daily_stats')->min('date')])
            ->filter()->min();

        return $first ? Carbon::parse($first)->startOfDay()->min(today()) : today();
    }

    /** Limit a query to whole days, from $from to $to, both included. */
    private function within(EloquentBuilder|QueryBuilder $query, string $column, Carbon $from, Carbon $to): EloquentBuilder|QueryBuilder
    {
        return $query->where($column, '>=', $from->toDateString())->where($column, '<', $to->copy()->addDay()->toDateString());
    }

    /**
     * A KPI with the change against the previous period of the same length.
     *
     * @return array{label: string, value: int, sub: string, change: ?int}
     */
    private function kpi(string $label, EloquentBuilder|QueryBuilder $query, string $column, Carbon $from, Carbon $to, string $period, ?string $sumColumn = null): array
    {
        $aggregate = function (Carbon $start, Carbon $end) use ($query, $column, $sumColumn): int {
            $rows = $this->within(clone $query, $column, $start, $end);

            return $sumColumn ? (int) $rows->sum($sumColumn) : $rows->count();
        };
        $current = $aggregate($from, $to);

        if ($period === 'all') {
            return ['label' => $label, 'value' => $current, 'sub' => 'since '.$from->format('M j, Y'), 'change' => null];
        }

        $length = (int) $from->diffInDays($to) + 1;
        $previous = $aggregate($from->copy()->subDays($length), $from->copy()->subDay());

        // Today isn't over, so a percentage against a full day would always look like a drop.
        if ($period === 'today') {
            return ['label' => $label, 'value' => $current, 'sub' => number_format($previous).' all day yesterday', 'change' => null];
        }

        $change = $previous ? (int) round(($current - $previous) / $previous * 100) : null;

        return [
            'label' => $label,
            'value' => $current,
            'sub' => $change === null ? 'no earlier data' : ($change >= 0 ? '+' : '').$change.'% vs '.($period === 'yesterday' ? 'the day before' : 'previous period'),
            'change' => $change,
        ];
    }

    /**
     * One value per day from $from to $to (missing days are 0).
     *
     * @return list<array{date: Carbon, value: int}>
     */
    private function daily(EloquentBuilder|QueryBuilder $query, string $column, string $aggregate, Carbon $from, Carbon $to): array
    {
        $rows = $this->within(clone $query, $column, $from, $to)
            ->selectRaw("DATE({$column}) as day, {$aggregate} as total")
            ->groupBy(DB::raw("DATE({$column})"))
            ->pluck('total', 'day');

        return collect(range(0, (int) $from->diffInDays($to)))->map(function (int $i) use ($from, $rows) {
            $day = $from->copy()->addDays($i);

            return ['date' => $day, 'value' => (int) ($rows[$day->toDateString()] ?? 0)];
        })->all();
    }
}
