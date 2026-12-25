<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Voting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VoteController extends Controller
{
    public function toggle(Request $request, Product $product, Voting $voting): JsonResponse
    {
        abort_unless($product->isLive(), 404);

        $voted = $voting->toggle($request->user(), $product);

        return response()->json([
            'voted' => $voted,
            'count' => $product->fresh()->votes_count,
        ]);
    }

    /**
     * A guest clicked upvote: remember it, so the vote counts as soon as they sign in (see CountPendingVote).
     * POST only, so a shared link can never plant a vote.
     */
    public function remember(Request $request, Product $product): JsonResponse
    {
        abort_unless($product->isLive(), 404);

        $request->session()->put('pending_vote', ['product' => $product->id, 'at' => now()->timestamp]);
        redirect()->setIntendedUrl(route('product', $product));

        return response()->json(['url' => route('register')]);
    }
}
