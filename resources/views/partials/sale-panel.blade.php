{{-- App page sidebar: price, what's included and the message form. Expects $sale (an open SaleListing). --}}
<section id="for-sale" class="card scroll-mt-24 p-5">
    <p class="text-xs font-semibold text-accent">For sale by its maker</p>
    <p class="mt-1 text-[2rem] font-bold leading-none tabular-nums tracking-[-0.03em]">${{ number_format($sale->price) }}</p>
    @if ($sale->multiple())<p class="mt-1.5 text-xs text-ink-2">{{ $sale->multiple() }}</p>@endif

    <dl class="mt-4 space-y-2 text-sm">
        @if ($sale->monthly_revenue !== null)<div class="flex justify-between gap-3"><dt class="text-ink-2">Revenue a month</dt><dd class="font-medium tabular-nums">${{ number_format($sale->monthly_revenue) }}</dd></div>@endif
        @if ($sale->monthly_users !== null)<div class="flex justify-between gap-3"><dt class="text-ink-2">Users a month</dt><dd class="font-medium tabular-nums">{{ number_format($sale->monthly_users) }}</dd></div>@endif
    </dl>
    <ul class="mt-4 space-y-1.5 text-sm">
        @foreach ($sale->includedLabels() as $label)
            <li class="flex items-center gap-2"><x-icon name="check" :size="14" :stroke="2.25" /> {{ $label }}</li>
        @endforeach
    </ul>
    <p class="mt-4 text-sm leading-relaxed break-words text-ink-2">{!! nl2br(e($sale->notes)) !!}</p>

    @if (auth()->id() === $product->user_id)
        <a href="{{ route('launch.hub', $product) }}#sell" class="btn btn-secondary mt-4 w-full">Manage listing</a>
    @elseif (auth()->guest())
        <a href="{{ route('sale.contact', $product) }}" class="btn btn-primary mt-4 w-full" rel="nofollow">Message the seller</a>
    @else
        <details class="mt-4" @if ($errors->inquiry->any()) open @endif>
            <summary class="btn btn-primary w-full list-none">Message the seller</summary>
            <form method="POST" action="{{ route('sale.inquire', $product) }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label for="offer" class="field-label">Your offer in USD (optional)</label>
                    <input id="offer" name="offer" type="number" min="1" step="1" inputmode="numeric" value="{{ old('offer') }}" class="input" placeholder="{{ $sale->price }}">
                    @error('offer', 'inquiry')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="message" class="field-label">Message</label>
                    <textarea id="message" name="message" rows="4" required minlength="20" maxlength="2000" class="input" placeholder="Who you are and what you’d like to know">{{ old('message') }}</textarea>
                    @error('message', 'inquiry')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <button class="btn btn-primary w-full">Send message</button>
                <p class="text-xs leading-relaxed text-ink-2">The seller gets your name and {{ auth()->user()->deliverableEmail() ?? 'email' }}, so they can reply.</p>
            </form>
        </details>
    @endif
    <p class="mt-4 text-xs leading-relaxed text-ink-2">Numbers are reported by the seller, not checked by RankedLaunch. We don’t handle the sale, so ask for proof and pay through escrow.</p>
</section>
