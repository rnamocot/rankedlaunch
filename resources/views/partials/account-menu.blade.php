{{-- The signed-in links, shared by the header's account menu and the phone menu. Expects $accountLinks, $proPrompt, $itemClass. --}}
@if ($proPrompt)
    <a href="{{ $proPrompt[1] }}" class="{{ $itemClass }} !font-semibold !text-ink"><x-icon name="medal" :size="16" class="text-[var(--accent)]" /> {{ $proPrompt[0] }}</a>
@endif
@foreach ($accountLinks as [$label, $href, $icon])
    <a href="{{ $href }}" class="{{ $itemClass }}"><x-icon :name="$icon" :size="16" /> {{ $label }}</a>
@endforeach
<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button class="{{ $itemClass }} w-full"><x-icon name="logout" :size="16" /> Sign out</button>
</form>
