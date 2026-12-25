<?php

namespace App\Models;

use App\Services\Payments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An app its maker wants to sell. A Pro perk; the sale itself happens between the two people. */
class SaleListing extends Model
{
    /** What can come with the app: key => label. */
    public const INCLUDES = [
        'code' => 'Source code',
        'domain' => 'Domain name',
        'customers' => 'Customers and data',
        'brand' => 'Brand and design files',
        'social' => 'Social accounts',
        'support' => 'Help with the handover',
    ];

    protected $fillable = ['product_id', 'price', 'monthly_revenue', 'monthly_users', 'includes', 'notes', 'sold_at'];

    protected function casts(): array
    {
        return ['includes' => 'array', 'sold_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(SaleInquiry::class);
    }

    /**
     * Listings buyers can see: not sold, on a live app that still has Pro, by a maker in good standing.
     *
     * @param  Builder<SaleListing>  $query
     * @return Builder<SaleListing>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('sold_at')->whereHas('product', fn (Builder $product) => $product->launched()
            ->when(app(Payments::class)->available(), fn (Builder $q) => $q->pro())
            ->whereHas('user', fn (Builder $maker) => $maker->whereNull('banned_at')));
    }

    /** @return array<int, string> */
    public function includedLabels(): array
    {
        return array_values(array_intersect_key(self::INCLUDES, array_flip($this->includes ?? [])));
    }

    /** Price compared with a year of reported revenue, e.g. "2.5× yearly revenue". */
    public function multiple(): ?string
    {
        return $this->monthly_revenue ? round($this->price / ($this->monthly_revenue * 12), 1).'× yearly revenue' : null;
    }
}
