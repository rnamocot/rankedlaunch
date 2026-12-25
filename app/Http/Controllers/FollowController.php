<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\NewFollower;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Follow or unfollow a maker. Followers hear about each new launch in their notifications. */
class FollowController extends Controller
{
    public function __invoke(Request $request, string $username): JsonResponse
    {
        $user = $request->user();
        $maker = User::where('username', strtolower($username))->whereNull('banned_at')->firstOrFail();
        abort_if($maker->is($user), 422, 'You can’t follow yourself.');

        $following = (bool) $user->following()->toggle($maker)['attached'];

        // Once per person, however often they toggle.
        if ($following && ! $maker->notifications()->where('type', NewFollower::class)->where('data->follower', $user->id)->exists()) {
            $maker->notify(new NewFollower($user));
        }

        return response()->json(['active' => $following, 'count' => $maker->followers()->count()]);
    }
}
