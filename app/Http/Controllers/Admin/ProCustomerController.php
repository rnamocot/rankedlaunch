<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Every Pro launch with its owner, what they paid and where its featured week stands. */
class ProCustomerController extends Controller
{
    /** @var array<string, string> */
    public const FILTERS = ['' => 'All', 'upcoming' => 'Upcoming', 'featured' => 'Featured now', 'ended' => 'Feature ended'];

    public function __invoke(Request $request): View
    {
        $filter = array_key_exists((string) $request->query('filter'), self::FILTERS) ? (string) $request->query('filter') : '';

        $base = fn (): Builder => Product::pro();

        $scopes = [
            'upcoming' => fn (Builder $query) => $query->where(fn ($q) => $q->where('status', '!=', 'approved')->orWhereDate('launch_date', '>', today())),
            'featured' => fn (Builder $query) => $query->where('status', 'approved')->whereDate('launch_date', '<=', today())->where('featured_until', '>', now()),
            'ended' => fn (Builder $query) => $query->where('status', 'approved')->whereDate('launch_date', '<=', today())
                ->where(fn ($q) => $q->whereNull('featured_until')->orWhere('featured_until', '<=', now())),
        ];

        $counts = collect($scopes)->map(fn ($scope) => $scope($base())->count())->put('', $base()->count());

        $products = $base()
            ->with('user')
            ->withSum(['payments as paid_total' => fn ($q) => $q->where('status', 'paid')], 'amount')
            ->when($filter !== '', fn ($query) => $scopes[$filter]($query))
            ->orderByDesc('launch_date')
            ->paginate(30)
            ->withQueryString();

        return view('admin.pro', [
            'products' => $products,
            'filter' => $filter,
            'counts' => $counts,
        ]);
    }
}
