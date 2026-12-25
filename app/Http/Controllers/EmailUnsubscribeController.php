<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Unsubscribe from promotional emails or the newsletter via a signed link. GET is the footer link;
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

    public function newsletter(Subscriber $subscriber): View
    {
        $this->leaveNewsletter($subscriber);

        return view('emails.unsubscribed', ['newsletter' => true]);
    }

    public function newsletterOneClick(Subscriber $subscriber): Response
    {
        $this->leaveNewsletter($subscriber);

        return response()->noContent();
    }

    private function leaveNewsletter(Subscriber $subscriber): void
    {
        if (! $subscriber->unsubscribed_at) {
            $subscriber->update(['unsubscribed_at' => now()]);
        }
    }

    private function optOut(User $user): void
    {
        if (! $user->marketing_opt_out_at) {
            $user->forceFill(['marketing_opt_out_at' => now()])->save();
        }
    }
}
