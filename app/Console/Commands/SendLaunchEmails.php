<?php

namespace App\Console\Commands;

use App\Mail\LaunchEmail;
use App\Models\LaunchReminder;
use App\Models\Payment;
use App\Models\Product;
use App\Notifications\AwardWon;
use App\Notifications\LaunchIsLive;
use App\Notifications\MakerLaunched;
use App\Services\Heartbeat;
use App\Services\IndexNow;
use App\Services\MakerMailer;
use App\Services\Newsletter;
use App\Services\Payments;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

#[Signature('launches:send-emails')]
#[Description('Send "launching tomorrow", "you’re live" and results emails to makers')]
class SendLaunchEmails extends Command
{
    public function handle(MakerMailer $mailer): int
    {
        // Before this run's own emails, so a failure below waits an hour before its retry.
        $sent = $mailer->retryFailed();

        // [email type, launch date, tracking column]
        $batches = [
            ['tomorrow', today()->addDay(), 'notified_tomorrow_at'],
            ['live', today(), 'notified_live_at'],
            ['results', today()->subDay(), 'notified_results_at'],
        ];

        foreach ($batches as [$type, $date, $column]) {
            Product::with('user')
                ->where('status', 'approved')
                ->whereNull('source')
                ->whereDate('launch_date', $date)
                ->whereNull($column)
                ->each(function (Product $product) use ($mailer, $type, $column, &$sent) {
                    // Mark first so a crash mid-run never double-sends.
                    $product->forceFill([$column => now()])->saveQuietly();

                    if ($mailer->send($product, $type)) {
                        $sent++;
                    }

                    if ($type === 'results' && $product->user && ($award = $product->award())) {
                        $product->user->notify(new AwardWon($product, $award['label']));
                    }
                });
        }

        $sent += $this->sendCheckoutReminders($mailer);
        $sent += $this->sendProOffers($mailer);

        $reminded = $this->sendLaunchReminders();

        // The host's cron only runs this command, so the daily Show HN import rides along once per UTC day.
        if (config('rankedlaunch.show_hn_import.enabled') && Cache::add('show-hn-import:'.today()->toDateString(), true, now()->addDay())) {
            try {
                $this->call('listings:import-show-hn');
            } catch (Throwable $e) {
                Log::error('Show HN import failed', ['error' => $e->getMessage()]);
            }
        }

        $this->tellFollowers();
        app(Newsletter::class)->sendDue();
        app(IndexNow::class)->submitNewLaunches();

        app(Heartbeat::class)->beat();

        $this->info("Sent {$sent} launch ".str('email')->plural($sent).", {$reminded} launch ".str('reminder')->plural($reminded).'.');

        return self::SUCCESS;
    }

    /** One email to makers who opened checkout and left, once they've had a few hours to come back by themselves. */
    private function sendCheckoutReminders(MakerMailer $mailer): int
    {
        if (! config('rankedlaunch.checkout_reminders') || ! app(Payments::class)->available()) {
            return 0;
        }

        return Payment::unfinished()->with('product.user')
            ->where('created_at', '<=', now()->subHours(3))
            ->whereHas('product', fn ($product) => $product->whereNull('checkout_reminded_at'))
            ->whereHas('user', fn ($user) => $user->where('is_admin', false)->whereNull('banned_at')->whereNull('marketing_opt_out_at'))
            ->oldest('id')->get()
            // One per maker per run, even if they tried with several apps.
            ->unique('user_id')->take(config('rankedlaunch.pro_offers.per_run'))
            ->filter(function (Payment $payment) use ($mailer): bool {
                // Mark first so a crash mid-run never double-sends. Counts as an offer, so the next Pro email keeps its distance.
                $payment->product->forceFill(['checkout_reminded_at' => now(), 'notified_pro_offer_at' => now()])->saveQuietly();

                return $mailer->send($payment->product, 'checkout_reminder');
            })
            ->count();
    }

    /**
     * The "go Pro" sequence after a Free launch: one email per step in pro_offers.days, never two
     * offers to the same maker within gap_days, and a capped number per run. Only to confirmed
     * addresses: bounces from mistyped ones are what gets a sender marked as spam.
     */
    private function sendProOffers(MakerMailer $mailer): int
    {
        $config = config('rankedlaunch.pro_offers');

        if (! $config['enabled'] || ! app(Payments::class)->available()) {
            return 0;
        }

        $sent = 0;
        $attempted = 0;
        $emailedUsers = [];

        foreach (LaunchEmail::PROMOTIONAL as $step => $type) {
            $after = $config['days'][$step];

            $due = Product::with('user')
                ->launched()
                ->where('plan', 'free')
                ->where('pro_offers_sent', $step)
                ->whereDate('launch_date', '<=', today()->subDays($after))
                // The first offer only makes sense soon after launch; a week's slack covers missed cron runs.
                ->when($step === 0, fn ($query) => $query->whereDate('launch_date', '>=', today()->subDays($after + 7)))
                // Later ones keep their spacing even if the previous email went out late.
                ->when($step > 0, fn ($query) => $query->where('notified_pro_offer_at', '<=', now()->subDays($after - $config['days'][$step - 1])))
                ->whereHas('user', fn ($user) => $user->where('is_admin', false)->whereNotNull('email_verified_at')->whereNull('banned_at')->whereNull('marketing_opt_out_at')
                    ->whereDoesntHave('products', fn ($products) => $products->where('notified_pro_offer_at', '>', now()->subDays($config['gap_days']))))
                ->orderBy('launch_date')
                ->get();

            foreach ($due as $product) {
                if ($attempted >= $config['per_run']) {
                    return $sent;
                }

                if (isset($emailedUsers[$product->user_id])) {
                    continue;
                }

                // Mark first so a crash mid-run never double-sends.
                $product->forceFill(['notified_pro_offer_at' => now(), 'pro_offers_sent' => $step + 1])->saveQuietly();
                $emailedUsers[$product->user_id] = true;
                $attempted++;

                if ($mailer->send($product, $type)) {
                    $sent++;
                }
            }
        }

        return $sent;
    }

    /** A maker's followers hear about today's launches in their notifications (no email). */
    private function tellFollowers(): void
    {
        Product::launched()->with('user')->whereDate('launch_date', today())->whereNull('followers_notified_at')
            ->whereHas('user', fn ($maker) => $maker->whereNull('banned_at'))
            ->each(function (Product $product) {
                // Mark first so a crash mid-run never notifies twice.
                $product->forceFill(['followers_notified_at' => now()])->saveQuietly();

                Notification::send($product->user->followers()->whereNull('banned_at')->get(), new MakerLaunched($product));
            });
    }

    /** "Notify me" subscribers hear about launches that went live today. */
    private function sendLaunchReminders(): int
    {
        $count = 0;

        LaunchReminder::with('user', 'product')
            ->whereNull('notified_at')
            ->whereHas('product', fn ($q) => $q->live()->whereDate('launch_date', today()))
            ->each(function (LaunchReminder $reminder) use (&$count) {
                // Mark first so a crash mid-run never double-sends.
                $reminder->forceFill(['notified_at' => now()])->saveQuietly();

                if (! $reminder->user || $reminder->user->banned_at) {
                    return;
                }

                try {
                    $reminder->user->notify(new LaunchIsLive($reminder->product));
                    $count++;
                } catch (Throwable $e) {
                    Log::error('Launch reminder failed', ['reminder' => $reminder->id, 'error' => $e->getMessage()]);
                }
            });

        return $count;
    }
}
