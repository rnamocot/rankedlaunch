{{-- Plain text: values are printed unescaped so & stays & --}}
{!! $votes ? "Last week's top launches" : 'New apps from last week' !!} ({!! $week !!})

@foreach ($launches as $product)
{!! $product->name !!}: {!! $product->tagline !!}
{!! route('product', [$product, 'ref' => 'newsletter']) !!}

@endforeach
@if ($guide)
Guide of the week: {!! $guide['title'] !!}
{!! $guide['url'] !!}?ref=newsletter

@endif
@if ($recapUrl)
Full weekly recap: {!! $recapUrl !!}?ref=newsletter
@endif
See today's launches: {!! route('home', ['ref' => 'newsletter']) !!}

--
You're getting this because you subscribed at rankedlaunch.com.
Unsubscribe: {!! $unsubscribeUrl !!}
