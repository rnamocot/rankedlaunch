<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\Product;

class PlanActivator
{
    /**
     * Spend a prepaid Pro credit on a product. Atomic, so one credit can never be used twice.
     * The product's requested launch date must already be set.
     */
    public function applyCredit(Product $product, Payment $credit): bool
    {
        $claimed = Payment::whereKey($credit->id)->unusedProCredit()
            ->update(['product_id' => $product->id, 'updated_at' => now()]);

        if (! $claimed) {
            return false;
        }

        $this->activate($product, $credit->refresh());

        return true;
    }

    /** Apply a paid plan to a product once the payment is confirmed. */
    public function activate(Product $product, Payment $payment): void
    {
        $plan = $payment->plan;
        $payment->forceFill(['applied_at' => now()])->save();

        $product->plan = $plan;
        $product->is_dofollow = true;
        $product->launch_date = $product->requested_launch_date ?? today();
        $product->requested_plan = null;

        // Paid launches skip the review queue and go live straight away (or on their booked day).
        if (in_array($product->status, ['awaiting_payment', 'draft', 'pending'])) {
            $product->status = 'approved';
        }

        if ($plan === 'pro') {
            $days = config('rankedlaunch.plans.pro.featured_days', 7);
            // Upgrading after launch day: the featured week starts now, not on the past launch date.
            $featureStart = $product->launch_date->isPast() && ! $product->launch_date->isToday() ? today() : $product->launch_date->copy()->startOfDay();
            $product->featured_until = $featureStart->addDays($days);
        }

        $product->save();

        ActivityLog::record('payment', "{$product->name} paid ".Pricing::dollars($payment->amount)." for {$plan} ({$payment->provider})", $product, meta: ['payment_id' => $payment->id]);

        app(MakerMailer::class)->send($product->loadMissing('user'), 'booked');
    }
}
