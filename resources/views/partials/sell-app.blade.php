{{-- Launch hub: list this app for sale, manage the listing and read buyers' messages. Pro only. --}}
<section id="sell" class="scroll-mt-24">
    <h2 class="group-header">
        <span class="inline-flex items-center gap-2">Sell this app @if ($product->isPro())<x-pro-badge />@endif</span>
        @if ($sale && ! $sale->sold_at && $canSell)<a href="{{ route('product', $product) }}#for-sale">View listing</a>@endif
    </h2>

    @if (! $canSell)
        <div class="card flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
            <div class="flex-1">
                <p class="font-semibold">Ready to move on? Sell {{ $product->name }}</p>
                <p class="mt-0.5 text-sm text-ink-2">Pro lets you show your price on your app page and in Apps for sale, and hear from buyers directly. No commission.</p>
            </div>
            <form method="POST" action="{{ route('launch.upgrade', $product) }}" class="shrink-0">@csrf<button class="btn btn-primary w-full">Unlock with Pro</button></form>
        </div>
    @else
        @php($open = $sale && ! $sale->sold_at)
        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center gap-4 p-5">
                <div class="min-w-0 flex-1">
                    @if ($open)
                        <p class="font-semibold">Listed for ${{ number_format($sale->price) }}</p>
                        <p class="mt-0.5 text-sm text-ink-2">{{ $sale->inquiries->count() }} {{ Str::plural('message', $sale->inquiries->count()) }} from buyers since {{ $sale->created_at->format('M j, Y') }}.</p>
                    @elseif ($sale)
                        <p class="font-semibold">Sold on {{ $sale->sold_at->format('M j, Y') }}</p>
                        <p class="mt-0.5 text-sm text-ink-2">Buyers can’t see the listing. Save the form again to reopen it.</p>
                    @else
                        <p class="font-semibold">Put {{ $product->name }} up for sale</p>
                        <p class="mt-0.5 text-sm text-ink-2">Your price shows on your app page and in Apps for sale. Buyers message you, and you settle the sale between you. No commission.</p>
                    @endif
                </div>
                @if ($open)
                    <form method="POST" action="{{ route('sale.sold', $product) }}">@csrf<button class="btn btn-secondary btn-sm">Mark as sold</button></form>
                @endif
            </div>

            @if ($sale?->inquiries->isNotEmpty())
                <ul class="border-t border-line">
                    @foreach ($sale->inquiries->sortByDesc('id') as $inquiry)
                        <li class="list-row px-5 py-4 text-sm">
                            <p class="flex flex-wrap items-baseline justify-between gap-x-3">
                                <span class="font-semibold">{{ $inquiry->user->name }}@if ($inquiry->offer) <span class="font-normal text-ink-2">offered</span> ${{ number_format($inquiry->offer) }}@endif</span>
                                <span class="text-xs text-ink-2">{{ $inquiry->created_at->diffForHumans() }}</span>
                            </p>
                            <p class="mt-1 break-words text-ink-2">{!! nl2br(e($inquiry->message)) !!}</p>
                            @if ($inquiry->user->deliverableEmail())<a href="mailto:{{ $inquiry->user->email }}?subject={{ rawurlencode($product->name) }}" class="mt-2 inline-block font-medium underline underline-offset-4">Reply to {{ $inquiry->user->email }}</a>@endif
                        </li>
                    @endforeach
                </ul>
            @endif

            <details class="border-t border-line" @if ($errors->sale->any()) open @endif>
                <summary class="cursor-pointer px-5 py-4 text-sm font-semibold">{{ $sale ? 'Edit listing' : 'Create listing' }}</summary>
                <form method="POST" action="{{ route('sale.store', $product) }}" class="space-y-4 px-5 pb-5">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-3">
                        @foreach (['price' => ['Price in USD', true], 'monthly_revenue' => ['Revenue a month (USD)', false], 'monthly_users' => ['Users a month', false]] as $field => [$label, $required])
                            <div>
                                <label for="sale-{{ $field }}" class="field-label">{{ $label }}</label>
                                <input id="sale-{{ $field }}" name="{{ $field }}" type="number" min="{{ $required ? 1 : 0 }}" step="1" inputmode="numeric" value="{{ old($field, $sale?->$field) }}" @required($required) class="input" @unless ($required) placeholder="Optional" @endunless>
                                @error($field, 'sale')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                    <fieldset>
                        <legend class="field-label">What the buyer gets</legend>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach (\App\Models\SaleListing::INCLUDES as $key => $label)
                                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="includes[]" value="{{ $key }}" @checked(in_array($key, old('includes', $sale?->includes ?? []))) class="accent-[var(--ink)]"> {{ $label }}</label>
                            @endforeach
                        </div>
                        @error('includes', 'sale')<p class="field-error">{{ $message }}</p>@enderror
                    </fieldset>
                    <div>
                        <label for="sale-notes" class="field-label">Details for buyers</label>
                        <textarea id="sale-notes" name="notes" rows="5" required minlength="40" maxlength="2000" class="input" placeholder="Why you’re selling, what it’s built with, costs, and what could make it grow">{{ old('notes', $sale?->notes) }}</textarea>
                        @error('notes', 'sale')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <p class="text-xs leading-relaxed text-ink-2">Only list an app you own, with true numbers. RankedLaunch doesn’t check buyers or handle payments, so use an escrow service and don’t share code or passwords before you’re paid.</p>
                    <button class="btn btn-primary">{{ $open ? 'Save listing' : 'List for sale' }}</button>
                </form>
                @if ($sale)
                    <form method="POST" action="{{ route('sale.destroy', $product) }}" class="border-t border-line px-5 py-4">
                        @csrf @method('DELETE')
                        <button class="text-sm font-medium text-danger">Remove listing and its messages</button>
                    </form>
                @endif
            </details>
        </div>
    @endif
</section>
