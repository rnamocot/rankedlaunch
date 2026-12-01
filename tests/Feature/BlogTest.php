<?php

namespace Tests\Feature;

use App\Services\Blog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    public function test_blog_index_lists_every_post(): void
    {
        $response = $this->get('/blog')->assertOk()->assertSee('"@type":"Blog"', false);

        foreach (app(Blog::class)->all() as $post) {
            $response->assertSee($post['title'])->assertSee($post['url'], false);
        }
    }

    public function test_every_post_renders_with_seo_metadata_and_an_image(): void
    {
        foreach (app(Blog::class)->all() as $post) {
            $this->assertFileExists(public_path('images/blog/'.$post['slug'].'.webp'));

            $this->get($post['url'])->assertOk()
                ->assertSee($post['title'])
                ->assertSee('<meta name="description" content="'.e($post['description']).'">', false)
                ->assertSee('<meta property="og:type" content="article">', false)
                ->assertSee('"@type":"BlogPosting"', false)
                ->assertSee('"@type":"FAQPage"', false)
                ->assertSee('"@type":"BreadcrumbList"', false)
                ->assertSee($post['faq'][0][0]);
        }
    }

    public function test_blog_index_filters_by_topic_and_ignores_unknown_topics(): void
    {
        $launch = app(Blog::class)->find('product-launch-checklist');
        $tools = app(Blog::class)->find('crm-for-freelancers');

        $this->get('/blog?topic=Launch')->assertOk()
            ->assertSee('href="'.$launch['url'].'"', false)
            ->assertDontSee('href="'.$tools['url'].'"', false);

        $this->get('/blog?topic=Nonsense')->assertOk()->assertSee('href="'.$tools['url'].'"', false);
    }

    public function test_unknown_post_returns_not_found(): void
    {
        $this->get('/blog/does-not-exist')->assertNotFound();
    }

    public function test_blog_posts_are_in_the_sitemap(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk()->assertSee(route('blog.index'), false);

        foreach (app(Blog::class)->all() as $post) {
            $response->assertSee($post['url'], false);
        }
    }
}
