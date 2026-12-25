<?php

namespace App\Listeners;

use App\Models\Product;
use App\Services\Voting;
use Illuminate\Auth\Events\Login;

/** Counts the upvote a guest clicked just before signing in or creating an account. */
class CountPendingVote
{
    private const MINUTES = 30;

    public function __construct(private Voting $voting) {}

    public function handle(Login $event): void
    {
        if (! request()->hasSession() || ! ($pending = request()->session()->pull('pending_vote'))) {
            return;
        }

        $product = Product::live()->find($pending['product']);

        if (! $product || $event->user->banned_at || $pending['at'] < now()->subMinutes(self::MINUTES)->timestamp) {
            return;
        }

        $this->voting->add($event->user, $product);
        request()->session()->flash('status', "Your upvote for {$product->name} is counted.");
        request()->session()->flash('just_voted', $product->id);
    }
}
