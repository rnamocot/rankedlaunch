<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\Vote;
use App\Services\VisitorTracker;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public const PERIODS = [7, 30, 90];

    public function __invoke(Request $request, VisitorTracker $visitors): View
    {
        $days = in_array((int) $request->query('days'), self::PERIODS) ? (int) $request->query('days') : 30;
        $from = today()->subDays($days - 1);
        $previousFrom = $from->copy()->subDays($days);

        $stats = DB::table('product_daily_stats');
        $views = (int) (clone $stats)->where('date', '>=', $from)->sum('views');
        $clicks = (int) (clone $stats)->where('date', '>=', $from)->sum('clicks');

        $kpis = [
            $this->kpi('New visitors', DB::table('visitors'), 'first_seen_at', $from, $previousFrom),
            ['label' => 'Visitors right now', 'value' => $visitors->stats()['live'], 'sub' => number_format($visitors->stats()['today']).' today'],
            $this->kpi('App page views', DB::table('product_daily_stats'), 'date', $from, $previousFrom, 'views'),
            ['label' => 'Website clicks', 'value' => $clicks, 'sub' => ($views ? round($clicks / $views * 100, 1) : 0).'% of views click through'],
            $this->kpi('Sign-ups', User::query(), 'created_at', $from, $previousFrom),
            $this->kpi('Apps submitted', Product::where('status', '!=', 'draft'), 'created_at', $from, $previousFrom),
            $this->kpi('Votes', Vote::query(), 'created_at', $from, $previousFrom),
            $this->kpi('Subscribers', Subscriber::whereNull('unsubscribed_at'), 'created_at', $from, $previousFrom),
        ];

        $charts = [
            'New visitors' => [$this->daily(DB::table('visitors'), 'first_seen_at', 'COUNT(*)', $from, $days), 'int'],
            'App page views' => [$this->daily(DB::table('product_daily_stats'), 'date', 'SUM(views)', $from, $days), 'int'],
            'Website clicks' => [$this->daily(DB::table('product_daily_stats'), 'date', 'SUM(clicks)', $from, $days), 'int'],
            'Sign-ups' => [$this->daily(User::query(), 'created_at', 'COUNT(*)', $from, $days), 'int'],
            'Apps submitted' => [$this->daily(Product::where('status', '!=', 'draft'), 'created_at', 'COUNT(*)', $from, $days), 'int'],
            'Revenue' => [$this->daily(Payment::where('status', 'paid'), 'created_at', 'SUM(amount)', $from, $days), 'money'],
        ];

        $topProducts = Product::query()
            ->joinSub(
                DB::table('product_daily_stats')->where('date', '>=', $from)
                    ->selectRaw('product_id, SUM(views) as period_views, SUM(clicks) as period_clicks')->groupBy('product_id'),
                'period', 'period.product_id', '=', 'products.id'
            )
            ->select('products.*', 'period.period_views', 'period.period_clicks')
            ->orderByDesc('period.period_views')
            ->limit(10)
            ->get();

        $statuses = Product::selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
        $plans = Product::where('created_at', '>=', $from)->where('status', '!=', 'draft')
            ->selectRaw('plan, COUNT(*) as n')->groupBy('plan')->pluck('n', 'plan');
        $sources = Subscriber::where('created_at', '>=', $from)
            ->selectRaw("COALESCE(source, 'unknown') as source, COUNT(*) as n")->groupBy('source')->orderByDesc('n')->pluck('n', 'source');

        return view('admin.analytics', [
            'days' => $days,
            'kpis' => $kpis,
            'charts' => $charts,
            'topProducts' => $topProducts,
            'statuses' => $statuses,
            'plans' => $plans,
            'sources' => $sources,
        ]);
    }

    /**
     * A KPI with the change against the previous period of the same length.
     *
     * @return array{label: string, value: int, sub: string, change: ?int}
     */
    private function kpi(string $label, EloquentBuilder|QueryBuilder $query, string $column, Carbon $from, Carbon $previousFrom, ?string $sumColumn = null): array
    {
        $aggregate = fn ($q) => $sumColumn ? (int) $q->sum($sumColumn) : $q->count();
        $current = $aggregate((clone $query)->where($column, '>=', $from));
        $previous = $aggregate((clone $query)->where($column, '>=', $previousFrom)->where($column, '<', $from));
        $change = $previous ? (int) round(($current - $previous) / $previous * 100) : null;

        return [
            'label' => $label,
            'value' => $current,
            'sub' => $change === null ? 'no earlier data' : ($change >= 0 ? '+' : '').$change.'% vs previous period',
            'change' => $change,
        ];
    }

    /**
     * One value per day from $from to today (missing days are 0).
     *
     * @return list<array{date: Carbon, value: int}>
     */
    private function daily(EloquentBuilder|QueryBuilder $query, string $column, string $aggregate, Carbon $from, int $days): array
    {
        $rows = (clone $query)->where($column, '>=', $from)
            ->selectRaw("DATE({$column}) as day, {$aggregate} as total")
            ->groupBy(DB::raw("DATE({$column})"))
            ->pluck('total', 'day');

        return collect(range(0, $days - 1))->map(function (int $i) use ($from, $rows) {
            $day = $from->copy()->addDays($i);

            return ['date' => $day, 'value' => (int) ($rows[$day->toDateString()] ?? 0)];
        })->all();
    }
}
