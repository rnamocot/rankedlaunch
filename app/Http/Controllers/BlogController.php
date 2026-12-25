<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Blog;
use App\Services\WeeklyRecap;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Guides for makers: launch platforms, launch day, first users, backlinks and marketing. */
class BlogController extends Controller
{
    public function index(Request $request, Blog $blog, WeeklyRecap $recaps): View
    {
        $topics = $blog->topics();
        $topic = $topics->has($request->query('topic')) ? $request->query('topic') : null;

        $posts = $blog->all()->map(fn (array $post) => $post + ['minutes' => $blog->readingMinutes($post)]);

        return view('blog.index', [
            'posts' => $posts,
            'filtered' => $topic ? $posts->where('topic', $topic)->values() : null,
            'topics' => $topics,
            'topic' => $topic,
            'recaps' => $recaps->weeks()->take(3),
            'scheduled' => $request->user()?->is_admin ? $blog->scheduled() : collect(),
        ]);
    }

    /** "Top launches of the week", built from real launches. */
    public function weekly(string $monday, WeeklyRecap $recaps): View
    {
        $date = rescue(fn () => Carbon::createFromFormat('!Y-m-d', $monday), report: false);
        $recap = $date && $date->toDateString() === $monday ? $recaps->find($date) : null;
        abort_unless($recap, 404);

        return view('blog.weekly', ['recap' => $recap]);
    }

    public function show(Request $request, Blog $blog, string $slug): View
    {
        // Admins can read scheduled guides before they go live.
        $post = $blog->find($slug) ?? ($request->user()?->is_admin ? $blog->scheduled()->firstWhere('slug', $slug) : null);
        abort_unless($post, 404);

        $body = view($post['view'])->render();

        // Table of contents from the post's <h2 id="..."> headings.
        preg_match_all('/<h2 id="([^"]+)">(.*?)<\/h2>/s', $body, $matches, PREG_SET_ORDER);
        $toc = array_map(fn (array $m): array => ['id' => $m[1], 'title' => strip_tags($m[2])], $matches);

        return view('blog.show', [
            'post' => $post,
            'body' => $body,
            'toc' => $toc,
            'readingMinutes' => $blog->readingMinutes($post),
            'related' => $blog->related($slug),
            'proPicks' => self::proPicks(),
        ]);
    }

    /**
     * Pro apps shown on blog posts (a Pro perk): featured ones first, then other Pro launches.
     *
     * @return Collection<int, Product>
     */
    public static function proPicks(int $count = 3): Collection
    {
        $picks = Product::featuredRotation($count);

        if ($picks->count() < $count) {
            $picks = $picks->concat(Product::live()->pro()->with('category')->whereNotIn('id', $picks->modelKeys())
                ->latest('launch_date')->limit($count - $picks->count())->get());
        }

        return $picks->values();
    }
}
