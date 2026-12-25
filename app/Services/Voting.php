<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use App\Models\Vote;
use App\Notifications\ProductUpvoted;
use Illuminate\Support\Facades\DB;

/** Upvotes: one per account and product, with milestone notifications for the maker. */
class Voting
{
    /** Add the vote, or take it back. True when the product is now upvoted. */
    public function toggle(User $user, Product $product): bool
    {
        return $this->change($user, $product, canRemove: true);
    }

    /** Add the vote if it isn't there yet. Never removes one. */
    public function add(User $user, Product $product): void
    {
        $this->change($user, $product, canRemove: false);
    }

    private function change(User $user, Product $product, bool $canRemove): bool
    {
        $added = DB::transaction(function () use ($user, $product, $canRemove): ?bool {
            $existing = Vote::where('user_id', $user->id)->where('product_id', $product->id)->lockForUpdate()->first();

            if ($existing) {
                if (! $canRemove) {
                    return null;
                }
                $existing->delete();
                $product->decrement('votes_count');

                return false;
            }

            Vote::create(['user_id' => $user->id, 'product_id' => $product->id]);
            $product->increment('votes_count');

            return true;
        });

        if ($added) {
            $this->notifyMaker($user, $product);
        }

        return $added !== false;
    }

    /** Tell the maker at milestones (1st, 10th, 25th…), never about their own vote. */
    private function notifyMaker(User $voter, Product $product): void
    {
        $count = $product->fresh()->votes_count;

        if (! $product->user || $product->user_id === $voter->id || ! in_array($count, ProductUpvoted::MILESTONES, true)) {
            return;
        }

        $alreadySent = $product->user->notifications()
            ->where('type', ProductUpvoted::class)
            ->where('data->url', route('product', $product))
            ->where('data->votes', $count)
            ->exists();

        if (! $alreadySent) {
            $product->user->notify(new ProductUpvoted($product, $count));
        }
    }
}
