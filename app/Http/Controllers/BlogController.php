<?php

namespace App\Http\Controllers;

use App\Services\Blog;
use Illuminate\View\View;

/** Guides for makers: launch platforms, launch day, first users, backlinks and marketing. */
class BlogController extends Controller
{
    public function index(Blog $blog): View
    {
        return view('blog.index', ['posts' => $blog->all()]);
    }

    public function show(Blog $blog, string $slug): View
    {
        $post = $blog->find($slug);
        abort_unless($post, 404);

        $body = view($post['view'])->render();

        // Table of contents from the post's <h2 id="..."> headings.
        preg_match_all('/<h2 id="([^"]+)">(.*?)<\/h2>/s', $body, $matches, PREG_SET_ORDER);
        $toc = array_map(fn (array $m): array => ['id' => $m[1], 'title' => strip_tags($m[2])], $matches);

        return view('blog.show', [
            'post' => $post,
            'body' => $body,
            'toc' => $toc,
            'readingMinutes' => max(1, (int) round(str_word_count(strip_tags($body)) / 230)),
            'related' => $blog->related($slug),
        ]);
    }
}
