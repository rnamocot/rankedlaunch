{{-- Plain text, so values are printed unescaped (& stays &). User text is squished to one line. --}}
@php
    $line = fn (?string $text): string => Str::squish((string) $text);
    $proDays = config('rankedlaunch.plans.pro.featured_days');
    $proPrice = \App\Services\Pricing::dollars($pricing->priceFor('pro'));
@endphp
# RankedLaunch

> RankedLaunch ({!! url('/') !!}) is a free daily launch board where indie makers and startups launch new software, web apps and AI tools. New products go live every day at 00:00 UTC, the community ranks them by upvotes, and every launch keeps a permanent public page. It is an alternative to Product Hunt for makers without a large audience.

## Facts

- Type: product launch platform and software directory
- Cost to launch: free. {!! $paymentsAvailable ? "An optional Pro plan is {$proPrice}, paid once per launch, with no subscription." : 'There is no paid plan right now.' !!}
- Listed now: {!! number_format($total) !!} products in {!! $categories->count() !!} categories
- Who can launch: anyone with a working software product, new or already live
- Ranking: upvotes only. Paying never changes a rank.
- Awards: the top 5 of each day, week, month and year with at least one upvote
- Contact: {!! config('rankedlaunch.contact_email') !!}

## Common questions

### Where can I launch my app or startup for free?
On RankedLaunch. Makers submit a name, website, tagline, description, logo and category at {!! route('submit') !!}, then list it today or pick a launch day.

### How are listings reviewed?
Every listing is checked before it goes live. Clear, working products can be approved automatically within seconds; a person looks at anything doubtful.

### What do makers get?
A permanent public page, a place on the daily, weekly and monthly rankings, a share kit, an embeddable badge, launch stats and a website audit with a score and top fixes.
@if ($paymentsAvailable)

### What does Pro add?
{!! implode(', ', array_map(fn ($feature) => lcfirst($feature), array_slice($pricing->features('pro'), 1))) !!}.
@endif

### Can I buy or sell an app on RankedLaunch?
Yes. Makers with a live{!! $paymentsAvailable ? ' Pro' : '' !!} app can list it for sale with a price at {!! route('for-sale') !!}. Buyers message the maker directly. RankedLaunch takes no commission and doesn't handle the payment.

## Key pages

- [Today's launches]({!! route('home') !!}): products launching today, ranked live
- [Discover]({!! route('discover') !!}): search every product by category and pricing
- [Rankings this week]({!! route('rankings', 'week') !!}), [this month]({!! route('rankings', 'month') !!}), [all time]({!! route('rankings', 'all-time') !!})
- [Upcoming launches]({!! route('upcoming') !!})
- [How it works]({!! route('how-it-works') !!}): voting, rankings and awards
- [Why launch here]({!! route('launch') !!})
- [Pricing]({!! route('pricing') !!})

Alternatives to a product, where there are enough to compare: {!! url('/apps') !!}/{slug}/alternatives

## Guides for makers

@foreach ($posts as $post)
- [{!! $line($post['title']) !!}]({!! $post['url'] !!}): {!! $line($post['description']) !!}
@endforeach

@if (($recaps = app(\App\Services\WeeklyRecap::class)->weeks()->take(8))->isNotEmpty())
## Weekly recaps

@foreach ($recaps as $recap)
- [{!! $recap['title'] !!}]({!! $recap['url'] !!}): {!! $recap['total'] !!} launches
@endforeach

@endif
## Categories

@foreach ($categories as $category)
- [{!! $line($category->name) !!}]({!! route('category', $category) !!}): {!! $category->products_count !!} {!! Str::plural('product', $category->products_count) !!}
@endforeach
@if ($top->isNotEmpty())

## Top products this week

@foreach ($top as $i => $product)
{!! $i + 1 !!}. [{!! $line($product->name) !!}]({!! route('product', $product) !!}): {!! $line($product->tagline) !!} ({!! $line($product->category?->name) !!}, {!! $product->votes_count !!} {!! Str::plural('upvote', $product->votes_count) !!})
@endforeach
@endif

## Newest products

@foreach ($newest as $product)
- [{!! $line($product->name) !!}]({!! route('product', $product) !!}): {!! $line($product->tagline) !!}
@endforeach

## Machine-readable data

- [JSON feed of today's and this week's launches]({!! route('launches.json') !!})
- [RSS feed of recent launches]({!! route('feed') !!})
- [Sitemap]({!! route('sitemap') !!})
