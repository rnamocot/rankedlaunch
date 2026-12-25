{{--
    Floating ribbon on the left edge that points app owners to Pro. Slides in after some scrolling, steps aside
    for the footer and the app page's action bar, and stays away for a week once closed ([data-pro-ribbon] in app.js).
    Not shown to Pro makers, or on pages where it would interrupt (pricing, submitting, paying, dashboard, sign-in, admin).
--}}
@php
    $showRibbon = $paymentsAvailable
        && ! request()->routeIs('pricing', 'submit*', 'checkout*', 'dashboard', 'launch.*', 'admin.*', 'login', 'register', 'password.*', 'account*', 'notifications')
        && ! auth()->user()?->isProMaker();
@endphp
@if ($showRibbon)
    <aside class="pro-ribbon" data-pro-ribbon inert aria-label="RankedLaunch Pro">
        <a href="{{ route('pricing') }}" class="flex items-center gap-2.5 py-2.5 pl-4">
            <x-icon name="flame" :size="18" />
            <span class="leading-tight">
                <span class="block text-sm font-bold tracking-[-0.01em]">Want more traffic for your app?</span>
                <span class="block text-xs font-medium">See what Pro does · {{ \App\Services\Pricing::dollars($pricing->priceFor('pro')) }} once</span>
            </span>
        </a>
        <button type="button" data-pro-ribbon-close class="grid size-9 shrink-0 place-items-center" aria-label="Hide this for a week"><x-icon name="close" :size="15" :stroke="2.25" /></button>
    </aside>
@endif
