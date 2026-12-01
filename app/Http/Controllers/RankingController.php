<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\Blog;

class RankingController extends Controller
{
    public const PERIODS = [
        'today' => 'Today',
        'week' => 'This week',
        'month' => 'This month',
        'year' => 'This year',
        'all-time' => 'All time',
    ];

    public function show(Blog $blog, string $period = 'all-time')
    {
        abort_unless(array_key_exists($period, self::PERIODS), 404);

        $query = match ($period) {
            'today' => Product::launched()->whereDate('launch_date', today()),
            'week' => Product::launchedBetween(today()->startOfWeek(), today()),
            'month' => Product::launchedBetween(today()->startOfMonth(), today()),
            'year' => Product::launchedBetween(today()->startOfYear(), today()),
            'all-time' => Product::launched(),
        };

        $products = (clone $query)->with('category')->ranked()->paginate(30);

        $categoryIds = (clone $query)->whereNotNull('category_id')
            ->selectRaw('category_id, COUNT(*) as n')->groupBy('category_id')->orderByDesc('n')->limit(6)->pluck('n', 'category_id');

        return view('rankings', [
            'products' => $products,
            'summary' => [
                'launches' => $products->total(),
                'upvotes' => (int) (clone $query)->sum('votes_count'),
            ],
            'topCategories' => Category::whereIn('id', $categoryIds->keys())->get()
                ->each(fn (Category $c) => $c->setAttribute('period_count', $categoryIds[$c->id]))
                ->sortByDesc('period_count')->values(),
            'posts' => $blog->all()->take(3),
            'period' => $period,
            'periods' => self::PERIODS,
        ]);
    }
}
