{{-- They clicked upvote before signing in: show what they came for. --}}
@php($pendingApp = ($pending = session('pending_vote')) ? \App\Models\Product::live()->find($pending['product']) : null)
@if ($pendingApp)
    <div class="card mt-6 flex items-center gap-3 p-4">
        <span class="app-icon size-11 shrink-0"><img src="{{ $pendingApp->logoUrl() }}" alt="" width="44" height="44"></span>
        <p class="min-w-0 text-sm"><span class="font-semibold">One step to upvote {{ $pendingApp->name }}</span><br><span class="text-ink-2">Your vote counts as soon as you’re in.</span></p>
    </div>
@endif
