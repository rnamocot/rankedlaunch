<?php

namespace App\Providers;

use App\Http\Controllers\SocialAuthController;
use App\Models\Vote;
use App\Services\Awards;
use App\Services\Payments;
use App\Services\Pricing;
use App\Services\Settings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One instance per request, so each period's top 5 is looked up once.
        $this->app->scoped(Awards::class);
    }

    public function boot(): void
    {
        // Admin-edited prices, offer and queue limits override config/rankedlaunch.php.
        app(Settings::class)->apply();

        // Product IDs the signed-in user has upvoted, resolved once per request.
        View::composer('*', function ($view) {
            $attributes = request()->attributes;

            if (! $attributes->has('voted_ids')) {
                try {
                    $ids = Auth::check() ? Vote::where('user_id', Auth::id())->pluck('product_id')->flip()->all() : [];
                } catch (\Throwable) {
                    $ids = []; // e.g. database down while rendering an error page
                }
                $attributes->set('voted_ids', $ids);
            }

            $view->with('votedIds', $attributes->get('voted_ids'));
        });

        View::composer('*', fn ($view) => $view->with('pricing', app(Pricing::class)));
        View::composer('*', fn ($view) => $view->with('paymentsAvailable', app(Payments::class)->available()));

        // Live site: only buttons whose keys are set. Local: all three, so the design can be previewed.
        View::composer('*', fn ($view) => $view->with('socialProviders', app()->isLocal() ? SocialAuthController::PROVIDERS : SocialAuthController::enabled()));
    }
}
