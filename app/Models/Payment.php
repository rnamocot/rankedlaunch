<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'user_id', 'product_id', 'provider', 'provider_order_id',
        'plan', 'amount', 'is_promo', 'currency', 'status', 'payload', 'applied_at',
    ];

    protected function casts(): array
    {
        return ['payload' => 'array', 'is_promo' => 'boolean', 'applied_at' => 'datetime'];
    }

    /**
     * Paid Pro never applied to a launch (bought from Pricing before submitting).
     *
     * @param  Builder<Payment>  $query
     * @return Builder<Payment>
     */
    public function scopeUnusedProCredit(Builder $query): Builder
    {
        return $query->where('status', 'paid')->where('plan', 'pro')->whereNull('product_id')->whereNull('applied_at');
    }

    /**
     * Checkouts someone opened in the last two weeks and left: no payment since, and Pro still not on the product.
     *
     * @param  Builder<Payment>  $query
     * @return Builder<Payment>
     */
    public function scopeUnfinished(Builder $query): Builder
    {
        return $query->where('payments.status', 'pending')->where('plan', 'pro')->where('payments.created_at', '>=', now()->subDays(14))
            ->where(fn (Builder $q) => $q->whereNull('product_id')
                ->orWhereHas('product', fn (Builder $product) => $product->where('plan', 'free')->whereIn('status', ['awaiting_payment', 'pending', 'approved'])))
            ->whereNotExists(fn ($paid) => $paid->from('payments as later')->whereColumn('later.user_id', 'payments.user_id')
                ->whereIn('later.status', ['paid', 'refunded'])->whereColumn('later.id', '>', 'payments.id'));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
