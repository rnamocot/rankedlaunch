<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Vote;
use App\Services\Awards;
use App\Services\Blog;
use App\Services\VisitorTracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    public function index()
    {
        $with = ['category'];

        $today = Product::launched()->whereDate('launch_date', today())->with($with)->withCount('comments')->ranked()->get();

        // Earlier days, newest first: yesterday's top five, then "Show more" loads older days.
        $yesterday = Product::launched()->whereDate('launch_date', today()->subDay())->with($with)->withCount('comments')->ranked()->get();
        $nextDay = self::previousLaunchDay(today()->subDay());

        // Sidebar: what's coming up, with "Notify me".
        $upcoming = Product::upcoming()->with($with)->orderBy('launch_date')->orderBy('id')->limit(5)->get();
        $remindedIds = auth()->check()
            ? auth()->user()->launchReminders()->whereIn('product_id', $upcoming->modelKeys())->pluck('product_id')->flip()->all()
            : [];
        $upcomingTotal = Product::upcoming()->count();
        $topMakers = LeaderboardController::topMakers(today()->startOfMonth(), 3);

        // Fair rotation, launch-day Pro apps first (see Product::featuredRotation).
        $featuredPool = Product::featuredPool();

        $lastWeekWinners = app(Awards::class)->winners('week', today()->subWeek());

        // "Pro verified" shelf: every live Pro launch, the ones featured right now first.
        $proTotal = Product::live()->pro()->count();
        $proShelf = $featuredPool->where('plan', 'pro')->whereNull('source')
            ->concat(Product::live()->pro()->with('category')->whereNotIn('id', $featuredPool->modelKeys())->ranked()->limit(12)->get())
            ->take(12)->values()->load('user');
        $featured = Product::featuredRotation(pool: $featuredPool);
        $featuredTotal = $featuredPool->count();
        // Sidebar "Featured" card cycles through every featured app, in the same fair order.
        $featuredSpot = Product::featuredRotation(max(1, min($featuredTotal, 10)), pool: $featuredPool);

        $week = Product::launchedBetween(today()->startOfWeek(), today())->with($with)->ranked()->limit(5)->get();

        // Hero panel second tab: this week's top, or the latest real launches early in a quiet week.
        $weekLabel = 'This week';
        if ($week->isEmpty()) {
            $week = Product::launched()->whereDate('launch_date', '<=', today())->with($with)->latest('launch_date')->ranked()->limit(5)->get();
            $weekLabel = 'Recent';
        }

        // "Top Charts" segmented control: this week and this month, by votes.
        $weekChart = Product::launchedBetween(today()->startOfWeek(), today())->with($with)->withCount('comments')->ranked()->limit(10)->get();
        $monthChart = Product::launchedBetween(today()->startOfMonth(), today())->with($with)->withCount('comments')->ranked()->limit(10)->get();

        $categories = Category::withCount(['products' => fn ($q) => $q->live()])
            ->get()
            ->where('products_count', '>', 0)
            ->sortByDesc('products_count')
            ->take(12);

        $pulse = self::pulse();

        // Small live numbers beside the hero.
        // The app riding the hero graph: a featured Pro launch (fair rotation), else today's #1.
        // Up to 3 featured apps slide through the banner; with none, today's #1 takes it alone.
        $spotlightProducts = Product::featuredRotation(3, pool: $featuredPool);
        $spotlight = $spotlightProducts->isNotEmpty()
            ? ['products' => $spotlightProducts, 'accent' => true]
            : ($today->first() ? ['products' => collect([$today->first()]), 'accent' => false] : null);

        $visitors = app(VisitorTracker::class)->stats();
        $heroStats = [
            'live' => ['Here right now', $visitors['live']],
            'today' => ['Visitors today', $visitors['today']],
            'launches' => ['Launching today', $today->count()],
            'clicks' => ['Visits sent to apps', (int) Product::live()->sum('clicks_count')],
            'apps' => ['All apps', Product::live()->count()],
            'members' => ['Members', User::whereNull('banned_at')->where('email', 'not like', '%'.User::PLACEHOLDER_DOMAIN)->count()],
        ];

        // "Happening now" stream and the flowing logo strip: real launches and activity only.
        $activity = PresenceController::events();
        $logoStrip = Product::live()->ranked()->limit(28)->get();
        $siteTotals = [
            'visitors' => $visitors['total'],
            'launches' => Product::launched()->count(),
            'upvotes' => (int) Product::live()->sum('votes_count'),
            'makers' => User::whereHas('products', fn ($q) => $q->whereNull('source'))->count(),
        ];

        // "All apps": every live product (launches and directory listings), newest first,
        // so the homepage never looks empty on a day without launches.
        $allApps = Product::live()->with($with)->withCount('comments')->latest('launch_date')->latest('id')->limit(24)->get();
        $allAppsTotal = Product::live()->count();

        $worthALook = Product::worthALook();

        $featuredPosts = app(Blog::class)->featured();

        return view('home', compact('featuredPosts', 'worthALook', 'today', 'yesterday', 'nextDay', 'featured', 'featuredTotal', 'week', 'categories', 'pulse', 'heroStats', 'weekLabel', 'featuredSpot', 'spotlight', 'upcoming', 'upcomingTotal', 'remindedIds', 'topMakers', 'activity', 'logoStrip', 'siteTotals', 'allApps', 'allAppsTotal', 'weekChart', 'monthChart', 'proShelf', 'proTotal', 'lastWeekWinners'));
    }

    /** One earlier launch day for the homepage feed's "Show more" button. */
    public function day(string $date): JsonResponse
    {
        $day = Carbon::parse($date)->startOfDay();
        abort_unless($day->lt(today()), 404);

        $products = Product::launched()->whereDate('launch_date', $day)->with('category')->withCount('comments')->ranked()->get();
        abort_if($products->isEmpty(), 404);

        $next = self::previousLaunchDay($day);

        return response()->json([
            'html' => view('partials.feed-day', ['day' => $day, 'products' => $products])->render(),
            'next' => $next?->toDateString(),
        ]);
    }

    /** The closest day before $before that had live launches, if any. */
    public static function previousLaunchDay(Carbon $before): ?Carbon
    {
        $date = Product::launched()->whereDate('launch_date', '<', $before)->max('launch_date');

        return $date ? Carbon::parse($date)->startOfDay() : null;
    }

    /**
     * Activity around today's launches for the banner: today's categories with counts,
     * and the latest upvotes (product and time only, never who voted).
     */
    public static function pulse(): array
    {
        $todayIds = Product::launched()->whereDate('launch_date', today())->pluck('id');

        $categories = Product::whereIn('id', $todayIds)->whereNotNull('category_id')
            ->with('category')->get()
            ->groupBy('category_id')
            ->map(fn ($items) => [
                'name' => $items->first()->category->name,
                'url' => route('category', $items->first()->category),
                'count' => $items->count(),
            ])
            ->sortByDesc('count')->values()->take(8)->all();

        $latest = Vote::with('product:id,name,slug')
            ->whereIn('product_id', $todayIds)
            ->latest()->limit(6)->get()
            ->filter(fn ($v) => $v->product)
            ->map(fn ($v) => [
                'name' => $v->product->name,
                'url' => route('product', $v->product),
                'ago' => $v->created_at->diffForHumans(short: true),
            ])->values()->all();

        return ['categories' => $categories, 'latest' => $latest];
    }

    /** Today's top launches for the homepage banner, refreshed by the browser every ~20s. */
    public function liveToday()
    {
        $top = Cache::remember('live-today', 10, fn () => Product::launched()
            ->with('category')
            ->whereDate('launch_date', today())
            ->ranked()
            ->limit(5)
            ->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'tagline' => $p->tagline,
                'category' => $p->category?->name,
                'logo' => $p->logoUrl(),
                'url' => route('product', $p),
                'votes' => $p->votes_count,
            ])
            ->all());

        $pulse = Cache::remember('live-pulse', 10, fn () => self::pulse());

        return response()->json(['top' => $top] + $pulse)->header('Cache-Control', 'no-store');
    }
}
