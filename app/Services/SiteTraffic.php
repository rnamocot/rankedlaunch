<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Where visits to the whole site come from. Each browser session counts once, on the page it landed on. */
class SiteTraffic
{
    private const SESSION_KEY = 'visit_counted';

    public function __construct(private TrafficSource $sources, private VisitorTracker $visitors) {}

    /** Count this visit from the page's first check-in, which carries its path, referrer and ref/utm_source tag. */
    public function record(Request $request): void
    {
        $path = $request->input('path');

        if (! is_string($path) || ! str_starts_with($path, '/') || $request->session()->has(self::SESSION_KEY)
            || $request->user()?->is_admin || $this->visitors->isBot($request)) {
            return;
        }

        $request->session()->put(self::SESSION_KEY, true);

        $referrer = is_string($request->input('referrer')) ? $request->input('referrer') : null;
        $source = $this->sources->source($referrer, $request->getHost(), $request->input('ref'));

        // Already browsing when the session renewed: not a new arrival.
        if ($source === TrafficSource::OWN_SITE) {
            return;
        }

        DB::table('site_traffic')->upsert(
            [[
                'date' => today()->toDateString(),
                'source' => $source,
                'referrer' => $this->referringPage($referrer, $request->getHost()),
                'landing' => $this->landingPage($path),
                'visits' => 1,
            ]],
            ['date', 'source', 'referrer', 'landing'],
            ['visits' => DB::raw('visits + 1')],
        );
    }

    /**
     * Visits by source from $from to $to (both included), busiest first, with the pages that link here and where people land.
     *
     * @return array{total: int, sources: list<array{label: string, visits: int, share: float, referrers: array<string, int>, landings: array<string, int>}>}
     */
    public function report(Carbon $from, Carbon $to, int $limit = 15): array
    {
        $visits = DB::table('site_traffic')->whereBetween('date', [$from->toDateString(), $to->toDateString()]);
        $total = (int) (clone $visits)->sum('visits');
        $totals = (clone $visits)->selectRaw('source, SUM(visits) as n')
            ->groupBy('source')->orderByDesc('n')->orderBy('source')->limit($limit)->pluck('n', 'source');

        $breakdown = fn (string $column, string $source): array => (clone $visits)
            ->where('source', $source)->where($column, '!=', '')
            ->selectRaw("{$column} as page, SUM(visits) as n")
            ->groupBy($column)->orderByDesc('n')->limit(5)->pluck('n', 'page')
            ->map(fn ($n) => (int) $n)->all();

        return [
            'total' => $total,
            'sources' => $totals->map(fn ($n, $source) => [
                'label' => (string) $source,
                'visits' => (int) $n,
                'share' => round($n / max(1, $total) * 100, 1),
                'referrers' => $breakdown('referrer', (string) $source),
                'landings' => $breakdown('landing', (string) $source),
            ])->values()->all(),
        ];
    }

    /**
     * Views of app pages by source from $from to $to (both included): overall, and the top sources of the given apps.
     *
     * @param  list<int>  $productIds
     * @return array{totals: array<string, int>, products: array<int, array<string, int>>}
     */
    public function appSources(Carbon $from, Carbon $to, array $productIds): array
    {
        $views = DB::table('product_traffic')->where('dimension', 'source')->whereBetween('date', [$from->toDateString(), $to->toDateString()]);

        return [
            'totals' => (clone $views)->selectRaw('value, SUM(views) as n')
                ->groupBy('value')->orderByDesc('n')->limit(10)->pluck('n', 'value')
                ->map(fn ($n) => (int) $n)->all(),
            'products' => (clone $views)->whereIn('product_id', $productIds)
                ->selectRaw('product_id, value, SUM(views) as n')
                ->groupBy('product_id', 'value')->orderByDesc('n')->get()
                ->groupBy('product_id')
                ->map(fn ($rows) => $rows->take(4)->mapWithKeys(fn ($row) => [$row->value => (int) $row->n])->all())
                ->all(),
        ];
    }

    /** The linking page without its query string. Most sites only share their domain, so often just that. */
    private function referringPage(?string $referrer, string $ownHost): string
    {
        $parts = parse_url((string) $referrer);

        if (! is_array($parts) || ! in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host']) || $parts['host'] === $ownHost) {
            return '';
        }

        return mb_substr(mb_scrub($parts['host'].rtrim($parts['path'] ?? '', '/')), 0, 191);
    }

    /** The landing path without its query string, and never the secret token in a password reset link. */
    private function landingPage(string $path): string
    {
        $path = (string) strtok($path, '?#');

        return str_starts_with($path, '/reset-password/') ? '/reset-password' : mb_substr(mb_scrub($path), 0, 191);
    }
}
