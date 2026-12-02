<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Unsubscribe from promotional emails via a signed link. GET is the footer link;
 * POST is Gmail/Yahoo's one-click unsubscribe (List-Unsubscribe-Post). Launch emails keep coming.
 */
class EmailUnsubscribeController extends Controller
{
    public function show(User $user): View
    {
        $this->optOut($user);

        return view('emails.unsubscribed');
    }

    public function oneClick(User $user): Response
    {
        $this->optOut($user);

        return response()->noContent();
    }

    private function optOut(User $user): void
    {
        if (! $user->marketing_opt_out_at) {
            $user->forceFill(['marketing_opt_out_at' => now()])->save();
        }
    }
}
