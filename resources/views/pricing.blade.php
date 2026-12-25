<x-layout title="Pricing" :description="$paymentsAvailable ? 'List your product free, today or on any launch day. Add a dofollow backlink or homepage feature with a one-time payment.' : 'RankedLaunch is free while we’re in early access. List your product today or pick any launch day.'">
    @php($faqs = [
        'Can I pick my launch day for free?' => 'Yes. Every plan, including Free, can list today or pick any open day. Each day has a limited number of spots so every product gets seen; full days are greyed out.',
        'What is a dofollow backlink?' => 'A link search engines count toward your site’s authority. Paid launches keep theirs permanently; free launches use nofollow.',
        'Can I list a product that’s already live?' => 'Yes. Any working product can launch here, whether it’s brand new or has been around for years. Many makers use it to reach new users and earn a backlink and badge for an established product.',
        'Is it really one-time?' => 'Yes. You pay once per launch. No renewals, no subscription.',
        'Can I buy Pro before I submit my product?' => 'Yes. Choose Pro, pay, then submit your product whenever you’re ready. Pro is applied automatically when you pick your launch day, and it stays on your dashboard until you use it.',
        'Can my product get rejected?' => 'Only if it’s broken, spam, or not a real product. If a paid launch is rejected, we refund it in full.',
        'Does paying get me a higher rank?' => 'No. Rankings are by votes only, for every plan. That’s what makes a “#1 Product of the Day” badge worth something. Paid plans buy your launch date, a dofollow backlink and visibility: Pro launches are featured on the homepage (in a fair rotation, first on launch day), pinned at the top of their category, and labelled “Featured”.',
        'How do rankings work?' => 'Products are ranked by upvotes against everything launching the same day and week. The top 5 of each day, week, month and year get a winner badge for their site.',
    ])
    @if (! $paymentsAvailable)
        {{-- Free early access: only free plan, no paid FAQs --}}
        @php($plans = array_intersect_key($plans, ['free' => true]))
        @php($faqs = array_diff_key($faqs, array_flip(['What is a dofollow backlink?', 'Is it really one-time?', 'Can I buy Pro before I submit my product?', 'Does paying get me a higher rank?'])) + ['Is it really free?' => 'Yes. While RankedLaunch is in early access, listing, launching, voting, stats and badges are all free. No card needed.'])
        @php($faqs['Can my product get rejected?'] = 'Only if it’s broken, spam, or not a real product. We review every listing before it goes live.')
        @php($faqs['Can I pick my launch day for free?'] = 'Yes. List today or pick any open day. Each day has a limited number of spots so every product gets seen; full days are greyed out.')
    @endif
    <x-slot:head>
        <x-jsonld :data="[
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => collect($faqs)->map(fn ($a, $q) => ['@type' => 'Question', 'name' => $q, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a]])->values()->all(),
        ]" />
    </x-slot:head>
    <section class="intro mx-auto max-w-3xl px-4 pt-14 pb-10 text-center sm:px-6">
        @if ($paymentsAvailable)
            <h1 class="large-title">Pay once. Launch when you want.</h1>
            <p class="mx-auto mt-4 max-w-xl text-[1.0625rem] text-ink-2">No subscription. Every plan lists today or on the day you pick. Paid plans add a backlink that stays, and Pro adds homepage visibility.</p>
        @else
            <h1 class="large-title">Free while we’re in early access.</h1>
            <p class="mx-auto mt-4 max-w-xl text-[1.0625rem] text-ink-2">List your product today or pick any launch day. Votes, launch stats, share kit and badges are all included. No card needed.</p>
        @endif
    </section>

    <div class="mx-auto max-w-5xl px-4 sm:px-6">
        <x-promo-banner :pricing="$pricing" class="mb-6" />
    </div>

    <div class="mx-auto grid grid-cols-1 gap-4 px-4 sm:px-6 {{ count($plans) > 1 ? 'max-w-3xl md:grid-cols-2' : 'max-w-md' }}">
        @foreach ($plans as $key => $plan)
            @php($highlight = $key === 'pro')
            <section data-reveal style="--reveal-i: {{ $loop->index }}" class="card card-hover flex flex-col p-6 {{ $highlight ? '!outline-2 !outline-ink' : '' }}">
                <div class="flex items-baseline justify-between">
                    <h2 class="text-[0.9375rem] font-semibold">{{ $plan['name'] }}</h2>
                    @if ($highlight)<span class="text-xs font-medium text-ink-2">Recommended</span>@endif
                </div>
                <p class="mt-4 flex flex-wrap items-baseline gap-x-2 gap-y-1">
                    <x-price :plan="$key" :pricing="$pricing" />
                    <span class="text-sm text-ink-2">{{ $plan['price'] ? 'one-time' : 'forever' }}</span>
                </p>
                @if ($pricing->isPromoPlan($key))
                    <p class="mt-2 text-xs font-medium text-ink-2">{{ $pricing->promoClaimed() ? $pricing->promoRemaining().' of '.$pricing->promo()['limit'].' launch-offer spots left' : 'Launch offer for the first '.$pricing->promo()['limit'].' makers' }}</p>
                @endif
                <ul class="mt-6 flex-1 space-y-3 text-sm">
                    @foreach ($pricing->features($key) as $feature)
                        <li class="flex gap-2.5"><x-icon name="check" :size="17" :stroke="2" class="mt-px" /> {{ $feature }}</li>
                    @endforeach
                </ul>
                @if ($key !== 'free' && ! $paymentsAvailable)
                    <span class="btn btn-secondary mt-8 w-full cursor-not-allowed opacity-60" aria-disabled="true">Coming soon</span>
                    <p class="mt-2 text-center text-xs text-ink-2">Pro is opening soon. Listing is free in the meantime.</p>
                @else
                    <a href="{{ $key === 'free' ? route('submit') : route('pro.buy') }}" class="btn {{ $highlight ? 'btn-primary' : 'btn-secondary' }} mt-8 w-full">
                        {{ $key === 'free' ? 'Start free' : 'Choose '.$plan['name'] }}
                    </a>
                @endif
            </section>
        @endforeach
    </div>

    @if ($paymentsAvailable)
        {{-- Side-by-side comparison. true = included, false = not, string = what you get --}}
        @php($featuredDays = config('rankedlaunch.plans.pro.featured_days', 7))
        @php($compare = [
                'Launch' => [
                    ['List today or pick any launch day', true, true],
                    ['Ranked on the daily board', 'By votes', 'By votes, same rules'],
                    ['Launch hub: live stats and share kit', true, true],
                    ['Analytics: traffic sources, devices, countries, daily trends', false, true],
                    ['Website audit: search, sharing, mobile and speed', 'Score and top 3 fixes, weekly', 'Every fix, any time'],
                    ['Sell your app with a price, no commission', false, true],
                    ['Embeddable badge, upgrades if you win', true, true],
                    ['Review before going live', 'Quick review', 'None: live once paid'],
                ],
                'SEO' => [
                    ['Link to your website', 'Nofollow', 'Dofollow, for good'],
                    ['Permanent product page', true, true],
                ],
                'Visibility' => [
                    ['Homepage banner and Featured card', false, $featuredDays.' days'],
                    ['Pinned at the top of your category', false, $featuredDays.' days'],
                    ['Shown first in Discover', false, $featuredDays.' days'],
                    ['“Featured” label', false, $featuredDays.' days'],
                    ['Pro badge on your launch and profile', false, 'For good'],
                    ['Blue verified seal next to your name', false, 'For good'],
                    ['Featured in “Pro picks” on blog posts', false, true],
                    ['Listed under the Pro verified filter in Discover', false, 'For good'],
                ],
            ])
        <section class="mx-auto mt-20 max-w-3xl px-4 sm:px-6">
            <h2 class="title-2">Free vs Pro</h2>
            <p class="mt-1.5 text-sm text-ink-2">Pro never changes your rank. It buys a backlink that lasts and {{ $featuredDays }} days in front of every visitor.</p>
            <div class="card mt-5 overflow-hidden">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-line text-left">
                            <th class="px-4 py-3.5 font-medium text-ink-2 sm:px-5"><span class="sr-only">Feature</span></th>
                            <th class="w-[24%] px-3 py-3.5 text-center font-semibold">Free</th>
                            <th class="w-[30%] bg-[color-mix(in_srgb,var(--accent)_7%,transparent)] px-3 py-3.5 text-center font-semibold">
                                <x-pro-badge size="md" />
                            </th>
                        </tr>
                    </thead>
                    @foreach ($compare as $group => $rows)
                        <tbody>
                            <tr><th colspan="3" class="bg-fill px-4 py-2 text-left text-[0.6875rem] font-semibold uppercase tracking-[0.06em] text-ink-2 sm:px-5">{{ $group }}</th></tr>
                            @foreach ($rows as [$feature, $free, $pro])
                                <tr class="border-t border-line">
                                    <td class="px-4 py-3 sm:px-5">{{ $feature }}</td>
                                    @foreach ([$free, $pro] as $i => $value)
                                        <td class="px-3 py-3 text-center {{ $i === 1 ? 'bg-[color-mix(in_srgb,var(--accent)_7%,transparent)] font-medium' : 'text-ink-2' }}">
                                            @if ($value === true)
                                                <x-icon name="check" :size="17" :stroke="2.5" class="mx-auto {{ $i === 1 ? 'text-[var(--accent)]' : 'text-ink' }}" /><span class="sr-only">Included</span>
                                            @elseif ($value === false)
                                                <x-icon name="minus" :size="16" class="mx-auto text-ink-3" /><span class="sr-only">Not included</span>
                                            @else
                                                {{ $value }}
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                    <tfoot>
                        <tr class="border-t border-line">
                            <td class="px-4 py-4 font-semibold sm:px-5">Price</td>
                            <td class="px-3 py-4 text-center">
                                <span class="font-semibold">$0</span>
                                <a href="{{ route('submit') }}" class="btn btn-secondary btn-sm mt-2 w-full">Start free</a>
                            </td>
                            <td class="bg-[color-mix(in_srgb,var(--accent)_7%,transparent)] px-3 py-4 text-center">
                                <span class="font-semibold">{{ \App\Services\Pricing::dollars($pricing->priceFor('pro')) }}</span> <span class="text-xs text-ink-2">once</span>
                                <a href="{{ route('pro.buy') }}" class="btn btn-primary btn-sm mt-2 w-full">Get Pro</a>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p class="mt-3 text-xs text-ink-2">No product yet? You can buy Pro now. It’s applied automatically to the first product you submit.</p>
        </section>
    @endif

    @include('partials.pro-results')

    <section class="mx-auto mt-20 max-w-3xl px-4 sm:px-6">
        <h2 class="title-2 mb-5">Questions</h2>
        <div class="card overflow-hidden">
            @foreach ($faqs as $q => $a)
                <details class="list-row group">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 text-[0.9375rem] font-medium">
                        {{ $q }}
                        <x-icon name="chevron-right" :size="16" :stroke="2" class="text-ink-3 transition-transform group-open:rotate-90" />
                    </summary>
                    <p class="px-5 pb-4 text-sm leading-relaxed text-ink-2">{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </section>
</x-layout>
