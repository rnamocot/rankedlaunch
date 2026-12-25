<x-layout title="Unsubscribed" :noindex="true">
    <div class="mx-auto max-w-md px-4 pt-20 text-center">
        <div class="card p-8">
            <x-icon name="check" :size="28" :stroke="2" class="mx-auto" />
            <h1 class="title-2 mt-4">You’re unsubscribed</h1>
            <p class="mt-2 text-sm text-ink-2">@if ($newsletter ?? false) You won’t get the Monday newsletter anymore. Changed your mind? Subscribe again any time on the homepage. @else We won’t send you offers anymore. You’ll still get emails about your own launches, like when they go live and their results. @endif</p>
            <a href="{{ route('home') }}" class="btn btn-secondary mt-6">Back to RankedLaunch</a>
        </div>
    </div>
</x-layout>
