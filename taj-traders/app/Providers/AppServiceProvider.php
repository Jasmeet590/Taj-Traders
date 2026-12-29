<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Usage: @rupee($amount)  ->  ₹1,299.00
        Blade::directive('rupee', fn ($expr) => "<?php echo '₹' . number_format((float) ($expr), 2); ?>");

        View::composer('partials.product-card', function ($view) {
            $request = request();
            if (! $request->attributes->has('product_card_cart_quantities')) {
                $quantities = $request->user()
                    ? \App\Models\CartItem::whereHas('cart', fn ($query) => $query->where('user_id', $request->user()->id))->pluck('quantity', 'product_id')->all()
                    : app(\App\Support\GuestCart::class)->contents($request);
                $request->attributes->set('product_card_cart_quantities', $quantities);
            }
            $view->with('cardCartQuantities', $request->attributes->get('product_card_cart_quantities'));
        });
    }
}
