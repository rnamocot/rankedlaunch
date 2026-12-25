<?php

namespace App\Services;

use App\Mail\WeeklyNewsletter;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Subscriber;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * The Monday email: last week's top launches, one guide and what's coming up.
 * The hourly job calls sendDue(); a big list goes out over several runs so the mail host never throttles us.
 */
class Newsletter
{
    public const TOP = 10;

    public function __construct(private Blog $blog) {}

    /** The Monday of the next issue (today, if it's Monday). */
    public function nextMonday(): Carbon
    {
        return today()->isMonday() ? today() : today()->next(Carbon::MONDAY);
    }

    /**
     * What an issue contains: launches from the Monday-to-Sunday week before $monday.
     *
     * @return array{monday: Carbon, launches: Collection<int, Product>, total: int, votes: int, guide: array<string, mixed>|null, recapUrl: string|null, upcoming: int}
     */
    public function issue(Carbon $monday): array
    {
        $week = Product::launchedBetween($monday->copy()->subWeek(), $monday->copy()->subDay())
            ->whereHas('user', fn ($maker) => $maker->whereNull('banned_at'));

        return [
            'monday' => $monday,
            'launches' => (clone $week)->with('category')->ranked()->limit(self::TOP)->get(),
            'total' => $week->count(),
            'votes' => (int) $week->sum('votes_count'),
            'guide' => $this->blog->guideOfTheWeek(),
            'recapUrl' => $monday->gt(today()) || $week->count() < WeeklyRecap::MIN_LAUNCHES ? null : route('blog.weekly', $monday->copy()->subWeek()->toDateString()),
            'upcoming' => Product::upcoming()->whereDate('launch_date', '<', $monday->copy()->addWeek())->count(),
        ];
    }

    /** Send this Monday's issue to everyone who hasn't had it yet. Safe to call every hour. */
    public function sendDue(): int
    {
        $config = config('rankedlaunch.newsletter');

        if (! $config['enabled'] || ! today()->isMonday() || now()->hour < $config['hour']) {
            return 0;
        }

        $due = Subscriber::whereNull('unsubscribed_at')
            // People who join later today get next week's issue first.
            ->where('created_at', '<', today()->addHours($config['hour']))
            ->where(fn ($query) => $query->whereNull('newsletter_sent_at')->orWhere('newsletter_sent_at', '<', today()))
            ->orderBy('id')->limit($config['per_run'])->get();

        if ($due->isEmpty()) {
            return 0;
        }

        $issue = $this->issue(today());

        // A quiet week isn't worth an email.
        if ($issue['launches']->count() < $config['min_launches']) {
            return 0;
        }

        $sent = 0;
        $failed = collect();

        foreach ($due as $subscriber) {
            // Mark first so a crash mid-run never double-sends.
            $previous = $subscriber->newsletter_sent_at;
            $subscriber->forceFill(['newsletter_sent_at' => now()])->save();

            try {
                Mail::to($subscriber->email)->send(new WeeklyNewsletter($issue, $subscriber->unsubscribeUrl()));
                $sent++;
            } catch (Throwable $e) {
                Log::error('Newsletter failed', ['subscriber' => $subscriber->id, 'error' => $e->getMessage()]);
                $failed->push([$subscriber, $previous]);

                // Nothing is getting through: stop, and let the next hourly run try again.
                if ($sent === 0 && $failed->count() >= 3) {
                    break;
                }
            }
        }

        // If nobody got it, the mail server was down, not the addresses: put them back in the queue.
        if ($sent === 0) {
            $failed->each(fn (array $row) => $row[0]->forceFill(['newsletter_sent_at' => $row[1]])->save());
        }

        ActivityLog::record('email', ($sent ? '' : 'FAILED ')."Newsletter: sent to {$sent}".($failed->isNotEmpty() ? ", {$failed->count()} failed" : ''));

        return $sent;
    }
}
