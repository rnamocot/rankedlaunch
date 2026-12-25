<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\WeeklyNewsletter;
use App\Models\Subscriber;
use App\Services\Newsletter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SubscriberController extends Controller
{
    public function index(Request $request, Newsletter $newsletter)
    {
        $q = trim((string) $request->query('q'));

        $subscribers = Subscriber::when($q !== '', fn ($query) => $query->where('email', 'like', "%{$q}%"))
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return view('admin.subscribers', [
            'subscribers' => $subscribers,
            'q' => $q,
            'monday' => $newsletter->nextMonday(),
            'issue' => $newsletter->issue($newsletter->nextMonday()),
            'lastSent' => Subscriber::max('newsletter_sent_at'),
            'active' => Subscriber::whereNull('unsubscribed_at')->count(),
            'week' => Subscriber::where('created_at', '>=', now()->subDays(7))->count(),
        ]);
    }

    /** The next issue so far, shown in an iframe. Its unsubscribe link goes nowhere, so testing can't remove anyone. */
    public function preview(Newsletter $newsletter): Response
    {
        return response((new WeeklyNewsletter($newsletter->issue($newsletter->nextMonday()), route('home')))->render());
    }

    public function test(Request $request, Newsletter $newsletter): RedirectResponse
    {
        $email = $request->user()->deliverableEmail();

        if (! $email) {
            return back()->withErrors(['email' => 'Your account has no real email address to send to.']);
        }

        try {
            Mail::to($email)->send(new WeeklyNewsletter($newsletter->issue($newsletter->nextMonday()), route('home')));
        } catch (Throwable $e) {
            Log::error('Newsletter test failed', ['error' => $e->getMessage()]);

            return back()->withErrors(['email' => 'Sending failed: '.str($e->getMessage())->limit(140)]);
        }

        return back()->with('status', "Test newsletter sent to {$email}.");
    }

    public function toggle(Subscriber $subscriber)
    {
        $subscriber->update(['unsubscribed_at' => $subscriber->unsubscribed_at ? null : now()]);

        return back()->with('status', $subscriber->unsubscribed_at ? 'Unsubscribed.' : 'Resubscribed.');
    }

    public function export()
    {
        $rows = Subscriber::whereNull('unsubscribed_at')->orderBy('id')->get(['email', 'source', 'created_at']);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['email', 'source', 'subscribed_at']);
            foreach ($rows as $row) {
                fputcsv($out, [$row->email, $row->source, $row->created_at->toDateTimeString()]);
            }
            fclose($out);
        }, 'rankedlaunch-subscribers.csv', ['Content-Type' => 'text/csv']);
    }
}
