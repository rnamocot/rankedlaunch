<x-admin.shell title="Pro customers" subtitle="Every Pro launch: who bought it, what they paid and where their featured week stands.">
    <nav class="segmented max-w-full overflow-x-auto" aria-label="Filter">
        @foreach (\App\Http\Controllers\Admin\ProCustomerController::FILTERS as $key => $label)
            <a href="{{ route('admin.pro', array_filter(['filter' => $key])) }}" @if ($filter === $key) aria-current="page" @endif>
                {{ $label }} <span class="tabular-nums text-ink-2">{{ $counts[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    <div class="card mt-5 overflow-x-auto">
        <table class="w-full min-w-[52rem] text-sm">
            <thead>
                <tr class="text-left text-xs text-ink-2">
                    <th class="px-4 py-3 font-medium">Launch</th>
                    <th class="px-4 py-3 font-medium">Maker</th>
                    <th class="px-4 py-3 font-medium">Launch date</th>
                    <th class="px-4 py-3 font-medium">Featured</th>
                    <th class="px-4 py-3 text-right font-medium">Paid</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    @php
                        $upcoming = $product->status !== 'approved' || $product->launch_date?->isAfter(today());
                        $featureState = match (true) {
                            $upcoming => 'Starts on launch day',
                            $product->isFeatured() => trans_choice(':count day left|:count days left', (int) ceil(now()->diffInDays($product->featured_until))),
                            default => 'Ended',
                        };
                    @endphp
                    <tr class="border-t border-line align-middle">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.products.edit', $product) }}" class="flex min-w-0 items-center gap-3">
                                <span class="app-icon size-9"><img src="{{ $product->logoUrl() }}" alt="" loading="lazy"></span>
                                <span class="min-w-0">
                                    <span class="block truncate font-medium hover:underline">{{ $product->name }}</span>
                                    <span class="text-xs text-ink-2">{{ $product->statusLabel() }}</span>
                                </span>
                            </a>
                        </td>
                        <td class="px-4 py-3">
                            @if ($product->user)
                                <a href="{{ route('admin.users.show', $product->user) }}" class="block hover:underline">{{ $product->user->name }}</a>
                                <span class="text-xs text-ink-2">{{ $product->user->email }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap tabular-nums">{{ $product->launch_date?->format('M j, Y') ?? 'Not set' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="{{ $product->isFeatured() && ! $upcoming ? 'font-medium' : 'text-ink-2' }}">{{ $featureState }}</span>
                            @if ($product->featured_until)
                                <span class="block text-xs text-ink-2 tabular-nums">until {{ $product->featured_until->format('M j') }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right font-semibold tabular-nums">
                            {{ $product->paid_total ? \App\Services\Pricing::dollars((int) $product->paid_total) : 'Comped' }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <form method="POST" action="{{ route('admin.feature.extend', $product) }}">
                                    @csrf
                                    <button class="btn btn-outline btn-sm whitespace-nowrap">+7 days</button>
                                </form>
                                @if ($product->isLive())
                                    <a href="{{ route('product', $product) }}" target="_blank" class="btn btn-outline btn-sm" aria-label="View {{ $product->name }}"><x-icon name="arrow-up-right" :size="14" /></a>
                                @endif
                                <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-secondary btn-sm">Manage</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-12 text-center text-ink-2">No Pro launches {{ $filter ? 'here' : 'yet' }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $products->links() }}</div>
</x-admin.shell>
