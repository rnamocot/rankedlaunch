<x-admin.shell title="Emails" subtitle="Every email makers get. Preview it with a real app and send a test to yourself.">
    @if ($errors->has('email'))
        <div class="card mb-5 px-4 py-3 text-sm font-medium text-danger">{{ $errors->first('email') }}</div>
    @endif

    @if (! $product)
        <div class="card px-6 py-14 text-center text-sm text-ink-2">Previews need at least one launched app.</div>
    @else
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
            {{-- Email types --}}
            <nav class="card overflow-hidden self-start" aria-label="Email types">
                @foreach ($types as $key => [$name, $when])
                    <a href="{{ route('admin.emails', ['type' => $key, 'product' => $product->id]) }}" @if ($type === $key) aria-current="page" @endif
                       class="list-row block px-4 py-3 {{ $type === $key ? 'bg-fill' : 'hover:bg-surface-2' }}">
                        <span class="block text-sm font-semibold">{{ $name }}</span>
                        <span class="block text-xs leading-snug text-ink-2">{{ $when }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="min-w-0">
                {{-- Which app to render it with, and send a test --}}
                <div class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-end">
                    <form method="GET" action="{{ route('admin.emails') }}" class="min-w-0 flex-1">
                        <input type="hidden" name="type" value="{{ $type }}">
                        <label for="product" class="field-label">Preview with</label>
                        <select id="product" name="product" class="input" onchange="this.form.submit()">
                            @foreach ($products as $option)
                                <option value="{{ $option->id }}" @selected($option->is($product))>{{ $option->name }} · {{ $option->launch_date->format('M j') }} · {{ ucfirst($option->plan) }}</option>
                            @endforeach
                        </select>
                    </form>
                    <form method="POST" action="{{ route('admin.emails.test', $product) }}">
                        @csrf
                        <input type="hidden" name="type" value="{{ $type }}">
                        <button class="btn btn-primary w-full whitespace-nowrap">Send test to me</button>
                    </form>
                </div>

                <div class="card mt-4 overflow-hidden">
                    <div class="border-b border-line px-4 py-3 text-sm">
                        <span class="text-ink-2">Subject:</span> <span class="font-semibold">{{ $subject }}</span>
                        <span class="mt-0.5 block text-xs text-ink-2">To: {{ $product->user?->email ?? 'the maker' }} · Test sends go to {{ auth()->user()->email }}</span>
                    </div>
                    <iframe src="{{ route('admin.emails.preview', ['product' => $product, 'type' => $type]) }}" title="Email preview" class="block h-[48rem] w-full bg-white"></iframe>
                </div>
                <p class="mt-2 text-xs text-ink-2">In previews and tests, the unsubscribe link points at your own account, never the maker’s.</p>
            </div>
        </div>
    @endif
</x-admin.shell>
