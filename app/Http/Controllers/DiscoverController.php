<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\Blog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Buyer-side discovery: search, filters, and "alternatives to X" pages. */
class DiscoverController extends Controller
{
    public const SORTS = ['top' => 'Most upvoted', 'new' => 'Newest', 'trending' => 'Trending'];

    /** "Surprise me": a random app from the least-visited recent launches, so quiet apps get the visit. */
    public function surprise(): RedirectResponse
    {
        $product = Product::worthALook(12)->shuffle()->first() ?? Product::live()->inRandomOrder()->first();

        return $product ? redirect()->route('product', $product) : redirect()->route('discover');
    }

    public function index(Request $request, Blog $blog)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', 'string', 'exists:categories,slug'],
            'pricing' => ['nullable', Rule::in(array_keys(Product::PRICING_TYPES))],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
            'pro' => ['nullable', Rule::in(['1'])],
        ]);

        $q = trim($filters['q'] ?? '');
        $sort = $filters['sort'] ?? 'top';

        $products = Product::live()->with('category')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")
                ->orWhere('tagline', 'like', "%{$q}%")
                ->orWhere('description', 'like', "%{$q}%")))
            ->when($filters['category'] ?? null, fn ($query, $slug) => $query->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->when($filters['pricing'] ?? null, fn ($query, $pricing) => $query->where('pricing_type', $pricing))
            ->when($filters['pro'] ?? null, fn ($query) => $query->pro())
            ->when($sort === 'new', fn ($query) => $query->latest('launch_date')->orderByDesc('votes_count'))
            ->when($sort === 'trending', fn ($query) => $query->whereDate('launch_date', '>=', today()->subDays(30))->ranked())
            // Pro launches are shown first for their featured week (a paid perk), then by votes.
            ->when($sort === 'top', fn ($query) => $query->orderByRaw('CASE WHEN featured_until > ? THEN 1 ELSE 0 END DESC', [now()])->ranked())
            ->paginate(24)
            ->withQueryString();

        return view('discover', [
            'products' => $products,
            'categories' => Category::withCount(['products' => fn ($query) => $query->live()])->orderBy('sort')->get(),
            'totalLive' => Product::live()->count(),
            'posts' => $blog->all()->take(4),
            'filters' => $filters + ['q' => $q, 'sort' => $sort, 'pro' => null],
            'proCount' => Product::live()->pro()->count(),
            'sorts' => self::SORTS,
        ]);
    }

    public function alternatives(Product $product)
    {
        abort_unless($product->isLive(), 404);

        $alternatives = Product::live()->with('category')
            ->whereKeyNot($product->id)
            ->where('category_id', $product->category_id)
            ->ranked()
            ->limit(20)
            ->get();

        // Thin pages hurt SEO: send visitors to the product if there's nothing to compare.
        if ($alternatives->count() < 2) {
            return redirect()->route('product', $product);
        }

        return view('alternatives', compact('product', 'alternatives'));
    }
}
