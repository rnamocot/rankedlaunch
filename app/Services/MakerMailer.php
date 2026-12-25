<?php

namespace App\Services;

use App\Mail\LaunchEmail;
use App\Models\ActivityLog;
use App\Models\Product;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Sends launch emails to a product's maker. Never breaks the request if mail fails. */
class MakerMailer
{
    private const MAX_ATTEMPTS = 3;

    public function send(Product $product, string $type, int $attempt = 1): bool
    {
        // X sign-ins without an email get a placeholder address we can't deliver to.
        $email = $product->user?->deliverableEmail();
        if (! $email) {
            return false;
        }

        try {
            Mail::to($email)->send(new LaunchEmail($product, $type));
            ActivityLog::record('email', "Sent “{$type}” email for {$product->name}", $product);

            return true;
        } catch (Throwable $e) {
            Log::error('Launch email failed', ['product' => $product->id, 'type' => $type, 'attempt' => $attempt, 'error' => $e->getMessage()]);
            ActivityLog::record('email', "FAILED “{$type}” email for {$product->name}: ".str($e->getMessage())->limit(120), $product, meta: [
                'failed' => true, 'email_type' => $type, 'attempt' => $attempt,
            ]);

            return false;
        }
    }

    /** Try recent failures again (mail servers often refuse for a few minutes), up to three attempts each. */
    public function retryFailed(): int
    {
        $sent = 0;

        ActivityLog::with('product.user')
            ->where('type', 'email')
            ->where('created_at', '>=', now()->subHours(6))
            ->where('message', 'like', 'FAILED%')
            ->get()
            ->filter(fn (ActivityLog $log) => isset($log->meta['email_type'])
                && ! isset($log->meta['retried_at'])
                && $log->meta['attempt'] < self::MAX_ATTEMPTS
                && $log->product && $this->stillRelevant($log->product, $log->meta['email_type']))
            ->each(function (ActivityLog $log) use (&$sent) {
                // Mark first so a crash mid-run never double-sends.
                $log->update(['meta' => $log->meta + ['retried_at' => now()->toIso8601String()]]);

                if ($this->send($log->product, $log->meta['email_type'], $log->meta['attempt'] + 1)) {
                    $sent++;
                }
            });

        return $sent;
    }

    private function stillRelevant(Product $product, string $type): bool
    {
        return match (true) {
            in_array($type, LaunchEmail::OPTIONAL, true) => $product->plan === 'free' && ! $product->user?->marketing_opt_out_at,
            $type === 'rejected' => $product->status === 'rejected',
            $type === 'approved' => $product->status === 'approved',
            $type === 'tomorrow' => $product->status === 'approved' && $product->launch_date?->isTomorrow(),
            $type === 'live' => $product->status === 'approved' && $product->launch_date?->isToday(),
            default => true,
        };
    }
}
